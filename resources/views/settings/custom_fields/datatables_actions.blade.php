{!! Form::open([
    'route' => ['customFields.destroy', $id],
    'method' => 'delete',
    'style' => 'display:inline-flex;align-items:center;margin:0',
]) !!}
<div class="d-flex align-items-center" style="gap:4px">
    @can('customFields.edit')
        <a href="{{ route('customFields.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.custom_field_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan

    @can('customFields.destroy')
        {!! Form::button('<i class="fas fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm dt-action-delete',
            'data-toggle' => 'tooltip',
            'title' => trans('lang.custom_field_delete'),
            'onclick' => "return confirm('Are you sure?')",
        ]) !!}
    @endcan
</div>
{!! Form::close() !!}
