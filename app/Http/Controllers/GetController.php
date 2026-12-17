<?php

namespace App\Http\Controllers;

use App\Models\Adm_AsigMasSucursales;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GetController extends Controller
{
    //********para listar si tiene permiso editar y activar
    public function permisos_editar_activar(Request $request){
        $iduserrolesuc=session('iduserrolesuc');
        $user_1 = Auth()->user()->id;
        $user_2 = Auth()->user()->name;
   $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
            $resultadoConsulta = [
                ['id' => 1, 'edit' => 1, 'activar' => 1]
            ];
            return $resultadoConsulta;           
        }else{
        // $idsucursal=session('idsuc');
       // $nomsucursal=session('nomsucursal');
       //dd(session()->all());
       $resultadoConsulta = DB::table('adm__user_role_sucursals as aur')
       ->leftJoin('adm__asig_permiso_e_a_s as aap', 'aap.id_user_role_sucu', '=', 'aur.iduser')
       ->where('aur.activo', '=', 1)
       ->where('aur.id', '=', $iduserrolesuc)
       ->select('aur.id as id', 'aap.edit as edit', 'aap.activar as activar')
       ->get();
       return $resultadoConsulta;
        }      
    }



    //******************************permisos para ver lista por defecto */
        public function listarSucursal()
        {
            $idsuc = session('idsuc');
            $user_1 = Auth()->user()->id;
            $asignaciones = Adm_AsigMasSucursales::where('id_user_role_sucu', $user_1)->get();
            $where1 = ''; // Definir $where1 con un valor predeterminado
            $where2 = ''; // Definir $where2 con un valor predeterminado
        
            if ($asignaciones->count() > 0) {
    
            $codigos = [];
            foreach ($asignaciones as $asignacion) {
            $codigos[] = "'" . $asignacion->cod . "'"; // Agregar comillas simples alrededor de cada valor
            }
            $where1 = 'tda__tiendas.codigo IN (' . implode(',', $codigos) . ')';
            $where2 = 'aa.codigo IN (' . implode(',', $codigos) . ')';
            // No es necesario hacer nada si hay asignaciones
            } else {
            // Modificar $where solo si no hay asignaciones
            $where1 = "(ass.id = $idsuc)";
            $where2 = "(ass.id = $idsuc)";
            }
                $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
                $tiendas = DB::table('tda__tiendas')
                ->join('adm__sucursals as ass', 'tda__tiendas.idsucursal', '=', 'ass.id')
                ->select(
                'tda__tiendas.id as id_tienda',
                DB::raw('NULL as id_almacen'),
                'tda__tiendas.codigo',
                'ass.razon_social',
                'ass.razon_social as sucursal',
                'ass.cod as codigoS',
                DB::raw('"Tienda" as tipoCodigo'),
                'tda__tiendas.id AS id_tienda_almacen',
                'ass.id AS id_sucursal'
        );

$almacenes = DB::table('alm__almacens as aa')
    ->join('adm__sucursals as ass', 'ass.id', '=', 'aa.idsucursal')
    ->select(
        DB::raw('NULL as id_tienda'),
        'aa.id as id_almacen',
        'aa.codigo',
        'aa.nombre_almacen as razon_social',
        'ass.razon_social as sucursal',
        'ass.cod as codigoS',
        DB::raw('"Almacen" as tipoCodigo'),
        'aa.id AS id_tienda_almacen',
        'ass.id AS id_sucursal'
    );

$result = $tiendas->unionAll($almacenes)->get();
}   
    else
        {
            
        $tiendas = DB::table('tda__tiendas')
        ->join('adm__sucursals as ass', 'tda__tiendas.idsucursal', '=', 'ass.id')
        ->select(
        'tda__tiendas.id as id_tienda',
        DB::raw('NULL as id_almacen'),
        'tda__tiendas.codigo',
        'ass.razon_social',
        'ass.razon_social as sucursal',
        'ass.cod as codigoS',
        DB::raw('"Tienda" as tipoCodigo'),
        'tda__tiendas.id AS id_tienda_almacen',
        'ass.id AS id_sucursal'
        )
        ->whereRaw($where1);

        $almacenes = DB::table('alm__almacens as aa')
        ->join('adm__sucursals as ass', 'ass.id', '=', 'aa.idsucursal')
        ->select(
        DB::raw('NULL as id_tienda'),
        'aa.id as id_almacen',
        'aa.codigo',
        'aa.nombre_almacen as razon_social',
        'ass.razon_social as sucursal',
        'ass.cod as codigoS',
        DB::raw('"Almacen" as tipoCodigo'),
        'aa.id AS id_tienda_almacen',
        'ass.id AS id_sucursal'
        )
        ->whereRaw($where2);
        $result = $tiendas->unionAll($almacenes)->get();
}



return $result;


    }

    //*****************************solo para mostrar sucursales*******************/
    public function listarSucursalGet()
    {
       
        $idsuc = session('idsuc');
        $user_1 = Auth()->user()->id;
      $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
            $sucursalesActivas = DB::table('adm__sucursals')
            ->select('id', 'cod', 'razon_social')
            ->where('activo', 1)
            ->get();
            return $sucursalesActivas;  
        }else{
            $where = "(adm__sucursals.id = $idsuc)";
            $sucursalesActivas = DB::table('adm__sucursals')
            ->select('id', 'cod', 'razon_social')
            ->where('activo', 1)
            ->whereRaw($where)
            ->get();
            return $sucursalesActivas;
        }
    }

    //***************************PARA MOSTRARAR EL TIPO DE DOCUMENTO************************ */
    public function listarTipoDoc(Request $request)
    {
        $tiposDocumento = DB::table('dir__tipo_doc')->get();
        return $tiposDocumento;
    }
    
    //****************************PARA MOSTRAR EL EXPEDICION CON LA ciudad*********************** */
    public function listarEx()
    {
        $ex = DB::table('adm__departamentos')->get();
        return $ex;
    }

    //***********************para mostrara las entradas********************** */
    public function listar_entradasXe(Request $request){
        $resultado = DB::table('prod__tipo_entradas')
        ->select('id', 'nombre','positivo','negativo')
        ->where('activo', 1)
        ->get();

        return $resultado;
    }

    //*******************verificica si tiene movimiento******************** */

    public function tiene_movimiento(Request $request){

        $idTiendaAlmacen = $request->id_T_A;
        $idIngreso = $request->id_ingreso;
        $almXtda = $request->almXtda;
         // para tienda es 1 y para almacen es 2   
        if($almXtda==1){
            //es tienda
            $tipo = 'TDA';
        }else {
            //es almacen
            $tipo = 'ALM';
        }
        
        
    $query1 = DB::table('ges_pre__venta2s as gpv')
    ->join('pivot__modulo_tienda_almacens as piv', 'piv.id', '=', 'gpv.id_table_ingreso_tienda_almacen')
    ->select('gpv.listo_venta')
    ->where('piv.id_tienda_almacen', $idTiendaAlmacen)
    ->where('piv.id_ingreso', $idIngreso)
    ->where('piv.tipo', $tipo);

// Second query
$query2 = DB::table('ges_pre__venta_listas as gpv')
    ->join('pivot__modulo_tienda_almacens as piv', 'piv.id', '=', 'gpv.id_table_ingreso_tienda_almacen')
    ->select('gpv.listo_venta')
    ->where('piv.id_tienda_almacen', $idTiendaAlmacen)
    ->where('piv.id_ingreso', $idIngreso)
    ->where('piv.tipo', $tipo)
    ->unionAll($query1) // Combine with first query
    ->get();

      return $query2;    

    } 

    //*************************LISTA NORMAL SIN PERMISO DE TIENDAS ALMACENES O SUCURSAL****************** */
    public function listarSucusal_TDA_ALM_sin_permiso(){
        $tiendas = DB::table('tda__tiendas')
        ->join('adm__sucursals as ass', 'tda__tiendas.idsucursal', '=', 'ass.id')
        ->select(
        'tda__tiendas.id as id_tienda',
        DB::raw('NULL as id_almacen'),
        'tda__tiendas.codigo',
        'ass.razon_social',
        'ass.razon_social as sucursal',
        'ass.cod as codigoS',
        DB::raw('"Tienda" as tipoCodigo'),
        'tda__tiendas.id AS id_tienda_almacen',
        'ass.id AS id_sucursal'
)->where('ass.activo','=',1);

$almacenes = DB::table('alm__almacens as aa')
->join('adm__sucursals as ass', 'ass.id', '=', 'aa.idsucursal')
->select(
DB::raw('NULL as id_tienda'),
'aa.id as id_almacen',
'aa.codigo',
'aa.nombre_almacen as razon_social',
'ass.razon_social as sucursal',
'ass.cod as codigoS',
DB::raw('"Almacen" as tipoCodigo'),
'aa.id AS id_tienda_almacen',
'ass.id AS id_sucursal'
)->where('ass.activo','=',1);

$result = $tiendas->unionAll($almacenes)->get();
return $result;    
    }

    //********************APERTURA /CIERRE************************* */
    public function listarAperturaCierre(Request $request){
     //   $ultimoRegistro = DB::table('caja__apertura_cierres')
     //   ->select('id','turno_caja', 'tipo_caja_c_a', 'total_caja', 'estado_caja', 'id_arqueo','')
     //   ->where('id_sucursal', $request->id_sucursal)  
     //   ->orderBy('id', 'desc')
     //   ->first();
     $id_user = Auth()->user()->id;
     /* 
       $ultimoRegistro = DB::table('caja__apertura_cierres as cac')
    ->join('caja__arqueo as ca', 'cac.id_arqueo', '=', 'ca.id')
    ->select('cac.id','cac.turno_caja', 'cac.tipo_caja_c_a', 'cac.total_caja', 'cac.estado_caja', 'cac.id_arqueo','cac.id_cierre as id_apertura_cierre')
    
    ->where('cac.tipo_caja_c_a', 0)
    ->where('cac.id_sucursal', $request->id_sucursal)
    ->where('cac.id_cierre', 0)
    ->where('ca.id_usuario', $id_user)
    ->orderBy('cac.created_at', 'DESC')    
    ->first();
     */
   

    $ultimoRegistro=DB::table('caja__apertura_cierres as cac')
            ->join('caja__arqueo as ca', 'cac.id_arqueo', '=', 'ca.id')
            ->join('users as u', 'u.id', '=', 'ca.id_usuario')
            ->select('cac.id','cac.turno_caja', 'cac.tipo_caja_c_a', 'cac.total_caja', 'cac.estado_caja', 'cac.id_arqueo','cac.id_cierre as id_apertura_cierre')    
            ->where('cac.id_sucursal', $request->id_sucursal)
            ->where('cac.id_caja', $request->id_caja)   
            ->where('ca.id_usuario', $id_user)
            ->where('cac.tipo_caja_c_a', 0)
            ->where('cac.id_cierre', 0)
            ->where('cac.estado',1)
            ->where('cac.tipo_caja', $request->tipo_caja)
            ->orderBy('cac.created_at', 'desc')
            ->first();  

        if($ultimoRegistro==null){
            $ultimoRegistro=0;  
        }     
     return $ultimoRegistro;    
    }

    public function listarMoneda_2(Request $request){
        
        $moneda = DB::table('adm__config_erp')
        ->where('id', 1)
        ->value('moneda');
    // Asigna directamente el valor de $moneda a $data_1
    $data_1 = $moneda;
        if ($data_1==0||$data_1==null||$data_1=="") { 
                      
            return response()->json([                        
                'moneda' => 0,
                'listaMoneda' => null, 
            ]);
        }else {
         
            $monedas_2 =  DB::table('caja__monedas')
            ->select('id', 'tipo_corte', 'valor', 'unidad', 'unidad_entera', DB::raw('0.00 AS valor_default'),DB::raw('0 AS input'),'id_nacionalidad_pais')
            ->where('id_nacionalidad_pais', $moneda)
            ->where('activo', 1)
            ->get();
           
            return response()->json([                        
                'moneda' => $moneda,
                'listaMoneda' => $monedas_2, 
            ]);
        }
    }

    ///--------------
    public function getBancos(){
        $bancos = DB::table('adm__bancos')
    ->select('id', 'nombre', 'activo')
    ->where('activo', 1)
    ->orderBy('id', 'desc')
    ->get();
    return $bancos;
    }

    //---------vehiculo
    public function getVehiculoNormal(){
        $vehiculos = DB::table('log__vehiculos as lv')
    ->select(
        'lv.id',
        'lv.razon_social as sucursal',
        'lv.tipo',
        'lv.matricula',
        'lv.nro_chasis',
        'lv.idsucursal'
    )
    ->where('lv.estado', 1)
    ->where('lv.activo', 1)
    ->get();
        return $vehiculos;
    }

    ////////////////////////////USUARIOS///////////////////////////////
    public function getUser(){
        $usuario = DB::table('users as u')
            ->join('rrh__personals as re', 're.id', '=', 'u.idempleado')
            ->select('u.id','u.name','u.responsable',DB::raw("CONCAT(COALESCE(re.nombre, ''), ' ', COALESCE(re.papellido, ''), ' ', COALESCE(re.sapellido, '')) AS nom_completo"),'re.ci','u.super_usuario','u.rubro_x_usuario')
            ->where('u.activo', 1)
            ->get();
        return $usuario;     

    }
    //--- usuario  normal si estar acivo 
    public function getUserNomal(Request $request){
   
       $arrayIds = explode(',', $request->id_users); // Convertir la cadena en un array       
       $usuario = DB::table('users as u')
           ->join('rrh__personals as re', 're.id', '=', 'u.idempleado')
           ->select('u.id','u.name','u.responsable',DB::raw("CONCAT(COALESCE(re.nombre, ''), ' ', COALESCE(re.papellido, ''), ' ', COALESCE(re.sapellido, '')) AS nom_completo"),
               're.ci','u.super_usuario')
           ->whereIn('u.id', $arrayIds) // Utiliza whereIn para comparar con múltiples valores
           ->get();
        return $usuario;     

    }
    ////////////////////////////////EMPLEADO///////////////////////////////////
    public function getEmpelado(){
        $empleados = DB::table('rrh__personals AS re')
        ->select(
            're.id',
            DB::raw('UPPER(re.codempleado) AS name'), // Convertir codempleado a mayúsculas
            DB::raw("CONCAT(
                        COALESCE(UPPER(re.nombre), ''), ' ', 
                        COALESCE(UPPER(re.papellido), ''), ' ', 
                        COALESCE(UPPER(re.sapellido), '')
                    ) AS nomempleado"), // Concatenar nombre, papellido y sapellido en mayúsculas
            're.ci'
        )
        ->where('re.activo', 1) // Filtrar empleados activos
        ->where('re.id', '<>', 1) // Excluir el empleado con id 1
        ->orderBy('re.id', 'DESC') // Ordenar por id en orden descendente
        ->get();
    
    return $empleados;
    }

    public function superUsuario(){
         $user = Auth()->user()->super_usuario;
         return $user;
    }

//---------------------------impuestos------------------------------------
    public function getConceptos(Request $request){
        $resultado = DB::table('excel__emision')
    ->where('id_catalogo', $request->id)
    ->get();
    return $resultado;
    }

    public function getCredencialesData(){
        $query_1 = DB::table('adm__config_erp')
        ->where('id', 1)
        ->get();
        $query_2 = DB::table('siat__configuracions')
        ->where('id', 1)
        ->get();
        return response()->json([                        
            'config_sistema' => $query_1,
            'config_siat' => $query_2, 
        ]);
    }

    public function getLeyenda(){
   
        $leyenda = DB::table('excel__emision')
        ->where('id_catalogo', 11)        
        ->get();

        return $leyenda;
       
    }
    public function getsectorFactura(){
   
        $fac = DB::table('excel__emision')
        ->where('id_catalogo', 3)     
        ->get();

        return $fac;
       
    }

    public function getTipoActividad(){
        $fac = DB::table('excel__emision')
        ->where('id_catalogo', 15)     
        ->get();
        return $fac;
    }

    public function getConfiguracion_v2(){
        $data = DB::table('adm__config_erp as cc')
    ->join('adm__nacionalidads as n', 'cc.moneda', '=', 'n.id')
    ->select('cc.*', 'n.simbolo') // o cualquier campo específico de `n` que necesites
    ->where('cc.id', 1)
    ->first();
    return $data;  
    }

    public function getRubro(){
        $rubros = DB::table('adm_actividad_economicas')
            ->where('activo', 1)
            ->get();
        return $rubros;    
    }

    public function getUnidadMedida(){
        $registros = DB::table('excel__emision')
    ->where('id_catalogo', 12)
    ->get();
        return $registros;
    }

    public function producto_x_envase(Request $request){

       switch ($request->envase) {
    case 1:
        $query1 = DB::table('prod__productos as pp')
            ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
            ->join('prod__dispensers as pd', 'pd.id', '=', 'pp.iddispenserprimario')
            ->join('prod__forma_farmaceuticas as pff', 'pff.id', '=', 'pp.idformafarmaceuticaprimario')
            ->select(
                'pp.id as id_producto',
                'pp.codigo as cod_prod',
                'pl.nombre as linea',
                'pp.nombre as nom_prod',
                'pp.cantidadprimario as cantidad_dispenser',
                'pp.tiempopedidoprimario as tiempo_prod',
                'pd.nombre as nom_dispenser',
                'pff.nombre',
                DB::raw("'Primero' as envase")
            )
            ->where('pp.iddispenserprimario', '>', 0)
            ->where('pp.activo', 1)
            ->get();

        return $query1;
    case 2:
         $query2 = DB::table('prod__productos as pp')
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->join('prod__dispensers as pd', 'pd.id', '=', 'pp.iddispensersecundario')
    ->join('prod__forma_farmaceuticas as pff', 'pff.id', '=', 'pp.idformafarmaceuticasecundario')
    ->select(
        'pp.id as id_producto',
        'pp.codigo as cod_prod',
        'pl.nombre as linea',
        'pp.nombre as nom_prod',
        'pp.cantidadsecundario as cantidad_dispenser',
        'pp.tiempopedidosecundario as tiempo_prod',
        'pd.nombre as nom_dispenser',
        'pff.nombre',
        DB::raw("'Segundo' as envase")
    )
    ->where('pp.iddispensersecundario', '>', 0)
    ->where('pp.activo', 1)->get();  
        return $query2;
        case 3:
            $query3 = DB::table('prod__productos as pp')
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->join('prod__dispensers as pd', 'pd.id', '=', 'pp.iddispenserterciario')
    ->join('prod__forma_farmaceuticas as pff', 'pff.id', '=', 'pp.idformafarmaceuticaterciario')
    ->select(
        'pp.id as id_producto',
        'pp.codigo as cod_prod',
        'pl.nombre as linea',
        'pp.nombre as nom_prod',
        'pp.cantidadterciario as cantidad_dispenser',
        'pp.tiempopedidoterciario as tiempo_prod',
        'pd.nombre as nom_dispenser',
        'pff.nombre',
        DB::raw("'Tercero' as envase")
    )
    ->where('pp.iddispenserterciario', '>', 0)
    ->where('pp.activo', 1)->get();

            return $query3;
    case 4:
          $query1 = DB::table('prod__productos as pp')
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->join('prod__dispensers as pd', 'pd.id', '=', 'pp.iddispenserprimario')
    ->join('prod__forma_farmaceuticas as pff', 'pff.id', '=', 'pp.idformafarmaceuticaprimario')
    ->select(
        'pp.id as id_producto',
        'pp.codigo as cod_prod',
        'pl.nombre as linea',
        'pp.nombre as nom_prod',
        'pp.cantidadprimario as cantidad_dispenser',
        'pp.tiempopedidoprimario as tiempo_prod',
        'pd.nombre as nom_dispenser',
        'pff.nombre',
        DB::raw("'Primero' as envase")
    )
    ->where('pp.iddispenserprimario', '>', 0)
    ->where('pp.activo', 1);

$query2 = DB::table('prod__productos as pp')
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->join('prod__dispensers as pd', 'pd.id', '=', 'pp.iddispensersecundario')
    ->join('prod__forma_farmaceuticas as pff', 'pff.id', '=', 'pp.idformafarmaceuticasecundario')
    ->select(
        'pp.id as id_producto',
        'pp.codigo as cod_prod',
        'pl.nombre as linea',
        'pp.nombre as nom_prod',
        'pp.cantidadsecundario as cantidad_dispenser',
        'pp.tiempopedidosecundario as tiempo_prod',
        'pd.nombre as nom_dispenser',
        'pff.nombre',
        DB::raw("'Segundo' as envase")
    )
    ->where('pp.iddispensersecundario', '>', 0)
    ->where('pp.activo', 1);

$query3 = DB::table('prod__productos as pp')
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->join('prod__dispensers as pd', 'pd.id', '=', 'pp.iddispenserterciario')
    ->join('prod__forma_farmaceuticas as pff', 'pff.id', '=', 'pp.idformafarmaceuticaterciario')
    ->select(
        'pp.id as id_producto',
        'pp.codigo as cod_prod',
        'pl.nombre as linea',
        'pp.nombre as nom_prod',
        'pp.cantidadterciario as cantidad_dispenser',
        'pp.tiempopedidoterciario as tiempo_prod',
        'pd.nombre as nom_dispenser',
        'pff.nombre',
        DB::raw("'Tercero' as envase")
    )
    ->where('pp.iddispenserterciario', '>', 0)
    ->where('pp.activo', 1);

$resultado = $query1
    ->unionAll($query2)
    ->unionAll($query3)
    ->get();
    return $resultado;     

    default:
        return response()->json(['error' => 'Opción no válida'], 400);
}
       
      
    }
    
    public function onlySuscursal(){
       $query = DB::table('adm__sucursals as s')
    ->select('s.id','s.razon_social','s.nit','s.direccion','s.cod')
    ->where('s.activo', 1)
    ->get();

return response()->json($query); // buena práctica en API
    }

    public function getDitribuidorNeedLinea(Request $request){
        $idLinea=$request->id_linea;
        $datos = DB::table('dir__distribuidors as dd')
    ->select('dd.id', 'dd.nom_linea_array', 'dd.alias')
    ->whereRaw('FIND_IN_SET(?, dd.id_linea_array)', [$idLinea])
    ->where('dd.estado', 1)
    ->get();
    return $datos;
    } 

    public function getConfigAdminGestionAutomatico(){
        $registro = DB::table('log__config_gestion_stock')
    ->where('id', 1)
    ->get();
        return $registro;
    }
    
    public function getConfigAdminTraspaso(){
        $registro = DB::table('log__config_traspaso')
    ->where('id', 1)
    ->get();
        return $registro;
    }

    public function getBloqueoLinea(Request $request){
        $resultado = DB::table('inv__gestion_inventario_bloqueo_sucursal')  
    ->where('activo', 1)
    ->where('id_sucursal', $request->id_sucursal)
    ->get();
    return $resultado;
    } 

    public function getRubroSiat_xd(){
       $resultado = DB::table('adm_actividad_economicas AS a')
    ->select('a.id','a.nombre','a.codigo_activdad_siat')  
    ->where('a.activo', 1)
    ->where('a.uso_unico', 1)
    ->first();

if ($resultado) {
    // Hay datos
    return $resultado;
} else {
    return 0;    
}
    }



        public function getTablaSiatConfiguracion(){
            $configuracion = DB::table('siat__configuracions')
    ->where('id', 1)
    ->get();
        return $configuracion;
        }

        public function getSiatListaContingencia(){
               $query = DB::table('excel__emision')
                ->where('id_catalogo', 6)
                ->get();
        return $query;
        }

        public function get_tipo_caja_x2(){
               $tipo_caja = DB::table('adm__config_erp')       
            ->where('id', 1)
            ->value('tipo_caja');
        return $tipo_caja;
        }


    
public function getConsultarP12()
{
    try {

         // 1. Obtener archivo .p12
        $archivoP12 = collect(Storage::files('firma'))->first();

        if (!$archivoP12) {
            throw new \Exception('No se encontró ningún archivo .p12 en storage/app/firma');
        }

      
        // 2. Obtener contraseña encriptada desde tu configuración
        // Reemplaza esta variable por la fuente real de tu contraseña.
         $claveEncriptada = DB::table('siat__configuracions')
                ->where('id', 1)
                ->value('password');
   

        $claveReducida = preg_replace('/^.{2}(.*).{3}$/', '$1', $claveEncriptada);
        $claveP12 = Crypt::decrypt($claveReducida);

        // 3. Leer archivo
        $contenidoP12 = Storage::get($archivoP12);

        // 4. Verificar certificado y contraseña
        $certs = [];

        if (!openssl_pkcs12_read($contenidoP12, $certs, $claveP12)) {
            throw new \Exception('No se pudo leer el archivo .p12 o la contraseña es incorrecta.');
        }

        // 5. Obtener información del certificado
        $datosCertificado = openssl_x509_parse($certs['cert']);

        if (!$datosCertificado) {
            throw new \Exception('No se pudo obtener la información del certificado.');
        }

        $fechaInicioTimestamp = $datosCertificado['validFrom_time_t'];
        $fechaCaducidadTimestamp = $datosCertificado['validTo_time_t'];

        $ahora = time();

        $diasRestantes = (int) floor(
            ($fechaCaducidadTimestamp - $ahora) / 86400
        );

        $certificadoVigente = (
            $ahora >= $fechaInicioTimestamp &&
            $ahora <= $fechaCaducidadTimestamp
        );

        // 6. Retornar únicamente estado y fechas
        return response()->json([
            'error' => false,
            'estado' => $certificadoVigente ? 'VIGENTE' : 'NO VIGENTE',
            'fecha_inicio' => date('Y-m-d H:i:s', $fechaInicioTimestamp),
            'fecha_caducidad' => date('Y-m-d H:i:s', $fechaCaducidadTimestamp),
            'dias_restantes' => $diasRestantes,
            'certificado_vigente' => $certificadoVigente
        ]);

    } catch (\Throwable $e) {

        return response()->json([
            'error' => true,
            'estado' => 'ERROR',
            'mensaje' => $e->getMessage()
        ], 422);

    }
}


}
