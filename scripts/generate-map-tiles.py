#!/usr/bin/env python3
"""Draws the background tiles of the Bible map: relief, sea, lakes and rivers, with no modern
borders, roads or names. The result goes to public/img/terkep/{z}/{x}/{y}.webp.

Sources (downloaded into the work directory, and kept there):
  - elevation: Terrain Tiles on AWS (Mapzen; SRTM, GMTED2010, ETOPO1 and others)
  - coast, lakes, great rivers: Natural Earth 1:10m (public domain)
  - rivers of the Holy Land: OpenStreetMap contributors (ODbL)

The Dead Sea is drawn at its level of antiquity (about -395 m), not at the shrunken one of today.

Needs Pillow, numpy and scipy:
    python3 scripts/generate-map-tiles.py WORK_DIR [--zoom 9 10] [--output DIR]
"""
import argparse
import concurrent.futures
import functools
import json
import math
import pathlib
import time
import urllib.parse
import urllib.request

import numpy as np
from PIL import Image, ImageDraw
from scipy import ndimage

TILE = 256
BLOCK = 8
ELEVATION_URL = 'https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png'
NATURAL_EARTH_URL = 'https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/{}.geojson'
OVERPASS_URL = 'https://overpass-api.de/api/interpreter'
OVERPASS_QUERY = '[out:json][timeout:50];(way["waterway"="river"](29.3,34.2,34.2,36.6););out geom tags;'

# West, south, east, north. The same areas stand in resources/assets/js/placeMap.js.
AREAS = [
    (range(3, 7), (-12, 8, 72, 50)),
    (range(7, 9), (5, 22, 55, 46)),
    (range(9, 12), (33.5, 29, 37, 34.5)),
    (range(12, 15), (35.12, 31.68, 35.34, 31.86)),
]

HOLY_LAND_RIVERS = ('Jordan', 'Yarmuk', 'Yarmukh', 'Zarqa River', 'Mujib', 'Litani', 'Kishon', 'Barada', 'Hasbani',
                    'Yarkon', 'Banias', 'Dan River')
DEAD_SEA = ((35.3, 30.9, 35.65, 31.85), -395)
# Today's salt pans stand higher than the sea, in its southern basin.
SOUTHERN_BASIN = ((35.36, 30.97, 35.53, 31.24), -380)
SEA_OF_GALILEE = ((35.49, 32.695, 35.66, 32.91), -208)

LAND_COLOURS = [
    (-430, (205, 205, 172)), (-200, (212, 211, 177)), (0, (219, 218, 184)), (200, (229, 222, 188)),
    (500, (232, 216, 178)), (900, (222, 198, 157)), (1500, (205, 176, 137)), (2500, (190, 162, 130)),
    (4000, (225, 214, 200)), (9000, (245, 242, 238)),
]
WATER = np.array((160, 190, 200), dtype=np.float32)
SHORE = np.array((112, 146, 160), dtype=np.float32)


def fetch(url, data=None):
    request = urllib.request.Request(url, data=data, headers={'User-Agent': 'map-tile-builder'})
    for attempt in range(4):
        try:
            with urllib.request.urlopen(request, timeout=60) as response:
                return response.read()
        except OSError:
            if attempt == 3:
                raise
            time.sleep(2 ** attempt)


def cached(path, url, data=None):
    if not path.exists():
        path.parent.mkdir(parents=True, exist_ok=True)
        content = fetch(url, data)
        temporary = path.with_suffix('.part')
        temporary.write_bytes(content)
        temporary.rename(path)
    return path


def pixel(lon, lat, z):
    size = TILE * 2 ** z
    x = (np.asarray(lon) + 180) / 360 * size
    y = (1 - np.arcsinh(np.tan(np.radians(np.clip(lat, -85, 85)))) / math.pi) / 2 * size
    return x, y


def elevation_tile(work, z, x, y):
    path = cached(work / f'elevation/{z}/{x}/{y}.png', ELEVATION_URL.format(z=z, x=x, y=y))
    rgb = np.asarray(Image.open(path).convert('RGB'), dtype=np.float32)
    return rgb[..., 0] * 256 + rgb[..., 1] + rgb[..., 2] / 256 - 32768


def load_shapes(work):
    def natural_earth(name):
        path = cached(work / f'{name}.geojson', NATURAL_EARTH_URL.format(name))
        return json.loads(path.read_text())['features']

    def parts(geometry, single, multiple):
        if geometry is None:
            return []
        return [geometry['coordinates']] if geometry['type'] == single else (
            geometry['coordinates'] if geometry['type'] == multiple else [])

    land = [p for f in natural_earth('ne_10m_land') for p in parts(f['geometry'], 'Polygon', 'MultiPolygon')]
    lakes = [p for f in natural_earth('ne_10m_lakes')
             if f['properties']['featurecla'] != 'Reservoir' and f['properties']['name'] not in ('Dead Sea', 'Sea of Galilee')
             for p in parts(f['geometry'], 'Polygon', 'MultiPolygon')]
    rivers = [(f['properties']['scalerank'], line) for f in natural_earth('ne_10m_rivers_lake_centerlines')
              if f['properties']['featurecla'] != 'Canal'
              for line in parts(f['geometry'], 'LineString', 'MultiLineString')]
    path = cached(work / 'holy-land-rivers.json', OVERPASS_URL, urllib.parse.urlencode({'data': OVERPASS_QUERY}).encode())
    streams = []
    for way in json.loads(path.read_text())['elements']:
        names = ' '.join(v for k, v in way.get('tags', {}).items() if k.startswith('name'))
        if any(river in names for river in HOLY_LAND_RIVERS):
            streams.append(('Jordan' in names, [(p['lon'], p['lat']) for p in way['geometry']]))
    return {'land': land, 'lakes': lakes, 'rivers': rivers, 'streams': streams}


def line_points(line, z, left, top, scale=1):
    points = np.asarray([p[:2] for p in line], dtype=np.float64)
    x, y = pixel(points[:, 0], points[:, 1], z)
    return (x - left) * scale, (y - top) * scale


def touches(x, y, width, height):
    return x.max() >= 0 and y.max() >= 0 and x.min() <= width and y.min() <= height


def polygon_mask(polygons, z, left, top, width, height):
    image = Image.new('L', (width, height))
    draw = ImageDraw.Draw(image)
    for polygon in polygons:
        for index, ring in enumerate(polygon):
            x, y = line_points(ring, z, left, top)
            if touches(x, y, width, height) and len(x) > 2:
                draw.polygon(list(zip(x, y)), fill=0 if index else 255)
    return np.asarray(image) > 0


def river_alpha(shapes, z, left, top, width, height):
    scale = 3
    image = Image.new('L', (width * scale, height * scale))
    draw = ImageDraw.Draw(image)
    if z <= 8:
        lines = [(max(0.5, (z - 1) * 0.42 - rank * 0.2), line) for rank, line in shapes['rivers'] if rank <= z + 1]
    else:
        lines = [((1.3 if jordan else 0.8) + (z - 9) * 0.5, line) for jordan, line in shapes['streams']]
    for thickness, line in lines:
        x, y = line_points(line, z, left, top, scale)
        if touches(x, y, width * scale, height * scale):
            draw.line(list(zip(x, y)), fill=255, width=max(1, round(thickness * scale)), joint='curve')
    return np.asarray(image.resize((width, height), Image.Resampling.BOX), dtype=np.float32) / 255


def inland_sea(elevation, sea, z, left, top):
    (west, south, east, north), level = sea
    x0, y0 = pixel(west, north, z)
    x1, y1 = pixel(east, south, z)
    height, width = elevation.shape
    mask = np.zeros(elevation.shape, dtype=bool)
    rows = slice(max(0, round(float(y0) - top)), max(0, min(height, round(float(y1) - top))))
    columns = slice(max(0, round(float(x0) - left)), max(0, min(width, round(float(x1) - left))))
    mask[rows, columns] = elevation[rows, columns] <= level
    return mask


def draw_block(work, shapes, z, x0, y0, columns, rows):
    """One more tile is read on every side, so that the shading has no seams."""
    limit = 2 ** z - 1
    elevation = np.block([[elevation_tile(work, z, x, min(max(y, 0), limit)) for x in range(x0 - 1, x0 + columns + 1)]
                          for y in range(y0 - 1, y0 + rows + 1)])
    height, width = elevation.shape
    left, top = (x0 - 1) * TILE, (y0 - 1) * TILE

    latitude = np.degrees(np.arctan(np.sinh(math.pi * (1 - 2 * (top + np.arange(height) + 0.5) / (TILE * 2 ** z)))))
    metres = (156543.03 / 2 ** z * np.cos(np.radians(latitude)))[:, None]

    land = polygon_mask(shapes['land'], z, left, top, width, height)
    water = ~land
    if z >= 9:
        reach = 2500 / float(metres.mean())
        to_coast = np.where(land, ndimage.distance_transform_edt(land), ndimage.distance_transform_edt(water))
        near_coast = to_coast < reach
        if water.any():
            low = near_coast & (elevation <= 0.5)
            bodies, _ = ndimage.label(low | (water & ~near_coast))
            fish_ponds = np.bincount(bodies.ravel()) < 4000
            water = (bodies > 0) & ~fish_ponds[bodies]
    water |= polygon_mask(shapes['lakes'], z, left, top, width, height)
    for sea in (DEAD_SEA, SOUTHERN_BASIN, SEA_OF_GALILEE):
        water |= inland_sea(elevation, sea, z, left, top)

    ground = ndimage.gaussian_filter(np.where(water & (elevation < 0) & ~land, 0, elevation), 0.8)
    exaggeration = {3: 14, 4: 11, 5: 8, 6: 6, 7: 4.5, 8: 3.5, 9: 2.8, 10: 2.3, 11: 2}.get(z, 1.8)
    slope_y, slope_x = np.gradient(ground)
    slope_x, slope_y = slope_x / metres * exaggeration, slope_y / metres * exaggeration
    normal = np.sqrt(slope_x ** 2 + slope_y ** 2 + 1)
    shade = np.zeros_like(ground)
    for azimuth, weight in ((315, 0.6), (270, 0.2), (0, 0.2)):
        a, h = math.radians(azimuth), math.radians(45)
        light = -slope_x * math.sin(a) * math.cos(h) + slope_y * math.cos(a) * math.cos(h) + math.sin(h)
        shade += weight * np.clip(light / normal, 0, 1)
    shade = np.clip(1 + (shade - math.sin(math.radians(45))) * 0.75, 0.5, 1.18)[..., None]

    stops = [stop for stop, _ in LAND_COLOURS]
    colour = np.stack([np.interp(ground, stops, [c[i] for _, c in LAND_COLOURS]) for i in range(3)], axis=-1) * shade

    wet = ndimage.gaussian_filter(water.astype(np.float32), 0.6)
    river = river_alpha(shapes, z, left, top, width, height)[..., None]
    colour = colour * (1 - river * 0.9) + SHORE * river * 0.9
    shore = np.clip(1 - np.abs(wet - 0.5) * 2, 0, 1)[..., None] * 0.8
    alpha = wet[..., None]
    colour = colour * (1 - alpha) + WATER * alpha
    colour = colour * (1 - shore) + SHORE * shore
    return np.clip(colour, 0, 255).astype(np.uint8)


@functools.cache
def shapes_of(work):
    return load_shapes(work)


def save_block(work, output, block):
    z, x0, y0, columns, rows = block
    picture = draw_block(work, shapes_of(work), z, x0, y0, columns, rows)
    for column in range(columns):
        for row in range(rows):
            box = picture[(row + 1) * TILE:(row + 2) * TILE, (column + 1) * TILE:(column + 2) * TILE]
            path = output / f'{z}/{x0 + column}/{y0 + row}.webp'
            path.parent.mkdir(parents=True, exist_ok=True)
            Image.fromarray(box).save(path, 'WEBP', quality=80, method=4)
    return columns * rows


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('work', type=pathlib.Path)
    parser.add_argument('--output', type=pathlib.Path,
                        default=pathlib.Path(__file__).resolve().parent.parent / 'public/img/terkep')
    parser.add_argument('--zoom', type=int, nargs='*')
    parser.add_argument('--workers', type=int, default=5, help='each needs about 1 GB of memory')
    arguments = parser.parse_args()
    arguments.work.mkdir(parents=True, exist_ok=True)
    load_shapes(arguments.work)

    for zooms, (west, south, east, north) in AREAS:
        for z in zooms:
            if arguments.zoom and z not in arguments.zoom:
                continue
            left, top = (int(v) // TILE for v in pixel(west, north, z))
            right, bottom = (int(v) // TILE for v in pixel(east, south, z))
            wanted = [(x, y) for x in range(left - 1, right + 2) for y in range(max(0, top - 1), min(2 ** z, bottom + 2))]
            with concurrent.futures.ThreadPoolExecutor(16) as pool:
                list(pool.map(lambda t: cached(arguments.work / f'elevation/{z}/{t[0]}/{t[1]}.png',
                                               ELEVATION_URL.format(z=z, x=t[0], y=t[1])), wanted))
            blocks = [(z, x0, y0, min(BLOCK, right + 1 - x0), min(BLOCK, bottom + 1 - y0))
                      for x0 in range(left, right + 1, BLOCK) for y0 in range(top, bottom + 1, BLOCK)]
            with concurrent.futures.ProcessPoolExecutor(arguments.workers) as pool:
                count = sum(pool.map(save_block, [arguments.work] * len(blocks), [arguments.output] * len(blocks), blocks))
            print(f'zoom {z}: {count} tiles', flush=True)


if __name__ == '__main__':
    main()
