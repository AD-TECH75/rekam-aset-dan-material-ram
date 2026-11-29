@foreach ([
        'success' => ['type' => 'success', 'icon' => 'bi-check-circle-fill', 'delay' => 4000],
        'error' => ['type' => 'danger', 'icon' => 'bi-exclamation-triangle-fill', 'delay' => 7000],
    ] as $key => $style)
    @if (session($key))
        <div class="alert alert-{{ $style['type'] }} alert-dismissible fade show d-flex align-items-center flash-message"
            role="alert" data-auto-dismiss="{{ $style['delay'] }}">
            <i class="bi {{ $style['icon'] }} me-2"></i>
            <div>{{ session($key) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach

@if (session('success') || session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.flash-message[data-auto-dismiss]').forEach((element) => {
                setTimeout(() => {
                    if (!document.body.contains(element)) {
                        return;
                    }

                    if (window.bootstrap) {
                        bootstrap.Alert.getOrCreateInstance(element).close();
                    } else {
                        element.remove();
                    }
                }, Number(element.dataset.autoDismiss));
            });
        });
    </script>
@endif