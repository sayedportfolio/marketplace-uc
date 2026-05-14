<div class="row">
    <!-- Left: Avatar + basic info -->
    <div class="col-12 col-md-3 text-center mb-4 mb-md-0">
        <img src="{{ $user->getFirstMediaUrl('avatar', 'thumb') ?: asset('images/avatar_default.png') }}"
            class="img-circle elevation-2 mb-3" style="width:90px;height:90px;object-fit:cover" alt="{{ $user->name }}">
        <h6 class="mb-1 font-weight-bold">{{ $user->name }}</h6>
        <div class="mb-2">
            @foreach ($user->roles as $role)
                <span class="badge bg-{{ setting('theme_color', 'primary') }} px-2 py-1">{{ $role->name }}</span>
            @endforeach
        </div>
        <small class="text-muted">{{ trans('lang.user_updated_at') }}: {{ $user->updated_at->diffForHumans() }}</small>
    </div>

    <!-- Right: Detail fields -->
    <div class="col-12 col-md-9">
        <div class="row">
            <!-- Name -->
            <div class="col-12 col-sm-6 mb-3">
                <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                    {{ trans('lang.user_name') }}
                </label>
                <div class="font-weight-medium">{{ $user->name }}</div>
            </div>
            <!-- Email -->
            <div class="col-12 col-sm-6 mb-3">
                <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                    {{ trans('lang.user_email') }}
                </label>
                <div>
                    <a href="mailto:{{ $user->email }}" class="text-dark">{{ $user->email }}</a>
                </div>
            </div>
            <!-- Phone -->
            <div class="col-12 col-sm-6 mb-3">
                <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                    {{ trans('lang.user_phone_number') }}
                </label>
                <div>{{ $user->phone_number ?? '—' }}</div>
            </div>
            <!-- Role -->
            <div class="col-12 col-sm-6 mb-3">
                <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                    {{ trans('lang.user_role_id') }}
                </label>
                <div>
                    @forelse($user->roles as $role)
                        <span class="badge bg-{{ setting('theme_color', 'primary') }} mr-1">{{ $role->name }}</span>
                    @empty
                        <span class="text-muted">—</span>
                    @endforelse
                </div>
            </div>
            <!-- Updated At -->
            <div class="col-12 col-sm-6 mb-3">
                <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                    {{ trans('lang.user_updated_at') }}
                </label>
                <div>{{ $user->updated_at }}</div>
            </div>
            <!-- Created At -->
            <div class="col-12 col-sm-6 mb-3">
                <label class="text-muted mb-1" style="font-size:11px;text-transform:uppercase;letter-spacing:.5px">
                    {{ trans('lang.user_created_at') ?? 'Created At' }}
                </label>
                <div>{{ $user->created_at }}</div>
            </div>
        </div>
    </div>
</div>
