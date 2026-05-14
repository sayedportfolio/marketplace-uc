<div class="d-flex align-items-center" style="gap:4px">
    @can('paymentStatuses.show')
        <a href="{{ route('paymentStatuses.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('paymentStatuses.edit')
        <a href="{{ route('paymentStatuses.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.payment_status_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('paymentStatuses.destroy')
        {!! Form::open([
            'route' => ['paymentStatuses.destroy', $id],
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
