<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests; // permite a tus controladores verificar de forma rápida si el usuario autenticado tiene permisos para ejecutar una acción

abstract class Controller
{
    use AuthorizesRequests;
}
