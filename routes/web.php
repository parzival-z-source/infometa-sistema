<?php

use App\Http\Controllers\Admin\AuditoriaController;
use App\Http\Controllers\Admin\AutorizacionController;
use App\Http\Controllers\Admin\CatalogoController;
use App\Http\Controllers\Admin\CompraController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\RmaController;
use App\Http\Controllers\Admin\SopController;
use App\Http\Controllers\Admin\TasaCambioController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Caja\ArqueoCajaController;
use App\Http\Controllers\Caja\CobroCajaController;
use App\Http\Controllers\Caja\TurnoCajaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Preventa\CatalogoPreventaController;
use App\Http\Controllers\Preventa\ClienteController;
use App\Http\Controllers\Preventa\CotizacionController;
use App\Http\Controllers\Preventa\EntregaController;
use App\Http\Controllers\Preventa\OrdenMaestraController;
use App\Http\Controllers\Preventa\PresupuestoRepController;
use App\Http\Controllers\Preventa\RecepcionRepController;
use App\Http\Controllers\Taller\EnsamblajeController;
use App\Http\Controllers\Taller\ReparacionTallerController;
use App\Http\Controllers\Taller\SopTallerController;
use App\Http\Controllers\Taller\TallerMovilController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Redirección raíz hacia login o dashboard según rol
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->to(app(AuthController::class)->dashboardUrlPara(Auth::user()));
    }

    return redirect()->route('login');
});

// Autenticación
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// =========================================================================
// MÓDULO ADMINISTRADOR (RN-06)
// =========================================================================
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:Administrador'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/dashboard/exportar', [DashboardController::class, 'exportarAdmin'])->name('dashboard.exportar');

        // CU-13: Gestión de Usuarios y Roles
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'toggleEstado'])->name('usuarios.toggle-estado');

        // CU-14: Tasa de Cambio Diaria y Parámetros
        Route::get('/tasa-cambio', [TasaCambioController::class, 'index'])->name('tasa-cambio.index');
        Route::post('/tasa-cambio', [TasaCambioController::class, 'store'])->name('tasa-cambio.store');

        // CU-10: Gestión de Catálogo y Alertas de Stock
        Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo');
        Route::get('/catalogo/exportar', [CatalogoController::class, 'exportar'])->name('catalogo.exportar');
        Route::post('/catalogo', [CatalogoController::class, 'store'])->name('catalogo.store');
        Route::put('/catalogo/{producto}', [CatalogoController::class, 'update'])->name('catalogo.update');
        Route::patch('/catalogo/{producto}/estado', [CatalogoController::class, 'toggleEstado'])->name('catalogo.toggle-estado');
        Route::patch('/catalogo/{producto}/stock-minimo', [CatalogoController::class, 'actualizarStockMinimo'])->name('catalogo.stock-minimo');
        Route::post('/catalogo/solicitar-ajuste', [CatalogoController::class, 'solicitarAjuste'])->name('catalogo.solicitar-ajuste');
        Route::redirect('/productos', '/admin/catalogo')->name('productos.redirect');

        // Proveedores
        Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
        Route::post('/proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
        Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update'])->name('proveedores.update');

        // CU-11: Compras a Proveedores e Ingreso Físico de Mercadería
        Route::get('/compras', [CompraController::class, 'index'])->name('compras');
        Route::get('/compras/create', [CompraController::class, 'create'])->name('compras.create');
        Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
        Route::post('/compras/ingresos/{ingreso}/series', [CompraController::class, 'guardarSeries'])->name('compras.ingresos.series');
        Route::get('/compras/{compra}', [CompraController::class, 'show'])->name('compras.show');
        Route::post('/compras/{compra}/ingresos', [CompraController::class, 'registrarIngreso'])->name('compras.ingresos.store');

        // CU-12: Gestión de Cuarentena y Garantías RMA
        Route::get('/rma', [RmaController::class, 'index'])->name('rma');
        Route::get('/rma/exportar', [RmaController::class, 'exportar'])->name('rma.exportar');
        Route::get('/rma/trazabilidad', [RmaController::class, 'trazabilidad'])->name('rma.trazabilidad');
        Route::get('/rma/buscar-serie', [RmaController::class, 'buscarSerie'])->name('rma.buscar-serie');
        Route::get('/garantias/buscar-serie', [RmaController::class, 'buscarSerie'])->name('garantias.buscar-serie');
        Route::post('/rma', [RmaController::class, 'store'])->name('rma.store');
        Route::get('/rma/{rma}', [RmaController::class, 'show'])->name('rma.show');
        Route::get('/rma/{rma}/reporte-pdf', [RmaController::class, 'reportePdf'])->name('rma.reporte-pdf');
        Route::patch('/rma/{rma}/seguimiento', [RmaController::class, 'actualizarSeguimiento'])->name('rma.seguimiento');
        Route::post('/rma/{rma}/enviar-proveedor', [RmaController::class, 'enviarProveedor'])->name('rma.enviar-proveedor');
        Route::post('/rma/{rma}/dictamen', [RmaController::class, 'dictamen'])->name('rma.dictamen');
        Route::post('/rma/{rma}/registrar-respuesta', [RmaController::class, 'registrarRespuesta'])->name('rma.registrar-respuesta');
        Route::post('/rma/{rma}/solicitar-aut', [RmaController::class, 'solicitarAut'])->name('rma.solicitar-aut');
        Route::post('/rma/{rma}/solicitar-reemplazo', [RmaController::class, 'solicitarReemplazo'])->name('rma.solicitar-reemplazo');
        Route::post('/rma/{rma}/preparar-entrega', [RmaController::class, 'prepararEntrega'])->name('rma.preparar-entrega');
        Route::post('/rma/{rma}/reemplazo-aut/{autorizacion}', [RmaController::class, 'ejecutarReemplazoAut'])->name('rma.reemplazo-aut');
        Route::post('/rma/{rma}/cerrar', [RmaController::class, 'cerrar'])->name('rma.cerrar');

        // CU-21: Autorizaciones Administrativas Excepcionales
        Route::get('/autorizaciones', [AutorizacionController::class, 'index'])->name('autorizaciones');
        Route::post('/autorizaciones/{autorizacion}/resolver', [AutorizacionController::class, 'resolver'])->name('autorizaciones.resolver');

        // CU-20: Reportes Operativos y Bitácora de Auditoría Inmutable (Solo Lectura)
        Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria');
        Route::get('/auditoria/exportar-bitacora', [AuditoriaController::class, 'exportarBitacoraCsv'])->name('auditoria.exportar-bitacora');
        Route::get('/auditoria/exportar-pdf', [AuditoriaController::class, 'exportarBitacoraPdf'])->name('auditoria.exportar-pdf');
        Route::get('/auditoria/exportar-reporte', [AuditoriaController::class, 'exportarReporteCsv'])->name('auditoria.exportar-reporte');
        Route::get('/auditoria/{movimiento}', [AuditoriaController::class, 'show'])->whereNumber('movimiento')->name('auditoria.show');
        Route::redirect('/reportes', '/admin/auditoria')->name('reportes.redirect');

        // CU-15: Repositorio de Manuales y Guías Técnicas (SOP)
        Route::get('/sop', [SopController::class, 'index'])->name('sop');
        Route::post('/sop', [SopController::class, 'store'])->name('sop.store');
        Route::put('/sop/{documento}', [SopController::class, 'update'])->name('sop.update');
        Route::patch('/sop/{documento}/archivo', [SopController::class, 'toggleArchivo'])->name('sop.toggle-archivo');
    });

// =========================================================================
// MÓDULO ASESOR DE VENTAS (RN-06)
// =========================================================================
Route::prefix('preventa')
    ->name('preventa.')
    ->middleware(['auth', 'role:Asesor de Ventas'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'preventa'])->name('dashboard');

        // CU-17: Gestión de Clientes
        Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes');
        Route::get('/clientes/verificar-ci', [ClienteController::class, 'verificarCi'])->name('clientes.verificar-ci');
        Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
        Route::post('/clientes/rapido', [ClienteController::class, 'storeRapido'])->name('clientes.rapido');
        Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');

        // CU-01: Buscador Indexado de Catálogo y Sustitutos
        Route::get('/catalogo', [CatalogoPreventaController::class, 'index'])->name('catalogo');

        // CU-02: Cotizaciones y Armado de PC
        Route::get('/cotizaciones', [CotizacionController::class, 'index'])->name('cotizaciones');
        Route::get('/cotizaciones/crear', [CotizacionController::class, 'create'])->name('cotizaciones.create');
        Route::post('/cotizaciones', [CotizacionController::class, 'store'])->name('cotizaciones.store');
        Route::post('/cotizaciones/validar-compatibilidad', [CotizacionController::class, 'validarCompatibilidad'])->name('cotizaciones.validar-compatibilidad');
        Route::get('/cotizaciones/{cotizacion}', [CotizacionController::class, 'show'])->name('cotizaciones.show');
        Route::get('/cotizaciones/{cotizacion}/editar', [CotizacionController::class, 'edit'])->name('cotizaciones.edit');
        Route::put('/cotizaciones/{cotizacion}', [CotizacionController::class, 'update'])->name('cotizaciones.update');
        Route::post('/cotizaciones/{cotizacion}/confirmar', [CotizacionController::class, 'confirmarDirecto'])->name('cotizaciones.confirmar');
        Route::patch('/cotizaciones/{cotizacion}/anular', [CotizacionController::class, 'anular'])->name('cotizaciones.anular');

        // CU-03: Órdenes Maestras
        Route::get('/ordenes', [OrdenMaestraController::class, 'index'])->name('ordenes');
        Route::patch('/ordenes/{orden}/anular', [OrdenMaestraController::class, 'anular'])->name('ordenes.anular');

        // CU-18: Recepción de Equipos para Servicio Técnico
        Route::get('/reparaciones', [RecepcionRepController::class, 'index'])->name('reparaciones');
        Route::get('/reparaciones/crear', [RecepcionRepController::class, 'create'])->name('reparaciones.create');
        Route::post('/reparaciones', [RecepcionRepController::class, 'store'])->name('reparaciones.store');
        Route::get('/reparaciones/{reparacion}/comprobante', [RecepcionRepController::class, 'comprobante'])->name('reparaciones.comprobante');

        // CU-22: Autorización de Presupuestos de Reparación
        Route::get('/presupuestos', [PresupuestoRepController::class, 'index'])->name('presupuestos');
        Route::get('/presupuestos/{reparacion}', [PresupuestoRepController::class, 'show'])->name('presupuestos.show');
        Route::post('/presupuestos/{presupuesto}/aprobar', [PresupuestoRepController::class, 'aprobar'])->name('presupuestos.aprobar');
        Route::post('/presupuestos/{presupuesto}/rechazar', [PresupuestoRepController::class, 'rechazar'])->name('presupuestos.rechazar');

        // CU-19: Registro de Entregas y Actas de Recepción
        Route::get('/entregas', [EntregaController::class, 'index'])->name('entregas');
        Route::get('/entregas/acta/{entrega}', [EntregaController::class, 'acta'])->name('entregas.acta');
        Route::get('/entregas/ord/{orden}/movil', [EntregaController::class, 'movilOrden'])->name('entregas.ord.movil');
        Route::post('/entregas/ord/{orden}/series', [EntregaController::class, 'registrarSerieOrden'])->name('entregas.ord.series');
        Route::get('/entregas/{tipo}/{codigo}', [EntregaController::class, 'show'])->name('entregas.show');
        Route::post('/entregas/{tipo}/{codigo}', [EntregaController::class, 'confirmar'])->name('entregas.confirmar');
    });

// Alias compatible para verificación rápida de CI/NIT del Asesor de Ventas
Route::get('/asesor/clientes/verificar-ci', [ClienteController::class, 'verificarCi'])
    ->middleware(['auth', 'role:Asesor de Ventas'])
    ->name('asesor.clientes.verificar-ci');

// =========================================================================
// MÓDULO CAJERO (RN-06)
// =========================================================================
Route::prefix('caja')
    ->name('caja.')
    ->middleware(['auth', 'role:Cajero'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'caja'])->name('dashboard');

        // CU-16: Apertura y Turno de Caja
        Route::get('/turno', [TurnoCajaController::class, 'index'])->name('turno');
        Route::post('/turno/abrir', [TurnoCajaController::class, 'abrir'])->name('turno.abrir');

        // Comprobantes térmicos 80mm (RF-16.1)
        Route::get('/comprobantes/{cobro}', [CobroCajaController::class, 'comprobante'])->name('comprobantes.show');

        // CU-09: Arqueo Diario y Reporte de Cierre
        Route::get('/arqueo', [ArqueoCajaController::class, 'index'])->name('arqueo');
        Route::post('/arqueo/cerrar', [ArqueoCajaController::class, 'cerrar'])->name('arqueo.cerrar');
        Route::get('/arqueo/{sesion}/reporte', [ArqueoCajaController::class, 'reporte'])->name('arqueo.reporte');

        // CU-07 + CU-08: Cobros protegidos por bloqueo de turno abierto (RF-16.2)
        Route::middleware('caja.abierta')->group(function (): void {
            Route::get('/cobros', [CobroCajaController::class, 'index'])->name('cobros');
            Route::get('/cobros/ord/{orden}', [CobroCajaController::class, 'posOrden'])->name('cobros.pos-orden');
            Route::post('/cobros/ord/{orden}', [CobroCajaController::class, 'cobrarOrden'])->name('cobros.cobrar-orden');
            Route::patch('/cobros/ord/{orden}/anular', [CobroCajaController::class, 'anularOrden'])->name('cobros.anular-orden');

            Route::get('/cobros/rep/{reparacion}', [CobroCajaController::class, 'posReparacion'])->name('cobros.pos-rep');
            Route::post('/cobros/rep/{reparacion}', [CobroCajaController::class, 'cobrarReparacion'])->name('cobros.cobrar-rep');

            Route::post('/cobros/solicitar-reembolso', [CobroCajaController::class, 'solicitarReembolso'])->name('cobros.solicitar-reembolso');
            Route::post('/cobros/reembolsos/{autorizacion}/ejecutar', [CobroCajaController::class, 'ejecutarReembolso'])->name('cobros.ejecutar-reembolso');
        });
    });

// =========================================================================
// MÓDULO TÉCNICO DE ENSAMBLAJE (RN-06)
// =========================================================================
// Handoff móvil público con firma temporal (5 min) para auto-autenticación por QR
Route::get('/taller/movil/handoff', [TallerMovilController::class, 'handoff'])
    ->middleware('signed')
    ->name('taller.movil.handoff');

Route::prefix('taller')
    ->name('taller.')
    ->middleware(['auth', 'role:Técnico de Ensamblaje'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'taller'])->name('dashboard');

        // Interfaz móvil dedicada del Técnico
        Route::get('/movil/ordenes', [TallerMovilController::class, 'index'])->name('movil.index');
        Route::get('/movil/ajustes', [TallerMovilController::class, 'ajustes'])->name('movil.ajustes');

        // CU-04 + CU-05: Tablero Kanban de Ensamblajes y Handoff Móvil QR
        Route::get('/ensamblajes', [EnsamblajeController::class, 'index'])->name('ensamblajes');
        Route::get('/ensamblajes/{orden}', [EnsamblajeController::class, 'show'])->name('ensamblajes.show');
        Route::post('/ensamblajes/{orden}/iniciar', [EnsamblajeController::class, 'iniciar'])->name('ensamblajes.iniciar');
        Route::get('/ensamblajes/{orden}/movil', [EnsamblajeController::class, 'movil'])->name('ensamblajes.movil');
        Route::post('/ensamblajes/{orden}/series', [EnsamblajeController::class, 'registrarSerie'])->name('ensamblajes.series.store');
        Route::post('/ensamblajes/{orden}/foto-trabajo', [EnsamblajeController::class, 'subirFotoTrabajo'])->name('ensamblajes.foto-trabajo.store');
        Route::put('/ensamblajes/{orden}/fase', [EnsamblajeController::class, 'actualizarFase'])->name('ensamblajes.fase.update');
        Route::post('/ensamblajes/{orden}/finalizar', [EnsamblajeController::class, 'finalizar'])->name('ensamblajes.finalizar');

        // CU-06: Servicio Técnico, Diagnóstico y Reparaciones (REP)
        Route::get('/reparaciones', [ReparacionTallerController::class, 'index'])->name('reparaciones');
        Route::get('/reparaciones/{reparacion}', [ReparacionTallerController::class, 'show'])->name('reparaciones.show');
        Route::get('/reparaciones/{reparacion}/movil', [ReparacionTallerController::class, 'movil'])->name('reparaciones.movil');
        Route::post('/reparaciones/{reparacion}/aceptar', [ReparacionTallerController::class, 'aceptar'])->name('reparaciones.aceptar');
        Route::post('/reparaciones/{reparacion}/escalar-rma', [ReparacionTallerController::class, 'escalarRma'])->name('reparaciones.escalar-rma');
        Route::post('/reparaciones/{reparacion}/presupuesto', [ReparacionTallerController::class, 'emitirPresupuesto'])->name('reparaciones.presupuesto');
        Route::post('/reparaciones/{reparacion}/sin-cargo', [ReparacionTallerController::class, 'registrarSinCargo'])->name('reparaciones.sin-cargo');
        Route::post('/reparaciones/{reparacion}/reanudar-sin-cargo', [ReparacionTallerController::class, 'reanudarSinCargo'])->name('reparaciones.reanudar-sin-cargo');
        Route::post('/reparaciones/{reparacion}/preparar-devolucion', [ReparacionTallerController::class, 'prepararDevolucion'])->name('reparaciones.preparar-devolucion');
        Route::post('/reparaciones/{reparacion}/repuestos/{detalle}/serie', [ReparacionTallerController::class, 'asignarSerie'])->name('reparaciones.repuestos.serie');
        Route::post('/reparaciones/{reparacion}/foto-trabajo', [ReparacionTallerController::class, 'subirFoto'])->name('reparaciones.foto-trabajo');
        Route::put('/reparaciones/{reparacion}/avance', [ReparacionTallerController::class, 'guardarAvance'])->name('reparaciones.avance');
        Route::post('/reparaciones/{reparacion}/pasar-calidad', [ReparacionTallerController::class, 'pasarAControlCalidad'])->name('reparaciones.pasar-calidad');
        Route::post('/reparaciones/{reparacion}/devolver-reparacion', [ReparacionTallerController::class, 'devolverAReparacion'])->name('reparaciones.devolver-reparacion');
        Route::post('/reparaciones/{reparacion}/finalizar', [ReparacionTallerController::class, 'finalizar'])->name('reparaciones.finalizar');

        // CU-15: Manuales y Guías Técnicas (SOP) en solo lectura
        Route::get('/sop', [SopTallerController::class, 'index'])->name('sop');
    });
