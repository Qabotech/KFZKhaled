@extends('admin.layout')

@section('title', 'Anmelden')

@section('content')
    <section class="admin-card admin-login">
        <h1>Anmelden</h1>

        <form method="POST" action="{{ route('admin.login.store') }}" class="admin-form" novalidate>
            @csrf

            <label for="email">E-Mail-Adresse</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

            <label for="password">Passwort</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <label class="admin-checkbox">
                <input type="checkbox" name="remember" value="1"> Angemeldet bleiben
            </label>

            <button type="submit" class="admin-button admin-button--primary">Anmelden</button>
        </form>
    </section>
@endsection
