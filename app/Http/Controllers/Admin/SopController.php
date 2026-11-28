<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentoTecnico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SopController extends Controller
{
    private const PREFIJO_ARCHIVADO = '[ARCHIVADO] ';

    public function index(Request $request): View
    {
        $query = DocumentoTecnico::with('administrador')->orderByDesc('fecha_actualizacion');

        if ($request->filled('buscar')) {
            $termino = trim((string) $request->input('buscar'));
            $query->where('titulo', 'like', "%{$termino}%");
        }

        if ($request->filled('categoria')) {
            $query->where('categoria', $request->input('categoria'));
        }

        $documentos = $query->get();

        $totalActivos = DocumentoTecnico::where('titulo', 'not like', self::PREFIJO_ARCHIVADO . '%')->count();
        $totalSop = DocumentoTecnico::where('categoria', 'SOP')
            ->where('titulo', 'not like', self::PREFIJO_ARCHIVADO . '%')
            ->count();
        $totalArchivados = DocumentoTecnico::where('titulo', 'like', self::PREFIJO_ARCHIVADO . '%')->count();

        return view('admin.sop.index', compact(
            'documentos',
            'totalActivos',
            'totalSop',
            'totalArchivados'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:230'],
            'categoria' => ['required', Rule::in(['SOP', 'Fabricantes', 'Garantías'])],
            'archivo_pdf' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'archivo_pdf.mimes' => 'El documento debe ser obligatoriamente un archivo PDF.',
            'archivo_pdf.max' => 'El archivo PDF no puede superar los 20 MB.',
        ]);

        $rutaPdf = $request->file('archivo_pdf')->store('sop', 'public');

        $doc = DocumentoTecnico::create([
            'titulo' => trim($datos['titulo']),
            'categoria' => $datos['categoria'],
            'ruta_pdf' => $rutaPdf,
            'fecha_actualizacion' => now(),
            'id_admin' => Auth::id(),
        ]);

        return redirect()
            ->route('admin.sop')
            ->with('success', "Manual «{$doc->titulo}» publicado correctamente en el repositorio técnico.");
    }

    public function update(Request $request, DocumentoTecnico $documento): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:230'],
            'categoria' => ['required', Rule::in(['SOP', 'Fabricantes', 'Garantías'])],
            'archivo_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'archivo_pdf.mimes' => 'El nuevo archivo debe estar en formato PDF.',
            'archivo_pdf.max' => 'El archivo PDF no puede superar los 20 MB.',
        ]);

        $estabaArchivado = str_starts_with($documento->titulo, self::PREFIJO_ARCHIVADO);
        $tituloLimpio = preg_replace('/^\[ARCHIVADO\]\s*/i', '', trim($datos['titulo']));
        $tituloFinal = $estabaArchivado ? self::PREFIJO_ARCHIVADO . $tituloLimpio : $tituloLimpio;

        $rutaPdf = $documento->ruta_pdf;
        if ($request->hasFile('archivo_pdf')) {
            if ($rutaPdf && Storage::disk('public')->exists($rutaPdf)) {
                Storage::disk('public')->delete($rutaPdf);
            }
            $rutaPdf = $request->file('archivo_pdf')->store('sop', 'public');
        }

        $documento->update([
            'titulo' => $tituloFinal,
            'categoria' => $datos['categoria'],
            'ruta_pdf' => $rutaPdf,
            'fecha_actualizacion' => now(),
            'id_admin' => Auth::id(),
        ]);

        return redirect()
            ->route('admin.sop')
            ->with('success', "Documento técnico actualizado correctamente.");
    }

    public function toggleArchivo(DocumentoTecnico $documento): RedirectResponse
    {
        $archivado = str_starts_with($documento->titulo, self::PREFIJO_ARCHIVADO);

        $nuevoTitulo = $archivado
            ? (string) preg_replace('/^\[ARCHIVADO\]\s*/i', '', $documento->titulo)
            : self::PREFIJO_ARCHIVADO . $documento->titulo;

        $documento->update([
            'titulo' => $nuevoTitulo,
            'fecha_actualizacion' => now(),
            'id_admin' => Auth::id(),
        ]);

        $estadoMsg = $archivado ? 'restaurado y visible para Taller' : 'archivado (oculto en Taller)';

        return redirect()
            ->route('admin.sop')
            ->with('success', "El documento fue {$estadoMsg}.");
    }
}
