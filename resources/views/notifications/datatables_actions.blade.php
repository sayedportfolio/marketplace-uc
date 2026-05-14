<div class="d-flex align-items-center" style="gap:4px">
    @can('notifications.show')
        <a href="{{ route('notifications.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.notification_read') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('notifications.edit')
        <a href="{{ route('notifications.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.notification_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('notifications.destroy')
        {!! Form::open([
            'route' => ['notifications.destroy', $id],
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
