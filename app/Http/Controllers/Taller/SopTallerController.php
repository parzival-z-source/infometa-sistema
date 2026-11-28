<?php

namespace App\Http\Controllers\Taller;

use App\Http\Controllers\Controller;
use App\Models\DocumentoTecnico;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SopTallerController extends Controller
{
    public function index(Request $request): View
    {
        $query = DocumentoTecnico::with('administrador')
            ->where('titulo', 'not like', '[ARCHIVADO]%')
            ->orderByDesc('fecha_actualizacion');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where('titulo', 'like', "%{$termino}%");
        }

        if ($request->filled('categoria')) {
            $query->where('categoria', $request->input('categoria'));
        }

        $documentos = $query->get();

        return view('taller.sop.index', compact('documentos'));
    }
}
