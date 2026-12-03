<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NoCacheHeaders
{
    // Esto es lo que el método de laravel va a llamar cuando pase un reques por este middleware
    // $request es lo que el navegador pidió
    // $next es la función que, si la llamás, hace que el request siga su capino por la aplicación.
    public function handle(Request $request, Closure $next): Response
    {
        // deja que laravel procese el request normalmente y obtenga las respuesta.
        // En este punto Laravel ya renderizó la página.
        $response = $next($request);

        // agrega los headers a esa respuesta.
        /*
        - no-store → "no guardes esta página en ningún caché"
        - no-cache → "si la guardaste, siempre verificá con el servidor antes de usarla"
        - must-revalidate → "si está vieja, preguntá antes de mostrarla"
        */
        $response->headers->set('Cache-Control', 'no-store ,no-cache , must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
