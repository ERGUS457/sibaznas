@extends('layouts.app')

@section('title', 'Tambah Anggota')

@section('content')
    @include('upz.members._form', [
        'heading' => 'Tambah Anggota',
        'subheading' => 'Tambahkan pengurus/anggota baru beserta jabatan dan masa jabatannya.',
        'action' => route('members.store'),
        'method' => 'POST',
        'submitLabel' => 'Simpan Anggota',
    ])
@endsection
