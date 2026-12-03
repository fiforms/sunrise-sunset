#!/usr/bin/env python3
"""Build resources/data/timezones.bin from timezone-boundary-builder's GeoJSON.

Usage: python3 scripts/build_tz_data.py combined-with-oceans.json resources/data/timezones.bin [tolerance_deg]

Source data: https://github.com/evansiroky/timezone-boundary-builder (release asset
"timezones-with-oceans.geojson.zip"), (c) OpenStreetMap contributors, licensed ODbL.

Binary format (little endian), read by App\\Services\\TimezoneLookup:
  "TZB1"  uint32 nZones  uint32 nPolys
  nZones x (uint8 len, name bytes)
  nPolys x index entry: int32 minLon, minLat, maxLon, maxLat (degrees * 1e5), uint16 zone, uint32 offset
  polygon records at absolute `offset`: uint16 nRings, then per ring: uint32 nPoints, nPoints x (int32 lon, int32 lat)
  The first ring of a polygon is its exterior, any others are holes.
"""
import json
import struct
import sys

from shapely.geometry import shape

SCALE = 100000


def main():
    src, dst = sys.argv[1], sys.argv[2]
    tol = float(sys.argv[3]) if len(sys.argv) > 3 else 0.01
    data = json.load(open(src))

    zones, polys = [], []
    for f in data['features']:
        zid = len(zones)
        zones.append(f['properties']['tzid'])
        geom = shape(f['geometry'])
        parts = list(geom.geoms) if geom.geom_type == 'MultiPolygon' else [geom]
        for p in parts:
            s = p.simplify(tol, preserve_topology=True)
            for q in (list(s.geoms) if s.geom_type == 'MultiPolygon' else [s]):
                if q.is_empty or q.geom_type != 'Polygon':
                    continue
                rings = [list(q.exterior.coords)] + [list(r.coords) for r in q.interiors]
                rings = [[(round(x * SCALE), round(y * SCALE)) for x, y in r] for r in rings]
                # Drop consecutive duplicates created by rounding.
                rings = [[pt for i, pt in enumerate(r) if i == 0 or pt != r[i - 1]] for r in rings]
                rings = [r for r in rings if len(r) >= 4]
                if not rings:
                    continue
                xs = [x for x, _ in rings[0]]
                ys = [y for _, y in rings[0]]
                polys.append((min(xs), min(ys), max(xs), max(ys), zid, rings))

    head = b'TZB1' + struct.pack('<II', len(zones), len(polys))
    for z in zones:
        b = z.encode()
        head += struct.pack('<B', len(b)) + b
    base = len(head) + len(polys) * 22
    index, body = b'', b''
    for minx, miny, maxx, maxy, zid, rings in polys:
        index += struct.pack('<4iHI', minx, miny, maxx, maxy, zid, base + len(body))
        body += struct.pack('<H', len(rings))
        for r in rings:
            body += struct.pack('<I', len(r))
            body += struct.pack('<%di' % (2 * len(r)), *[v for pt in r for v in pt])
    with open(dst, 'wb') as out:
        out.write(head + index + body)
    print(f'{len(zones)} zones, {len(polys)} polygons, {(len(head) + len(index) + len(body)) / 1e6:.1f} MB')


main()
