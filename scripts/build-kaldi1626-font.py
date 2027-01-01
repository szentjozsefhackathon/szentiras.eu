"""Adds the accented small e of the Káldi Bible of 1626 to the Junicode subset.

The book prints the long ő and ű with a small e and an acute accent side by side above the letter.
Junicode would put the accent on top of the e, so the two marks become one glyph here.
Usage: uv run --no-project --with fonttools --with brotli python scripts/build-kaldi1626-font.py IN OUT
"""
import sys

from fontTools.otlLib.builder import buildAnchor, buildCoverage, buildLigatureSubstSubtable, buildLookup
from fontTools.ttLib import TTFont
from fontTools.ttLib.tables import otTables
from fontTools.ttLib.tables._g_l_y_f import Glyph, GlyphComponent

NAME = "uni0364_acutecomb"
GAP = 12
ACCENT_RISE = 45

font = TTFont(sys.argv[1])
cmap, glyf, hmtx = font.getBestCmap(), font["glyf"], font["hmtx"]
order = font.getGlyphOrder()
e, acute = cmap[0x364], cmap[0x301]
assert NAME not in order
e_glyph, acute_glyph = glyf[e], glyf[acute]
width = (e_glyph.xMax - e_glyph.xMin) + GAP + (acute_glyph.xMax - acute_glyph.xMin)
center = (e_glyph.xMin + e_glyph.xMax) // 2
left = center - width // 2


def component(name, x, y):
    part = GlyphComponent()
    part.glyphName, part.x, part.y, part.flags = name, x, y, 0x0002 | 0x0004
    return part


glyph = Glyph()
glyph.numberOfContours = -1
glyph.components = [
    component(e, left - e_glyph.xMin, 0),
    component(acute, left + width - acute_glyph.xMax, ACCENT_RISE),
]
glyf[NAME] = glyph
font.setGlyphOrder(glyf.glyphOrder)
glyph.recalcBounds(glyf)
hmtx[NAME] = (0, glyph.xMin)
font["GDEF"].table.GlyphClassDef.classDefs[NAME] = 3

for lookup in font["GPOS"].table.LookupList.Lookup:
    for table in lookup.SubTable:
        table = getattr(table, "ExtSubTable", table)
        kind = {4: ("MarkCoverage", "MarkArray"), 6: ("Mark1Coverage", "Mark1Array")}.get(table.LookupType)
        if kind is None or e not in getattr(table, kind[0]).glyphs:
            continue
        coverage, array = (getattr(table, name) for name in kind)
        source = array.MarkRecord[coverage.glyphs.index(e)]
        record = otTables.MarkRecord()
        record.Class = source.Class
        record.MarkAnchor = buildAnchor(source.MarkAnchor.XCoordinate, source.MarkAnchor.YCoordinate)
        coverage.glyphs.append(NAME)
        array.MarkRecord.append(record)
        array.MarkCount = len(array.MarkRecord)

gsub = font["GSUB"].table
gsub.LookupList.Lookup.append(buildLookup([buildLigatureSubstSubtable({(e, acute): NAME})]))
gsub.LookupList.LookupCount = len(gsub.LookupList.Lookup)
for record in gsub.FeatureList.FeatureRecord:
    if record.FeatureTag == "ccmp":
        record.Feature.LookupListIndex.append(len(gsub.LookupList.Lookup) - 1)
        record.Feature.LookupCount = len(record.Feature.LookupListIndex)

font.flavor = "woff2"
font.save(sys.argv[2])
