@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
    <h1 class="card-title">Connexion</h1>
    <p class="text-muted">Connectez-vous pour accéder à votre espace.</p>

    <form method="POST" action="{{ route('login.store') }}" class="form" novalidate>
        @csrf

        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   @class(['input', 'is-invalid' => $errors->has('email')])>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <div class="field-label-row">
                <label for="password">Mot de passe</label>
                <a href="{{ route('password.request') }}" class="link-small">Mot de passe oublié ?</a>
            </div>
            <div class="input-group">
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       @class(['input', 'is-invalid' => $errors->has('password')])>
                <button type="button" class="input-addon" data-toggle-password="password" aria-label="Afficher le mot de passe">👁</button>
            </div>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <label class="checkbox">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Rester connecté</span>
        </label>

        <button type="submit" class="btn btn-primary btn-block" data-loading-text="Connexion…">Se connecter</button>
    </form>
@endsection
