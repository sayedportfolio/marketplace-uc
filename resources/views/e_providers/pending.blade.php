@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Pending Providers<span class="ch-sep">|</span><small class="ch-sub">Providers waiting
                            for approval</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">Pending Providers</li>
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
                    <i class="fas fa-clock mr-2" style="color:var(--warning)"></i>
                    <span style="font-size:14px;font-weight:600">Pending Providers</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ route('eProviders.index') }}" class="btn btn-default btn-sm"><i
                                class="fas fa-check-circle mr-1"></i><span
                                class="d-none d-lg-inline-block">Approved</span></a>
                        <a href="{{ route('eProviders.rejected') }}" class="btn btn-default btn-sm"><i
                                class="fas fa-times-circle mr-1"></i><span
                                class="d-none d-lg-inline-block">Rejected</span></a>
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                <!-- Bulk Action Bar -->
                <div id="bulk-action-bar" class="d-none mb-3 p-2 rounded d-flex align-items-center"
                    style="background:var(--primary-light);gap:8px;border:1px solid rgba(var(--primary-rgb),0.2)">
                    <span id="bulk-selected-count" style="font-size:13px;font-weight:600;color:var(--primary)">0
                        selected</span>
                    <button class="btn btn-sm dt-action-success" id="bulk-approve-btn">
                        <i class="fas fa-check mr-1"></i>Approve Selected
                    </button>
                    <button class="btn btn-sm dt-action-delete" id="bulk-reject-btn">
                        <i class="fas fa-times mr-1"></i>Reject Selected
                    </button>
                    <button class="btn btn-sm dt-action-secondary ml-auto" id="bulk-clear-btn">
                        <i class="fas fa-times-circle mr-1"></i>Clear
                    </button>
                </div>
                {!! $dataTable->table(['class' => 'table table-striped table-bordered']) !!}
            </div>
        </div>

        <!-- Provider Detail Modal -->
        <div class="modal fade" id="providerDetailModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-store mr-2" style="color:var(--primary)"></i>Provider
                            Application Review</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" id="providerDetailsContent"
                        style="padding:1.5rem;max-height:70vh;overflow-y:auto">
                        <div class="text-center py-5">
                            <i class="fas fa-spinner fa-spin fa-2x" style="color:var(--primary)"></i>
                            <p class="mt-2 text-muted">Loading provider details...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-danger" id="rejectBtn" style="display:none;">
                            <i class="fas fa-times mr-1"></i>Reject
                        </button>
                        <button type="button" class="btn btn-success" id="approveBtn" style="display:none;">
                            <i class="fas fa-check mr-1"></i>Approve
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Approval Comment Modal -->
        <div class="modal fade" id="approvalModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-check-circle mr-2 text-success"></i>Approve Provider
                            Application</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle mr-1"></i> You are about to approve this provider application.
                        </div>
                        <div class="form-group mb-0">
                            <label class="form-label" for="approvalComment">Approval Comment <span
                                    class="text-muted">(Optional)</span></label>
                            <textarea class="form-control" id="approvalComment" rows="3"
                                placeholder="Add any notes or comments about this approval (max 500 characters)" maxlength="500"></textarea>
                            <small class="form-text text-muted"><span id="approvalCommentCount">0</span>/500
                                characters</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success" id="confirmApproveBtn">
                            <i class="fas fa-check mr-1"></i>Confirm Approval
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rejection Reason Modal -->
        <div class="modal fade" id="rejectionModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-times-circle mr-2 text-danger"></i>Reject Provider
                            Application</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label class="form-label" for="rejectionReason">Rejection Reason <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" id="rejectionReason" rows="4"
                                placeholder="Please provide a detailed reason for rejection (minimum 10 characters)" required></textarea>
                            <small class="form-text text-muted">This reason will be sent to the provider.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmRejectBtn">
                            <i class="fas fa-times mr-1"></i>Confirm Rejection
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Bulk Rejection Reason Modal -->
        <div class="modal fade" id="bulkRejectionModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-times-circle mr-2 text-danger"></i>Bulk Reject Providers
                        </h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group mb-0">
                            <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="bulkRejectionReason" rows="4"
                                placeholder="Reason will be sent to all selected providers (min 10 characters)" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" id="confirmBulkRejectBtn">
                            <i class="fas fa-times mr-1"></i>Confirm Bulk Rejection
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
        </script>

        <script>
            // Cache buster: {{ now() }}
            let currentProviderId = null;

            function showNotification(message, type) {
                var bg = type === 'success' ? '#28a745' : '#dc3545';
                var $n = $('<div>')
                    .text(message)
                    .css({
                        position: 'fixed',
                        top: '20px',
                        right: '20px',
                        zIndex: 99999,
                        background: bg,
                        color: '#fff',
                        padding: '12px 20px',
                        borderRadius: '6px',
                        fontWeight: '600',
                        fontSize: '14px',
                        boxShadow: '0 4px 12px rgba(0,0,0,0.2)',
                        opacity: 0
                    })
                    .appendTo('body')
                    .animate({
                        opacity: 1
                    }, 200);
                setTimeout(function() {
                    $n.animate({
                        opacity: 0
                    }, 300, function() {
                        $n.remove();
                    });
                }, 3000);
            }

            function reloadPendingTable() {
                // Try known DataTable keys
                var keys = Object.keys(window.LaravelDataTables || {});
                if (keys.length > 0) {
                    window.LaravelDataTables[keys[0]].ajax.reload(null, false);
                } else {
                    // Fallback: reload page after short delay
                    setTimeout(function() {
                        location.reload();
                    }, 500);
                }
            }

            // ── Bulk selection ──────────────────────────────────────────
            function getSelectedIds() {
                return $('.pending-row-check:checked').map(function() {
                    return parseInt($(this).val());
                }).get();
            }

            function updateBulkBar() {
                var ids = getSelectedIds();
                if (ids.length > 0) {
                    $('#bulk-action-bar').removeClass('d-none').addClass('d-flex');
                    $('#bulk-selected-count').text(ids.length + ' selected');
                } else {
                    $('#bulk-action-bar').addClass('d-none').removeClass('d-flex');
                }
            }

            $(document).on('change', '#select-all-pending', function() {
                $('.pending-row-check').prop('checked', $(this).is(':checked'));
                updateBulkBar();
            });

            $(document).on('change', '.pending-row-check', function() {
                var total = $('.pending-row-check').length;
                var checked = $('.pending-row-check:checked').length;
                $('#select-all-pending').prop('indeterminate', checked > 0 && checked < total);
                $('#select-all-pending').prop('checked', checked === total);
                updateBulkBar();
            });

            $('#bulk-clear-btn').click(function() {
                $('.pending-row-check, #select-all-pending').prop('checked', false);
                updateBulkBar();
            });

            $('#bulk-approve-btn').click(function() {
                var ids = getSelectedIds();
                if (!ids.length) return;
                if (!confirm('Approve ' + ids.length + ' selected provider(s)?')) return;
                $.ajax({
                    url: '/api/admin/providers/bulk-approve',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    data: {
                        ids: ids
                    },
                    success: function(r) {
                        showNotification(r.message, 'success');
                        reloadPendingTable();
                        updateBulkBar();
                    },
                    error: function(xhr) {
                        showNotification('Error: ' + (xhr.responseJSON?.message || 'Unknown error'),
                            'danger');
                    }
                });
            });

            $('#bulk-reject-btn').click(function() {
                if (!getSelectedIds().length) return;
                $('#bulkRejectionReason').val('');
                $('#bulkRejectionModal').modal('show');
            });

            $('#confirmBulkRejectBtn').click(function() {
                var reason = $('#bulkRejectionReason').val().trim();
                if (reason.length < 10) {
                    alert('Please provide a reason (min 10 characters)');
                    return;
                }
                var ids = getSelectedIds();
                var $btn = $(this);
                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Processing...');
                $.ajax({
                    url: '/api/admin/providers/bulk-reject',
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    data: {
                        ids: ids,
                        reason: reason
                    },
                    success: function(r) {
                        $('#bulkRejectionModal').modal('hide');
                        showNotification(r.message, 'success');
                        reloadPendingTable();
                        updateBulkBar();
                    },
                    error: function(xhr) {
                        showNotification('Error: ' + (xhr.responseJSON?.message || 'Unknown error'),
                            'danger');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fas fa-times mr-1"></i>Confirm Bulk Rejection');
                    }
                });
            });

            $(document).on('draw.dt', function() {
                $('#select-all-pending').prop('checked', false);
                updateBulkBar();
            });

            // Quick approve directly from table row
            $(document).on('click', '.quick-approve', function() {
                currentProviderId = $(this).data('id');
                $('#approvalComment').val('');
                $('#approvalCommentCount').text('0');
                $('#approvalModal').modal('show');
            });

            // Quick reject directly from table row
            $(document).on('click', '.quick-reject', function() {
                currentProviderId = $(this).data('id');
                $('#rejectionReason').val('');
                $('#rejectionModal').modal('show');
            });

            // View provider details
            $(document).on('click', '.view-details', function() {
                currentProviderId = $(this).data('id');
                $('#providerDetailModal').modal('show');
                loadProviderDetails(currentProviderId);
            });

            function loadProviderDetails(providerId) {
                $('#providerDetailsContent').html(`
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin fa-3x"></i>
                    <p>Loading provider details...</p>
                </div>
            `);
                $('#approveBtn, #rejectBtn').hide();

                $.ajax({
                    url: `/eProviders/${providerId}/details`,
                    method: 'GET',
                    success: function(response) {
                        console.log('Provider Details Response:', response);
                        if (response.success) {
                            console.log('Provider Rejections:', response.provider.rejections);
                            displayProviderDetails(response.provider);
                            $('#providerDetailModal .modal-title').text(response.provider.name +
                                ' — Application Review');
                            $('#approveBtn, #rejectBtn').show();
                        } else {
                            $('#providerDetailsContent').html(`
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> Failed to load provider details
                            </div>
                        `);
                        }
                    },
                    error: function() {
                        $('#providerDetailsContent').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i> Error loading provider details
                        </div>
                    `);
                    }
                });
            }

            function displayProviderDetails(provider) {

                let documentsHtml = provider.documents && provider.documents.length ?
                    provider.documents.map(doc =>
                        '<div class="col-sm-6 col-md-4 mb-3"><div class="doc-card d-flex flex-column align-items-center justify-content-between p-3 border rounded" style="gap:8px;min-height:130px"><i class="fas fa-file-alt fa-2x" style="color:var(--primary);opacity:0.7"></i><div class="text-center"><div style="font-size:11px;font-weight:600;text-transform:uppercase">' +
                        doc.type.replace(/_/g, ' ') +
                        '</div><div class="text-muted" style="font-size:11px;word-break:break-all">' + doc.filename +
                        '</div></div><div class="d-flex" style="gap:4px"><a href="' + doc.url +
                        '" target="_blank" class="btn btn-sm btn-primary" style="font-size:11px;padding:3px 10px"><i class="fas fa-eye mr-1"></i>View</a><a href="/documents/' +
                        doc.id +
                        '/download" target="_blank" class="btn btn-sm btn-default" style="font-size:11px;padding:3px 10px"><i class="fas fa-download mr-1"></i>Save</a></div></div></div>'
                    ).join('') :
                    '<div class="col-12"><p class="text-muted small mb-0">No documents uploaded</p></div>';

                let rejectionHistoryHtml = '';
                if (provider.rejections && provider.rejections.length > 0) {
                    let rejectionsHtml = provider.rejections.map(function(rejection) {
                        let statusBadge = rejection.status === 'resubmitted' ?
                            '<span class="badge badge-info"><i class="fas fa-redo mr-1"></i>Resubmitted' + (rejection
                                .resubmitted_at ? ' · ' + rejection.resubmitted_at : '') + '</span>' :
                            rejection.status === 'resolved' ?
                            '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>Resolved</span>' :
                            '<span class="badge badge-warning"><i class="fas fa-clock mr-1"></i>Pending</span>';
                        return '<div class="d-flex mb-3" style="gap:12px"><div class="flex-shrink-0 mt-1"><i class="fas fa-times-circle text-danger"></i></div><div class="flex-grow-1 p-3 rounded" style="background:#fff5f5;border:1px solid #fecaca"><div class="d-flex justify-content-between align-items-start mb-1"><span style="font-size:13px;font-weight:600">Rejected by ' +
                            rejection.rejected_by + '</span><small class="text-muted">' + rejection.rejected_at +
                            '</small></div><p class="mb-2" style="font-size:13px">' + rejection.reason + '</p>' +
                            statusBadge + '</div></div>';
                    }).join('');
                    rejectionHistoryHtml =
                        '<div class="modal-section"><div class="modal-section-title"><i class="fas fa-history mr-2"></i>Rejection History <span class="badge badge-danger ml-1">' +
                        provider.rejections.length + '</span></div><div class="mt-2">' + rejectionsHtml + '</div></div>';
                }

                let currentRejectionHtml = provider.verification_status === 'rejected' && provider.rejection_reason ?
                    '<div class="alert alert-danger mb-0 mt-3" style="font-size:13px"><strong><i class="fas fa-exclamation-triangle mr-1"></i>Current Rejection Reason</strong><p class="mb-0 mt-1">' +
                    provider.rejection_reason + '</p></div>' : '';

                let statusBadge = '';
                if (provider.verification_status === 'approved') statusBadge = '<span class="badge badge-success">Approved</span>';
                else if (provider.verification_status === 'rejected') statusBadge = '<span class="badge badge-danger">Rejected</span>';
                else if (provider.verification_status === 'suspended') statusBadge = '<span class="badge badge-warning">Suspended</span>';
                else statusBadge = '<span class="badge badge-secondary">Pending</span>';

                // Identity Verification section
                let identityHtml = '';
                const iv = provider.identity_verification;
                if (!iv) {
                    identityHtml =
                        '<div class="modal-section"><div class="modal-section-title"><i class="fas fa-id-card mr-2"></i>Identity Verification</div><div class="alert alert-warning mt-2 mb-0" style="font-size:13px"><i class="fas fa-exclamation-triangle mr-1"></i> Not started</div></div>';
                } else {
                    const statusColors = {
                        approved: 'badge-success',
                        declined: 'badge-danger',
                        failed: 'badge-danger',
                        submitted: 'badge-info',
                        pending: 'badge-warning'
                    };
                    const statusIcons = {
                        approved: 'fa-check',
                        declined: 'fa-times',
                        failed: 'fa-times',
                        submitted: 'fa-clock',
                        pending: 'fa-hourglass-half'
                    };
                    const ivBadgeColor = statusColors[iv.status] || 'badge-secondary';
                    const ivBadgeIcon = statusIcons[iv.status] || 'fa-question';
                    const ivBadge = '<span class="badge ' + ivBadgeColor + '"><i class="fas ' + ivBadgeIcon + ' mr-1"></i>' + (
                        iv.status.charAt(0).toUpperCase() + iv.status.slice(1)) + '</span>';
                    let ivRows =
                        '<div class="col-sm-6"><div class="info-item"><span class="info-label">Status</span><span class="info-value">' +
                        ivBadge + '</span></div></div>';
                    const methodBadge = iv.verification_method === 'manual' ?
                        '<span class="badge badge-warning"><i class="fas fa-user-shield mr-1"></i>Manual (Admin)</span>' :
                        '<span class="badge badge-info"><i class="fas fa-robot mr-1"></i>Auto (Persona)</span>';
                    ivRows +=
                        '<div class="col-sm-6"><div class="info-item"><span class="info-label">Method</span><span class="info-value">' +
                        methodBadge + '</span></div></div>';
                    if (iv.manually_verified_by) ivRows +=
                        '<div class="col-sm-6"><div class="info-item"><span class="info-label">Verified By</span><span class="info-value">' +
                        iv.manually_verified_by + '</span></div></div>';
                    ivRows +=
                        '<div class="col-sm-6"><div class="info-item"><span class="info-label">Inquiry ID</span><span class="info-value" style="font-size:11px;word-break:break-all">' +
                        (iv.inquiry_id || '—') + '</span></div></div>';
                    if (iv.submitted_at) ivRows +=
                        '<div class="col-sm-6"><div class="info-item"><span class="info-label">Submitted</span><span class="info-value">' +
                        iv.submitted_at + '</span></div></div>';
                    if (iv.verified_at) ivRows +=
                        '<div class="col-sm-6"><div class="info-item"><span class="info-label">Verified At</span><span class="info-value">' +
                        iv.verified_at + '</span></div></div>';
                    identityHtml =
                        '<div class="modal-section"><div class="modal-section-title"><i class="fas fa-id-card mr-2"></i>Identity Verification</div><div class="row mt-2" style="row-gap:8px">' +
                        ivRows + '</div></div>';
                }

                let avatarHtml = provider.image_url ?
                    '<img src="' + provider.image_url +
                    '" class="rounded" style="width:80px;height:80px;object-fit:cover;border:2px solid var(--border)" alt="">' :
                    '<div class="rounded d-flex align-items-center justify-content-center" style="width:80px;height:80px;background:var(--primary-light);border:2px solid var(--border)"><i class="fas fa-store fa-2x" style="color:var(--primary)"></i></div>';

                let descHtml = provider.description ?
                    '<div class="col-12"><div class="info-item"><span class="info-label">Description</span><span class="info-value">' +
                    provider.description + '</span></div></div>' : '';

                let html = '<div class="provider-modal-body">' +
                    '<div class="d-flex align-items-start mb-4" style="gap:20px">' +
                    '<div class="flex-shrink-0">' + avatarHtml + '</div>' +
                    '<div class="flex-grow-1 min-width-0">' +
                    '<div class="d-flex align-items-center flex-wrap mb-1" style="gap:8px"><h5 class="mb-0" style="font-size:18px;font-weight:700">' +
                    provider.name + '</h5>' + statusBadge + '</div>' +
                    '<div class="text-muted" style="font-size:13px">' + provider.business_type + '</div>' +
                    currentRejectionHtml +
                    '</div>' +
                    '</div>' +
                    '<div class="modal-section"><div class="modal-section-title"><i class="fas fa-info-circle mr-2"></i>Provider Information</div>' +
                    '<div class="row mt-2" style="row-gap:8px">' +
                    '<div class="col-sm-6"><div class="info-item"><span class="info-label">Email</span><span class="info-value">' +
                    (provider.email || '—') + '</span></div></div>' +
                    '<div class="col-sm-6"><div class="info-item"><span class="info-label">Phone</span><span class="info-value">' +
                    (provider.phone_number || '—') + '</span></div></div>' +
                    '<div class="col-sm-6"><div class="info-item"><span class="info-label">Mobile</span><span class="info-value">' +
                    (provider.mobile_number || '—') + '</span></div></div>' +
                    '<div class="col-sm-6"><div class="info-item"><span class="info-label">Business Type</span><span class="info-value">' +
                    (provider.business_type || '—') + '</span></div></div>' +
                    descHtml +
                    '</div>' +
                    '</div>' +
                    '<div class="modal-section"><div class="modal-section-title"><i class="fas fa-file-alt mr-2"></i>Verification Documents</div><div class="row mt-2">' +
                    documentsHtml + '</div></div>' +
                    identityHtml +
                    rejectionHistoryHtml +
                    '</div>';

                $('#providerDetailsContent').html(html);
            }

            // Show approval modal
            $('#approveBtn').click(function() {
                if (!currentProviderId) return;
                $('#providerDetailModal').modal('hide');
                $('#approvalModal').modal('show');
                $('#approvalComment').val('');
                $('#approvalCommentCount').text('0');
            });

            // Character count for approval comment
            $('#approvalComment').on('input', function() {
                var length = $(this).val().length;
                $('#approvalCommentCount').text(length);
            });

            // Confirm approval
            $('#confirmApproveBtn').click(function() {
                if (!currentProviderId) return;

                var $btn = $(this);
                var comment = $('#approvalComment').val().trim();
                var approveUrl = '/api/admin/providers/' + currentProviderId + '/approve';

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Processing...');

                $.ajax({
                    url: approveUrl,
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    data: {
                        comment: comment || null
                    },
                    success: function(response) {
                        $('#approvalModal').modal('hide');
                        showNotification('Provider approved successfully!', 'success');
                        reloadPendingTable();
                    },
                    error: function(xhr) {
                        var errorMsg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON
                            .message : 'Unknown error';
                        showNotification('Error: ' + errorMsg, 'danger');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fas fa-check mr-1"></i>Confirm Approval');
                    }
                });
            });

            // Show rejection modal
            $('#rejectBtn').click(function() {
                $('#providerDetailModal').modal('hide');
                $('#rejectionModal').modal('show');
                $('#rejectionReason').val('');
            });

            // Confirm rejection
            $('#confirmRejectBtn').click(function() {
                let reason = $('#rejectionReason').val().trim();

                if (reason.length < 10) {
                    alert('Please provide a detailed rejection reason (minimum 10 characters)');
                    return;
                }

                if (!currentProviderId) return;

                var $btn = $(this);
                var rejectUrl = '/api/admin/providers/' + currentProviderId + '/reject';

                $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Processing...');

                $.ajax({
                    url: rejectUrl,
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                        'Accept': 'application/json'
                    },
                    data: {
                        reason: reason
                    },
                    success: function(response) {
                        $('#rejectionModal').modal('hide');
                        showNotification('Provider rejected successfully!', 'success');
                        reloadPendingTable();
                    },
                    error: function(xhr) {
                        showNotification('Error: ' + (xhr.responseJSON?.message || 'Unknown error'),
                            'danger');
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html(
                            '<i class="fas fa-times mr-1"></i>Confirm Rejection');
                    }
                });
            });
        </script>
    @endpush

