<div class="d-flex align-items-center" style="gap:4px">
    @can('districts.edit')
        <a href="{{ route('districts.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip" title="Edit">
            <i class="fas fa-edit"></i>
        </a>
    @endcan
    @can('districts.destroy')
        <form action="{{ route('districts.destroy', $id) }}" method="POST" style="display:inline-flex"
            onsubmit="return confirm('Are you sure?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm dt-action-delete" data-toggle="tooltip" title="Delete">
                <i class="fas fa-trash"></i>
            </button>
        </form>
    @endcan
</div>
