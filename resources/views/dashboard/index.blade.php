@extends('layouts.app')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="ch-title">{{ trans('lang.dashboard') }}
                        <span class="ch-sep">|</span>
                        <small class="ch-sub">{{ trans('lang.dashboard_overview') }}</small>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right ch-breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="#"><i class="fas fa-tachometer-alt mr-1"></i>{{ trans('lang.dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item active">{{ trans('lang.dashboard') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">

            {{-- STAT CARDS --}}
            <div class="row" style="align-items:stretch">

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="dcard dcard--primary">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">{{ $bookingsCount }}</div>
                                <div class="dcard__lbl">{{ trans('lang.dashboard_total_bookings') }}</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-calendar-check"></i></div>
                        </div>
                        <a href="{{ route('bookings.index') }}" class="dcard__link">
                            <span>{{ trans('lang.dashboard_more_info') }}</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="dcard dcard--success">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">
                                    @if (setting('currency_right', false))
                                        {{ $earning }}{{ setting('default_currency') }}
                                    @else
                                        {{ setting('default_currency') }}{{ $earning }}
                                    @endif
                                </div>
                                <div class="dcard__lbl">{{ trans('lang.dashboard_total_earnings') }}</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-hand-holding-usd"></i></div>
                        </div>
                        <a href="{{ route('earnings.index') }}" class="dcard__link">
                            <span>{{ trans('lang.dashboard_more_info') }}</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="dcard dcard--info">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">{{ $eProvidersCount }}</div>
                                <div class="dcard__lbl">{{ trans('lang.e_provider_plural') }}</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-users-cog"></i></div>
                        </div>
                        <a href="{{ route('eProviders.index') }}" class="dcard__link">
                            <span>{{ trans('lang.dashboard_more_info') }}</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="dcard dcard--warning">
                        <div class="dcard__inner">
                            <div class="dcard__content">
                                <div class="dcard__num">{{ $membersCount }}</div>
                                <div class="dcard__lbl">{{ trans('lang.dashboard_total_customers') }}</div>
                            </div>
                            <div class="dcard__bg-icon"><i class="fas fa-users"></i></div>
                        </div>
                        <a href="{{ route('users.index') }}" class="dcard__link">
                            <span>{{ trans('lang.dashboard_more_info') }}</span>
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

            </div>

            {{-- CHART + PROVIDERS --}}
            <div class="row">

                <div class="col-lg-8 mb-4">
                    <div class="card" style="border-radius:var(--radius-xl)">
                        <div class="card-header" style="padding:1.25rem 1.5rem">
                            <div class="d-flex align-items-center justify-content-between w-100">
                                <div>
                                    <div class="card-title mb-0" style="font-size:14px;font-weight:600">
                                        <i class="fas fa-chart-bar mr-2" style="color:var(--primary)"></i>
                                        {{ trans('lang.earning_plural') }}
                                    </div>
                                    <div class="text-muted mt-1" style="font-size:11px">
                                        {{ trans('lang.dashboard_earning_over_time') }}</div>
                                </div>
                                <a href="{{ route('payments.index') }}" class="btn btn-sm btn-default">
                                    <i
                                        class="fas fa-external-link-alt mr-1"></i>{{ trans('lang.dashboard_view_all_payments') }}
                                </a>
                            </div>
                        </div>
                        <div class="card-body" style="padding:1.25rem 1.5rem">
                            <div id="loadingMessage" class="text-center text-muted py-4" style="font-size:13px">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Loading...
                            </div>
                            <div style="position:relative;height:280px">
                                <canvas id="sales-chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 mb-4">
                    <div class="card" style="border-radius:var(--radius-xl)">
                        <div class="card-header" style="padding:1.25rem 1.5rem">
                            <div class="d-flex align-items-center justify-content-between w-100">
                                <div class="card-title mb-0" style="font-size:14px;font-weight:600">
                                    <i class="fas fa-store mr-2" style="color:var(--primary)"></i>
                                    {{ trans('lang.e_provider_plural') }}
                                </div>
                                <a href="{{ route('eProviders.index') }}" class="btn btn-sm btn-default">
                                    <i class="fas fa-list"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            @forelse($eProviders as $eProvider)
                                <div class="dprovider">
                                    <div class="dprovider__avatar">
                                        {!! getMediaColumn($eProvider, 'image', 'rounded-circle') !!}
                                    </div>
                                    <div class="dprovider__info">
                                        <div class="dprovider__name">{{ $eProvider->name }}</div>
                                        <div class="dprovider__addr">
                                            <i class="fas fa-map-marker-alt"></i>
                                            {!! getArrayColumn($eProvider->addresses, 'address') !!}
                                        </div>
                                    </div>
                                    <a href="{{ route('eProviders.edit', $eProvider->id) }}" class="dprovider__btn">
                                        <i class="fas fa-pencil-alt"></i>
                                    </a>
                                </div>
                            @empty
                                <div class="text-center text-muted py-4" style="font-size:13px">No providers yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

            </div>

            {{-- QUICK ACTIONS --}}
            <div class="row">
                <div class="col-12 mb-4">
                    <div class="card" style="border-radius:var(--radius-xl)">
                        <div class="card-header" style="padding:1rem 1.5rem">
                            <div class="card-title mb-0" style="font-size:14px;font-weight:600">
                                <i class="fas fa-bolt mr-2" style="color:var(--primary)"></i>
                                Quick Actions
                            </div>
                        </div>
                        <div class="card-body" style="padding:1rem 1.5rem">
                            <div class="dquick">
                                <a href="{{ route('bookings.index') }}" class="dquick__item">
                                    <div class="dquick__icon"
                                        style="background:rgba(var(--primary-rgb),.1);color:var(--primary)"><i
                                            class="fas fa-calendar-alt"></i></div>
                                    <span>Bookings</span>
                                </a>
                                <a href="{{ route('eProviders.index') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(59,130,246,.1);color:#2563EB"><i
                                            class="fas fa-store"></i></div>
                                    <span>Providers</span>
                                </a>
                                <a href="{{ route('eServices.index') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(16,185,129,.1);color:#059669"><i
                                            class="fas fa-concierge-bell"></i></div>
                                    <span>Services</span>
                                </a>
                                <a href="{{ route('users.index') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(245,158,11,.1);color:#D97706"><i
                                            class="fas fa-users"></i></div>
                                    <span>Users</span>
                                </a>
                                <a href="{{ route('payments.index') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(139,92,246,.1);color:#7C3AED"><i
                                            class="fas fa-credit-card"></i></div>
                                    <span>Payments</span>
                                </a>
                                <a href="{{ route('earnings.index') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(239,68,68,.1);color:#DC2626"><i
                                            class="fas fa-chart-pie"></i></div>
                                    <span>Earnings</span>
                                </a>
                                <a href="{{ route('categories.index') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(20,168,96,.1);color:#14A860"><i
                                            class="fas fa-th-large"></i></div>
                                    <span>Categories</span>
                                </a>
                                <a href="{{ route('app-settings') }}" class="dquick__item">
                                    <div class="dquick__icon" style="background:rgba(107,114,128,.1);color:#6B7280"><i
                                            class="fas fa-cog"></i></div>
                                    <span>Settings</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
@endsection

@push('scripts_lib')
    <script src="{{ asset('vendor/chart.js/Chart.min.js') }}"></script>
@endpush

@push('scripts')
    <script>
        $(function() {
            var primary = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() ||
                '#007A5A';
            var primaryRgb = getComputedStyle(document.documentElement).getPropertyValue('--primary-rgb').trim() ||
                '0,122,90';

            function renderChart(ctx, data, labels) {
                return new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '{{ trans('lang.dashboard_this_year') }}',
                            backgroundColor: 'rgba(' + primaryRgb + ', 0.85)',
                            borderColor: primary,
                            borderWidth: 0,
                            borderRadius: 6,
                            data: data
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        legend: {
                            display: false
                        },
                        tooltips: {
                            mode: 'index',
                            intersect: false,
                            backgroundColor: '#1a2332',
                            titleFontSize: 12,
                            bodyFontSize: 13,
                            cornerRadius: 8,
                            callbacks: {
                                label: function(item) {
                                    @if (setting('currency_right', '0') == '0')
                                        return '  {{ setting('default_currency') }} ' + item.yLabel;
                                    @else
                                        return '  ' + item.yLabel +
                                            ' {{ setting('default_currency') }}';
                                    @endif
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                gridLines: {
                                    color: 'rgba(0,0,0,0.04)',
                                    zeroLineColor: 'transparent',
                                    drawBorder: false
                                },
                                ticks: {
                                    beginAtZero: true,
                                    fontColor: '#9CA3AF',
                                    fontSize: 11,
                                    padding: 8,
                                    callback: function(v) {
                                        @if (setting('currency_right', '0') == '0')
                                            return '{{ setting('default_currency') }} ' + v;
                                        @else
                                            return v + ' {{ setting('default_currency') }}';
                                        @endif
                                    }
                                }
                            }],
                            xAxes: [{
                                gridLines: {
                                    display: false
                                },
                                ticks: {
                                    fontColor: '#9CA3AF',
                                    fontSize: 11,
                                    padding: 4
                                }
                            }]
                        }
                    }
                });
            }

            $.ajax({
                url: "{!! $ajaxEarningUrl !!}",
                success: function(result) {
                    $('#loadingMessage').hide();
                    renderChart($('#sales-chart'), result.data[0], result.data[1]);
                },
                error: function() {
                    $('#loadingMessage').html(
                        '<i class="fas fa-exclamation-circle mr-1"></i> Could not load chart.');
                }
            });
        });
    </script>
@endpush
