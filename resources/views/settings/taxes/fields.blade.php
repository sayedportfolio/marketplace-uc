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
        {!! Form::label('name', trans('lang.tax_name') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::text('name', null, [
                'class' => 'form-control',
                'placeholder' => trans('lang.tax_name_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.tax_name_help') }}</small>
        </div>
    </div>
    <div class="form-group row">
        {!! Form::label('value', trans('lang.tax_value') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::number('value', null, [
                'class' => 'form-control',
                'step' => 'any',
                'min' => '0',
                'placeholder' => trans('lang.tax_value_placeholder'),
            ]) !!}
            <small class="form-text text-muted">{{ trans('lang.tax_value_help') }}</small>
        </div>
    </div>
</div>

<div class="col-12 col-md-6">
    <div class="form-group row">
        {!! Form::label('type', trans('lang.tax_type') . ' <span class=\"text-danger\">*</span>', ['class' => 'col-3 col-form-label text-right']) !!}
        <div class="col-9">
            {!! Form::select(
                'type',
                [
                    'percent' => trans('lang.tax_percent'),
                    'fixed' => trans('lang.tax_fixed'),
                ],
                null,
                ['class' => 'select2 form-control'],
            ) !!}
            <small class="form-text text-muted">{{ trans('lang.tax_type_help') }}</small>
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
    <a href="{{ route('taxes.index') }}" class="btn btn-default">
        <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
    </a>
    <button type="submit" class="btn bg-{{ setting('theme_color', 'primary') }} text-white">
        <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.tax') }}
    </button>
</div>
