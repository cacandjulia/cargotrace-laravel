@php
 $map = ['CREATED'=>'b-gray','BOOKED'=>'b-blue','PICKED_UP'=>'b-cyan','IN_TRANSIT'=>'b-violet','DELIVERED'=>'b-green','CANCELLED'=>'b-gray'];
 $label = config('cargotrace.statuses')[$status] ?? $status;
@endphp
<span class="badge {{ $map[$status] ?? 'b-gray' }}">{{ $label }}</span>@if(!empty($delayed)) <span class="badge b-red">Terlambat</span>@endif
