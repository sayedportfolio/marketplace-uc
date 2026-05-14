{{-- Milestone-aware navigation menu - Progress indicator hidden from navigation --}}

{{-- Dashboard - Always available --}}
@navigation('dashboard')
    @can('dashboard')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('dashboard*') ? 'active' : '' }}" href="{!! url('dashboard') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-tachometer-alt"></i>
                @endif
                <p>{{ trans('lang.dashboard') }}</p>
            </a>
        </li>
    @endcan
@endnavigation

{{-- Users - Available from Milestone 1 --}}
@navigation('users')
    @can('users.index')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('users*') ? 'active' : '' }}" href="{!! route('users.index') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-users"></i>
                @endif
                <p>{{ trans('lang.user_plural') }}</p>
            </a>
        </li>
    @endcan
@endnavigation

{{-- App Management Header --}}
@if (isset($milestoneNavigation['enabled_sections']) &&
        (in_array('categories', $milestoneNavigation['enabled_sections']) ||
            in_array('addresses', $milestoneNavigation['enabled_sections']) ||
            in_array('pincodes', $milestoneNavigation['enabled_sections']) ||
            in_array('services', $milestoneNavigation['enabled_sections']) ||
            in_array('vendors', $milestoneNavigation['enabled_sections'])))
    <li class="nav-header">{{ trans('lang.app_management') }}</li>
@endif

{{-- Vendors/Providers - Available from Milestone 2 --}}
@navigation('vendors')
    @can('eProviders.index')
        <li
            class="nav-item has-treeview {{ (Request::is('eProvider*') || Request::is('vendor*') || Request::is('experiences*') || Request::is('awards*') || Request::is('availabilityHours*')) && !Request::is('eProviderPayouts*') ? 'menu-open' : '' }}">
            <a href="#"
                class="nav-link {{ (Request::is('eProvider*') || Request::is('vendor*') || Request::is('experiences*') || Request::is('awards*') || Request::is('availabilityHours*')) && !Request::is('eProviderPayouts*') ? 'active' : '' }}">
                @if ($icons)
                    <i class="nav-icon fas fa-users-cog"></i>
                @endif
                <p>{{ trans('lang.e_provider_plural') }} <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
                @can('eProviderTypes.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('eProviderTypes*') ? 'active' : '' }}" href="{!! route('eProviderTypes.index') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-list-alt"></i>
                            @endif
                            <p>{{ trans('lang.e_provider_type_plural') }}</p>
                        </a>
                    </li>
                @endcan
                <li class="nav-item">
                    <a class="nav-link {{ (Request::is('eProviders') || Request::is('eProviders/index')) && !Request::is('eProviders/pending*') && !Request::is('eProviders/rejected*') ? 'active' : '' }}"
                        href="{!! route('eProviders.index') !!}">
                        @if ($icons)
                            <i class="nav-icon fas fa-check-circle"></i>
                        @endif
                        <p>Approved Providers</p>
                    </a>
                </li>
                {{-- Milestone 2: Provider Management --}}
                @can('eProviders.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('eProviders/pending*') ? 'active' : '' }}"
                            href="{!! route('eProviders.pending') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-clock"></i>
                            @endif
                            <p>Pending Providers</p>
                        </a>
                    </li>
                @endcan
                @can('eProviders.rejected')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('eProviders/rejected*') ? 'active' : '' }}"
                            href="{!! route('eProviders.rejected') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-times-circle"></i>
                            @endif
                            <p>Rejected Providers</p>
                        </a>
                    </li>
                @endcan
            </ul>
        </li>
    @endcan
@endnavigation

{{-- Categories - Available from Milestone 2 --}}
@navigation('categories')
    @can('categories.index')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('categories*') ? 'active' : '' }}" href="{!! route('categories.index') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-folder-open"></i>
                @endif
                <p>{{ trans('lang.category_plural') }}</p>
            </a>
        </li>
    @endcan
@endnavigation

{{-- Address Master - Available from Milestone 2 --}}
@navigation('addresses')
    @can('addresses.index')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('addresses*') ? 'active' : '' }}" href="{!! route('addresses.index') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-map-marked-alt"></i>
                @endif
                <p>{{ trans('lang.address_plural') }}</p>
            </a>
        </li>
    @endcan
@endnavigation

{{-- Geography Management - Replaces Pincode Management (EXT-11) --}}
@navigation('geography')
    @can('states.index')
        <li
            class="nav-item has-treeview {{ Request::is('states*') || Request::is('districts*') || Request::is('cities*') ? 'menu-open' : '' }}">
            <a href="#"
                class="nav-link {{ Request::is('states*') || Request::is('districts*') || Request::is('cities*') ? 'active' : '' }}">
                @if ($icons)
                    <i class="nav-icon fas fa-globe-asia"></i>
                @endif
                <p>
                    Geography Master
                    <i class="right fas fa-angle-left"></i>
                </p>
            </a>
            <ul class="nav nav-treeview">
                @can('states.index')
                    <li class="nav-item">
                        <a href="{!! route('states.index') !!}" class="nav-link {{ Request::is('states*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-map"></i>
                            <p>States</p>
                        </a>
                    </li>
                @endcan
                @can('districts.index')
                    <li class="nav-item">
                        <a href="{!! route('districts.index') !!}" class="nav-link {{ Request::is('districts*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-map-marked"></i>
                            <p>Districts</p>
                        </a>
                    </li>
                @endcan
                @can('cities.index')
                    <li class="nav-item">
                        <a href="{!! route('cities.index') !!}" class="nav-link {{ Request::is('cities*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-city"></i>
                            <p>Cities</p>
                        </a>
                    </li>
                @endcan
            </ul>
        </li>
    @endcan
@endnavigation

{{-- Pincode Management - DEPRECATED: Replaced by Geography Master --}}
{{-- @navigation('pincodes')
    @can('pincodes.index')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('pincodes*') ? 'active' : '' }}" href="{!! route('pincodes.index') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-map-pin"></i>
                @endif
                <p>{{ trans('lang.pincode_management') }}</p>
            </a>
        </li>
    @endcan
@endnavigation --}}

{{-- Services - Available from Milestone 2 --}}
@navigation('services')
    @can('eServices.index')
        <li
            class="nav-item has-treeview {{ Request::is('eServices*') || Request::is('options*') || Request::is('optionGroups*') || Request::is('eServiceReviews*') ? 'menu-open' : '' }}">
            <a href="#"
                class="nav-link {{ Request::is('eServices*') || Request::is('options*') || Request::is('optionGroups*') || Request::is('eServiceReviews*') ? 'active' : '' }}">
                @if ($icons)
                    <i class="nav-icon fas fa-pencil-ruler"></i>
                @endif
                <p>{{ trans('lang.e_service_plural') }} <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
                @can('eServices.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('eServices*') ? 'active' : '' }}" href="{!! route('eServices.index') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-list"></i>
                            @endif
                            <p>{{ trans('lang.e_service_table') }}</p>
                        </a>
                    </li>
                @endcan
                @can('eServiceReviews.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('eServiceReviews*') ? 'active' : '' }}" href="{!! route('eServiceReviews.index') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-comments"></i>
                            @endif
                            <p>{{ trans('lang.e_service_review_plural') }}</p>
                        </a>
                    </li>
                @endcan
            </ul>
        </li>
    @endcan
@endnavigation

{{-- Bookings - Available from Milestone 3 --}}
@navigation('bookings')
    <li class="nav-item has-treeview {{ Request::is('bookings*') || Request::is('bookingStatuses*') ? 'menu-open' : '' }}">
        <a href="#"
            class="nav-link {{ Request::is('bookings*') || Request::is('bookingStatuses*') ? 'active' : '' }}">
            @if ($icons)
                <i class="nav-icon fas fa-calendar-check"></i>
            @endif
            <p>{{ trans('lang.booking_plural') }} <i class="right fas fa-angle-left"></i></p>
        </a>
        <ul class="nav nav-treeview">
            @can('bookings.index')
                <li class="nav-item">
                    <a class="nav-link {{ Request::is('bookings*') ? 'active' : '' }}" href="{!! route('bookings.index') !!}">
                        @if ($icons)
                            <i class="nav-icon fas fa-calendar-check"></i>
                        @endif
                        <p>{{ trans('lang.booking_plural') }}</p>
                    </a>
                </li>
            @endcan
            @can('bookingStatuses.index')
                <li class="nav-item">
                    <a class="nav-link {{ Request::is('bookingStatuses*') ? 'active' : '' }}" href="{!! route('bookingStatuses.index') !!}">
                        @if ($icons)
                            <i class="nav-icon fas fa-server"></i>
                        @endif
                        <p>{{ trans('lang.booking_status_plural') }}</p>
                    </a>
                </li>
            @endcan
        </ul>
    </li>
@endnavigation

{{-- Payments Header --}}
@if (isset($milestoneNavigation['enabled_sections']) && in_array('payments', $milestoneNavigation['enabled_sections']))
    <li class="nav-header">{{ trans('lang.payment_plural') }}</li>
@endif

{{-- Payments - Available from Milestone 4 --}}
@navigation('payments')
    @can('payments.index')
        <li
            class="nav-item has-treeview {{ Request::is('payments*') || Request::is('paymentMethods*') || Request::is('paymentStatuses*') || Request::is('eProviderPayouts*') ? 'menu-open' : '' }}">
            <a href="#"
                class="nav-link {{ Request::is('payments*') || Request::is('paymentMethods*') || Request::is('paymentStatuses*') || Request::is('eProviderPayouts*') ? 'active' : '' }}">
                @if ($icons)
                    <i class="nav-icon fas fa-money-check-alt"></i>
                @endif
                <p>{{ trans('lang.payment_plural') }}<i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
                @can('payments.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('payments*') ? 'active' : '' }}" href="{!! route('payments.index') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-money-check-alt"></i>
                            @endif
                            <p>{{ trans('lang.payment_table') }}</p>
                        </a>
                    </li>
                @endcan
                @can('paymentMethods.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('paymentMethods*') ? 'active' : '' }}" href="{!! route('paymentMethods.index') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-credit-card"></i>
                            @endif
                            <p>{{ trans('lang.payment_method_plural') }}</p>
                        </a>
                    </li>
                @endcan
                @can('eProviderPayouts.index')
                    <li class="nav-item">
                        <a class="nav-link {{ Request::is('eProviderPayouts*') ? 'active' : '' }}"
                            href="{!! route('eProviderPayouts.index') !!}">
                            @if ($icons)
                                <i class="nav-icon fas fa-money-bill-wave"></i>
                            @endif
                            <p>{{ trans('lang.e_provider_payout_plural') }}</p>
                        </a>
                    </li>
                @endcan
            </ul>
        </li>
    @endcan
@endnavigation

{{-- Notifications - Available from Milestone 5 --}}
@navigation('notifications')
    @can('notifications.index')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('notifications*') ? 'active' : '' }}" href="{!! route('notifications.index') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-bell"></i>
                @endif
                <p>{{ trans('lang.notification_plural') }}</p>
            </a>
        </li>
    @endcan
@endnavigation

{{-- Analytics - Available from Milestone 6 --}}
@navigation('analytics')
    @can('earnings.index')
        <li class="nav-item">
            <a class="nav-link {{ Request::is('earnings*') ? 'active' : '' }}" href="{!! route('earnings.index') !!}">
                @if ($icons)
                    <i class="nav-icon fas fa-chart-bar"></i>
                @endif
                <p>{{ trans('lang.analytics') }}</p>
            </a>
        </li>
    @endcan
@endnavigation

{{-- Settings Header --}}
<li class="nav-header">{{ trans('lang.app_setting') }}</li>

{{-- Settings - Always available --}}
@navigation('settings')
    @can('app-settings')
        <li
            class="nav-item has-treeview {{ (Request::is('settings*') || Request::is('users*')) && !Request::is('settings/mobile*') ? 'menu-open' : '' }}">
            <a href="#"
                class="nav-link {{ (Request::is('settings*') || Request::is('users*')) && !Request::is('settings/mobile*') ? 'active' : '' }}">
                @if ($icons)
                    <i class="nav-icon fas fa-cogs"></i>
                @endif
                <p>{{ trans('lang.app_setting') }} <i class="right fas fa-angle-left"></i></p>
            </a>
            <ul class="nav nav-treeview">
                <li class="nav-item">
                    <a href="{!! url('settings/app/globals') !!}"
                        class="nav-link {{ Request::is('settings/app/globals*') ? 'active' : '' }}">
                        @if ($icons)
                            <i class="nav-icon fas fa-cog"></i>
                        @endif
                        <p>{{ trans('lang.app_setting_globals') }}</p>
                    </a>
                </li>

                {{-- Milestone Settings - Hidden from navigation (access via direct URL) --}}

                <li
                    class="nav-item has-treeview {{ Request::is('settings/permissions*') || Request::is('settings/roles*') ? 'menu-open' : '' }}">
                    <a href="#"
                        class="nav-link {{ Request::is('settings/permissions*') || Request::is('settings/roles*') ? 'active' : '' }}">
                        @if ($icons)
                            <i class="nav-icon fas fa-user-secret"></i>
                        @endif
                        <p>{{ trans('lang.permission_menu') }} <i class="right fas fa-angle-left"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('settings/permissions') ? 'active' : '' }}"
                                href="{!! route('permissions.index') !!}">
                                @if ($icons)
                                    <i class="nav-icon fas fa-circle-o"></i>
                                @endif
                                <p>{{ trans('lang.permission_table') }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ Request::is('settings/roles') ? 'active' : '' }}"
                                href="{!! route('roles.index') !!}">
                                @if ($icons)
                                    <i class="nav-icon fas fa-circle-o"></i>
                                @endif
                                <p>{{ trans('lang.role_table') }}</p>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </li>
    @endcan
@endnavigation

{{-- Media Management --}}
@can('medias')
    <li class="nav-item">
        <a class="nav-link {{ Request::is('medias*') ? 'active' : '' }}" href="{!! url('medias') !!}">
            @if ($icons)
                <i class="nav-icon fas fa-photo-video"></i>
            @endif
            <p>{{ trans('lang.media_plural') }}</p>
        </a>
    </li>
@endcan

{{-- Milestone Information Footer - Hidden from navigation --}}
