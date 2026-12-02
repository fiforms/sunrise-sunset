<?php

namespace App\Console\Commands;

use App\Models\ZipCode;
use App\Services\TimezoneResolver;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use ZipArchive;

#[Signature('zips:import {--file= : Path to a GeoNames US.txt or US.zip (downloaded if omitted)}')]
#[Description('Import US ZIP code coordinates (GeoNames, CC BY 4.0) used for custom schedule locations')]
class ImportZipCodes extends Command
{
    private const URL = 'https://download.geonames.org/export/zip/US.zip';

    public function handle(TimezoneResolver $zones): int
    {
        $path = $this->option('file');

        if (! $path) {
            $path = storage_path('app/geonames-US.zip');
            $this->info('Downloading '.self::URL.' ...');
            $response = Http::timeout(120)->sink($path)->get(self::URL);
            if (! $response->successful()) {
                $this->error('Download failed (HTTP '.$response->status().').');

                return self::FAILURE;
            }
        }

        if (! is_file($path)) {
            $this->error("File not found: $path");

            return self::FAILURE;
        }

        $handle = $this->open($path);
        if (! $handle) {
            $this->error('Could not read the file (expected GeoNames US.txt or a zip containing it).');

            return self::FAILURE;
        }

        $count = 0;
        $batch = [];

        DB::transaction(function () use ($handle, $zones, &$count, &$batch) {
            ZipCode::query()->delete();

            while (($line = fgets($handle)) !== false) {
                $f = explode("\t", rtrim($line, "\r\n"));
                // country, zip, place, state name, state code, county, county code, ..., lat, lon, accuracy
                if (count($f) < 11 || ! preg_match('/^\d{5}$/', $f[1]) || $f[4] === '') {
                    continue;
                }

                $lat = (float) $f[9];
                $lon = (float) $f[10];
                $batch[] = [
                    'zip' => $f[1],
                    'city' => $f[2],
                    'state' => $f[4],
                    'county' => $f[5] !== '' ? $f[5] : null,
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'timezone' => $zones->resolve($f[4], $lon, $lat, $f[5]),
                ];
                $count++;

                if (count($batch) >= 500) {
                    ZipCode::query()->insert($batch);
                    $batch = [];
                }
            }

            if ($batch) {
                ZipCode::query()->insert($batch);
            }
        });

        fclose($handle);
        $this->info("Imported $count ZIP codes.");

        return self::SUCCESS;
    }

    /** @return resource|false */
    private function open(string $path)
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'zip') {
            return fopen($path, 'r');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true || $zip->locateName('US.txt') === false) {
            return false;
        }
        $zip->close();

        return fopen('zip://'.$path.'#US.txt', 'r');
    }
}
