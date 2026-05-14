@extends('layouts.settings.default')
@section('settings_title', trans('lang.user_table'))
@section('settings_content')
    @include('flash::message')
    <div class="card">
        <div class="card-header" style="padding:0.75rem 1.25rem">
            <ul class="nav w-100 d-flex flex-row align-items-center" style="gap:8px;flex-wrap:nowrap">
                <li class="nav-item d-flex align-items-center" style="gap:6px;margin-right:auto">
                    <i class="fas fa-users" style="color:var(--primary)"></i>
                    <span style="font-size:14px;font-weight:600">{{ trans('lang.user_table') }}</span>
                </li>
                <li class="nav-item">
                    <a href="{!! route('users.create') !!}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> {{ trans('lang.user_create') }}
                    </a>
                </li>
                @include('layouts.right_toolbar', compact('dataTable'))
            </ul>
        </div>
        <div class="card-body">
            @include('settings.users.table')
            <div class="clearfix"></div>
        </div>
    </div>
    @push('scripts')
        <script>
            $(document).on('shown.bs.dropdown', function(e) {
                var $toggle = $(e.relatedTarget);
                var $menu = $toggle.next('.dropdown-menu');
                $('body').append($menu.detach());
                var offset = $toggle.offset();
                var toggleH = $toggle.outerHeight();
                var menuW = $menu.outerWidth();
                $menu.css({
                    position: 'absolute',
                    top: offset.top + toggleH,
                    left: offset.left - menuW + $toggle.outerWidth(),
                    zIndex: 9999
                });
            }).on('hide.bs.dropdown', function(e) {
                var $toggle = $(e.relatedTarget);
                var $menu = $('body > .dropdown-menu');
                $toggle.closest('.dropdown').append($menu.detach());
                $menu.css({
                    position: '',
                    top: '',
                    left: '',
                    zIndex: ''
                });
            });
        </script>
    @endpush
@endsection
