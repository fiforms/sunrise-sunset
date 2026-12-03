/*
 * Offline time zone lookup: latitude/longitude -> IANA time zone name
 * Copyright (c) 2026 Daniel McFeeters
 * Released under the MIT License: https://opensource.org/licenses/MIT
 * Source and latest version: https://github.com/fiforms/sunrise-sunset
 *
 * The boundary data file (timezones.bin) is derived from timezone-boundary-builder,
 * https://github.com/evansiroky/timezone-boundary-builder, (c) OpenStreetMap contributors,
 * licensed under the ODbL: https://opendatacommons.org/licenses/odbl/1-0/
 * Borders are simplified to about 500 m. Points in international waters resolve to Etc/GMT+N.
 *
 * Same algorithm and data file as the PHP class app/Services/TimezoneLookup.php.
 *
 * Usage:
 *   const tz = await TimezoneLookup.load('timezones.bin');
 *   tz.find(35.229, -80.8419);   // "America/New_York", or null if undetermined
 */
class TimezoneLookup {
    static SCALE = 100000;
    static GAP_TOLERANCE = 0.05;   // degrees: how far from a polygon a point may be and still match

    static async load(url) {
        const res = await fetch(url);
        if (!res.ok) throw new Error('Could not load time zone data (' + res.status + ')');
        return new TimezoneLookup(await res.arrayBuffer());
    }

    constructor(buffer) {
        const v = this.view = new DataView(buffer);
        if (String.fromCharCode(v.getUint8(0), v.getUint8(1), v.getUint8(2), v.getUint8(3)) !== 'TZB1') {
            throw new Error('Invalid time zone data file');
        }
        const nZones = v.getUint32(4, true), nPolys = v.getUint32(8, true);
        let p = 12;
        this.zones = [];
        for (let i = 0; i < nZones; i++) {
            const len = v.getUint8(p++);
            let s = '';
            for (let j = 0; j < len; j++) s += String.fromCharCode(v.getUint8(p++));
            this.zones.push(s);
        }
        this.index = [];   // {minX, minY, maxX, maxY, zone, offset}
        for (let i = 0; i < nPolys; i++, p += 22) {
            this.index.push({
                minX: v.getInt32(p, true), minY: v.getInt32(p + 4, true),
                maxX: v.getInt32(p + 8, true), maxY: v.getInt32(p + 12, true),
                zone: v.getUint16(p + 16, true), offset: v.getUint32(p + 18, true),
            });
        }
    }

    /** IANA zone name for the point, or null if it cannot be determined. */
    find(lat, lon) {
        const S = TimezoneLookup.SCALE;
        const x = Math.round(lon * S), y = Math.round(lat * S);
        // Land zones before open-ocean Etc/ zones, whose polygons are large and may touch land borders.
        const candidates = this.index
            .filter(e => x >= e.minX && x <= e.maxX && y >= e.minY && y <= e.maxY)
            .sort((a, b) => this.zones[a.zone].startsWith('Etc/') - this.zones[b.zone].startsWith('Etc/'));
        for (const e of candidates) {
            if (this._contains(this._rings(e.offset), x, y)) return this.zones[e.zone];
        }
        return this._nearest(x, y);
    }

    // Simplified borders leave hairline gaps between zones: fall back to the closest polygon edge.
    _nearest(x, y) {
        const tol = Math.floor(TimezoneLookup.GAP_TOLERANCE * TimezoneLookup.SCALE);
        let best = null, bestD = tol * tol;
        for (const e of this.index) {
            if (x < e.minX - tol || x > e.maxX + tol || y < e.minY - tol || y > e.maxY + tol) continue;
            for (const ring of this._rings(e.offset)) {
                for (let i = 0; i + 3 < ring.length; i += 2) {
                    const dx = ring[i + 2] - ring[i], dy = ring[i + 3] - ring[i + 1];
                    const len2 = dx * dx + dy * dy;
                    const t = len2 > 0 ? Math.max(0, Math.min(1, ((x - ring[i]) * dx + (y - ring[i + 1]) * dy) / len2)) : 0;
                    const cx = ring[i] + t * dx - x, cy = ring[i + 1] + t * dy - y;
                    const d = cx * cx + cy * cy;
                    if (d < bestD) { bestD = d; best = e.zone; }
                }
            }
        }
        return best === null ? null : this.zones[best];
    }

    // Inside the exterior ring (first) and not inside a hole; even-odd ray casting.
    _contains(rings, x, y) {
        for (let r = 0; r < rings.length; r++) {
            const ring = rings[r], n = ring.length / 2;
            let inside = false;
            for (let a = 0, b = n - 1; a < n; b = a++) {
                const ay = ring[2 * a + 1], by = ring[2 * b + 1];
                if ((ay > y) !== (by > y)) {
                    const ax = ring[2 * a], bx = ring[2 * b];
                    if (x < (bx - ax) * (y - ay) / (by - ay) + ax) inside = !inside;
                }
            }
            if (inside !== (r === 0)) return false;
        }
        return true;
    }

    _rings(offset) {
        const v = this.view;
        const nRings = v.getUint16(offset, true);
        let p = offset + 2;
        const rings = [];
        for (let i = 0; i < nRings; i++) {
            const n = v.getUint32(p, true);
            p += 4;
            const ring = new Int32Array(2 * n);
            for (let j = 0; j < 2 * n; j++, p += 4) ring[j] = v.getInt32(p, true);
            rings.push(ring);
        }
        return rings;
    }
}
