<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MilestoneConfigValidator
{
    protected $config;
    protected $errors = [];
    protected $warnings = [];

    public function __construct()
    {
        $this->config = config('milestones');
    }

    /**
     * Validate entire milestone configuration
     */
    public function validate(): array
    {
        $this->errors = [];
        $this->warnings = [];

        $this->validateBasicStructure();
        $this->validateMilestones();
        $this->validateFeatures();
        $this->validateNavigation();
        $this->validateApiPatterns();
        $this->validatePaths();
        $this->validateBuildConfig();

        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors,
            'warnings' => $this->warnings
        ];
    }

    /**
     * Validate basic configuration structure
     */
    protected function validateBasicStructure(): void
    {
        $requiredKeys = ['milestones', 'features', 'navigation', 'api_patterns', 'paths', 'build'];
        
        foreach ($requiredKeys as $key) {
            if (!isset($this->config[$key])) {
                $this->errors[] = "Missing required configuration key: {$key}";
            }
        }

        if (!is_bool($this->config['enabled'] ?? null)) {
            $this->warnings[] = "Configuration 'enabled' should be a boolean";
        }

        if (!is_numeric($this->config['current_milestone'] ?? null)) {
            $this->errors[] = "Configuration 'current_milestone' must be numeric";
        }
    }

    /**
     * Validate milestone configurations
     */
    protected function validateMilestones(): void
    {
        $milestones = $this->config['milestones'] ?? [];
        
        if (empty($milestones)) {
            $this->errors[] = "No milestones defined";
            return;
        }

        $milestoneNumbers = array_keys($milestones);
        
        // Check for sequential numbering
        sort($milestoneNumbers);
        for ($i = 0; $i < count($milestoneNumbers); $i++) {
            if ($milestoneNumbers[$i] !== $i + 1) {
                $this->warnings[] = "Milestone numbering is not sequential. Expected " . ($i + 1) . ", found " . $milestoneNumbers[$i];
            }
        }

        foreach ($milestones as $number => $milestone) {
            $this->validateMilestone($number, $milestone);
        }
    }

    /**
     * Validate individual milestone
     */
    protected function validateMilestone(int $number, array $milestone): void
    {
        $requiredFields = ['name', 'description', 'version', 'start_week', 'end_week', 'status', 'features'];
        
        foreach ($requiredFields as $field) {
            if (!isset($milestone[$field])) {
                $this->errors[] = "Milestone {$number} missing required field: {$field}";
            }
        }

        // Validate week ranges
        if (isset($milestone['start_week'], $milestone['end_week'])) {
            if ($milestone['start_week'] >= $milestone['end_week']) {
                $this->errors[] = "Milestone {$number} start_week must be less than end_week";
            }
        }

        // Validate status
        $validStatuses = ['pending', 'active', 'completed', 'cancelled'];
        if (isset($milestone['status']) && !in_array($milestone['status'], $validStatuses)) {
            $this->errors[] = "Milestone {$number} has invalid status: {$milestone['status']}";
        }

        // Validate dependencies
        if (isset($milestone['dependencies'])) {
            foreach ($milestone['dependencies'] as $dep) {
                if ($dep >= $number) {
                    $this->errors[] = "Milestone {$number} cannot depend on milestone {$dep} (circular or forward dependency)";
                }
            }
        }

        // Validate features exist
        if (isset($milestone['features'])) {
            foreach ($milestone['features'] as $featureId) {
                if (!isset($this->config['features'][$featureId])) {
                    $this->errors[] = "Milestone {$number} references undefined feature: {$featureId}";
                }
            }
        }
    }

    /**
     * Validate feature configurations
     */
    protected function validateFeatures(): void
    {
        $features = $this->config['features'] ?? [];
        
        foreach ($features as $featureId => $feature) {
            $this->validateFeature($featureId, $feature);
        }
    }

    /**
     * Validate individual feature
     */
    protected function validateFeature(string $featureId, array $feature): void
    {
        $requiredFields = ['name', 'description', 'type', 'category', 'milestones'];
        
        foreach ($requiredFields as $field) {
            if (!isset($feature[$field])) {
                $this->errors[] = "Feature {$featureId} missing required field: {$field}";
            }
        }

        // Validate type
        $validTypes = ['core', 'business', 'ui', 'integration'];
        if (isset($feature['type']) && !in_array($feature['type'], $validTypes)) {
            $this->warnings[] = "Feature {$featureId} has non-standard type: {$feature['type']}";
        }

        // Validate dependencies
        if (isset($feature['dependencies'])) {
            foreach ($feature['dependencies'] as $depId) {
                if (!isset($this->config['features'][$depId])) {
                    $this->errors[] = "Feature {$featureId} depends on undefined feature: {$depId}";
                }
                
                if ($depId === $featureId) {
                    $this->errors[] = "Feature {$featureId} cannot depend on itself";
                }
            }
        }

        // Validate milestones
        if (isset($feature['milestones'])) {
            foreach ($feature['milestones'] as $milestoneNum) {
                if (!isset($this->config['milestones'][$milestoneNum])) {
                    $this->errors[] = "Feature {$featureId} references undefined milestone: {$milestoneNum}";
                }
            }
        }

        // Validate components structure
        if (isset($feature['components'])) {
            $this->validateFeatureComponents($featureId, $feature['components']);
        }
    }

    /**
     * Validate feature components
     */
    protected function validateFeatureComponents(string $featureId, array $components): void
    {
        $validComponentTypes = ['controllers', 'models', 'middleware', 'routes', 'migrations', 'views', 'services', 'repositories'];
        
        foreach ($components as $componentType => $componentList) {
            if (!in_array($componentType, $validComponentTypes)) {
                $this->warnings[] = "Feature {$featureId} has non-standard component type: {$componentType}";
            }

            if ($componentType === 'views') {
                // Views have sub-types
                if (!is_array($componentList)) {
                    $this->errors[] = "Feature {$featureId} views component must be an array with sub-types";
                }
            } else {
                if (!is_array($componentList)) {
                    $this->errors[] = "Feature {$featureId} component {$componentType} must be an array";
                }
            }
        }
    }

    /**
     * Validate navigation configuration
     */
    protected function validateNavigation(): void
    {
        $navigation = $this->config['navigation'] ?? [];
        $milestones = $this->config['milestones'] ?? [];
        
        foreach ($milestones as $number => $milestone) {
            if (!isset($navigation[$number])) {
                $this->warnings[] = "No navigation configuration for milestone {$number}";
                continue;
            }

            $nav = $navigation[$number];
            
            if (!isset($nav['enabled']) || !is_array($nav['enabled'])) {
                $this->errors[] = "Milestone {$number} navigation must have 'enabled' array";
            }

            if (!isset($nav['disabled']) || !is_array($nav['disabled'])) {
                $this->errors[] = "Milestone {$number} navigation must have 'disabled' array";
            }
        }
    }

    /**
     * Validate API patterns configuration
     */
    protected function validateApiPatterns(): void
    {
        $apiPatterns = $this->config['api_patterns'] ?? [];
        $milestones = $this->config['milestones'] ?? [];
        
        foreach ($milestones as $number => $milestone) {
            if (!isset($apiPatterns[$number])) {
                $this->warnings[] = "No API patterns configuration for milestone {$number}";
                continue;
            }

            $patterns = $apiPatterns[$number];
            
            if (!isset($patterns['enabled']) || !is_array($patterns['enabled'])) {
                $this->errors[] = "Milestone {$number} API patterns must have 'enabled' array";
            }

            if (!isset($patterns['disabled']) || !is_array($patterns['disabled'])) {
                $this->errors[] = "Milestone {$number} API patterns must have 'disabled' array";
            }

            // Validate pattern syntax
            foreach ($patterns['enabled'] ?? [] as $pattern) {
                if (!$this->isValidApiPattern($pattern)) {
                    $this->warnings[] = "Milestone {$number} has potentially invalid API pattern: {$pattern}";
                }
            }
        }
    }

    /**
     * Validate API pattern syntax
     */
    protected function isValidApiPattern(string $pattern): bool
    {
        // Basic validation for API patterns
        return Str::startsWith($pattern, '/') || $pattern === '*';
    }

    /**
     * Validate paths configuration
     */
    protected function validatePaths(): void
    {
        $paths = $this->config['paths'] ?? [];
        
        $requiredPaths = ['controllers', 'models', 'middleware', 'routes', 'migrations', 'views'];
        
        foreach ($requiredPaths as $pathType) {
            if (!isset($paths[$pathType])) {
                $this->errors[] = "Missing path configuration for: {$pathType}";
            }
        }

        // Validate that paths exist
        foreach ($paths as $pathType => $pathValue) {
            if ($pathType === 'views') {
                // Views have sub-paths
                if (is_array($pathValue)) {
                    foreach ($pathValue as $viewType => $viewPath) {
                        if (!File::exists(base_path($viewPath))) {
                            $this->warnings[] = "Path does not exist: {$viewPath} (for {$pathType}.{$viewType})";
                        }
                    }
                }
            } else {
                if (is_string($pathValue) && !File::exists(base_path($pathValue))) {
                    $this->warnings[] = "Path does not exist: {$pathValue} (for {$pathType})";
                }
            }
        }
    }

    /**
     * Validate build configuration
     */
    protected function validateBuildConfig(): void
    {
        $buildConfig = $this->config['build'] ?? [];
        
        $requiredFields = ['output_directory', 'exclude_patterns', 'include_base_files'];
        
        foreach ($requiredFields as $field) {
            if (!isset($buildConfig[$field])) {
                $this->errors[] = "Build configuration missing required field: {$field}";
            }
        }

        // Validate output directory is writable
        if (isset($buildConfig['output_directory'])) {
            $outputDir = $buildConfig['output_directory'];
            
            if (!File::exists($outputDir)) {
                try {
                    File::makeDirectory($outputDir, 0755, true);
                } catch (\Exception $e) {
                    $this->errors[] = "Cannot create output directory: {$outputDir}";
                }
            } elseif (!File::isWritable($outputDir)) {
                $this->errors[] = "Output directory is not writable: {$outputDir}";
            }
        }

        // Validate base files exist
        foreach ($buildConfig['include_base_files'] ?? [] as $baseFile) {
            if (!File::exists(base_path($baseFile))) {
                $this->warnings[] = "Base file does not exist: {$baseFile}";
            }
        }
    }

    /**
     * Get validation summary
     */
    public function getValidationSummary(): array
    {
        $result = $this->validate();
        
        return [
            'status' => $result['valid'] ? 'valid' : 'invalid',
            'error_count' => count($result['errors']),
            'warning_count' => count($result['warnings']),
            'errors' => $result['errors'],
            'warnings' => $result['warnings'],
            'recommendations' => $this->getRecommendations()
        ];
    }

    /**
     * Get configuration recommendations
     */
    protected function getRecommendations(): array
    {
        $recommendations = [];
        
        // Check for common issues and suggest improvements
        $milestones = $this->config['milestones'] ?? [];
        
        if (count($milestones) > 10) {
            $recommendations[] = "Consider reducing the number of milestones for better manageability";
        }

        $features = $this->config['features'] ?? [];
        
        if (count($features) > 50) {
            $recommendations[] = "Large number of features detected. Consider grouping related features";
        }

        // Check for milestone balance
        $featureCounts = [];
        foreach ($milestones as $number => $milestone) {
            $featureCounts[$number] = count($milestone['features'] ?? []);
        }

        $avgFeatures = array_sum($featureCounts) / count($featureCounts);
        foreach ($featureCounts as $number => $count) {
            if ($count > $avgFeatures * 2) {
                $recommendations[] = "Milestone {$number} has significantly more features than average. Consider redistributing";
            }
        }

        return $recommendations;
    }
}
