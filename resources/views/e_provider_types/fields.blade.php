@if ($customFields)
    <div class="col-12 mb-3">
        <h6 class="form-section-title"><i class="fas fa-list mr-2"></i>{{ trans('lang.main_fields') }}</h6>
    </div>
@endif

<div class="col-md-6">
    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_type_name') }} <span class="text-danger">*</span></label>
        {!! Form::text('name', null, [
            'class' => 'form-control',
            'placeholder' => trans('lang.e_provider_type_name_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_type_name_help') }}</small>
    </div>

    <div class="form-group">
        <label class="form-label">{{ trans('lang.e_provider_type_commission') }} <span
                class="text-danger">*</span></label>
        {!! Form::number('commission', null, [
            'class' => 'form-control',
            'step' => 'any',
            'min' => '0',
            'placeholder' => trans('lang.e_provider_type_commission_placeholder'),
        ]) !!}
        <small class="form-text text-muted">{{ trans('lang.e_provider_type_commission_help') }}</small>
    </div>
</div>

<div class="col-md-6">
    <div class="form-group">
        <label class="form-label d-block">{{ trans('lang.e_provider_type_disabled') }}</label>
        <div class="d-flex align-items-center" style="gap:8px;margin-top:6px">
            {!! Form::hidden('disabled', 0, ['id' => 'hidden_disabled']) !!}
            <div class="icheck-{{ setting('theme_color') }}">
                {!! Form::checkbox('disabled', 1, null, ['id' => 'chk_disabled']) !!}
                <label for="chk_disabled" class="mb-0"></label>
            </div>
            <span class="text-muted"
                style="font-size:13px">{{ trans('lang.e_provider_type_disabled_help') ?? 'Disable this provider type' }}</span>
        </div>
    </div>
</div>

@if ($customFields)
    <div class="col-12 mt-2">
        <h6 class="form-section-title"><i class="fas fa-puzzle-piece mr-2"></i>{{ trans('lang.custom_field_plural') }}
        </h6>
        <div class="custom-field-container mt-2">{!! $customFields !!}</div>
    </div>
@endif

<div class="col-12 border-top pt-4 mt-2">
    <div class="d-flex justify-content-end" style="gap:8px">
        <a href="{!! route('eProviderTypes.index') !!}" class="btn btn-default">
            <i class="fa fa-undo mr-1"></i>{{ trans('lang.cancel') }}
        </a>
        <button type="submit" class="btn btn-primary">
            <i class="fa fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.e_provider_type') }}
        </button>
    </div>
</div>
