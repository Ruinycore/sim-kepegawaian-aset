@extends('layouts.app')

@section('title', 'Ubah Pegawai')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Ubah Pegawai — {{ $pegawai->nama }}</h1>
    <form method="POST" action="{{ route('pegawai.update', $pegawai) }}" enctype="multipart/form-data"
          class="mt-6 max-w-3xl rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('pegawai._form')
    </form>
@endsection
