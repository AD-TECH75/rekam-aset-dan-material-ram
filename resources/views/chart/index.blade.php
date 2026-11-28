@extends('layouts.app')

@section('title', 'Grafik Pergerakan Stok')

@section('page_header')
<h1>Grafik Pergerakan Stok</h1>
@stop

@section('page_content')
@php($hasData = array_sum($trend['masuk']) + array_sum($trend['keluar']) > 0)

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter"></i> Filter Grafik</h3>
    </div>
    <form action="{{ route('chart.index') }}" method="get">
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="row">
                <div class="col-md-8 form-group">
                    <label for="id_barang">Barang</label>
                    <select id="id_barang" name="id_barang" class="form-control">
                        <option value="">Semua barang</option>
                        @foreach ($barangList as $barang)
                            <option value="{{ $barang->id }}" @selected($selectedBarang?->id === $barang->id)>
                                {{ $barang->kode_barang }} - {{ $barang->nama_barang }} ({{ $barang->satuan }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label for="bulan">Periode</label>
                    <select id="bulan" name="bulan" class="form-control">
                        <option value="6" @selected($months === 6)>6 bulan terakhir</option>
                        <option value="12" @selected($months === 12)>12 bulan terakhir</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan</button>
            <a href="{{ route('chart.index') }}" class="btn btn-default">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            Tren Barang Masuk dan Keluar per Bulan
            @if ($selectedBarang)
                &mdash; {{ $selectedBarang->nama_barang }}
            @endif
        </h3>
    </div>

    <div class="card-body">
        @if ($hasData)
            <div style="position: relative; height: 350px;">
                <canvas id="stockTrendChart"></canvas>
            </div>
        @else
            <p class="text-center text-muted mb-0">Belum ada transaksi pada periode ini.</p>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Data per Bulan</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover text-nowrap">
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th class="text-right">Masuk</th>
                    <th class="text-right">Keluar</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($trend['labels'] as $i => $label)
                    <tr>
                        <td>{{ $label }}</td>
                        <td class="text-right">{{ number_format($trend['masuk'][$i], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($trend['keluar'][$i], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="bg-light font-weight-bold">
                    <td>Total</td>
                    <td class="text-right">{{ number_format(array_sum($trend['masuk']), 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format(array_sum($trend['keluar']), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@stop

@if ($hasData)
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            const trend = @json($trend);

            new Chart(document.getElementById('stockTrendChart'), {
                type: 'line',
                data: {
                    labels: trend.labels,
                    datasets: [
                        {
                            label: 'Masuk',
                            data: trend.masuk,
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.15)',
                            tension: 0.3,
                            fill: true
                        },
                        {
                            label: 'Keluar',
                            data: trend.keluar,
                            borderColor: '#dc3545',
                            backgroundColor: 'rgba(220, 53, 69, 0.15)',
                            tension: 0.3,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            title: { display: true, text: @json($yAxisTitle) }
                        }
                    }
                }
            });
        </script>
    @endpush
@endif