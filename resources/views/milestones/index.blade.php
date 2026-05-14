@extends('layouts.app')

@section('title', 'Milestone Management')

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Milestone Management</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Milestones</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        
        {{-- Milestone Mode Toggle --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-toggle-on"></i>
                            Milestone Mode Control
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h5>
                                    Milestone Mode: 
                                    @if($isMilestoneMode)
                                        <span class="badge badge-success">Enabled</span>
                                    @else
                                        <span class="badge badge-secondary">Disabled</span>
                                    @endif
                                </h5>
                                <p class="text-muted mb-0">
                                    @if($isMilestoneMode)
                                        Navigation and features are filtered based on the current milestone.
                                    @else
                                        All features are available regardless of milestone configuration.
                                    @endif
                                </p>
                            </div>
                            <div class="col-md-4 text-right">
                                <form action="{{ route('milestones.toggle-mode') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn {{ $isMilestoneMode ? 'btn-warning' : 'btn-success' }}">
                                        <i class="fas fa-{{ $isMilestoneMode ? 'toggle-off' : 'toggle-on' }}"></i>
                                        {{ $isMilestoneMode ? 'Disable' : 'Enable' }} Milestone Mode
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Current Milestone Status --}}
        @if($isMilestoneMode)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-rocket"></i>
                            Current Milestone Status
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h4>{{ $currentMilestone['name'] }}</h4>
                                <p class="text-muted">{{ $currentMilestone['description'] }}</p>
                                <div class="mb-3">
                                    <strong>Version:</strong> {{ $currentMilestone['version'] }}<br>
                                    <strong>Duration:</strong> Week {{ $currentMilestone['start_week'] }} - {{ $currentMilestone['end_week'] }}<br>
                                    <strong>Features:</strong> {{ count($currentMilestone['features']) }} active
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="progress-group">
                                    <span class="progress-text">Overall Progress</span>
                                    <span class="float-right"><b>{{ array_search($currentMilestone, $milestones) }}/{{ count($milestones) }}</b></span>
                                    <div class="progress progress-sm">
                                        <div class="progress-bar bg-primary" style="width: {{ (array_search($currentMilestone, $milestones) / count($milestones)) * 100 }}%"></div>
                                    </div>
                                </div>
                                
                                {{-- Milestone Switcher --}}
                                <form action="{{ route('milestones.switch') }}" method="POST" class="mt-3">
                                    @csrf
                                    <div class="input-group">
                                        <select name="milestone" class="form-control">
                                            @foreach($milestones as $number => $milestone)
                                                <option value="{{ $number }}" {{ $number == array_search($currentMilestone, $milestones) ? 'selected' : '' }}>
                                                    Milestone {{ $number }}: {{ $milestone['name'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-exchange-alt"></i> Switch
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Milestone Overview Cards --}}
        <div class="row">
            @foreach($milestones as $number => $milestone)
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card {{ $isMilestoneMode && $number == array_search($currentMilestone, $milestones) ? 'card-primary' : 'card-outline-secondary' }}">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-{{ $number <= (array_search($currentMilestone, $milestones) ?? 1) ? 'check-circle text-success' : 'circle text-muted' }}"></i>
                            Milestone {{ $number }}
                        </h5>
                        <div class="card-tools">
                            @if($isMilestoneMode && $number == array_search($currentMilestone, $milestones))
                                <span class="badge badge-primary">Current</span>
                            @elseif($number < (array_search($currentMilestone, $milestones) ?? 1))
                                <span class="badge badge-success">Completed</span>
                            @else
                                <span class="badge badge-secondary">Pending</span>
                            @endif
                        </div>
                    </div>
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2">{{ $milestone['name'] }}</h6>
                        <p class="card-text text-muted small">{{ $milestone['description'] }}</p>
                        
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="description-block border-right">
                                    <span class="description-percentage text-primary">{{ count($milestone['features']) }}</span>
                                    <span class="description-text">Features</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="description-block border-right">
                                    <span class="description-percentage text-info">{{ $milestone['end_week'] - $milestone['start_week'] + 1 }}</span>
                                    <span class="description-text">Weeks</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="description-block">
                                    <span class="description-percentage text-success">{{ $milestone['version'] }}</span>
                                    <span class="description-text">Version</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="btn-group btn-group-sm w-100" role="group">
                            <a href="{{ route('milestones.show', $number) }}" class="btn btn-outline-primary">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <button type="button" class="btn btn-outline-success" onclick="buildMilestone({{ $number }})">
                                <i class="fas fa-hammer"></i> Build
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Build Management --}}
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-tools"></i>
                            Build Management
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5>Quick Actions</h5>
                                <div class="btn-group-vertical w-100" role="group">
                                    <button type="button" class="btn btn-outline-info mb-2" onclick="validateConfiguration()">
                                        <i class="fas fa-check-circle"></i> Validate Configuration
                                    </button>
                                    <button type="button" class="btn btn-outline-primary mb-2" onclick="validateDatabase()">
                                        <i class="fas fa-database"></i> Validate Database
                                    </button>
                                    <button type="button" class="btn btn-outline-warning mb-2" onclick="cleanBuilds()">
                                        <i class="fas fa-broom"></i> Clean Old Builds
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="refreshProgress()">
                                        <i class="fas fa-sync"></i> Refresh Progress
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h5>Build Statistics</h5>
                                <div class="info-box bg-light">
                                    <span class="info-box-icon bg-info">
                                        <i class="fas fa-archive"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Build Directory</span>
                                        <span class="info-box-number">{{ storage_path('milestone_builds') }}</span>
                                        <div class="progress">
                                            <div class="progress-bar bg-info" style="width: 70%"></div>
                                        </div>
                                        <span class="progress-description">
                                            Storage usage
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

{{-- Build Modal --}}
<div class="modal fade" id="buildModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Build Milestone</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form id="buildForm" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="build_name">Build Name (Optional)</label>
                        <input type="text" class="form-control" id="build_name" name="build_name" 
                               placeholder="Leave empty for auto-generated name">
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="force" name="force">
                        <label class="form-check-label" for="force">
                            Force rebuild (overwrite existing)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-hammer"></i> Build Milestone
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Clean Builds Modal --}}
<div class="modal fade" id="cleanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Clean Old Builds</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('milestones.clean-builds') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="keep">Number of builds to keep</label>
                        <input type="number" class="form-control" id="keep" name="keep" value="5" min="1" max="20">
                        <small class="form-text text-muted">Older builds will be deleted permanently.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-broom"></i> Clean Builds
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function buildMilestone(milestoneNumber) {
    $('#buildForm').attr('action', '{{ route("milestones.build", ":milestone") }}'.replace(':milestone', milestoneNumber));
    $('#buildModal').modal('show');
}

function cleanBuilds() {
    $('#cleanModal').modal('show');
}

function validateConfiguration() {
    $.get('{{ route("milestones.validate") }}')
        .done(function(data) {
            if (data.success) {
                toastr.success('Configuration validation completed successfully');
                console.log('Validation results:', data.validation);
            } else {
                toastr.error('Configuration validation failed: ' + data.error);
            }
        })
        .fail(function() {
            toastr.error('Failed to validate configuration');
        });
}

function validateDatabase() {
    @if($isMilestoneMode)
        const currentMilestone = {{ array_search($currentMilestone, $milestones) ?? 1 }};
    @else
        const currentMilestone = 1;
    @endif
    
    toastr.info('Validating database compatibility...');
    
    $.get('{{ route("milestones.database.validate", ":milestone") }}'.replace(':milestone', currentMilestone))
        .done(function(data) {
            if (data.success) {
                const validation = data.validation;
                if (validation.valid) {
                    toastr.success('Database is compatible with Milestone ' + currentMilestone);
                } else {
                    toastr.error('Database compatibility issues found (' + validation.errors.length + ' errors)');
                    console.log('Database validation errors:', validation.errors);
                }
                
                if (validation.warnings && validation.warnings.length > 0) {
                    toastr.warning('Database validation warnings (' + validation.warnings.length + ' warnings)');
                    console.log('Database validation warnings:', validation.warnings);
                }
                
                console.log('Database validation results:', validation);
            } else {
                toastr.error('Database validation failed: ' + data.error);
            }
        })
        .fail(function() {
            toastr.error('Failed to validate database compatibility');
        });
}

function refreshProgress() {
    location.reload();
}

// Auto-refresh progress every 30 seconds
setInterval(function() {
    $.get('{{ route("milestones.progress") }}')
        .done(function(data) {
            if (data.success) {
                // Update progress indicators if needed
                console.log('Progress updated:', data.progress);
            }
        });
}, 30000);
</script>
@endpush