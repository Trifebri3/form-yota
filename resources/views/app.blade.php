@php
    $og = $ogMeta ?? [];
    $ogTitle = $og['title'] ?? 'SIYOTA FORM — Yayasan Yota Wujudkan Asa';
    $ogDesc = $og['description'] ?? 'Portal formulir pendaftaran, seleksi bertahap, dan layanan resmi Yayasan Yota Wujudkan Asa (Yota Adiwidya Center).';
    $ogImage = $og['image'] ?? url('/og-share.jpg');
    $ogUrl = $og['url'] ?? url()->current();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#144D29">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $ogDesc }}">

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
    <link rel="icon" type="image/png" sizes="96x96" href="/favicon-96x96.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="image_src" href="{{ $ogImage }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SIYOTA FORM — Yayasan Yota Wujudkan Asa">
    <meta property="og:url" content="{{ $ogUrl }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDesc }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:secure_url" content="{{ $ogImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <title inertia>{{ $ogTitle }}</title>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    @inertiaHead
</head>
<body class="bg-[#F2F5F0] text-slate-900 antialiased">
    @inertia
</body>
</html>
