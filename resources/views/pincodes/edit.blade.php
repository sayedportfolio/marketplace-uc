@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Edit Pincode</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('pincodes.index') !!}">Pincodes</a></li>
                        <li class="breadcrumb-item active">Edit Pincode</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @include('adminlte-templates::common.errors')
        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-edit mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">Edit Pincode</span>
                </div>
            </div>
            <div class="card-body">
                {!! Form::model($pincode, ['route' => ['pincodes.update', $pincode->id], 'method' => 'patch']) !!}
                @include('pincodes.fields')
                {!! Form::close() !!}
            </div>
        </div>
    </div>
@endsection
