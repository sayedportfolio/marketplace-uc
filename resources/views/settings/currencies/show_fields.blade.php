<div class="row">
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.currency_name') }}</label>
        <div class="font-weight-medium">{{ $currency->name }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.currency_symbol') }}</label>
        <div>{{ $currency->symbol }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.currency_code') }}</label>
        <div>{{ $currency->code }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.currency_decimal_digits') }}</label>
        <div>{{ $currency->decimal_digits }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.currency_rounding') }}</label>
        <div>{{ $currency->rounding }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.currency_updated_at') }}</label>
        <div>{{ $currency->updated_at }}</div>
    </div>
</div>
