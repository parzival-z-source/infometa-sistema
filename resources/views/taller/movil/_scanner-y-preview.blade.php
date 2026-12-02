<style>
    /* === BOTTOM SHEET ESCÁNER S/N === */
    .mscan-backdrop {
        position: fixed;
        inset: 0;
        background-color: rgba(15, 23, 42, 0.56);
        display: none;
        align-items: flex-end;
        justify-content: center;
        z-index: 80;
    }

    .mscan-backdrop.open {
        display: flex;
    }

    .mscan-sheet {
        width: 100%;
        max-width: 480px;
        background-color: #FDFDFE;
        border-top-left-radius: 32px;
        border-top-right-radius: 32px;
        box-shadow: 0 -12px 36px rgba(15, 23, 42, 0.2);
        padding: 12px 22px 26px 22px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
    }

    .mscan-handle {
        width: 36px;
        height: 4px;
        border-radius: 9999px;
        background-color: #CBD5E1;
    }

    .mscan-visor {
        width: 100%;
        height: 180px;
        border-radius: 20px;
        background: radial-gradient(circle at center, #242D38 0%, #171D25 100%);
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .mscan-video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: none;
    }

    .mscan-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 18px;
        pointer-events: none;
    }

    .mscan-frame {
        width: 82%;
        height: 92px;
        border: 2px solid rgba(255, 255, 255, 0.55);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 12px;
    }

    .mscan-laser {
        width: 100%;
        height: 2px;
        background-color: #FF414D;
        box-shadow: 0 0 10px rgba(255, 65, 77, 0.85);
    }

    /* === MODAL VISTA PREVIA DE FOTO (WEBP) === */
    .mprev-backdrop {
        position: fixed;
        inset: 0;
        background-color: rgba(15, 23, 42, 0.58);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 18px;
        z-index: 85;
    }

    .mprev-backdrop.open {
        display: flex;
    }

    .mprev-card {
        width: 100%;
        max-width: 390px;
        background-color: #FFFFFF;
        border-radius: 24px;
        padding: 20px;
        box-shadow: 0 20px 50px rgba(15, 23, 42, 0.28);
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .mprev-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .mprev-close {
        width: 32px;
        height: 32px;
        border-radius: 9999px;
        border: none;
        background-color: #F5F7FA;
        color: #475569;
        font-size: 18px;
        line-height: 1;
        cursor: pointer;
        flex-shrink: 0;
    }
</style>

{{-- BOTTOM SHEET: ESCANEAR NÚMERO DE SERIE --}}
<div id="sheetEscanerSn" class="mscan-backdrop" onclick="if (event.target === this) cerrarEscanerSn()">
    <div class="mscan-sheet" role="dialog" aria-modal="true" aria-labelledby="mscanTitle">
        <div class="mscan-handle" aria-hidden="true"></div>

        <h2 id="mscanTitle" style="font-size: 22px; font-weight: 700; color: #171C25; margin: 2px 0 0 0; text-align: center;">
            Escanear Número de Serie
        </h2>

        <div class="mscan-visor">
            <video id="mscanVideo" class="mscan-video" playsinline muted></video>
            <div class="mscan-overlay">
                <div class="mscan-frame">
                    <div class="mscan-laser"></div>
                </div>
                <span id="mscanCamStatus" style="margin-top: 10px; font-size: 11px; color: #E2E8F0; text-align: center; background: rgba(15, 23, 42, 0.55); padding: 3px 9px; border-radius: 9999px;">
                    Iniciando cámara...
                </span>
            </div>
        </div>

        <div style="text-align: center;">
            <div style="font-size: 13.5px; font-weight: 600; color: #171C25;">
                Apunta la cámara al código de barras del componente
            </div>
            <div id="mscanCompInfo" style="font-size: 12px; color: #667384; margin-top: 3px;">—</div>
        </div>

        <button
            type="button"
            id="mscanBtnManual"
            style="width: 100%; height: 52px; border-radius: 16px; background: #F8F9FB; border: 1px solid #DCE0E6; color: #171C25; font-family: inherit; font-size: 15px; font-weight: 600; cursor: pointer;"
        >
            Ingresar código manualmente
        </button>

        <p style="font-size: 10.5px; color: #9AA3AF; text-align: center; margin: 0; line-height: 1.4;">
            El sistema validará que el S/N corresponda al componente y no pertenezca a otra orden.
        </p>
    </div>
</div>

{{-- MODAL: VISTA PREVIA DE FOTO (WEBP) --}}
<div id="modalPreviewFoto" class="mprev-backdrop" onclick="if (event.target === this) cerrarPreviewFoto()">
    <div class="mprev-card" role="dialog" aria-modal="true" aria-labelledby="mprevTitle">
        <div class="mprev-head">
            <h2 id="mprevTitle" style="font-size: 16px; font-weight: 700; color: #17212F; margin: 0;">Foto de etiqueta S/N</h2>
            <button type="button" class="mprev-close" onclick="cerrarPreviewFoto()" aria-label="Cerrar">×</button>
        </div>

        <img
            id="mprevImg"
            src=""
            alt="Vista previa de fotografía"
            style="width: 100%; max-height: 300px; object-fit: cover; border-radius: 12px; border: 1px solid #E2E7ED; background: #F8FAFC;"
        />

        <div style="display: flex; flex-direction: column; gap: 3px;">
            <div id="mprevPeso" style="font-size: 12px; font-weight: 700; color: #168552;">— KB · WebP (&lt; 500 KB)</div>
            <div id="mprevDesc" style="font-size: 12.5px; color: #667384; line-height: 1.4;">—</div>
        </div>

        <div id="mprevAvisoInmutable" style="display: none; padding: 10px 12px; border-radius: 10px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E40AF; font-size: 12px; font-weight: 600; line-height: 1.45;"></div>

        <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 4px;">
            <button
                type="button"
                id="mprevBtnEliminar"
                style="width: 100%; height: 46px; border-radius: 12px; background: #FFF8F8; border: 1px solid #F0CECE; color: #C63636; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer;"
            >
                Eliminar foto
            </button>
            <button
                type="button"
                onclick="cerrarPreviewFoto()"
                style="width: 100%; height: 46px; border-radius: 12px; background: #2164DB; border: none; color: #FFFFFF; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer;"
            >
                Guardar y Continuar
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        let targetInputEl = null;
        let mediaStream = null;
        let scanLoopActive = false;
        let previewOnDelete = null;

        function detenerCamara() {
            scanLoopActive = false;
            if (mediaStream) {
                mediaStream.getTracks().forEach(function (t) { t.stop(); });
                mediaStream = null;
            }
            const video = document.getElementById('mscanVideo');
            if (video) {
                video.srcObject = null;
                video.style.display = 'none';
            }
        }

        window.cerrarEscanerSn = function () {
            detenerCamara();
            document.getElementById('sheetEscanerSn').classList.remove('open');
        };

        window.abrirEscanerSn = function (inputId, compNombre, compSku) {
            targetInputEl = document.getElementById(inputId);
            document.getElementById('mscanCompInfo').textContent = (compNombre || 'Componente') + (compSku ? (' · ' + compSku) : '');
            const statusEl = document.getElementById('mscanCamStatus');
            const video = document.getElementById('mscanVideo');
            statusEl.textContent = 'Iniciando cámara...';

            document.getElementById('sheetEscanerSn').classList.add('open');

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                statusEl.textContent = 'Cámara no disponible sin HTTPS · Usa ingreso manual';
                return;
            }

            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                .then(function (stream) {
                    mediaStream = stream;
                    video.srcObject = stream;
                    video.style.display = 'block';
                    return video.play();
                })
                .then(function () {
                    if ('BarcodeDetector' in window) {
                        statusEl.textContent = 'Escaneando código de barras...';
                        const detector = new window.BarcodeDetector({
                            formats: ['code_128', 'code_39', 'ean_13', 'ean_8', 'qr_code', 'data_matrix']
                        });
                        scanLoopActive = true;
                        function tick() {
                            if (!scanLoopActive) return;
                            detector.detect(video).then(function (codes) {
                                if (codes && codes.length > 0 && codes[0].rawValue) {
                                    const codeVal = String(codes[0].rawValue).trim();
                                    if (targetInputEl) {
                                        targetInputEl.value = codeVal;
                                        targetInputEl.dispatchEvent(new Event('input', { bubbles: true }));
                                    }
                                    window.cerrarEscanerSn();
                                    return;
                                }
                                if (scanLoopActive) requestAnimationFrame(tick);
                            }).catch(function () {
                                if (scanLoopActive) requestAnimationFrame(tick);
                            });
                        }
                        requestAnimationFrame(tick);
                    } else {
                        statusEl.textContent = 'Cámara activa · Lector automático no soportado, ingresa manualmente';
                    }
                })
                .catch(function () {
                    statusEl.textContent = 'Sin permiso de cámara o sin HTTPS · Usa ingreso manual';
                });
        };

        document.getElementById('mscanBtnManual')?.addEventListener('click', function () {
            window.cerrarEscanerSn();
            if (targetInputEl) {
                targetInputEl.focus();
            }
        });

        /* Vista previa de foto WebP */
        window.abrirPreviewFoto = function (data, onDeleteCb) {
            previewOnDelete = typeof onDeleteCb === 'function' ? onDeleteCb : null;
            document.getElementById('mprevTitle').textContent = data.titulo || 'Foto de etiqueta S/N';
            document.getElementById('mprevImg').src = data.url || '';
            document.getElementById('mprevPeso').textContent = (data.peso_kb ? (data.peso_kb + ' KB') : 'WebP') + ' · WebP (< 500 KB)';
            document.getElementById('mprevDesc').textContent = data.descripcion || '';

            const avisoInm = document.getElementById('mprevAvisoInmutable');
            if (avisoInm) {
                avisoInm.style.display = 'none';
                avisoInm.textContent = '';
            }

            const btnDel = document.getElementById('mprevBtnEliminar');
            btnDel.style.display = data.permite_eliminar === false ? 'none' : 'block';

            document.getElementById('modalPreviewFoto').classList.add('open');
        };

        window.cerrarPreviewFoto = function () {
            document.getElementById('modalPreviewFoto').classList.remove('open');
        };

        document.getElementById('mprevBtnEliminar')?.addEventListener('click', function () {
            if (previewOnDelete) {
                previewOnDelete();
                window.cerrarPreviewFoto();
            } else {
                const avisoInm = document.getElementById('mprevAvisoInmutable');
                if (avisoInm) {
                    avisoInm.textContent = 'Las fotografías de trazabilidad registradas son inmutables. Para corregir una etiqueta, registra una nueva captura desde estación.';
                    avisoInm.style.display = 'block';
                }
            }
        });
    })();
</script>
