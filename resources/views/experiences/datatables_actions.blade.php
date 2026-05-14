<div class="d-flex align-items-center" style="gap:4px">
    @can('experiences.show')
        <a href="{{ route('experiences.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('experiences.edit')
        <a href="{{ route('experiences.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.experience_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('experiences.destroy')
        {!! Form::open([
            'route' => ['experiences.destroy', $id],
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
