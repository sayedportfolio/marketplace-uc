<!-- Premium Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-2 shadow-lg">
    <!-- Brand Logo -->
    <a href="{{ url('dashboard') }}" class="brand-link bg-gradient-primary border-bottom-0 shadow-sm">
        <img src="{{ $app_logo ?? asset('images/handykea-logo-light.svg') }}" alt="{{ setting('app_name') }}"
            class="brand-image shadow-sm">
        <span class="brand-text fw-bold text-white">{{ setting('app_name') }}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar Menu -->
        <nav class="mt-4">
            <ul class="nav nav-pills nav-sidebar flex-column nav-flat" data-widget="treeview" role="menu"
                data-accordion="false">
                @if (isset($isMilestoneMode) && $isMilestoneMode)
                    @include('layouts.milestone_menu', ['icons' => true])
                @else
                    @include('layouts.menu', ['icons' => true])
                @endif
            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
