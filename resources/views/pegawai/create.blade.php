@extends('layouts.app')

@section('title', 'Tambah Pegawai')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Tambah Pegawai</h1>
    <form method="POST" action="{{ route('pegawai.store') }}" enctype="multipart/form-data"
          class="mt-6 max-w-3xl rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @include('pegawai._form')
    </form>
@endsection
