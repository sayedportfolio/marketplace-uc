{{-- Provider Overview Header --}}
<div class="col-12 mb-4">
    <div class="d-flex align-items-start" style="gap:20px">
        <div class="flex-shrink-0">
            @if ($eProvider->getFirstMediaUrl('image', 'thumb') || $eProvider->getFirstMediaUrl('image'))
                <img src="{{ $eProvider->getFirstMediaUrl('image', 'thumb') ?: $eProvider->getFirstMediaUrl('image') }}"
                    alt="{{ $eProvider->name }}" class="rounded"
                    style="width:80px;height:80px;object-fit:cover;border:2px solid var(--border)">
            @else
                <div class="rounded d-flex align-items-center justify-content-center"
                    style="width:80px;height:80px;background:var(--primary-light);border:2px solid var(--border)">
                    <i class="fas fa-store fa-2x" style="color:var(--primary)"></i>
                </div>
            @endif
        </div>
        <div class="flex-grow-1 min-width-0">
            <h5 class="mb-1" style="font-weight:700">{{ $eProvider->name }}</h5>
            <div class="text-muted" style="font-size:13px">{{ $eProvider->eProviderType->name ?? '—' }}</div>
            <div class="mt-2 d-flex flex-wrap" style="gap:4px">
                @if ($eProvider->verification_status === 'approved')
                    <span class="badge badge-success">Approved</span>
                @elseif($eProvider->verification_status === 'rejected')
                    <span class="badge badge-danger">Rejected</span>
                @elseif($eProvider->verification_status === 'suspended')
                    <span class="badge badge-warning">Suspended</span>
                @else
                    <span class="badge badge-secondary">Pending</span>
                @endif
                @if ($eProvider->available)
                    <span class="badge badge-success">Available</span>
                @endif
                @if ($eProvider->featured)
                    <span class="badge badge-primary">Featured</span>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Basic Info --}}
<div class="col-12 mb-4">
    <h6 class="form-section-title"><i class="fas fa-info-circle mr-2"></i>Basic Information</h6>
    <div class="row mt-3" style="row-gap:10px">
        <div class="col-sm-6 col-md-3">
            <div class="info-item">
                <span class="info-label">ID</span>
                <span class="info-value">#{{ $eProvider->id }}</span>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="info-item">
                <span class="info-label">Phone</span>
                <span class="info-value">{{ $eProvider->phone_number ?: '—' }}</span>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="info-item">
                <span class="info-label">Mobile</span>
                <span class="info-value">{{ $eProvider->mobile_number ?: '—' }}</span>
            </div>
        </div>
        <div class="col-sm-6 col-md-3">
            <div class="info-item">
                <span class="info-label">Availability Range</span>
                <span class="info-value">{{ $eProvider->availability_range ?: '—' }}</span>
            </div>
        </div>
        @if ($eProvider->description)
            <div class="col-12">
                <div class="info-item">
                    <span class="info-label">Description</span>
                    <span class="info-value">{{ $eProvider->description }}</span>
                </div>
            </div>
        @endif
    </div>
</div>

{{-- Users & Addresses --}}
<div class="col-md-6 mb-4">
    <h6 class="form-section-title"><i class="fas fa-users mr-2"></i>Associated Users</h6>
    @if ($eProvider->users && $eProvider->users->count() > 0)
        <div class="mt-3" style="display:flex;flex-direction:column;gap:6px">
            @foreach ($eProvider->users as $user)
                <div class="d-flex align-items-center justify-content-between p-2 rounded"
                    style="background:var(--bg-secondary);border:1px solid var(--border)">
                    <div>
                        <div style="font-size:13px;font-weight:600">{{ $user->name }}</div>
                        <div class="text-muted" style="font-size:12px">{{ $user->email }}</div>
                    </div>
                    <small class="text-muted">ID: {{ $user->id }}</small>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted small mt-2 mb-0">No users associated</p>
    @endif
</div>

<div class="col-md-6 mb-4">
    <h6 class="form-section-title"><i class="fas fa-map-marker-alt mr-2"></i>Addresses</h6>
    @if ($eProvider->addresses && $eProvider->addresses->count() > 0)
        <div class="mt-3" style="display:flex;flex-direction:column;gap:6px">
            @foreach ($eProvider->addresses as $address)
                <div class="p-2 rounded" style="background:var(--bg-secondary);border:1px solid var(--border)">
                    <div class="d-flex justify-content-between">
                        <span style="font-size:13px;font-weight:600">{{ $address->title ?? 'Address' }}</span>
                        <small class="text-muted">{{ $address->type }}</small>
                    </div>
                    <small class="text-muted">{{ $address->address }}, {{ $address->city }}, {{ $address->state }}
                        {{ $address->postal_code }}</small>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted small mt-2 mb-0">No addresses associated</p>
    @endif
</div>

{{-- Taxes --}}
@if ($eProvider->taxes && $eProvider->taxes->count() > 0)
    <div class="col-md-6 mb-4">
        <h6 class="form-section-title"><i class="fas fa-percent mr-2"></i>Taxes</h6>
        <div class="mt-3" style="display:flex;flex-direction:column;gap:6px">
            @foreach ($eProvider->taxes as $tax)
                <div class="d-flex align-items-center justify-content-between p-2 rounded"
                    style="background:var(--bg-secondary);border:1px solid var(--border)">
                    <span style="font-size:13px;font-weight:600">{{ $tax->name }}</span>
                    <span class="badge badge-pill"
                        style="background:var(--primary-light);color:var(--primary)">{{ $tax->value }}% ·
                        {{ $tax->type }}</span>
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Status Alerts --}}
@if ($eProvider->approval_comment)
    <div class="col-12 mb-3">
        <div class="alert alert-success mb-0" style="font-size:13px">
            <strong><i class="fas fa-check-circle mr-1"></i>Approval Comment</strong>
            <p class="mb-0 mt-1">{{ $eProvider->approval_comment }}</p>
            @if ($eProvider->approvedBy)
                <small class="text-muted">Approved by: {{ $eProvider->approvedBy->name }}</small>
            @endif
        </div>
    </div>
@endif

@if ($eProvider->rejection_reason)
    <div class="col-12 mb-3">
        <div class="alert alert-danger mb-0" style="font-size:13px">
            <strong><i class="fas fa-exclamation-triangle mr-1"></i>Rejection Reason</strong>
            <p class="mb-0 mt-1">{{ $eProvider->rejection_reason }}</p>
        </div>
    </div>
@endif

@if ($eProvider->can_resubmit && $eProvider->verification_status === 'rejected')
    <div class="col-12 mb-3">
        <div class="alert alert-info mb-0" style="font-size:13px">
            <strong><i class="fas fa-redo mr-1"></i>Resubmission Allowed</strong>
            <div class="mt-1">Attempts: {{ $eProvider->resubmission_count }}/3
                @if ($eProvider->resubmission_deadline)
                    · Deadline: {{ $eProvider->resubmission_deadline->format('M d, Y h:i A') }}
                @endif
            </div>
        </div>
    </div>
@endif

@if ($eProvider->verification_status === 're_verification_required')
    <div class="col-12 mb-3">
        <div class="alert alert-warning mb-0" style="font-size:13px">
            <strong><i class="fas fa-exclamation-triangle mr-1"></i>Re-verification Required</strong>
            @if ($eProvider->reverification_reason)
                <p class="mb-0 mt-1">{{ $eProvider->reverification_reason }}</p>
            @endif
            @if ($eProvider->reverification_requested_at)
                <small class="text-muted">Requested:
                    {{ $eProvider->reverification_requested_at->format('M d, Y h:i A') }}
                    @if ($eProvider->reverificationRequestedBy)
                        by {{ $eProvider->reverificationRequestedBy->name }}
                    @endif
                </small>
            @endif
        </div>
    </div>
@endif

{{-- Rejection History --}}
@if ($eProvider->rejections && $eProvider->rejections->count() > 0)
    <div class="col-12 mb-4">
        <h6 class="form-section-title">
            <i class="fas fa-history mr-2"></i>Rejection History
            <span class="badge badge-danger ml-1">{{ $eProvider->rejections->count() }}</span>
        </h6>
        <div class="mt-3" style="display:flex;flex-direction:column;gap:8px">
            @foreach ($eProvider->rejections->sortByDesc('rejected_at') as $rejection)
                <div class="p-3 rounded" style="background:#fff5f5;border:1px solid #fecaca">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span style="font-size:13px;font-weight:600">
                            <i
                                class="fas fa-user-shield mr-1 text-muted"></i>{{ $rejection->rejectedBy->name ?? 'Admin' }}
                        </span>
                        <small class="text-muted">{{ $rejection->rejected_at->format('M d, Y h:i A') }}</small>
                    </div>
                    <p class="mb-2" style="font-size:13px">{{ $rejection->rejection_reason }}</p>
                    @if ($rejection->status === 'resubmitted')
                        <span class="badge badge-info"><i class="fas fa-redo mr-1"></i>Resubmitted</span>
                    @elseif ($rejection->status === 'resolved')
                        <span class="badge badge-success"><i class="fas fa-check mr-1"></i>Resolved</span>
                    @else
                        <span class="badge badge-secondary"><i class="fas fa-clock mr-1"></i>Awaiting
                            Resubmission</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

{{-- Identity Verification --}}
@if ($eProvider->verification)
    <div class="col-12 mb-4">
        <h6 class="form-section-title"><i class="fas fa-id-card mr-2"></i>Identity Verification</h6>
        <div class="row mt-3" style="row-gap:10px">
            <div class="col-sm-6 col-md-3">
                <div class="info-item">
                    <span class="info-label">Status</span>
                    <span class="info-value">
                        @php
                            $vStatus = $eProvider->verification->status;
                            $vBadge = match ($vStatus) {
                                'approved' => 'badge-success',
                                'declined' => 'badge-danger',
                                'failed' => 'badge-danger',
                                'submitted' => 'badge-info',
                                default => 'badge-warning',
                            };
                        @endphp
                        <span class="badge {{ $vBadge }}">{{ ucfirst($vStatus) }}</span>
                    </span>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="info-item">
                    <span class="info-label">Method</span>
                    <span class="info-value">
                        @if ($eProvider->verification->verification_method === 'manual')
                            <span class="badge badge-warning"><i class="fas fa-user-shield mr-1"></i>Manual
                                (Admin)</span>
                        @else
                            <span class="badge badge-info"><i class="fas fa-robot mr-1"></i>Auto (Persona)</span>
                        @endif
                    </span>
                </div>
            </div>
            @if ($eProvider->verification->verification_method === 'manual' && $eProvider->verification->manually_verified_by)
                <div class="col-sm-6 col-md-3">
                    <div class="info-item">
                        <span class="info-label">Verified By</span>
                        <span class="info-value">
                            {{ \App\Models\User::find($eProvider->verification->manually_verified_by)->name ?? '—' }}
                        </span>
                    </div>
                </div>
            @endif
            <div class="col-sm-6 col-md-3">
                <div class="info-item">
                    <span class="info-label">Inquiry ID</span>
                    <span class="info-value" style="font-size:11px;word-break:break-all">
                        {{ $eProvider->verification->persona_inquiry_id ?? '—' }}
                    </span>
                </div>
            </div>
            @if ($eProvider->verification->submitted_at)
                <div class="col-sm-6 col-md-3">
                    <div class="info-item">
                        <span class="info-label">Submitted</span>
                        <span
                            class="info-value">{{ $eProvider->verification->submitted_at->format('M d, Y h:i A') }}</span>
                    </div>
                </div>
            @endif
            @if ($eProvider->verification->verified_at)
                <div class="col-sm-6 col-md-3">
                    <div class="info-item">
                        <span class="info-label">Verified At</span>
                        <span
                            class="info-value">{{ $eProvider->verification->verified_at->format('M d, Y h:i A') }}</span>
                    </div>
                </div>
            @endif
        </div>
    </div>
@else
    <div class="col-12 mb-4">
        <h6 class="form-section-title"><i class="fas fa-id-card mr-2"></i>Identity Verification</h6>
        <div class="alert alert-warning mt-2 mb-0" style="font-size:13px">
            <i class="fas fa-exclamation-triangle mr-1"></i> Not started
        </div>
    </div>
@endif

