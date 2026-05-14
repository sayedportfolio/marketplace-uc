<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Services\MilestoneService;

class MilestoneDatabaseValidator
{
    protected $milestoneService;
    protected $errors = [];
    protected $warnings = [];
    protected $info = [];

    public function __construct(MilestoneService $milestoneService)
    {
        $this->milestoneService = $milestoneService;
    }

    /**
     * Validate database compatibility for a milestone
     */
    public function validateMilestone(int $milestoneNumber): array
    {
        $this->errors = [];
        $this->warnings = [];
        $this->info = [];

        try {
            $milestone = $this->milestoneService->getMilestone($milestoneNumber);
            $features = $this->milestoneService->getMilestoneFeatures($milestoneNumber);

            // Get required migrations for this milestone
            $requiredMigrations = $this->getRequiredMigrations($milestoneNumber, $features);

            // Validate migrations exist
            $this->validateMigrationsExist($requiredMigrations);

            // Validate migration dependencies
            $this->validateMigrationDependencies($requiredMigrations);

            // Validate database schema compatibility
            $this->validateSchemaCompatibility($milestoneNumber, $features);

            // Validate foreign key constraints
            $this->validateForeignKeyConstraints($features);

            // Validate indexes and performance
            $this->validateIndexes($features);

            // Check for potential data migration issues
            $this->validateDataMigrationCompatibility($milestoneNumber);

            return [
                'valid' => empty($this->errors),
                'milestone' => $milestone,
                'errors' => $this->errors,
                'warnings' => $this->warnings,
                'info' => $this->info,
                'required_migrations' => $requiredMigrations,
                'validation_summary' => $this->generateValidationSummary()
            ];
        } catch (\Exception $e) {
            $this->errors[] = "Database validation failed: " . $e->getMessage();

            return [
                'valid' => false,
                'milestone' => $milestone ?? null,
                'errors' => $this->errors,
                'warnings' => $this->warnings,
                'info' => $this->info,
                'exception' => $e->getMessage()
            ];
        }
    }

    /**
     * Get required migrations for milestone features
     */
    protected function getRequiredMigrations(int $milestoneNumber, array $features): array
    {
        $migrations = [];

        // Get all features up to this milestone
        $allFeatures = [];
        for ($i = 1; $i <= $milestoneNumber; $i++) {
            $milestoneFeatures = $this->milestoneService->getMilestoneFeatures($i);
            $allFeatures = array_merge($allFeatures, $milestoneFeatures);
        }

        foreach ($allFeatures as $featureId => $feature) {
            if (isset($feature['components']['migrations'])) {
                foreach ($feature['components']['migrations'] as $migration) {
                    $migrations[] = [
                        'name' => $migration,
                        'feature' => $featureId,
                        'milestone' => $this->getFeatureMilestone($featureId)
                    ];
                }
            }
        }

        return $migrations;
    }

    /**
     * Get the milestone number for a feature
     */
    protected function getFeatureMilestone(string $featureId): int
    {
        $allMilestones = $this->milestoneService->getAllMilestones();

        foreach ($allMilestones as $number => $milestone) {
            if (in_array($featureId, $milestone['features'])) {
                return $number;
            }
        }

        return 1; // Default to milestone 1
    }

    /**
     * Validate that required migrations exist
     */
    protected function validateMigrationsExist(array $requiredMigrations): void
    {
        $migrationPath = database_path('migrations');
        $existingMigrations = File::files($migrationPath);
        $existingMigrationNames = [];

        foreach ($existingMigrations as $file) {
            $filename = $file->getFilename();
            if (Str::endsWith($filename, '.php')) {
                // Extract migration name from filename (remove timestamp and .php)
                $migrationName = preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $filename);
                $migrationName = str_replace('.php', '', $migrationName);
                $existingMigrationNames[] = $migrationName;
            }
        }

        foreach ($requiredMigrations as $migration) {
            $found = false;
            foreach ($existingMigrationNames as $existing) {
                if (
                    Str::contains($existing, $migration['name']) ||
                    Str::contains($migration['name'], $existing)
                ) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $this->errors[] = "Required migration not found: {$migration['name']} (Feature: {$migration['feature']})";
            } else {
                $this->info[] = "Migration found: {$migration['name']}";
            }
        }
    }

    /**
     * Validate migration dependencies
     */
    protected function validateMigrationDependencies(array $requiredMigrations): void
    {
        // Check if migrations are in correct order based on milestone dependencies
        $migrationsByMilestone = [];

        foreach ($requiredMigrations as $migration) {
            $milestone = $migration['milestone'];
            if (!isset($migrationsByMilestone[$milestone])) {
                $migrationsByMilestone[$milestone] = [];
            }
            $migrationsByMilestone[$milestone][] = $migration;
        }

        // Validate milestone order
        ksort($migrationsByMilestone);

        foreach ($migrationsByMilestone as $milestone => $migrations) {
            $milestoneData = $this->milestoneService->getMilestone($milestone);
            $dependencies = $milestoneData['dependencies'] ?? [];

            foreach ($dependencies as $depMilestone) {
                if (!isset($migrationsByMilestone[$depMilestone])) {
                    $this->warnings[] = "Milestone {$milestone} depends on milestone {$depMilestone} but no migrations found for dependency";
                }
            }
        }
    }

    /**
     * Validate database schema compatibility
     */
    protected function validateSchemaCompatibility(int $milestoneNumber, array $features): void
    {
        // Check if current database schema supports the milestone features
        $requiredTables = $this->getRequiredTables($features);

        foreach ($requiredTables as $table => $requirements) {
            if (!Schema::hasTable($table)) {
                $this->errors[] = "Required table missing: {$table}";
                continue;
            }

            // Check required columns
            if (isset($requirements['columns'])) {
                foreach ($requirements['columns'] as $column) {
                    if (!Schema::hasColumn($table, $column)) {
                        $this->errors[] = "Required column missing: {$table}.{$column}";
                    } else {
                        $this->info[] = "Column exists: {$table}.{$column}";
                    }
                }
            }

            // Check indexes
            if (isset($requirements['indexes'])) {
                $this->validateTableIndexes($table, $requirements['indexes']);
            }
        }
    }

    /**
     * Get required database tables for features
     */
    protected function getRequiredTables(array $features): array
    {
        $tables = [];

        // Define table requirements based on features (match actual HandyKea implementation)
        $tableDefinitions = [
            'auth-system' => [
                'users' => [
                    'columns' => ['id', 'name', 'email', 'password', 'email_verified_at'],
                    'indexes' => ['email_unique']
                ],
                'password_resets' => [
                    'columns' => ['email', 'token', 'created_at']
                ]
            ],
            'service-categories' => [
                'categories' => [
                    'columns' => ['id', 'name', 'description', 'color', 'parent_id'],
                    'indexes' => ['parent_id']
                ],
                'e_services' => [
                    'columns' => ['id', 'name', 'description', 'price', 'e_provider_id'],
                    'indexes' => ['e_provider_id']
                ],
                'e_service_categories' => [
                    'columns' => ['e_service_id', 'category_id'],
                    'indexes' => ['e_service_id', 'category_id']
                ]
            ],
            'booking-system' => [
                'bookings' => [
                    'columns' => ['id', 'user_id', 'e_service_id', 'status'],
                    'indexes' => ['user_id', 'e_service_id', 'status']
                ],
                'booking_statuses' => [
                    'columns' => ['id', 'name', 'description']
                ]
            ],
            'payment-gateway-integration' => [
                'payments' => [
                    'columns' => ['id', 'booking_id', 'amount', 'status'],
                    'indexes' => ['booking_id', 'status']
                ]
            ]
        ];

        foreach ($features as $featureId => $feature) {
            if (isset($tableDefinitions[$featureId])) {
                $tables = array_merge($tables, $tableDefinitions[$featureId]);
            }
        }

        return $tables;
    }

    /**
     * Validate table indexes
     */
    protected function validateTableIndexes(string $table, array $requiredIndexes): void
    {
        try {
            $indexes = DB::select("SHOW INDEX FROM {$table}");
            $existingIndexes = [];

            foreach ($indexes as $index) {
                $existingIndexes[] = $index->Key_name;
            }

            foreach ($requiredIndexes as $indexName) {
                $found = false;
                foreach ($existingIndexes as $existing) {
                    if (
                        Str::contains($existing, $indexName) ||
                        Str::contains($indexName, $existing)
                    ) {
                        $found = true;
                        break;
                    }
                }

                if (!$found) {
                    $this->warnings[] = "Recommended index missing: {$table}.{$indexName}";
                } else {
                    $this->info[] = "Index exists: {$table}.{$indexName}";
                }
            }
        } catch (\Exception $e) {
            $this->warnings[] = "Could not validate indexes for table {$table}: " . $e->getMessage();
        }
    }

    /**
     * Validate foreign key constraints
     */
    protected function validateForeignKeyConstraints(array $features): void
    {
        $foreignKeys = [
            'categories' => ['parent_id' => 'categories.id'],
            'e_services' => ['e_provider_id' => 'e_providers.id'],
            'e_service_categories' => [
                'e_service_id' => 'e_services.id',
                'category_id' => 'categories.id'
            ],
            'bookings' => [
                'user_id' => 'users.id',
                'e_service_id' => 'e_services.id'
            ],
            'payments' => ['booking_id' => 'bookings.id']
        ];

        foreach ($foreignKeys as $table => $constraints) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($constraints as $column => $reference) {
                if (Schema::hasColumn($table, $column)) {
                    [$refTable, $refColumn] = explode('.', $reference);

                    if (!Schema::hasTable($refTable)) {
                        $this->errors[] = "Foreign key reference table missing: {$refTable} (referenced by {$table}.{$column})";
                    } elseif (!Schema::hasColumn($refTable, $refColumn)) {
                        $this->errors[] = "Foreign key reference column missing: {$refTable}.{$refColumn} (referenced by {$table}.{$column})";
                    } else {
                        $this->info[] = "Foreign key reference valid: {$table}.{$column} -> {$reference}";
                    }
                }
            }
        }
    }

    /**
     * Validate indexes for performance
     */
    protected function validateIndexes(array $features): void
    {
        // Check for commonly needed indexes based on features
        $recommendedIndexes = [
            'users' => ['email', 'created_at'],
            'categories' => ['parent_id', 'created_at'],
            'e_services' => ['e_provider_id', 'created_at'],
            'bookings' => ['user_id', 'e_service_id', 'status', 'created_at'],
            'payments' => ['booking_id', 'status', 'created_at']
        ];

        foreach ($recommendedIndexes as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (Schema::hasColumn($table, $column)) {
                    // Check if index exists (simplified check)
                    try {
                        $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Column_name = ?", [$column]);
                        if (empty($indexes)) {
                            $this->warnings[] = "Consider adding index on {$table}.{$column} for better performance";
                        }
                    } catch (\Exception $e) {
                        // Ignore index check errors
                    }
                }
            }
        }
    }

    /**
     * Validate data migration compatibility
     */
    protected function validateDataMigrationCompatibility(int $milestoneNumber): void
    {
        // Check for potential data migration issues
        $this->validateExistingData();
        $this->validateDataTypes();
        $this->validateConstraints();
    }

    /**
     * Validate existing data won't conflict with milestone requirements
     */
    protected function validateExistingData(): void
    {
        try {
            // Check for orphaned records
            if (Schema::hasTable('bookings') && Schema::hasTable('users')) {
                $orphanedBookings = DB::table('bookings')
                    ->leftJoin('users', 'bookings.user_id', '=', 'users.id')
                    ->whereNull('users.id')
                    ->count();

                if ($orphanedBookings > 0) {
                    $this->warnings[] = "Found {$orphanedBookings} orphaned booking records without valid users";
                }
            }

            // Check for invalid status values
            if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'status')) {
                $invalidStatuses = DB::table('bookings')
                    ->whereNotIn('status', ['pending', 'confirmed', 'in_progress', 'completed', 'cancelled'])
                    ->count();

                if ($invalidStatuses > 0) {
                    $this->warnings[] = "Found {$invalidStatuses} bookings with invalid status values";
                }
            }
        } catch (\Exception $e) {
            $this->warnings[] = "Could not validate existing data: " . $e->getMessage();
        }
    }

    /**
     * Validate data types compatibility
     */
    protected function validateDataTypes(): void
    {
        try {
            // Check for potential data type issues
            $tables = ['users', 'categories', 'e_services', 'bookings', 'payments'];

            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    $columns = DB::select("DESCRIBE {$table}");

                    foreach ($columns as $column) {
                        // Check for potential issues with data types
                        if ($column->Field === 'email' && !Str::contains($column->Type, 'varchar')) {
                            $this->warnings[] = "Email column in {$table} should be VARCHAR type";
                        }

                        if (Str::contains($column->Field, '_at') && !Str::contains($column->Type, 'timestamp')) {
                            $this->warnings[] = "Timestamp column {$table}.{$column->Field} should be TIMESTAMP type";
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $this->warnings[] = "Could not validate data types: " . $e->getMessage();
        }
    }

    /**
     * Validate database constraints
     */
    protected function validateConstraints(): void
    {
        try {
            // Check for missing NOT NULL constraints on important fields
            $requiredNotNull = [
                'users' => ['name', 'email'],
                'categories' => ['name'],
                'e_services' => ['name', 'e_provider_id'],
                'bookings' => ['user_id', 'e_service_id', 'status']
            ];

            foreach ($requiredNotNull as $table => $columns) {
                if (!Schema::hasTable($table)) {
                    continue;
                }

                $tableColumns = DB::select("DESCRIBE {$table}");
                $columnInfo = [];

                foreach ($tableColumns as $col) {
                    $columnInfo[$col->Field] = $col->Null;
                }

                foreach ($columns as $column) {
                    if (isset($columnInfo[$column]) && $columnInfo[$column] === 'YES') {
                        $this->warnings[] = "Column {$table}.{$column} should have NOT NULL constraint";
                    }
                }
            }
        } catch (\Exception $e) {
            $this->warnings[] = "Could not validate constraints: " . $e->getMessage();
        }
    }

    /**
     * Generate validation summary
     */
    protected function generateValidationSummary(): array
    {
        return [
            'total_errors' => count($this->errors),
            'total_warnings' => count($this->warnings),
            'total_info' => count($this->info),
            'validation_status' => empty($this->errors) ? 'PASSED' : 'FAILED',
            'recommendations' => $this->generateRecommendations()
        ];
    }

    /**
     * Generate recommendations based on validation results
     */
    protected function generateRecommendations(): array
    {
        $recommendations = [];

        if (count($this->errors) > 0) {
            $recommendations[] = "Fix all database errors before deploying this milestone";
        }

        if (count($this->warnings) > 5) {
            $recommendations[] = "Consider addressing database warnings to improve performance and reliability";
        }

        if (count($this->warnings) === 0 && count($this->errors) === 0) {
            $recommendations[] = "Database schema is compatible with this milestone";
        }

        return $recommendations;
    }

    /**
     * Compare database schemas between milestones
     */
    public function compareSchemas(int $fromMilestone, int $toMilestone): array
    {
        $fromFeatures = $this->milestoneService->getMilestoneFeatures($fromMilestone);
        $toFeatures = $this->milestoneService->getMilestoneFeatures($toMilestone);

        $fromTables = $this->getRequiredTables($fromFeatures);
        $toTables = $this->getRequiredTables($toFeatures);

        $newTables = array_diff_key($toTables, $fromTables);
        $removedTables = array_diff_key($fromTables, $toTables);
        $modifiedTables = [];

        foreach ($toTables as $table => $requirements) {
            if (isset($fromTables[$table])) {
                $fromColumns = $fromTables[$table]['columns'] ?? [];
                $toColumns = $requirements['columns'] ?? [];

                $newColumns = array_diff($toColumns, $fromColumns);
                $removedColumns = array_diff($fromColumns, $toColumns);

                if (!empty($newColumns) || !empty($removedColumns)) {
                    $modifiedTables[$table] = [
                        'new_columns' => $newColumns,
                        'removed_columns' => $removedColumns
                    ];
                }
            }
        }

        return [
            'from_milestone' => $fromMilestone,
            'to_milestone' => $toMilestone,
            'new_tables' => $newTables,
            'removed_tables' => $removedTables,
            'modified_tables' => $modifiedTables,
            'migration_required' => !empty($newTables) || !empty($removedTables) || !empty($modifiedTables)
        ];
    }

    /**
     * Generate migration compatibility report
     */
    public function generateCompatibilityReport(int $milestoneNumber): array
    {
        $validation = $this->validateMilestone($milestoneNumber);

        $report = [
            'milestone' => $milestoneNumber,
            'milestone_name' => $validation['milestone']['name'] ?? 'Unknown',
            'generated_at' => now()->toISOString(),
            'database_compatible' => $validation['valid'],
            'summary' => $validation['validation_summary'],
            'errors' => $validation['errors'],
            'warnings' => $validation['warnings'],
            'required_migrations' => $validation['required_migrations'],
            'recommendations' => []
        ];

        // Add specific recommendations
        if (!$validation['valid']) {
            $report['recommendations'][] = "Database schema must be updated before deploying milestone {$milestoneNumber}";
            $report['recommendations'][] = "Run required migrations to ensure compatibility";
        }

        if (count($validation['warnings']) > 0) {
            $report['recommendations'][] = "Review and address database warnings for optimal performance";
        }

        if ($validation['valid'] && count($validation['warnings']) === 0) {
            $report['recommendations'][] = "Database is fully compatible with milestone {$milestoneNumber}";
        }

        return $report;
    }
}
