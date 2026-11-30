@php($user = auth()->user())

<li class="nav-item dropdown" id="account-menu">
    <a href="#" class="nav-link dropdown-toggle d-flex align-items-center gap-2"
       data-bs-toggle="dropdown" aria-expanded="false" role="button">
        @include('partials.avatar', ['user' => $user, 'size' => 32])
        <span class="d-none d-md-inline">{{ $user->name }}</span>
    </a>

    <ul class="dropdown-menu dropdown-menu-end account-dropdown">
        <li class="d-flex align-items-center gap-3 px-3 py-3">
            @include('partials.avatar', ['user' => $user, 'size' => 48])
            <div class="lh-sm">
                <div class="fw-semibold text-break">{{ $user->name }}</div>
                <span class="badge text-bg-info mt-1">{{ $user->role->label() }}</span>
            </div>
        </li>
        <li class="px-3 pb-3 small text-body-secondary text-break">
            <i class="bi bi-envelope me-1"></i>{{ $user->email }}
        </li>
        <li><hr class="dropdown-divider my-0"></li>

        @foreach (config('navigation.account_menu', []) as $item)
            @continue(! \Illuminate\Support\Facades\Route::has($item['route']))
            @continue(isset($item['can']) && ! auth()->user()->can($item['can']))
            <li>
                <a class="dropdown-item py-2" href="{{ route($item['route']) }}">
                    <i class="bi {{ $item['icon'] }} me-2"></i>{{ $item['label'] }}
                </a>
            </li>
        @endforeach

        <li><hr class="dropdown-divider my-0"></li>
        <li class="p-3">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </li>
    </ul>
</li>
