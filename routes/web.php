<?php

use App\Http\Controllers\Admin\BitacoraController;
use App\Http\Controllers\Admin\CategoriaController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\ClienteController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\CorreoController;
use App\Http\Controllers\Admin\CotizacionController;
use App\Http\Controllers\Admin\CuentaClienteController;
use App\Http\Controllers\Admin\CuentaController;
use App\Http\Controllers\Admin\DireccionController;
use App\Http\Controllers\Admin\ElementoController;
use App\Http\Controllers\Admin\EstadisticaController;
use App\Http\Controllers\Admin\FacturacionController;
use App\Http\Controllers\Admin\FacturaLibreController;
use App\Http\Controllers\Admin\InicioController;
use App\Http\Controllers\Admin\LicenciaController;
use App\Http\Controllers\Admin\ManualController;
use App\Http\Controllers\Admin\MensajeController;
use App\Http\Controllers\Admin\PaginaController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Admin\SeccionController;
use App\Http\Controllers\Admin\ServicioController;
use App\Http\Controllers\Admin\SistemaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\VentaController;
use App\Http\Controllers\Api\LicenciaNexusController;
use App\Http\Controllers\AvisoPayPalController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\Cuenta\AccesoController;
use App\Http\Controllers\Cuenta\PagoController;
use App\Http\Controllers\Cuenta\PortalController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SitioController;
use Illuminate\Support\Facades\Route;

// Verificación pública de comprobante mediante QR
Route::get('validar/comprobante/{token}', [ComprobanteController::class, 'verificar'])->name('comprobantes.verificar');
Route::get('validar/factura/{token}', [FacturaLibreController::class, 'verificar'])->name('comprobantes.documento.verificar');

// Sitio público.
// «visita»: contador de visitas propio (App\Services\Visitas).
Route::get('/', [SitioController::class, 'inicio'])->middleware('visita')->name('inicio');
Route::get('sistemas/{sistema:slug}', [SitioController::class, 'sistema'])->middleware('visita')->name('sistema');
Route::post('sistemas/{sistema:slug}/demo-acceso', [SitioController::class, 'solicitarDemoInmediato'])->middleware('throttle:4,10')->name('sistema.demo-acceso');
Route::get('manuales/{manual:slug}', [SitioController::class, 'manual'])->middleware('visita')->name('manual');
Route::post('contacto', [SitioController::class, 'contacto'])->middleware('throttle:8,10')->name('contacto');

// Para buscadores (se arman solos con lo publicado).
Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');

// Avisos de PayPal (webhook): sin CSRF (bootstrap/app.php); el estado se vuelve a pedir a PayPal.
Route::post('paypal/aviso', AvisoPayPalController::class)->middleware('throttle:120,1')->name('paypal.aviso');

// Cada instalación de Nexus ERP consulta aquí su licencia (token Bearer; respuesta firmada). Ver LicenciaNexusController.
Route::post('api/nexus/licencia', LicenciaNexusController::class)->middleware('throttle:60,1')->name('api.nexus.licencia');

// Chat en vivo del visitante (widget). Se identifica con una cookie; ver ChatController.
Route::prefix('chat')->name('chat.')->group(function () {
    Route::get('estado', [ChatController::class, 'estado'])->middleware('throttle:60,1')->name('estado');
    Route::post('iniciar', [ChatController::class, 'iniciar'])->middleware('throttle:5,10')->name('iniciar');
    Route::get('mensajes', [ChatController::class, 'mensajes'])->middleware('throttle:120,1')->name('mensajes');
    Route::post('mensajes', [ChatController::class, 'enviar'])->middleware('throttle:30,1')->name('enviar');
    Route::post('auth', [ChatController::class, 'autorizar'])->middleware('throttle:60,1')->name('auth');
    Route::post('leer', [ChatController::class, 'leer'])->middleware('throttle:120,1')->name('leer');
    Route::post('copia', [ChatController::class, 'copia'])->middleware('throttle:3,10')->name('copia');
    Route::post('salir', [ChatController::class, 'salir'])->middleware('throttle:20,1')->name('salir');
});

// Portal de clientes «Mi cuenta» (guard «cliente», separado del panel).
Route::prefix('mi-cuenta')->name('cuenta.')->middleware('sin-cache')->group(function () {
    Route::middleware('guest:cliente')->group(function () {
        Route::get('entrar', [AccesoController::class, 'entrar'])->name('entrar');
        Route::post('entrar', [AccesoController::class, 'login'])->middleware('throttle:20,1')->name('login');
        Route::post('enlace', [AccesoController::class, 'pedirEnlace'])->middleware('throttle:4,10')->name('enlace');
        Route::get('acceso/{token}', [AccesoController::class, 'acceso'])->where('token', '[A-Za-z0-9]{64}')->name('acceso');
        Route::post('acceso/{token}', [AccesoController::class, 'usarAcceso'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:10,1')->name('acceso.usar');
        Route::get('registro', [AccesoController::class, 'registro'])->name('registro');
        Route::post('registro', [AccesoController::class, 'registrar'])->middleware('throttle:4,10')->name('registrar');
        Route::get('invitacion/{token}', [AccesoController::class, 'invitacion'])->where('token', '[A-Za-z0-9]{64}')->name('invitacion');
        Route::post('invitacion/{token}', [AccesoController::class, 'aceptarInvitacion'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:10,1')->name('invitacion.aceptar');
    });
    Route::get('verificar/{cuenta}/{hash}', [AccesoController::class, 'verificar'])->middleware(['signed', 'throttle:10,1'])->name('verificar');

    Route::middleware('auth:cliente')->group(function () {
        Route::post('salir', [AccesoController::class, 'salir'])->name('salir');
        Route::get('confirma-tu-correo', [AccesoController::class, 'pendiente'])->name('pendiente');
        Route::post('confirma-tu-correo', [AccesoController::class, 'reenviar'])->middleware('throttle:3,10')->name('reenviar');

        Route::middleware('cuenta.verificada')->group(function () {
            Route::get('/', [PortalController::class, 'inicio'])->name('inicio');
            Route::get('sistemas', [PortalController::class, 'sistemas'])->name('sistemas');
            Route::get('solicitudes', [PortalController::class, 'solicitudes'])->name('solicitudes');
            Route::get('conversaciones', [PortalController::class, 'conversaciones'])->name('conversaciones');
            Route::post('conversaciones', [PortalController::class, 'nueva'])->middleware('throttle:5,10')->name('conversaciones.nueva');
            Route::get('conversaciones/{conversacion}', [PortalController::class, 'conversacion'])->name('conversacion');
            Route::get('conversaciones/{conversacion}/mensajes', [PortalController::class, 'mensajes'])->middleware('throttle:120,1')->name('conversacion.mensajes');
            Route::post('conversaciones/{conversacion}/mensajes', [PortalController::class, 'responder'])->middleware('throttle:30,1')->name('conversacion.responder');
            Route::get('manuales', [PortalController::class, 'manualesVista'])->name('manuales');
            Route::get('perfil', [PortalController::class, 'perfil'])->name('perfil');
            Route::put('perfil', [PortalController::class, 'actualizarPerfil'])->name('perfil.actualizar');
            Route::put('clave', [PortalController::class, 'cambiarClave'])->middleware('throttle:6,1')->name('clave');

            // Compras con PayPal: resumen → PayPal → vuelve aquí (App\Services\Pagos).
            Route::get('comprar/{precio}', [PagoController::class, 'confirmar'])->name('comprar');
            Route::post('comprar/{precio}', [PagoController::class, 'comprar'])->middleware('throttle:10,10')->name('comprar.pagar');
            Route::post('comprar/{precio}/iniciar', [PagoController::class, 'iniciar'])->middleware('throttle:10,10')->name('comprar.iniciar');
            Route::get('pagos', [PagoController::class, 'index'])->name('pagos');
            Route::get('pagos/{pago}/imprimir', [ComprobanteController::class, 'imprimir'])->name('pagos.cliente.imprimir');
            Route::get('pagos/{pago}/descargar-pdf', [ComprobanteController::class, 'descargarPdf'])->name('pagos.cliente.descargar-pdf');
            Route::get('pagos/suscripcion', [PagoController::class, 'volverSuscripcion'])->middleware('throttle:20,1')->name('pagos.suscripcion');
            Route::get('pagos/orden', [PagoController::class, 'volverOrden'])->middleware('throttle:20,1')->name('pagos.orden');
            Route::get('pagos/cancelado', [PagoController::class, 'cancelado'])->name('pagos.cancelado');
            Route::post('pagos/suscripciones/{suscripcion}/cancelar', [PagoController::class, 'cancelar'])->middleware('throttle:6,1')->name('pagos.cancelar');
        });
    });
});

// Panel de administración.
// «auth:web» explícito: una sesión de cliente («cliente») nunca abre el panel.
Route::middleware(['auth:web', 'sin-cache'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', InicioController::class)->name('inicio');
    Route::get('estadisticas', EstadisticaController::class)->name('estadisticas');
    Route::get('bitacora', [BitacoraController::class, 'index'])->name('bitacora.index');
    Route::get('bitacora/exportar', [BitacoraController::class, 'exportar'])->name('bitacora.exportar');

    Route::get('sistema/configuracion', [ConfiguracionController::class, 'edit'])->name('sitio.edit');
    Route::put('sistema/configuracion', [ConfiguracionController::class, 'update'])->name('sitio.update');

    Route::resource('sistemas', SistemaController::class)->except('show')->parameters(['sistemas' => 'sistema']);
    Route::post('sistemas/{sistema}/imagenes', [SistemaController::class, 'subirImagenes'])->name('sistemas.imagenes.store');
    Route::put('sistemas/{sistema}/imagenes/{imagen}', [SistemaController::class, 'actualizarImagen'])->name('sistemas.imagenes.update');
    Route::delete('sistemas/{sistema}/imagenes/{imagen}', [SistemaController::class, 'borrarImagen'])->name('sistemas.imagenes.destroy');
    Route::post('sistemas/{sistema}/usuarios-demo', [SistemaController::class, 'guardarUsuarioDemo'])->name('sistemas.usuarios-demo.store');
    Route::put('sistemas/{sistema}/usuarios-demo/{usuarioDemo}', [SistemaController::class, 'actualizarUsuarioDemo'])->name('sistemas.usuarios-demo.update');
    Route::delete('sistemas/{sistema}/usuarios-demo/{usuarioDemo}', [SistemaController::class, 'borrarUsuarioDemo'])->name('sistemas.usuarios-demo.destroy');

    // Páginas del sitio y sus secciones (bloques) y elementos.
    Route::resource('paginas', PaginaController::class)->except('show')->parameters(['paginas' => 'pagina']);
    Route::post('paginas/{pagina}/mover/{direccion}', [PaginaController::class, 'mover'])->whereIn('direccion', ['arriba', 'abajo'])->name('paginas.mover');
    Route::post('paginas/{pagina}/secciones', [SeccionController::class, 'store'])->name('secciones.store');
    Route::get('secciones/{seccion}', [SeccionController::class, 'edit'])->name('secciones.edit');
    Route::put('secciones/{seccion}', [SeccionController::class, 'update'])->name('secciones.update');
    Route::delete('secciones/{seccion}', [SeccionController::class, 'destroy'])->name('secciones.destroy');
    Route::post('secciones/{seccion}/mover/{direccion}', [SeccionController::class, 'mover'])->whereIn('direccion', ['arriba', 'abajo'])->name('secciones.mover');
    Route::post('secciones/{seccion}/alternar', [SeccionController::class, 'alternar'])->name('secciones.alternar');
    Route::post('secciones/{seccion}/elementos', [ElementoController::class, 'store'])->name('elementos.store');
    Route::put('elementos/{elemento}', [ElementoController::class, 'update'])->name('elementos.update');
    Route::delete('elementos/{elemento}', [ElementoController::class, 'destroy'])->name('elementos.destroy');
    Route::post('elementos/{elemento}/mover/{direccion}', [ElementoController::class, 'mover'])->whereIn('direccion', ['arriba', 'abajo'])->name('elementos.mover');

    Route::resource('categorias', CategoriaController::class)->only(['store', 'update', 'destroy'])->parameters(['categorias' => 'categoria']);
    Route::resource('manuales', ManualController::class)->except('show')->parameters(['manuales' => 'manual']);
    Route::get('mensajes/exportar', [MensajeController::class, 'exportar'])->name('mensajes.exportar');
    Route::post('mensajes/{mensaje}/credenciales', [MensajeController::class, 'credenciales'])->middleware('throttle:20,1')->name('mensajes.credenciales');

    // Módulo de Facturas y Comprobantes
    Route::get('facturacion', [FacturacionController::class, 'index'])->name('facturacion.index');
    Route::post('facturacion/configuracion', [FacturacionController::class, 'guardarConfiguracion'])->name('facturacion.configuracion');

    // Módulo independiente: Emitir Factura Manual / Venta Libre
    Route::get('facturas', [FacturaLibreController::class, 'index'])->name('facturas.index');
    Route::get('facturas/nueva', [FacturaLibreController::class, 'create'])->name('facturas.create');
    Route::get('facturas/consultar-nit', [FacturaLibreController::class, 'consultarNit'])->name('facturas.consultar-nit');
    Route::post('facturas', [FacturaLibreController::class, 'store'])->name('facturas.store');
    Route::get('facturas/{documento}', [FacturaLibreController::class, 'show'])->name('facturas.show');
    Route::post('facturas/{documento}/certificar-sat', [FacturaLibreController::class, 'certificarSat'])->name('facturas.certificar-sat');
    Route::post('facturas/{documento}/anular', [FacturaLibreController::class, 'anular'])->middleware('throttle:10,1')->name('facturas.anular');
    Route::post('facturas/{documento}/notas', [FacturaLibreController::class, 'emitirNota'])->middleware('throttle:10,1')->name('facturas.notas');
    Route::get('facturas/{documento}/xml/{cual}', [FacturaLibreController::class, 'xml'])->whereIn('cual', ['generado', 'firmado', 'certificado', 'anulacion'])->name('facturas.xml');
    Route::get('facturas/{documento}/imprimir', [FacturaLibreController::class, 'imprimir'])->name('facturas.documento.imprimir');
    Route::get('facturas/{documento}/descargar-pdf', [FacturaLibreController::class, 'descargarPdf'])->name('facturas.documento.descargar-pdf');

    // Ventas con PayPal: productos y precios, suscripciones, pagos y conexión.
    Route::resource('productos', ProductoController::class)->except('show')->parameters(['productos' => 'producto']);
    Route::resource('cotizaciones', CotizacionController::class)->parameters(['cotizaciones' => 'cotizacion']);
    Route::get('cotizaciones/{cotizacion}/preview', [CotizacionController::class, 'preview'])->name('cotizaciones.preview');
    Route::get('cotizaciones/{cotizacion}/descargar', [CotizacionController::class, 'descargarPdf'])->name('cotizaciones.descargar');
    Route::post('cotizaciones/{cotizacion}/enviar', [CotizacionController::class, 'enviarCorreo'])->name('cotizaciones.enviar');
    Route::get('ventas', [VentaController::class, 'index'])->name('ventas.index');
    Route::get('ventas/exportar', [VentaController::class, 'exportar'])->name('ventas.exportar');
    Route::get('pagos/{pago}/imprimir', [ComprobanteController::class, 'imprimir'])->name('pagos.imprimir');
    Route::get('pagos/{pago}/descargar-pdf', [ComprobanteController::class, 'descargarPdf'])->name('pagos.descargar-pdf');
    Route::post('ventas/paypal', [VentaController::class, 'guardar'])->name('ventas.paypal');
    Route::post('ventas/paypal/probar', [VentaController::class, 'probar'])->middleware('throttle:10,1')->name('ventas.probar');
    Route::post('suscripciones/{suscripcion}/sincronizar', [VentaController::class, 'sincronizar'])->middleware('throttle:30,1')->name('suscripciones.sincronizar');
    Route::post('suscripciones/{suscripcion}/cancelar', [VentaController::class, 'cancelar'])->middleware('throttle:10,1')->name('suscripciones.cancelar');
    // Licencias de las instalaciones de Nexus ERP (clientes en renta)
    Route::resource('licencias', LicenciaController::class)->parameters(['licencias' => 'licencia']);
    Route::put('licencias-configuracion', [LicenciaController::class, 'configuracion'])->name('licencias.configuracion');
    Route::post('licencias/{licencia}/pagos', [LicenciaController::class, 'pago'])->middleware('throttle:20,1')->name('licencias.pago');
    Route::post('licencias/pagos/{pago}/anular', [LicenciaController::class, 'anularPago'])->middleware('throttle:20,1')->name('licencias.pago.anular');
    Route::post('licencias/{licencia}/prorroga', [LicenciaController::class, 'prorroga'])->middleware('throttle:20,1')->name('licencias.prorroga');
    Route::delete('licencias/{licencia}/prorroga', [LicenciaController::class, 'quitarProrroga'])->middleware('throttle:20,1')->name('licencias.prorroga.quitar');
    Route::post('licencias/{licencia}/modo', [LicenciaController::class, 'modo'])->middleware('throttle:20,1')->name('licencias.modo');
    Route::post('licencias/{licencia}/avisar', [LicenciaController::class, 'avisar'])->middleware('throttle:20,1')->name('licencias.avisar');
    Route::post('licencias/{licencia}/token', [LicenciaController::class, 'token'])->middleware('throttle:10,1')->name('licencias.token');

    Route::resource('servicios', ServicioController::class)->except('show')->parameters(['servicios' => 'servicio']);
    Route::resource('clientes', ClienteController::class)->except('show')->parameters(['clientes' => 'cliente']);
    Route::resource('cuentas', CuentaClienteController::class)->except('show')->parameters(['cuentas' => 'cuenta']);
    Route::post('cuentas/{cuenta}/invitacion', [CuentaClienteController::class, 'invitar'])->middleware('throttle:10,1')->name('cuentas.invitar');
    Route::post('cuentas/{cuenta}/contratos', [CuentaClienteController::class, 'agregarContrato'])->name('cuentas.contratos.store');
    Route::put('contratos/{contrato}', [CuentaClienteController::class, 'actualizarContrato'])->name('contratos.update');
    Route::delete('contratos/{contrato}', [CuentaClienteController::class, 'quitarContrato'])->name('contratos.destroy');
    Route::resource('direcciones', DireccionController::class)->except('show')->parameters(['direcciones' => 'direccion']);
    Route::resource('mensajes', MensajeController::class)->only(['index', 'show', 'update', 'destroy'])->parameters(['mensajes' => 'mensaje']);
    Route::resource('usuarios', UsuarioController::class)->except(['show', 'destroy'])->parameters(['usuarios' => 'usuario']);

    // Correos: servidor SMTP, plantillas y bitácora (todo en la base, nada en el .env).
    Route::get('correos', [CorreoController::class, 'index'])->name('correos.index');
    Route::post('correos/servidor', [CorreoController::class, 'guardar'])->name('correos.guardar');
    Route::post('correos/probar', [CorreoController::class, 'probar'])->middleware('throttle:10,1')->name('correos.probar');
    Route::get('correos/plantillas/nueva', [CorreoController::class, 'create'])->name('correos.plantillas.create');
    Route::post('correos/plantillas', [CorreoController::class, 'store'])->name('correos.plantillas.store');
    Route::get('correos/plantillas/{plantilla}', [CorreoController::class, 'edit'])->name('correos.plantillas.edit');
    Route::put('correos/plantillas/{plantilla}', [CorreoController::class, 'update'])->name('correos.plantillas.update');
    Route::delete('correos/plantillas/{plantilla}', [CorreoController::class, 'destroy'])->name('correos.plantillas.destroy');
    Route::get('correos/plantillas/{plantilla}/vista-previa', [CorreoController::class, 'vistaPrevia'])->name('correos.plantillas.previa');
    Route::post('correos/plantillas/{plantilla}/probar', [CorreoController::class, 'probarPlantilla'])->middleware('throttle:10,1')->name('correos.plantillas.probar');

    // Chat en vivo con visitantes.
    Route::get('chat', [AdminChatController::class, 'index'])->name('chat.index');
    Route::get('chat/resumen', [AdminChatController::class, 'resumen'])->name('chat.resumen');
    Route::get('chat/{conversacion}/mensajes', [AdminChatController::class, 'mensajes'])->name('chat.mensajes');
    Route::post('chat/{conversacion}/mensajes', [AdminChatController::class, 'responder'])->middleware('throttle:60,1')->name('chat.responder');
    Route::post('chat/{conversacion}/cerrar', [AdminChatController::class, 'cerrar'])->name('chat.cerrar');
    Route::delete('chat/{conversacion}', [AdminChatController::class, 'destroy'])->name('chat.destroy');

    Route::get('cuenta', [CuentaController::class, 'show'])->name('cuenta');
    Route::delete('cuenta/sesiones', [CuentaController::class, 'cerrarSesiones'])->middleware('throttle:6,1')->name('cuenta.sesiones');
});

// Páginas creadas en el panel (Nosotros, Servicios, Software…). Va al final para no tapar otras rutas.
Route::get('{pagina:slug}', [SitioController::class, 'pagina'])->where('pagina', '[a-z0-9\-]+')->middleware('visita')->name('pagina');
