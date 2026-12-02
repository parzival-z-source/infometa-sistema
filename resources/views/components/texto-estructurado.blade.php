@props([
    'texto' => null,
    'compacto' => false,
    'vacio' => '—',
])

@php
    $raw = trim((string) ($texto ?? ''));
    $bloques = [];

    if ($raw !== '') {
        $norm = str_replace(["\r\n", "\r"], "\n", $raw);

        $etiquetas = [
            'Evaluaci[óo]n\s+t[ée]cnica(?:\s*\([^)\n]{1,80}\))?',
            'S[íi]ntomas\s+observados',
            'Pruebas\s+realizadas',
            'Diagn[óo]stico\s+y\s+recomendaci[óo]n',
            'Diagn[óo]stico\s+t[ée]cnico',
            'Diagn[óo]stico',
            'Conclusi[óo]n',
            'Trabajo\s+propuesto',
            'Tiempo\s+estimado',
            'Condiciones',
            'Falla\s+reportada',
            'Falla',
            'Descripci[óo]n\s+de\s+la\s+falla',
            'Descripci[óo]n',
            'Estado\s+f[íi]sico\s+y\s+accesorios',
            'Estado\s+f[íi]sico\s+inicial',
            'Estado\s+f[íi]sico',
            'Accesorios\s+recibidos',
            'Accesorios',
            'Actividades\s+realizadas',
            'Trabajo\s+realizado',
            'Programas\s+instalados',
            'Incidencias',
            'Observaciones\s+de\s+cierre',
            'Observaci[óo]n\s+del\s+cliente',
            'Observaciones',
            'Observaci[óo]n',
            'Nota\s+para\s+mostrador',
            'Nota\s+t[ée]cnica',
            'Motivo',
            'Justificaci[óo]n',
            'Decisi[óo]n\s+Admin',
            'Resoluci[óo]n',
            'Dictamen',
        ];
        $etiquetasRegex = implode('|', $etiquetas);

        // Separar campos unidos con "|" cuando preceden a una etiqueta conocida (ej. recepción)
        $norm = (string) preg_replace(
            '/\s*\|\s*(?=(?:' . $etiquetasRegex . ')\s*:)/iu',
            "\n",
            $norm
        );

        // Insertar salto de línea antes de etiquetas estructuradas pegadas en la misma línea
        $norm = (string) preg_replace(
            '/(?<!\n)[ \t]+(?=(?:' . $etiquetasRegex . ')\s*:)/iu',
            "\n",
            $norm
        );

        // Insertar salto de línea antes de notas entre corchetes pegadas (ej. [Envío a proveedor · ...])
        $norm = (string) preg_replace(
            '/(?<!\n)[ \t]+(?=\[[^\]\n]{4,80}\])/u',
            "\n",
            $norm
        );

        foreach (explode("\n", $norm) as $lineaRaw) {
            $linea = trim($lineaRaw);
            if ($linea === '') {
                continue;
            }

            if (preg_match('/^([^:\n]{2,60}):\s*(.*)$/u', $linea, $m)) {
                $etiqueta = trim($m[1]);
                $contenido = trim($m[2]);

                // Evitar falsos positivos en URLs o marcas de hora
                if (preg_match('/^https?$/i', $etiqueta) || preg_match('/^\d{1,2}$/', $etiqueta)) {
                    $bloques[] = ['tipo' => 'texto', 'texto' => $linea];
                } elseif ($contenido === '') {
                    $bloques[] = ['tipo' => 'encabezado', 'etiqueta' => $etiqueta];
                } else {
                    $bloques[] = [
                        'tipo' => 'par',
                        'etiqueta' => $etiqueta,
                        'contenido' => $contenido,
                    ];
                }
            } else {
                $bloques[] = ['tipo' => 'texto', 'texto' => $linea];
            }
        }
    }

    $baseStyle = $compacto
        ? 'display: flex; flex-direction: column; gap: 3px; font-size: 12px; line-height: 1.4;'
        : 'display: flex; flex-direction: column; gap: 6px; line-height: 1.5;';
    $baseClass = $compacto
        ? 'flex flex-col gap-0.5 text-xs leading-snug'
        : 'flex flex-col gap-1.5 text-sm leading-relaxed';
@endphp

@if (empty($bloques))
    @if ($vacio !== '')
        <span {{ $attributes }}>{{ $vacio }}</span>
    @endif
@else
    <div {{ $attributes->merge(['class' => $baseClass, 'style' => $baseStyle]) }}>
        @foreach ($bloques as $bloque)
            @if ($bloque['tipo'] === 'encabezado')
                <div style="font-weight: 700; color: #0F172A; margin-bottom: {{ $compacto ? '1px' : '2px' }};">
                    {{ $bloque['etiqueta'] }}:
                </div>
            @elseif ($bloque['tipo'] === 'par')
                <div>
                    <strong style="font-weight: 600; color: #0F172A;">{{ $bloque['etiqueta'] }}:</strong>
                    <span>{{ $bloque['contenido'] }}</span>
                </div>
            @else
                <div>{{ $bloque['texto'] }}</div>
            @endif
        @endforeach
    </div>
@endif
