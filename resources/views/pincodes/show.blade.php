@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Pincode Details</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('pincodes.index') !!}">Pincodes</a></li>
                        <li class="breadcrumb-item active">Details</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-edit mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">Details</span>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tbody>
                                <tr>
                                    <th width="30%">Pincode:</th>
                                    <td>{{ $pincode->pincode }}</td>
                                </tr>
                                <tr>
                                    <th>Area Name:</th>
                                    <td>{{ $pincode->area_name }}</td>
                                </tr>
                                <tr>
                                    <th>City:</th>
                                    <td>{{ $pincode->city }}</td>
                                </tr>
                                <tr>
                                    <th>District:</th>
                                    <td>{{ $pincode->district }}</td>
                                </tr>
                                <tr>
                                    <th>State:</th>
                                    <td>{{ $pincode->state }}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        @if ($pincode->is_active)
                                            <span class="badge badge-success">Active</span>
                                        @else
                                            <span class="badge badge-secondary">Inactive</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>Provider Count:</th>
                                    <td>{{ $pincode->providers()->count() }}</td>
                                </tr>
                                <tr>
                                    <th>Created:</th>
                                    <td>{{ $pincode->created_at->format('d M Y, h:i A') }}</td>
                                </tr>
                                <tr>
                                    <th>Last Updated:</th>
                                    <td>{{ $pincode->updated_at->format('d M Y, h:i A') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-12">
                        <a href="{!! route('pincodes.edit', $pincode->id) !!}" class="btn btn-primary">
                            <i class="fa fa-edit"></i> Edit
                        </a>
                        <a href="{!! route('pincodes.index') !!}" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
