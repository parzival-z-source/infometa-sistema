<?php

use App\Http\Controllers\Admin\CatalogoController;
use App\Http\Controllers\Admin\CompraController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\TasaCambioController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Preventa\CatalogoPreventaController;
use App\Http\Controllers\Preventa\ClienteController;
use App\Http\Controllers\Preventa\CotizacionController;
use App\Http\Controllers\Preventa\OrdenMaestraController;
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
        Route::post('/catalogo', [CatalogoController::class, 'store'])->name('catalogo.store');
        Route::put('/catalogo/{producto}', [CatalogoController::class, 'update'])->name('catalogo.update');
        Route::patch('/catalogo/{producto}/estado', [CatalogoController::class, 'toggleEstado'])->name('catalogo.toggle-estado');
        Route::post('/catalogo/solicitar-ajuste', [CatalogoController::class, 'solicitarAjuste'])->name('catalogo.solicitar-ajuste');

        // Proveedores
        Route::get('/proveedores', [ProveedorController::class, 'index'])->name('proveedores.index');
        Route::post('/proveedores', [ProveedorController::class, 'store'])->name('proveedores.store');
        Route::put('/proveedores/{proveedor}', [ProveedorController::class, 'update'])->name('proveedores.update');

        // CU-11: Compras a Proveedores e Ingreso Físico de Mercadería
        Route::get('/compras', [CompraController::class, 'index'])->name('compras');
        Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
        Route::get('/compras/{compra}', [CompraController::class, 'show'])->name('compras.show');
        Route::post('/compras/{compra}/ingresos', [CompraController::class, 'registrarIngreso'])->name('compras.ingresos.store');

        // Placeholders de fases futuras
        Route::get('/rma', fn () => app(DashboardController::class)->placeholder('Garantías y RMA', 'Cuarentena y Proveedores'))->name('rma');
        Route::get('/autorizaciones', fn () => app(DashboardController::class)->placeholder('Autorizaciones Excepcionales', 'Control Interno'))->name('autorizaciones');
        Route::get('/auditoria', fn () => app(DashboardController::class)->placeholder('Reportes y Auditoría', 'Bitácora Inmutable'))->name('auditoria');
        Route::get('/sop', fn () => app(DashboardController::class)->placeholder('Manuales SOP', 'Documentación Técnica'))->name('sop');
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

        // Placeholders de fases futuras
        Route::get('/reparaciones', fn () => app(DashboardController::class)->placeholder('Recepción Servicio Técnico', 'Taller REP'))->name('reparaciones');
        Route::get('/presupuestos', fn () => app(DashboardController::class)->placeholder('Presupuestos REP', 'Aprobación Cliente'))->name('presupuestos');
        Route::get('/entregas', fn () => app(DashboardController::class)->placeholder('Entregas y Actas', 'CU-19'))->name('entregas');
    });

// =========================================================================
// MÓDULO CAJERO (RN-06)
// =========================================================================
Route::prefix('caja')
    ->name('caja.')
    ->middleware(['auth', 'role:Cajero'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'caja'])->name('dashboard');

        // Placeholders de fases futuras
        Route::get('/turno', fn () => app(DashboardController::class)->placeholder('Apertura y Turno de Caja', 'Tesorería'))->name('turno');
        Route::get('/cobros', fn () => app(DashboardController::class)->placeholder('Cobros y Comprobantes', 'Liquidación ACID'))->name('cobros');
        Route::get('/arqueo', fn () => app(DashboardController::class)->placeholder('Arqueo Diario', 'Cierre de Caja'))->name('arqueo');
    });

// =========================================================================
// MÓDULO TÉCNICO DE ENSAMBLAJE (RN-06)
// =========================================================================
Route::prefix('taller')
    ->name('taller.')
    ->middleware(['auth', 'role:Técnico de Ensamblaje'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'taller'])->name('dashboard');

        // Placeholders de fases futuras
        Route::get('/ensamblajes', fn () => app(DashboardController::class)->placeholder('Tablero Kanban Ensamblajes', 'Producción ORD'))->name('ensamblajes');
        Route::get('/reparaciones', fn () => app(DashboardController::class)->placeholder('Diagnóstico y Reparaciones (REP)', 'Servicio Técnico'))->name('reparaciones');
        Route::get('/sop', fn () => app(DashboardController::class)->placeholder('Manuales y Guías (SOP)', 'Documentación Técnica'))->name('sop');
    });
