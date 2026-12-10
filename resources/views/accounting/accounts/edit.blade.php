@extends('layouts.app')

@section('title', 'Edit Akun')

@section('content')
    @include('accounting.accounts._form', [
        'heading' => 'Edit Akun: ' . $account->code,
        'subheading' => 'Perbarui data akun. Perubahan berlaku pada jurnal dan laporan berikutnya.',
        'action' => route('accounts.update', $account),
        'method' => 'PUT',
        'submitLabel' => 'Simpan Perubahan',
    ])
@endsection
