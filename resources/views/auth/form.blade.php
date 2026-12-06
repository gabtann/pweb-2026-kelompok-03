<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>{{ $mode === 'register' ? 'Daftar' : 'Masuk' }} — Iterate 2026</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400..700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
    <div
        id="auth-app"
        data-mode="{{ $mode }}"
        data-action="{{ route($mode) }}"
        data-alternate-url="{{ route($mode === 'register' ? 'login' : 'register') }}"
        data-csrf-token="{{ csrf_token() }}"
        data-errors="{{ json_encode($errors->getBag('default')->getMessages()) }}"
        data-old-input="{{ json_encode([
            'nama_lengkap' => old('nama_lengkap'),
            'email' => old('email'),
            'no_telepon' => old('no_telepon'),
        ]) }}"
    ></div>

    <noscript>Aktifkan JavaScript untuk membuka formulir.</noscript>
</body>
</html>