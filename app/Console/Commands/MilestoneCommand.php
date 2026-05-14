<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\MilestoneService;
use App\Services\MilestoneBuildService;
use App\Services\MilestoneDependencyResolver;
use Illuminate\Support\Facades\File;

class MilestoneCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'milestone {action} {milestone?} {--force}';

    /**
     * The console command description.
     */
    protected $description = 'Manage milestone configurations and builds';

    protected $milestoneService;
    protected $buildService;
    protected $dependencyResolver;

    public function __construct(
        MilestoneService $milestoneService,
        MilestoneBuildService $buildService,
        MilestoneDependencyResolver $dependencyResolver
    ) {
        parent::__construct();
        $this->milestoneService = $milestoneService;
        $this->buildService = $buildService;
        $this->dependencyResolver = $dependencyResolver;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action');
        $milestone = $this->argument('milestone');

        switch ($action) {
            case 'list':
                $this->listMilestones();
                break;
            case 'current':
                $this->showCurrentMilestone();
                break;
            case 'set':
                $this->setMilestone($milestone);
                break;
            case 'build':
                $this->buildMilestone($milestone);
                break;
            case 'dependencies':
                $this->showDependencies($milestone);
                break;
            case 'clean':
                $this->cleanBuilds();
                break;
            case 'validate':
                $this->validateMilestone($milestone);
                break;
            case 'features':
                $this->showFeatures($milestone);
                break;
            case 'progress':
                $this->showProgress();
                break;
            default:
                $this->error("Unknown action: {$action}");
                $this->showHelp();
        }
    }

    /**
     * List all milestones
     */
    protected function listMilestones()
    {
        $milestones = $this->milestoneService->getAllMilestones();
        $current = $this->milestoneService->getCurrentMilestone();

        $this->info('Available Milestones:');
        $this->line('');

        $headers = ['#', 'Name', 'Status', 'Weeks', 'Features', 'Current'];
        $rows = [];

        foreach ($milestones as $number => $milestone) {
            $rows[] = [
                $number,
                $milestone['name'],
                $milestone['status'],
                "Week {$milestone['start_week']}-{$milestone['end_week']}",
                count($milestone['features']),
                $number === $current['id'] ? '✓' : ''
            ];
        }

        $this->table($headers, $rows);
    }

    /**
     * Show current milestone
     */
    protected function showCurrentMilestone()
    {
        $milestone = $this->milestoneService->getCurrentMilestone();
        
        $this->info("Current Milestone: {$milestone['name']}");
        $this->line("Description: {$milestone['description']}");
        $this->line("Version: {$milestone['version']}");
        $this->line("Status: {$milestone['status']}");
        $this->line("Duration: Week {$milestone['start_week']} - {$milestone['end_week']}");
        $this->line("Features: " . count($milestone['features']));
        
        if (!empty($milestone['dependencies'])) {
            $this->line("Dependencies: " . implode(', ', $milestone['dependencies']));
        }
    }

    /**
     * Set current milestone
     */
    protected function setMilestone($milestone)
    {
        if (!$milestone) {
            $this->error('Milestone number is required');
            return;
        }

        if (!is_numeric($milestone)) {
            $this->error('Milestone must be a number');
            return;
        }

        $milestoneNumber = (int) $milestone;

        try {
            $milestoneConfig = $this->milestoneService->getMilestone($milestoneNumber);
            
            if (!$this->option('force')) {
                $confirm = $this->confirm("Set current milestone to {$milestoneNumber}: {$milestoneConfig['name']}?");
                if (!$confirm) {
                    $this->info('Operation cancelled');
                    return;
                }
            }

            $this->milestoneService->setCurrentMilestone($milestoneNumber);
            $this->info("Current milestone set to {$milestoneNumber}: {$milestoneConfig['name']}");
            
        } catch (\Exception $e) {
            $this->error("Error setting milestone: {$e->getMessage()}");
        }
    }

    /**
     * Build milestone
     */
    protected function buildMilestone($milestone)
    {
        if (!$milestone) {
            $milestone = $this->milestoneService->getCurrentMilestone()['id'] ?? 1;
        }

        if (!is_numeric($milestone)) {
            $this->error('Milestone must be a number');
            return;
        }

        $milestoneNumber = (int) $milestone;

        try {
            $this->info("Building milestone {$milestoneNumber}...");
            
            // Validate dependencies first
            $validation = $this->dependencyResolver->validateMilestoneDependencies($milestoneNumber);
            if (!$validation['valid']) {
                $this->error("Milestone {$milestoneNumber} has dependency errors:");
                foreach ($validation['errors'] as $error) {
                    $this->line("  - {$error}");
                }
                return;
            }

            if (!empty($validation['warnings'])) {
                $this->warn("Milestone {$milestoneNumber} has warnings:");
                foreach ($validation['warnings'] as $warning) {
                    $this->line("  - {$warning}");
                }
            }

            // Build options
            $options = [
                'force' => $this->option('force'),
                'build_name' => $this->ask('Build name (optional)', null)
            ];

            // Start build process
            $progressBar = $this->output->createProgressBar(100);
            $progressBar->start();

            $result = $this->buildService->buildMilestone($milestoneNumber, $options);

            $progressBar->finish();
            $this->line('');

            if ($result['success']) {
                $this->info("✅ Milestone {$milestoneNumber} build completed successfully!");
                $this->line("📁 Build directory: {$result['build_directory']}");
                $this->line("📄 Files copied: {$result['files_copied']}");
                $this->line("⏱️  Build time: {$result['build_time']}s");
                
                if ($result['files_skipped'] > 0) {
                    $this->warn("⚠️  Files skipped: {$result['files_skipped']}");
                }

                // Show next steps
                $this->line('');
                $this->info('Next steps:');
                $this->line("1. Review the build in: {$result['build_directory']}");
                $this->line("2. Check SETUP.md for deployment instructions");
                $this->line("3. Run deploy.sh or deploy.bat to deploy");
                
            } else {
                $this->error("❌ Milestone {$milestoneNumber} build failed!");
                $this->line("Error: {$result['error']}");
            }
            
        } catch (\Exception $e) {
            $this->error("Error building milestone: {$e->getMessage()}");
        }
    }

    /**
     * Validate milestone
     */
    protected function validateMilestone($milestone)
    {
        if (!$milestone) {
            $this->error('Milestone number is required');
            return;
        }

        $milestoneNumber = (int) $milestone;

        try {
            $errors = $this->milestoneService->validateMilestoneDependencies($milestoneNumber);
            
            if (empty($errors)) {
                $this->info("Milestone {$milestoneNumber} validation passed ✓");
            } else {
                $this->error("Milestone {$milestoneNumber} validation failed:");
                foreach ($errors as $error) {
                    $this->line("  - {$error}");
                }
            }
            
        } catch (\Exception $e) {
            $this->error("Error validating milestone: {$e->getMessage()}");
        }
    }

    /**
     * Show features for milestone
     */
    protected function showFeatures($milestone)
    {
        if (!$milestone) {
            $milestone = $this->milestoneService->getCurrentMilestone()['id'] ?? 1;
        }

        $milestoneNumber = (int) $milestone;

        try {
            $features = $this->milestoneService->getMilestoneFeatures($milestoneNumber);
            $milestoneConfig = $this->milestoneService->getMilestone($milestoneNumber);
            
            $this->info("Features in Milestone {$milestoneNumber}: {$milestoneConfig['name']}");
            $this->line('');

            foreach ($features as $featureId => $feature) {
                $this->line("• {$feature['name']} ({$featureId})");
                $this->line("  Type: {$feature['type']} | Category: {$feature['category']}");
                if (!empty($feature['dependencies'])) {
                    $this->line("  Dependencies: " . implode(', ', $feature['dependencies']));
                }
                $this->line('');
            }
            
        } catch (\Exception $e) {
            $this->error("Error showing features: {$e->getMessage()}");
        }
    }

    /**
     * Show milestone progress
     */
    protected function showProgress()
    {
        $progress = $this->milestoneService->getMilestoneProgress();
        
        $this->info('Milestone Progress:');
        $this->line('');

        foreach ($progress as $number => $milestone) {
            $status = $milestone['is_current'] ? '[CURRENT]' : 
                     ($milestone['is_completed'] ? '[COMPLETED]' : '[PENDING]');
            
            $this->line("Milestone {$number}: {$milestone['name']} {$status}");
            $this->line("  Features: {$milestone['features_count']}");
            $this->line("  Dependencies Met: " . ($milestone['dependencies_met'] ? 'Yes' : 'No'));
            $this->line('');
        }
    }

    /**
     * Show dependencies for milestone
     */
    protected function showDependencies($milestone)
    {
        if (!$milestone) {
            $milestone = $this->milestoneService->getCurrentMilestone()['id'] ?? 1;
        }

        $milestoneNumber = (int) $milestone;

        try {
            $resolved = $this->dependencyResolver->resolveMilestoneDependencies($milestoneNumber);
            $milestoneConfig = $this->milestoneService->getMilestone($milestoneNumber);
            
            $this->info("Dependencies for Milestone {$milestoneNumber}: {$milestoneConfig['name']}");
            $this->line('');

            // Show dependency tree
            $tree = $resolved['dependency_tree'];
            foreach ($tree as $featureId => $feature) {
                $this->line("📦 {$feature['name']} ({$featureId})");
                
                if (!empty($feature['dependencies'])) {
                    $this->line("   ⬅️  Depends on: " . implode(', ', $feature['dependencies']));
                }
                
                if (!empty($feature['dependents'])) {
                    $this->line("   ➡️  Required by: " . implode(', ', $feature['dependents']));
                }
                
                $this->line('');
            }

            // Show build order
            $buildOrder = $this->dependencyResolver->getBuildOrder($milestoneNumber);
            $this->info("🔨 Build Order:");
            foreach ($buildOrder as $index => $featureId) {
                $feature = $tree[$featureId] ?? ['name' => $featureId];
                $this->line(sprintf("  %d. %s", $index + 1, $feature['name']));
            }
            
        } catch (\Exception $e) {
            $this->error("Error showing dependencies: {$e->getMessage()}");
        }
    }

    /**
     * Clean old builds
     */
    protected function cleanBuilds()
    {
        $keepCount = (int) $this->ask('How many recent builds to keep?', 5);
        
        if (!$this->option('force')) {
            $confirm = $this->confirm("Clean old builds, keeping {$keepCount} most recent?");
            if (!$confirm) {
                $this->info('Operation cancelled');
                return;
            }
        }

        try {
            $result = $this->buildService->cleanOldBuilds($keepCount);
            
            $this->info("🧹 Build cleanup completed!");
            $this->line("📁 Builds cleaned: {$result['cleaned']}");
            $this->line("📁 Builds kept: {$result['kept']}");
            $this->line("📁 Total found: {$result['total_found']}");
            
        } catch (\Exception $e) {
            $this->error("Error cleaning builds: {$e->getMessage()}");
        }
    }

    /**
     * Show help information
     */
    protected function showHelp()
    {
        $this->line('');
        $this->info('Available actions:');
        $this->line('  list                    List all milestones');
        $this->line('  current                 Show current milestone');
        $this->line('  set <milestone>         Set current milestone');
        $this->line('  build <milestone>       Build milestone files');
        $this->line('  validate <milestone>    Validate milestone dependencies');
        $this->line('  features <milestone>    Show milestone features');
        $this->line('  dependencies <milestone> Show milestone dependencies');
        $this->line('  progress                Show milestone progress');
        $this->line('  clean                   Clean old builds');
        $this->line('');
        $this->info('Options:');
        $this->line('  --force                 Skip confirmation prompts');
        $this->line('');
        $this->info('Examples:');
        $this->line('  php artisan milestone build 1');
        $this->line('  php artisan milestone dependencies 3');
        $this->line('  php artisan milestone clean --force');
    }
}
