<div class="d-flex align-items-center" style="gap:4px">
    @can('states.edit')
        <a href="{{ route('states.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip" title="Edit">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('states.destroy')
        <form action="{{ route('states.destroy', $id) }}" method="POST" style="display:inline-flex"
            onsubmit="return confirm('Are you sure?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm dt-action-delete" data-toggle="tooltip" title="Delete">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
