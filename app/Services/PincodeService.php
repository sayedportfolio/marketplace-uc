<?php

namespace App\Services;

use App\Models\Pincode;
use App\Models\EProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * PincodeService handles pincode management and provider matching logic.
 * 
 * Responsibilities:
 * - CSV import of pincodes
 * - Pincode validation
 * - Provider-pincode matching
 * - Coverage report generation
 */
class PincodeService
{
    /**
     * Import pincodes from CSV file.
     * 
     * CSV format: pincode, area_name, city, district, state
     * 
     * @param UploadedFile $csvFile
     * @return array ['success' => int, 'failed' => int, 'errors' => array]
     */
    public function importPincodes(UploadedFile $csvFile): array
    {
        $successCount = 0;
        $failedCount = 0;
        $errors = [];

        try {
            // Validate file type
            if ($csvFile->getClientOriginalExtension() !== 'csv') {
                throw new InvalidArgumentException('File must be a CSV file');
            }

            // Open and read CSV file
            $file = fopen($csvFile->getRealPath(), 'r');
            
            // Read header row
            $header = fgetcsv($file);
            
            // Validate CSV format
            $expectedHeaders = ['pincode', 'area_name', 'city', 'district', 'state'];
            if ($header !== $expectedHeaders) {
                throw new InvalidArgumentException(
                    'Invalid CSV format. Expected columns: ' . implode(', ', $expectedHeaders)
                );
            }

            $lineNumber = 1; // Start from 1 (header is line 0)
            
            // Process each row
            while (($row = fgetcsv($file)) !== false) {
                $lineNumber++;
                
                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                // Map row to data array
                $data = [
                    'pincode' => trim($row[0] ?? ''),
                    'area_name' => trim($row[1] ?? ''),
                    'city' => trim($row[2] ?? ''),
                    'district' => trim($row[3] ?? ''),
                    'state' => trim($row[4] ?? ''),
                    'is_active' => true,
                ];

                // Validate row data
                $validator = Validator::make($data, [
                    'pincode' => 'required|string|max:10|unique:pincodes,pincode',
                    'area_name' => 'required|string|max:255',
                    'city' => 'required|string|max:255',
                    'district' => 'required|string|max:255',
                    'state' => 'required|string|max:255',
                ]);

                if ($validator->fails()) {
                    $failedCount++;
                    $errors[] = [
                        'line' => $lineNumber,
                        'data' => $data,
                        'errors' => $validator->errors()->all(),
                    ];
                    continue;
                }

                // Insert pincode
                try {
                    Pincode::create($data);
                    $successCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    $errors[] = [
                        'line' => $lineNumber,
                        'data' => $data,
                        'errors' => [$e->getMessage()],
                    ];
                }
            }

            fclose($file);

            Log::info('Pincode CSV import completed', [
                'success' => $successCount,
                'failed' => $failedCount,
            ]);

            return [
                'success' => $successCount,
                'failed' => $failedCount,
                'errors' => $errors,
            ];

        } catch (\Exception $e) {
            Log::error('Pincode CSV import failed', [
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Validate if pincode exists and is active.
     * 
     * @param string $pincode
     * @return bool
     */
    public function validatePincode(string $pincode): bool
    {
        return Pincode::where('pincode', $pincode)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Get providers serving a specific pincode.
     * 
     * Returns only accepted and available providers.
     * 
     * @param string $pincode
     * @return Collection
     * @throws InvalidArgumentException if pincode is invalid
     */
    public function getProvidersForPincode(string $pincode): Collection
    {
        // Find pincode record
        $pincodeRecord = Pincode::where('pincode', $pincode)
            ->where('is_active', true)
            ->first();

        if (!$pincodeRecord) {
            throw new InvalidArgumentException('Invalid or inactive pincode: ' . $pincode);
        }

        // Get providers serving this pincode
        $providers = $pincodeRecord->providers()
            ->where('accepted', true)
            ->where('available', true)
            ->get();

        return $providers;
    }

    /**
     * Generate coverage report showing pincodes with/without providers.
     * 
     * @return array [
     *   'total_pincodes' => int,
     *   'pincodes_with_providers' => int,
     *   'pincodes_without_providers' => int,
     *   'pincodes_without_providers_list' => Collection
     * ]
     */
    public function getCoverageReport(): array
    {
        // Get all active pincodes
        $allPincodes = Pincode::where('is_active', true)->get();
        $totalPincodes = $allPincodes->count();

        // Get pincodes with at least one provider
        $pincodesWithProviders = Pincode::where('is_active', true)
            ->whereHas('providers', function ($query) {
                $query->where('accepted', true)
                    ->where('available', true);
            })
            ->count();

        // Get pincodes without providers
        $pincodesWithoutProviders = Pincode::where('is_active', true)
            ->whereDoesntHave('providers', function ($query) {
                $query->where('accepted', true)
                    ->where('available', true);
            })
            ->orWhereHas('providers', function ($query) {
                // Include pincodes where all providers are not accepted or not available
                $query->where(function ($q) {
                    $q->where('accepted', false)
                        ->orWhere('available', false);
                });
            })
            ->get();

        // Simplify: Get pincodes without any accepted and available providers
        $pincodesWithoutProvidersList = Pincode::where('is_active', true)
            ->get()
            ->filter(function ($pincode) {
                $acceptedProviders = $pincode->providers()
                    ->where('accepted', true)
                    ->where('available', true)
                    ->count();
                return $acceptedProviders === 0;
            });

        $pincodesWithoutProvidersCount = $pincodesWithoutProvidersList->count();

        return [
            'total_pincodes' => $totalPincodes,
            'pincodes_with_providers' => $pincodesWithProviders,
            'pincodes_without_providers' => $pincodesWithoutProvidersCount,
            'pincodes_without_providers_list' => $pincodesWithoutProvidersList,
        ];
    }
}
