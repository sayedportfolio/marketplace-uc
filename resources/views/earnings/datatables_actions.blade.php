<div class="d-flex align-items-center" style="gap:4px">
    @can('earnings.create')
        <a href="{{ isset($e_provider_id) ? route('eProviderPayouts.create', $e_provider_id) : '#' }}"
            class="btn btn-sm dt-action-success" data-toggle="tooltip" title="{{ trans('lang.e_provider_payout_create') }}">
            <i class="fas fa-money-bill-wave"></i>
        </a>
    @endcan
</div>
