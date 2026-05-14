@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Rejected Providers<span class="ch-sep">|</span><small class="ch-sub">View rejection
                            history and allow resubmission</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('eProviders.pending') }}">Pending Providers</a></li>
                        <li class="breadcrumb-item active">Rejected Providers</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-times-circle mr-2" style="color:var(--danger)"></i>
                    <span style="font-size:14px;font-weight:600">Rejected Providers</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ route('eProviders.index') }}" class="btn btn-default btn-sm"><i
                                class="fas fa-check-circle mr-1"></i><span
                                class="d-none d-lg-inline-block">Approved</span></a>
                        <a href="{{ route('eProviders.pending') }}" class="btn btn-default btn-sm"><i
                                class="fas fa-clock mr-1"></i><span class="d-none d-lg-inline-block">Pending</span></a>
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                {!! $dataTable->table(['class' => 'table table-striped table-bordered'], true) !!}
            </div>
        </div>
    </div>

    <!-- Allow Resubmission Confirmation Modal -->
    <div class="modal fade" id="allowResubmitModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-redo mr-2 text-success"></i>Allow Resubmission</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to allow this provider to resubmit their application?</p>
                    <p class="text-muted small">An email notification will be sent to the provider.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="confirmAllowResubmitBtn">
                        <i class="fas fa-check mr-1"></i>Allow Resubmission
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Toast Notification -->
    <div class="toast" id="successToast" style="position:fixed;top:20px;right:20px;z-index:9999;display:none">
        <div class="toast-header bg-success text-white">
            <i class="fas fa-check-circle mr-2"></i>
            <strong class="mr-auto">Success</strong>
            <button type="button" class="ml-2 mb-1 close text-white" data-dismiss="toast"><span>&times;</span></button>
        </div>
        <div class="toast-body" id="successToastMessage">Resubmission allowed! Email notification sent to the provider.
        </div>
    </div>

    <!-- Error Toast Notification -->
    <div class="toast" id="errorToast" style="position:fixed;top:20px;right:20px;z-index:9999;display:none">
        <div class="toast-header bg-danger text-white">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <strong class="mr-auto">Error</strong>
            <button type="button" class="ml-2 mb-1 close text-white" data-dismiss="toast"><span>&times;</span></button>
        </div>
        <div class="toast-body" id="errorToastMessage">An error occurred</div>
    </div>
@endsection

@push('css_lib')
    @include('layouts.datatables_css')
@endpush

@push('scripts_lib')
    @include('layouts.datatables_js')
@endpush

@push('scripts')
    {!! $dataTable->scripts() !!}

    <script>
        var currentProviderId = null;

        $(function() {
            renderButtons('dataTableBuilder');
        });

        // Show confirmation modal when clicking allow resubmit button
        $(document).on('click', '.allow-resubmit-btn', function() {
            currentProviderId = $(this).data('id');
            $('#allowResubmitModal').modal('show');
        });

        // Handle confirm button click
        $('#confirmAllowResubmitBtn').click(function() {
            if (!currentProviderId) return;

            var $btn = $(this);
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Processing...');

            $.ajax({
                url: '/api/admin/providers/' + currentProviderId + '/allow-resubmission',
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function() {
                    $('#allowResubmitModal').modal('hide');
                    showSuccessToast('Resubmission allowed! Email notification sent to the provider.');
                    setTimeout(function() {
                        location.reload();
                    }, 1500);
                },
                error: function(xhr) {
                    $('#allowResubmitModal').modal('hide');
                    showErrorToast('Error: ' + (xhr.responseJSON?.message || 'Unknown error'));
                },
                complete: function() {
                    $btn.prop('disabled', false).html(
                        '<i class="fas fa-check mr-1"></i>Allow Resubmission');
                    currentProviderId = null;
                }
            });
        });

        // Show success toast notification
        function showSuccessToast(message) {
            $('#successToastMessage').text(message);
            $('#successToast').fadeIn().delay(3000).fadeOut();
        }

        // Show error toast notification
        function showErrorToast(message) {
            $('#errorToastMessage').text(message);
            $('#errorToast').fadeIn().delay(5000).fadeOut();
        }
    </script>
@endpush
