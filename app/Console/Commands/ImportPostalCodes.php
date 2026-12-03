<?php

namespace App\Console\Commands;

use App\Models\PostalCode;
use App\Support\NigerianLocations;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportPostalCodes extends Command
{
    protected $signature = 'postal-codes:import
        {file? : Path to a CSV file}
        {--source=supermx1 : Source label stored on each row}
        {--country=Nigeria : Country label}
        {--confidence=low : Confidence label stored on each row}
        {--download : Download the public supermx1 dataset when no file is given}
        {--append : Keep existing rows for this source instead of replacing them}';

    protected $description = 'Import Nigerian postal codes into the postal_codes table';

    /**
     * Column aliases accepted in the CSV header (all compared case-insensitively).
     */
    private const COLUMN_ALIASES = [
        'state' => ['state', 'state name'],
        'lga' => ['lga', 'local government', 'local government area', 'local govt'],
        'area' => ['locality', 'town', 'city', 'area', 'area name'],
        'ward' => ['district/ward', 'district', 'ward'],
        'postal_code' => ['postal code', 'postal_code', 'postcode', 'zip', 'zip code', 'code'],
        'latitude' => ['latitude', 'lat'],
        'longitude' => ['longitude', 'lng', 'lon', 'long'],
    ];

    public function handle()
    {
        $source = (string) $this->option('source');
        $country = (string) $this->option('country');
        $confidence = (string) $this->option('confidence');

        $path = $this->argument('file');

        if (!$path && $this->option('download')) {
            $path = $this->downloadDataset();
        }

        if (!$path || !is_file($path)) {
            $this->error('No CSV file found. Pass a file path or use --download.');
            return 1;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error("Unable to open {$path}");
            return 1;
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            $this->error('The CSV file is empty.');
            fclose($handle);
            return 1;
        }

        // Strip a UTF-8 BOM from the first header cell.
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $map = $this->mapColumns($header);

        if (!isset($map['state'], $map['postal_code'])) {
            $this->error('CSV must contain at least a state column and a postal code column.');
            fclose($handle);
            return 1;
        }

        if (!$this->option('append')) {
            $deleted = PostalCode::where('source', $source)->delete();
            if ($deleted > 0) {
                $this->line("Removed {$deleted} existing row(s) for source [{$source}].");
            }
        }

        $now = now();
        $buffer = [];
        $imported = 0;
        $skipped = 0;

        $flush = function () use (&$buffer, &$imported) {
            if (empty($buffer)) {
                return;
            }

            foreach (array_chunk($buffer, 500) as $chunk) {
                PostalCode::insert($chunk);
            }

            $imported += count($buffer);
            $buffer = [];
        };

        while (($row = fgetcsv($handle)) !== false) {
            $state = NigerianLocations::canonicalState($this->value($row, $map, 'state'));
            $postalCode = trim((string) $this->value($row, $map, 'postal_code'));

            if ($state === null || $postalCode === '') {
                $skipped++;
                continue;
            }

            $lga = NigerianLocations::canonicalLga($state, $this->value($row, $map, 'lga'));

            $buffer[] = [
                'country' => $country,
                'state' => $state,
                'lga' => $lga ?: 'Unknown',
                'area' => $this->clean($this->value($row, $map, 'area')),
                'ward' => $this->clean($this->value($row, $map, 'ward')),
                'postal_code' => $postalCode,
                'latitude' => $this->numeric($this->value($row, $map, 'latitude')),
                'longitude' => $this->numeric($this->value($row, $map, 'longitude')),
                'source' => $source,
                'confidence' => $confidence,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($buffer) >= 500) {
                $flush();
            }
        }

        fclose($handle);
        $flush();

        $this->info("Imported {$imported} postal code row(s) from [{$source}].");

        if ($skipped > 0) {
            $this->warn("Skipped {$skipped} row(s) without a state or postal code.");
        }

        $this->line('Note: these codes are provisional. Validate against NIPOST for authoritative data.');

        return 0;
    }

    /**
     * Map CSV headers to our internal field names.
     */
    private function mapColumns(array $header): array
    {
        $normalized = [];

        foreach ($header as $index => $name) {
            $normalized[$this->normalizeHeader($name)] = $index;
        }

        $map = [];

        foreach (self::COLUMN_ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                if (isset($normalized[$alias])) {
                    $map[$field] = $normalized[$alias];
                    break;
                }
            }
        }

        return $map;
    }

    private function normalizeHeader(?string $name): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', (string) $name)));
    }

    private function value(array $row, array $map, string $field)
    {
        if (!isset($map[$field])) {
            return null;
        }

        return $row[$map[$field]] ?? null;
    }

    private function clean($value): ?string
    {
        return NigerianLocations::squish(is_string($value) ? $value : null);
    }

    private function numeric($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * Download the public supermx1 dataset to storage/app.
     */
    private function downloadDataset(): ?string
    {
        $url = 'https://raw.githubusercontent.com/supermx1/nigerian-postcodes-and-geolocation/main/all-nigerian-postcodes.csv';
        $target = storage_path('app/nigerian-postcodes.csv');

        $this->line('Downloading public dataset (supermx1)...');

        $response = Http::timeout(120)->get($url);

        if (!$response->successful()) {
            $this->error('Download failed: HTTP ' . $response->status());
            return null;
        }

        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0755, true);
        }

        file_put_contents($target, $response->body());

        $this->line("Saved dataset to {$target}");

        return $target;
    }
}
