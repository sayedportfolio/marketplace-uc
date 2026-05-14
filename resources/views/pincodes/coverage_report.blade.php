@extends('layouts.app')

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Pincode Coverage Report</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('pincodes.index') !!}">Pincodes</a></li>
                        <li class="breadcrumb-item active">Coverage Report</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-info-circle mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">Details</span>
                </div>
            </div>
            <div class="card-body">
                <!-- Export Buttons -->
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="btn-group float-right" role="group">
                            <a href="{{ route('pincodes.coverage.export.excel') }}" class="btn btn-success">
                                <i class="fas fa-file-excel"></i> Export to Excel
                            </a>
                            <a href="{{ route('pincodes.coverage.export.pdf') }}" class="btn btn-danger">
                                <i class="fas fa-file-pdf"></i> Export to PDF
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="info-box bg-info">
                            <span class="info-box-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Total Pincodes</span>
                                <span class="info-box-number">{{ $totalPincodes }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box bg-success">
                            <span class="info-box-icon"><i class="fas fa-check-circle"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Pincodes with Providers</span>
                                <span class="info-box-number">{{ $pincodesWithProviders }}</span>
                                <span class="progress-description">
                                    {{ $totalPincodes > 0 ? round(($pincodesWithProviders / $totalPincodes) * 100, 1) : 0 }}%
                                    Coverage
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-box bg-warning">
                            <span class="info-box-icon"><i class="fas fa-exclamation-triangle"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Pincodes without Providers</span>
                                <span class="info-box-number">{{ $pincodesWithoutProviders->count() }}</span>
                                <span class="progress-description">
                                    {{ $totalPincodes > 0 ? round(($pincodesWithoutProviders->count() / $totalPincodes) * 100, 1) : 0 }}%
                                    Uncovered
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pincodes Without Providers -->
                @if ($pincodesWithoutProviders->count() > 0)
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Pincodes Without Providers</h3>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Pincode</th>
                                        <th>Area Name</th>
                                        <th>City</th>
                                        <th>District</th>
                                        <th>State</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pincodesWithoutProviders as $pincode)
                                        <tr>
                                            <td>{{ $pincode->pincode }}</td>
                                            <td>{{ $pincode->area_name }}</td>
                                            <td>{{ $pincode->city }}</td>
                                            <td>{{ $pincode->district }}</td>
                                            <td>{{ $pincode->state }}</td>
                                            <td>
                                                @if ($pincode->is_active)
                                                    <span class="badge badge-success">Active</span>
                                                @else
                                                    <span class="badge badge-secondary">Inactive</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @else
                    <div class="alert alert-success">
                        <i class="icon fas fa-check"></i> Excellent! All pincodes have at least one provider.
                    </div>
                @endif

                <div class="row mt-3">
                    <div class="col-12">
                        <a href="{!! route('pincodes.index') !!}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Back to Pincode List
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
