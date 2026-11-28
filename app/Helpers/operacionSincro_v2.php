<?php

namespace App\Helpers;

use Exception;
use App\Helpers\query_emision;
use Carbon\Carbon;

class operacionSincro_v2
{
    public static function operacionSincro($n,$response)
    {
         $respuesta="";
        switch ($n) {
            case 0:
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
             
                // Usar XPath para encontrar el nodo <transaccion>    
                $transaccion = $xml->xpath('//transaccion');
                if ($transaccion && isset($transaccion[0])) {
                    if ($transaccion[0]== 'true') {                     
                            $respuesta=0;
                    } else {
                        $respuesta=$response;
                    }                
            } else {   
                $respuesta="error en sicronización con siat";
            }   
             break;   
            case 1:
               // Crear un objeto DOMDocument para formatear el XML

 
  $xml = simplexml_load_string($response);
               
  // Usar XPath para encontrar el nodo <transaccion>
  $transaccion = $xml->xpath('//transaccion');

    if ($transaccion && isset($transaccion[0])) {
    
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
            $codigos = $xml->xpath("//listaActividades/codigoCaeb"); 
           $descripciones = $xml->xpath("//listaActividades/descripcion");
           $s1 = $xml->xpath("//listaActividades/tipoActividad");
            $tamaño=count($codigos);
                      
              //  $data_query = $this->query_($n);  
               $data_query = query_emision::sincrocizacion_query_v2($n);
             
                $controlador_12=0;
               $existe_1=0;   
             $existe_2=0;  

                foreach ($codigos as $key_0 => $codigo) {
                     $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                    foreach ($data_query as $key_1 => $data) {
                        if ($data->codigo==$dato) {
                             $existe_1=1;                           
                            break;
                        }
                    }
                    if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                }    

                if ($existe_2==1) {
                    $respuesta=0;
                }else{
                    $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar CODIGO TIPO ACTIVIDADES:";
                    for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
                      
                      $dato_13= html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
                       $dato_14= html_entity_decode($s1[$i], ENT_QUOTES, 'UTF-8');
                       
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8')." s1: ".$dato_14 ;
                    }
                    
               $respuesta=$cadenaA;
                } 
        } else {
            $respuesta=$response;
        }    
   
} else {   
   
    $respuesta=$response;
}   
                break;
            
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
                              $data_query = query_emision::sincrocizacion_query_v2($n);
                          
                            if ($fecha1Truncada==$fecha2Truncada) {
                                $time=0;
                            } else {
                                if ($respuesta_minutos == 0 || $respuesta_minutos == 1)  {
                                    $time=0;
                                }else{
                                    $time= "Las fechas son diferentes.";
                                }                              
                            }
                            $respuesta=$time;
                    } else {
                        $respuesta="error del siat de sincronización";
                    }    
               
            } else {   
                $respuesta="error en sicronización de de fecha y hora";
            }   
            break;   
            
            case 3:
                // Convertir la respuesta en un objeto SimpleXMLElement
                $xml = simplexml_load_string($response);
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');
               
if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {
            // Extraer y decodificar las descripciones de actividades
            $codigos = $xml->xpath("//listaActividadesDocumentoSector/codigoDocumentoSector"); 
            $tipoDocumentoSector = $xml->xpath("//listaActividadesDocumentoSector/tipoDocumentoSector"); 
           $codigoActividad = $xml->xpath("//listaActividadesDocumentoSector/codigoActividad"); 

            $tamaño=count($codigos);
                $data_query = query_emision::sincrocizacion_query_v2($n);

             $controlador_12=0;              
             $existe_1=0;   
             $existe_2=0;  
                foreach ($codigos as $key_0 => $codigo) {
                     $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                    
                    foreach ($data_query as $key_1 => $data) {
                        if ($data->codigo==$dato) {                            
                            $existe_1=1;                           
                            break;
                        }
                    }
                    if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                }  
                if ($existe_2==1) {
                    $respuesta=0;
                }else{
                    $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar CODIGO TIPO SECTOR:";
                    for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
                      
                      $dato_13= html_entity_decode($tipoDocumentoSector[$i], ENT_QUOTES, 'UTF-8');
                       $dato_14= html_entity_decode($codigoActividad[$i], ENT_QUOTES, 'UTF-8');
                      $cadenaA=$cadenaA." codigo: ".$dato_12." s1: ".mb_strtoupper($dato_13, 'UTF-8')." s2: ".$codigoActividad;
                    }
                    
               $respuesta=$cadenaA;
                }          
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sicronización de sector";
}  
            break;

            case 4:
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);      
                
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                   
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaLeyendas/codigoActividad");                         
                            $descrip = $xml->xpath("//listaLeyendas/descripcionLeyenda");                           
                            $tamaño_1=count($codigos); 
                            $tamaño_2=count($descrip);                     
                              $data_query = query_emision::sincrocizacion_query_v2($n); 


                            $controlador_12=0;              
  $existe_1=0;   
             $existe_2=0;  
                foreach ($codigos as $key_0 => $codigo) {
                     $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                    foreach ($data_query as $key_1 => $data) {
                        if ($data->id_erp==$dato) {                            
                            $existe_1=1;                           
                            break;
                        }
                    }
                     if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                }   
                if ($existe_2==1) {
                    $respuesta=0;
                }else{
                    $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar CODIGO TIPO LEYENDA:";
                    for ($i=0; $i <$tamaño_1 ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
                      
                      $dato_13= html_entity_decode($descrip[$i], ENT_QUOTES, 'UTF-8');
                      $cadenaA=$cadenaA." id_erp: ".$dato_12." descripcion: ".$dato_13;
                    }
                    
               $respuesta=$cadenaA;
                }                    
                                   
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sicronización de leyenda de factura";}  
            break;

            case 5:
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
                       $data_query = query_emision::sincrocizacion_query_v2($n);
                            
                             $controlador_12=0;
                $existe_1=0;   
             $existe_2=0; 

                foreach ($codigos as $key_0 => $codigo) {
                     $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                    foreach ($data_query as $key_1 => $data) {
                         if ($data->codigo==$dato) {                            
                            $existe_1=1;                           
                            break;
                        }
                    }
                     if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                } 
                 if ($existe_2==1) {
                    $respuesta=0;
                }else{
                    $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar MENSAJE SERVICIO:";
                    for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
                      
                      $dato_13= html_entity_decode($descripciones[$i], ENT_QUOTES, 'UTF-8');
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                }       
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sicronización de mensaje servicio";
}  
            break;
            case 6:
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                 
                $transaccion = $xml->xpath('//transaccion');  
                    
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoActividad");        
                            $codigos_2 = $xml->xpath("//listaCodigos/codigoProducto");    
                            $codigos_3 = $xml->xpath("//listaCodigos/descripcionProducto");                                            
                            $tamaño=count($codigos_2);                                                                   
                          $data_query = query_emision::sincrocizacion_query_v2($n);

                        $controlador_12=0;               
  $existe_1=0;   
             $existe_2=0;  
                foreach ($codigos_2 as $key_0 => $codigo) {
                     $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                    foreach ($data_query as $key_1 => $data) {
                        if ($data->codigo==$dato) {
                            $existe_1=1;                           
                            break;
                        }
                    }
                    if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                } 

                if ($existe_2==1) {
                    $respuesta=0;
                }else{
                    $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar CODIGO TIPO ACTIVIDADES DOCUMENTO SECTOR:";
                    for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos_2[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');
                      $dato_14= html_entity_decode($codigos_3[$i], ENT_QUOTES, 'UTF-8');
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_14, 'UTF-8')." id_erp: ".$dato_13;
                    }
                    
               $respuesta=$cadenaA;
                } 
     
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sicronización de sincronizarListaProductosServicios";
}  
            break;
            case 7:
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);       
                 
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                 
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripcion = $xml->xpath("//listaCodigos/descripcion");
                            $tamaño=count($codigos);                                          
                          $data_query = query_emision::sincrocizacion_query_v2($n);     
                            $existe_1=0;   
             $existe_2=0;                 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                         $existe_1=1;                           
                            break;
                                     }
                                   
                                }
                                  if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                 $respuesta=0;                       
                             
                            }else{
                                  $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar CODIGO EVENTO:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error del siat de sincronizarParametricaEventosSignificativos";
}  
            break;
            case 8:
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);  
                                  
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
              
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");   
                             $descripcion = $xml->xpath("//listaCodigos/descripcion");                                              
                            $tamaño=count($codigos);    
                            $existe_1=0;   
             $existe_2=0;                                         
                      $data_query = query_emision::sincrocizacion_query_v2($n);                 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                   $existe_1=1;                           
                            break;
                                     }
                                }
                                    if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                 $respuesta=0; 
                             
                            }else{
                                $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar CODIGO EVENTO:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaMotivoAnulacion";
}  
            break;
            case 9:
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);    
                 
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                    
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripcion = $xml->xpath("//listaCodigos/descripcion");  
                                                                          
                            $tamaño=count($codigos);                                          
                           $data_query = query_emision::sincrocizacion_query_v2($n);
                            $existe_1=0;   
             $existe_2=0;                     
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                        $existe_1=1;                           
                            break;
                                     }
                                }
                                if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                 $respuesta=0; 
                             
                            }else{
                             $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO ORIGEN:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaPaisOrigen";
}  
            break;
            case 10:
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);  
                                     
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
      
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                             $descripcion = $xml->xpath("//listaCodigos/descripcion");   
                                                                          
                            $tamaño=count($codigos);                                          
                             $data_query = query_emision::sincrocizacion_query_v2($n);
                               $existe_1=0;   
             $existe_2=0;                          
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                   $existe_1=1;                           
                            break;
                                     }
                                }
                                   if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                 $respuesta=0;                              
                            }else{
                               $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO IDENTIDAD:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaTipoDocumentoIdentidad";
}  
            break;
            case 11:
                // Convertir la respuesta en un objeto SimpleXMLElement 
                               
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
      
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");   
                              $descripcion = $xml->xpath("//listaCodigos/descripcion");   
                                                              
                            $tamaño=count($codigos);                                                               
                            $data_query = query_emision::sincrocizacion_query_v2($n);
                  $existe_1=0;   
             $existe_2=0;    
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                        $existe_1=1;                           
                            break;
                                     }
                                }
                                    if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                     $respuesta=0;  
                             
                            }else{
                             $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO SECTOR:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaTipoDocumentoSector";
}  
            break;
            case 12:
     
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
         
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripcion = $xml->xpath("//listaCodigos/descripcion");  
                                                                           
                            $tamaño=count($codigos);                                                               
                           $data_query = query_emision::sincrocizacion_query_v2($n);
                 $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                   $existe_1=1;                           
                            break;
                                     }
                                }
                                   if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                 $respuesta=0;                            
                            }else{
                                 $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO EMISION:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaTipoEmision";
}  
            break;
            case 13:
              
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                    
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripcion = $xml->xpath("//listaCodigos/descripcion"); 
                                                                            
                            $tamaño=count($codigos);                                                               
                         $data_query = query_emision::sincrocizacion_query_v2($n);
                 $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                       $existe_1=1;                           
                            break;
                                     }
                                }
                                    if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                $respuesta=0;                           
                            }else{
                                 $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO HABILITACION:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaTipoHabitacion";
}  
            break;
            case 14:
      
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
             
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripcion = $xml->xpath("//listaCodigos/descripcion"); 
                                                                            
                            $tamaño=count($codigos);                                                               
                      $data_query = query_emision::sincrocizacion_query_v2($n);
                      $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                   $existe_1=1;                           
                            break;
                                     }
                                }
                                     if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                   $respuesta=0;
                            }else{
                                 $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO PAGO:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }    
   
} else {   
    $respuesta="error en sincronizarParametricaTipoMetodoPago";
}  
            break;
            case 15:
                            
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                 
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripcion = $xml->xpath("//listaCodigos/descripcion"); 
                                                                            
                            $tamaño=count($codigos);                                                               
               $data_query = query_emision::sincrocizacion_query_v2($n);
                 $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                   $existe_1=1;                           
                            break;
                                     }
                                }
                                   if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                               $respuesta=0;
                            }else{
                                 $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO MONEDA:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }       
} else {   
    $respuesta="error en sincronizarParametricaTipoMoneda";
}  
            break;
            case 16:
                
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                   
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador");  
                            $descripcion = $xml->xpath("//listaCodigos/descripcion"); 
                                                                           
                            $tamaño=count($codigos);                                                               
                            $data_query = query_emision::sincrocizacion_query_v2($n);
                $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                     $existe_1=1;                           
                            break;
                                     }
                                }
                                 if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                  $respuesta=0;                             
                            }else{
                                   $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO DOCUMENTO FISCAL:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }       
} else {   
    $respuesta="error en sincronizarParametricaTiposFactura";
}  
            break;
            case 17:
               
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
                
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                             $descripcion = $xml->xpath("//listaCodigos/descripcion");
                                                                            
                            $tamaño=count($codigos);                                                               
                       $data_query = query_emision::sincrocizacion_query_v2($n);
                $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                      $existe_1=1;                           
                            break;
                                     }
                                }
                                   if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                $respuesta=0;
                            }else{
                                $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO PUNTO VENTA:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }       
} else {   
    $respuesta="error en sincronizarParametricaTipoPuntoVenta";
}  
            break;
            case 18:
                
                // Convertir la respuesta en un objeto SimpleXMLElement                 
                $xml = simplexml_load_string($response);              
                // Usar XPath para encontrar el nodo <transaccion>
                $transaccion = $xml->xpath('//transaccion');  
             
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {
                            // Extraer y decodificar las descripciones de actividades
                            $codigos = $xml->xpath("//listaCodigos/codigoClasificador"); 
                            $descripcion = $xml->xpath("//listaCodigos/descripcion"); 
                                                                            
                            $tamaño=count($codigos);                                                               
         $data_query = query_emision::sincrocizacion_query_v2($n);
                         $existe_1=0;   
             $existe_2=0; 
                            foreach ($codigos as  $codigo) {
                                foreach ($data_query as  $query) {
                                 $dato= html_entity_decode($codigo, ENT_QUOTES, 'UTF-8');
                                     if ($dato==$query->codigo) {
                                     $existe_1=1;                           
                            break;
                                     }
                                }
                                  if ($existe_1==0) {
                        $existe_2=0;
                        break;
                    }else{                   
                      $existe_2=1;
                      $existe_1=0;
                    }
                             }
                            if($existe_2==1){
                                $respuesta=0;                           
                            }else{
                                $cadenaA="Debe editar el documento excel debe entrar SIAT administración en la pestaña sincronizacion SIAT y descargar editar TIPO UNIDAD DE MEDIDA:";
                               for ($i=0; $i <$tamaño ; $i++) { 
                      $dato_12= html_entity_decode($codigos[$i], ENT_QUOTES, 'UTF-8');                      
                      $dato_13= html_entity_decode($descripcion[$i], ENT_QUOTES, 'UTF-8');
                    
                      $cadenaA=$cadenaA." codigo: ".$dato_12." descripcion: ".mb_strtoupper($dato_13, 'UTF-8');
                    }
                    
               $respuesta=$cadenaA;
                            }        
        } else {
            $respuesta=$response;
        }       
} else {   
    $respuesta="error en sincronizarParametricaUnidadMedida";
}  
            break;
            default:
                # code...
                break;

                


        }
        return $respuesta;
    }  
}    