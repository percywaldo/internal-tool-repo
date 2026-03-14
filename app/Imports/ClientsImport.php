<?php

namespace App\Imports;

use App\Models\Client;
use App\Support\ClientServiceTypes;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ClientsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;

    public int $skippedCount = 0;

    /**
     * @var array<int, string>
     */
    public array $errors = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 for zero-based index, +1 for heading row

            $clientName = trim((string) $this->getValue($row, [
                'client_name',
                'name',
                'anme',
                'project',
            ]));
            $rawClientType = trim((string) $this->getValue($row, [
                'client_type',
                'type',
            ]));
            $rawActivity = trim((string) $this->getValue($row, [
                'activity',
                'status',
            ]));
            $clientType = $this->mapClientType($rawClientType, $rawActivity);
            $status = $this->mapStatus($rawActivity);
            $serviceType = $this->normalizeServiceType($rawClientType);

            $rowErrors = [];

            if ($clientName === '') {
                $rowErrors[] = 'client name is empty (expected client_name/name/anme/project column)';
            }

            if (! in_array($clientType, ['company', 'individual'], true)) {
                $rowErrors[] = 'client type could not be mapped';
            }

            if ($rawClientType !== '' && $serviceType === null) {
                $rowErrors[] = "unsupported service type '{$rawClientType}'";
            }

            if ($rowErrors !== []) {
                $this->skippedCount++;
                $this->errors[] = "Row {$rowNumber}: " . implode('; ', $rowErrors);

                continue;
            }

            Client::query()->create([
                'name' => $clientName,
                'client_type' => $clientType,
                'service_type' => $serviceType,
                'status' => $status,
            ]);

            $this->importedCount++;
        }
    }

    /**
     * @param  array<int, string>  $keys
     */
    protected function getValue(Collection $row, array $keys): string
    {
        foreach ($keys as $key) {
            if ($row->has($key) && filled($row->get($key))) {
                return (string) $row->get($key);
            }
        }

        return '';
    }

    protected function mapClientType(string $rawClientType, string $rawActivity): string
    {
        $type = strtolower(trim($rawClientType));
        $activity = strtolower(trim($rawActivity));

        if (in_array($type, ['company', 'individual'], true)) {
            return $type;
        }

        $individualKeywords = [
            'individual',
            'freelancer',
            'person',
            'private',
            'self employed',
            'self-employed',
        ];

        foreach ($individualKeywords as $keyword) {
            if (str_contains($type, $keyword) || str_contains($activity, $keyword)) {
                return 'individual';
            }
        }

        $companyKeywords = [
            'company',
            'client',
            'business',
            'development',
            'dev',
            'hosting',
            'maintenance',
            'seo',
            'active',
            'paused',
            'waiting',
            'estimation',
            'ended',
        ];

        foreach ($companyKeywords as $keyword) {
            if (str_contains($type, $keyword) || str_contains($activity, $keyword)) {
                return 'company';
            }
        }

        // Most imported customer datasets represent organizations unless clearly marked otherwise.
        return 'company';
    }

    protected function mapStatus(string $rawActivity): string
    {
        $activity = strtolower(trim($rawActivity));

        if ($activity === '') {
            return 'active';
        }

        $inactiveKeywords = [
            'paused',
            'passive',
            'ended',
            'inactive',
            'closed',
            'archived',
            'finished',
        ];

        foreach ($inactiveKeywords as $keyword) {
            if (str_contains($activity, $keyword)) {
                return 'inactive';
            }
        }

        return 'active';
    }

    protected function normalizeServiceType(string $rawClientType): ?string
    {
        return ClientServiceTypes::normalize($rawClientType);
    }
}
