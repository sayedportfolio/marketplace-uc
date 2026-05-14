@extends('layouts.settings.default')
@push('css_lib')
@endpush

@section('settings_title', 'Provider Resubmission Settings')

@section('settings_content')
    @include('flash::message')

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-redo mr-2" style="color:var(--primary)"></i>
                Provider Resubmission Settings
            </h3>
        </div>
        <div class="card-body">
            {!! Form::open(['url' => ['settings/providers/resubmission/update'], 'method' => 'patch']) !!}
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Max Resubmissions Allowed</label>
                        {!! Form::number('max_resubmissions', setting('max_resubmissions', 3), [
                            'class' => 'form-control',
                            'min' => 1,
                            'max' => 10,
                            'placeholder' => 'Enter max resubmissions (default: 3)',
                        ]) !!}
                        <small class="form-text text-muted">Maximum number of times a rejected provider can resubmit
                            (1-10)</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Default Resubmission Deadline (Days)</label>
                        {!! Form::number('resubmission_deadline_days', setting('resubmission_deadline_days', 30), [
                            'class' => 'form-control',
                            'min' => 1,
                            'max' => 365,
                            'placeholder' => 'Enter deadline in days (default: 30)',
                        ]) !!}
                        <small class="form-text text-muted">Default number of days allowed for resubmission (1-365)</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Auto-Allow Resubmission on Rejection</label>
                        <div class="d-flex align-items-center" style="gap:10px">
                            <div class="icheck-primary">
                                {!! Form::checkbox('auto_allow_resubmission', 1, setting('auto_allow_resubmission', false), [
                                    'id' => 'auto_allow_resubmission',
                                ]) !!}
                                <label for="auto_allow_resubmission"></label>
                            </div>
                            <span>Enable auto-allow resubmission</span>
                        </div>
                        <small class="form-text text-muted">Automatically allow resubmission when a provider is
                            rejected</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">Resubmission Notification</label>
                        <div class="d-flex align-items-center" style="gap:10px">
                            <div class="icheck-primary">
                                {!! Form::checkbox('send_resubmission_notification', 1, setting('send_resubmission_notification', true), [
                                    'id' => 'send_resubmission_notification',
                                ]) !!}
                                <label for="send_resubmission_notification"></label>
                            </div>
                            <span>Send notification to provider</span>
                        </div>
                        <small class="form-text text-muted">Send email notification when resubmission is allowed</small>
                    </div>
                </div>

                <div class="col-12">
                    <div class="form-group">
                        <label class="form-label">Resubmission Instructions</label>
                        {!! Form::textarea(
                            'resubmission_instructions',
                            setting(
                                'resubmission_instructions',
                                'Please review and update your application based on the rejection reason provided.',
                            ),
                            [
                                'class' => 'form-control',
                                'rows' => 3,
                                'placeholder' => 'Enter instructions for providers when resubmission is allowed',
                            ],
                        ) !!}
                        <small class="form-text text-muted">Instructions shown to providers when they can resubmit</small>
                    </div>
                </div>
            </div>

            <div class="border-top pt-3 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Save Settings
                </button>
                <a href="{{ url('settings/app/globals') }}" class="btn btn-default ml-2">
                    <i class="fas fa-undo mr-1"></i> Cancel
                </a>
            </div>

            {!! Form::close() !!}
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-info-circle mr-2" style="color:var(--info)"></i>
                Current Resubmission Statistics
            </h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-primary"><i class="fas fa-redo"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Resubmissions</span>
                            <span class="info-box-number">{{ \App\Models\EProvider::sum('resubmission_count') }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Can Resubmit</span>
                            <span
                                class="info-box-number">{{ \App\Models\EProvider::where('can_resubmit', true)->count() }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-danger"><i class="fas fa-ban"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Max Limit Reached</span>
                            <span
                                class="info-box-number">{{ \App\Models\EProvider::where('resubmission_count', '>=', setting('max_resubmissions', 3))->count() }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="info-box">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Rejected Providers</span>
                            <span
                                class="info-box-number">{{ \App\Models\EProvider::where('verification_status', 'rejected')->count() }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

