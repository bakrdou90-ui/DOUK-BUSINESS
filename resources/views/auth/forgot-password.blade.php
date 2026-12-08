@extends('layouts.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <h1 class="card-title">Mot de passe oublié</h1>
    <p class="text-muted">Saisissez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

    <form method="POST" action="{{ route('password.email') }}" class="form" novalidate>
        @csrf

        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                   @class(['input', 'is-invalid' => $errors->has('email')])>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn btn-primary btn-block" data-loading-text="Envoi…">Envoyer le lien</button>
        <p class="text-center"><a href="{{ route('login') }}" class="link-small">← Retour à la connexion</a></p>
    </form>
@endsection
