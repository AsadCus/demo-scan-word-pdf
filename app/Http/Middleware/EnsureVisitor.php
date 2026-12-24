<?php

namespace App\Http\Middleware;

use App\Support\Visitor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $visitor = Visitor::from($request);

        if (! $visitor) {
            return redirect()->route('home');
        }

        $request->attributes->set('visitor', $visitor);

        return $next($request);
    }
}
