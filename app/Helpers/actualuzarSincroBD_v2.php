<?php

namespace App\Helpers;

use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Request;

class actualuzarSincroBD_v2
{
     public static function actualizarSincroBD_simple($n,$response){
         switch ($n) {

            case 1:            
               // Crear un objeto DOMDocument para formatear el XML
  $xml = simplexml_load_string($response);               
  // Usar XPath para encontrar el nodo <transaccion>
  $transaccion = $xml->xpath('//transaccion');
    if ($transaccion && isset($transaccion[0])) {    
        if ($transaccion[0]== 'true') {
            DB::table('excel__emision')
                ->where('id_catalogo', 15)
                ->delete();
            // Extraer y decodificar las descripciones de actividades
            $codigos = $xml->xpath("//listaActividades/codigoCaeb"); 
           $descripciones = $xml->xpath("//listaActividades/descripcion");
           $s1 = $xml->xpath("//listaActividades/tipoActividad");
           $s2 =null;
             $tamaño=count($codigos);
                   for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
                       $dato_14= html_entity_decode($s1[$i], ENT_QUOTES, 'UTF-8');                     
                        $dato_12 = (int) $dato_12; // Código como cadena);
                        $dato_13 = (string) $dato_13; // Entero
                        $dato_14 = (string) $dato_14; // Código como cadena);
                    DB::table('excel__emision')->insert([
                    'descripcion' => $dato_13,
                    'codigo' => $dato_12,
                    'id_catalogo' => 15,                    
                    's2' => $dato_14
                        ]);
                    }
                    return 0;
                
   }else{
    return 1;
   }
    }
    return 1;
     break;
//--------------------------------
  case 2:
                   // Convertir la respuesta en un objeto SimpleXMLElement
                   $xml = simplexml_load_string($response);     
                   
                   // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');     
                if ($transaccion && isset($transaccion[0])) {
                    if ($transaccion[0]== 'true') {
                        // Extraer y decodificar las descripciones de actividades
                        $codigos = $xml->xpath("//fechaHora"); 
                    // Obtener el primer resultado y convertirlo a string
$fechaTexto = (string) $codigos[0];

// Convertir la fecha extraída a Carbon
$fecha1 = Carbon::parse($fechaTexto); // Convierte el string a una fecha Carbon
$fechaHoy = Carbon::now(); // Obtiene la fecha de hoy como Carbon
// Truncar a segundos
$fecha1Truncada = $fecha1->format('Y-m-d\TH:i:s');
$fecha2Truncada = $fechaHoy->format('Y-m-d\TH:i:s');
$minutos_1 = intval($fecha1->format('i')); // Extrae solo los minutos
$minutos_2 = intval($fechaHoy->format('i')); // Extrae solo los minutos
$respuesta_minutos = abs($minutos_1 - $minutos_2); // Convierte a positivo             

                        $time="";   
                        
                        
                            $data_query = Carbon::now()->format('Y-m-d H:i:s');     
                            if ($fecha1Truncada==$fecha2Truncada) {
                                return 0;
                            } else {
                                if ($respuesta_minutos == 0 || $respuesta_minutos == 1)  {
                                    return 0;
                                }else{
                                    return "Las fechas son diferentes.";
                                }                              
                            }
                           
                    } else {
                      return "error del siat de sincronización";
                    }    
               
            } else {   
                return "error en sicronización de de fecha y hora";
            }   
            break;   
//-------------------------------------------------
    case 3:
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
               
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 3)
                ->delete();

            $codigos = $xml->xpath("//listaActividadesDocumentoSector/codigoDocumentoSector"); 
            $descripciones = "Sin tipo";
            $s1 = $xml->xpath("//listaActividadesDocumentoSector/tipoDocumentoSector"); 
           $s2 = $xml->xpath("//listaActividadesDocumentoSector/codigoActividad"); 
            $tamaño=count($codigos);
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
   // $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
    $dato_14 = html_entity_decode($s1[$i], ENT_QUOTES, 'UTF-8');
    $dato_15 = html_entity_decode($s2[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
   // $dato_13 = (string) $dato_13;
    $dato_14 = (string) $dato_14;
     $dato_15 = (string) $dato_15;  

   
        DB::table('excel__emision')->insert([
            'descripcion' => $descripciones,
            'codigo' => $dato_12,
            'id_catalogo' => 3,
            's1' => $dato_14,
            's2' => $dato_15,
        ]);
    
}
   
         return 0;  
                                      
        } else {
        return "error en sicronización de sector ";
        }    
   
} else {   
    return "error en sicronización de sector";
}  
            break;
            //------------------------------------------------------------------
case 4:
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
               
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 11)
                ->delete();
   
            $codigos = null; 
            $descripciones =  $xml->xpath("//listaLeyendas/descripcionLeyenda"); 
           $s1 = null; 
            $s2 =null;
            $id_erp= $xml->xpath("//listaLeyendas/codigoActividad");
            $tamaño=count($id_erp);    
        
            for ($i = 0; $i < $tamaño; $i++) {

   // $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
    $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = $i+1;
    $dato_13 = (string) $dato_13;
    $dato_14 = (int) $dato_14;

    $existe = DB::table('excel__emision')
        ->where('id_catalogo', 11)
        ->where('descripcion', $dato_13)
        ->where('id_erp', $dato_14)     
        ->exists();

    if (!$existe) {
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 11,
            'id_erp' => $dato_14,
        ]);
    }
}
   
         return 0;  
                                      
        } else {
           return "error en sicronización de listaLeyendas ";
        }    
   
} else {   
    return "error en sicronización de listaLeyendas";
}  
  break;  
//----------------------------------------------------------------
case 5:
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
               
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 5)
                ->delete();
        
            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
            $descripciones =$xml->xpath("//listaCodigos/descripcion");  
           $s1 = null; 
            $s2 =null;
            $id_erp=null;
            $tamaño=count($codigos);    
        
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
 //   $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
   // $dato_14 = (int) $dato_14;

    $existe = DB::table('excel__emision')
        ->where('id_catalogo', 5)
        ->where('descripcion', $dato_13)
        ->where('codigo', $dato_12)     
        ->exists();

    if (!$existe) {
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 5,
        
        ]);
    }
}       
            return 0;                          
        } else {
            return "error en sicronización de Sincronizar Lista Mensajes Servicios ";
        }    
   
} else {   
    return "error en sicronización de Sincronizar Lista Mensajes Servicios";
}  
  break;  
//----------------------------------------------------------------
case 6:
     
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 16)
                ->delete();
       
             $codigos = $xml->xpath("//listaCodigos/codigoProducto");  
             $descripciones = $xml->xpath("//listaCodigos/descripcionProducto");  
           $s1 = null; 
            $s2 =null;
   
            $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
        $tamaño=count($codigos); 
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
    $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
    $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 16,
            'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarListaProductosServicios ";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarListaProductosServicios";
}  
  break;  
//----------------------------------------------------------------
case 7:
     
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 6)
                ->delete();
                 // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripciones = $xml->xpath("//listaCodigos/descripcion");
                            $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 6,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaEventosSignificativos";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaEventosSignificativos";
}  
  break;  
//----------------------------------------------------------------
case 8:
     
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 4)
                ->delete();
                 // Extraer y decodificar las descripciones de actividades
                   
                    $codigos = $xml->xpath("//listaCodigos/codigoClasificador");   
                             $descripciones = $xml->xpath("//listaCodigos/descripcion");     
                            $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 4,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaMotivoAnulacion";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaMotivoAnulacion";
}  
  break;  
//----------------------------------------------------------------
case 9:
     
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 10)
                ->delete();
                 // Extraer y decodificar las descripciones de actividades
                 $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripciones = $xml->xpath("//listaCodigos/descripcion"); 
                            $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 10,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaPaisOrigen";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaPaisOrigen";
}  
  break;  
//----------------------------------------------------------------
case 10:
     
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 7)
                ->delete();
                 // Extraer y decodificar las descripciones de actividades
                 $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripciones = $xml->xpath("//listaCodigos/descripcion"); 
                            $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 7,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaPaisOrigen";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaPaisOrigen";
}  
  break;  
//----------------------------------------------------------------
case 11:
     
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                           
                $codigos = $xml->xpath("//listaCodigos/codigoClasificador");   
                $descripciones = $xml->xpath("//listaCodigos/descripcion");          
                           
                $tamaño=count($codigos);  
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');
    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
            DB::table('excel__emision')
    ->where('id_catalogo', 3)
    ->where('codigo', $dato_12)
    ->update([
        'descripcion' => $dato_13,
    ]);       
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTipoDocumentoSector";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTipoDocumentoSector";
}  
  break;  
//----------------------------------------------------------------
case 12:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 1)
                ->delete();
                 // Extraer y decodificar las descripciones de actividades
                
                $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                $descripciones = $xml->xpath("//listaCodigos/descripcion");  
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 1,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTipoEmision";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTipoEmision";
}  
  break; 
//----------------------------------------------------------------
case 13:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 14)
                ->delete();
                 // Extraer y decodificar las descripciones de actividades
            $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripciones = $xml->xpath("//listaCodigos/descripcion"); 
           
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 14,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTipoHabitacion";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTipoHabitacion";
}  
  break; 
//----------------------------------------------------------------

case 14:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 8)
                ->delete();

                       $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripciones = $xml->xpath("//listaCodigos/descripcion");
           
           
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 8,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTipoMetodoPago";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTipoMetodoPago";
}  
  break; 
//----------------------------------------------------------------
case 15:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 9)
                ->delete();

                   
           
      $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripciones = $xml->xpath("//listaCodigos/descripcion"); 
                            
           
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 9,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTipoMoneda";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTipoMoneda";
}  
  break; 
//----------------------------------------------------------------
case 16:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 2)
                ->delete();

       
         $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripciones = $xml->xpath("//listaCodigos/descripcion");                     
           
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 2,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTiposFactura";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTiposFactura";
}  
  break; 
//---------------------------------------------------------------
case 17:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 13)
                ->delete();

       
         $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripciones = $xml->xpath("//listaCodigos/descripcion");                     
           
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 13,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaTipoPuntoVenta";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaTipoPuntoVenta";
}  
  break; 
//---------------------------------------------------------------
case 18:
             // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
          
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
                DB::table('excel__emision')
                ->where('id_catalogo', 12)
                ->delete();

       
         $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripciones = $xml->xpath("//listaCodigos/descripcion");                     
           
                $tamaño=count($codigos);  
       
          
           $s1 = null; 
            $s2 =null;   
     //       $id_erp=$xml->xpath("//listaCodigos/codigoActividad");
  
            for ($i = 0; $i < $tamaño; $i++) {

    $dato_12 = html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
    $dato_13 = html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
   // $dato_14 = html_entity_decode($id_erp[$i], ENT_QUOTES, 'UTF-8');

    $dato_12 = (int) $dato_12;
    $dato_13 = (string) $dato_13;
  //  $dato_14 = (int) $dato_14;
   
        DB::table('excel__emision')->insert([
            'descripcion' => $dato_13,
            'codigo' => $dato_12,
            'id_catalogo' => 12,
       //     'id_erp' => $dato_14,        
        ]);    
}       
            return 0;                          
        } else {
            return "error en sicronización de siat:sincronizarParametricaUnidadMedida";
        }    
   
} else {   
    return  "error en sicronización de siat:sincronizarParametricaUnidadMedida";
}  
  break; 
//---------------------------------------------------------------

     }

     }

}     