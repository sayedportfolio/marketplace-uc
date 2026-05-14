<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Services\MilestoneService;

class MilestoneBuildService
{
    protected $milestoneService;
    protected $buildConfig;
    protected $excludePatterns;
    protected $includeBaseFiles;

    public function __construct(MilestoneService $milestoneService)
    {
        $this->milestoneService = $milestoneService;
        $this->buildConfig = config('milestones.build');
        $this->excludePatterns = $this->buildConfig['exclude_patterns'] ?? [];
        $this->includeBaseFiles = $this->buildConfig['include_base_files'] ?? [];
    }

    /**
     * Build milestone delivery package
     */
    public function buildMilestone(int $milestoneNumber, array $options = []): array
    {
        $startTime = microtime(true);
        
        try {
            // Get milestone configuration
            $milestone = $this->milestoneService->getMilestone($milestoneNumber);
            $buildConfig = $this->milestoneService->getBuildConfiguration($milestoneNumber);
            
            // Validate dependencies
            $this->validateDependencies($milestoneNumber);
            
            // Create build directory
            $buildDir = $this->createBuildDirectory($milestoneNumber, $options);
            
            // Copy files based on features
            $copyResult = $this->copyMilestoneFiles($milestoneNumber, $buildDir, $options);
            
            // Generate milestone-specific configuration
            $this->generateMilestoneConfig($milestoneNumber, $buildDir);
            
            // Create deployment scripts
            $this->createDeploymentScripts($milestoneNumber, $buildDir);
            
            // Generate build manifest
            $manifest = $this->generateBuildManifest($milestoneNumber, $buildDir, $copyResult);
            
            $endTime = microtime(true);
            $buildTime = round($endTime - $startTime, 2);
            
            Log::info("Milestone {$milestoneNumber} build completed", [
                'milestone' => $milestone['name'],
                'build_time' => $buildTime,
                'files_copied' => $copyResult['copied'],
                'build_directory' => $buildDir
            ]);
            
            return [
                'success' => true,
                'milestone' => $milestone,
                'build_directory' => $buildDir,
                'files_copied' => $copyResult['copied'],
                'files_skipped' => $copyResult['skipped'],
                'build_time' => $buildTime,
                'manifest' => $manifest
            ];
            
        } catch (\Exception $e) {
            Log::error("Milestone {$milestoneNumber} build failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'milestone_number' => $milestoneNumber
            ];
        }
    }

    /**
     * Validate milestone dependencies
     */
    protected function validateDependencies(int $milestoneNumber): void
    {
        $errors = $this->milestoneService->validateMilestoneDependencies($milestoneNumber);
        
        if (!empty($errors)) {
            throw new \InvalidArgumentException('Milestone dependencies validation failed: ' . implode(', ', $errors));
        }
    }

    /**
     * Create build directory structure
     */
    protected function createBuildDirectory(int $milestoneNumber, array $options = []): string
    {
        $timestamp = date('Y-m-d_H-i-s');
        $buildName = $options['build_name'] ?? "milestone_{$milestoneNumber}_{$timestamp}";
        $buildDir = $this->buildConfig['output_directory'] . '/' . $buildName;
        
        // Clean existing directory if force option is set
        if (isset($options['force']) && $options['force'] && File::exists($buildDir)) {
            File::deleteDirectory($buildDir);
        }
        
        // Create directory structure
        File::makeDirectory($buildDir, 0755, true);
        File::makeDirectory($buildDir . '/app', 0755, true);
        File::makeDirectory($buildDir . '/config', 0755, true);
        File::makeDirectory($buildDir . '/database', 0755, true);
        File::makeDirectory($buildDir . '/resources', 0755, true);
        File::makeDirectory($buildDir . '/routes', 0755, true);
        File::makeDirectory($buildDir . '/public', 0755, true);
        File::makeDirectory($buildDir . '/storage', 0755, true);
        File::makeDirectory($buildDir . '/bootstrap', 0755, true);
        
        return $buildDir;
    }

    /**
     * Copy milestone-specific files
     */
    protected function copyMilestoneFiles(int $milestoneNumber, string $buildDir, array $options = []): array
    {
        $copiedFiles = 0;
        $skippedFiles = 0;
        $errors = [];
        
        // Get all features up to this milestone
        $features = $this->getIncludedFeatures($milestoneNumber);
        
        // Copy base files first
        foreach ($this->includeBaseFiles as $baseFile) {
            $result = $this->copyFile($baseFile, $buildDir, 'base');
            if ($result['success']) {
                $copiedFiles++;
            } else {
                $skippedFiles++;
                $errors[] = $result['error'];
            }
        }
        
        // Copy feature-specific files
        foreach ($features as $featureId => $feature) {
            $featureResult = $this->copyFeatureFiles($feature, $buildDir, $featureId);
            $copiedFiles += $featureResult['copied'];
            $skippedFiles += $featureResult['skipped'];
            $errors = array_merge($errors, $featureResult['errors']);
        }
        
        // Copy shared resources
        $this->copySharedResources($buildDir);
        
        return [
            'copied' => $copiedFiles,
            'skipped' => $skippedFiles,
            'errors' => $errors
        ];
    }

    /**
     * Get all features included up to milestone
     */
    protected function getIncludedFeatures(int $milestoneNumber): array
    {
        $allFeatures = [];
        
        // Get features from all milestones up to target milestone
        for ($i = 1; $i <= $milestoneNumber; $i++) {
            $milestoneFeatures = $this->milestoneService->getMilestoneFeatures($i);
            $allFeatures = array_merge($allFeatures, $milestoneFeatures);
        }
        
        return $allFeatures;
    }

    /**
     * Copy files for a specific feature
     */
    protected function copyFeatureFiles(array $feature, string $buildDir, string $featureId): array
    {
        $copiedFiles = 0;
        $skippedFiles = 0;
        $errors = [];
        
        $components = $feature['components'] ?? [];
        $paths = config('milestones.paths');
        
        foreach ($components as $componentType => $componentList) {
            if ($componentType === 'views') {
                // Handle views with sub-types
                foreach ($componentList as $viewType => $viewFiles) {
                    $basePath = $paths['views'][$viewType] ?? '';
                    foreach ($viewFiles as $viewFile) {
                        $result = $this->copyFile($basePath . $viewFile, $buildDir, $featureId);
                        if ($result['success']) {
                            $copiedFiles++;
                        } else {
                            $skippedFiles++;
                            $errors[] = $result['error'];
                        }
                    }
                }
            } else {
                // Handle other component types
                $basePath = $paths[$componentType] ?? '';
                foreach ($componentList as $component) {
                    $filePath = $basePath . $component;
                    
                    // Add .php extension if not present and not a directory
                    if (!Str::contains($component, '.') && $componentType !== 'routes') {
                        $filePath .= '.php';
                    }
                    
                    $result = $this->copyFile($filePath, $buildDir, $featureId);
                    if ($result['success']) {
                        $copiedFiles++;
                    } else {
                        $skippedFiles++;
                        $errors[] = $result['error'];
                    }
                }
            }
        }
        
        return [
            'copied' => $copiedFiles,
            'skipped' => $skippedFiles,
            'errors' => $errors
        ];
    }

    /**
     * Copy a single file
     */
    protected function copyFile(string $relativePath, string $buildDir, string $context = ''): array
    {
        $sourcePath = base_path($relativePath);
        $targetPath = $buildDir . '/' . $relativePath;
        
        // Check if file should be excluded
        if ($this->shouldExcludeFile($relativePath)) {
            return [
                'success' => false,
                'error' => "File excluded by pattern: {$relativePath}"
            ];
        }
        
        // Check if source file exists
        if (!File::exists($sourcePath)) {
            return [
                'success' => false,
                'error' => "Source file not found: {$relativePath} (context: {$context})"
            ];
        }
        
        try {
            // Create target directory if needed
            $targetDir = dirname($targetPath);
            if (!File::exists($targetDir)) {
                File::makeDirectory($targetDir, 0755, true);
            }
            
            // Copy file
            File::copy($sourcePath, $targetPath);
            
            return [
                'success' => true,
                'source' => $sourcePath,
                'target' => $targetPath
            ];
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => "Failed to copy {$relativePath}: {$e->getMessage()}"
            ];
        }
    }

    /**
     * Check if file should be excluded
     */
    protected function shouldExcludeFile(string $filePath): bool
    {
        foreach ($this->excludePatterns as $pattern) {
            if (fnmatch($pattern, $filePath)) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Copy shared resources
     */
    protected function copySharedResources(string $buildDir): void
    {
        $sharedResources = [
            'public/css',
            'public/js', 
            'public/images',
            'public/fonts',
            'storage/app/public',
            'bootstrap/cache/.gitignore'
        ];
        
        foreach ($sharedResources as $resource) {
            $sourcePath = base_path($resource);
            $targetPath = $buildDir . '/' . $resource;
            
            if (File::exists($sourcePath)) {
                if (File::isDirectory($sourcePath)) {
                    File::copyDirectory($sourcePath, $targetPath);
                } else {
                    $targetDir = dirname($targetPath);
                    if (!File::exists($targetDir)) {
                        File::makeDirectory($targetDir, 0755, true);
                    }
                    File::copy($sourcePath, $targetPath);
                }
            }
        }
    }

    /**
     * Generate milestone-specific configuration
     */
    protected function generateMilestoneConfig(int $milestoneNumber, string $buildDir): void
    {
        $milestone = $this->milestoneService->getMilestone($milestoneNumber);
        $features = $this->getIncludedFeatures($milestoneNumber);
        
        $config = [
            'milestone' => $milestone,
            'features' => array_keys($features),
            'navigation' => config("milestones.navigation.{$milestoneNumber}"),
            'api_patterns' => config("milestones.api_patterns.{$milestoneNumber}"),
            'build_info' => [
                'built_at' => now()->toISOString(),
                'built_by' => 'MilestoneBuildService',
                'version' => $milestone['version'],
                'includes_features' => count($features)
            ]
        ];
        
        // Write milestone config
        File::put(
            $buildDir . '/milestone_config.json',
            json_encode($config, JSON_PRETTY_PRINT)
        );
        
        // Update .env for milestone
        $this->generateMilestoneEnv($milestoneNumber, $buildDir);
    }

    /**
     * Generate milestone-specific .env file
     */
    protected function generateMilestoneEnv(int $milestoneNumber, string $buildDir): void
    {
        $envPath = base_path('.env');
        $targetEnvPath = $buildDir . '/.env.milestone';
        
        if (File::exists($envPath)) {
            $envContent = File::get($envPath);
            
            // Update milestone-specific variables
            $envContent = preg_replace(
                '/^MILESTONE_MODE=.*$/m',
                'MILESTONE_MODE=true',
                $envContent
            );
            
            $envContent = preg_replace(
                '/^CURRENT_MILESTONE=.*$/m',
                "CURRENT_MILESTONE={$milestoneNumber}",
                $envContent
            );
            
            // Add milestone variables if not present
            if (!Str::contains($envContent, 'MILESTONE_MODE=')) {
                $envContent .= "\nMILESTONE_MODE=true";
            }
            
            if (!Str::contains($envContent, 'CURRENT_MILESTONE=')) {
                $envContent .= "\nCURRENT_MILESTONE={$milestoneNumber}";
            }
            
            File::put($targetEnvPath, $envContent);
        }
    }

    /**
     * Create deployment scripts
     */
    protected function createDeploymentScripts(int $milestoneNumber, string $buildDir): void
    {
        $milestone = $this->milestoneService->getMilestone($milestoneNumber);
        
        // Create deployment script
        $deployScript = $this->generateDeploymentScript($milestone, $buildDir);
        File::put($buildDir . '/deploy.sh', $deployScript);
        chmod($buildDir . '/deploy.sh', 0755);
        
        // Create Windows deployment script
        $deployBat = $this->generateWindowsDeploymentScript($milestone, $buildDir);
        File::put($buildDir . '/deploy.bat', $deployBat);
        
        // Create setup instructions
        $setupInstructions = $this->generateSetupInstructions($milestone);
        File::put($buildDir . '/SETUP.md', $setupInstructions);
    }

    /**
     * Generate deployment script
     */
    protected function generateDeploymentScript(array $milestone, string $buildDir): string
    {
        return <<<SCRIPT
#!/bin/bash

# HandyKea Milestone {$milestone['name']} Deployment Script
# Generated: " . date('Y-m-d H:i:s') . "

echo "Deploying HandyKea Milestone {$milestone['name']}..."

# Install dependencies
echo "Installing Composer dependencies..."
composer install --no-dev --optimize-autoloader

# Set up environment
if [ ! -f .env ]; then
    echo "Copying environment configuration..."
    cp .env.milestone .env
fi

# Generate application key if needed
php artisan key:generate --ansi

# Run migrations
echo "Running database migrations..."
php artisan migrate --force

# Clear and cache config
echo "Optimizing application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set permissions
echo "Setting file permissions..."
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Create storage link
php artisan storage:link

echo "Deployment completed successfully!"
echo "Milestone: {$milestone['name']}"
echo "Version: {$milestone['version']}"

SCRIPT;
    }

    /**
     * Generate Windows deployment script
     */
    protected function generateWindowsDeploymentScript(array $milestone, string $buildDir): string
    {
        return <<<SCRIPT
@echo off
echo Deploying HandyKea Milestone {$milestone['name']}...

echo Installing Composer dependencies...
composer install --no-dev --optimize-autoloader

if not exist .env (
    echo Copying environment configuration...
    copy .env.milestone .env
)

echo Generating application key...
php artisan key:generate --ansi

echo Running database migrations...
php artisan migrate --force

echo Optimizing application...
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo Creating storage link...
php artisan storage:link

echo Deployment completed successfully!
echo Milestone: {$milestone['name']}
echo Version: {$milestone['version']}

pause

SCRIPT;
    }

    /**
     * Generate setup instructions
     */
    protected function generateSetupInstructions(array $milestone): string
    {
        return <<<MARKDOWN
# HandyKea Milestone {$milestone['name']} - Setup Instructions

## Overview
This package contains the HandyKea marketplace application configured for **{$milestone['name']}** delivery.

**Milestone**: {$milestone['name']}
**Version**: {$milestone['version']}
**Duration**: Week {$milestone['start_week']} - {$milestone['end_week']}

## Quick Setup

### Prerequisites
- PHP 8.1 or higher
- Composer
- MySQL/MariaDB
- Web server (Apache/Nginx)

### Installation Steps

1. **Extract the package** to your web server directory

2. **Run the deployment script**:
   ```bash
   # Linux/Mac
   ./deploy.sh
   
   # Windows
   deploy.bat
   ```

3. **Configure your web server** to point to the `public` directory

4. **Update database configuration** in `.env` file:
   ```
   DB_DATABASE=your_database_name
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

5. **Run final setup**:
   ```bash
   php artisan migrate:fresh --seed
   ```

## Milestone Features

This build includes features up to Milestone {$milestone['name']}:

{$milestone['description']}

## Support

For technical support, please refer to the main project documentation or contact the development team.

## Important Notes

- This is a milestone build with limited features
- Some functionality may be disabled based on the current milestone
- Ensure all dependencies are met before deployment

---
Generated: " . date('Y-m-d H:i:s') . "

MARKDOWN;
    }

    /**
     * Generate build manifest
     */
    protected function generateBuildManifest(int $milestoneNumber, string $buildDir, array $copyResult): array
    {
        $milestone = $this->milestoneService->getMilestone($milestoneNumber);
        $features = $this->getIncludedFeatures($milestoneNumber);
        
        $manifest = [
            'milestone' => [
                'number' => $milestoneNumber,
                'name' => $milestone['name'],
                'version' => $milestone['version'],
                'description' => $milestone['description']
            ],
            'build' => [
                'created_at' => now()->toISOString(),
                'build_directory' => $buildDir,
                'files_copied' => $copyResult['copied'],
                'files_skipped' => $copyResult['skipped'],
                'errors_count' => count($copyResult['errors'])
            ],
            'features' => array_map(function($feature) {
                return [
                    'name' => $feature['name'],
                    'type' => $feature['type'],
                    'category' => $feature['category']
                ];
            }, $features),
            'navigation' => config("milestones.navigation.{$milestoneNumber}"),
            'api_patterns' => config("milestones.api_patterns.{$milestoneNumber}"),
            'errors' => $copyResult['errors']
        ];
        
        // Write manifest
        File::put(
            $buildDir . '/build_manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT)
        );
        
        return $manifest;
    }

    /**
     * Clean old builds
     */
    public function cleanOldBuilds(int $keepCount = 5): array
    {
        $buildDir = $this->buildConfig['output_directory'];
        
        if (!File::exists($buildDir)) {
            return ['cleaned' => 0, 'kept' => 0];
        }
        
        $directories = File::directories($buildDir);
        
        // Sort by modification time (newest first)
        usort($directories, function($a, $b) {
            return File::lastModified($b) - File::lastModified($a);
        });
        
        $cleaned = 0;
        $kept = 0;
        
        foreach ($directories as $index => $directory) {
            if ($index >= $keepCount) {
                File::deleteDirectory($directory);
                $cleaned++;
            } else {
                $kept++;
            }
        }
        
        return [
            'cleaned' => $cleaned,
            'kept' => $kept,
            'total_found' => count($directories)
        ];
    }
}
