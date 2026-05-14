{!! Form::open([
    'route' => ['customPages.destroy', $id],
    'method' => 'delete',
    'style' => 'display:inline-flex;align-items:center;margin:0',
]) !!}
<div class="d-flex align-items-center" style="gap:4px">
    @can('customPages.show')
        <a href="{{ route('customPages.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan

    @can('customPages.edit')
        <a href="{{ route('customPages.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.custom_page_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan

    @can('customPages.destroy')
        {!! Form::button('<i class="fas fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm dt-action-delete',
            'data-toggle' => 'tooltip',
            'title' => trans('lang.custom_page_delete'),
            'onclick' => "return confirm('Are you sure?')",
        ]) !!}
    @endcan
</div>
{!! Form::close() !!}
