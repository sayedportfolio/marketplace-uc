<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MilestoneDatabaseValidator;
use App\Services\MilestoneService;
use Illuminate\Support\Facades\File;

class MilestoneDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'milestone:database 
                            {action : Action to perform (validate|compare|report)}
                            {--milestone=1 : Milestone number to validate}
                            {--from= : From milestone for comparison}
                            {--to= : To milestone for comparison}
                            {--output= : Output file path for report}
                            {--format=table : Output format (table|json|markdown)}';

    /**
     * The console command description.
     */
    protected $description = 'Validate database compatibility for milestone builds';

    protected $validator;
    protected $milestoneService;

    public function __construct(MilestoneDatabaseValidator $validator, MilestoneService $milestoneService)
    {
        parent::__construct();
        $this->validator = $validator;
        $this->milestoneService = $milestoneService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'validate':
                return $this->validateMilestone();
            case 'compare':
                return $this->compareMilestones();
            case 'report':
                return $this->generateReport();
            default:
                $this->error("Invalid action: {$action}");
                $this->info("Available actions: validate, compare, report");
                return 1;
        }
    }

    /**
     * Validate database compatibility for a milestone
     */
    protected function validateMilestone(): int
    {
        $milestone = $this->option('milestone');
        
        if (!$milestone || $milestone < 1 || $milestone > 6) {
            $this->error('Please specify a valid milestone number (1-6)');
            return 1;
        }

        $this->info("Validating database compatibility for Milestone {$milestone}...");
        $this->newLine();

        try {
            $result = $this->validator->validateMilestone($milestone);
            
            // Display milestone info
            $this->info("Milestone: {$result['milestone']['name']}");
            $this->info("Description: {$result['milestone']['description']}");
            $this->newLine();

            // Display validation summary
            $summary = $result['validation_summary'];
            $this->displayValidationSummary($summary);

            // Display errors
            if (!empty($result['errors'])) {
                $this->error('Database Validation Errors:');
                foreach ($result['errors'] as $error) {
                    $this->line("  ❌ {$error}");
                }
                $this->newLine();
            }

            // Display warnings
            if (!empty($result['warnings'])) {
                $this->warn('Database Validation Warnings:');
                foreach ($result['warnings'] as $warning) {
                    $this->line("  ⚠️  {$warning}");
                }
                $this->newLine();
            }

            // Display info messages
            if (!empty($result['info']) && $this->option('verbose')) {
                $this->info('Validation Details:');
                foreach ($result['info'] as $info) {
                    $this->line("  ℹ️  {$info}");
                }
                $this->newLine();
            }

            // Display required migrations
            if (!empty($result['required_migrations'])) {
                $this->displayRequiredMigrations($result['required_migrations']);
            }

            // Display recommendations
            if (!empty($summary['recommendations'])) {
                $this->info('Recommendations:');
                foreach ($summary['recommendations'] as $recommendation) {
                    $this->line("  💡 {$recommendation}");
                }
                $this->newLine();
            }

            // Final status
            if ($result['valid']) {
                $this->info('✅ Database is compatible with Milestone ' . $milestone);
                return 0;
            } else {
                $this->error('❌ Database compatibility issues found for Milestone ' . $milestone);
                return 1;
            }

        } catch (\Exception $e) {
            $this->error('Validation failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Compare database schemas between milestones
     */
    protected function compareMilestones(): int
    {
        $from = $this->option('from');
        $to = $this->option('to');

        if (!$from || !$to) {
            $this->error('Please specify both --from and --to milestone numbers');
            return 1;
        }

        if ($from < 1 || $from > 6 || $to < 1 || $to > 6) {
            $this->error('Milestone numbers must be between 1 and 6');
            return 1;
        }

        $this->info("Comparing database schemas from Milestone {$from} to Milestone {$to}...");
        $this->newLine();

        try {
            $comparison = $this->validator->compareSchemas($from, $to);
            
            $this->displaySchemaComparison($comparison);

            if ($comparison['migration_required']) {
                $this->warn('⚠️  Database migration required when upgrading from Milestone ' . $from . ' to Milestone ' . $to);
                return 1;
            } else {
                $this->info('✅ No database migration required');
                return 0;
            }

        } catch (\Exception $e) {
            $this->error('Schema comparison failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Generate compatibility report
     */
    protected function generateReport(): int
    {
        $milestone = $this->option('milestone');
        $outputFile = $this->option('output');
        $format = $this->option('format');

        if (!$milestone || $milestone < 1 || $milestone > 6) {
            $this->error('Please specify a valid milestone number (1-6)');
            return 1;
        }

        $this->info("Generating database compatibility report for Milestone {$milestone}...");

        try {
            $report = $this->validator->generateCompatibilityReport($milestone);
            
            if ($outputFile) {
                $this->saveReport($report, $outputFile, $format);
                $this->info("Report saved to: {$outputFile}");
            } else {
                $this->displayReport($report, $format);
            }

            return 0;

        } catch (\Exception $e) {
            $this->error('Report generation failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Display validation summary
     */
    protected function displayValidationSummary(array $summary): void
    {
        $this->info('Validation Summary:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Errors', $summary['total_errors']],
                ['Warnings', $summary['total_warnings']],
                ['Info Messages', $summary['total_info']],
                ['Status', $summary['validation_status']]
            ]
        );
        $this->newLine();
    }

    /**
     * Display required migrations
     */
    protected function displayRequiredMigrations(array $migrations): void
    {
        $this->info('Required Migrations:');
        
        $tableData = [];
        foreach ($migrations as $migration) {
            $tableData[] = [
                $migration['name'],
                $migration['feature'],
                'Milestone ' . $migration['milestone']
            ];
        }

        $this->table(['Migration', 'Feature', 'Milestone'], $tableData);
        $this->newLine();
    }

    /**
     * Display schema comparison
     */
    protected function displaySchemaComparison(array $comparison): void
    {
        $this->info("Schema Changes from Milestone {$comparison['from_milestone']} to {$comparison['to_milestone']}:");
        $this->newLine();

        if (!empty($comparison['new_tables'])) {
            $this->info('New Tables:');
            foreach ($comparison['new_tables'] as $table => $definition) {
                $this->line("  + {$table}");
                if (isset($definition['columns'])) {
                    foreach ($definition['columns'] as $column => $type) {
                        $this->line("    - {$column} ({$type})");
                    }
                }
            }
            $this->newLine();
        }

        if (!empty($comparison['removed_tables'])) {
            $this->warn('Removed Tables:');
            foreach ($comparison['removed_tables'] as $table => $definition) {
                $this->line("  - {$table}");
            }
            $this->newLine();
        }

        if (!empty($comparison['modified_tables'])) {
            $this->info('Modified Tables:');
            foreach ($comparison['modified_tables'] as $table => $changes) {
                $this->line("  ~ {$table}");
                
                if (!empty($changes['new_columns'])) {
                    foreach ($changes['new_columns'] as $column) {
                        $this->line("    + {$column}");
                    }
                }
                
                if (!empty($changes['removed_columns'])) {
                    foreach ($changes['removed_columns'] as $column) {
                        $this->line("    - {$column}");
                    }
                }
            }
            $this->newLine();
        }

        if (empty($comparison['new_tables']) && empty($comparison['removed_tables']) && empty($comparison['modified_tables'])) {
            $this->info('No schema changes detected.');
        }
    }

    /**
     * Display report
     */
    protected function displayReport(array $report, string $format): void
    {
        switch ($format) {
            case 'json':
                $this->line(json_encode($report, JSON_PRETTY_PRINT));
                break;
            case 'markdown':
                $this->displayMarkdownReport($report);
                break;
            default:
                $this->displayTableReport($report);
        }
    }

    /**
     * Display report in table format
     */
    protected function displayTableReport(array $report): void
    {
        $this->info("Database Compatibility Report - Milestone {$report['milestone']}");
        $this->info("Milestone: {$report['milestone_name']}");
        $this->info("Generated: {$report['generated_at']}");
        $this->newLine();

        $this->table(
            ['Metric', 'Value'],
            [
                ['Database Compatible', $report['database_compatible'] ? 'Yes' : 'No'],
                ['Total Errors', $report['summary']['total_errors']],
                ['Total Warnings', $report['summary']['total_warnings']],
                ['Validation Status', $report['summary']['validation_status']]
            ]
        );

        if (!empty($report['errors'])) {
            $this->newLine();
            $this->error('Errors:');
            foreach ($report['errors'] as $error) {
                $this->line("  ❌ {$error}");
            }
        }

        if (!empty($report['warnings'])) {
            $this->newLine();
            $this->warn('Warnings:');
            foreach ($report['warnings'] as $warning) {
                $this->line("  ⚠️  {$warning}");
            }
        }

        if (!empty($report['recommendations'])) {
            $this->newLine();
            $this->info('Recommendations:');
            foreach ($report['recommendations'] as $recommendation) {
                $this->line("  💡 {$recommendation}");
            }
        }
    }

    /**
     * Display report in markdown format
     */
    protected function displayMarkdownReport(array $report): void
    {
        $markdown = "# Database Compatibility Report - Milestone {$report['milestone']}\n\n";
        $markdown .= "**Milestone:** {$report['milestone_name']}\n";
        $markdown .= "**Generated:** {$report['generated_at']}\n";
        $markdown .= "**Database Compatible:** " . ($report['database_compatible'] ? 'Yes' : 'No') . "\n\n";

        $markdown .= "## Summary\n\n";
        $markdown .= "- **Total Errors:** {$report['summary']['total_errors']}\n";
        $markdown .= "- **Total Warnings:** {$report['summary']['total_warnings']}\n";
        $markdown .= "- **Validation Status:** {$report['summary']['validation_status']}\n\n";

        if (!empty($report['errors'])) {
            $markdown .= "## Errors\n\n";
            foreach ($report['errors'] as $error) {
                $markdown .= "- ❌ {$error}\n";
            }
            $markdown .= "\n";
        }

        if (!empty($report['warnings'])) {
            $markdown .= "## Warnings\n\n";
            foreach ($report['warnings'] as $warning) {
                $markdown .= "- ⚠️ {$warning}\n";
            }
            $markdown .= "\n";
        }

        if (!empty($report['recommendations'])) {
            $markdown .= "## Recommendations\n\n";
            foreach ($report['recommendations'] as $recommendation) {
                $markdown .= "- 💡 {$recommendation}\n";
            }
            $markdown .= "\n";
        }

        $this->line($markdown);
    }

    /**
     * Save report to file
     */
    protected function saveReport(array $report, string $outputFile, string $format): void
    {
        $content = '';

        switch ($format) {
            case 'json':
                $content = json_encode($report, JSON_PRETTY_PRINT);
                break;
            case 'markdown':
                $content = $this->generateMarkdownContent($report);
                break;
            default:
                $content = $this->generateTextContent($report);
        }

        File::put($outputFile, $content);
    }

    /**
     * Generate markdown content for file
     */
    protected function generateMarkdownContent(array $report): string
    {
        $markdown = "# Database Compatibility Report - Milestone {$report['milestone']}\n\n";
        $markdown .= "**Milestone:** {$report['milestone_name']}\n";
        $markdown .= "**Generated:** {$report['generated_at']}\n";
        $markdown .= "**Database Compatible:** " . ($report['database_compatible'] ? 'Yes' : 'No') . "\n\n";

        $markdown .= "## Summary\n\n";
        $markdown .= "- **Total Errors:** {$report['summary']['total_errors']}\n";
        $markdown .= "- **Total Warnings:** {$report['summary']['total_warnings']}\n";
        $markdown .= "- **Validation Status:** {$report['summary']['validation_status']}\n\n";

        if (!empty($report['errors'])) {
            $markdown .= "## Errors\n\n";
            foreach ($report['errors'] as $error) {
                $markdown .= "- ❌ {$error}\n";
            }
            $markdown .= "\n";
        }

        if (!empty($report['warnings'])) {
            $markdown .= "## Warnings\n\n";
            foreach ($report['warnings'] as $warning) {
                $markdown .= "- ⚠️ {$warning}\n";
            }
            $markdown .= "\n";
        }

        if (!empty($report['recommendations'])) {
            $markdown .= "## Recommendations\n\n";
            foreach ($report['recommendations'] as $recommendation) {
                $markdown .= "- 💡 {$recommendation}\n";
            }
            $markdown .= "\n";
        }

        return $markdown;
    }

    /**
     * Generate text content for file
     */
    protected function generateTextContent(array $report): string
    {
        $content = "Database Compatibility Report - Milestone {$report['milestone']}\n";
        $content .= str_repeat('=', 60) . "\n\n";
        $content .= "Milestone: {$report['milestone_name']}\n";
        $content .= "Generated: {$report['generated_at']}\n";
        $content .= "Database Compatible: " . ($report['database_compatible'] ? 'Yes' : 'No') . "\n\n";

        $content .= "Summary:\n";
        $content .= "- Total Errors: {$report['summary']['total_errors']}\n";
        $content .= "- Total Warnings: {$report['summary']['total_warnings']}\n";
        $content .= "- Validation Status: {$report['summary']['validation_status']}\n\n";

        if (!empty($report['errors'])) {
            $content .= "Errors:\n";
            foreach ($report['errors'] as $error) {
                $content .= "- {$error}\n";
            }
            $content .= "\n";
        }

        if (!empty($report['warnings'])) {
            $content .= "Warnings:\n";
            foreach ($report['warnings'] as $warning) {
                $content .= "- {$warning}\n";
            }
            $content .= "\n";
        }

        if (!empty($report['recommendations'])) {
            $content .= "Recommendations:\n";
            foreach ($report['recommendations'] as $recommendation) {
                $content .= "- {$recommendation}\n";
            }
            $content .= "\n";
        }

        return $content;
    }
}
