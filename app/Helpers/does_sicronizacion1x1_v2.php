<?php

namespace App\Helpers;

use Exception;
use Illuminate\Support\Facades\DB;
use App\Helpers\endpoint_piloto;
use App\Helpers\actualuzarSincroBD_v2;

class does_sicronizacion1x1_v2
{
    public static function does_sicronizacion1x1_simple($numero){
        try {     
             if($numero==11){
            $query = DB::table('excel__emision')
            ->select('id_catalogo')->where('id_catalogo', 3)->get();
                if(count($query)<=0){
                    return response()->json([
                    'tipo' =>1,
                    'error' => "debe estar llena la tabla ",
                    'message' => "primero debe seleccionar el boton de Sincronizar ListaActividades DocumentoSector",          
                    ]);
                }
        }

// 1. Configuración SIAT
$configSiat = DB::table('siat__configuracions')
    ->select('cod_sis','tipo_ambiente','token_delegado','tipo_modalidad')->where('id', 1)->first();
if (!$configSiat) {
    return response()->json([
            'tipo' =>1,
            'error' => "Error base de datos",
            'message' => "no existe datos el la tabla configuracion",          
        ]);
}

// 2. Emisores habilitados
$emisores = DB::table('siat__cuis as a')
    ->join('siat__emisors as b', 'a.id', '=', 'b.id_cuis')
    ->join('siat__sucursals as c', 'c.id', '=', 'b.id_siat_sucursal')
    ->select('c.id as id_sucursal','c.nombre_suc_siat','b.id as id_emisor','c.codigo_siat as codigo_sucursal','b.id_punto_venta','a.dato as cuis')
    ->where('b.estado', 1)
    ->where('b.delete', 0)
    ->where('b.punto_venta_eliminado', 1)
    ->where('a.estado', 1)
    ->orderBy('c.codigo_siat', 'asc')
    ->get();
if (count($emisores)<=0) {
    return response()->json([
            'tipo' =>1,
            'error' => "Error base de datos",
            'message' => "no existe datos el la tabla emisor",          
        ]);
}

// 3. NIT del ERP
$configErp = DB::table('adm__config_erp')->select('nit')
    ->where('id', 1)->first();
if (!$configErp) {
    return response()->json([
            'tipo' =>1,
            'error' => "Error base de datos",
            'message' => "no existe datos el la tabla configuracion erp",          
        ]);
}

$codigoAmbiente = $configSiat->tipo_ambiente; 
          //  $codigoPuntoVenta = $request->codigoPuntoVenta; 
            $codigoSistema = $configSiat->cod_sis;
           // $codigoSucursal = $request->codigoSucursal;
           // $cuis = $request->cuis;
            $nit = $configErp->nit;
            $token_delegado=$configSiat->token_delegado;
            $modalidad=$configSiat->tipo_modalidad;

       //     $emisores = DB::table('siat__emisors as a')

//    ->select('a.id as id_emisor','a.id_siat_sucursal','a.id_punto_venta','b.dato as cuis')

            if($codigoAmbiente==1){
           //----------------produccion 
                return "sin datos.. error de ambiente";
            }else{
               
                  $endPoints = DB::table('siat__endpoints as se')    
        ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
        ->where('se.tipo', intval($codigoAmbiente))
        ->where('se.id',1)
        ->first(); 
            }
            
            $tiempoEspera = 30;
            $cadena_url=$endPoints->Url; 
        $wsdl = $cadena_url;       
        $apikeyValue = 'TokenApi ' .$token_delegado; // Concatenar correctamente el valor del API key

//---- pruebas ------------    for ($i=0; $i < 49; $i++) { 
  foreach ($emisores as $key => $value) {

    $id_sucursal=$value->id_sucursal;
    $nombre_suc_siat=$value->nombre_suc_siat;
    $id_emisor=$value->id_emisor;

   $codigoPuntoVenta=$value->id_punto_venta;
   $codigoSucursal=$value->codigo_sucursal;
   $cuis=$value->cuis;
   
    //$xmlData = $this->endpoint($codigoAmbiente, $codigoPuntoVenta, $codigoSistema, $codigoSucursal, $cuis, $nit, $numero);
    $xmlData = endpoint_piloto::endpoint($codigoAmbiente, $codigoPuntoVenta, $codigoSistema, $codigoSucursal, $cuis, $nit, $numero);
    $ch = curl_init();
    // Configuración de la solicitud cURL
    curl_setopt($ch, CURLOPT_URL, $wsdl); // Reemplaza con el endpoint correcto
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $xmlData);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: text/xml; charset=utf-8',
        'SOAPAction: ""', // Si el SOAPAction es requerido, inclúyelo aquí
        'apikey: ' . $apikeyValue // Incluye la API key con el valor correspondiente
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Ejecutar la solicitud y obtener la respuesta

    $response = curl_exec($ch);
    
   
    // Verificar si hubo un error en cURL
    if (curl_errno($ch)) {
        $aa=throw new \Exception(curl_error($ch));
        return response()->json([
            'tipo' =>1,
            'error' => $aa,
            'message' =>  "error de lista numero ".$numero." sucursal: ".$nombre_suc_siat,          
        ]);
    }


    // Cerrar la sesión de cURL
    curl_close($ch);
   
    if($key==0){
    
    // $respuesta_final= $this->actualizarSincroBD($numero,$response); 
     
  $respuesta_final = actualuzarSincroBD_v2::actualizarSincroBD_simple($numero, $response);
  // return $respuesta_final;
        if ($respuesta_final!=0) {
           return response()->json([
            'tipo' =>1,
            'error' => $response,
            'message' =>  "error de al insertar datos registro numero: ".$numero,          
        ]);
        }    
    }
    
}    

 
return  response()->json([
            'tipo' =>0,
            'error' => "Sin error",
            'message' => "Sicronizacion hecha",          
        ]);;

    } catch (\Throwable $e) {
         return response()->json([
            'tipo' =>1,
            'error' => $e->getLine(),
            'message' =>  $e->getMessage(),          
        ]);
    }
    }
}