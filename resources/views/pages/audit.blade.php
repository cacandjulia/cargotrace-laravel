@extends('layouts.app')
@section('title', 'Audit Log')
@section('heading', 'Audit Log')

@section('content')
@php
  $label = ['login' => 'Masuk', 'logout' => 'Keluar', 'register' => 'Daftar akun', 'shipment.create' => 'Buat pengiriman', 'shipment.update' => 'Ubah pengiriman',
    'tracking.add' => 'Tambah event tracking', 'exception.create' => 'Catat exception', 'exception.status' => 'Ubah status exception', 'carrier.create' => 'Tambah carrier',
    'location.create' => 'Tambah lokasi', 'user.create' => 'Tambah pengguna', 'user.role' => 'Ubah peran pengguna'];
@endphp
<form method="GET" class="card card-pad flex flex-wrap gap-3 items-end">
  <div><label class="lbl" for="action">Aksi</label>
    <select id="action" name="action" class="inp"><option value="">Semua</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(($f['action'] ?? '') === $a)>{{ $label[$a] ?? $a }}</option>@endforeach</select></div>
  <button class="btn">Terapkan</button>
</form>

<div class="card card-pad mt-4">
  <p class="text-xs text-soft mb-3">Mencatat siapa melakukan apa, kapan, dan pada objek apa.</p>
  <div class="overflow-x-auto"><table class="tbl">
    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Detail</th></tr></thead>
    <tbody>
    @forelse ($logs as $l)
      <tr>
        <td>@wib($l->created_at)</td>
        <td>{{ $l->user?->name ?? 'Sistem' }}</td>
        <td><span class="badge b-violet">{{ $label[$l->action] ?? $l->action }}</span></td>
        <td>{{ $l->entity_type ? $l->entity_type.' #'.$l->entity_id : '—' }}</td>
        <td class="!whitespace-normal text-xs text-soft max-w-xs">{{ $l->meta ? json_encode($l->meta, JSON_UNESCAPED_UNICODE) : '—' }}</td>
      </tr>
    @empty
      <tr><td colspan="5" class="text-soft py-6">Belum ada catatan.</td></tr>
    @endforelse
    </tbody>
  </table></div>
  {{ $logs->links('partials.pagination') }}
</div>
@endsection
