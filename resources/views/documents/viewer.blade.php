@extends('layouts.app')

@section('content')
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.document_viewer') }}
                        <small class="mx-3">|</small>
                        <small>{{ $document->document_type }}</small>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i class="fas fa-tachometer-alt"></i>
                                {{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item"><a
                                href="{{ route('vendors.pending') }}">{{ trans('lang.pending_vendors') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.document_viewer') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="clearfix"></div>

        <div class="row">
            <div class="col-md-8">
                <!-- Document Viewer Card -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <i class="fa fa-file-alt"></i> {{ ucwords(str_replace('_', ' ', $document->document_type)) }}
                        </h4>
                    </div>
                    <div class="card-body text-center p-0">
                        @if (in_array($document->mime_type, ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']))
                            <!-- Image Document -->
                            <img src="{{ $documentUrl }}" class="img-fluid" alt="{{ $document->original_filename }}"
                                style="max-height: 800px;">
                        @elseif($document->mime_type === 'application/pdf')
                            <!-- PDF Document -->
                            <iframe src="{{ $documentUrl }}" width="100%" height="800px" frameborder="0"></iframe>
                        @else
                            <!-- Other Document Types -->
                            <div class="p-5">
                                <i class="fas fa-file fa-5x text-muted mb-3"></i>
                                <p class="text-muted">{{ trans('lang.preview_not_available') }}</p>
                                <a href="{{ route('admin.documents.download', $document->id) }}" class="btn btn-primary">
                                    <i class="fa fa-download"></i> {{ trans('lang.download_document') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Document Information Card -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fa fa-info-circle"></i> {{ trans('lang.document_information') }}</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>{{ trans('lang.document_type') }}:</th>
                                <td>{{ ucwords(str_replace('_', ' ', $document->document_type)) }}</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.filename') }}:</th>
                                <td>{{ $document->original_filename }}</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.file_size') }}:</th>
                                <td>{{ number_format($document->file_size / 1024, 2) }} KB</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.mime_type') }}:</th>
                                <td>{{ $document->mime_type }}</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.status') }}:</th>
                                <td>
                                    @if ($document->status === 'pending')
                                        <span class="badge badge-warning">{{ trans('lang.pending') }}</span>
                                    @elseif($document->status === 'verified')
                                        <span class="badge badge-success">{{ trans('lang.verified') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ trans('lang.rejected') }}</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.uploaded_at') }}:</th>
                                <td>{{ $document->created_at->format('Y-m-d H:i:s') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Provider Information Card -->
                <div class="card shadow-sm mt-3">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fa fa-user"></i> {{ trans('lang.provider_information') }}</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <tr>
                                <th>{{ trans('lang.name') }}:</th>
                                <td>{{ $document->provider->name }}</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.email') }}:</th>
                                <td>{{ $document->provider->users->first()->email ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.phone') }}:</th>
                                <td>{{ $document->provider->phone_number ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>{{ trans('lang.status') }}:</th>
                                <td>
                                    @if ($document->provider->verification_status === 'pending')
                                        <span class="badge badge-warning">{{ trans('lang.pending') }}</span>
                                    @elseif($document->provider->verification_status === 'approved')
                                        <span class="badge badge-success">{{ trans('lang.accepted') }}</span>
                                    @else
                                        <span class="badge badge-danger">{{ trans('lang.rejected') }}</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                        <a href="{{ route('vendors.details', $document->provider->id) }}"
                            class="btn btn-sm btn-primary btn-block">
                            <i class="fa fa-eye"></i> {{ trans('lang.view_vendor_details') }}
                        </a>
                    </div>
                </div>

                <!-- Actions Card -->
                <div class="card shadow-sm mt-3">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fa fa-cog"></i> {{ trans('lang.actions') }}</h5>
                    </div>
                    <div class="card-body">
                        <a href="{{ route('admin.documents.download', $document->id) }}"
                            class="btn btn-primary btn-block mb-2">
                            <i class="fa fa-download"></i> {{ trans('lang.download') }}
                        </a>
                        <button type="button" class="btn btn-secondary btn-block" onclick="window.close()">
                            <i class="fa fa-times"></i> {{ trans('lang.close') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Log document view for audit
            console.log('Document viewed:', {
                document_id: {{ $document->id }},
                provider_id: {{ $document->provider_id }},
                admin_id: {{ auth()->id() }}
            });
        });
    </script>
@endpush

