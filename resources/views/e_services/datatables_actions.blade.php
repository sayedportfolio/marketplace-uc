<div class="d-flex align-items-center" style="gap:4px">
    @can('eServices.show')
        <a href="{{ route('eServices.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('eServices.edit')
        <a href="{{ route('eServices.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.e_service_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('eServices.edit')
        <a href="{{ route('eServices.questions', $id) }}" class="btn btn-sm dt-action-warning" data-toggle="tooltip"
            title="{{ trans('lang.configure_questions') }}">
            <i class="fas fa-question-circle"></i>
        </a>
    @endcan
    @can('eServices.destroy')
        {!! Form::open(['route' => ['eServices.destroy', $id], 'method' => 'delete', 'style' => 'display:inline-flex']) !!}
        {!! Form::button('<i class="fas fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm dt-action-delete',
            'onclick' => "return confirm('Are you sure?')",
            'data-toggle' => 'tooltip',
            'title' => trans('lang.delete'),
        ]) !!}
        {!! Form::close() !!}
    @endcan
</div>
