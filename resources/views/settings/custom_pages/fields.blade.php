@if ($customFields)
    <div class="col-12 mb-3">
        <p class="text-uppercase text-muted mb-0"
            style="font-size:11px;letter-spacing:.5px;border-bottom:1px solid #eee;padding-bottom:8px">
            {!! trans('lang.main_fields') !!}
        </p>
    </div>
@endif

{{-- Title + Published --}}
<div class="col-12 col-md-7 mb-3">
    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
        {{ trans('lang.custom_page_title') }} <span class="text-danger">*</span>
    </label>
    {!! Form::text('title', null, [
        'class' => 'form-control',
        'placeholder' => trans('lang.custom_page_title_placeholder'),
    ]) !!}
    <small class="form-text text-muted">{{ trans('lang.custom_page_title_help') }}</small>
</div>

<div class="col-12 col-md-5 mb-3 d-flex align-items-center justify-content-md-end" style="gap:12px">
    <label class="mb-0 text-muted" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
        {{ trans('lang.custom_page_published') }}
    </label>
    {!! Form::hidden('published', 0) !!}
    <div class="icheck-{{ setting('theme_color', 'primary') }}" style="margin:0">
        {!! Form::checkbox('published', 1, null, ['id' => 'published']) !!}
        <label for="published" class="mb-0"></label>
    </div>
</div>

{{-- Content --}}
<div class="col-12 mb-3">
    <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
        {{ trans('lang.custom_page_content') }} <span class="text-danger">*</span>
    </label>
    {!! Form::textarea('content', null, [
        'id' => 'content',
        'class' => 'form-control',
        'placeholder' => trans('lang.custom_page_content_placeholder'),
        'rows' => 5,
    ]) !!}
    <small class="form-text text-muted">{{ trans('lang.custom_page_content_help') }}</small>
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
    <a href="{{ route('customPages.index') }}" class="btn btn-default">
        <i class="fas fa-undo mr-1"></i>{{ trans('lang.cancel') }}
    </a>
    <button type="submit" class="btn bg-{{ setting('theme_color', 'primary') }} text-white">
        <i class="fas fa-save mr-1"></i>{{ trans('lang.save') }} {{ trans('lang.custom_page') }}
    </button>
</div>
