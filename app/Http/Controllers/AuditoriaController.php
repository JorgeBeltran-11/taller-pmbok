<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaService;
use Illuminate\View\View;

class AuditoriaController extends Controller
{
    public function __invoke(AuditoriaService $auditoria): View
    {
        return view('auditoria.index', ['registros' => $auditoria->recientes()]);
    }
}
