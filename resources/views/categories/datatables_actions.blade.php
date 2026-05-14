<div class="d-flex align-items-center" style="gap:4px">
    @can('categories.edit')
        <a href="{{ route('categories.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.category_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('categories.destroy')
        {!! Form::open(['route' => ['categories.destroy', $id], 'method' => 'delete', 'style' => 'display:inline-flex']) !!}
        {!! Form::button('<i class="fas fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm dt-action-delete',
            'data-toggle' => 'tooltip',
            'title' => trans('lang.delete'),
            'onclick' => "return confirm('Are you sure?')",
        ]) !!}
        {!! Form::close() !!}
    @endcan
</div>
