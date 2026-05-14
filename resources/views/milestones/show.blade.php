@extends('layouts.app')

@section('title', 'Milestone ' . $milestoneNumber . ': ' . $milestone['name'])

@section('content')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">
                    <i class="fas fa-rocket text-primary"></i>
                    Milestone {{ $milestoneNumber }}: {{ $milestone['name'] }}
                </h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('milestones.index') }}">Milestones</a></li>
                    <li class="breadcrumb-item active">Milestone {{ $milestoneNumber }}</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<section class="content">
    <div class="container-fluid">
        
        {{-- Milestone Overview --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-info-circle"></i>
                            Milestone Overview
                        </h3>
                        <div class="card-tools">
                            <span class="badge badge-light">Version {{ $milestone['version'] }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4>{{ $milestone['name'] }}</h4>
                                <p class="lead">{{ $milestone['description'] }}</p>
                                
                                <div class="row">
                                    <div class="col-sm-6">
                                        <strong>Duration:</strong> Week {{ $milestone['start_week'] }} - {{ $milestone['end_week'] }}
                                        ({{ $milestone['end_week'] - $milestone['start_week'] + 1 }} weeks)
                                    </div>
                                    <div class="col-sm-6">
                                        <strong>Status:</strong> 
                                        <span class="badge badge-{{ $milestone['status'] == 'active' ? 'success' : 'secondary' }}">
                                            {{ ucfirst($milestone['status']) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-center">
                                    <div class="progress-group">
                                        <span class="progress-text">Features</span>
                                        <span class="float-right"><b>{{ count($milestone['features']) }}</b></span>
                                        <div class="progress progress-sm">
                                            <div class="progress-bar bg-primary" style="width: 100%"></div>
                                        </div>
                                    </div>
                                    
                                    @if(!empty($milestone['dependencies']))
                                    <div class="progress-group">
                                        <span class="progress-text">Dependencies</span>
                                        <span class="float-right"><b>{{ count($milestone['dependencies']) }}</b></span>
                                        <div class="progress progress-sm">
                                            <div class="progress-bar bg-info" style="width: {{ empty($dependencies) ? 100 : 50 }}%"></div>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="btn-group" role="group">
                            <a href="{{ route('milestones.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Overview
                            </a>
                            <button type="button" class="btn btn-success" onclick="buildMilestone({{ $milestoneNumber }})">
                                <i class="fas fa-hammer"></i> Build This Milestone
                            </button>
                            <button type="button" class="btn btn-info" onclick="validateMilestone({{ $milestoneNumber }})">
                                <i class="fas fa-check-circle"></i> Validate
                            </button>
                            <button type="button" class="btn btn-primary" onclick="validateDatabase({{ $milestoneNumber }})">
                                <i class="fas fa-database"></i> Validate Database
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Dependencies --}}
        @if(!empty($milestone['dependencies']) || !empty($dependencies))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-sitemap"></i>
                            Dependencies
                        </h3>
                    </div>
                    <div class="card-body">
                        @if(!empty($dependencies))
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle"></i> Dependency Issues Found</h5>
                                <ul class="mb-0">
                                    @foreach($dependencies as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> All dependencies are satisfied.
                            </div>
                        @endif
                        
                        @if(!empty($milestone['dependencies']))
                        <h5>Required Milestones:</h5>
                        <div class="row">
                            @foreach($milestone['dependencies'] as $depMilestone)
                            <div class="col-md-3 mb-2">
                                <div class="info-box bg-light">
                                    <span class="info-box-icon bg-success">
                                        <i class="fas fa-check"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Milestone {{ $depMilestone }}</span>
                                        <span class="info-box-number">Required</span>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Features --}}
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-puzzle-piece"></i>
                            Features ({{ count($features) }})
                        </h3>
                    </div>
                    <div class="card-body">
                        @if(empty($features))
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                No features defined for this milestone.
                            </div>
                        @else
                        <div class="row">
                            @foreach($features as $featureId => $feature)
                            <div class="col-lg-6 mb-4">
                                <div class="card card-outline-primary">
                                    <div class="card-header">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-{{ $feature['type'] == 'core' ? 'cog' : ($feature['type'] == 'business' ? 'briefcase' : 'plug') }}"></i>
                                            {{ $feature['name'] }}
                                        </h5>
                                        <div class="card-tools">
                                            <span class="badge badge-{{ $feature['type'] == 'core' ? 'primary' : ($feature['type'] == 'business' ? 'success' : 'info') }}">
                                                {{ ucfirst($feature['type']) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <p class="text-muted">{{ $feature['description'] }}</p>
                                        
                                        {{-- Components --}}
                                        @if(!empty($feature['components']))
                                        <h6>Components:</h6>
                                        <div class="row">
                                            @foreach($feature['components'] as $componentType => $components)
                                            <div class="col-6 mb-2">
                                                <strong>{{ ucfirst($componentType) }}:</strong>
                                                <ul class="list-unstyled ml-3">
                                                    @if($componentType === 'views')
                                                        @foreach($components as $viewType => $viewFiles)
                                                            <li><small>{{ $viewType }}: {{ count($viewFiles) }} files</small></li>
                                                        @endforeach
                                                    @else
                                                        @foreach($components as $component)
                                                            <li><small>{{ $component }}</small></li>
                                                        @endforeach
                                                    @endif
                                                </ul>
                                            </div>
                                            @endforeach
                                        </div>
                                        @endif
                                        
                                        {{-- API Endpoints --}}
                                        @if(!empty($feature['api_endpoints']))
                                        <h6>API Endpoints:</h6>
                                        <ul class="list-unstyled">
                                            @foreach($feature['api_endpoints'] as $endpoint)
                                            <li><code class="small">{{ $endpoint }}</code></li>
                                            @endforeach
                                        </ul>
                                        @endif
                                        
                                        {{-- Dependencies --}}
                                        @if(!empty($feature['dependencies']))
                                        <h6>Feature Dependencies:</h6>
                                        <div class="d-flex flex-wrap">
                                            @foreach($feature['dependencies'] as $dep)
                                            <span class="badge badge-secondary mr-1 mb-1">{{ $dep }}</span>
                                            @endforeach
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @endif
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
                <h5 class="modal-title">Build Milestone {{ $milestoneNumber }}</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="{{ route('milestones.build', $milestoneNumber) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="build_name">Build Name (Optional)</label>
                        <input type="text" class="form-control" id="build_name" name="build_name" 
                               placeholder="milestone_{{ $milestoneNumber }}_{{ date('Y-m-d_H-i-s') }}">
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="force" name="force">
                        <label class="form-check-label" for="force">
                            Force rebuild (overwrite existing)
                        </label>
                    </div>
                    
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle"></i> Build Information</h6>
                        <ul class="mb-0">
                            <li><strong>Features:</strong> {{ count($features) }} will be included</li>
                            <li><strong>Dependencies:</strong> {{ count($milestone['dependencies']) }} milestone(s) required</li>
                            <li><strong>Output:</strong> <code>storage/milestone_builds/</code></li>
                        </ul>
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

@endsection

@push('scripts')
<script>
function buildMilestone(milestoneNumber) {
    $('#buildModal').modal('show');
}

function validateMilestone(milestoneNumber) {
    $.get('{{ route("milestones.validate") }}')
        .done(function(data) {
            if (data.success) {
                toastr.success('Milestone validation completed successfully');
                console.log('Validation results:', data.validation);
            } else {
                toastr.error('Milestone validation failed: ' + data.error);
            }
        })
        .fail(function() {
            toastr.error('Failed to validate milestone');
        });
}

function validateDatabase(milestoneNumber) {
    toastr.info('Validating database compatibility for Milestone ' + milestoneNumber + '...');
    
    $.get('{{ route("milestones.database.validate", ":milestone") }}'.replace(':milestone', milestoneNumber))
        .done(function(data) {
            if (data.success) {
                const validation = data.validation;
                if (validation.valid) {
                    toastr.success('Database is compatible with Milestone ' + milestoneNumber);
                } else {
                    toastr.error('Database compatibility issues found (' + validation.errors.length + ' errors)');
                    
                    // Show detailed errors in console
                    console.group('Database Validation Errors:');
                    validation.errors.forEach(function(error) {
                        console.error('❌', error);
                    });
                    console.groupEnd();
                }
                
                if (validation.warnings && validation.warnings.length > 0) {
                    toastr.warning('Database validation warnings (' + validation.warnings.length + ' warnings)');
                    
                    // Show detailed warnings in console
                    console.group('Database Validation Warnings:');
                    validation.warnings.forEach(function(warning) {
                        console.warn('⚠️', warning);
                    });
                    console.groupEnd();
                }
                
                // Show summary
                console.group('Database Validation Summary:');
                console.log('Milestone:', validation.milestone.name);
                console.log('Status:', validation.validation_summary.validation_status);
                console.log('Errors:', validation.validation_summary.total_errors);
                console.log('Warnings:', validation.validation_summary.total_warnings);
                console.log('Required Migrations:', validation.required_migrations);
                console.groupEnd();
                
            } else {
                toastr.error('Database validation failed: ' + data.error);
            }
        })
        .fail(function() {
            toastr.error('Failed to validate database compatibility');
        });
}
</script>
@endpush