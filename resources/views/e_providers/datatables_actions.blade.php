<div class="d-flex align-items-center" style="gap:4px">
    @can('eProviders.show')
        <a href="{{ route('eProviders.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('eProviders.edit')
        <a href="{{ route('eProviders.edit', $id) }}{{ request('from') ? '?from=' . request('from') : '' }}"
            class="btn btn-sm dt-action-edit" data-toggle="tooltip" title="{{ trans('lang.e_provider_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('eProviders.destroy')
        {!! Form::open(['route' => ['eProviders.destroy', $id], 'method' => 'delete', 'style' => 'display:inline-flex']) !!}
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
