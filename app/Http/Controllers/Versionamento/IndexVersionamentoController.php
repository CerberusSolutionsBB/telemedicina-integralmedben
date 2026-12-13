<?php

namespace App\Http\Controllers\Versionamento;

use App\Http\Controllers\Controller;
use App\Services\Versionamento\VersionamentoService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IndexVersionamentoController extends Controller
{
    public function __invoke(Request $request, VersionamentoService $versionamento): Response
    {
        $busca = $request->string('search')->trim()->toString() ?: null;
        $pagina = max(1, (int) $request->input('page', 1));

        return Inertia::render('Config/Versionamento/Index', [
            'versao' => config('app.version'),
            'repositorio' => config('services.github.repo'),
            'alteracoes' => $versionamento->alteracoes($pagina, $busca),
            'filters' => ['search' => $busca],
        ]);
    }
}
