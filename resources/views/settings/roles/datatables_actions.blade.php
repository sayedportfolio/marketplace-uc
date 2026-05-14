<div class="d-flex align-items-center" style="gap:4px">
    @can('roles.edit')
        <a href="{{ route('roles.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip" title="Edit">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('roles.destroy')
        {!! Form::open(['route' => ['roles.destroy', $id], 'method' => 'delete', 'style' => 'display:inline-flex']) !!}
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
