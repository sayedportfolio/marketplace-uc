@extends('layouts.app')

@section('content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.category_plural') }}<span class="ch-sep">|</span><small
                            class="ch-sub">{{ trans('lang.category_desc') }}</small></h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}"><i
                                    class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a></li>
                        <li class="breadcrumb-item active">{{ trans('lang.category_plural') }}</li>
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
                    <i class="fas fa-tags mr-2" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.category_table') }}</span>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap:6px">
                        @can('categories.create')
                            <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus"></i> {{ trans('lang.category_create') }}
                            </a>
                        @endcan
                        @can('categories.edit')
                            <a href="#" class="btn btn-secondary btn-sm" data-toggle="modal" data-target="#reorderModal">
                                <i class="fas fa-sort"></i> Reorder
                            </a>
                        @endcan
                        @include('layouts.right_toolbar', compact('dataTable'))
                    </div>
                </div>
            </div>
            <div class="card-body">
                @include('categories.table')
                <div class="clearfix"></div>
            </div>
        </div>
    </div>

    <!-- Reorder Modal -->
    <div class="modal fade" id="reorderModal" tabindex="-1" role="dialog" aria-labelledby="reorderModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="reorderModalLabel">Reorder Categories</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Set the display order for each category. Lower numbers appear first.</p>
                    <div id="reorderList" class="list-group"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveReorder">Save Order</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#reorderModal').on('show.bs.modal', function() {
                loadCategories();
            });

            function loadCategories() {
                $('#reorderList').html(
                    '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>');
                $.ajax({
                    url: '{{ route('categories.index') }}',
                    type: 'GET',
                    data: {
                        draw: 1,
                        start: 0,
                        length: 1000,
                        order: [
                            [2, 'asc']
                        ]
                    },
                    success: function(response) {
                        if (response.data && response.data.length > 0) {
                            let html = '';
                            response.data.forEach(function(category) {
                                let idMatch = category.action.match(/categories\/(\d+)/);
                                let categoryId = idMatch ? idMatch[1] : null;
                                if (categoryId) {
                                    html += `<div class="list-group-item d-flex align-items-center" data-id="${categoryId}">
                                        <div class="mr-3"><i class="fas fa-grip-vertical text-muted" style="cursor:move"></i></div>
                                        <div class="flex-grow-1"><strong>${category.name}</strong></div>
                                        <div class="ml-3" style="width:100px"><input type="number" class="form-control form-control-sm order-input" value="${category.order || 0}" min="0" data-id="${categoryId}"></div>
                                    </div>`;
                                }
                            });
                            $('#reorderList').html(html);
                            if (typeof $.fn.sortable !== 'undefined') {
                                $('#reorderList').sortable({
                                    handle: '.fa-grip-vertical',
                                    update: function() {
                                        updateOrderNumbers();
                                    }
                                });
                            }
                        } else {
                            $('#reorderList').html(
                                '<div class="alert alert-info">No categories found.</div>');
                        }
                    },
                    error: function() {
                        $('#reorderList').html(
                            '<div class="alert alert-danger">Failed to load categories.</div>');
                    }
                });
            }

            function updateOrderNumbers() {
                $('#reorderList .list-group-item').each(function(index) {
                    $(this).find('.order-input').val(index);
                });
            }

            $('#saveReorder').click(function() {
                let categories = [];
                $('#reorderList .list-group-item').each(function() {
                    categories.push({
                        id: $(this).data('id'),
                        order: parseInt($(this).find('.order-input').val())
                    });
                });
                if (!categories.length) {
                    alert('No categories to reorder');
                    return;
                }
                $('#saveReorder').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> Saving...');
                $.ajax({
                    url: '{{ route('categories.reorder') }}',
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        categories: categories
                    },
                    success: function() {
                        $('#reorderModal').modal('hide');
                        location.reload();
                    },
                    error: function(xhr) {
                        alert('Failed to save order: ' + (xhr.responseJSON?.message ||
                            'Unknown error'));
                        $('#saveReorder').prop('disabled', false).html('Save Order');
                    }
                });
            });

            $(document).on('change', '.order-input', function() {
                let items = $('#reorderList .list-group-item').get();
                items.sort(function(a, b) {
                    return (parseInt($(a).find('.order-input').val()) || 0) - (parseInt($(b).find(
                        '.order-input').val()) || 0);
                });
                $('#reorderList').html(items);
            });
        });
    </script>
@endpush
