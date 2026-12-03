<?php

namespace App\Services;

use RuntimeException;

/**
 * Resolves a latitude/longitude to an IANA time zone name, worldwide, offline.
 *
 * Uses resources/data/timezones.bin, built by scripts/build_tz_data.py from timezone-boundary-builder
 * (https://github.com/evansiroky/timezone-boundary-builder, (c) OpenStreetMap contributors, ODbL), with
 * borders simplified to about 500 m. Points in international waters resolve to an Etc/GMT±N zone.
 */
class TimezoneLookup
{
    private const SCALE = 100000;

    /** Beyond this distance (degrees) from every polygon a point counts as unresolvable. */
    private const GAP_TOLERANCE = 0.05;

    /** @var array<int,string>|null */
    private ?array $zones = null;

    /** @var array<int,array{0:int,1:int,2:int,3:int,4:int,5:int}>|null minLon,minLat,maxLon,maxLat,zone,offset */
    private ?array $index = null;

    private $fh = null;

    public function __construct(private ?string $path = null)
    {
        $this->path ??= resource_path('data/timezones.bin');
    }

    public function __destruct()
    {
        if ($this->fh) {
            fclose($this->fh);
        }
    }

    /** IANA zone name for the point, or null if it cannot be determined. */
    public function find(float $lat, float $lon): ?string
    {
        $this->load();
        $x = (int) round($lon * self::SCALE);
        $y = (int) round($lat * self::SCALE);

        $candidates = [];
        foreach ($this->index as $e) {
            if ($x >= $e[0] && $x <= $e[2] && $y >= $e[1] && $y <= $e[3]) {
                $candidates[] = $e;
            }
        }
        // Land zones before open-ocean Etc/GMT±N zones, whose polygons are large and may touch land borders.
        usort($candidates, fn ($a, $b) => str_starts_with($this->zones[$a[4]], 'Etc/') <=> str_starts_with($this->zones[$b[4]], 'Etc/'));

        foreach ($candidates as $e) {
            if ($this->contains($this->rings($e[5]), $x, $y)) {
                return $this->zones[$e[4]];
            }
        }

        return $this->nearest($x, $y);
    }

    /** Simplified borders leave hairline gaps between zones: fall back to the closest polygon edge. */
    private function nearest(int $x, int $y): ?string
    {
        $tol = (int) (self::GAP_TOLERANCE * self::SCALE);
        $best = null;
        $bestD = (float) $tol * $tol;
        foreach ($this->index as $e) {
            if ($x < $e[0] - $tol || $x > $e[2] + $tol || $y < $e[1] - $tol || $y > $e[3] + $tol) {
                continue;
            }
            foreach ($this->rings($e[5]) as $ring) {
                $n = count($ring) / 2;
                for ($i = 0; $i < $n - 1; $i++) {
                    $d = $this->segmentDistance2($x, $y, $ring[2 * $i], $ring[2 * $i + 1], $ring[2 * $i + 2], $ring[2 * $i + 3]);
                    if ($d < $bestD) {
                        $bestD = $d;
                        $best = $e[4];
                    }
                }
            }
        }

        return $best === null ? null : $this->zones[$best];
    }

    private function segmentDistance2(int $px, int $py, int $ax, int $ay, int $bx, int $by): float
    {
        $dx = $bx - $ax;
        $dy = $by - $ay;
        $len2 = $dx * $dx + $dy * $dy;
        $t = $len2 > 0 ? max(0, min(1, (($px - $ax) * $dx + ($py - $ay) * $dy) / $len2)) : 0;
        $cx = $ax + $t * $dx - $px;
        $cy = $ay + $t * $dy - $py;

        return $cx * $cx + $cy * $cy;
    }

    /** Inside the exterior ring (first) and not inside a hole; even-odd ray casting. */
    private function contains(array $rings, int $x, int $y): bool
    {
        foreach ($rings as $i => $ring) {
            $inside = false;
            $n = count($ring) / 2;
            for ($a = 0, $b = $n - 1; $a < $n; $b = $a++) {
                $ay = $ring[2 * $a + 1];
                $by = $ring[2 * $b + 1];
                if (($ay > $y) !== ($by > $y)) {
                    $ax = $ring[2 * $a];
                    $bx = $ring[2 * $b];
                    if ($x < ($bx - $ax) * ($y - $ay) / ($by - $ay) + $ax) {
                        $inside = ! $inside;
                    }
                }
            }
            if ($inside !== ($i === 0)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int,array<int,int>> rings as flat [lon, lat, lon, lat, ...] arrays */
    private function rings(int $offset): array
    {
        fseek($this->fh, $offset);
        $nRings = unpack('v', fread($this->fh, 2))[1];
        $rings = [];
        for ($i = 0; $i < $nRings; $i++) {
            $n = unpack('V', fread($this->fh, 4))[1];
            $rings[] = array_values(unpack('l'.(2 * $n), fread($this->fh, 8 * $n)));
        }

        return $rings;
    }

    private function load(): void
    {
        if ($this->index !== null) {
            return;
        }
        $this->fh = @fopen($this->path, 'rb') ?: throw new RuntimeException('Time zone data file is missing: '.$this->path);
        if (fread($this->fh, 4) !== 'TZB1') {
            throw new RuntimeException('Time zone data file is invalid.');
        }
        [$nZones, $nPolys] = array_values(unpack('V2', fread($this->fh, 8)));
        $this->zones = [];
        for ($i = 0; $i < $nZones; $i++) {
            $len = ord(fread($this->fh, 1));
            $this->zones[] = fread($this->fh, $len);
        }
        $raw = fread($this->fh, $nPolys * 22);
        $this->index = [];
        for ($i = 0; $i < $nPolys; $i++) {
            $u = unpack('l4a/vb/Vc', substr($raw, $i * 22, 22));
            $this->index[] = [$u['a1'], $u['a2'], $u['a3'], $u['a4'], $u['b'], $u['c']];
        }
    }
}
