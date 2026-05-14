@extends('layouts.app')

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Import Pincodes from CSV</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{!! route('pincodes.index') !!}">Pincodes</a></li>
                        <li class="breadcrumb-item active">Import CSV</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @include('adminlte-templates::common.errors')
        @include('flash::message')

        @if (isset($importResults))
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-{{ $importResults['success'] > 0 ? 'success' : 'danger' }}">
                    <h3 class="card-title text-white">
                        <i class="fas fa-check-circle"></i> Import Results
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="info-box bg-success">
                                <span class="info-box-icon"><i class="fas fa-check"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Successfully Imported</span>
                                    <span class="info-box-number">{{ $importResults['success'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-danger">
                                <span class="info-box-icon"><i class="fas fa-times"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Failed</span>
                                    <span class="info-box-number">{{ $importResults['failure'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-info">
                                <span class="info-box-icon"><i class="fas fa-list"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Processed</span>
                                    <span class="info-box-number">{{ $importResults['total'] }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="info-box bg-warning">
                                <span class="info-box-icon"><i class="fas fa-percentage"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Success Rate</span>
                                    <span class="info-box-number">
                                        {{ $importResults['total'] > 0 ? round(($importResults['success'] / $importResults['total']) * 100, 1) : 0 }}%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($importResults['failure'] > 0 && count($importResults['errors']) > 0)
                        <div class="alert alert-danger mt-3">
                            <h5><i class="icon fas fa-exclamation-triangle"></i> Import Errors</h5>
                            <ul class="mb-0">
                                @foreach (array_slice($importResults['errors'], 0, 10) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                                @if (count($importResults['errors']) > 10)
                                    <li><em>... and {{ count($importResults['errors']) - 10 }} more errors</em></li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    <div class="mt-3">
                        <a href="{!! route('pincodes.index') !!}" class="btn btn-primary">
                            <i class="fas fa-list"></i> View All Pincodes
                        </a>
                        <a href="{!! route('pincodes.import') !!}" class="btn btn-secondary">
                            <i class="fas fa-upload"></i> Import Another File
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <div class="d-flex align-items-center w-100">
                    <i class="fas fa-info-circle mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">Details</span>
                </div>
            </div>
            <div class="card-body">
                <div class="alert alert-info">
                    <h5><i class="icon fas fa-info-circle"></i> CSV Format Requirements</h5>
                    <p>Your CSV file must contain the following columns in this exact order:</p>
                    <ul>
                        <li><strong>pincode</strong> - The postal pincode (required, unique)</li>
                        <li><strong>area_name</strong> - Area or suburb name (required)</li>
                        <li><strong>city</strong> - City name (required)</li>
                        <li><strong>district</strong> - District name (required)</li>
                        <li><strong>state</strong> - State or region name (required)</li>
                    </ul>
                    <p class="mb-0">
                        <a href="{{ route('pincodes.sample') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fa fa-download"></i> Download Sample CSV
                        </a>
                    </p>
                </div>

                {!! Form::open(['route' => 'pincodes.import.process', 'method' => 'post', 'files' => true]) !!}
                <div class="form-group row">
                    {!! Form::label('csv_file', 'CSV File:', ['class' => 'col-3 control-label text-right']) !!}
                    <div class="col-9">
                        <div class="custom-file">
                            {!! Form::file('csv_file', [
                                'class' => 'custom-file-input',
                                'id' => 'csv_file',
                                'accept' => '.csv',
                                'required' => true,
                            ]) !!}
                            {!! Form::label('csv_file', 'Choose CSV file...', ['class' => 'custom-file-label']) !!}
                        </div>
                        <div class="form-text text-muted">Select a CSV file to import pincodes</div>
                    </div>
                </div>

                <div class="form-group row">
                    <div class="col-3"></div>
                    <div class="col-9">
                        {!! Form::submit('Import Pincodes', ['class' => 'btn btn-primary']) !!}
                        <a href="{!! route('pincodes.index') !!}" class="btn btn-default">Cancel</a>
                    </div>
                </div>
                {!! Form::close() !!}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Update file input label with selected filename
        $('#csv_file').on('change', function() {
            var fileName = $(this).val().split('\\').pop();
            $(this).next('.custom-file-label').html(fileName);
        });
    </script>
@endpush
