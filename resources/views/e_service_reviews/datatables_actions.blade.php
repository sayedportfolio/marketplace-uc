<div class="d-flex align-items-center" style="gap:4px">
    @can('eServiceReviews.show')
        <a href="{{ route('eServiceReviews.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
            title="{{ trans('lang.view_details') }}">
            <i class="fas fa-eye"></i>
        </a>
    @endcan
    @can('eServiceReviews.edit')
        <a href="{{ route('eServiceReviews.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
            title="{{ trans('lang.e_service_review_edit') }}">
            <i class="fas fa-edit"></i>
        </a>
        {{-- Flag / Unflag --}}
        {!! Form::open([
            'route' => ['eServiceReviews.update', $id],
            'method' => 'put',
            'style' => 'display:inline-flex',
        ]) !!}
        <input type="hidden" name="flagged" value="{{ $flagged ? '0' : '1' }}">
        <input type="hidden" name="_keep_other_fields" value="1">
        {!! Form::button($flagged ? '<i class="fas fa-flag text-danger"></i>' : '<i class="far fa-flag"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm btn-default',
            'data-toggle' => 'tooltip',
            'title' => $flagged ? 'Unflag review' : 'Flag as inappropriate',
        ]) !!}
        {!! Form::close() !!}
    @endcan
    @can('eServiceReviews.destroy')
        {!! Form::open([
            'route' => ['eServiceReviews.destroy', $id],
            'method' => 'delete',
            'style' => 'display:inline-flex',
        ]) !!}
        {!! Form::button('<i class="fas fa-trash"></i>', [
            'type' => 'submit',
            'class' => 'btn btn-sm dt-action-delete',
            'data-toggle' => 'tooltip',
            'title' => trans('lang.delete'),
            'onclick' => "return confirm('Are you sure you want to delete this review?')",
        ]) !!}
        {!! Form::close() !!}
    @endcan
</div>
