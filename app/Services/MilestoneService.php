<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MilestoneService
{
    protected $config;
    protected $currentMilestone;

    public function __construct()
    {
        $this->config = Config::get('milestones');
        $this->currentMilestone = $this->config['current_milestone'];
    }

    /**
     * Get current milestone configuration
     */
    public function getCurrentMilestone(): array
    {
        return $this->getMilestone($this->currentMilestone);
    }

    /**
     * Get specific milestone configuration
     */
    public function getMilestone(int $milestoneNumber): array
    {
        if (!isset($this->config['milestones'][$milestoneNumber])) {
            throw new \InvalidArgumentException("Milestone {$milestoneNumber} not found");
        }

        return $this->config['milestones'][$milestoneNumber];
    }

    /**
     * Get all milestones
     */
    public function getAllMilestones(): array
    {
        return $this->config['milestones'];
    }

    /**
     * Check if milestone mode is enabled
     */
    public function isMilestoneMode(): bool
    {
        return $this->config['enabled'] ?? false;
    }

    /**
     * Get features for current milestone
     */
    public function getCurrentFeatures(): array
    {
        $milestone = $this->getCurrentMilestone();
        return $this->getFeatureDetails($milestone['features']);
    }

    /**
     * Get features for specific milestone
     */
    public function getMilestoneFeatures(int $milestoneNumber): array
    {
        $milestone = $this->getMilestone($milestoneNumber);
        return $this->getFeatureDetails($milestone['features']);
    }

    /**
     * Get all features up to current milestone (including dependencies)
     */
    public function getAvailableFeatures(): array
    {
        $availableFeatures = [];

        for ($i = 1; $i <= $this->currentMilestone; $i++) {
            $milestone = $this->getMilestone($i);
            $availableFeatures = array_merge($availableFeatures, $milestone['features']);
        }

        return array_unique($availableFeatures);
    }

    /**
     * Get feature details
     */
    protected function getFeatureDetails(array $featureIds): array
    {
        $features = [];

        foreach ($featureIds as $featureId) {
            if (isset($this->config['features'][$featureId])) {
                $features[$featureId] = $this->config['features'][$featureId];
            }
        }

        return $features;
    }

    /**
     * Check if a feature is available in current milestone
     */
    public function isFeatureAvailable(string $featureId): bool
    {
        $availableFeatures = $this->getAvailableFeatures();
        return in_array($featureId, $availableFeatures);
    }

    /**
     * Get enabled navigation items for current milestone
     */
    public function getEnabledNavigation(): array
    {
        $navigation = $this->config['navigation'][$this->currentMilestone] ?? [];
        return $navigation['enabled'] ?? [];
    }

    /**
     * Get disabled navigation items for current milestone
     */
    public function getDisabledNavigation(): array
    {
        $navigation = $this->config['navigation'][$this->currentMilestone] ?? [];
        return $navigation['disabled'] ?? [];
    }

    /**
     * Check if navigation item is enabled
     */
    public function isNavigationEnabled(string $navigationItem): bool
    {
        if (!$this->isMilestoneMode()) {
            return true;
        }

        $enabledItems = $this->getEnabledNavigation();
        return in_array($navigationItem, $enabledItems);
    }

    /**
     * Get enabled API patterns for current milestone
     */
    public function getEnabledApiPatterns(): array
    {
        $patterns = $this->config['api_patterns'][$this->currentMilestone] ?? [];
        return $patterns['enabled'] ?? [];
    }

    /**
     * Get disabled API patterns for current milestone
     */
    public function getDisabledApiPatterns(): array
    {
        $patterns = $this->config['api_patterns'][$this->currentMilestone] ?? [];
        return $patterns['disabled'] ?? [];
    }

    /**
     * Check if API endpoint is enabled
     */
    public function isApiEndpointEnabled(string $endpoint): bool
    {
        if (!$this->isMilestoneMode()) {
            return true;
        }

        $enabledPatterns = $this->getEnabledApiPatterns();
        $disabledPatterns = $this->getDisabledApiPatterns();

        // Check if explicitly disabled
        foreach ($disabledPatterns as $pattern) {
            if ($this->matchesPattern($endpoint, $pattern)) {
                return false;
            }
        }

        // Check if explicitly enabled
        foreach ($enabledPatterns as $pattern) {
            if ($this->matchesPattern($endpoint, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Match endpoint against pattern
     */
    protected function matchesPattern(string $endpoint, string $pattern): bool
    {
        // Handle wildcard patterns
        if ($pattern === '*') {
            return true;
        }

        // Handle patterns like /api/service_questions/* to also match /api/service_questions
        if (substr($pattern, -2) === '/*') {
            $basePattern = substr($pattern, 0, -2);
            if ($endpoint === $basePattern || strpos($endpoint, $basePattern . '/') === 0) {
                return true;
            }
        }

        // Convert pattern to regex
        $regex = str_replace(['*', '/'], ['.*', '\/'], $pattern);
        $regex = '/^' . $regex . '$/';

        return preg_match($regex, $endpoint);
    }

    /**
     * Validate milestone dependencies
     */
    public function validateMilestoneDependencies(int $milestoneNumber): array
    {
        $milestone = $this->getMilestone($milestoneNumber);
        $errors = [];

        foreach ($milestone['dependencies'] as $dependencyMilestone) {
            if ($dependencyMilestone >= $milestoneNumber) {
                $errors[] = "Milestone {$milestoneNumber} cannot depend on milestone {$dependencyMilestone}";
            }

            if (!isset($this->config['milestones'][$dependencyMilestone])) {
                $errors[] = "Dependency milestone {$dependencyMilestone} does not exist";
            }
        }

        return $errors;
    }

    /**
     * Get milestone build configuration
     */
    public function getBuildConfiguration(int $milestoneNumber): array
    {
        $milestone = $this->getMilestone($milestoneNumber);
        $features = $this->getMilestoneFeatures($milestoneNumber);

        $buildConfig = [
            'milestone' => $milestone,
            'features' => $features,
            'files_to_include' => $this->getFilesToInclude($milestoneNumber),
            'navigation' => $this->config['navigation'][$milestoneNumber] ?? [],
            'api_patterns' => $this->config['api_patterns'][$milestoneNumber] ?? [],
            'output_directory' => $this->config['build']['output_directory'] . "/milestone_{$milestoneNumber}",
        ];

        return $buildConfig;
    }

    /**
     * Get files to include in milestone build
     */
    protected function getFilesToInclude(int $milestoneNumber): array
    {
        $files = [];

        // Get all features up to this milestone
        $availableFeatures = [];
        for ($i = 1; $i <= $milestoneNumber; $i++) {
            $milestone = $this->getMilestone($i);
            $availableFeatures = array_merge($availableFeatures, $milestone['features']);
        }

        // Get files for each feature
        foreach ($availableFeatures as $featureId) {
            if (isset($this->config['features'][$featureId])) {
                $feature = $this->config['features'][$featureId];
                $files = array_merge($files, $this->getFeatureFiles($feature));
            }
        }

        // Add base files
        $files = array_merge($files, $this->config['build']['include_base_files']);

        return array_unique($files);
    }

    /**
     * Get files for a specific feature
     */
    protected function getFeatureFiles(array $feature): array
    {
        $files = [];
        $components = $feature['components'] ?? [];
        $paths = $this->config['paths'];

        foreach ($components as $componentType => $componentList) {
            if ($componentType === 'views') {
                // Handle views separately as they have sub-types
                foreach ($componentList as $viewType => $viewFiles) {
                    $basePath = $paths['views'][$viewType] ?? '';
                    foreach ($viewFiles as $viewFile) {
                        $files[] = $basePath . $viewFile;
                    }
                }
            } else {
                $basePath = $paths[$componentType] ?? '';
                foreach ($componentList as $component) {
                    $files[] = $basePath . $component . '.php';
                }
            }
        }

        return $files;
    }

    /**
     * Set current milestone
     */
    public function setCurrentMilestone(int $milestoneNumber): void
    {
        if (!isset($this->config['milestones'][$milestoneNumber])) {
            throw new \InvalidArgumentException("Milestone {$milestoneNumber} not found");
        }

        $this->currentMilestone = $milestoneNumber;

        // Update environment variable
        $this->updateEnvironmentVariable('CURRENT_MILESTONE', $milestoneNumber);

        // Clear cache
        Cache::forget('milestone_config');
    }

    /**
     * Update environment variable
     */
    protected function updateEnvironmentVariable(string $key, $value): void
    {
        $envFile = base_path('.env');

        if (File::exists($envFile)) {
            $content = File::get($envFile);

            if (Str::contains($content, $key . '=')) {
                $content = preg_replace(
                    '/^' . $key . '=.*$/m',
                    $key . '=' . $value,
                    $content
                );
            } else {
                $content .= "\n" . $key . '=' . $value;
            }

            File::put($envFile, $content);
        }
    }

    /**
     * Get milestone progress
     */
    public function getMilestoneProgress(): array
    {
        $milestones = $this->getAllMilestones();
        $progress = [];

        foreach ($milestones as $number => $milestone) {
            $progress[$number] = [
                'name' => $milestone['name'],
                'status' => $milestone['status'],
                'is_current' => $number === $this->currentMilestone,
                'is_completed' => $number < $this->currentMilestone,
                'is_available' => $number <= $this->currentMilestone,
                'features_count' => count($milestone['features']),
                'dependencies_met' => empty($this->validateMilestoneDependencies($number))
            ];
        }

        return $progress;
    }
}
