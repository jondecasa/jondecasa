<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class XssSanitization
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        
        $input = $request->all();
        array_walk_recursive($input, function(&$input) {
            $input = strip_tags($input);
        });

        // El cuerpo de las entradas viene del editor y es HTML. Solo lo guarda el
        // panel (rutas con sesión iniciada); en el resto de formularios se limpia.
        if ($request->is('posts', 'posts/*') && $request->has('contenido')) {
            $input['contenido'] = $request->input('contenido');
        }

        $request->merge($input);
        return $next($request);
    }
}
