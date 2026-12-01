@extends('layouts.app')
@section('title', 'Laporan')
@section('heading', 'Laporan')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  @foreach ([['Tepat waktu', str_replace('.', ',', $kpi['on_time']).'%', 'Pengiriman terkirim sesuai jadwal'], ['Rata-rata keterlambatan', str_replace('.', ',', $kpi['avg_delay']).' jam', 'Dari pengiriman yang terlambat'], ['Waktu penyelesaian exception', str_replace('.', ',', $kpi['avg_resolve']).' jam', 'Rata-rata sampai status selesai'], ['Tingkat keterlambatan', str_replace('.', ',', $kpi['delay_rate']).'%', $total.' pengiriman']] as [$l, $v, $d])
    <div class="card card-pad"><p class="text-xs text-soft">{{ $l }}</p><p class="text-2xl font-extrabold mt-1">{{ $v }}</p><p class="text-xs text-soft mt-1">{{ $d }}</p></div>
  @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-4 mt-4">
  <div class="card card-pad"><h2 class="font-bold mb-3">Tingkat Keterlambatan per Carrier (%)</h2><div class="h-64"><canvas id="c1"></canvas></div></div>
  <div class="card card-pad"><h2 class="font-bold mb-3">Exception Berdasarkan Jenis</h2><div class="h-64"><canvas id="c2"></canvas></div></div>
</div>

<div class="card card-pad mt-4">
  <h2 class="font-bold mb-3">Rincian per Carrier</h2>
  <div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Carrier</th><th>Total</th><th>Terlambat</th><th>Tingkat</th></tr></thead>
    <tbody>@foreach ($carriers as $c)<tr><td class="font-semibold">{{ $c['name'] }}</td><td>{{ $c['total'] }}</td><td>{{ $c['late'] }}</td><td>{{ str_replace('.', ',', $c['rate']) }}%</td></tr>@endforeach</tbody>
  </table></div>
</div>
@endsection

@push('scripts')
<script>
const carriers = @json($carriers), types = @json($byType);
new Chart(document.getElementById('c1'), { type: 'bar',
  data: { labels: carriers.map(c => c.name), datasets: [{ data: carriers.map(c => c.rate), borderRadius: 8, backgroundColor: '#8b5cf6' }] },
  options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100 }, x: { grid: { display: false } } } } });
new Chart(document.getElementById('c2'), { type: 'bar',
  data: { labels: types.map(t => t.label), datasets: [{ data: types.map(t => t.n), borderRadius: 8, backgroundColor: '#e879f9' }] },
  options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } } });
</script>
@endpush
