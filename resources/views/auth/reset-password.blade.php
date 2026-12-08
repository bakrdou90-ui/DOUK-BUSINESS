@extends('layouts.guest')

@section('title', 'Nouveau mot de passe')

@section('content')
    <h1 class="card-title">Nouveau mot de passe</h1>

    <form method="POST" action="{{ route('password.update') }}" class="form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="username"
                   @class(['input', 'is-invalid' => $errors->has('email')])>
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="password">Nouveau mot de passe</label>
            <input id="password" type="password" name="password" required autofocus autocomplete="new-password"
                   @class(['input', 'is-invalid' => $errors->has('password')])>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
            <p class="field-hint">8 caractères minimum, avec des lettres et des chiffres.</p>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input">
        </div>

        <button type="submit" class="btn btn-primary btn-block" data-loading-text="Enregistrement…">Enregistrer</button>
    </form>
@endsection
