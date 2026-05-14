@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">States<span class="ch-sep">|</span><small class="ch-sub">Edit State</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('states.index') }}">States</a></li>
                        <li class="breadcrumb-item active">Edit State</li>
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
                        <i class="fas fa-map" style="color:var(--primary)"></i>
                        <span style="font-size:14px;font-weight:600">Edit State</span>
                    </div>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        <a href="{{ route('states.index') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-list mr-1"></i><span class="d-none d-lg-inline-block">States List</span>
                        </a>
                        <a href="{{ route('states.create') }}" class="btn btn-default btn-sm">
                            <i class="fas fa-plus mr-1"></i><span class="d-none d-lg-inline-block">Add State</span>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('states.update', $state->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">State Name <span class="text-danger">*</span></label>
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name', $state->name) }}" placeholder="Enter state name">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">State Code <span class="text-danger">*</span></label>
                                <input type="text" name="code"
                                    class="form-control @error('code') is-invalid @enderror"
                                    value="{{ old('code', $state->code) }}" placeholder="e.g. DH" maxlength="10">
                                @error('code')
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
                                        {{ $state->is_active ? 'checked' : '' }}>
                                    <label for="is_active" class="mb-0"></label>
                                </div>
                                <label class="form-label mb-0">Active</label>
                            </div>
                            <div class="d-flex" style="gap:8px">
                                <a href="{{ route('states.index') }}" class="btn btn-default">
                                    <i class="fa fa-undo mr-1"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save mr-1"></i>Update State
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
