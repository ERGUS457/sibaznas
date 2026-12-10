@extends('layouts.app')

@section('title', 'Edit Anggota')

@section('content')
    @include('upz.members._form', [
        'heading' => 'Edit Anggota: ' . $member->name,
        'subheading' => 'Perbarui data anggota dan masa jabatan kepengurusan.',
        'action' => route('members.update', $member),
        'method' => 'PUT',
        'submitLabel' => 'Simpan Perubahan',
    ])
@endsection
