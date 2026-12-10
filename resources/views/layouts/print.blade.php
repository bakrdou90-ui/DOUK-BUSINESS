<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $company->name }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ filemtime(public_path('css/print.css')) }}">
</head>
<body>
    <div class="toolbar">
        <button type="button" class="button" data-print>🖨 Imprimer / PDF</button>
        <span>Astuce : choisissez « Enregistrer au format PDF » comme imprimante pour obtenir un fichier PDF.</span>
    </div>

    <main class="sheet">
        <header class="doc-header">
            <div class="issuer">
                <strong class="issuer-name">{{ $company->legal_name ?: $company->name }}</strong>
                @if ($company->address || $company->city)<span>{{ collect([$company->address, $company->city])->filter()->implode(', ') }}</span>@endif
                @if ($company->phone)<span>Tél. {{ $company->phone }}</span>@endif
                @if ($company->email)<span>{{ $company->email }}</span>@endif
            </div>
            <div class="doc-title">
                <h1>@yield('doc-title')</h1>
                <strong>@yield('doc-number')</strong>
                @yield('doc-meta')
            </div>
        </header>

        @yield('body')

        <footer class="doc-footer">
            {{ $company->legal_name ?: $company->name }}
            @if ($company->tax_id) · NINEA / NIF {{ $company->tax_id }}@endif
            @if ($company->registration_number) · RCCM {{ $company->registration_number }}@endif
        </footer>
    </main>
    <script src="{{ asset('js/print.js') }}?v={{ filemtime(public_path('js/print.js')) }}"></script>
</body>
</html>
