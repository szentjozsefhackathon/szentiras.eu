/**
 * The map of the places of a passage. The background is our own (scripts/generate-map-tiles.py): relief and
 * waters, without modern borders, roads and names. Leaflet is loaded by the page.
 */

const TILE_URL = '/img/terkep/{z}/{x}/{y}.webp';
const MAX_ZOOM = 14;

/** The same areas stand in scripts/generate-map-tiles.py. */
const TILE_AREAS = [
    { zooms: [3, 6], bounds: [[8, -12], [50, 72]] },
    { zooms: [7, 8], bounds: [[22, 5], [46, 55]] },
    { zooms: [9, 11], bounds: [[29, 33.5], [34.5, 37]] },
    { zooms: [12, 14], bounds: [[31.68, 35.12], [31.86, 35.34]] },
];

const ATTRIBUTION = 'Domborzat: <a href="https://github.com/tilezen/joerd/blob/master/docs/attribution.md">Terrain Tiles</a>, '
    + '<a href="https://www.naturalearthdata.com/">Natural Earth</a> | '
    + 'folyók: &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> közreműködői';

/** For orientation around the chosen places: name, latitude, longitude, kind, first and last zoom. */
const LANDMARKS = [
    ['Földközi-tenger', 34.3, 27.5, 'water', 4, 7],
    ['Nagy-tenger', 32.3, 34.0, 'water', 8, 10],
    ['Vörös-tenger', 24.5, 36.4, 'water', 5, 8],
    ['Galileai-tenger', 32.81, 35.59, 'water', 9, 13],
    ['Sós-tenger', 31.5, 35.47, 'water', 8, 12],
    ['Jordán', 32.2, 35.56, 'water', 8, 12],
    ['Nílus', 27.4, 30.8, 'water', 6, 9],
    ['Eufrátesz', 34.8, 40.6, 'water', 5, 9],
    ['Tigris', 34.6, 43.7, 'water', 6, 9],
    ['Egyiptom', 28.6, 29.8, 'region', 4, 7],
    ['Asszíria', 36.2, 42.6, 'region', 5, 7],
    ['Babilónia', 32.0, 45.6, 'region', 5, 7],
    ['Perzsia', 31.2, 52.5, 'region', 4, 7],
    ['Arábia', 27.5, 41.5, 'region', 4, 7],
    ['Szíria', 34.6, 37.6, 'region', 5, 8],
    ['Kis-Ázsia', 39.0, 32.0, 'region', 4, 6],
    ['Görögország', 39.3, 21.9, 'region', 5, 7],
    ['Itália', 42.7, 12.9, 'region', 4, 7],
    ['Ciprus', 35.0, 33.1, 'region', 6, 9],
    ['Kréta', 35.25, 24.8, 'region', 6, 9],
    ['Galilea', 32.88, 35.35, 'region', 8, 11],
    ['Szamaria', 32.36, 35.12, 'region', 8, 11],
    ['Júdea', 31.62, 35.0, 'region', 8, 11],
    ['Gileád', 32.35, 35.85, 'region', 8, 11],
    ['Ammon', 31.95, 36.15, 'region', 8, 11],
    ['Moáb', 31.3, 35.85, 'region', 8, 11],
    ['Edom', 30.5, 35.65, 'region', 7, 11],
    ['Negeb', 31.05, 34.75, 'region', 8, 11],
    ['Jeruzsálem', 31.776667, 35.234167, 'town', 5, 14],
    ['Betlehem', 31.704306, 35.207639, 'town', 9, 14],
    ['Názáret', 32.70214, 35.29769, 'town', 8, 14],
    ['Kafarnaum', 32.881111, 35.575, 'town', 9, 14],
    ['Jerikó', 31.871719, 35.444564, 'town', 9, 14],
    ['Hebron', 31.525087, 35.10222, 'town', 9, 14],
    ['Szichem', 32.213611, 35.281944, 'town', 9, 14],
    ['Beerseba', 31.244722, 34.840833, 'town', 8, 14],
    ['Gáza', 31.504, 34.4644, 'town', 8, 14],
    ['Joppe', 32.054481, 34.753039, 'town', 9, 14],
    ['Cézárea', 32.5, 34.891667, 'town', 8, 14],
    ['Tírusz', 33.270833, 35.196111, 'town', 7, 14],
    ['Szidon', 33.560985, 35.371944, 'town', 8, 14],
    ['Damaszkusz', 33.511112, 36.30639, 'town', 6, 14],
    ['Dán', 33.249, 35.652, 'town', 9, 14],
    ['Megiddó', 32.585278, 35.184444, 'town', 9, 14],
    ['Betánia', 31.771661, 35.255903, 'town', 12, 14],
    ['Olajfák hegye', 31.777946, 35.245686, 'town', 13, 14],
    ['Babilon', 32.543333, 44.422222, 'town', 4, 9],
    ['Ninive', 36.3594, 43.1528, 'town', 5, 9],
    ['Úr', 30.962222, 46.104444, 'town', 5, 9],
    ['Hárán', 36.864444, 39.032778, 'town', 6, 9],
    ['Szúza', 32.18922, 48.25778, 'town', 5, 9],
    ['Memfisz', 29.8488, 31.253, 'town', 6, 9],
    ['Alexandria', 31.1825, 29.8965, 'town', 5, 9],
    ['Antiókhia', 36.226691, 36.171743, 'town', 5, 9],
    ['Tarzusz', 36.913028, 34.892056, 'town', 6, 9],
    ['Efezus', 37.939125, 27.3407, 'town', 5, 9],
    ['Korintus', 37.905785, 22.878741, 'town', 6, 9],
    ['Athén', 37.971851, 23.726738, 'town', 5, 9],
    ['Filippi', 41.012072, 24.284576, 'town', 6, 9],
    ['Tesszalonika', 40.637771, 22.945767, 'town', 6, 9],
    ['Róma', 41.8922, 12.4852, 'town', 4, 9],
];

const WATER_TYPES = ['river', 'body of water', 'spring', 'pool', 'well'];
const AREA_TYPES = ['region', 'river', 'body of water', 'mountain range', 'natural area', 'valley', 'people group'];

function addBackground(map) {
    const sharp = window.devicePixelRatio > 1;
    TILE_AREAS.forEach(({ zooms: [first, last], bounds }) => {
        const shift = sharp ? 1 : 0;
        L.tileLayer(TILE_URL, {
            bounds,
            tileSize: sharp ? 128 : 256,
            zoomOffset: shift,
            minZoom: Math.max(3, first - shift),
            maxNativeZoom: last - shift,
            maxZoom: MAX_ZOOM,
            attribution: ATTRIBUTION,
        }).addTo(map);
    });
}

function createLabel(map, { name, lat, lon, kind, chosen }) {
    const text = document.createElement('span');
    text.textContent = name;
    const marker = L.marker([lat, lon], {
        icon: L.divIcon({ className: `map-label map-label-${kind}${chosen ? ' map-label-chosen' : ''}`, html: text, iconSize: [0, 0] }),
        interactive: false,
        keyboard: false,
        zIndexOffset: chosen ? 1000 : 0,
    });
    return { name, lat, lon, kind, chosen, text, marker, map };
}

/** Where the text may stand around its point; names of areas stand on the point itself. */
function labelPositions({ kind, chosen, text }) {
    const width = text.offsetWidth;
    const height = text.offsetHeight;
    const gap = chosen ? 9 : 6;
    const around = [
        [gap, -height / 2],
        [-width - gap, -height / 2],
        [-width / 2, -height - gap],
        [-width / 2, gap],
        [gap, gap / 2],
        [-width - gap, gap / 2],
        [gap, -height - gap / 2],
        [-width - gap, -height - gap / 2],
    ];
    return kind === 'town' ? around : [[-width / 2, -height / 2], ...(chosen ? around : [])];
}

/** Every name gets the first free position; a name with no room is hidden until the map is enlarged. */
function arrangeLabels(map, labels) {
    const taken = labels.filter(({ kind, chosen, marker }) => chosen && kind === 'town' && map.hasLayer(marker))
        .map(({ lat, lon }) => map.latLngToLayerPoint([lat, lon]))
        .map(({ x, y }) => [x - 6, y - 6, x + 6, y + 6]);
    labels.filter(({ marker }) => map.hasLayer(marker)).forEach(label => {
        const { x, y } = map.latLngToLayerPoint([label.lat, label.lon]);
        const width = label.text.offsetWidth;
        const height = label.text.offsetHeight;
        const position = labelPositions(label).find(([left, top]) => {
            const box = [x + left, y + top, x + left + width, y + top + height];
            return !taken.some(other => box[0] < other[2] && box[2] > other[0] && box[1] < other[3] && box[3] > other[1]);
        });
        label.text.style.visibility = position ? 'visible' : 'hidden';
        if (position) {
            const [left, top] = position;
            label.text.style.left = `${left}px`;
            label.text.style.top = `${top}px`;
            taken.push([x + left, y + top, x + left + width, y + top + height]);
        }
    });
}

function placeKind(type) {
    if (AREA_TYPES.includes(type)) {
        return WATER_TYPES.includes(type) ? 'water' : 'region';
    }
    return 'town';
}

function closestZoom({ lat, lon, type }) {
    const inHolyLand = lat > 29 && lat < 34.5 && lon > 33.5 && lon < 37;
    if (!inHolyLand) {
        return 6;
    }
    return AREA_TYPES.includes(type) ? 8 : 9;
}

export function showPlaceMap(container, dataElement) {
    if (!container || !dataElement) {
        return;
    }
    const places = JSON.parse(dataElement.textContent)
        .map(place => ({ ...place, lat: parseFloat(place.lat), lon: parseFloat(place.lon) }));
    if (places.length === 0) {
        return;
    }

    const map = L.map(container, { minZoom: 3, maxZoom: MAX_ZOOM, maxBounds: TILE_AREAS[0].bounds, maxBoundsViscosity: 1 });
    map.attributionControl.setPrefix('<a href="https://leafletjs.com">Leaflet</a>');
    const bounds = L.latLngBounds(places.map(({ lat, lon }) => [lat, lon]));
    if (bounds.getNorthEast().equals(bounds.getSouthWest())) {
        map.setView(bounds.getCenter(), closestZoom(places[0]));
    } else {
        map.fitBounds(bounds, { padding: [50, 50], maxZoom: 13 });
    }
    addBackground(map);
    L.control.scale({ imperial: false, metric: true, position: 'bottomleft' }).addTo(map);

    const chosen = places.map(({ name, lat, lon, type }) => createLabel(map, { name, lat, lon, kind: placeKind(type), chosen: true }))
        .sort((a, b) => (a.kind !== 'town') - (b.kind !== 'town'));
    chosen.forEach(({ name, lat, lon, kind, marker }) => {
        if (kind === 'town') {
            L.circleMarker([lat, lon], { radius: 6, color: '#fff', weight: 2, fillColor: '#b3261e', fillOpacity: 1 })
                .bindPopup(() => Object.assign(document.createElement('span'), { textContent: name }))
                .addTo(map);
        }
        marker.addTo(map);
    });

    const chosenNames = new Set(places.map(({ name }) => name));
    const landmarks = LANDMARKS.filter(([name]) => !chosenNames.has(name)).map(([name, lat, lon, kind, first, last]) => {
        const dot = kind === 'town'
            ? L.circleMarker([lat, lon], { radius: 2.5, color: '#4a3b2a', weight: 1, fillColor: '#f4ecd6', fillOpacity: 1, interactive: false })
            : null;
        return { ...createLabel(map, { name, lat, lon, kind, chosen: false }), dot, first, last };
    });

    const refresh = () => {
        landmarks.forEach(({ marker, dot, first, last }) => {
            const visible = map.getZoom() >= first && map.getZoom() <= last;
            [marker, dot].filter(Boolean).forEach(layer => visible ? layer.addTo(map) : layer.remove());
        });
        arrangeLabels(map, [...chosen, ...landmarks]);
    };
    map.on('zoomend', refresh);
    refresh();
}
