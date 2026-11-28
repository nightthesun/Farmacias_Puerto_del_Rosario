<?php

namespace App\Helpers;


use Exception;
use Illuminate\Support\Facades\DB;
use App\Helpers\query_emision;
use App\Helpers\endpoint_piloto;
use App\Helpers\operacionSincro_v2;
use Illuminate\Support\Facades\Log;

class sincronizar_m_a_v2
{
    public static function sincronizar_m_a_v2_2 ($codigoAmbiente,$token_delegado,$codigoSistema,$nit,$codigoPuntoVenta,$codigoSucursal,$cuis){
            try {
          
            $endPoints = DB::table('siat__endpoints as se')    
        ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
        ->where('se.tipo', intval($codigoAmbiente))
        ->where('se.id',1)
        ->get(); 
                
        $cadena_url=$endPoints[0]->Url; 
        $wsdl = $cadena_url;
            // Asignación de la URL y API key
            $wsdl = $cadena_url; 
            $apikeyValue = 'TokenApi ' .$token_delegado; // Concatenar correctamente el valor del API key
            
            $numero=0;
            while ($numero <= 18) {
                   // Llamar al método privado dentro de la misma clase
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
        throw new \Exception(curl_error($ch));
    }

    // Cerrar la sesión de cURL
    curl_close($ch);
    
   $respuesta_final = operacionSincro_v2::operacionSincro($numero,$response);
  
    

    if ($respuesta_final!=0) {
        Log::info("error de ingreso ".$respuesta_final); 
        return "error de entrada ".$respuesta_final;
    } 
                $numero++;
            }
           
            Log::info("sin errores......"); 
           return 0;           
             
        } catch (\Exception $e) {
            Log::info("error de inicio".$e); 
        return "error de inicio".$e;
        }   

    }

}    