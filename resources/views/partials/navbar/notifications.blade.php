@php
    $navLatest = $navLatest ?? collect();
    $navLowStock = $navLowStock ?? collect();
    $latestId = (int) $navLatest->max('id');
    $lowCount = $navLowStock->count();
@endphp

<li class="nav-item dropdown" id="notif-menu"
    data-latest-id="{{ $latestId }}" data-low-count="{{ $lowCount }}">
    <a class="nav-link" href="#" role="button"
       data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
        <span class="position-relative d-inline-flex align-items-center">
            <i class="bi bi-bell-fill"></i>
            <span id="notif-badge"
                  class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger d-none notif-badge-pill"></span>
        </span>
    </a>

    <div class="dropdown-menu dropdown-menu-end notif-dropdown p-0">
        <div class="px-3 py-2 border-bottom fw-semibold">Notifikasi</div>

        <div class="notif-scroll">
            @if ($navLowStock->isNotEmpty())
                <div class="px-3 pt-2 pb-1 small text-uppercase text-body-secondary fw-semibold">Stok menipis</div>
                @foreach ($navLowStock->take(5) as $row)
                    <a href="{{ route('rekap.index') }}" class="dropdown-item text-wrap py-2" data-notif-low>
                        <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                        <span class="fw-semibold">{{ $row->nama_barang }}</span>
                        <span class="d-block small text-body-secondary">
                            Sisa {{ number_format($row->sisa_stok, 0, ',', '.') }} {{ $row->satuan }} (minimum {{ number_format($row->stok_minimum, 0, ',', '.') }})
                        </span>
                    </a>
                @endforeach
                @if ($navLowStock->count() > 5)
                    <a href="{{ route('rekap.index') }}" class="dropdown-item small text-center text-body-secondary">
                        + {{ $navLowStock->count() - 5 }} barang lainnya
                    </a>
                @endif
            @endif

            <div class="px-3 pt-2 pb-1 small text-uppercase text-body-secondary fw-semibold">Aktivitas stok terbaru</div>
            @forelse ($navLatest as $item)
                @php($masuk = $item->jenis_mutasi === \App\Enums\JenisMutasi::Masuk)
                <a href="{{ route('mutasi.index') }}" class="dropdown-item text-wrap py-2" data-notif-id="{{ $item->id }}">
                    <i class="bi {{ $masuk ? 'bi-box-arrow-in-down text-success' : 'bi-box-arrow-up text-danger' }} me-2"></i>
                    <span>{{ $masuk ? 'Barang masuk' : 'Barang keluar' }}: {{ number_format($item->jumlah, 0, ',', '.') }} {{ $item->barang?->satuan }} {{ $item->barang?->nama_barang }}</span>
                    <span class="d-block small text-body-secondary">{{ $item->created_at?->diffForHumans() }}</span>
                </a>
            @empty
                <div class="px-3 py-3 text-center small text-body-secondary">Belum ada aktivitas stok.</div>
            @endforelse
        </div>

        <a href="{{ route('mutasi.index') }}" class="dropdown-item text-center border-top py-2">
            Lihat semua transaksi
        </a>
    </div>

    <script>
        (() => {
            const menu = document.getElementById('notif-menu');
            const badge = document.getElementById('notif-badge');
            const KEY = 'ram-notif-seen-{{ auth()->id() }}';
            const latestId = Number(menu.dataset.latestId);
            const lowCount = Number(menu.dataset.lowCount);

            const getSeen = () => {
                try { return Number(localStorage.getItem(KEY) || 0); } catch (e) { return 0; }
            };

            const render = () => {
                const seen = getSeen();
                let unread = 0;

                menu.querySelectorAll('[data-notif-id]').forEach((el) => {
                    const isNew = Number(el.dataset.notifId) > seen;
                    el.classList.toggle('fw-semibold', isNew);
                    if (isNew) { unread++; }
                });

                const total = unread + lowCount;
                badge.textContent = total > 9 ? '9+' : String(total);
                badge.classList.toggle('d-none', total === 0);
            };

            menu.addEventListener('hidden.bs.dropdown', () => {
                try { localStorage.setItem(KEY, String(latestId)); } catch (e) {}
                render();
            });

            render();
        })();
    </script>
</li>
