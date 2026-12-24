<x-layout title="Choose a password">
    <form class="paper narrow" method="post" action="{{ route('setup', $token) }}">
        @csrf
        <h1>Choose a password</h1>
        <p class="note">At least 12 characters. This link works once.</p>
        <label>New password <input name="password" type="password" autocomplete="new-password" minlength="12" required autofocus></label>
        <label>Repeat the password <input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label>
        @error('password') <p class="error" role="alert">{{ $message }}</p> @enderror
        <button class="button">Save password</button>
    </form>
</x-layout>
