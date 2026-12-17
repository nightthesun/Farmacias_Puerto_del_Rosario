<?php

use App\Http\Controllers\AdmAccionVentanaController;
use App\Http\Controllers\AdmActividadEconomicaController;
use App\Http\Controllers\AdmBancoController;
use App\Http\Controllers\AdmCiudadController;
use App\Http\Controllers\AdmConfiguracionV2Controller;

use App\Http\Controllers\AdmDepartamentoController;
use App\Http\Controllers\AdmModuloController;
use App\Http\Controllers\AdmNacionalidadController;
use App\Http\Controllers\AdmQrSimpleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdmRegistroController;
use App\Http\Controllers\AdmRoleController;
use App\Http\Controllers\AdmSessionController;
use App\Http\Controllers\AdmSucursalController;
use App\Http\Controllers\AdmRubroController;
use App\Http\Controllers\AdmUserController;
use App\Http\Controllers\AdmUserRoleSucursalController;
use App\Http\Controllers\AdmVentanaModuloController;
use App\Http\Controllers\AlmAlmacenController;
use App\Http\Controllers\AlmCodificacionController;
use App\Http\Controllers\AlmIngresoProducto2Controller;
use App\Http\Controllers\AlmIngresoProductoController;
use App\Http\Controllers\CajaAperturaCierreController;
use App\Http\Controllers\CajaCreacionController;
use App\Http\Controllers\CajaEntradaSalidaController;
use App\Http\Controllers\CajaModificacionController;
use App\Http\Controllers\CajaMonedaController;
use App\Http\Controllers\CajaTransaccionController;
use App\Http\Controllers\DirClienteController;
use App\Http\Controllers\DirDistribuidorController;
use App\Http\Controllers\DirDistriuidorController;
use App\Http\Controllers\DirProveedorController;
use App\Http\Controllers\EgrGastoController;
use App\Http\Controllers\EgrInversionController;
use App\Http\Controllers\EgrTesoreriaController;
use App\Http\Controllers\envioController;
use App\Http\Controllers\TdaTiendaController;
use App\Http\Controllers\GesPreVentaController;
use App\Http\Controllers\ParClienteController;
use App\Http\Controllers\ParDescServicioController;
use App\Http\Controllers\ProdCategoriaController;
use App\Http\Controllers\ProdDescuentoController;
use App\Http\Controllers\ProdDispenserController;
use App\Http\Controllers\ProdFormaFarmaceuticaController;
use App\Http\Controllers\ProdLineaController;
use App\Http\Controllers\ProdProductoController;
use App\Http\Controllers\ProdTipoDescuentoController;
use App\Http\Controllers\ProdTipoEntradaController;
use App\Http\Controllers\RrhCargoController;

use App\Http\Controllers\RrhFormacionController;
use App\Http\Controllers\RrhProfesionController;
use App\Http\Controllers\RrhUnidadOrganizacionalController;
use App\Http\Controllers\SerAreaController;
use App\Http\Controllers\SerPrestacionController;
use App\Http\Controllers\SerVentaController;
use App\Http\Controllers\SerVentaMaestroController;
use App\Http\Controllers\TdaIngresoProductoController;
use App\Http\Controllers\InvAjusteNegativoController;
use App\Http\Controllers\InvAjustePositivoController;
use App\Http\Controllers\InvProcesarTraspasoController;
use App\Http\Controllers\InvRecepcionController;
use App\Http\Controllers\InvTrasladoController;
use App\Http\Controllers\InvTraspasoController;
use App\Http\Controllers\LogTrasladoController;
use App\Http\Controllers\LogVehiculoController;
use App\Http\Controllers\GesPreVenta2Controller;
use App\Http\Controllers\GestionPerimsoController;
use App\Http\Controllers\GetController;
use App\Http\Controllers\InvAutoGestionStockController;
use App\Http\Controllers\InvAutoTtrController;
use App\Http\Controllers\InvConfiguracionStockController;
use App\Http\Controllers\InvGestionInventarioPeriodoUnoController;
use App\Http\Controllers\InvGestionStockController;
use App\Http\Controllers\InvInventarioInicialController;
use App\Http\Controllers\InvMetodoABCController;
use App\Http\Controllers\ParDescuentoController;
use App\Http\Controllers\ProdListaController;
use App\Http\Controllers\ProdRegistroPreXListController;
use App\Http\Controllers\RrhPersonalController;
use App\Http\Controllers\SiatConfiguracionController;
use App\Http\Controllers\SiatCuisCufdControlador;
use App\Http\Controllers\SiatEmisorController;
use App\Http\Controllers\SiatEndpointController;
use App\Http\Controllers\SiatEventoController;
use App\Http\Controllers\SiatParamatrosSincronizacionController;
use App\Http\Controllers\SiatSincronizacionController;
use App\Http\Controllers\SiatSucursalController;
use App\Http\Controllers\TdaIngresoProducto2Controller;
use App\Http\Controllers\VenCaducidadController;
use App\Http\Controllers\VenGestorVentaController;
use App\Http\Controllers\VenGestorVentaVistaController;
use App\Http\Controllers\SiatHomologacionController;
use App\Http\Controllers\SiatJsonXmlController;
use App\Http\Controllers\VenProspectoController;
use App\Http\Controllers\VenTrasferenciaController;
use App\Models\Alm_IngresoProducto;
use App\Models\Tda_Tienda;
use Database\Seeders\SiatConfiguracion;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    /* if(!is_null(session('idsucursal')))
        return redirect()->to('/selectsuc');    
    else */
    return view('contenido/contenido');
})->middleware('auth');

Route::get('/personal', function () {
    return view('contenido/contenidoPersonal');
})->middleware('auth');

/* Route::get('/perfilusuario', function () {
        return view('contenido/perfilusuario');    
    
})->middleware('auth'); */

Route::get('/login', [AdmSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login.index');

Route::get('/recpass', [AdmSessionController::class, 'recpass'])
    ->middleware('guest')
    ->name('login.recpass');

Route::post('/recpass', [AdmSessionController::class, 'verEmail'])
    ->middleware('guest')
    ->name('login.vermail');

Route::get('/resetpass', [AdmSessionController::class, 'resetpass'])
    ->middleware('guest')
    ->name('login.codigo');

Route::post('/resetpass', [AdmSessionController::class, 'actpass'])
    ->middleware('guest')
    ->name('login.actpass');

Route::get('/enviar-email', [AdmSessionController::class, 'sendEmail'])
    ->middleware('guest');

Route::get('/selectsuc', [AdmSessionController::class, 'sucursal'])
    ->middleware('auth')
    ->name('login.sucursal');

Route::post('/selectsuc', [AdmSessionController::class, 'entrar'])
    ->middleware('auth')
    ->name('login.entrar');


Route::post('/login', [AdmSessionController::class, 'store'])
    ->middleware('guest')
    ->name('login.store');
Route::get('/logout', [AdmSessionController::class, 'destroy'])
    //->middleware('auth')
    ->name('login.destroy');

    
Route::get('/registro', [AdmRegistroController::class, 'create'])
    ->middleware('auth')
    ->name('registro.index');
Route::post('/registro', [AdmRegistroController::class, 'store'])
    ->middleware('auth')
    ->name('registro.store');



/* Route::get('/', function () {
    return view('contenido/contenido');
}); */

Route::group(['middleware' => 'auth'], function () {



//////////////////////////////////////controlador  generales/////////////////////////////////////////////////////////////
    /*****************permiso**************** */        
    Route::get('/gestion_permiso_editar_eliminar', [GestionPerimsoController::class, 'permisos_editar_activar']);
    Route::get('/bloqueado', [GestionPerimsoController::class, 'bloqueado']);
    Route::get('/listar_alamcen_tienda_permisos', [GestionPerimsoController::class, 'listar_alamcen_tienda_permisos']);
    Route::get('/listar_tienda_alamce_generico_lista_x_rol_usuario', [GestionPerimsoController::class, 'listar_tienda_alamce_generico_lista_x_rol_usuario']);
    Route::get('/listar_sucursal_x_usuario', [GestionPerimsoController::class, 'listar_sucursal_x_usuario']);    
        
    /*****************tipo vista**************** */
    Route::get('/listarSucursal', [GetController::class, 'listarSucursal']);
    Route::get('/listarSucursalGet', [GetController::class, 'listarSucursalGet']);
    Route::get('/listarTipoDoc', [GetController::class, 'listarTipoDoc']);  
    Route::get('/listarEx', [GetController::class, 'listarEx']);   
    Route::get('/listar_entradasXe', [GetController::class, 'listar_entradasXe']);   
    Route::get('/tiene_movimiento', [GetController::class, 'tiene_movimiento']);
    Route::get('/listarSucusal_TDA_ALM_sin_permiso', [GetController::class, 'listarSucusal_TDA_ALM_sin_permiso']);   
    Route::get('/getBancos', [GetController::class, 'getBancos']);     
    Route::get('/listarUser', [GetController::class, 'getUser']);   
    Route::get('/getEmpelado', [GetController::class, 'getEmpelado']); 
    Route::get('/listarUserNomal', [GetController::class, 'getUserNomal']); 
    Route::get('/usuarioEspecial', [GetController::class, 'superUsuario']); 
    Route::get('/listarConfig_v2', [GetController::class, 'getConfiguracion_v2']);   
    Route::get('/listarTipoActividad', [GetController::class, 'getTipoActividad']);  
    Route::get('/listarRubro_venta', [GetController::class, 'getRubro']);  
    Route::get('/listarProducto_x_envase', [GetController::class, 'producto_x_envase']);
    Route::get('/listarSucursalNormal', [GetController::class, 'onlySuscursal']);   
    Route::get('/listarLinea', [GetController::class, 'onlySuscursal']);     
    Route::get('/listarDistribuidorXlinea', [GetController::class, 'getDitribuidorNeedLinea']); 
    Route::get('/listarConfigAdminGestionAutomatico', [GetController::class, 'getConfigAdminGestionAutomatico']); 
    Route::get('/listarConfigAdminTraspaso', [GetController::class, 'getConfigAdminTraspaso']);  
    Route::get('/listarVehiculoNormal', [GetController::class, 'getVehiculoNormal']);     
    Route::get('/listarBloqueoLinea', [GetController::class, 'getBloqueoLinea']);  
    Route::get('/litarRubroSiat_xd', [GetController::class, 'getRubroSiat_xd']);    
    Route::get('/listarConsultarP12', [GetController::class, 'getConsultarP12']);    
    Route::get('/listarTablaSiatConfiguracion', [GetController::class, 'getTablaSiatConfiguracion']);  
    Route::get('/listarSiatListaContingencia', [GetController::class, 'getSiatListaContingencia']);  
    Route::get('/listarTipoCajaX2', [GetController::class, 'get_tipo_caja_x2']); 
       
     
        
    /**********************verificador de apertura cierre retornod e datos****************************** */
    Route::get('/verificacionAperturaCierre', [GetController::class, 'listarAperturaCierre']);
    Route::get('/verificador_moneda_sistemas', [GetController::class, 'listarMoneda_2']);

    /********************************************* impuestos**************************************/
    Route::get('/listar_conceptos_v3', [GetController::class, 'getConceptos']); 
    Route::get('/listar_config_siat_sis_v3', [GetController::class, 'getCredencialesData']);     
    Route::get('/leyenda_siat', [GetController::class, 'getLeyenda']);   
    Route::get('/tipoSector_siat', [GetController::class, 'getsectorFactura']);  
    Route::get('/listarUnidadMedidaExcell', [GetController::class, 'getUnidadMedida']);  
    //adm///////////////////////////////////////////////////////////////////////////////////

    Route::get('/Actividad_economica', [AdmActividadEconomicaController::class, 'index']);
    Route::post('/Actividad_economica/registrar', [AdmActividadEconomicaController::class, 'store']);
    Route::put('/Actividad_economica/actualizar', [AdmActividadEconomicaController::class, 'update']);
    Route::put('/Actividad_economica/desactivar', [AdmActividadEconomicaController::class, 'desactivar']);
    Route::put('/Actividad_economica/activar', [AdmActividadEconomicaController::class, 'activar']);
    Route::get('/Actividad_economica/selectrubro', [AdmActividadEconomicaController::class, 'selectRubro']);
    Route::put('/Actividad_economica/activarUso', [AdmActividadEconomicaController::class, 'use_active']);
    Route::get('/Actividad_economica/listarUseActividadNormal', [AdmActividadEconomicaController::class, 'get_use_actividad_normal']);
    Route::put('/Actividad_economica/actualziarEstadoActi_data', [AdmActividadEconomicaController::class, 'actualziarEstado_acti_data']);
    

    Route::get('/rubro', [AdmRubroController::class, 'index']);
    Route::post('/rubro/registrar', [AdmRubroController::class, 'store']);
    Route::put('/rubro/actualizar', [AdmRubroController::class, 'update']);
    Route::put('/rubro/desactivar', [AdmRubroController::class, 'desactivar']);
    Route::put('/rubro/activar', [AdmRubroController::class, 'activar']);
    Route::get('/rubro/selectrubro', [AdmRubroController::class, 'selectRubro']);
    Route::put('/rubro/activarUso', [AdmRubroController::class, 'use_active']);

    Route::get('/sucursal', [AdmSucursalController::class, 'index']);
    Route::post('/sucursal/registrar', [AdmSucursalController::class, 'store']);
    Route::put('/sucursal/actualizar', [AdmSucursalController::class, 'update']);
    Route::put('/sucursal/desactivar', [AdmSucursalController::class, 'desactivar']);
    Route::put('/sucursal/activar', [AdmSucursalController::class, 'activar']);
    Route::get('/sucursal/selectsucursal', [AdmSucursalController::class, 'selectSucursal']);
    Route::get('/sucursal/listarListas', [AdmSucursalController::class, 'listarListas']);
    Route::post('/sucursal/registrarlista', [AdmSucursalController::class, 'registrarlista']);
    Route::get('/sucursal/listarArray', [AdmSucursalController::class, 'listarArray']);
    Route::get('/sucursal/listarNit', [AdmSucursalController::class, 'get_nit']);
    
      
    Route::get('/modulo', [AdmModuloController::class, 'index']);
    Route::post('/modulo/registrar', [AdmModuloController::class, 'store']);
    Route::put('/modulo/actualizar', [AdmModuloController::class, 'update']);
    Route::put('/modulo/desactivar', [AdmModuloController::class, 'desactivar']);
    Route::put('/modulo/activar', [AdmModuloController::class, 'activar']);
    Route::get('/modulo/selectmodulo', [AdmModuloController::class, 'selectModulo']);

    Route::get('/ventana', [AdmVentanaModuloController::class, 'index']);
    Route::post('/ventana/registrar', [AdmVentanaModuloController::class, 'store']);
    Route::put('/ventana/actualizar', [AdmVentanaModuloController::class, 'update']);
    Route::put('/ventana/desactivar', [AdmVentanaModuloController::class, 'desactivar']);
    Route::put('/ventana/activar', [AdmVentanaModuloController::class, 'activar']);
    Route::get('/ventana/selectventana', [AdmVentanaModuloController::class, 'selectVentana']);

    Route::get('/accion', [AdmAccionVentanaController::class, 'index']);
    Route::post('/accion/registrar', [AdmAccionVentanaController::class, 'store']);
    Route::put('/accion/actualizar', [AdmAccionVentanaController::class, 'update']);
    Route::put('/accion/desactivar', [AdmAccionVentanaController::class, 'desactivar']);
    Route::put('/accion/activar', [AdmAccionVentanaController::class, 'activar']);
    Route::get('/accion/selectaccion', [AdmAccionVentanaController::class, 'selectAccion']);


    Route::get('/usuario', [AdmUserController::class, 'index']);
    Route::post('/usuario/registrar', [AdmUserController::class, 'store']);
    Route::put('/usuario/actualizar', [AdmUserController::class, 'update']);
    Route::put('/usuario/desactivar', [AdmUserController::class, 'desactivar']);
    Route::put('/usuario/activar', [AdmUserController::class, 'activar']);
    Route::get('/usuario/listar-usuarios', [AdmUserController::class, 'listaUsuarios']);
    Route::get('/usuario/selectusuario', [AdmUserController::class, 'selectUsuario']);
    
     
    Route::get('/role', [AdmRoleController::class, 'index']);
    Route::post('/role/registrar', [AdmRoleController::class, 'store']);
    Route::put('/role/actualizar', [AdmRoleController::class, 'update']);
    Route::put('/role/desactivar', [AdmRoleController::class, 'desactivar']);
    Route::put('/role/activar', [AdmRoleController::class, 'activar']);
    Route::get('/role/selectrole', [AdmRoleController::class, 'selectRole']);

    Route::get('/userrolesuc', [AdmUserRoleSucursalController::class, 'index']);
    Route::post('/userrolesuc/registrar', [AdmUserRoleSucursalController::class, 'store']);
    Route::put('/userrolesuc/desactivar', [AdmUserRoleSucursalController::class, 'desactivar']);
    Route::put('/userrolesuc/activar', [AdmUserRoleSucursalController::class, 'activar']);
    Route::post('/userrolesuc/registrarEditar_Activar', [AdmUserRoleSucursalController::class, 'registrarEditar_Activar']);
    Route::post('/userrolesuc/asignar', [AdmUserRoleSucursalController::class, 'asignar']);
    Route::get('/userrolesuc/listarVentanas', [AdmUserRoleSucursalController::class, 'listarVentanas']);
    Route::get('/userrolesuc/listar_asig_permiso_e_a_s', [AdmUserRoleSucursalController::class, 'listar_asig_permiso_e_a_s']);
    Route::get('/userrolesuc/getUsersWithRolesAndSucursals', [AdmUserRoleSucursalController::class, 'getUsersWithRolesAndSucursals']);

    Route::get('/config_erp_v2', [AdmConfiguracionV2Controller::class, 'credencia_correo']);
    Route::post('/config_erp_v2/probar', [AdmConfiguracionV2Controller::class, 'probarCorreo']);
    
    
    Route::put('/config_erp_v2/tipo_venta_update', [AdmConfiguracionV2Controller::class, 'tipo_venta_update']); 
    Route::post('/config_erp_v2/update_datos_empresa', [AdmConfiguracionV2Controller::class, 'update_datos_empresa']);   
    Route::get('/config_erp_v2/tipo_moneda', [AdmConfiguracionV2Controller::class, 'tipo_moneda']); 
    Route::post('/config_erp_v2/tipomonedaUpdate', [AdmConfiguracionV2Controller::class, 'tipomonedaUpdate']); 
    Route::put('/config_erp_v2/tipoMonedaExtrajera', [AdmConfiguracionV2Controller::class, 'do_tipoMonedaExtrajera']); 
    Route::get('/config_erp_v2/tipoCambio_v', [AdmConfiguracionV2Controller::class, 'tipoCambio_v']); 
    
       
    Route::post('/config_erp_v2/crear_banco', [AdmConfiguracionV2Controller::class, 'crear_banco']);   
    Route::put('/config_erp_v2/editar_banco', [AdmConfiguracionV2Controller::class, 'editar_banco']); 
    Route::put('/config_erp_v2/banco_desactivar', [AdmConfiguracionV2Controller::class, 'desactivar']); 
    Route::put('/config_erp_v2/banco_activar', [AdmConfiguracionV2Controller::class, 'activar']); 
    Route::get('/cuenta/listar_cuenta', [AdmConfiguracionV2Controller::class, 'get_cuenta']); 
    Route::post('/cuenta/crear_cuenta', [AdmConfiguracionV2Controller::class, 'crear_cuenta']);  
    Route::put('/cuenta/editar_cuenta', [AdmConfiguracionV2Controller::class, 'editar_cuenta']); 
    Route::put('/cuenta/desactivar_cuenta', [AdmConfiguracionV2Controller::class, 'desactivar_cuenta']); 
    Route::put('/cuenta/activar_cuenta', [AdmConfiguracionV2Controller::class, 'activar_cuenta']); 
    Route::put('/responsable/añadir_quitar', [AdmConfiguracionV2Controller::class, 'añadir_quitar_Encargado']); 
    Route::post('/config_erp_v2/limite_2', [AdmConfiguracionV2Controller::class, 'añadirLimite']);   
    Route::put('/super_usuario/añadir_quitar', [AdmConfiguracionV2Controller::class, 'añadir_quitar_superUsuario']);
    Route::post('/config_erp_v2/modal_apertura', [AdmConfiguracionV2Controller::class, 'editar_modal_apertura']);  
    Route::post('/config_erp_v2/transaccion_data', [AdmConfiguracionV2Controller::class, 'editar_transaccion_v2']); 
    Route::put('/user_rubro/añadir_quitar', [AdmConfiguracionV2Controller::class, 'añadir_quitar_rubro']); 
    Route::post('/config_erp_v2/stock_medio', [AdmConfiguracionV2Controller::class, 'editar_cambiar_stock']);   
    Route::post('/config_erp_v2/configuracionGestionStoc', [AdmConfiguracionV2Controller::class, 'editar_gestionStock_panel']);   
    Route::put('/config_erp_v2/activar_panel_automatico', [AdmConfiguracionV2Controller::class, 'activador_gestionStock_panel']); 
    Route::post('/config_erp_v2/crearDisGesAut', [AdmConfiguracionV2Controller::class, 'crearDistribuidorXautomatico']);  
    Route::put('/config_erp_v2/editarDisGesAut', [AdmConfiguracionV2Controller::class, 'editarDistribuidorXautomatico']);  
    Route::get('/config_erp_v2/listarDistribuidorAutomatico', [AdmConfiguracionV2Controller::class, 'getDistribuidorAutomatico']);    
    Route::put('/config_erp_v2/editarDiferenciaVentas_3', [AdmConfiguracionV2Controller::class, 'updateDiferenciaVentas_3']);     
    Route::put('/config_erp_v2/eliminarDisGesAut_3', [AdmConfiguracionV2Controller::class, 'deleteDisGesAut_3']);  
    Route::put('/config_erp_v2/activar_acciones_traspaso_SS', [AdmConfiguracionV2Controller::class, 'update_acciones_traspaso_SS']);   
    Route::put('/config_erp_v2/modificarDiasAcumulados_traspaso_SS', [AdmConfiguracionV2Controller::class, 'update_DiasAcumulados_traspaso_SS']); 
    Route::put('/config_erp_v2/modificarTraspaso_traspaso_SS', [AdmConfiguracionV2Controller::class, 'updateTraspaso_traspaso_SS']);  
    Route::put('/config_erp_v2/modificarConfiguracionTraspaso_traspado_SS', [AdmConfiguracionV2Controller::class, 'updateConfiguracionTraspaso_traspado_SS']);  
    Route::put('/config_erp_v2/modificarTraspaso_recepcio_SS', [AdmConfiguracionV2Controller::class, 'updateTraspaso_recepcio_SS']);   
    Route::put('/config_erp_v2/modificarEcuacionZ', [AdmConfiguracionV2Controller::class, 'updateEcuacionZ']);   
    Route::post('/config_erp_v2/actualizar_efecto_sobrante', [AdmConfiguracionV2Controller::class, 'updateEfecto_sobrante']);  
    Route::put('/config_erp_v2/actualizarTipoCaja_v_1', [AdmConfiguracionV2Controller::class, 'update_tipo_caja_v_1']);  
    
    
               
    Route::get('/dosificacion/getDataSucursal', [AdmConfiguracionV2Controller::class, 'getDataSucursal']);
    Route::post('/dosificacion/store_dosificacion', [AdmConfiguracionV2Controller::class, 'store_dosificacion']);
    Route::get('/dosificacion/index_dosificacion', [AdmConfiguracionV2Controller::class, 'index_dosificacion']);    
    Route::post('/dosificacion/update_dosificacion', [AdmConfiguracionV2Controller::class, 'update_dosificacion']);
    Route::get('/dosificacion/activar_verificar_dosificacion', [AdmConfiguracionV2Controller::class, 'activar_verificar_dosificacion']);  
    Route::get('/dosificacion/verifica_esta_activo_dosificacacion_x_sucursal', [AdmConfiguracionV2Controller::class, 'verifica_esta_activo_dosificacacion_x_sucursal']);  
    Route::put('/dosificacion/desactivar_dosificacion', [AdmConfiguracionV2Controller::class, 'desactivar_dosificacion']);  
    Route::put('/dosificacion/activar_dosificacion', [AdmConfiguracionV2Controller::class, 'activar_dosificacion']); 

     Route::post('/credenciales_correo/update', [AdmConfiguracionV2Controller::class, 'update']);  
    Route::get('/credenciales_correo/listarCredencialErp', [AdmConfiguracionV2Controller::class, 'get_credencial_erp']);    
  

       //*******para listar si tiene permisos de edicion y activacion usar en todos los reporte o modulos*/
    Route::get('/userrolesuc/listarPermiso_Activacion', [AdmUserRoleSucursalController::class, 'listarPermiso_Activacion']);
    //*******para listar si tiene permisos de ver esa sucursal, tienda , almacen....*/
    Route::get('/userrolesuc/listarMas_sucursales', [AdmUserRoleSucursalController::class, 'listarMas_sucursales']);
    //*****************************************funcino de sucursales y almacenes ********************************************************** */
    Route::get('/userrolesuc/listarSucursal', [AdmUserRoleSucursalController::class, 'listarSucursal']);


    Route::get('/depto/selectdepto', [AdmDepartamentoController::class, 'selectDepartamento']);

    Route::get('/ciudad/selectciudad', [AdmCiudadController::class, 'selectCiudad']);
    Route::post('/ciudad/registrar', [AdmCiudadController::class, 'store']);

    //nacionalidad----
    Route::get('/nacion/selectnacion', [AdmNacionalidadController::class, 'selectNacion']);
    Route::post('/nacion/registrar', [AdmNacionalidadController::class, 'store']);
    Route::get('/nacion/listarInicio', [AdmNacionalidadController::class, 'index']);
    Route::post('/nacion/crearNacionalidad', [AdmNacionalidadController::class, 'createNacionalidad']);
    Route::put('/nacion/editarNacionalidad', [AdmNacionalidadController::class, 'editNacionalidad']);
    Route::put('/nacion/ativar_desactivarNacionalidad', [AdmNacionalidadController::class, 'activar_or_desactivar']);   

    //banco----------
    Route::get('/banco/selectbanco', [AdmBancoController::class, 'selectBanco']);
    Route::post('/banco/registrar', [AdmBancoController::class, 'store']);
    Route::post('/banco/crearBanco', [AdmBancoController::class, 'create_banco']);
    Route::get('/banco/listarIndex', [AdmBancoController::class, 'index']);
    Route::post('/banco/editar', [AdmBancoController::class, 'edit']);
    Route::put('/banco/ativar_desactivar', [AdmBancoController::class, 'activar_or_desactivar']);

    //QR simple-------------------
    Route::get('/qr_simple/listarbanco', [AdmQrSimpleController::class, 'getBancos']);  
    Route::post('/qr_simple/crearBanco', [AdmQrSimpleController::class, 'store']); 
    Route::get('/qr_simple/listarQR', [AdmQrSimpleController::class, 'getQR']);  
    Route::put('/qr_simple/activar_desactivar', [AdmQrSimpleController::class, 'activar_or_desactivar']);
    Route::put('/qr_simple/activar_desactivarPri', [AdmQrSimpleController::class, 'activar_or_desactivar_pri']);
    Route::put('/qr_simple/editarBanco', [AdmQrSimpleController::class, 'edit']);  
    Route::post('/qr_simple/crearEndpoint', [AdmQrSimpleController::class, 'create_enpoint']); 
    Route::get('/qr_simple/listar_endpoint', [AdmQrSimpleController::class, 'get_endpoint_lister']);   
    Route::post('/qr_simple/actualizarEndpoint', [AdmQrSimpleController::class, 'edit_enpoint']); 
    Route::put('/qr_simple/desactivar_po', [AdmQrSimpleController::class, 'desactivate_p']);
    Route::get('/qr_simple/listarNacionalidad', [AdmQrSimpleController::class, 'getNacionalidad']);  
    Route::get('/qr_simple/listarGlosa', [AdmQrSimpleController::class, 'getGlosa']); 
    Route::put('/qr_simple/editarQrGlosa', [AdmQrSimpleController::class, 'updateQrGlosa']); 
    Route::put('/qr_simple/credencial_3', [AdmQrSimpleController::class, 'updateCredencial']);            
    
    //----------------------------------operacion QR json 
    Route::put('/qr_simple/json_operation_1', [AdmQrSimpleController::class, 'jsonOperacion_1']);    
        

    //rrhh ////////////////////////////////////////////////////////////////////////////////////////////////
    Route::get('/empleado', [RrhPersonalController::class, 'index']);
    Route::get('/empleado/perfil', [RrhPersonalController::class, 'perfil']);
    Route::post('/empleado/registrar', [RrhPersonalController::class, 'store']);
    Route::post('/empleado/actualizar', [RrhPersonalController::class, 'update']);
    Route::put('/empleado/desactivar', [RrhPersonalController::class, 'desactivar']);
    Route::put('/empleado/activar', [RrhPersonalController::class, 'activar']);
    Route::get('/empleado/selectempleado', [RrhPersonalController::class, 'selectEmpleado']);
    Route::get('/empleado/selectnouser', [RrhPersonalController::class, 'selectNoUser']);
    Route::get('/empleado/getsaldo', [RrhPersonalController::class, 'getsaldo']);    

    Route::get('/formacion', [RrhFormacionController::class, 'index']);
    Route::post('/formacion/registrar', [RrhFormacionController::class, 'store']);
    Route::put('/formacion/actualizar', [RrhFormacionController::class, 'update']);
    Route::put('/formacion/desactivar', [RrhFormacionController::class, 'desactivar']);
    Route::put('/formacion/activar', [RrhFormacionController::class, 'activar']);
    Route::get('/formacion/selectformacion', [RrhFormacionController::class, 'selectFormacion']);

    Route::get('/profesion', [RrhProfesionController::class, 'index']);
    Route::post('/profesion/registrar', [RrhProfesionController::class, 'store']);
    Route::put('/profesion/actualizar', [RrhProfesionController::class, 'update']);
    Route::put('/profesion/desactivar', [RrhProfesionController::class, 'desactivar']);
    Route::put('/profesion/activar', [RrhProfesionController::class, 'activar']);
    Route::get('/profesion/selectprofesion', [RrhProfesionController::class, 'selectProfesion']);

    Route::get('/cargo', [RrhCargoController::class, 'index']);
    Route::post('/cargo/registrar', [RrhCargoController::class, 'store']);
    Route::put('/cargo/actualizar', [RrhCargoController::class, 'update']);
    Route::put('/cargo/desactivar', [RrhCargoController::class, 'desactivar']);
    Route::put('/cargo/activar', [RrhCargoController::class, 'activar']);
    Route::get('/cargo/selectcargo', [RrhCargoController::class, 'selectCargo']);

    Route::get('/unidadorg', [RrhUnidadOrganizacionalController::class, 'index']);
    Route::post('/unidadorg/registrar', [RrhUnidadOrganizacionalController::class, 'store']);
    Route::put('/unidadorg/actualizar', [RrhUnidadOrganizacionalController::class, 'update']);
    Route::put('/unidadorg/desactivar', [RrhUnidadOrganizacionalController::class, 'desactivar']);
    Route::put('/unidadorg/activar', [RrhUnidadOrganizacionalController::class, 'activar']);
    Route::get('/unidadorg/selectuo', [RrhUnidadOrganizacionalController::class, 'selectUnidadOrg']);

    /////////////////////////SERVICIOS///////////////////////////////////////
    Route::get('/area', [SerAreaController::class, 'index']);
    Route::post('/area/registrar', [SerAreaController::class, 'store']);
    Route::put('/area/actualizar', [SerAreaController::class, 'update']);
    Route::put('/area/desactivar', [SerAreaController::class, 'desactivar']);
    Route::put('/area/activar', [SerAreaController::class, 'activar']);
    Route::get('/area/selectarea', [SerAreaController::class, 'selectArea']);

    Route::get('/prestacion', [SerPrestacionController::class, 'index']);
    Route::post('/prestacion/registrar', [SerPrestacionController::class, 'store']);
    Route::put('/prestacion/actualizar', [SerPrestacionController::class, 'update']);
    Route::put('/prestacion/desactivar', [SerPrestacionController::class, 'desactivar']);
    Route::put('/prestacion/activar', [SerPrestacionController::class, 'activar']);
    Route::get('/prestacion/selectprest', [SerPrestacionController::class, 'selectPrestacion']);
    Route::get('/prestacion/selectprestaciones', [SerPrestacionController::class, 'selectPrestaciones']);

    Route::get('/ventas/listar', [SerVentaController::class, 'ventasListar']);
    Route::post('/ventas/registrar', [SerVentaController::class, 'store']);
    Route::put('/ventas/desactivar', [SerVentaController::class, 'desactivar']);
    Route::put('/ventas/registrarventa', [SerVentaController::class, 'registrarVenta']);
    Route::get('/ventas/detalle', [SerVentaController::class, 'ventasDetalle']);

    Route::post('/ventamaestro/registrarventamaestro', [SerVentaMaestroController::class, 'store']);
    Route::get('/ventasmaestro', [SerVentaMaestroController::class, 'index']);
    Route::put('/ventasmaestro/desactivar', [SerVentaMaestroController::class, 'desactivar']);
    Route::put('/ventasmaestro/registrarventa', [SerVentaMaestroController::class, 'activar']);


    ////////////////////// PARAMETROS/////////////////////////////////////////////
    Route::get('/descuento', [ParDescServicioController::class, 'index']);
    Route::post('/descuento/registrar', [ParDescServicioController::class, 'store']);
    Route::put('/descuento/actualizar', [ParDescServicioController::class, 'update']);
    Route::put('/descuento/desactivar', [ParDescServicioController::class, 'desactivar']);
    Route::put('/descuento/activar', [ParDescServicioController::class, 'activar']);
    Route::get('/descuento/selectdescuento', [ParDescServicioController::class, 'selectDescuento']);
    Route::get('/obtenerfecha', [ParDescServicioController::class, 'obtenerFecha']);


    Route::get('/clientes', [ParClienteController::class, 'index']);
    Route::get('/clientes/selectclientes', [ParClienteController::class, 'selectClientes']);
    Route::get('/clientes/selectcli', [ParClienteController::class, 'selectCli']);
    Route::post('/clientes/registrar', [ParClienteController::class, 'store']);
    
    //////---descuentos
    Route::get('/descuento2/listarTipoDescuentos', [ParDescuentoController::class, 'listarTipoDescuentos']);
    Route::get('/descuento2/listarTipoTabla', [ParDescuentoController::class, 'listarTipoTabla']);
    Route::get('/descuento2/listarClienteX', [ParDescuentoController::class, 'listarClienteX']);
    Route::get('/descuento2/listarProductoX', [ParDescuentoController::class, 'listarProductoX']);
    Route::post('/descuento2/registrarDescuento', [ParDescuentoController::class, 'store']);
    Route::get('/descuento2/index', [ParDescuentoController::class, 'index']);
    Route::put('/descuento2/desactivar', [ParDescuentoController::class, 'desactivar']);
    Route::put('/descuento2/activar', [ParDescuentoController::class, 'activar']);
    Route::put('/descuento2/actualizar', [ParDescuentoController::class, 'update']);
    Route::post('/descuento2/asignar', [ParDescuentoController::class, 'asignar']);
    Route::get('/descuento2/listarAsignar', [ParDescuentoController::class, 'listarAsignar']);
    Route::get('/descuento2/listarSucursalesX_descuentos', [ParDescuentoController::class, 'listarSucursalesX_descuentos']);
    Route::post('/descuento2/quitarSucursal_z', [ParDescuentoController::class, 'quitarSucursal_z']);
    Route::post('/descuento2/eliminacion_descuento', [ParDescuentoController::class, 'eliminacion_descuento']);    
       

    ////////////////////////productos//////////////////////////////
    Route::get('/linea', [ProdLineaController::class, 'index']);
    Route::post('/linea/registrar', [ProdLineaController::class, 'store']);
    Route::put('/linea/actualizar', [ProdLineaController::class, 'update']);
    Route::put('/linea/desactivar', [ProdLineaController::class, 'desactivar']);
    Route::put('/linea/activar', [ProdLineaController::class, 'activar']);
    Route::get('/linea/selectlinea', [ProdLineaController::class, 'selectLinea']);
    Route::get('/linea/selectlinea2', [ProdLineaController::class, 'selectLinea2']);
    Route::get('/linea/codigolinea', [ProdLineaController::class, 'returnCodigoLiniea']);

    Route::get('/producto', [ProdProductoController::class, 'index']);
    Route::post('/producto/registrar', [ProdProductoController::class, 'store']);
    Route::post('/producto/actualizar', [ProdProductoController::class, 'update']);
    Route::put('/producto/desactivar', [ProdProductoController::class, 'desactivar']);
    Route::put('/producto/activar', [ProdProductoController::class, 'activar']);
    Route::get('/producto/selectproducto', [ProdProductoController::class, 'selectProducto']);
    Route::get('/producto/selectproducto2', [ProdProductoController::class, 'selectProducto2']);
    Route::get('/producto/getProductosTiendaAlamcenEnvase', [ProdProductoController::class, 'getProductosTiendaAlamcenEnvase']);
    Route::get('/producto/getProductosTiendaEnvase', [ProdProductoController::class, 'getProductosTiendaEnvase']);
    Route::get('/producto/selectproductoperecedero', [ProdProductoController::class, 'selectProductoPerecedero']);
   
   //------------------------------lista de productos 
    Route::get('/lista/listarSucursal', [ProdListaController::class, 'listarSucursal']); 
    Route::post('/lista/registrar', [ProdListaController::class, 'store']);
    Route::get('/lista', [ProdListaController::class, 'index']); 
    Route::put('/lista/actualizar', [ProdListaController::class, 'update']);
    Route::put('/lista/desactivar', [ProdListaController::class, 'desactivar']);
    Route::put('/lista/activar', [ProdListaController::class, 'activar']);
       

    Route::get('/producto/listarSucursal', [ProdRegistroPreXListController::class, 'listarSucursal']); 
    Route::get('/producto/listarProducto', [ProdRegistroPreXListController::class, 'listarProducto']);
    Route::get('/producto/listarLista', [ProdRegistroPreXListController::class, 'listarLista']);    
    Route::get('/producto/listarProductoRetorno', [ProdRegistroPreXListController::class, 'listarProductoRetorno']);
    Route::post('/producto/registrarLista', [ProdRegistroPreXListController::class, 'store']);
    Route::get('/producto/index', [ProdRegistroPreXListController::class, 'index']); 
    Route::put('/producto/desactivarListaX', [ProdRegistroPreXListController::class, 'desactivar']);
    Route::put('/producto/activarListaX', [ProdRegistroPreXListController::class, 'activar']);
    Route::put('/producto/actualizarListaX', [ProdRegistroPreXListController::class, 'update']);
    //------------------------fin de lista de prodcutos

    Route::get('/dispenser', [ProdDispenserController::class, 'index']);
    Route::post('/dispenser/registrar', [ProdDispenserController::class, 'store']);
    Route::put('/dispenser/actualizar', [ProdDispenserController::class, 'update']);
    Route::put('/dispenser/desactivar', [ProdDispenserController::class, 'desactivar']);
    Route::put('/dispenser/activar', [ProdDispenserController::class, 'activar']);
    Route::get('/dispenser/selectdispenser', [ProdDispenserController::class, 'selectDispenser']);
    Route::get('/dispenser/selectdispenser2', [ProdDispenserController::class, 'selectDispenser2']);  

    Route::get('/formafarm', [ProdFormaFarmaceuticaController::class, 'index']);
    Route::post('/formafarm/registrar', [ProdFormaFarmaceuticaController::class, 'store']);
    Route::put('/formafarm/actualizar', [ProdFormaFarmaceuticaController::class, 'update']);
    Route::put('/formafarm/desactivar', [ProdFormaFarmaceuticaController::class, 'desactivar']);
    Route::put('/formafarm/activar', [ProdFormaFarmaceuticaController::class, 'activar']);
    Route::get('/formafarm/selectformafarm', [ProdFormaFarmaceuticaController::class, 'selectFormaFarm']);
    Route::get('/formafarm/selectformafarm2', [ProdFormaFarmaceuticaController::class, 'selectFormaFarm2']);
    Route::get('/formafarm/sincro', [ProdFormaFarmaceuticaController::class, 'getSincro']);

    Route::get('/categoria', [ProdCategoriaController::class, 'index']);
    Route::post('/categoria/registrar', [ProdCategoriaController::class, 'store']);
    Route::put('/categoria/actualizar', [ProdCategoriaController::class, 'update']);
    Route::put('/categoria/desactivar', [ProdCategoriaController::class, 'desactivar']);
    Route::put('/categoria/activar', [ProdCategoriaController::class, 'activar']);
    Route::get('/categoria/selectcategoria', [ProdCategoriaController::class, 'selectCategoria']);
    Route::get('/categoria/selectcategoria2', [ProdCategoriaController::class, 'selectCategoria2']);

    Route::get('/tipoentrada', [ProdTipoEntradaController::class, 'index']);
    Route::post('/tipoentrada/registrar', [ProdTipoEntradaController::class, 'store']);
    Route::put('/tipoentrada/actualizar', [ProdTipoEntradaController::class, 'update']);
    Route::put('/tipoentrada/desactivar', [ProdTipoEntradaController::class, 'desactivar']);
    Route::put('/tipoentrada/activar', [ProdTipoEntradaController::class, 'activar']);

    Route::get('/estante', [AlmCodificacionController::class, 'index']);
    Route::post('/estante/registrar', [AlmCodificacionController::class, 'store']);
    Route::put('/estante/actualizar', [AlmCodificacionController::class, 'update']);
    Route::put('/estante/desactivar', [AlmCodificacionController::class, 'desactivar']);
    Route::put('/estante/activar', [AlmCodificacionController::class, 'activar']);
    Route::get('/estante/selectestante', [AlmCodificacionController::class, 'selectEstante']);


    Route::get('/imprimir_codigos', [AlmCodificacionController::class, 'imprimirCodigos']);

    Route::get('/almacen', [AlmAlmacenController::class, 'index']);
    Route::post('/almacen/registrar', [AlmAlmacenController::class, 'store']);
    Route::put('/almacen/actualizar', [AlmAlmacenController::class, 'update']);
    Route::put('/almacen/desactivar', [AlmAlmacenController::class, 'desactivar']);
    Route::put('/almacen/activar', [AlmAlmacenController::class, 'activar']);
    Route::get('/almacen/listaralmacenes', [AlmAlmacenController::class, 'listaralmacenes']);
    

    //Ingreso de productos al almacen nuevo 2
    Route::get('/almacen/listaAlmacen2', [AlmIngresoProducto2Controller::class, 'listaAlmacen']);
    Route::get('/almacen/listarProductos_almacen', [AlmIngresoProducto2Controller::class, 'listarProductos_almacen']);
    Route::post('/almacen/ingreso-producto2/registrar', [AlmIngresoProducto2Controller::class, 'store']);
    Route::get('/almacen/index', [AlmIngresoProducto2Controller::class, 'index']);
    Route::put('/almacen/ingreso-producto2/update', [AlmIngresoProducto2Controller::class, 'update']);
    Route::put('/almacen/ingreso-producto2/desactivar', [AlmIngresoProducto2Controller::class, 'desactivar']);
    Route::put('/almacen/ingreso-producto2/activar', [AlmIngresoProducto2Controller::class, 'activar']);

    //antiguo---
    Route::get('/almacen/ingreso-producto', [AlmIngresoProductoController::class, 'index']);
    Route::post('/almacen/ingreso-producto/registrar', [AlmIngresoProductoController::class, 'store']);
    Route::put('/almacen/ingreso-producto/actualizar', [AlmIngresoProductoController::class, 'update']);
    Route::put('/almacen/ingreso-producto/desactivar', [AlmIngresoProductoController::class, 'desactivar']);
    Route::put('/almacen/ingreso-producto/activar', [AlmIngresoProductoController::class, 'activar']);
    Route::get('/almacen/ingreso-producto/retornarProductosIngreoAlmacen', [AlmIngresoProductoController::class, 'retornarProductosIngreoAlmacen']);   

    Route::get('/tipodescuento/selecttipodescuento', [ProdTipoDescuentoController::class, 'selectTipoDescuento']);

    Route::get('/proddescuento', [ProdDescuentoController::class, 'index']);
    Route::post('/proddescuento/registrar', [ProdDescuentoController::class, 'store']);
    Route::put('/proddescuento/actualizar', [ProdDescuentoController::class, 'update']);
    Route::put('/proddescuento/desactivar', [ProdDescuentoController::class, 'desactivar']);
    Route::put('/proddescuento/activar', [ProdDescuentoController::class, 'activar']);
    Route::get('/proddescuento/selectdescuento', [ProdDescuentoController::class, 'selectDescuento']);

    Route::post('/ventamaestro/registrarventamaestro', [SerVentaMaestroController::class, 'store']);
    Route::get('/ventasmaestro', [SerVentaMaestroController::class, 'index']);
    Route::put('/ventasmaestro/desactivar', [SerVentaMaestroController::class, 'desactivar']);
    Route::put('/ventasmaestro/registrarventa', [SerVentaMaestroController::class, 'activar']);
   

    //Tienda--------------------------------------------------------------------------------

    //nuevo
    Route::get('/tienda/listaTienda2', [TdaIngresoProducto2Controller::class, 'listaTienda']);
    Route::get('/tienda/index', [TdaIngresoProducto2Controller::class, 'index']);
    Route::get('/tienda/listarProductos_tienda', [TdaIngresoProducto2Controller::class, 'listarProductos_tienda']);
    Route::post('/tienda/ingreso-producto2/registrar', [TdaIngresoProducto2Controller::class, 'store']);
    Route::put('/tienda/ingreso-producto2/update', [TdaIngresoProducto2Controller::class, 'update']);
    Route::put('/tienda/ingreso-producto2/desactivar', [TdaIngresoProducto2Controller::class, 'desactivar']);
    Route::put('/tienda/ingreso-producto2/activar', [TdaIngresoProducto2Controller::class, 'activar']);
    //antiguo
    Route::get('/tienda', [TdaTiendaController::class, 'index']);
    Route::put('/tienda/desactivar', [TdaTiendaController::class, 'desactivar']);
    Route::put('/tienda/activar', [TdaTiendaController::class, 'activar']);
    Route::get('/tienda/ingreso-producto', [TdaIngresoProductoController::class, 'index']);
    Route::post('/tienda/ingreso-producto/registrar', [TdaTiendaController::class, 'store']);
    Route::put('/tienda/ingreso-producto/actualizar', [TdaIngresoProductoController::class, 'update']);
    Route::put('/tienda/ingreso-producto/desactivar', [TdaIngresoProductoController::class, 'desactivar']);
    Route::put('/tienda/ingreso-producto/activar', [TdaIngresoProductoController::class, 'activar']);
   
    //////////////////////////////// Gestion Precio Venta//////////////////////////////////////////
        //---endpoint Inge.Helio
    Route::post('/gestionprecioventa/actualizar-registrar', [GesPreVentaController::class, 'update_store']);
    Route::get('/gestionprecioventa/verificarProductoConPrecio', [GesPreVentaController::class, 'verificarProductoPrecio']);
        //---endpoint Inge.Remberto
    Route::get('/gestionprecioventa2/listarSucursal', [GesPreVenta2Controller::class, 'listarSucursal']);
    Route::get('/gestionprecioventa2', [GesPreVenta2Controller::class, 'index']);
    Route::post('/gestionprecioventa2/registrar', [GesPreVenta2Controller::class, 'store']);
    Route::post('/gestionprecioventa2/actualizar', [GesPreVenta2Controller::class, 'update']);
    Route::get('/gestionprecioventa2/listarLista', [GesPreVenta2Controller::class, 'listarLista']);  
      
   
    /////////////////////////////////////////////Inventario///////////////////////////////////////////////////
    
    Route::get('/ajustes-negativo', [InvAjusteNegativoController::class, 'index']);
    Route::get('/ajustes-negativo/listarTipo', [InvAjusteNegativoController::class, 'listarTipo']);
    Route::get('/ajustes-negativo/listarProductoLineaIngreso', [InvAjusteNegativoController::class, 'listarProductoLineaIngreso']);
    Route::post('/ajustes-negativo/registrar', [InvAjusteNegativoController::class, 'store']);
    Route::put('/ajustes-negativo/actualizar', [InvAjusteNegativoController::class, 'update']);
    Route::put('/ajustes-negativo/desactivar', [InvAjusteNegativoController::class, 'desactivar']);
    Route::put('/ajustes-negativo/activar', [InvAjusteNegativoController::class, 'activar']);
    Route::get('/ajustes-negativo/listarSucursal', [InvAjusteNegativoController::class, 'listarSucursal']);
    Route::get('/ajustes-negativo/retornarProductosIngreso', [InvAjusteNegativoController::class, 'retornarProductosIngreso']);

    Route::get('/ajustes-positivo', [InvAjustePositivoController::class, 'index']);
    Route::get('/ajustes-positivo/listarTipo', [InvAjustePositivoController::class, 'listarTipo']);
    Route::get('/ajustes-positivo/listarProductoLineaIngreso', [InvAjustePositivoController::class, 'listarProductoLineaIngreso']);
    Route::post('/ajustes-positivo/registrar', [InvAjustePositivoController::class, 'store']);
    Route::put('/ajustes-positivo/actualizar', [InvAjustePositivoController::class, 'update']);
    Route::put('/ajustes-positivo/desactivar', [InvAjustePositivoController::class, 'desactivar']);
    Route::put('/ajustes-positivo/activar', [InvAjustePositivoController::class, 'activar']);
    Route::get('/ajustes-positivo/listarSucursal', [InvAjustePositivoController::class, 'listarSucursal']);
    Route::get('/ajustes-positivo/retornarProductosIngreso', [InvAjustePositivoController::class, 'retornarProductosIngreso']);
    Route::get('/ajustes-positivo/retornarProductosIngresoCero', [InvAjustePositivoController::class, 'retornarProductosIngresoCero']);
    Route::put('/ajustes-positivo/actualizarTdaAlm', [InvAjustePositivoController::class, 'updateTdaAlm']);   

    Route::get('/traspaso', [InvTraspasoController::class, 'index']);
    Route::get('/traspaso/listarSucursal', [InvTraspasoController::class, 'listarSucursal']);
    Route::get('/traspaso/listarProductoLineaIngreso', [InvTraspasoController::class, 'listarProductoLineaIngreso']);
    Route::post('/traspaso/registrar', [InvTraspasoController::class, 'store']);
    Route::put('/traspaso/desactivar', [InvTraspasoController::class, 'desactivar']);
    Route::put('/traspaso/activar', [InvTraspasoController::class, 'activar']);
    Route::get('/traspaso/retornarProductosIngreso', [InvTraspasoController::class, 'retornarProductosIngreso']);
    Route::put('/traspaso/actualizar', [InvTraspasoController::class, 'update']);
    Route::put('/traspaso/activarListo', [InvTraspasoController::class, 'activarListo']);
    Route::put('/traspaso/desactivarListo', [InvTraspasoController::class, 'desactivarListo']);

    Route::get('/recepcion', [InvRecepcionController::class, 'index']);
    Route::get('/recepcion/listarSucursal', [InvRecepcionController::class, 'listarSucursal']);   
    Route::get('/recepcion/listarTraspaso', [InvRecepcionController::class, 'listarTraspaso']); 
    Route::get('/recepcion/listarRetornoTraspaso', [InvRecepcionController::class, 'listarRetornoTraspaso']); 
    Route::post('/recepcion/registrar', [InvRecepcionController::class, 'store']);
    Route::put('/recepcion/actualizar', [InvRecepcionController::class, 'update']); 
    Route::put('/recepcion/desactivar', [InvRecepcionController::class, 'desactivar']);
    Route::put('/recepcion/activar', [InvRecepcionController::class, 'activar']);
   
    Route::get('/procesar-traspaso', [InvProcesarTraspasoController::class, 'index']);
    Route::get('/procesar-traspaso/listarSucursal', [InvProcesarTraspasoController::class, 'listarSucursal']);
    Route::get('/procesar-traspaso/listarUsuario', [InvProcesarTraspasoController::class, 'listarUsuario']); 

    //---gestor stock
    Route::get('/gestor-stock/listarDistribuidor', [InvGestionStockController::class, 'get_distribuidor_gesSctock']);
    Route::get('/gestor-stock/listarGestorStockModal', [InvGestionStockController::class, 'getGestorStockModal']);   
    Route::get('/gestor-stock/listarAlertaModalSuperior', [InvGestionStockController::class, 'alerta_modal_parte_superior']); 
    Route::get('/gestor-stock/listar_Producto_x_distribuidor', [InvGestionStockController::class, 'getProducto_x_distribuidor']);   
    Route::post('/gestor-stock/registrar_naranja', [InvGestionStockController::class, 'register_modal']);  
    Route::get('/gestor-stock/saldoCero', [InvGestionStockController::class, 'get_modal_saldo_cero']);
    Route::get('/gestor-stock/index', [InvGestionStockController::class, 'index']);
    Route::put('/gestor-stock/desactivar', [InvGestionStockController::class, 'desactivar']);
    Route::put('/gestor-stock/activar', [InvGestionStockController::class, 'activar']);
    Route::get('/gestor-stock/listarModalQuery', [InvGestionStockController::class, 'queryModaltop']);  
    Route::get('/gestor-stock/listarAlias', [InvGestionStockController::class, 'alias']); 
    Route::post('/gestor-stock/modificarAlias', [InvGestionStockController::class, 'modificarAlias']);
    Route::get('/gestor-stock/stockMedio', [InvGestionStockController::class, 'listarStockMedio']);    
    
    //---configuracion stock 
    Route::post('/configuracion-stock/añadirBitacora', [InvConfiguracionStockController::class, 'storeBitacora_user_x_sucursal']);
    Route::get('/configuracion-stock/listarTabla', [InvConfiguracionStockController::class, 'get_tabla_accion_stock']);   
    Route::put('/configuracion-stock/cargardatoSincro', [InvConfiguracionStockController::class, 'updateSincro']);  
    Route::get('/configuracion-stock/listarSincro', [InvConfiguracionStockController::class, 'get_sincro_ges_stock']);  
    
    //---autogestion stock
    Route::get('/auto-gestion-stock/listarGestorStock', [InvAutoGestionStockController::class, 'getGestorStockModal']);    
    Route::get('/auto-gestion-stock/listarAlertaModalSuperior', [InvAutoGestionStockController::class, 'alerta_modal_parte_superior']);   
    Route::get('/auto-gestion-stock/listarDistribuidor', [InvAutoGestionStockController::class, 'getDistribuidor']);
    Route::get('/auto-gestion-stock/listar_Producto_x_distribuidor', [InvAutoGestionStockController::class, 'getProducto_x_distribuidor']);   
    Route::get('/auto-gestion-stock/listarIndiceVenta', [InvAutoGestionStockController::class, 'getIndiceConsumoXventa']);  
    Route::get('/auto-gestion-stock/listarIndicePrecio', [InvAutoGestionStockController::class, 'getIndiceConsumoXprecio']);    
    
    //---auto proceso TTR 
    Route::get('/auto-proceso/listarTablaConfig', [InvAutoTtrController::class, 'getTablaConfig_tg']);  
    Route::get('/auto-proceso/listarOperacionAuto', [InvAutoTtrController::class, 'getGoToRunOperacionAuto']);      
       
    //--inventario_inicial
    Route::get('/inventario-inial/listarSelectProducto', [InvInventarioInicialController::class, 'getSelectProducto']);  
    Route::post('/inventario-inial/registrar', [InvInventarioInicialController::class, 'store']);    
    Route::get('/inventario-inial/index', [InvInventarioInicialController::class, 'index']);  

    //--inventario periodo
    Route::post('/inventario-periodo/registrar', [InvGestionInventarioPeriodoUnoController::class, 'store']); 
    Route::get('/inventario-periodo/listarInicio', [InvGestionInventarioPeriodoUnoController::class, 'index']); 
    Route::get('/inventario-periodo/listarLinea  ', [InvGestionInventarioPeriodoUnoController::class, 'getLinea']); 
    Route::get('/inventario-periodo/listarProducto', [InvGestionInventarioPeriodoUnoController::class, 'getProducto']); 
    Route::post('/inventario-periodo/bloquear', [InvGestionInventarioPeriodoUnoController::class, 'bloquear_linea']); 
    Route::post('/inventario-periodo/registro_0_0', [InvGestionInventarioPeriodoUnoController::class, 'store_2']); 
    Route::get('/inventario-periodo/listarBloqueo_1', [InvGestionInventarioPeriodoUnoController::class, 'getBloqueo_1']); 
    Route::get('/inventario-periodo/listarTabla_dos', [InvGestionInventarioPeriodoUnoController::class, 'getTabla_dos']); 
    Route::get('/inventario-periodo/listarTabla_tres', [InvGestionInventarioPeriodoUnoController::class, 'getTabla_tres']); 
    Route::post('/inventario-periodo/terminarProceso', [InvGestionInventarioPeriodoUnoController::class, 'end_proceso']);
    Route::put('/inventario-periodo/terminarProceso_continuar', [InvGestionInventarioPeriodoUnoController::class, 'end_proceso_continue']);
     Route::get('/inventario-periodo/listarModalData', [InvGestionInventarioPeriodoUnoController::class, 'get_modal_data']); 
    Route::put('/inventario-periodo/cambioEstado', [InvGestionInventarioPeriodoUnoController::class, 'changeEstado']);
    Route::post('/inventario-periodo/registro_ajuste_n_p', [InvGestionInventarioPeriodoUnoController::class, 'register_ajuste_n_p']);
    

    //--metodo abc
    Route::get('/inventario-metodo-abc/listarInicio', [InvMetodoABCController::class, 'index']); 
    
      
    /////////////////////////////////LOGISTICO///////////////////////////////////////
    Route::get('/vehiculo/listarSucursal', [LogVehiculoController::class, 'listarSucursal']);
    Route::get('/vehiculo/listarUsuario', [LogVehiculoController::class, 'listarUsuario']);
    Route::post('/vehiculo/registrar', [LogVehiculoController::class, 'store']);
    Route::get('/vehiculo', [LogVehiculoController::class, 'index']);
    Route::put('/vehiculo/desactivar', [LogVehiculoController::class, 'desactivar']);
    Route::put('/vehiculo/activar', [LogVehiculoController::class, 'activar']);
    Route::put('/vehiculo/actualizar', [LogVehiculoController::class, 'update']);
    Route::post('/vehiculo/asignar', [LogVehiculoController::class, 'asignar']);
    Route::get('/vehiculo/listarAsignar', [LogVehiculoController::class, 'listarAsignar']);
    
    Route::get('/traslado/listarSucursal', [LogTrasladoController::class, 'listarSucursal']);    
    Route::get('/traslado/listarTraspaso', [LogTrasladoController::class, 'listarTraspaso']);  
    Route::get('/traslado/listarUsuario', [LogTrasladoController::class, 'listarUsuario']);  
    Route::get('/traslado/listarVehiculo', [LogTrasladoController::class, 'listarVehiculo']); 
    Route::get('/traslado/listarRetornoTraspaso', [LogTrasladoController::class, 'listarRetornoTraspaso']); 
    Route::post('/traslado/registrar', [LogTrasladoController::class, 'store']); 
    Route::get('/traslado/repetidor', [LogTrasladoController::class, 'repetidor']); 
    Route::get('/traslado', [LogTrasladoController::class, 'index']); 
    Route::put('/traslado/desactivar', [LogTrasladoController::class, 'desactivar']);
    Route::put('/traslado/activar', [LogTrasladoController::class, 'activar']);
    Route::put('/traslado/actualizar', [LogTrasladoController::class, 'update']);

    //////////////////////////////////////////////DIRECTORIO///////////////////////////////////////////////////   
    //---------cliente
    Route::post('/directorio/registrar', [DirClienteController::class, 'store']);
    Route::get('/directorio', [DirClienteController::class, 'index']); 
    Route::put('/directorio/desactivar', [DirClienteController::class, 'desactivar']);
    Route::put('/directorio/activar', [DirClienteController::class, 'activar']);
    Route::put('/directorio/actualizar', [DirClienteController::class, 'update']);
    Route::get('/directorio/getMovimientoCliente', [DirClienteController::class, 'listarMovimientosCliente']);     
    //---------proveedor
    Route::get('/proveedor/get', [DirProveedorController::class, 'cliente']);
    Route::post('/proveedor/registrar', [DirProveedorController::class, 'store']);    
    Route::get('/proveedor/listarProveedor', [DirProveedorController::class, 'index']);
    Route::post('/proveedor/editar', [DirProveedorController::class, 'update']);  
    Route::put('/proveedor/desactivar', [DirProveedorController::class, 'desactivar']);  
    Route::put('/proveedor/activar', [DirProveedorController::class, 'activar']);  
    //---------distribuidor
    Route::get('/distribuidor/getLinea', [DirDistribuidorController::class, 'listarLinea']); 
    Route::post('/distribuidor/registrar', [DirDistribuidorController::class, 'store']);   
    Route::get('/distribuidor/listarDistribuidor', [DirDistribuidorController::class, 'index']);
    Route::post('/distribuidor/editar', [DirDistribuidorController::class, 'update']);  
    Route::put('/distribuidor/desactivar', [DirDistribuidorController::class, 'desactivar']);  
    Route::put('/distribuidor/activar', [DirDistribuidorController::class, 'activar']); 
     
    /////////////////////////////////////////////////VENTAS_PRODCUTOS///////////////////////////////////////////////////////    
    Route::get('/gestor_ventas/listarUsuario', [VenGestorVentaController::class, 'listarUsuario']);
    Route::get('/gestor_ventas/listarUsuarioRetorno', [VenGestorVentaController::class, 'listarUsuarioRetorno']);
    Route::get('/gestor_ventas/get_sucusal', [VenGestorVentaController::class, 'get_sucusal']);
    Route::get('/gestor_ventas/listarDescuentos_listas', [VenGestorVentaController::class, 'listarDescuentos_listas']);
    Route::get('/gestor_ventas/listarDescuento_Tipo_tabla', [VenGestorVentaController::class, 'listarDescuento_Tipo_tabla']); 
    Route::post('/gestor_ventas/venta', [VenGestorVentaController::class, 'venta']);
    Route::get('/gestor_ventas/venta/pdf', [VenGestorVentaController::class, 'venta']);
    Route::get('/gestor_ventas/venta/pdf2', [VenGestorVentaController::class, 'mostrarPDF']);
    Route::get('/gestor_ventas/verificador_dosificacion_o_facturacion', [VenGestorVentaController::class, 'verificador_dosificacion_o_facturacion']);    
    Route::get('/gestor_ventas/tieneApertura', [VenGestorVentaController::class, 'tieneApertura']);
    Route::get('/gestor_ventas/get_producto_bloque', [VenGestorVentaController::class, 'get_producto_bloque']);   
    Route::get('/gestor_ventas/tipoCajaV2', [VenGestorVentaController::class, 'tipo_caja_v2']);    
    

        //*****SIAT FACTURACION VENTAS */
        Route::post('/gestor_ventas/ventaFacturaSiat', [VenGestorVentaController::class, 'ventaFacturaSiat']);
        Route::get('/gestor_ventas/pago_ex', [VenGestorVentaController::class, 'tipoPago']);    
       Route::post('/gestor_ventas/facturaNparaNcasos', [VenGestorVentaController::class, 'facturaNparaNcasos']);  

    //mostrar venta,re-imprimir,anular
    Route::get('/detalle_venta_2/index', [VenGestorVentaVistaController::class, 'index']);
    Route::get('/detalle_venta_2/re_imprecion',[VenGestorVentaVistaController::class, 're_imprecion']);
    Route::get('/detalle_venta_2/verCliente_x_venta', [VenGestorVentaVistaController::class, 'verCliente_x_venta']);
    Route::post('/detalle_venta_2/desactivar', [VenGestorVentaVistaController::class, 'desactivar']);
    Route::get('/detalle_venta_2/factura_dosificacion', [VenGestorVentaVistaController::class, 'factura_dosificacion']); 
    Route::get('/detalle_venta_2/re_imprecion_siat', [VenGestorVentaVistaController::class, 'get_data_factura_siat']); 
    Route::get('/detalle_venta_2/listarTipoCaja', [VenGestorVentaVistaController::class, 'get_tipo_caja']); 
    Route::get('/detalle_venta_2/listarOperacionGeneral', [VenGestorVentaVistaController::class, 'get_operacion_general']); 
    Route::get('/detalle_venta_2/listarEstadoFacturaSiat', [VenGestorVentaVistaController::class, 'get_estado_factura_siat']); 
    
    
    //caducidad---
    Route::get('/caducida/index', [VenCaducidadController::class, 'index']);
    Route::put('/caducida/prioridad', [VenCaducidadController::class, 'prioridad']); 
    Route::post('/caducida/darDeBaja', [VenCaducidadController::class, 'darDeBaja']);

    //venta transaccion---
    Route::get('/ven_trasnferencia/listarInicio', [VenTrasferenciaController::class, 'index']);
    Route::put('/ven_trasnferencia/modificar', [VenTrasferenciaController::class, 'update']);

    Route::post('/prospeto/crear', [VenProspectoController::class, 'store']);
    Route::get('/prospeto/index', [VenProspectoController::class, 'index']);
    Route::put('/prospeto/modificar', [VenProspectoController::class, 'update']); 
    Route::put('/prospeto/activar', [VenProspectoController::class, 'activar']); 
    Route::put('/prospeto/desactivar', [VenProspectoController::class, 'desactivar']); 

    //pruebas    
    Route::post('/siat/enviarXML_2', [SiatJsonXmlController::class, 'store']);
    Route::get('/siat/inicio_xml_2', [SiatJsonXmlController::class, 'index']);   
    Route::put('/siat/actualizarXML_2', [SiatJsonXmlController::class, 'update']);
    Route::post('/siat/eliminarXML_2', [SiatJsonXmlController::class, 'destroy']);
    Route::get('/siat/hacer_prueba_siat', [SiatJsonXmlController::class, 'makePruebaSiat']);   
    //////////////////////////////////////////////////CAJA/////////////////////////////////////////////////////////////////////
    
    //moneda--
    Route::get('/moneda/listarNacionalidad', [CajaMonedaController::class, 'listarNacionalidad']);
    Route::get('/moneda/index', [CajaMonedaController::class, 'index']);
    Route::post('/moneda/store', [CajaMonedaController::class, 'store']);
    Route::post('/moneda/actualizar', [CajaMonedaController::class, 'actualizar']); 
    Route::post('/moneda/activar', [CajaMonedaController::class, 'activar']); 
    Route::post('/moneda/desactivar', [CajaMonedaController::class, 'desactivar']);    

    //Apertura_cierre
    Route::get('/apertura_cierre/verificador_moneda_sistemas', [CajaAperturaCierreController::class, 'verificador_moneda_sistemas']);  
    Route::get('/apertura_cierre/cajaAnteriror', [CajaAperturaCierreController::class, 'cajaAnteriror']); 
    Route::post('/apertura_cierre/store', [CajaAperturaCierreController::class, 'store']);  
    Route::get('/apertura_cierre/index', [CajaAperturaCierreController::class, 'index']);  
    Route::get('/apertura_cierre/monedaModal', [CajaAperturaCierreController::class, 'monedaModal']);  
    Route::post('/apertura_cierre/cierre', [CajaAperturaCierreController::class, 'cierre_store']);  
    Route::get('/apertura_cierre/get_operacion', [CajaAperturaCierreController::class, 'suma_operacion_v2']); 
    Route::get('/apertura_cierre/listarCaja_usuario', [CajaAperturaCierreController::class, 'getCaja_x_usuario']); 
    Route::get('/apertura_cierre/modal_apertura', [CajaAperturaCierreController::class, 'getModalApertura']);     
    Route::get('/apertura_cierre/listarImpTrans', [CajaAperturaCierreController::class, 'getImpTrans']); 
    Route::post('/apertura_cierre/sobrante_auto', [CajaAperturaCierreController::class, 'createSobrante_auto']); 
    Route::get('/apertura_cierre/listarArqueoLista', [CajaAperturaCierreController::class, 'get_arqueo_list']);  
     Route::get('/apertura_cierre/verConfiguracionCaja', [CajaAperturaCierreController::class, 'get_configuracion_caja']); 
     Route::put('/apertura_cierre/activarDesactivar_v2', [CajaAperturaCierreController::class, 'activar_desactivar_v2']); 
         
    //entrada_salida
    Route::post('/entrada_salida/store', [CajaEntradaSalidaController::class, 'store']); 
    Route::get('/entrada_salida/index', [CajaEntradaSalidaController::class, 'index']); 
    Route::post('/entrada_salida/validate-password', [CajaEntradaSalidaController::class, 'validatePassword']);
    Route::get('/entrada_salida/getmoneda', [CajaEntradaSalidaController::class, 'getmoneda']); 
    Route::get('/entrada_salida/monedaModal_vista', [CajaEntradaSalidaController::class, 'monedaModal_vista']);   
    Route::get('/entrada_salida/getlimite', [CajaEntradaSalidaController::class, 'listar_limite']);  
    
    //transaccion-----
    Route::get('/transaccion/cuenta_salida', [CajaTransaccionController::class, 'get_cuenta_salida']); 
    Route::post('/transaccion/registrar', [CajaTransaccionController::class, 'store']);  
    Route::get('/transaccion/listar_', [CajaTransaccionController::class, 'index']); 
    Route::post('/transaccion/editar', [CajaTransaccionController::class, 'update']);  
    Route::get('/transaccion/show', [CajaTransaccionController::class, 'show']);   
    
    //crear cajas------
    Route::post('/caja_crear/registrar', [CajaCreacionController::class, 'store']);
    Route::get('/caja_crear/listarInicio', [CajaCreacionController::class, 'index']); 
    Route::put('/caja_crear/activar', [CajaCreacionController::class, 'activar']); 
    Route::put('/caja_crear/desactivar', [CajaCreacionController::class, 'desactivar']);  
    Route::put('/caja_crear/editar', [CajaCreacionController::class, 'update']);  

    //modificar cajas------
    Route::get('/caja_modificar/listarInicio', [CajaModificacionController::class, 'index']); 
    Route::post('/caja_modificar/registrar', [CajaModificacionController::class, 'store']);
    Route::get('/caja_modificar/ver_arqueo', [CajaModificacionController::class, 'show']); 
    
    //////////////////////////////////////////////////EGRESOS///////////////////////////////////////////////////
    
    //inversiones-----
    Route::get('/inversion/getCliente', [EgrInversionController::class, 'listarDistribuidor']); 
    Route::post('/inversion/crear', [EgrInversionController::class, 'store']);  
    Route::get('/inversion/listarInicio', [EgrInversionController::class, 'index']); 
    Route::post('/inversion/editar', [EgrInversionController::class, 'update']); 
    Route::put('/inversion/activar', [EgrInversionController::class, 'activar']); 
    Route::put('/inversion/desactivar', [EgrInversionController::class, 'desactivar']); 
    Route::get('/inversion/verproducto', [EgrInversionController::class, 'getProducto']); 
    Route::get('/inversion/producto_array', [EgrInversionController::class, 'getProducto_array']);    
       
    //gastos--------
    Route::get('/gasto/getCliente', [EgrGastoController::class, 'listarProveedor']); 
    Route::post('/gasto/crear', [EgrGastoController::class, 'store']);  
    Route::get('/gasto/listarInicio', [EgrGastoController::class, 'index']); 
    Route::post('/gasto/editar', [EgrGastoController::class, 'update']); 
    Route::put('/gasto/activar', [EgrGastoController::class, 'activar']); 
    Route::put('/gasto/desactivar', [EgrGastoController::class, 'desactivar']); 

    //tesoreria----------
    Route::get('/tesoreria/getTesoreria', [EgrTesoreriaController::class, 'getTesoreria']);
    Route::post('/tesoreria/crear', [EgrTesoreriaController::class, 'store']); 
    Route::get('/tesoreria/listarInicio', [EgrTesoreriaController::class, 'index']); 
    Route::post('/tesoreria/editar', [EgrTesoreriaController::class, 'update']);  
    
    ///////////////////////////////////SIAT///////////////////////////////////////////////
   
    //Configuracion siat---------------
    Route::get('/siat/configuracion', [SiatConfiguracionController::class, 'index_general']);   
    Route::post('/siat/crear_configuracion', [SiatConfiguracionController::class, 'update_general']);
    Route::get('/siat/listar_catalogo', [SiatConfiguracionController::class, 'catalagos']); 
    Route::get('/siat/listar_emision', [SiatConfiguracionController::class, 'excel_emision']); 
    Route::post('/siat/subir_excel', [SiatConfiguracionController::class, 'upload_exe']); 
    Route::post('/siat/verificador_llave', [SiatConfiguracionController::class, 'verificationKey']); 
    Route::get('/siat/listarListaSiat', [SiatConfiguracionController::class, 'get_list_siat']); 
    Route::post('/siat/cargarListaSiat', [SiatConfiguracionController::class, 'upload_list_siat']); 
    Route::post('/siat/cargar_todo', [SiatConfiguracionController::class, 'upload_all']); 
     Route::get('/siat/listarTablaList_siat', [SiatConfiguracionController::class, 'getTablaList_siat']); 
    Route::put('/siat/modificarTablaSiatConfiguracion', [SiatConfiguracionController::class, 'updateTablaSiatConfiguracion']); 
     Route::put('/siat/modificarContigenciaSiatConfiguracion', [SiatConfiguracionController::class, 'updateContigenciaSiatConfiguracion']); 
      Route::put('/siat/hacer_cambiarTipoEnvio', [SiatConfiguracionController::class, 'do_cambiarTipoEnvio']);  
      Route::put('/siat/modificarVersionFacturacionSiatConfiguracion', [SiatConfiguracionController::class, 'do_versionFacturacionSiatConfiguracion']);    
  
        //endpoint--
        Route::post('/siat/crear_endpoint', [SiatEndpointController::class, 'crearEndPoint']);  
        Route::get('/siat/index_endpoint', [SiatEndpointController::class, 'index']); 
        Route::put('/siat/editar_endpoint', [SiatEndpointController::class, 'editarEndPoint']);         
    //Sucursal siat---------------   
    Route::get('/siat_su/departamento_siat', [SiatSucursalController::class, 'departamento_siat']);  
    Route::get('/siat_su/sucursal_siat', [SiatSucursalController::class, 'sucursal_siat']);  
    Route::post('/siat_su/crear', [SiatSucursalController::class, 'store']);
    Route::get('/siat_su/listarInicio', [SiatSucursalController::class, 'index']); 
    Route::get('/siat_su/sucursal_siat_ver', [SiatSucursalController::class, 'listar_sucursal_siat']);  
    Route::put('/siat_su/activar', [SiatSucursalController::class, 'activar']); 
    Route::put('/siat_su/desactivar', [SiatSucursalController::class, 'desactivar']); 
    Route::put('/siat_su/actualizar', [SiatSucursalController::class, 'update']);    

    //CUIS / CUFD----------------
    Route::get('/siat_cuis_cufd/inicio', [SiatCuisCufdControlador::class, 'index']); 
    Route::get('/siat_cuis_cufd/siat_config', [SiatCuisCufdControlador::class, 'siat_fig']);  
    Route::get('/siat_cuis_cufd/cuis', [SiatCuisCufdControlador::class, 'solicitarCuis']); 
    Route::post('/siat_cuis_cufd/insertar_cuis', [SiatCuisCufdControlador::class, 'crear_cuis']);
    Route::get('/siat_cuis_cufd/cerrarOperaciones', [SiatCuisCufdControlador::class, 'get_cancelar_operacion']);   
    Route::get('/siat_cuis_cufd/forzar_cerrarOperaciones', [SiatCuisCufdControlador::class, 'get_forzar_cancelar_operacion']);  
    Route::post('/siat_cuis_cufd/eliminar_operaciones_V', [SiatCuisCufdControlador::class, 'eliminar_operaciones']); 
    Route::post('/siat_cuis_cufd/insertar_cufd', [SiatCuisCufdControlador::class, 'solicitarCudf']); 
    Route::post('/siat_cuis_cufd/perdirCufd_all', [SiatCuisCufdControlador::class, 'perdirCufd_all']);  
    Route::post('/siat_cuis_cufd/perdirCuis_all', [SiatCuisCufdControlador::class, 'perdirCuis_all']); 
    Route::get('/siat_cuis_cufd/listarCierreFueraXD', [SiatCuisCufdControlador::class, 'get_cierre_fuera_sucursal_XD']);      
    Route::get('/siat_cuis_cufd/listarCierrePuntoVentaXD', [SiatCuisCufdControlador::class, 'get_cierre_punto_venta_XD']);         
    
    //emisor-----------------------
    Route::get('/siat_emisor/listar_siat_sucursal', [SiatEmisorController::class, 'siat_sucursal']); 
    Route::get('/siat_emisor/solicitar_regiPunV', [SiatEmisorController::class, 'registrarPuntoV']);     
    Route::post('/siat_emisor/crear', [SiatEmisorController::class, 'store']); 
    Route::get('/siat_emisor/listar_caja', [SiatEmisorController::class, 'listar_caja']);   
    Route::get('/siat_emisor/listar_inicio', [SiatEmisorController::class, 'index']);    
    Route::put('/siat_emisor/subir_caja', [SiatEmisorController::class, 'update_caja']); 
    Route::put('/siat_emisor/quitar_caja', [SiatEmisorController::class, 'modificar_nul_caja']); 
    Route::get('/siat_emisor/consultar_PuntoV_siat', [SiatEmisorController::class, 'consultar_PV_siat']);   
    Route::get('/siat_emisor/cerrar_puntoVenta', [SiatEmisorController::class, 'cerrarPV']); 
    Route::post('/siat_emisor/eliminar_puntoVenta', [SiatEmisorController::class, 'eliminarPV']);
    Route::post('/siat_emisor/insertar_cuis', [SiatEmisorController::class, 'crear_cuis']);  
    Route::post('/siat_emisor/eliminar_operaciones_V', [SiatEmisorController::class, 'eliminar_operaciones']); 
    Route::put('/siat_emisor/desactivarActivarTabla', [SiatEmisorController::class, 'desactivateActivarTabla']);  
    Route::put('/siat_emisor/eliminarCaja_v2', [SiatEmisorController::class, 'deleteCaja_v2']); 
    Route::get('/siat_emisor/recuperarCaja', [SiatEmisorController::class, 'recuperar_caja']); 
    Route::post('siat_emisor/reallizarRecuperacion_XD', [SiatEmisorController::class, 'doing_lizar_recuperacion_XD']);  
    Route::put('/siat_emisor/forzarCuis', [SiatEmisorController::class, 'does_forzar_cuis']);
    
   
    
    //sincronizacion siat----------------
    Route::put('/siat_sincronizacion/manual_automatico', [SiatSincronizacionController::class, 'activarModo']);
    Route::get('/siat_sincronizacion/listar_emisor', [SiatSincronizacionController::class, 'emisor']);  
    Route::get('/siat_sincronizacion/auto_s', [SiatSincronizacionController::class, 'auto_sincro']);   
    Route::get('/siat_sincronizacion/sincronizar_manual_automatico', [SiatSincronizacionController::class, 'sincronizar_m_a']);  
    Route::put('/siat_sincronizacion/activar', [SiatSincronizacionController::class, 'activar']); 
    Route::put('/siat_sincronizacion/desactivar', [SiatSincronizacionController::class, 'desactivar']);
    Route::put('/siat_sincronizacion/cambiarConfiguracion', [SiatSincronizacionController::class, 'cambiarConfiguracion']);    
    Route::get('/siat_sincronizacion/iniciarAutomatizacion', [SiatSincronizacionController::class, 'iniciarAutomatizacion']);  
     Route::get('/siat_sincronizacion/listarDetalleSincro', [SiatSincronizacionController::class, 'getDetalleSincro']); 
     Route::put('/siat_sincronizacion/hacerSicronizacion1x1', [SiatSincronizacionController::class, 'does_sicronizacion1x1']);    
    
    Route::post('/siat_sincronizacion/parametros', [SiatParamatrosSincronizacionController::class, 'store']); 
    Route::get('/siat_sincronizacion/listarInicio', [SiatParamatrosSincronizacionController::class, 'index']); 
      Route::get('/siat_sincronizacion/ejecutarScheduler', [SiatParamatrosSincronizacionController::class, 'execute_Scheduler']); 

    
    //Homologacion siat 
    Route::get('/siat_homologacion/listarLista', [SiatHomologacionController::class, 'getCodigoActividadProducto']);
    Route::get('/siat_homologacion/listarProdH', [SiatHomologacionController::class, 'getProductoHomo']);
    Route::post('/siat_homologacion/añadir', [SiatHomologacionController::class, 'store']); 
    Route::get('/siat_homologacion/listarInicio', [SiatHomologacionController::class, 'index']);    
    Route::post('/siat_homologacion/desactivar', [SiatHomologacionController::class, 'desactivar']); 
    Route::get('/siat_homologacion/listarRubro', [SiatHomologacionController::class, 'getRubro']);
    Route::put('/siat_homologacion/limpiarXD', [SiatHomologacionController::class, 'clearXD']); 
    //eventos siat
    Route::get('/siat_eventos/listarEmisorAndSector', [SiatEventoController::class, 'getEmisorAndSector']);
    Route::get('/siat_eventos/listarInicio', [SiatEventoController::class, 'index']);
    Route::get('/siat_eventos/listarQueryModal_1', [SiatEventoController::class, 'getQueryModal_1']);    
    Route::post('/siat_eventos/enviarContingencia', [SiatEventoController::class, 'sendContingencia']);
    Route::get('/siat_eventos/consultarEventoSiat', [SiatEventoController::class, 'getEventoSiat']);
    Route::get('/siat_eventos/listarModalSucuralSiatPunto', [SiatEventoController::class, 'getModalSucuralSiatPunto']); 
    Route::post('/siat_eventos/enviarEventoManual', [SiatEventoController::class, 'sendEventoManual']);
    Route::get('/siat_eventos/listarModal_datos_adcionales', [SiatEventoController::class, 'getModal_datos_adcionales']);   
    Route::get('/siat_eventos/listarAutmo_select', [SiatEventoController::class, 'getAutmo_select']);   
    Route::get('/siat_eventos/listarEventoSignificativoPaquete', [SiatEventoController::class, 'getEvento_significativo_paquete']); 
    Route::put('/siat_eventos/cambioEstadoEvento', [SiatEventoController::class, 'cambio_estado_evento']);
    Route::put('/siat_eventos/enviarPaquetes', [SiatEventoController::class, 'send_paquetes']);
    Route::put('/siat_eventos/enviarValidacion_2', [SiatEventoController::class, 'send_validacion_2']);
    Route::put('/siat_eventos/anulacionReversion', [SiatEventoController::class, 'anulacion_reversion']);
    Route::get('/siat_eventos/listarMotivo', [SiatEventoController::class, 'get_motivo']);  
    Route::get('/siat_eventos/estadoFacturaSiat', [SiatEventoController::class, 'status_factura_siat']);  
    Route::get('/siat_eventos/qrSiat', [SiatEventoController::class, 'qr_siat']);    
    
    Route::post('/envio/enviar-correo', [envioController::class, 'enviarFacturaCorreo']);
    
         
});
