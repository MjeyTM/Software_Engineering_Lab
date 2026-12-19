<?php

namespace App\Http\Middleware;

use App\Support\Format;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectWebResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ([
            'q', 'national_id', 'phone', 'quantity', 'amount', 'price', 'systolic',
            'diastolic', 'pulse', 'temperature', 'oxygen',
        ] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => Format::digits($request->input($field))]);
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");

        return $response;
    }
}
