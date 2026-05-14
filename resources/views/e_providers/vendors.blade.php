@extends('layouts.app')

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Provider Management<span class="ch-sep">|</span><small class="ch-sub">Manage all
                            providers and their status</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">Providers</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>
        @include('flash::message')

        <div class="row mb-3">
            <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="dcard dcard--info">
                    <div class="dcard__inner">
                        <div class="dcard__content">
                            <div class="dcard__num">{{ $totalCount }}</div>
                            <div class="dcard__lbl">Total Providers</div>
                        </div>
                        <div class="dcard__bg-icon"><i class="fas fa-users"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="dcard dcard--success">
                    <div class="dcard__inner">
                        <div class="dcard__content">
                            <div class="dcard__num">{{ $activeCount }}</div>
                            <div class="dcard__lbl">Active Providers</div>
                        </div>
                        <div class="dcard__bg-icon"><i class="fas fa-check-circle"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="dcard dcard--warning">
                    <div class="dcard__inner">
                        <div class="dcard__content">
                            <div class="dcard__num">{{ $suspendedCount }}</div>
                            <div class="dcard__lbl">Suspended Providers</div>
                        </div>
                        <div class="dcard__bg-icon"><i class="fas fa-ban"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3 mb-3 mb-md-0">
                <div class="dcard dcard--primary">
                    <div class="dcard__inner">
                        <div class="dcard__content">
                            <div class="dcard__num">{{ $pendingCount }}</div>
                            <div class="dcard__lbl">Pending Approval</div>
                        </div>
                        <div class="dcard__bg-icon"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-users mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">All Providers</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm btn-default dropdown-toggle" data-toggle="dropdown"
                                data-boundary="window">
                                <i class="fas fa-filter mr-1"></i><span class="d-none d-lg-inline-block">Filter by
                                    Status</span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item filter-status" href="#" data-status="">All</a>
                                <a class="dropdown-item filter-status" href="#" data-status="accepted">Active</a>
                                <a class="dropdown-item filter-status" href="#" data-status="suspended">Suspended</a>
                                <a class="dropdown-item filter-status" href="#" data-status="pending">Pending</a>
                                <a class="dropdown-item filter-status" href="#" data-status="rejected">Rejected</a>
                            </div>
                        </div>
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                {!! $dataTable->table(['class' => 'table table-striped table-bordered'], true) !!}
            </div>
        </div>
    </div>

    <!-- Suspend Confirmation Modal -->
    <div class="modal fade" id="suspendModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-ban mr-2 text-warning"></i>Suspend Provider</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to suspend <strong id="suspendProviderName"></strong>?</p>
                    <p class="text-muted mb-0">The provider will be excluded from customer search results and will not be
                        able to receive new bookings.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" id="confirmSuspendBtn">
                        <i class="fas fa-ban mr-1"></i>Confirm Suspension
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Reactivate Confirmation Modal -->
    <div class="modal fade" id="reactivateModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-check-circle mr-2 text-success"></i>Reactivate Provider</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to reactivate <strong id="reactivateVendorName"></strong>?</p>
                    <p class="text-muted mb-0">The provider will be able to appear in customer search results and receive
                        new bookings.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="confirmReactivateBtn">
                        <i class="fas fa-check-circle mr-1"></i>Confirm Reactivation
                    </button>
                </div>
            </div>
        </div>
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
        $(function() {
            renderButtons('dataTableBuilder');
        });

        let currentProviderId = null;
        let currentStatusFilter = '';

        // Filter by status
        $(document).on('click', '.filter-status', function(e) {
            e.preventDefault();
            currentStatusFilter = $(this).data('status');

            // Update DataTable with filter
            window.LaravelDataTables['dataTableBuilder'].ajax.url(
                '{{ route('eProviders.list') }}?status=' + currentStatusFilter
            ).load();
        });

        // Show suspend modal
        $(document).on('click', '.suspend-vendor', function() {
            currentProviderId = $(this).data('id');
            $('#suspendProviderName').text($(this).data('name'));
            $('#suspendModal').modal('show');
        });

        // Confirm suspend
        $('#confirmSuspendBtn').click(function() {
            if (!currentProviderId) return;

            // Use current page's base URL instead of hardcoded URL
            var baseUrl = window.location.origin + window.location.pathname.replace(/\/e_providers.*$/, '');
            var suspendUrl = baseUrl + '/api/admin/providers/' + currentProviderId + '/suspend';

            $.ajax({
                url: suspendUrl,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function(response) {
                    $('#suspendModal').modal('hide');
                    alert('Provider suspended successfully!');
                    window.LaravelDataTables['vendordatatable-table'].ajax.reload();
                    // Reload page to update counts
                    location.reload();
                },
                error: function(xhr) {
                    alert('Error suspending provider: ' + (xhr.responseJSON?.message ||
                        'Unknown error'));
                }
            });
        });

        // Show reactivate modal
        $(document).on('click', '.reactivate-vendor', function() {
            currentProviderId = $(this).data('id');
            $('#reactivateProviderName').text($(this).data('name'));
            $('#reactivateModal').modal('show');
        });

        // Confirm reactivate
        $('#confirmReactivateBtn').click(function() {
            if (!currentProviderId) return;

            // Use current page's base URL instead of hardcoded URL
            var baseUrl = window.location.origin + window.location.pathname.replace(/\/e_providers.*$/, '');
            var reactivateUrl = baseUrl + '/api/admin/providers/' + currentProviderId + '/reactivate';

            $.ajax({
                url: reactivateUrl,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function(response) {
                    $('#reactivateModal').modal('hide');
                    alert('Provider reactivated successfully!');
                    window.LaravelDataTables['vendordatatable-table'].ajax.reload();
                    // Reload page to update counts
                    location.reload();
                },
                error: function(xhr) {
                    alert('Error reactivating provider: ' + (xhr.responseJSON?.message ||
                        'Unknown error'));
                }
            });
        });
    </script>
@endpush
