@extends('layouts.app')
@section('title', 'Pengguna')
@section('heading', 'Pengguna')

@section('content')
<div class="grid lg:grid-cols-3 gap-4">
  <div class="card card-pad lg:col-span-2">
    <h2 class="font-bold mb-4">Daftar Akun</h2>
    <div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Ubah peran</th></tr></thead>
      <tbody>
      @foreach ($users as $u)
        <tr>
          <td class="font-semibold">{{ $u->name }}</td><td>{{ $u->email }}</td>
          <td><span class="badge {{ $u->role === 'admin' ? 'b-red' : ($u->role === 'operator' ? 'b-blue' : 'b-gray') }}">{{ $u->roleLabel() }}</span></td>
          <td>
            @if ($u->id === auth()->id())
              <span class="text-xs text-soft">Akun Anda</span>
            @else
              <form method="POST" action="{{ route('users.update', $u) }}" class="flex gap-2">@csrf @method('PATCH')
                <select name="role" class="inp !py-1 !w-40">@foreach (config('cargotrace.roles') as $k => $v)<option value="{{ $k }}" @selected($u->role === $k)>{{ $v }}</option>@endforeach</select>
                <button class="btn-ghost !py-1">Simpan</button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
    {{ $users->links('partials.pagination') }}
  </div>

  <form method="POST" action="{{ route('users.store') }}" class="card card-pad space-y-3 self-start">@csrf
    <h2 class="font-bold">Tambah Akun</h2>
    <div><label class="lbl" for="name">Nama</label><input id="name" name="name" class="inp" value="{{ old('name') }}" required></div>
    <div><label class="lbl" for="email">Email</label><input id="email" type="email" name="email" class="inp" value="{{ old('email') }}" required></div>
    <div><label class="lbl" for="password">Kata sandi (min. 8 karakter)</label><input id="password" type="password" name="password" class="inp" required autocomplete="new-password"></div>
    <div><label class="lbl" for="role">Peran</label><select id="role" name="role" class="inp">@foreach (config('cargotrace.roles') as $k => $v)<option value="{{ $k }}" @selected(old('role', 'customer') === $k)>{{ $v }}</option>@endforeach</select></div>
    <button class="btn w-full justify-center">Simpan</button>
  </form>
</div>
@endsection
