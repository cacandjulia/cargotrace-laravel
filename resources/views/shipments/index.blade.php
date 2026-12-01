@extends('layouts.app')
@section('title', 'Pengiriman')
@section('heading', 'Pengiriman')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
  <div class="card card-pad"><p class="text-xs text-soft">Jumlah Transaksi</p><p class="text-2xl font-extrabold">{{ number_format($summary['count'], 0, ',', '.') }}</p><p class="text-[11px] text-soft mt-1">sesuai filter di bawah</p></div>
  <div class="card card-pad"><p class="text-xs text-soft">Total Nilai Transaksi</p><p class="text-2xl font-extrabold">@idr($summary['total_cost'])</p><p class="text-[11px] text-soft mt-1">tidak termasuk yang dibatalkan</p></div>
  <div class="card card-pad"><p class="text-xs text-soft">Rata-rata Biaya</p><p class="text-2xl font-extrabold">@idr($summary['avg_cost'])</p><p class="text-[11px] text-soft mt-1">per pengiriman</p></div>
  <div class="card card-pad"><p class="text-xs text-soft">Laut / Udara</p><p class="text-2xl font-extrabold">{{ $summary['sea'] }} <span class="text-soft text-lg">/</span> {{ $summary['air'] }}</p><p class="text-[11px] text-soft mt-1">kapal / pesawat</p></div>
</div>

<form method="GET" class="card card-pad grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
  <div class="lg:col-span-2"><label class="lbl">Cari</label><input name="q" value="{{ $f['q'] ?? '' }}" class="inp" placeholder="No. pengiriman atau nama pelanggan"></div>
  <div><label class="lbl">Status</label>
    <select name="status" class="inp"><option value="">Semua</option>@foreach (config('cargotrace.statuses') as $k => $v)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
  <div><label class="lbl">Carrier</label>
    <select name="carrier_id" class="inp"><option value="">Semua</option>@foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(($f['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
  <div><label class="lbl">Moda</label>
    <select name="transport_mode" class="inp"><option value="">Semua</option><option value="sea" @selected(($f['transport_mode'] ?? '') === 'sea')>Laut (kapal)</option><option value="air" @selected(($f['transport_mode'] ?? '') === 'air')>Udara (pesawat)</option></select></div>
  <div><label class="lbl">Asal</label>
    <select name="origin_id" class="inp"><option value="">Semua</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($f['origin_id'] ?? '') == $l->id)>{{ $l->city }}</option>@endforeach</select></div>
  <div><label class="lbl">Tujuan</label>
    <select name="destination_id" class="inp"><option value="">Semua</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($f['destination_id'] ?? '') == $l->id)>{{ $l->city }}</option>@endforeach</select></div>
  <div><label class="lbl">Tiba dari tanggal</label><input type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}" class="inp"></div>
  <div><label class="lbl">Tiba sampai tanggal</label><input type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}" class="inp"></div>
  <div><label class="lbl">Urutkan</label>
    <select name="sort" class="inp">
      @foreach (['created_at' => 'Terbaru dibuat', 'expected_arrival' => 'Tanggal tiba', 'shipment_number' => 'No. pengiriman', 'status' => 'Status'] as $k => $v)<option value="{{ $k }}" @selected(($f['sort'] ?? 'created_at') === $k)>{{ $v }}</option>@endforeach
    </select></div>
  <div><label class="lbl">Arah</label>
    <select name="dir" class="inp"><option value="desc" @selected(($f['dir'] ?? 'desc') === 'desc')>Turun</option><option value="asc" @selected(($f['dir'] ?? '') === 'asc')>Naik</option></select></div>
  <label class="flex items-center gap-2 text-sm self-end pb-2"><input type="checkbox" name="delayed" value="1" class="accent-violet-500 w-4 h-4" @checked(!empty($f['delayed']))> Hanya yang terlambat</label>
  <div class="flex gap-2 items-end lg:col-span-1">
    <button class="btn">Terapkan</button>
    <a href="{{ route('shipments.index') }}" class="btn-ghost">Atur ulang</a>
  </div>
</form>

<div class="card card-pad mt-4">
  <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <h2 class="font-bold text-lg">Daftar Pengiriman</h2>
    <div class="flex gap-2">
      <a href="{{ route('shipments.export', request()->query()) }}" class="btn-ghost">@include('partials.icon', ['n' => 'download', 'class' => 'w-4 h-4']) Ekspor CSV</a>
      @if (auth()->user()->isStaff())<a href="{{ route('shipments.create') }}" class="btn">@include('partials.icon', ['n' => 'plus', 'class' => 'w-4 h-4']) Pengiriman Baru</a>@endif
    </div>
  </div>
  <div class="overflow-x-auto">
    <table class="tbl">
      <thead><tr><th>No. Pengiriman</th><th>Pelanggan</th><th>Carrier</th><th>Moda</th><th>Asal → Tujuan</th><th>Kargo</th><th>Biaya</th><th>ETA</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($shipments as $s)
        <tr>
          <td><a href="{{ route('shipments.show', $s) }}" class="text-brand2 font-semibold hover:underline">{{ $s->shipment_number }}</a></td>
          <td>{{ $s->customer->name }}</td><td>{{ $s->carrier->name }}</td>
          <td><span class="badge {{ $s->isAir() ? 'b-cyan' : 'b-violet' }}">{{ $s->isAir() ? '✈ Udara' : '🚢 Laut' }}</span></td>
          <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
          <td>{{ $s->cargo_type }}</td>
          <td class="font-semibold">@idr($s->freight_cost_idr ?? 0)</td>
          <td>@wib($s->estimated_arrival, 'd M Y')</td>
          <td>@include('partials.badge', ['status' => $s->status, 'delayed' => $s->isDelayed()])</td>
        </tr>
      @empty
        <tr><td colspan="9" class="text-soft py-6">Tidak ada pengiriman yang cocok dengan filter ini.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  {{ $shipments->links('partials.pagination') }}
</div>
@endsection
