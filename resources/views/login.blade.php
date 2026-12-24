<x-layout title="Sign in">
    <form class="paper narrow" method="post" action="{{ route('login') }}">
        @csrf
        <h1>Sign in</h1>
        <label>Username <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></label>
        <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
        @error('username') <p class="error" role="alert">{{ $message }}</p> @enderror
        <button class="button">Sign in</button>
    </form>
</x-layout>
