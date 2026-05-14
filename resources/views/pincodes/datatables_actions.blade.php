<div class="d-flex align-items-center" style="gap:4px">
    <a href="{{ route('pincodes.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip" title="Show">
        <i class="fas fa-eye"></i>
    </a>
    <a href="{{ route('pincodes.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip" title="Edit">
        <i class="fas fa-edit"></i>
    </a>
    <a href="{{ route('pincodes.toggle', $id) }}"
        class="btn btn-sm {{ $is_active ? 'dt-action-success' : 'dt-action-secondary' }}" data-toggle="tooltip"
        title="{{ $is_active ? 'Deactivate' : 'Activate' }}"
        onclick="return confirm('Are you sure you want to {{ $is_active ? 'deactivate' : 'activate' }} this pincode?')">
        <i class="fas fa-{{ $is_active ? 'toggle-on' : 'toggle-off' }}"></i>
    </a>
    {!! Form::open(['route' => ['pincodes.destroy', $id], 'method' => 'delete', 'style' => 'display:inline-flex']) !!}
    {!! Form::button('<i class="fas fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-sm dt-action-delete',
        'onclick' => "return confirm('Are you sure you want to delete this pincode?')",
        'data-toggle' => 'tooltip',
        'title' => 'Delete',
    ]) !!}
    {!! Form::close() !!}
</div>
