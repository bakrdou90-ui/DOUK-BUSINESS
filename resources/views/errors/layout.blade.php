<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Erreur @yield('code') · {{ config('douk.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="theme-color" content="#1d4ed8">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="guest">
    <main class="guest-wrapper">
        <section class="card guest-card text-center">
            <p class="error-code">@yield('code')</p>
            <p>@yield('message')</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Retour à l'accueil</a>
        </section>
    </main>
</body>
</html>
