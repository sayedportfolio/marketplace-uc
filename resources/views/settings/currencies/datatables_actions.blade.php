{!! Form::open([
    'route' => ['currencies.destroy', $id],
    'method' => 'delete',
    'style' => 'display:inline-flex;align-items:center;margin:0',
]) !!}
<div class="d-flex align-items-center" style="gap:4px">
    @can('currencies.show')
        <a href="{{ route('currencies.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan

    @can('currencies.edit')
        <a href="{{ route('currencies.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.currency_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan

    @can('currencies.destroy')
        {!! Form::button('<i class="fas fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm dt-action-delete',
            'data-toggle' => 'tooltip',
            'title' => trans('lang.currency_delete'),
            'onclick' => "return confirm('Are you sure?')",
        ]) !!}
    @endcan
</div>
{!! Form::close() !!}
