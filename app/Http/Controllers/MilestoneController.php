<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\MilestoneService;
use App\Services\MilestoneBuildService;
use App\Services\MilestoneConfigValidator;
use App\Services\MilestoneDatabaseValidator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;

class MilestoneController extends Controller
{
    protected $milestoneService;
    protected $buildService;
    protected $validator;
    protected $databaseValidator;

    public function __construct(
        MilestoneService $milestoneService,
        MilestoneBuildService $buildService,
        MilestoneConfigValidator $validator,
        MilestoneDatabaseValidator $databaseValidator
    ) {
        $this->milestoneService = $milestoneService;
        $this->buildService = $buildService;
        $this->validator = $validator;
        $this->databaseValidator = $databaseValidator;
    }

    /**
     * Display milestone management dashboard
     */
    public function index()
    {
        $milestones = $this->milestoneService->getAllMilestones();
        $currentMilestone = $this->milestoneService->getCurrentMilestone();
        $progress = $this->milestoneService->getMilestoneProgress();
        $isMilestoneMode = $this->milestoneService->isMilestoneMode();

        return view('milestones.index', compact(
            'milestones',
            'currentMilestone', 
            'progress',
            'isMilestoneMode'
        ));
    }

    /**
     * Show milestone details
     */
    public function show($milestoneNumber)
    {
        try {
            $milestone = $this->milestoneService->getMilestone($milestoneNumber);
            $features = $this->milestoneService->getMilestoneFeatures($milestoneNumber);
            $dependencies = $this->milestoneService->validateMilestoneDependencies($milestoneNumber);
            
            return view('milestones.show', compact('milestone', 'features', 'dependencies', 'milestoneNumber'));
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('milestones.index')
                ->with('error', 'Milestone not found.');
        }
    }

    /**
     * Switch to a different milestone
     */
    public function switch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'milestone' => 'required|integer|min:1|max:6'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->with('error', 'Invalid milestone number.');
        }

        try {
            $milestoneNumber = $request->input('milestone');
            $this->milestoneService->setCurrentMilestone($milestoneNumber);
            
            $milestone = $this->milestoneService->getMilestone($milestoneNumber);
            
            return redirect()->route('milestones.index')
                ->with('success', "Successfully switched to Milestone {$milestoneNumber}: {$milestone['name']}");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to switch milestone: ' . $e->getMessage());
        }
    }

    /**
     * Toggle milestone mode on/off
     */
    public function toggleMode(Request $request)
    {
        try {
            $currentMode = $this->milestoneService->isMilestoneMode();
            $newMode = !$currentMode;
            
            // Update environment variable
            $this->updateEnvironmentVariable('MILESTONE_MODE', $newMode ? 'true' : 'false');
            
            $message = $newMode 
                ? 'Milestone mode has been enabled.' 
                : 'Milestone mode has been disabled.';
                
            return redirect()->route('milestones.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to toggle milestone mode: ' . $e->getMessage());
        }
    }

    /**
     * Build a milestone package
     */
    public function build(Request $request, $milestoneNumber)
    {
        $validator = Validator::make(['milestone' => $milestoneNumber], [
            'milestone' => 'required|integer|min:1|max:6'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Invalid milestone number.');
        }

        try {
            $options = [];
            
            if ($request->has('build_name')) {
                $options['build_name'] = $request->input('build_name');
            }
            
            if ($request->has('force')) {
                $options['force'] = true;
            }

            $result = $this->buildService->buildMilestone($milestoneNumber, $options);
            
            if ($result['success']) {
                return redirect()->route('milestones.index')
                    ->with('success', "Milestone {$milestoneNumber} build completed successfully. Files copied: {$result['files_copied']}")
                    ->with('build_info', $result);
            } else {
                return redirect()->back()
                    ->with('error', 'Build failed: ' . $result['error']);
            }
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Build failed: ' . $e->getMessage());
        }
    }

    /**
     * Validate milestone configuration
     */
    public function validateConfiguration()
    {
        try {
            $validation = $this->validator->validateConfiguration();
            
            return response()->json([
                'success' => true,
                'validation' => $validation
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get milestone features as JSON
     */
    public function features($milestoneNumber)
    {
        try {
            $features = $this->milestoneService->getMilestoneFeatures($milestoneNumber);
            
            return response()->json([
                'success' => true,
                'features' => $features
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Milestone not found'
            ], 404);
        }
    }

    /**
     * Get milestone progress as JSON
     */
    public function progress()
    {
        try {
            $progress = $this->milestoneService->getMilestoneProgress();
            
            return response()->json([
                'success' => true,
                'progress' => $progress
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clean old milestone builds
     */
    public function cleanBuilds(Request $request)
    {
        try {
            $keepCount = $request->input('keep', 5);
            $result = $this->buildService->cleanOldBuilds($keepCount);
            
            return redirect()->route('milestones.index')
                ->with('success', "Cleaned {$result['cleaned']} old builds, kept {$result['kept']} recent builds.");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to clean builds: ' . $e->getMessage());
        }
    }

    /**
     * Run milestone CLI commands via web interface
     */
    public function runCommand(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'command' => 'required|string|in:validate,dependencies,clean'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->with('error', 'Invalid command.');
        }

        try {
            $command = $request->input('command');
            $milestoneNumber = $request->input('milestone_number');
            
            switch ($command) {
                case 'validate':
                    Artisan::call('milestone:validate', ['milestone' => $milestoneNumber]);
                    break;
                case 'dependencies':
                    Artisan::call('milestone:dependencies', ['milestone' => $milestoneNumber]);
                    break;
                case 'clean':
                    Artisan::call('milestone:clean', ['--force' => true]);
                    break;
            }
            
            $output = Artisan::output();
            
            return redirect()->back()
                ->with('success', 'Command executed successfully.')
                ->with('command_output', $output);
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Command failed: ' . $e->getMessage());
        }
    }

    /**
     * Validate database compatibility for milestone
     */
    public function validateDatabase($milestoneNumber)
    {
        try {
            $result = $this->databaseValidator->validateMilestone($milestoneNumber);
            
            return response()->json([
                'success' => true,
                'validation' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Compare database schemas between milestones
     */
    public function compareSchemas(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'from' => 'required|integer|min:1|max:6',
            'to' => 'required|integer|min:1|max:6'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $comparison = $this->databaseValidator->compareSchemas(
                $request->input('from'),
                $request->input('to')
            );
            
            return response()->json([
                'success' => true,
                'comparison' => $comparison
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate database compatibility report
     */
    public function databaseReport($milestoneNumber)
    {
        try {
            $report = $this->databaseValidator->generateCompatibilityReport($milestoneNumber);
            
            return response()->json([
                'success' => true,
                'report' => $report
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update environment variable
     */
    protected function updateEnvironmentVariable(string $key, string $value): void
    {
        $envFile = base_path('.env');
        
        if (File::exists($envFile)) {
            $content = File::get($envFile);
            
            if (str_contains($content, $key . '=')) {
                $content = preg_replace(
                    '/^' . preg_quote($key) . '=.*$/m',
                    $key . '=' . $value,
                    $content
                );
            } else {
                $content .= "\n" . $key . '=' . $value;
            }
            
            File::put($envFile, $content);
        }
    }
}
