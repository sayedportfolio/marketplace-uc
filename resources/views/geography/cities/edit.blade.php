@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">Cities<span class="ch-sep">|</span><small class="ch-sub">Edit City</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('cities.index') }}">Cities</a></li>
                        <li class="breadcrumb-item active">Edit City</li>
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
                <div class="d-flex align-items-center justify-content-between w-100">
                    <div class="d-flex align-items-center" style="gap:8px">
                        <i class="fas fa-city" style="color:var(--primary)"></i>
                        <span style="font-size:14px;font-weight:600">Edit City</span>
                    </div>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ route('cities.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list mr-1"></i><span class="d-none d-lg-inline-block">Cities List</span>
                        </a>
                        <a href="{{ route('cities.create') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-plus mr-1"></i><span class="d-none d-lg-inline-block">Add City</span>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('cities.update', $city->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">State <span class="text-danger">*</span></label>
                                <select name="state_id" id="state_id"
                                    class="form-control @error('state_id') is-invalid @enderror">
                                    <option value="">Select State</option>
                                    @foreach ($states as $id => $name)
                                        <option value="{{ $id }}"
                                            {{ $city->district->state_id == $id ? 'selected' : '' }}>
                                            {{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('state_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">District <span class="text-danger">*</span></label>
                                <select name="district_id" id="district_id"
                                    class="form-control @error('district_id') is-invalid @enderror">
                                    <option value="">Select District</option>
                                    @foreach ($districts as $id => $name)
                                        <option value="{{ $id }}"
                                            {{ $city->district_id == $id ? 'selected' : '' }}>
                                            {{ $name }}</option>
                                    @endforeach
                                </select>
                                @error('district_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">City Name <span class="text-danger">*</span></label>
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name', $city->name) }}" placeholder="Enter city name">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="col-12 border-top pt-4 mt-2 px-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:12px">
                            <div class="d-flex align-items-center" style="gap:6px">
                                <input type="hidden" name="is_active" value="0">
                                <div class="icheck-{{ setting('theme_color') }}">
                                    <input type="checkbox" name="is_active" id="is_active" value="1"
                                        {{ $city->is_active ? 'checked' : '' }}>
                                    <label for="is_active" class="mb-0"></label>
                                </div>
                                <label class="form-label mb-0">Active</label>
                            </div>
                            <div class="d-flex" style="gap:8px">
                                <a href="{{ route('cities.index') }}" class="btn btn-default">
                                    <i class="fa fa-undo mr-1"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save mr-1"></i>Update City
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('css_lib')
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
@endpush

@push('scripts_lib')
    <script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
@endpush

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#state_id').select2({
                placeholder: 'Select State',
                allowClear: true
            });

            $('#district_id').select2({
                placeholder: 'Select District',
                allowClear: true
            });

            // On state change, reload districts via API
            $('#state_id').on('change', function() {
                const stateId = $(this).val();
                const $district = $('#district_id');
                $district.prop('disabled', true).html('<option value="">Loading...</option>');
                if (stateId) {
                    $.get('/api/geography/states/' + stateId + '/all-districts', function(res) {
                        $district.html('<option value="">Select District</option>');
                        res.data.forEach(d => $district.append('<option value="' + d.id + '">' + d
                            .name + '</option>'));
                        $district.prop('disabled', false);
                        $district.select2({
                            placeholder: 'Select District',
                            allowClear: true
                        });
                    });
                } else {
                    $district.html('<option value="">Select District</option>');
                    $district.prop('disabled', true);
                    $district.select2({
                        placeholder: 'Select District',
                        allowClear: true
                    });
                }
            });
        });
    </script>
@endpush
