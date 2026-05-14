<div class="d-flex align-items-center" style="gap:4px">
    @can('permissions.edit')
        <a href="{{ route('permissions.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip" title="Edit">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('permissions.destroy')
        {!! Form::open([
            'route' => ['permissions.destroy', $id],
            'method' => 'delete',
            'style' => 'display:inline-flex',
        ]) !!}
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
