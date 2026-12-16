@extends('layouts.app')

@section('title', 'Tambah Aset')

@section('content')
    <h1 class="text-2xl font-bold text-slate-900">Tambah Aset</h1>
    <form method="POST" action="{{ route('aset.store') }}"
          class="mt-6 max-w-3xl rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        @include('aset._form')
    </form>
@endsection
