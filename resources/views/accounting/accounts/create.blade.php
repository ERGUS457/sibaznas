@extends('layouts.app')

@section('title', 'Tambah Akun')

@section('content')
    @include('accounting.accounts._form', [
        'heading' => 'Tambah Akun',
        'subheading' => 'Buat akun baru untuk dipakai pada jurnal umum dan laporan keuangan.',
        'action' => route('accounts.store'),
        'method' => 'POST',
        'submitLabel' => 'Simpan Akun',
    ])
@endsection
