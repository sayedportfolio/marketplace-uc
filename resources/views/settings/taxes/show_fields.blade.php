<div class="row">
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.tax_name') }}</label>
        <div class="font-weight-medium">{{ $tax->name }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.tax_value') }}</label>
        <div>{{ $tax->value }}{{ $tax->type === 'percent' ? '%' : '' }}</div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.tax_type') }}</label>
        <div><span
                class="badge bg-{{ setting('theme_color', 'primary') }} text-white">{{ trans('lang.tax_' . $tax->type) }}</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 mb-3">
        <label class="text-muted mb-1"
            style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">{{ trans('lang.tax_updated_at') }}</label>
        <div>{{ $tax->updated_at->diffForHumans() }}</div>
    </div>
</div>
