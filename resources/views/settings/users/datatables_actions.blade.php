{!! Form::open([
    'route' => ['users.destroy', $id],
    'method' => 'delete',
    'style' => 'display:inline-flex;align-items:center;margin:0',
]) !!}
<div class="d-flex align-items-center" style="gap:4px">
    <a href="{{ route('users.show', $id) }}" class="btn btn-sm dt-action-view" data-toggle="tooltip"
        title="{{ trans('lang.user_detail') }}">
        <i class="fas fa-eye"></i>
    </a>

    <a href="{{ route('users.edit', $id) }}" class="btn btn-sm dt-action-edit" data-toggle="tooltip"
        title="{{ trans('lang.user_edit') }}">
        <i class="fas fa-edit"></i>
    </a>

    {!! Form::button('<i class="fas fa-trash"></i>', [
        'type' => 'submit',
        'class' => 'btn btn-sm dt-action-delete',
        'data-toggle' => 'tooltip',
        'title' => trans('lang.user_delete'),
    ]) !!}

    <div class="dropdown">
        <a class="btn btn-sm dt-action-secondary dropdown-toggle" data-toggle="dropdown" href="#" role="button">
            <i class="fas fa-ellipsis-v"></i>
        </a>
        <div class="dropdown-menu dropdown-menu-right">
            <a class="dropdown-item" href="{{ route('users.login-as-user', $id) }}" style="font-size:12px">
                <i class="fas fa-sign-in-alt mr-2"
                    style="color:var(--primary)"></i>{{ trans('lang.user_login_as_user') }}
            </a>
        </div>
    </div>
</div>
{!! Form::close() !!}
