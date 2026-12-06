@php
    $retryAfter = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60));
    $panel = request()->routeIs('password.email') ? 'forgot' : 'login';
@endphp

@include('auth.login', [
    'panel' => $panel,
    'rateLimited' => true,
    'retryAfter' => $retryAfter,
])
