@extends('layouts.app')
@section('title', 'Exception')
@section('heading', 'Exception')

@section('content')
<form method="GET" class="card card-pad flex flex-wrap gap-3 items-end">
  <div><label class="lbl">Status</label><select name="status" class="inp"><option value="">Semua</option>@foreach (config('cargotrace.exception_statuses') as $k => $v)<option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
  <div><label class="lbl">Tingkat</label><select name="severity" class="inp"><option value="">Semua</option>@foreach (config('cargotrace.severities') as $k => $v)<option value="{{ $k }}" @selected(($f['severity'] ?? '') === $k)>{{ $v }}</option>@endforeach</select></div>
  <button class="btn">Terapkan</button>
</form>

<div class="card card-pad mt-4">
  <div class="overflow-x-auto">
  <table class="tbl">
    <thead><tr><th>Pengiriman</th><th>Jenis</th><th>Tingkat</th><th>Status</th><th>Terdeteksi</th><th>Selesai</th>@if(auth()->user()->isStaff())<th>Aksi</th>@endif</tr></thead>
    <tbody>
    @forelse ($items as $e)
      <tr>
        <td><a class="text-brand2 font-semibold hover:underline" href="{{ route('shipments.show', $e->shipment_id) }}">{{ $e->shipment->shipment_number }}</a></td>
        <td>{{ $e->typeLabel() }}</td>
        <td><span class="badge {{ ['LOW' => 'b-blue', 'MEDIUM' => 'b-amber', 'HIGH' => 'b-red'][$e->severity] }}">{{ $e->severityLabel() }}</span></td>
        <td><span class="badge {{ $e->status === 'RESOLVED' ? 'b-green' : ($e->status === 'OPEN' ? 'b-red' : 'b-amber') }}">{{ $e->statusLabel() }}</span></td>
        <td>@wib($e->detected_at)</td><td>@wib($e->resolved_at)</td>
        @if (auth()->user()->isStaff())
        <td>
          @if ($e->status !== 'RESOLVED')
          <form method="POST" action="{{ route('exceptions.update', $e) }}" class="flex gap-2">@csrf @method('PATCH')
            @if ($e->status === 'OPEN')<button name="status" value="INVESTIGATING" class="btn-ghost !py-1">Selidiki</button>@endif
            <button name="status" value="RESOLVED" class="btn-ghost !py-1">Selesai</button>
          </form>
          @else — @endif
        </td>
        @endif
      </tr>
    @empty
      <tr><td colspan="7" class="text-soft py-6">Tidak ada exception.</td></tr>
    @endforelse
    </tbody>
  </table>
  </div>
  {{ $items->links('partials.pagination') }}
</div>
@endsection
