<div class="d-flex align-items-center" style="gap:4px">
    @can('walletTransactions.show')
        <a href="{{ route('walletTransactions.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('walletTransactions.edit')
        <a href="{{ route('walletTransactions.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.wallet_transaction_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('walletTransactions.destroy')
        {!! Form::open([
            'route' => ['walletTransactions.destroy', $id],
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
