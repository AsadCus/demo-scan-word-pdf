@props(['title', 'visitor' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Biodata Reader</title>
    <meta name="description" content="Reads Word, Excel, PDF and scanned biodata forms and turns them into clean records.">
    @unless (request()->routeIs('home')) <meta name="robots" content="noindex"> @endunless
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="top">
        <div class="wrap">
            <a class="name" href="{{ route('home') }}">Biodata Reader</a>
            @if ($visitor)
                <span class="who">{{ $visitor->isGuest ? 'Trying the demo' : 'Signed in as '.auth()->user()->username }}</span>
                <form method="post" action="{{ route('leave') }}">@csrf <button class="button quiet small">{{ $visitor->isGuest ? 'Leave and delete my uploads' : 'Sign out' }}</button></form>
            @endif
        </div>
    </header>
    <main class="wrap">
        @if (session('status')) <p class="status" role="status">{{ session('status') }}</p> @endif
        {{ $slot }}
    </main>
</body>
</html>
