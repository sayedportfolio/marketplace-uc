@if ($customFields)
    <div class="col-12 mb-3">
        <p class="text-uppercase text-muted mb-0"
            style="font-size:11px;letter-spacing:.5px;border-bottom:1px solid #eee;padding-bottom:8px">
            {!! trans('lang.main_fields') !!}
        </p>
    </div>
@endif

<div class="col-12 col-md-6">
    <div class="form-group row">
        {!! Form::label('name', trans('lang.currency_name') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.currency_name_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.currency_name_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        {!! Form::label('symbol', trans('lang.currency_symbol') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::text('symbol', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.currency_symbol_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.currency_symbol_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        {!! Form::label('code', trans('lang.currency_code') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::text('code', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.currency_code_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.currency_code_help') }}</small>
        </div>
    </div>
</div>

<div class="col-12 col-md-6">
    <div class="form-group row">
        {!! Form::label('decimal_digits', trans('lang.currency_decimal_digits'), [
            'class' => 'col-4 col-form-label text-right',
        ]) !!}
        <div class="col-8">
            {!! Form::number('decimal_digits', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.currency_decimal_digits_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.currency_decimal_digits_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        {!! Form::label('rounding', trans('lang.currency_rounding'), ['class' => 'col-4 col-form-label text-right']) !!}
        <div class="col-8">
            {!! Form::number('rounding', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.currency_rounding_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.currency_rounding_help') }}</small>
        </div>
    </div>
</div>

@if ($customFields)
    <div class="col-12 mt-2">
        <p class="text-uppercase text-muted mb-3"
            style="font-size:11px;letter-spacing:.5px;border-bottom:1px solid #eee;padding-bottom:8px">
            {!! trans('lang.custom_field_plural') !!}
        </p>
        <div class="custom-field-container">{!! $customFields !!}</div>
    </div>
@endif

<div class="col-12 border-top pt-3 mt-2 d-flex justify-content-end" style="gap:8px">
    <a href="{{ route('currencies.index') }}" class="btn btn-default">
        <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
    </a>
    <button type="submit" class="btn bg-{{ setting('theme_color', 'primary') }} text-white">
        <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.currency') }}
    </button>
</div>
