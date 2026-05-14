<?php

namespace App\Services;

use Illuminate\Support\Collection;

class MilestoneDependencyResolver
{
    protected $features;
    protected $milestones;

    public function __construct()
    {
        $this->features = collect(config('milestones.features', []));
        $this->milestones = collect(config('milestones.milestones', []));
    }

    /**
     * Resolve dependencies for a milestone
     */
    public function resolveMilestoneDependencies(int $milestoneNumber): array
    {
        $milestone = $this->milestones->get($milestoneNumber);
        
        if (!$milestone) {
            throw new \InvalidArgumentException("Milestone {$milestoneNumber} not found");
        }

        $resolvedFeatures = [];
        $processedMilestones = [];

        // Process all milestones up to target milestone
        for ($i = 1; $i <= $milestoneNumber; $i++) {
            $currentMilestone = $this->milestones->get($i);
            if ($currentMilestone) {
                $milestoneFeatures = $this->resolveFeaturesForMilestone($i);
                $resolvedFeatures = array_merge($resolvedFeatures, $milestoneFeatures);
                $processedMilestones[] = $i;
            }
        }

        return [
            'milestone_number' => $milestoneNumber,
            'processed_milestones' => $processedMilestones,
            'resolved_features' => array_unique($resolvedFeatures),
            'dependency_tree' => $this->buildDependencyTree($resolvedFeatures)
        ];
    }

    /**
     * Resolve features for a specific milestone
     */
    protected function resolveFeaturesForMilestone(int $milestoneNumber): array
    {
        $milestone = $this->milestones->get($milestoneNumber);
        $milestoneFeatures = $milestone['features'] ?? [];
        $resolvedFeatures = [];

        foreach ($milestoneFeatures as $featureId) {
            $dependencies = $this->resolveFeatureDependencies($featureId);
            $resolvedFeatures = array_merge($resolvedFeatures, $dependencies);
        }

        return array_unique($resolvedFeatures);
    }

    /**
     * Resolve dependencies for a specific feature
     */
    public function resolveFeatureDependencies(string $featureId, array $visited = []): array
    {
        // Prevent circular dependencies
        if (in_array($featureId, $visited)) {
            throw new \RuntimeException("Circular dependency detected: " . implode(' -> ', $visited) . " -> {$featureId}");
        }

        $feature = $this->features->get($featureId);
        
        if (!$feature) {
            throw new \InvalidArgumentException("Feature '{$featureId}' not found");
        }

        $visited[] = $featureId;
        $resolvedDependencies = [$featureId];

        $dependencies = $feature['dependencies'] ?? [];

        foreach ($dependencies as $dependencyId) {
            $subDependencies = $this->resolveFeatureDependencies($dependencyId, $visited);
            $resolvedDependencies = array_merge($resolvedDependencies, $subDependencies);
        }

        return array_unique($resolvedDependencies);
    }

    /**
     * Build dependency tree structure
     */
    protected function buildDependencyTree(array $featureIds): array
    {
        $tree = [];

        foreach ($featureIds as $featureId) {
            $feature = $this->features->get($featureId);
            if ($feature) {
                $tree[$featureId] = [
                    'name' => $feature['name'],
                    'type' => $feature['type'],
                    'dependencies' => $feature['dependencies'] ?? [],
                    'dependents' => $this->findDependents($featureId, $featureIds)
                ];
            }
        }

        return $tree;
    }

    /**
     * Find features that depend on a given feature
     */
    protected function findDependents(string $featureId, array $featureIds): array
    {
        $dependents = [];

        foreach ($featureIds as $candidateId) {
            if ($candidateId === $featureId) {
                continue;
            }

            $candidate = $this->features->get($candidateId);
            if ($candidate && in_array($featureId, $candidate['dependencies'] ?? [])) {
                $dependents[] = $candidateId;
            }
        }

        return $dependents;
    }

    /**
     * Validate all milestone dependencies
     */
    public function validateAllMilestoneDependencies(): array
    {
        $validationResults = [];

        foreach ($this->milestones as $milestoneNumber => $milestone) {
            $validationResults[$milestoneNumber] = $this->validateMilestoneDependencies($milestoneNumber);
        }

        return $validationResults;
    }

    /**
     * Validate dependencies for a specific milestone
     */
    public function validateMilestoneDependencies(int $milestoneNumber): array
    {
        $errors = [];
        $warnings = [];

        try {
            $milestone = $this->milestones->get($milestoneNumber);
            
            if (!$milestone) {
                return [
                    'valid' => false,
                    'errors' => ["Milestone {$milestoneNumber} not found"],
                    'warnings' => []
                ];
            }

            // Check milestone dependencies
            $milestoneDependencies = $milestone['dependencies'] ?? [];
            foreach ($milestoneDependencies as $depMilestone) {
                if ($depMilestone >= $milestoneNumber) {
                    $errors[] = "Milestone {$milestoneNumber} cannot depend on milestone {$depMilestone} (circular or forward dependency)";
                }

                if (!$this->milestones->has($depMilestone)) {
                    $errors[] = "Milestone dependency {$depMilestone} does not exist";
                }
            }

            // Check feature dependencies
            $milestoneFeatures = $milestone['features'] ?? [];
            foreach ($milestoneFeatures as $featureId) {
                $feature = $this->features->get($featureId);
                
                if (!$feature) {
                    $errors[] = "Feature '{$featureId}' not found";
                    continue;
                }

                // Check if feature dependencies are available in current or previous milestones
                $featureDependencies = $feature['dependencies'] ?? [];
                foreach ($featureDependencies as $depFeatureId) {
                    if (!$this->isFeatureAvailableInMilestone($depFeatureId, $milestoneNumber)) {
                        $errors[] = "Feature '{$featureId}' depends on '{$depFeatureId}' which is not available in milestone {$milestoneNumber} or earlier";
                    }
                }
            }

            // Check for potential issues
            if (empty($milestoneFeatures)) {
                $warnings[] = "Milestone {$milestoneNumber} has no features defined";
            }

        } catch (\Exception $e) {
            $errors[] = "Validation error: " . $e->getMessage();
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }

    /**
     * Check if a feature is available in a milestone or earlier
     */
    protected function isFeatureAvailableInMilestone(string $featureId, int $milestoneNumber): bool
    {
        for ($i = 1; $i <= $milestoneNumber; $i++) {
            $milestone = $this->milestones->get($i);
            if ($milestone && in_array($featureId, $milestone['features'] ?? [])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get dependency graph for visualization
     */
    public function getDependencyGraph(int $milestoneNumber): array
    {
        $resolved = $this->resolveMilestoneDependencies($milestoneNumber);
        $features = $resolved['resolved_features'];
        
        $nodes = [];
        $edges = [];

        foreach ($features as $featureId) {
            $feature = $this->features->get($featureId);
            if ($feature) {
                $nodes[] = [
                    'id' => $featureId,
                    'label' => $feature['name'],
                    'type' => $feature['type'],
                    'category' => $feature['category'] ?? 'unknown'
                ];

                $dependencies = $feature['dependencies'] ?? [];
                foreach ($dependencies as $depId) {
                    $edges[] = [
                        'from' => $depId,
                        'to' => $featureId,
                        'type' => 'dependency'
                    ];
                }
            }
        }

        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'milestone' => $milestoneNumber
        ];
    }

    /**
     * Get build order for features
     */
    public function getBuildOrder(int $milestoneNumber): array
    {
        $resolved = $this->resolveMilestoneDependencies($milestoneNumber);
        $features = $resolved['resolved_features'];
        
        $buildOrder = [];
        $processed = [];

        // Topological sort to determine build order
        while (count($processed) < count($features)) {
            $added = false;

            foreach ($features as $featureId) {
                if (in_array($featureId, $processed)) {
                    continue;
                }

                $feature = $this->features->get($featureId);
                $dependencies = $feature['dependencies'] ?? [];

                // Check if all dependencies are processed
                $canProcess = true;
                foreach ($dependencies as $depId) {
                    if (in_array($depId, $features) && !in_array($depId, $processed)) {
                        $canProcess = false;
                        break;
                    }
                }

                if ($canProcess) {
                    $buildOrder[] = $featureId;
                    $processed[] = $featureId;
                    $added = true;
                }
            }

            if (!$added) {
                throw new \RuntimeException("Circular dependency detected in features: " . implode(', ', array_diff($features, $processed)));
            }
        }

        return $buildOrder;
    }

    /**
     * Get missing dependencies for a milestone
     */
    public function getMissingDependencies(int $milestoneNumber): array
    {
        $milestone = $this->milestones->get($milestoneNumber);
        $milestoneFeatures = $milestone['features'] ?? [];
        $missing = [];

        foreach ($milestoneFeatures as $featureId) {
            $feature = $this->features->get($featureId);
            if (!$feature) {
                $missing[] = [
                    'type' => 'feature',
                    'id' => $featureId,
                    'message' => "Feature '{$featureId}' not found"
                ];
                continue;
            }

            $dependencies = $feature['dependencies'] ?? [];
            foreach ($dependencies as $depId) {
                if (!$this->isFeatureAvailableInMilestone($depId, $milestoneNumber)) {
                    $missing[] = [
                        'type' => 'dependency',
                        'feature' => $featureId,
                        'dependency' => $depId,
                        'message' => "Feature '{$featureId}' requires '{$depId}' which is not available"
                    ];
                }
            }
        }

        return $missing;
    }
}
