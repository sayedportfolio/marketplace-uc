@extends('layouts.app')

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.e_provider_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.e_provider_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{{ request('from') === 'rejected' ? route('eProviders.rejected') : route('eProviders.index') }}">{{ trans('lang.e_provider_plural') }}</a>
                        </li>
                        <li class="breadcrumb-item active">{{ trans('lang.e_provider_desc') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->
    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center justify-content-between w-100">
                    <div class="d-flex align-items-center" style="gap:8px">
                        <i class="fas fa-store" style="color:var(--primary)"></i>
                        <span style="font-size:14px;font-weight:600">{{ trans('lang.e_provider_plural') }}</span>
                    </div>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ request('from') === 'rejected' ? route('eProviders.rejected') : route('eProviders.index') }}"
                            class="btn btn-default btn-sm">
                            <i class="fas fa-list mr-1"></i><span
                                class="d-none d-lg-inline-block">{{ trans('lang.e_provider_table') }}</span>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    @include('e_providers.show_fields')

                    {{-- Action Buttons --}}
                    <div class="col-12 border-top pt-4 mt-2">
                        <div class="d-flex flex-wrap justify-content-end" style="gap:8px">
                            @if ($eProvider->verification_status === 'approved')
                                <button type="button" class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#reverificationModal">
                                    <i class="fas fa-redo mr-1"></i><span class="d-none d-sm-inline">Request
                                    </span>Re-verification
                                </button>
                            @endif
                            @if ($eProvider->verification_status === 'rejected' && !$eProvider->can_resubmit)
                                <button type="button" class="btn btn-info btn-sm"
                                    onclick="allowResubmission({{ $eProvider->id }})">
                                    <i class="fas fa-unlock mr-1"></i><span class="d-none d-sm-inline">Allow
                                    </span>Resubmission
                                </button>
                            @endif
                            @can('eProviders.edit')
                                <a href="{{ route('eProviders.edit', $eProvider->id) }}{{ request('from') ? '?from=' . request('from') : '' }}"
                                    class="btn btn-primary btn-sm">
                                    <i class="fas fa-edit mr-1"></i><span
                                        class="d-none d-sm-inline">{{ trans('lang.e_provider_edit') }}</span>
                                </a>
                            @endcan
                            <a href="{{ request('from') === 'rejected' ? route('eProviders.rejected') : route('eProviders.index') }}"
                                class="btn btn-default btn-sm">
                                <i class="fa fa-undo mr-1"></i>{{ trans('lang.back') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
        </div>
    </div>

    <!-- Re-verification Success Toast -->
    <div class="toast" id="reverificationSuccessToast"
        style="position:fixed;top:20px;right:20px;z-index:9999;display:none">
        <div class="toast-header bg-success text-white">
            <i class="fas fa-check-circle mr-2"></i>
            <strong class="mr-auto">Success</strong>
            <button type="button" class="ml-2 mb-1 close text-white" data-dismiss="toast"><span>&times;</span></button>
        </div>
        <div class="toast-body">Re-verification requested successfully! Email notification sent to the provider.
        </div>
    </div>

    <!-- Re-verification Error Toast -->
    <div class="toast" id="reverificationErrorToast" style="position:fixed;top:20px;right:20px;z-index:9999;display:none">
        <div class="toast-header bg-danger text-white">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <strong class="mr-auto">Error</strong>
            <button type="button" class="ml-2 mb-1 close text-white" data-dismiss="toast"><span>&times;</span></button>
        </div>
        <div class="toast-body" id="reverificationErrorToastMessage">An error occurred</div>
    </div>
@endsection

<!-- Re-verification Modal -->
<div class="modal fade" id="reverificationModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Re-verification</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> This will require the provider to re-submit verification
                    documents.
                </div>
                <div class="form-group">
                    <label for="reverificationReason">Reason for Re-verification *</label>
                    <textarea class="form-control" id="reverificationReason" rows="4"
                        placeholder="Please provide a detailed reason (minimum 10 characters)" required></textarea>
                    <small class="form-text text-muted">This reason will be sent to the provider.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="confirmReverification()">
                    <i class="fas fa-redo"></i> Request Re-verification
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        function confirmReverification() {
            var reason = $('#reverificationReason').val().trim();

            if (reason.length < 10) {
                alert('Please provide a detailed reason (minimum 10 characters)');
                return;
            }

            var providerId = {{ $eProvider->id }};

            $.ajax({
                url: '/api/admin/providers/' + providerId + '/request-reverification',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                data: {
                    reason: reason
                },
                success: function(response) {
                    $('#reverificationModal').modal('hide');
                    $('#reverificationSuccessToast').fadeIn().delay(3000).fadeOut();
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                },
                error: function(xhr) {
                    $('#reverificationModal').modal('hide');
                    var errorMsg = 'Unknown error';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.statusText) {
                        errorMsg = xhr.statusText + ' (' + xhr.status + ')';
                    }
                    $('#reverificationErrorToastMessage').text('Error: ' + errorMsg);
                    $('#reverificationErrorToast').fadeIn().delay(5000).fadeOut();
                }
            });
        }

        function allowResubmission(providerId) {
            if (!confirm('Allow this provider to resubmit their application?')) {
                return;
            }

            $.ajax({
                url: '/api/admin/providers/' + providerId + '/allow-resubmission',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                data: {
                    deadline: null // Optional: can add deadline picker
                },
                success: function(response) {
                    alert('Resubmission allowed successfully!');
                    location.reload();
                },
                error: function(xhr) {
                    var errorMsg = 'Unknown error';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.statusText) {
                        errorMsg = xhr.statusText + ' (' + xhr.status + ')';
                    }
                    alert('Error allowing resubmission: ' + errorMsg);
                }
            });
        }
    </script>
@endpush

