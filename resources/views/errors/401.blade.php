@extends('errors.layout')

@section('title', 'Perlu Masuk Akun')
@section('heading', 'Sesi Login Anda Belum Aktif')
@section('message', 'Halaman pengelolaan formulir hanya dapat diakses oleh anggota tim internal yang telah masuk melalui SIYOTA Access.')
@section('hint', 'Klik tombol Masuk di bawah ini untuk melanjutkan.')
@section('actions')
    <a href="{{ url('/auth/login') }}" class="btn btn-primary">Masuk dengan SIYOTA Access</a>
@endsection
