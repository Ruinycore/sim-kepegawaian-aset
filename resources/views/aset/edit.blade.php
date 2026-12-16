@extends('layouts.app')

@section('title', 'Ubah Aset')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Ubah Aset — {{ $aset->kode_aset }}</h1>
    <form method="POST" action="{{ route('aset.update', $aset) }}"
          class="mt-6 max-w-3xl rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('aset._form')
    </form>
@endsection
