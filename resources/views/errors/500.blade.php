@extends('errors.layout')

@section('title', 'Kendala Teknis Sementara')
@section('heading', 'Terjadi Kendala Teknis di Server')
@section('message', 'Sistem sedang mengalami gangguan sementara saat memproses permintaan Anda. Data yang sudah tersimpan tetap aman.')
@section('hint', 'Silakan coba muat ulang halaman beberapa saat lagi. Jika kendala terus berulang, hubungi tim teknis Yayasan Yota Wujudkan Asa.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Coba Lagi</button>
@endsection
