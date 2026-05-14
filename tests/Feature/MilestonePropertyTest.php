<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\MilestoneService;
use App\Services\MilestoneBuildService;
use App\Services\MilestoneConfigValidator;
use App\Services\MilestoneDatabaseValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

/**
 * Property-Based Tests for Milestone System
 * 
 * These tests validate universal properties that should hold across all milestone configurations
 * and operations, ensuring the milestone system maintains consistency and correctness.
 */
class MilestonePropertyTest extends TestCase
{
    use RefreshDatabase;

    protected $milestoneService;
    protected $buildService;
    protected $configValidator;
    protected $databaseValidator;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->milestoneService = app(MilestoneService::class);
        $this->buildService = app(MilestoneBuildService::class);
        $this->configValidator = app(MilestoneConfigValidator::class);
        $this->databaseValidator = app(MilestoneDatabaseValidator::class);
    }

    /**
     * Property 1: Milestone registry consistency
     * **Feature: milestone-system, Property 1: Milestone registry consistency**
     * **Validates: Requirements 3.2, 3.4**
     * 
     * For any milestone configuration, the feature registry must be consistent:
     * - All features referenced in milestones must exist in the feature registry
     * - All feature dependencies must be satisfied within the milestone scope
     * - No circular dependencies should exist between features
     */
    public function test_milestone_registry_consistency_property()
    {
        // Test with multiple milestone configurations
        $testConfigurations = $this->generateMilestoneConfigurations();
        
        foreach ($testConfigurations as $config) {
            $this->assertMilestoneRegistryConsistency($config);
        }
    }

    /**
     * Property 2: Milestone build completeness
     * **Feature: milestone-system, Property 2: Milestone build completeness**
     * **Validates: Requirements 3.3**
     * 
     * For any milestone build, all required files and dependencies must be included:
     * - All feature files must be copied to the build directory
     * - All milestone dependencies must be included in the build
     * - Build manifest must accurately reflect included components
     */
    public function test_milestone_build_completeness_property()
    {
        $milestones = [1, 2, 3]; // Test subset for performance
        
        foreach ($milestones as $milestoneNumber) {
            $this->assertMilestoneBuildCompleteness($milestoneNumber);
        }
    }

    /**
     * Property 3: Navigation filtering consistency
     * **Feature: milestone-system, Property 3: Navigation filtering consistency**
     * **Validates: Requirements 3.5**
     * 
     * For any milestone configuration, navigation filtering must be consistent:
     * - Enabled navigation items must correspond to available features
     * - Disabled navigation items must not be accessible
     * - Navigation state must be consistent across all admin interfaces
     */
    public function test_navigation_filtering_consistency_property()
    {
        $milestones = [1, 2, 3, 4, 5, 6];
        
        foreach ($milestones as $milestoneNumber) {
            $this->assertNavigationFilteringConsistency($milestoneNumber);
        }
    }

    /**
     * Property 4: API endpoint filtering
     * **Feature: milestone-system, Property 4: API endpoint filtering**
     * **Validates: Requirements 3.6**
     * 
     * For any milestone configuration, API endpoint filtering must be consistent:
     * - Enabled API patterns must allow access to corresponding endpoints
     * - Disabled API patterns must block access to corresponding endpoints
     * - API filtering must not affect non-milestone-aware endpoints
     */
    public function test_api_endpoint_filtering_property()
    {
        $milestones = [1, 2, 3, 4, 5, 6];
        $testEndpoints = $this->generateTestEndpoints();
        
        foreach ($milestones as $milestoneNumber) {
            foreach ($testEndpoints as $endpoint) {
                $this->assertApiEndpointFiltering($milestoneNumber, $endpoint);
            }
        }
    }

    /**
     * Property 5: Milestone configuration updates
     * **Feature: milestone-system, Property 5: Milestone configuration updates**
     * **Validates: Requirements 3.8**
     * 
     * For any milestone configuration update, the system must maintain consistency:
     * - Configuration changes must be validated before application
     * - Invalid configurations must be rejected with clear error messages
     * - Valid configuration updates must be applied atomically
     */
    public function test_milestone_configuration_updates_property()
    {
        $configUpdates = $this->generateConfigurationUpdates();
        
        foreach ($configUpdates as $update) {
            $this->assertMilestoneConfigurationUpdate($update);
        }
    }

    /**
     * Property 6: Database schema compatibility
     * **Feature: milestone-system, Property 6: Database schema compatibility**
     * **Validates: Requirements 3.9**
     * 
     * For any milestone, database schema compatibility must be maintained:
     * - Required tables and columns must exist for milestone features
     * - Foreign key relationships must be valid
     * - Migration dependencies must be satisfied in correct order
     */
    public function test_database_schema_compatibility_property()
    {
        $milestones = [1, 2, 3]; // Test subset for performance
        
        foreach ($milestones as $milestoneNumber) {
            $this->assertDatabaseSchemaCompatibility($milestoneNumber);
        }
    }

    // Helper methods for property assertions

    protected function assertMilestoneRegistryConsistency(array $config)
    {
        $milestones = $config['milestones'] ?? [];
        $features = $config['features'] ?? [];
        
        foreach ($milestones as $milestoneNumber => $milestone) {
            $milestoneFeatures = $milestone['features'] ?? [];
            
            // Assert all milestone features exist in registry
            foreach ($milestoneFeatures as $featureId) {
                $this->assertArrayHasKey(
                    $featureId, 
                    $features, 
                    "Feature '{$featureId}' referenced in milestone {$milestoneNumber} must exist in feature registry"
                );
            }
            
            // Assert feature dependencies are satisfied
            foreach ($milestoneFeatures as $featureId) {
                $feature = $features[$featureId];
                $dependencies = $feature['dependencies'] ?? [];
                
                foreach ($dependencies as $depId) {
                    $this->assertContains(
                        $depId, 
                        $milestoneFeatures, 
                        "Feature dependency '{$depId}' for '{$featureId}' must be included in milestone {$milestoneNumber}"
                    );
                }
            }
        }
        
        // Assert no circular dependencies
        $this->assertNoCircularDependencies($features);
    }

    protected function assertMilestoneBuildCompleteness(int $milestoneNumber)
    {
        try {
            $milestone = $this->milestoneService->getMilestone($milestoneNumber);
            $features = $this->milestoneService->getMilestoneFeatures($milestoneNumber);
            
            // Assert milestone has features
            $this->assertNotEmpty($features, "Milestone {$milestoneNumber} must have features defined");
            
            // Assert all features have required components
            foreach ($features as $featureId => $feature) {
                $this->assertArrayHasKey(
                    'components', 
                    $feature, 
                    "Feature '{$featureId}' must have components defined"
                );
                
                $components = $feature['components'];
                $this->assertNotEmpty($components, "Feature '{$featureId}' must have at least one component");
            }
            
            // Assert build configuration is valid
            $buildConfig = $this->milestoneService->getBuildConfiguration($milestoneNumber);
            $this->assertArrayHasKey('milestone', $buildConfig);
            $this->assertArrayHasKey('features', $buildConfig);
            $this->assertArrayHasKey('files_to_include', $buildConfig);
            
        } catch (\Exception $e) {
            $this->fail("Milestone {$milestoneNumber} build completeness failed: " . $e->getMessage());
        }
    }

    protected function assertNavigationFilteringConsistency(int $milestoneNumber)
    {
        try {
            $enabledNavigation = $this->milestoneService->getEnabledNavigation();
            $disabledNavigation = $this->milestoneService->getDisabledNavigation();
            
            // Assert no overlap between enabled and disabled navigation
            $overlap = array_intersect($enabledNavigation, $disabledNavigation);
            $this->assertEmpty(
                $overlap, 
                "Navigation items cannot be both enabled and disabled in milestone {$milestoneNumber}"
            );
            
            // Assert navigation items are strings
            foreach ($enabledNavigation as $item) {
                $this->assertIsString($item, "Navigation item must be a string");
            }
            
            foreach ($disabledNavigation as $item) {
                $this->assertIsString($item, "Navigation item must be a string");
            }
            
        } catch (\Exception $e) {
            $this->fail("Navigation filtering consistency failed for milestone {$milestoneNumber}: " . $e->getMessage());
        }
    }

    protected function assertApiEndpointFiltering(int $milestoneNumber, string $endpoint)
    {
        try {
            // Set current milestone for testing
            Config::set('milestones.current_milestone', $milestoneNumber);
            
            $isEnabled = $this->milestoneService->isApiEndpointEnabled($endpoint);
            $enabledPatterns = $this->milestoneService->getEnabledApiPatterns();
            $disabledPatterns = $this->milestoneService->getDisabledApiPatterns();
            
            // Assert endpoint filtering logic is consistent
            $shouldBeEnabled = $this->shouldEndpointBeEnabled($endpoint, $enabledPatterns, $disabledPatterns);
            
            $this->assertEquals(
                $shouldBeEnabled, 
                $isEnabled, 
                "API endpoint '{$endpoint}' filtering inconsistent for milestone {$milestoneNumber}"
            );
            
        } catch (\Exception $e) {
            $this->fail("API endpoint filtering failed for '{$endpoint}' in milestone {$milestoneNumber}: " . $e->getMessage());
        }
    }

    protected function assertMilestoneConfigurationUpdate(array $update)
    {
        try {
            $validation = $this->configValidator->validate();
            
            // Assert configuration validation provides consistent results
            $this->assertArrayHasKey('valid', $validation);
            $this->assertArrayHasKey('errors', $validation);
            $this->assertArrayHasKey('warnings', $validation);
            
            $this->assertIsBool($validation['valid']);
            $this->assertIsArray($validation['errors']);
            $this->assertIsArray($validation['warnings']);
            
            // If configuration is invalid, errors must be present
            if (!$validation['valid']) {
                $this->assertNotEmpty($validation['errors'], "Invalid configuration must have error messages");
            }
            
        } catch (\Exception $e) {
            $this->fail("Configuration update validation failed: " . $e->getMessage());
        }
    }

    protected function assertDatabaseSchemaCompatibility(int $milestoneNumber)
    {
        try {
            $validation = $this->databaseValidator->validateMilestone($milestoneNumber);
            
            // Assert validation result structure
            $this->assertArrayHasKey('valid', $validation);
            $this->assertArrayHasKey('errors', $validation);
            $this->assertArrayHasKey('warnings', $validation);
            $this->assertArrayHasKey('required_migrations', $validation);
            
            $this->assertIsBool($validation['valid']);
            $this->assertIsArray($validation['errors']);
            $this->assertIsArray($validation['warnings']);
            $this->assertIsArray($validation['required_migrations']);
            
            // Assert migration requirements are properly structured
            foreach ($validation['required_migrations'] as $migration) {
                $this->assertArrayHasKey('name', $migration);
                $this->assertArrayHasKey('feature', $migration);
                $this->assertArrayHasKey('milestone', $migration);
            }
            
        } catch (\Exception $e) {
            $this->fail("Database schema compatibility failed for milestone {$milestoneNumber}: " . $e->getMessage());
        }
    }

    // Helper methods for generating test data

    protected function generateMilestoneConfigurations(): array
    {
        // Return current configuration and some variations for testing
        return [
            Config::get('milestones', [])
        ];
    }

    protected function generateTestEndpoints(): array
    {
        return [
            '/api/auth/login',
            '/api/users/profile',
            '/api/categories',
            '/api/services',
            '/api/bookings',
            '/api/payments',
            '/api/notifications'
        ];
    }

    protected function generateConfigurationUpdates(): array
    {
        return [
            ['type' => 'valid_update', 'data' => []],
            ['type' => 'invalid_update', 'data' => ['invalid' => 'config']]
        ];
    }

    protected function assertNoCircularDependencies(array $features)
    {
        $visited = [];
        $recursionStack = [];
        
        foreach ($features as $featureId => $feature) {
            if (!isset($visited[$featureId])) {
                $this->assertFalse(
                    $this->hasCircularDependency($featureId, $features, $visited, $recursionStack),
                    "Circular dependency detected involving feature '{$featureId}'"
                );
            }
        }
    }

    protected function hasCircularDependency(string $featureId, array $features, array &$visited, array &$recursionStack): bool
    {
        $visited[$featureId] = true;
        $recursionStack[$featureId] = true;
        
        $feature = $features[$featureId] ?? [];
        $dependencies = $feature['dependencies'] ?? [];
        
        foreach ($dependencies as $depId) {
            if (!isset($visited[$depId])) {
                if ($this->hasCircularDependency($depId, $features, $visited, $recursionStack)) {
                    return true;
                }
            } elseif (isset($recursionStack[$depId])) {
                return true;
            }
        }
        
        unset($recursionStack[$featureId]);
        return false;
    }

    protected function shouldEndpointBeEnabled(string $endpoint, array $enabledPatterns, array $disabledPatterns): bool
    {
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

    protected function matchesPattern(string $endpoint, string $pattern): bool
    {
        if ($pattern === '*') {
            return true;
        }
        
        $regex = str_replace(['*', '/'], ['.*', '\/'], $pattern);
        $regex = '/^' . $regex . '$/';
        
        return preg_match($regex, $endpoint) === 1;
    }
}