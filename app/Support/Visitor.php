<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Who is looking: the signed-in admin, or a guest trying the demo in this browser session.
 */
final readonly class Visitor
{
    private function __construct(public string $owner, public bool $isGuest) {}

    public static function from(Request $request): ?self
    {
        if ($user = $request->user()) {
            return new self('user:'.$user->getKey(), false);
        }

        $guest = $request->session()->get('guest_id');

        return $guest ? new self('guest:'.$guest, true) : null;
    }

    public static function startGuest(Request $request): void
    {
        $request->session()->regenerate();
        $request->session()->put('guest_id', (string) Str::uuid());
    }
}
