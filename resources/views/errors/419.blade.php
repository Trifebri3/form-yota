@extends('errors.layout')

@section('title', 'Sesi Pengisian Berakhir')
@section('heading', 'Sesi Halaman Formulir Telah Berakhir')
@section('message', 'Halaman terlalu lama tidak aktif sehingga token keamanan sesi sudah kedaluwarsa.')
@section('hint', 'Klik tombol Muat Ulang di bawah ini, lalu kirim ulang formulir Anda. Jika sebelumnya draft tersimpan, isian Anda tetap aman.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
@endsection
