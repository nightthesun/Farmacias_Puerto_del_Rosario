<?php

namespace App\Console;

use App\Models\Siat_Emisor;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Siat_Paramatros_sincronizacion;
use Illuminate\Support\Facades\Storage;
use App\Helpers\does_sicronizacion1x1_v2;
use PharData;

class Kernel extends ConsoleKernel
{

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
      

        $tablaSincro_S=DB::table('log__sincro_ges_stock')->where('id', 1)->first();
      
        if ($tablaSincro_S->activo==1) {
            $frecuencia=$tablaSincro_S->frecuencia;
            $tabla_sucu=$tablaSincro_S->id_sucursales;          
            $horaDB = Carbon::parse($tablaSincro_S->hora)->format('H:i');             
              $evento= $schedule->call(function () use ($horaDB,$tabla_sucu) {        
                    Log::info("Ejecutando tarea programada el  las {$horaDB}");
                    // Aquí ejecutas la lógica de la tarea
                     // Convertir a array
             $tablasincro_23=DB::table('adm__config_erp')->where('id', 1)->first();       
             $tipoTabla=$tablasincro_23->stock_medio;              
             $cadena_error="";
            $fechaHoy = Carbon::now()->format('Y-m-d');
            $hora=Carbon::now()->format('H:i:s');
            $vector = explode(',', $tabla_sucu);
         $cadena_error="";
          $error_z=0;
            for ($i=0; $i < count($vector); $i++) { 
                 $idsucursal = trim($vector[$i]); // elimina espacios extra
                 
                
               switch ($tipoTabla) {
                case 1:               
                $a=$this->addTabla_1($idsucursal,$tipoTabla);
                break;             
                case 2:                
                $a=$this->addTabla_2($idsucursal,$tipoTabla);
                break;            
                default:
                $a=$this->addTabla_1($idsucursal,$tipoTabla);
             break; 
              }
                $primeraLetra = substr($a, 0, 1); // obtiene el primer carácter
            if ($primeraLetra=='S') {
                $error_z=1;
            }            
              $cadena_error=$cadena_error." ".$a." Hora:".$hora." Fecha:".$fechaHoy;
                   
            } 
             $datos = [
            'informe' => $cadena_error,
            'error' =>$error_z         
        ];
        DB::table('log__sincro_ges_stock')
            ->where('id', 1)            
            ->update($datos);
                });   
                    // Asignar la frecuencia según el valor en la base de datos
        switch ($frecuencia) {
            case 1:  // Diaria
                $evento->dailyAt($horaDB);
                break;
            case 2:  // Semanal (Ejemplo: Viernes)
                $evento->weeklyOn(5, $horaDB); // 5 = Viernes
                break;
            case 3:  // Último día del mes
                $evento->lastDayOfMonth($horaDB);
                break;
            case 4:  // Trimestral (día 1 de enero, abril, julio, octubre)
                $evento->quarterlyOn(1, $horaDB);
                break;
            default:
                Log::info("Frecuencia no válida.");
        }      
 
        }
        
      
        $error_nivel_1=0;
        $errores_1=" ";
        $errorBase=0;
        $tareaActiva = DB::table('auto__sincronizacion')->where('id', 1)->first();
        
        if ($tareaActiva==null) {
            $error_nivel_1=1;
            $errores_1=$errores_1." error en la tabla sincronizacion sin datos";
       
        }
        $intentos=$tareaActiva->intentos;
        
        $intervalo_min=$tareaActiva->intervalo_min;
        
        $operacion=$intervalo_min*60;
        $frecuencia=$tareaActiva->frecuencia;
        $intervalo_seg=$tareaActiva->intervalo_seg;
        $hora=$tareaActiva->hora;  
        
        $datos_1 = DB::table('siat__configuracions')->where('id', 1)->first();
        if ($datos_1==null) {
            $error_nivel_1=1;
            $errores_1=$errores_1." error en la tabla configuracion sin datos";
       
        }
            

        $datos_2 = DB::table('adm__config_erp')->where('id', 1)->first();  
          if ($datos_2==null) {
            $error_nivel_1=1;
            $errores_1=$errores_1." error en la tabla credencial correos sin datos";
       
        }
                    $configuracion = DB::table('siat__emisors as s')
                    ->join('siat__sucursals as ss', 'ss.id', '=', 's.id_siat_sucursal')
                    ->join('siat__cuis as c', 'c.id', '=', 's.id_cuis')
                    ->join('siat__cufd as cc', 'cc.id', '=', 's.id_cufd')
                    ->where('s.estado', 1)->where('c.estado', 1)->where('cc.estado', 1) 
                    ->where('s.punto_venta_eliminado', 1)->where('s.delete', 0)                    
                    ->select('s.id','s.nombre as nombre_emisor','s.id_punto_venta as punto_venta','ss.nombre_suc_siat','ss.codigo_siat','c.dato as cuis','c.id as id_cuis','cc.dato as cufd','cc.id as id_cufd','ss.id_sucursal')->get();
          if (count($configuracion)<=0) {
            $error_nivel_1=1;
            $errores_1=$errores_1." error en la tabla emisors  o cuis, cufd sin datos";       
        }        
            
        $arraySincro = DB::table('siat__sincronizacions')->select('*')->orderBy('prioridad','ASC')->get(); 
         if (count($arraySincro)<=0) {
            $error_nivel_1=1;
            $errores_1=$errores_1." error en la tabla sincronizacions  o cuis, cufd sin datos";       
        } 

        $tipoFacturaDocumento = DB::table('siat__catalogo_lista_siat')->select('*')->where('id_catalogo','=',2)->first();
         if ($tipoFacturaDocumento==null) {      
        $error_nivel_1=1;
        $errores_1=$errores_1." No existe datos en la tabla catalogo_lista_siat.";       
    }    
    $tipoFacturaDocumento_2=$tipoFacturaDocumento->codigo;   

       $tablaCatalogo_siat = DB::table('siat__catalogo_lista_siat as c')
    ->leftJoin('excel__emision as e', function ($join) {
        $join->on('e.id_catalogo', '=', 'c.id_catalogo')
             ->on('e.descripcion', '=', 'c.descripcion');
    })
    ->leftJoin('siat__endpoints as s', function ($join) {
        $join->on('s.Descripcion', '=', 'c.descripcion');
    })
    ->select('c.id','c.id_catalogo','c.codigo','c.descripcion','e.s2','s.URL as url','s.modalidad')
    ->where('c.id_catalogo', 3)
    ->where('s.tipo', 2)
    ->first();

    if ($tablaCatalogo_siat==null) {      
        $error_nivel_1=1;
        $errores_1=$errores_1." No existe datos en la tabla catalogo de lista siat revise que no tenga espacios o datos inicesarios, de la tabla emision  el espacio descripcion.";       
    }

    if($tablaCatalogo_siat->s2==null||$tablaCatalogo_siat->s2==""){
        $error_nivel_1=1;
        $errores_1=$errores_1." no existe datos en espacio s2 de la tabla emision.";      
    }
    $codigoDocumentoSector_2=$tablaCatalogo_siat->codigo;
    
    $escada=explode('x', $tablaCatalogo_siat->s2);
    $escada=array_filter($escada);
   $factura_siat_2 = 0;

foreach ($escada as $codigo) {
    if (DB::table('excel__emision')->where('codigo', $codigo)->exists()) {
        $factura_siat_2 = 1;
        break;
    }
}

if ($factura_siat_2==0) {
    $error_nivel_1=1;
    $errores_1=$errores_1." no existe un codigo a sociado a la tabla emision.";
    }      



        if ($tareaActiva && $tareaActiva->activo == 1&&$error_nivel_1==0) {
         Log::info("EMPEZANDO PROCESO DE AUTOMATIZACION.");       
             
 $url_s2=$tablaCatalogo_siat->url;         

          $horaDB = Carbon::parse($tareaActiva->hora)->format('H:i');
          //  $horaDB_2 = Carbon::parse($hora_cufd)->format('H:i');
           $evento= $schedule->call(function () use ($horaDB,$intentos,$operacion,$datos_1,$datos_2,$configuracion,$arraySincro,$intervalo_seg,$url_s2,$codigoDocumentoSector_2,$tipoFacturaDocumento_2) {        
                    Log::info("Ejecutando tarea programada el  las {$horaDB}");
                    
                    // Aquí ejecutas la lógica de la tarea
              $errores_1="";   
              $error_nivel_1=1;


              $cantidad = DB::table('siat__paramatros_sincronizacions')->count();

if ($cantidad >= 100) {

    $idsConservar = DB::table('siat__paramatros_sincronizacions')
        ->orderBy('id', 'desc')
        ->limit(50)
        ->pluck('id');

    DB::table('siat__paramatros_sincronizacions')
        ->whereNotIn('id', $idsConservar)
        ->delete();
}
           
                 foreach ($arraySincro as $key => $value) {                
                 if ($value->estado==1) {
                               
                 switch ($value->id) {                   
                    case 1:
                         $numero_nuevo=0;
                  $dataError=0;
                  $errores_1="";
                         while($numero_nuevo<=18){
                             $set = does_sicronizacion1x1_v2::does_sicronizacion1x1_simple($numero_nuevo);
                             $datos = $set->getData();
                            $tipo = $datos->tipo;
                            $error = $datos->error;
                            $message = $datos->message;
                            if($tipo==1){
                            $dataError=1;
                            $errores_1=$errores_1." [ error ".$error." mensaje: ".$message." ]";
                            }
                     
                           $numero_nuevo++; 
                         }
                         if($dataError==1){
                    $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$errores_1;                                      
                    $crear->save();
                         }else{
                    $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=1;
                    $crear->descripcion="Sincronización de sucursales";                                      
                    $crear->save();
                         }

                         
                           

                      /* 
                      $a=1;
                         foreach ($configuracion as $key => $value2) {                        
                         $intento_2=1;    
                       while ($intento_2 <= $intentos) {         

                         $a= $this->sincronizar_m_a($datos_1->tipo_ambiente,$datos_1->token_delegado,
                         $datos_1->cod_sis,$datos_2->nit,$value2->punto_venta,$value2->codigo_siat,$value2->cuis);                         
                        
                         if ($a==0) {
                           $intento_2= $intentos+10;
                         }else{
                            sleep($operacion); 
                            $intento_2++;
                         }      
                       }
                       if($a==1){
                            $error_nivel_1=2;
                            $errores_1=$errores_1." error al sincronizar en punto de venta: ".$value2->punto_venta." sucursal: ".$value2->codigo_siat;
                        }
                    } 
                      */  
                        
                    
                    sleep(1); 
                    break;
                   
                    case 2:
                         $a=1;
                         $endPoints = DB::table('siat__endpoints as se')    
                    ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
                    ->where('se.tipo', intval($datos_1->tipo_ambiente))
                    ->where('se.id',3)
                    ->first(); 
                         foreach ($configuracion as $key => $value2) { 
                            $intento_2=1;
                     
                         $a= $this->perdirCufd_all ($value2->punto_venta,$value2->codigo_siat,$value2->cuis,
                         $value2->id,$value2->cufd,$value2->id_cufd,$endPoints->Url,$datos_1->token_delegado,$datos_1->tipo_ambiente,
                         $datos_1->tipo_modalidad,$datos_1->cod_sis,$datos_2->nit);                         
                    
                         if ($a==0) {
                           $intento_2= $intentos+10;
                            $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=1;
                    $crear->descripcion="Obtencion de CUFD en la sucursal.".$value2->codigo_siat."punto de venta".$value2->punto_venta;                                      
                    $crear->save();
                         }else{
                            $errores_1=$a." error al pedir cufd en punto de venta: ".$value2->punto_venta." sucursal: ".$value2->codigo_siat;
                          
                            $error_nivel_1=2;

                            $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$errores_1;                                      
                    $crear->save();
                         }      
                       
                       
                    } 
                    if($error_nivel_1==2){                          
                         
                             $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$errores_1;                                      
                    $crear->save();
                        }

                          

                    sleep($intervalo_seg); 
                    break;

                    case 3:
                        $a=1;
        $catalogo_xx = DB::table('excel__emision')    
        ->select('*')
        ->where('id_catalogo', 6)
        ->where('codigo',1)
        ->first();  
        $endPoints = DB::table('siat__endpoints as se')    
        ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
        ->where('se.tipo', intval($datos_1->tipo_ambiente))
        ->where('se.id', 2)
        ->first(); 

     if ($catalogo_xx==null||$endPoints==null) {
        $error_nivel_1=2;
        $errores_1=$errores_1." no existe datos en la tabla de emision: ";   
         $errores_1=$errores_1." no exite la tabla o el id fue cambiado ya que debe ser el 2 como id pivote: ";   
          $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$errores_1;                                      
                    $crear->save();            
        break;
        }           
                 
               

                 $fecha_h=Carbon::today();
              
                 list($hora, $minuto) = explode(':', $horaDB);

                 $fechaDemo=Carbon::today()->format('Y-m-d\TH:i:s.v');
              //  dd($fechaDemo);
                 $fecha_ini=$fecha_h->setTimeFromTimeString($horaDB);              
                $fecha_fin=$fecha_ini->addHours(22);
          //   dd($fecha_ini."---".$fecha_fin);
                $pasoN=0;
                $codigoRecepcionEventoSignificativo=0;
              
                        if ($error_nivel_1==1) {
                               foreach ($configuracion as $key => $value) { 
                            $intento_2=1;
                           $pasoN=1;// cambiar a 1<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<<
                            $fechaI=Carbon::today()->subDay(2)->setTime(0,0,0)->format('Y-m-d\TH:i:s.v');
                           $fechaF = Carbon::today()->setTime(23, 59, 59)->format('Y-m-d\TH:i:s.v');
                  
  $factura_siat = DB::table('ven__factura_siat')
    ->where('codEstado', '<>', '908')
    ->where('sucursal_siat', $value->codigo_siat)
    ->where('punto_venta', $value->punto_venta)
    ->where('estado', 1)
    ->whereIn('tipo_emision', [2, 4])
    ->where('modalidad', $datos_1->tipo_modalidad)
    ->where('ambiente', $datos_1->tipo_ambiente)
    ->where('fechaEmision','>=',$fechaI)
    ->where('fechaEmision','<=',$fechaF) 
  //  ->whereBetween('fechaEmision', [$fechaI, $fechaF])
    ->select(
        'id',
        'zip_factura',
        'codSector',
        'tipo_emision',
        'modalidad',
        'tipoFacturaDoc',
        'cuf','fechaEmision'
    )
      ->limit(500)
    ->get();
 
    
       
       
   
        if (count($factura_siat)>0) {
            $fechaemision_cantidad = DB::table('ven__factura_siat')
   ->where('codEstado', '<>', '908')
    ->where('sucursal_siat', $value->codigo_siat)
    ->where('punto_venta', $value->punto_venta)
    ->where('estado', 1)
    ->whereIn('tipo_emision', [2, 4])
    ->where('modalidad', $datos_1->tipo_modalidad)
    ->where('ambiente', $datos_1->tipo_ambiente)
    ->where('fechaEmision','>=',$fechaI)
    ->where('fechaEmision','<=',$fechaF) 
    ->selectRaw('
        MIN(fechaEmision) AS fecha_minima,
        MAX(fechaEmision) AS fecha_maxima,
        COUNT(*) AS total_facturas
    ')
    ->first();
  
    $fecha_minima=$fechaemision_cantidad->fecha_minima;
    $fecha_maxima = Carbon::parse($fechaemision_cantidad->fecha_maxima)
    ->addSeconds(20)
    ->format('Y-m-d\TH:i:s.v');
    $total_facturas=$fechaemision_cantidad->total_facturas;

             
            $fechaMenor = $factura_siat->min('fechaEmision');
            $fechaMayor = $factura_siat->max('fechaEmision');

             $intento_2=1;
             $codigoMotivoEvento=$catalogo_xx->codigo;
  $fechaEnvio="0";
  $fechaEnvio = Carbon::now('America/La_Paz')->format('Y-m-d\TH:i:s.v');
  $codigoRecepcionEventoSignificativo=0;
  $codigoRecepcionEventoSignificativo_2=0;
                
        if ($pasoN==1) {
       
                    
                        $a=$this->registroEventoSignificativo_f($fecha_maxima,$fecha_minima,$codigoMotivoEvento
                        ,$value->id_sucursal,$value->punto_venta,$catalogo_xx->descripcion,$datos_1->tipo_ambiente,$value->id,$datos_1->cod_sis,
                        $value->codigo_siat,$datos_1->token_delegado,$endPoints->Url,$value->cufd,$value->cuis,$datos_2->nit);    
               
                        $codigo_registroES=$a['codigo'];
                        $mensaje_registroES=$a['mensaje']; 
                              
                       
                        // 10053200                   
                    // hacer los retornos de a 
                         if ($codigo_registroES==0) {
                           $intento_2= $intentos+10000;
                        
                           $codigoRecepcionEventoSignificativo=$mensaje_registroES;
                           $pasoN=2;
                  
                         }else{                           
                               $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$mensaje_registroES;                                      
                    $crear->save();

                       $error_nivel_1=2;                        
                            $pasoN=100;     
                            break;                                            
                         }                    
                             
                       
        }
                  
        if ($pasoN==2) {
            
           

                        // Crear ZIP temporal.............................
$tmpZip = tempnam(sys_get_temp_dir(), 'siat_');

$nombreTar = storage_path('app/paquete.tar');
$rutaGz    = storage_path('app/paquete.tar.gz');

if (file_exists($nombreTar)) {
    unlink($nombreTar);
}

if (file_exists($rutaGz)) {
    unlink($rutaGz);
}

$tar = new PharData($nombreTar);
$caden_id="";
foreach ($factura_siat as $v) {

    $xml = $v->zip_factura;
    $cuf = $v->cuf;
    $caden_id=$caden_id.$v->id.'x'; 
    if (empty($xml)) {
        continue;
    }

    $rutaTemporal = storage_path('app/temp/' . $cuf . '.xml');

    file_put_contents($rutaTemporal, $xml);

    $tar->addFile($rutaTemporal, $cuf . '.xml');

    // Eliminar el XML temporal
    unlink($rutaTemporal);
}

// Comprimir el TAR
$contenidoTar = file_get_contents($nombreTar);
$gzip = gzencode($contenidoTar, 9);
file_put_contents($rutaGz, $gzip);

// Hash SHA-256
$hashArchivo = hash_file('sha256', $rutaGz);

// Archivo Base64
$archivoBase64 = base64_encode(file_get_contents($rutaGz));

$archivo = $archivoBase64;
$cantidadFacturas = count($factura_siat);
 

                        $a=$this->registroServicioRecepcionPaquete_f($url_s2,$datos_1->token_delegado,$datos_1->tipo_ambiente,$codigoDocumentoSector_2,2,$datos_1->tipo_modalidad
    ,$value->punto_venta,$datos_1->cod_sis,$value->codigo_siat,$value->cufd,$value->cuis,$datos_2->nit,$tipoFacturaDocumento_2,$archivo,$fechaEnvio,
    $hashArchivo,$codigoRecepcionEventoSignificativo,$codigoMotivoEvento,$factura_siat,$cantidadFacturas);                                                
          
    $codigo_registroES=$a['codigo'];
                        $mensaje_registroES=$a['mensaje']; 
              
                         if ($codigo_registroES==0) {
                            $intento_2= $intentos+10;
                           $codigoRecepcionEventoSignificativo_2=$mensaje_registroES;
                           $pasoN=3;
                        
                         }else{
 $error_nivel_1=2;
                           $pasoN=100;
                            $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$mensaje_registroES;                                      
                    $crear->save();
                    break;
                         }      
                     
                   
        }
      
        if ($pasoN==3) {
           
         
             
                    $a=$this->validacionRecepcionPaqueteFactura_f($url_s2,$datos_1->token_delegado,$datos_1->tipo_ambiente,$codigoDocumentoSector_2,
    2,$datos_1->tipo_modalidad,$value->punto_venta,$datos_1->cod_sis,$value->codigo_siat,$value->cufd,$value->cuis,$datos_2->nit,
    $tipoFacturaDocumento_2,$codigoRecepcionEventoSignificativo_2,$factura_siat);
      
    $codigo_registroES=$a['codigo'];
                        $mensaje_registroES=$a['mensaje']; 
                                                         
                    // hacer los retornos de a 
                         if ($codigo_registroES==0) {
                           $intento_2= $intentos+10;
                           $codigoRecepcionEventoSignificativo=$mensaje_registroES;
                           $pasoN=4;
                         $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=1;
                    $crear->descripcion=$mensaje_registroES;                                      
                    $crear->save();
                       break;
                         }else{
                             $error_nivel_1=2;
                            $pasoN=100;
                             $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="automatico";
                    $crear->estado=2;
                    $crear->descripcion=$mensaje_registroES;                                      
                    $crear->save();
                    break;
                         }    
                 
                       
                      
        }
            
             
                 
        }
                       
                    } 
                        }
                      
                 
                    break;    
                    
                    default:
                     
                        $crear=new Siat_Paramatros_sincronizacion();                                
                    $crear->tipo="proceso automatico";
                    $crear->estado=2;
                    $crear->descripcion="error de entrada proceso no adminitido";                                      
                    $crear->save();
                     
                        break;
                }
      
//....................................
             //   $gzip = base64_encode(gzencode($errores_1, 9));          
              //     $crear=new Siat_Paramatros_sincronizacion();                                
               //     $crear->tipo="automatico";
               //     $crear->estado=$error_nivel_1;
               //     $crear->descripcion=$errores_1;                                      
               //     $crear->save();
            Log::info("termino-...."); 
            }
        }  
            });
             // Asignar la frecuencia según el valor en la base de datos
        switch ($frecuencia) {
            case 1:  // Diaria
                $evento->dailyAt($horaDB);
                break;
            case 2:  // Semanal (Ejemplo: Viernes)
                $evento->weeklyOn(5, $horaDB); // 5 = Viernes
                break;
            case 3:  // Último día del mes
                $evento->lastDayOfMonth($horaDB);
                break;
            case 4:  // Trimestral (día 1 de enero, abril, julio, octubre)
                $evento->quarterlyOn(1, $horaDB);
                break;
            default:
                Log::info("Frecuencia no válida.");
        } 
                     
              
        }else{
              $gzip = gzencode($errores_1);
                   $crear=new Siat_Paramatros_sincronizacion();
                    $crear->tipo="automatico";
                    $crear->estado=$error_nivel_1;
                    $crear->descripcion=$gzip;
                    $crear->save();
            Log::info("modo normal-...."); 
        }
       }   

    
       

    /**
     * Register the commands for the application.
     *
     * @return void
     */

    protected function commands()
    {
        $this->load(__DIR__.'/Commands'); // Carga los comandos personalizados
        require base_path('routes/console.php'); // Carga las rutas de consola
    }

       private function perdirCufd_all($codigoPuntoVenta,$codigoSucursal,$cuis,$id_emisor,$cufd,$id_cufd,$url_enpoint,$token_delegado,$codigoAmbiente,$codigoModalidad,$codigoSistema,$nit)
       {
    try {
            
                    $cadena_url=$url_enpoint; 
                    $wsdl = $cadena_url;
                        // Asignación de la URL y API key
                        $wsdl = $cadena_url; 
                        $apikeyValue = 'TokenApi ' .$token_delegado; // Concatenar correctamente el valor del API key
                    
                    // Crear el cuerpo del mensaje SOAP, sustituyendo los valores con los parámetros correspondientes        
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                        <soapenv:Body>
                            <siat:cufd>
                                <SolicitudCufd>
                                    <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                                    <codigoModalidad>{$codigoModalidad}</codigoModalidad>              
                                    <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                                    <codigoSistema>{$codigoSistema}</codigoSistema>
                                    <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                                    <cuis>{$cuis}</cuis>
                                    <nit>{$nit}</nit>
                                </SolicitudCufd>
                            </siat:cufd>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                    $tiempoEspera = DB::table('siat__configuracions')
                    ->where('id', 1)
                    ->value('tiempo_espera'); // Obtiene directamente el valor de la columna
                    if (is_null($tiempoEspera)) {
                        $tiempoEspera = 25;
                    } 
            
                        // Inicializar cURL
                        $ch = curl_init();
            
                        // Configuración de la solicitud cURL
                        curl_setopt($ch, CURLOPT_URL, $wsdl); // Reemplaza con el endpoint correcto
                        curl_setopt($ch, CURLOPT_POST, 1);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $xmlData);
                        curl_setopt($ch, CURLOPT_TIMEOUT, $tiempoEspera); // Espera máximo 30 segundos para la respuesta completa
                        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // Espera máximo 10 segundos para conectarse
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
                $cadena_22=curl_error($ch);
                return "Error: ".$cadena_22;
               // throw new \Exception(curl_error($ch));
            }
            
                        // Cerrar la sesión de cURL
                        curl_close($ch);
            
                  
                    $xml = simplexml_load_string($response);
            
                    $respuesta=$response;
                  
                    // Usar XPath para encontrar el nodo <transaccion>    
                    $transaccion = $xml->xpath('//transaccion');
                    if ($transaccion && isset($transaccion[0])) {
                        if ($transaccion[0]== 'true') {                     
                               
                                $codigo_2 = $xml->xpath('//codigo');
                                $fechaVigencia= $xml->xpath('//fechaVigencia');
                                $direccion= $xml->xpath('//direccion');
                                $codigoControl= $xml->xpath('//codigoControl');                                
                                $fechaActual = Carbon::now(); // Obtiene la fecha y hora actual
                           
                                $actualizar = Siat_Emisor::findOrFail($id_emisor);
                               
                                $existe_cufd = DB::table('siat__cufd')->where('dato', $cufd)->first();
                            
                                if ($existe_cufd) {     
                                                    
                                    DB::table('siat__cufd')->where('dato', $cufd)->where('id',$id_cufd)->update(['estado' =>0,'id_emisor' =>$id_emisor]);
                                    $datos_3=[                        
                                        'dato' => $codigo_2[0],
                                        'fecha_vigencia' => $fechaVigencia[0],
                                        'created_at' => $fechaActual,
                                        'id_emisor' => $id_emisor,
                                        'codigoControl' => $codigoControl[0],
                                        'direccion' => $direccion[0] 
                                    ];
                                    $id_cufd = DB::table('siat__cufd')->insertGetId($datos_3);
            
                                } else {             
                                   
                                    $datos_3=[                        
                                        'dato' => $codigo_2[0],
                                        'fecha_vigencia' => $fechaVigencia[0],
                                        'created_at' => $fechaActual,
                                        'id_emisor' => $id_emisor,
                                        'codigoControl' => $codigoControl[0],
                                        'direccion' => $direccion[0] 
                                    ];
                                    $id_cufd = DB::table('siat__cufd')->insertGetId($datos_3);
                                }
                                $actualizar->id_cufd = $id_cufd;    
                                $actualizar->save();              
                                return 0;
                               
                        }else{
                            return $response;
                        }           
                }else{
                    return $response;
                }             
                            
        
    
    } catch (\Throwable $th) {
        return 1;
    }
}

     private function get_bitacora_v2(){
        $datos = DB::table('sis__bitacora_stock_v2')->get();
        return $datos;    
    }

    private function addTabla_1($data_sucursal,$tipoTabla){
            try {
                $fechaHoy = Carbon::now()->format('Y-m-d');              
                $idsucursal=$data_sucursal;                
                 $generarstocks=$this->generarstocks($idsucursal);
                    foreach ($generarstocks as $key => $value) {   
            $datos_3=[
                'id_producto' => $value->id_producto,
                'stock' => $value->stock_total,
                'fecha_ingreso' => $fechaHoy, 
                'id_sucursal' => $idsucursal,
                'envase' => $value->envase,         
            ];
            
           DB::table('sis_bitacora_stock')->insert($datos_3);  
                    } 
                    return "sucursal:".$data_sucursal." OK";
            } catch (\Throwable $th) {
                return "Sucursal:".$data_sucursal." Error:".$th;
            }                    
    }

    private function addTabla_2($data_sucursal,$tipoTabla){
       
       try {
        $fechaHoy = Carbon::now()->format('Y-m-d');                 
                //---- caso dos por sucursales----
                $idsucursal=$data_sucursal;
                $bd_2=$this->get_bitacora_v2();
                $generarstocks=$this->generarstocks($idsucursal);
// Paso 1: Reindexar $bd_2 por id_producto (para búsquedas rápidas O(1))
$mapaBitacora = [];
foreach ($bd_2 as $registro) {
    // Crear clave única combinando id_producto + envase + id_sucursal
    $key = "{$registro->id_producto}_{$registro->envase}_{$registro->id_sucursal}";
    // Guardar todo el registro en el mapa
    $mapaBitacora[$key] = $registro;
}
// Paso 2: Recorrer los productos nuevos
foreach ($generarstocks as $value) {
    $idProducto = $value->id_producto;
    $stockActual = $value->stock_total;
    $envase=$value->envase;
    
    $key = "{$idProducto}_{$envase}_{$idsucursal}";
   if (isset($mapaBitacora[$key])) {
        // Ya existe en bitácora
        $registro_1 = $mapaBitacora[$key];          
        $anterior = $registro_1->stock;
        $contador = $registro_1->contador + 1;
        $suma = $stockActual + $anterior;

        $datos = [
            'stock' => $stockActual,
            'anterior' => $anterior,
            'suma' => $suma,
            'contador' => $contador,
            'fecha_ingreso' => $fechaHoy,
            'id_sucursal' => $idsucursal,
            'envase' => $value->envase,
        ];

         DB::table('sis__bitacora_stock_v2')
            ->where('id_producto', $idProducto)
            ->where('id_sucursal', $idsucursal)
            ->where('envase', $envase)
            ->update($datos);  
    } else {
        // No existe → crear nuevo
        $datos = [
            'id_producto' => $idProducto,
            'stock' => $stockActual,
            'anterior' => 0,
            'suma' => $stockActual,
            'contador' => 1,
            'fecha_ingreso' => $fechaHoy,
            'id_sucursal' => $idsucursal,
            'envase' => $value->envase,
        ];
        DB::table('sis__bitacora_stock_v2')->insert($datos);
    }
}
        return "sucursal:".$data_sucursal." OK";
       } catch (\Throwable $th) {

        return "Sucursal:".$data_sucursal." Error:".$th;
       }        
    }

    private function  generarstocks($id_sucursal){  
// Subconsulta gettion_tienda stock_total
$gettionTienda = DB::table('prod__productos as pp')
    ->join('tda__ingreso_productos as tip', 'tip.id_prod_producto', '=', 'pp.id')
    ->join('tda__tiendas as tt','tt.id','=','tip.idtienda')
    ->join('adm__sucursals as ass','tt.idsucursal','=','ass.id') 
    ->join('pivot__modulo_tienda_almacens as pivot', function ($join) {
        $join->on('pivot.id_ingreso', '=', 'tip.id')
             ->where('pivot.tipo', '=', 'TDA');
    })
    ->join('ges_pre__venta2s as gpv2', 'gpv2.id_table_ingreso_tienda_almacen', '=', 'pivot.id')
    ->join('prod__dispensers as pd', DB::raw("pd.id"), '=', DB::raw("
        CASE 
            WHEN tip.envase = 'primario' THEN pp.iddispenserprimario
            WHEN tip.envase = 'secundario' THEN pp.iddispensersecundario
            WHEN tip.envase = 'terciario' THEN pp.iddispenserterciario
        END
    "))
    ->join('prod__forma_farmaceuticas as pff', DB::raw("pff.id"), '=', DB::raw("
        CASE 
            WHEN tip.envase = 'primario' THEN pp.idformafarmaceuticaprimario
            WHEN tip.envase = 'secundario' THEN pp.idformafarmaceuticasecundario
            WHEN tip.envase = 'terciario' THEN pp.idformafarmaceuticaterciario
        END
    "))
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->select(
        'pp.id as id_producto',
        'pl.nombre as nombre_linea',
        'pl.tiempo_demora',
        'pp.nombre as nombre_producto',
        DB::raw("
            CASE
                WHEN tip.envase = 'primario' THEN pp.tiempopedidoprimario
                WHEN tip.envase = 'secundario' THEN pp.tiempopedidosecundario
                WHEN tip.envase = 'terciario' THEN pp.tiempopedidoterciario
                ELSE NULL
            END as tiempo_producto
        "),
        'pd.nombre as nombre_dis',
        DB::raw("
            CASE
                WHEN tip.envase = 'primario' THEN pp.cantidadprimario
                WHEN tip.envase = 'secundario' THEN pp.cantidadsecundario
                WHEN tip.envase = 'terciario' THEN pp.cantidadterciario
                ELSE NULL
            END as cantidad_dispenser_producto
        "),
        'pff.nombre as nombre_forma_farmaceutica',
        DB::raw("
            CASE
                WHEN tip.envase = 'primario' THEN pp.preciolistaprimario
                WHEN tip.envase = 'secundario' THEN pp.preciolistasecundario
                WHEN tip.envase = 'terciario' THEN pp.preciolistaterciario
                ELSE NULL
            END as precio_lista_producto
        "),
        'tip.stock_ingreso',
        'gpv2.utilidad_neto_gespreventa',
        'gpv2.costo_compra_gespreventa',
        'tip.envase',
        DB::raw("'Tienda' as tipo")
    )
        ->where('ass.id',$id_sucursal);
      
        

// Subconsulta gettion_almacen
$gettionAlmacen = DB::table('prod__productos as pp')
    ->join('alm__ingreso_producto as aip', 'aip.id_prod_producto', '=', 'pp.id')
    ->join('alm__almacens as aa', 'aip.idalmacen', '=', 'aa.id')
    ->join('adm__sucursals as ass', 'aa.idsucursal', '=', 'ass.id')

    ->join('pivot__modulo_tienda_almacens as pivot', function ($join) {
        $join->on('pivot.id_ingreso', '=', 'aip.id')
             ->where('pivot.tipo', '=', 'ALM');
    })
    ->join('ges_pre__venta2s as gpv2', 'gpv2.id_table_ingreso_tienda_almacen', '=', 'pivot.id')
    ->join('prod__dispensers as pd', DB::raw("pd.id"), '=', DB::raw("
        CASE 
            WHEN aip.envase = 'primario' THEN pp.iddispenserprimario
            WHEN aip.envase = 'secundario' THEN pp.iddispensersecundario
            WHEN aip.envase = 'terciario' THEN pp.iddispenserterciario
        END
    "))
    ->join('prod__forma_farmaceuticas as pff', DB::raw("pff.id"), '=', DB::raw("
        CASE 
            WHEN aip.envase = 'primario' THEN pp.idformafarmaceuticaprimario
            WHEN aip.envase = 'secundario' THEN pp.idformafarmaceuticasecundario
            WHEN aip.envase = 'terciario' THEN pp.idformafarmaceuticaterciario
        END
    "))
    ->join('prod__lineas as pl', 'pl.id', '=', 'pp.idlinea')
    ->select(
        'pp.id as id_producto',
        'pl.nombre as nombre_linea',
        'pl.tiempo_demora',
        'pp.nombre as nombre_producto',
        DB::raw("
            CASE
                WHEN aip.envase = 'primario' THEN pp.tiempopedidoprimario
                WHEN aip.envase = 'secundario' THEN pp.tiempopedidosecundario
                WHEN aip.envase = 'terciario' THEN pp.tiempopedidoterciario
                ELSE NULL
            END as tiempo_producto
        "),
        'pd.nombre as nombre_dis',
        DB::raw("
            CASE
                WHEN aip.envase = 'primario' THEN pp.cantidadprimario
                WHEN aip.envase = 'secundario' THEN pp.cantidadsecundario
                WHEN aip.envase = 'terciario' THEN pp.cantidadterciario
                ELSE NULL
            END as cantidad_dispenser_producto
        "),
        'pff.nombre as nombre_forma_farmaceutica',
        DB::raw("
            CASE
                WHEN aip.envase = 'primario' THEN pp.preciolistaprimario
                WHEN aip.envase = 'secundario' THEN pp.preciolistasecundario
                WHEN aip.envase = 'terciario' THEN pp.preciolistaterciario
                ELSE NULL
            END as precio_lista_producto
        "),
        'aip.stock_ingreso',
        'gpv2.utilidad_neto_gespreventa',
        'gpv2.costo_compra_gespreventa',
        'aip.envase',
        DB::raw("'Almacen' as tipo")
    )
    ->where('ass.id',$id_sucursal);

// Unión de tienda y almacén
$combinado = $gettionTienda->unionAll($gettionAlmacen);

// Consulta principal con agrupación
$resultado = DB::table(DB::raw("({$combinado->toSql()}) as sub"))
    ->mergeBindings($combinado)
    ->select(
        'sub.id_producto',
        'sub.nombre_linea',
        'sub.tiempo_demora',
        'sub.nombre_producto',
        'sub.tiempo_producto',
        'sub.nombre_dis',
        'sub.cantidad_dispenser_producto',
        'sub.nombre_forma_farmaceutica',
        'sub.precio_lista_producto',
        DB::raw('SUM(sub.stock_ingreso) AS stock_total'),
        DB::raw('AVG(sub.utilidad_neto_gespreventa) AS utilidad_neta'),
        DB::raw('AVG(sub.costo_compra_gespreventa) AS precio_unitario'),
        'sub.envase',
        'sub.tipo'
    )
    ->groupBy(
        'sub.id_producto',
        'sub.nombre_linea',
        'sub.tiempo_demora',
        'sub.nombre_producto',
        'sub.tiempo_producto',
        'sub.nombre_dis',
        'sub.cantidad_dispenser_producto',
        'sub.nombre_forma_farmaceutica',
        'sub.precio_lista_producto',
        'sub.envase',
        'sub.tipo'
    )
    ->get();

    return $resultado;     
    }


     private function sincronizar_m_a($codigoAmbiente,$token_delegado,$codigoSistema,$nit,$codigoPuntoVenta,$codigoSucursal,$cuis){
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
    $xmlData = $this->endpoint($codigoAmbiente, $codigoPuntoVenta, $codigoSistema, $codigoSucursal, $cuis, $nit, $numero);
    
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
   
    $respuesta_final= $this->operacionSincro($numero,$response);      
    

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

    public function endpoint($codigoAmbiente, $codigoPuntoVenta, $codigoSistema, $codigoSucursal, $cuis, $nit, $n) {
        $xmlData = null;
        switch ($n) {
            case 0:
                $xmlData = <<<EOD
                <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                    <soapenv:Header/>
                    <soapenv:Body>
                        <siat:verificarComunicacion/>
                    </soapenv:Body>
                </soapenv:Envelope>
                EOD;
                break;
            case 1:
                $xmlData = <<<EOD
                <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                   <soapenv:Header/>
                   <soapenv:Body>
                      <siat:sincronizarActividades>
                         <SolicitudSincronizacion> 
                            <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                            <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                            <codigoSistema>$codigoSistema</codigoSistema>
                            <codigoSucursal>$codigoSucursal</codigoSucursal>
                            <cuis>$cuis</cuis>
                            <nit>$nit</nit>
                         </SolicitudSincronizacion>
                      </siat:sincronizarActividades>
                   </soapenv:Body>
                </soapenv:Envelope>
                EOD;
            
                break;
            case 2:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                        <soapenv:Body>
                            <siat:sincronizarFechaHora>
                                <SolicitudSincronizacion>
                                    <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                    <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                    <codigoSistema>$codigoSistema</codigoSistema>
                                    <codigoSucursal>$codigoSucursal</codigoSucursal>
                                    <cuis>$cuis</cuis>
                                    <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarFechaHora>
                        </soapenv:Body>
                        </soapenv:Envelope>
                    EOD;
                    break;
                case 3:                              
                        $xmlData = <<<EOD
                        <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                            <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarListaActividadesDocumentoSector>
                                    <SolicitudSincronizacion>
                                        <codigoAmbiente>$codigoAmbiente</codigoAmbiente>          
                                        <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                        <codigoSistema>$codigoSistema</codigoSistema>
                                        <codigoSucursal>$codigoSucursal</codigoSucursal>
                                        <cuis>$cuis</cuis>
                                        <nit>$nit</nit>
                                        </SolicitudSincronizacion>
                                </siat:sincronizarListaActividadesDocumentoSector>
                            </soapenv:Body>
                        </soapenv:Envelope>
                        EOD;
                        break;    
                    case 4:                              
                            $xmlData = <<<EOD
                            <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                                <soapenv:Header/>
                                    <soapenv:Body>
                                        <siat:sincronizarListaLeyendasFactura>
                                        <SolicitudSincronizacion>
                                        <codigoAmbiente>$codigoAmbiente</codigoAmbiente>           
                                        <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                        <codigoSistema>$codigoSistema</codigoSistema>
                                        <codigoSucursal>$codigoSucursal</codigoSucursal>
                                        <cuis>$cuis</cuis>
                                        <nit>$nit</nit>
                                        </SolicitudSincronizacion>
                                    </siat:sincronizarListaLeyendasFactura>
                                </soapenv:Body>
                            </soapenv:Envelope>
                            EOD;
                    break;  
                    case 5:                              
                        $xmlData = <<<EOD
                        <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                            <soapenv:Header/>
                                <soapenv:Body>
                                    <siat:sincronizarListaMensajesServicios>
                                    <SolicitudSincronizacion>
                                    <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                    <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                    <codigoSistema>$codigoSistema</codigoSistema>
                                    <codigoSucursal>$codigoSucursal</codigoSucursal>
                                    <cuis>$cuis</cuis>
                                    <nit>$nit</nit>
                                    </SolicitudSincronizacion>
                                </siat:sincronizarListaMensajesServicios>
                            </soapenv:Body>
                        </soapenv:Envelope>
                        EOD;
                    break;
                case 6:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarListaProductosServicios>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarListaProductosServicios>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;      
                case 7:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaEventosSignificativos>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaEventosSignificativos>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;  
                case 8:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaMotivoAnulacion>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaMotivoAnulacion>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 9:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaPaisOrigen>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaPaisOrigen>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 10:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoDocumentoIdentidad>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoDocumentoIdentidad>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 11:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoDocumentoSector>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>            
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoDocumentoSector>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 12:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoEmision>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>           
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoEmision>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 13:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoHabitacion>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoHabitacion>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 14:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoMetodoPago>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoMetodoPago>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 15:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoMoneda>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoMoneda>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 16:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTiposFactura>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTiposFactura>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 17:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaTipoPuntoVenta>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaTipoPuntoVenta>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;
                case 18:                              
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                            <soapenv:Body>
                                <siat:sincronizarParametricaUnidadMedida>
                                <SolicitudSincronizacion>
                                <codigoAmbiente>$codigoAmbiente</codigoAmbiente>
                                <codigoPuntoVenta>$codigoPuntoVenta</codigoPuntoVenta>
                                <codigoSistema>$codigoSistema</codigoSistema>
                                <codigoSucursal>$codigoSucursal</codigoSucursal>
                                <cuis>$cuis</cuis>
                                <nit>$nit</nit>
                                </SolicitudSincronizacion>
                            </siat:sincronizarParametricaUnidadMedida>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                break;

            default:
                return "Opción no válida";
        }

        return $xmlData;
    }

    public function query_($n){
        $query="";
        switch ($n) {
            case 1:
                $query = DB::table('excel__emision')->where('id_catalogo', 15)->get();
                break;
            case 2:
                $query = Carbon::now()->format('Y-m-d H:i:s');
                break;
            case 3:   
                $query = DB::table('excel__emision')->where('id_catalogo', 3)->get();
                break;
            case 4:
                $query = DB::table('excel__emision')->where('id_catalogo', 11)->whereNotNull('id_erp')->get();
                break;
            case 5:
                $query = DB::table('excel__emision')->where('id_catalogo', 5)->get();
                break; 
            case 6:
                $query = DB::table('excel__emision')->where('id_catalogo', 16)->get();
                break;   
            case 7:
                $query = DB::table('excel__emision')->where('id_catalogo', 6)->get();
                break;
            case 8:
                $query = DB::table('excel__emision')->where('id_catalogo', 4)->get();
                break; 
            case 9:
                $query = DB::table('excel__emision')->where('id_catalogo', 10)->get();
                break; 
            case 10:
                $query = DB::table('excel__emision')->where('id_catalogo', 7)->get();
                break;
            case 11:
                $query = DB::table('excel__emision')->where('id_catalogo', 3)->whereNull('id_erp')->get();
                break;   
            case 12:
                $query = DB::table('excel__emision')->where('id_catalogo', 1)->get();
                break;  
            case 13:
                $query = DB::table('excel__emision')->where('id_catalogo', 14)->get();
                break;
            case 14:
                $query = DB::table('excel__emision')->where('id_catalogo', 8)->get();
                break;  
            case 15:
                $query = DB::table('excel__emision')->where('id_catalogo', 9)->get();
                break;
            case 16:
                $query = DB::table('excel__emision')->where('id_catalogo', 2)->get();
                break;
            case 17:
                $query = DB::table('excel__emision')->where('id_catalogo', 13)->get();
                break;  
            case 18:
                $query = DB::table('excel__emision')->where('id_catalogo', 12)->get();
                break;                                                 
            default:
                      
                break;
        }
        return $query;
    }

   public function operacionSincro($n,$response){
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
                      
                $data_query = $this->query_($n);  
               
             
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
                        
                        
                            $data_query = $this->query_($n);     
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
            $data_query = $this->query_($n); 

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
                            $data_query = $this->query_($n);  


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
                            $data_query = $this->query_($n); 
                            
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
                            $data_query = $this->query_($n); 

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
                            $data_query = $this->query_($n);      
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
                            $data_query = $this->query_($n);                     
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n);   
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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
                            $data_query = $this->query_($n); 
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


    private function registroEventoSignificativo_f($fecha_fin,$fecha_ini,$codigoMotivoEvento
    ,$id_sucursal,$codigoPuntoVenta,$contingencia_descripcion,$codigoAmbiente,$id_emisor
    ,$codigoSistema,$codigoSucursal,$tokenDelegado,$endPointsUrl,$cufd,$cuis,$nit
    ){

    try {
             
                 
           //   $fechaHoraFinEvento = Carbon::parse($fecha_fin)->format('Y-m-d\TH:i:s.v');
            //   $fechaHoraInicioEvento = Carbon::parse($fecha_ini)->format('Y-m-d\TH:i:s.v');
            //  $fechaHoraFinEvento= '2026-07-24T04:51:40.748';
            //   $fechaHoraInicioEvento='2026-07-24T03:51:27.399';
            
         
$descripcion=$contingencia_descripcion;
        $cadena_url=$endPointsUrl; 
    
        $fecha_22 = Carbon::parse($fecha_ini)->format('Y-m-d H:i:s');
    $cufdAnterior = DB::table('siat__cufd as c')
    ->select('c.dato as cufd_evento')
    ->where('c.id_emisor', $id_emisor)
    ->whereRaw('? BETWEEN c.created_at AND c.fecha_vigencia', [$fecha_22])
    ->first();

    if (!$cufdAnterior || $cufdAnterior==null) {
    return [
        'codigo' => 1,
        'mensaje' => "No se encontro cufd en ese rango de fecha inicial de evento."
    ];
    }
  $cufdAnterior= $cufdAnterior->cufd_evento;
         
        $wsdl = $cadena_url;
          
              // Asignación de la URL y API key
        $apikeyValue = 'TokenApi ' .$tokenDelegado; // Concatenar correctamente el valor del API key
                // Crear el cuerpo del mensaje SOAP, sustituyendo los valores con los parámetros correspondientes
        
        $xmlData = <<<EOD
         <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
            <soapenv:Header/>
            <soapenv:Body>
               <siat:registroEventoSignificativo>
                  <SolicitudEventoSignificativo>
                    <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                    <codigoMotivoEvento>{$codigoMotivoEvento}</codigoMotivoEvento>
                    <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                    <codigoSistema>{$codigoSistema}</codigoSistema>
                    <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                    <cufd>{$cufd}</cufd>
                    <cufdEvento>{$cufdAnterior}</cufdEvento>
                    <cuis>{$cuis}</cuis>
                    <descripcion>{$descripcion}</descripcion>
                    <fechaHoraFinEvento>{$fecha_fin}</fechaHoraFinEvento>
                    <fechaHoraInicioEvento>{$fecha_ini}</fechaHoraInicioEvento>
                    <nit>{$nit}</nit>
                  </SolicitudEventoSignificativo>
               </siat:registroEventoSignificativo>
            </soapenv:Body>
         </soapenv:Envelope>
         EOD;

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
                if (empty($response)) {
                     return [
        'codigo' => 1,
        'mensaje' => $response
    ];
      
                }
                
// Convertir la respuesta en un objeto SimpleXMLElement
        $xml = simplexml_load_string($response);   
        $respuesta=$response;
  
         // Usar XPath para encontrar el nodo <transaccion>   
    
        $transaccion = $xml->xpath('//transaccion');
         
        if ($transaccion && isset($transaccion[0])) {
            if ($transaccion[0]== 'true') {    
                $codigoRecepcionEventoSignificativo = $xml->xpath('//codigoRecepcionEventoSignificativo');
                $codigo_1=  html_entity_decode($codigoRecepcionEventoSignificativo[0], ENT_QUOTES, 'UTF-8');
           

             
                return ['codigo' => 0,'mensaje' => $codigo_1];             
                }else{
          
                return ['codigo' => 1,'mensaje' => $respuesta];
            }
        }else {
       
            return ['codigo' => 1,'mensaje' => $respuesta];
        }



    } catch (\Throwable $th) {      
            return ['codigo' => 1,'mensaje' => $respuesta];
    }
    }


    private function registroServicioRecepcionPaquete_f($url_enpoint,$tokenDelegado,$codigoAmbiente,$codigoDocumentoSector,$codigoEmision,$codigoModalidad
    ,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$cufd,$cuis,$nit,$tipoFacturaDocumento,$archivo,$fechaEnvio,
    $hashArchivo,$codigoEvento,$codigoMotivoEvento,$factura,$cantidadFacturas){
        try {
     
             $cadena_url=$url_enpoint;
             
         
        $wsdl = $cadena_url;
        // Asignación de la URL y API key
        $apikeyValue = 'TokenApi ' .$tokenDelegado; // Concatenar correctamente el valor del API key
        
            
         $xmlData = <<<EOD
         <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/"> 
            <soapenv:Header/>
            <soapenv:Body>
               <siat:recepcionPaqueteFactura>
                    <SolicitudServicioRecepcionPaquete>
                        <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                        <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
                        <codigoEmision>{$codigoEmision}</codigoEmision>
                        <codigoModalidad>{$codigoModalidad}</codigoModalidad>
                        <!--Optional:-->
                        <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                        <codigoSistema>{$codigoSistema}</codigoSistema>
                        <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                        <cufd>{$cufd}</cufd>
                        <cuis>{$cuis}</cuis>
                        <nit>{$nit}</nit>
                        <tipoFacturaDocumento>{$tipoFacturaDocumento}</tipoFacturaDocumento>
                        <archivo>{$archivo}</archivo>
                        <fechaEnvio>{$fechaEnvio}</fechaEnvio>
                        <hashArchivo>{$hashArchivo}</hashArchivo>                        
                        <cantidadFacturas>{$cantidadFacturas}</cantidadFacturas>
                        <codigoEvento>{$codigoEvento}</codigoEvento>
                  </SolicitudServicioRecepcionPaquete>
               </siat:recepcionPaqueteFactura>
            </soapenv:Body>
         </soapenv:Envelope>
         EOD;
     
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
                if (empty($response)) {
                    return ['codigo' => 1,'mensaje' => $response];  
                }
    // Convertir la respuesta en un objeto SimpleXMLElement
        $xml = simplexml_load_string($response);   
        $respuesta=$response;
      
          // Usar XPath para encontrar el nodo <transaccion>   
    
        $transaccion = $xml->xpath('//transaccion');
      
         if ($transaccion && isset($transaccion[0])) {

            if ($transaccion[0]== 'true') {  
                sleep(2);
                $codigoDescripcion = $xml->xpath('//codigoDescripcion');
                $codigoEstado = $xml->xpath('//codigoEstado');
                $codigoRecepcion = $xml->xpath('//codigoRecepcion');

 foreach ($factura as $v) {
                     $data_load_2 = [
                                        'codDescripcion' =>  html_entity_decode($codigoDescripcion[0], ENT_QUOTES, 'UTF-8'),
                                        'codEstado' =>  html_entity_decode($codigoEstado[0], ENT_QUOTES, 'UTF-8'), 
                                        'codRecepcion' => html_entity_decode($codigoRecepcion[0], ENT_QUOTES, 'UTF-8'), 
                                        'enviado'=>1
                                        ];                
                                        DB::table('ven__factura_siat')->where('id', $v->id)->update($data_load_2);  
                }
              $codigoRecepcion=  html_entity_decode($codigoRecepcion[0], ENT_QUOTES, 'UTF-8');
        
               return ['codigo' => 0,'mensaje' => $codigoRecepcion];  
            }else{
            
                return ['codigo' => 1,'mensaje' => $respuesta];
            }
         }else{
      
            return ['codigo' => 1,'mensaje' => $respuesta];
         }   
       
        } catch (\Throwable $th) {
             return ['codigo' => 1,'mensaje' => $th];
           
        }        
    }

    private function validacionRecepcionPaqueteFactura_f($url_endpoint,$tokenDelegado,$codigoAmbiente,$codigoDocumentoSector,
    $codigoEmision,$codigoModalidad,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$cufd,$cuis,$nit,$tipoFacturaDocumento,$codigoRecepcion,
    $factura
    ){
        try {
          
           
            $wsdl = $url_endpoint;
        // Asignación de la URL y API key
        $apikeyValue = 'TokenApi ' .$tokenDelegado; // Concatenar correctamente el valor del API key

                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                    <soapenv:Header/>
                    <soapenv:Body>
                    <siat:validacionRecepcionPaqueteFactura>
                        <SolicitudServicioValidacionRecepcionPaquete>
                            <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                            <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
                            <codigoEmision>{$codigoEmision}</codigoEmision>
                            <codigoModalidad>{$codigoModalidad}</codigoModalidad>
                            <!--Optional:-->
                            <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                            <codigoSistema>{$codigoSistema}</codigoSistema>
                            <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                            <cufd>{$cufd}</cufd>
                            <cuis>{$cuis}</cuis>
                            <nit>{$nit}</nit>
                            <tipoFacturaDocumento>{$tipoFacturaDocumento}</tipoFacturaDocumento>
                        <codigoRecepcion>{$codigoRecepcion}</codigoRecepcion>                        
                    </SolicitudServicioValidacionRecepcionPaquete>
                    </siat:validacionRecepcionPaqueteFactura>
                    </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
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
                        if (empty($response)) {
                           return ['codigo' => 1,'mensaje' => $response];
                        }
                        // Convertir la respuesta en un objeto SimpleXMLElement
        $xml = simplexml_load_string($response);   
        $respuesta=$response;
       
               // Usar XPath para encontrar el nodo <transaccion>   
        $transaccion = $xml->xpath('//transaccion');
          if ($transaccion && isset($transaccion[0])) {
                if ($transaccion[0]== 'true') {
                              $codigoDescripcion = $xml->xpath('//codigoDescripcion');
                    $codigoEstado = $xml->xpath('//codigoEstado');
                    $codigoRecepcion = $xml->xpath('//codigoRecepcion');
                      foreach ($factura as $v) {
                     $data_load_2 = [
                                        'codDescripcion' =>  html_entity_decode($codigoDescripcion[0], ENT_QUOTES, 'UTF-8'),
                                        'codEstado' =>  html_entity_decode($codigoEstado[0], ENT_QUOTES, 'UTF-8'), 
                                        'codRecepcion' => html_entity_decode($codigoRecepcion[0], ENT_QUOTES, 'UTF-8'), 
                                        'enviado'=>1
                                        ];                
                                        DB::table('ven__factura_siat')->where('id', $v->id)->update($data_load_2);  
                }
               
                      return ['codigo' => 0,'mensaje' => $respuesta];
                }else{
                     
                return ['codigo' => 1,'mensaje' => $respuesta];
                }
          }else{
            
                return ['codigo' => 1,'mensaje' => $respuesta];
          }        

         
        } catch (\Throwable $th) {
            return ['codigo' => 1,'mensaje' => $th];
        }
    }

    private function sendContingencia($id_factura_siat,$descripcion_contigencia,$fin_fecha,
    $id_cufd,$codigoSucursal,$codigoPuntoVenta,$ini_fecha,$id_siat_sucursal,$factura_codSector,
    $zip_factura,$factura_tipo_emision,$modalidad,$tipoFacturaDocumento,
    $codigoSistema,$codigoAmbiente,$tokenDelegado,$tiempoEspera,$tipoModalidad,
    $cuf            
    ){
                 try {
           
         DB::beginTransaction(); 
                $id=$id_factura_siat;
                $codigoMotivoEvento=1;
                $descripcion=$descripcion_contigencia;

                $fechaHoraFinEvento = Carbon::parse($fin_fecha)->format('Y-m-d\TH:i:s.v');                
                $id_cufd_modal=$id_cufd;        
                $fechaHoraInicioEvento = Carbon::parse($ini_fecha)->format('Y-m-d\TH:i:s.v');
                $id_suc_siat=$id_siat_sucursal;
        $codSector=$factura_codSector;       
        $tipo_emision_=$factura_tipo_emision;
        $modalidad_=$modalidad;
        $tipoFacturaDoc_=$tipoFacturaDocumento;

         

               
                $query_1 = DB::table('siat__emisors as e')
    ->leftJoin('siat__cuis as cuis', 'cuis.id', '=', 'e.id_cuis')
    ->leftJoin('siat__cufd as cufd', 'cufd.id', '=', 'e.id_cufd')
    ->where('e.id_siat_sucursal', $id_suc_siat)
    ->where('e.estado', 1)
    ->where('e.id_punto_venta', $codigoPuntoVenta)
    ->where('e.delete', 0)
    ->select('cuis.dato as cuis','cufd.dato as cufd')
    ->first();
                if (!$query_1) {
                    return "no exite el cuis o cufd para esta sucursal y punto de venta";
                }
        
        $cuis=$query_1->cuis;
        $cufd=$query_1->cufd;

   //    $query_2 = DB::table('siat__configuracions as e')    
   // ->where('e.id', 1)
   // ->select('e.cod_sis','e.tipo_ambiente','e.token_delegado','e.tiempo_espera','e.tipo_modalidad')
  //  ->first();

  //   if (!$query_2) {
   //     return "La tabla de configuracion no tiene los datos para hacer esta operacion.";
  //      }

    

                     
$tablaCatalogo_siat = DB::table('siat__catalogo_lista_siat as c')
    ->join('excel__emision as e', function ($join) {
        $join->on('e.id_catalogo', '=', 'c.id_catalogo')
             ->on('e.descripcion', '=', 'c.descripcion');
    })
    ->join('siat__endpoints as s', function ($join) {
        $join->on('s.Descripcion', '=', 'c.descripcion');
    })
    ->select('c.id','c.id_catalogo','c.codigo','c.descripcion','e.s2','s.URL as url','s.modalidad')
    ->where('c.id_catalogo', 3)
    ->where('s.tipo', 2)
    ->first();

    if (!$tablaCatalogo_siat) {
       return "No existe datos en la tabla catalogo de lista siat revise que no tenag espacios o datos inicesarios, de la tabla emision  el espacio descripcion.";
    }

    if($tablaCatalogo_siat->s2==null||$tablaCatalogo_siat->s2==""){
        return "no existe datos en espacio s2 de la tabla emision.";
    }
    
    $escada=explode('x', $tablaCatalogo_siat->s2);
    $escada=array_filter($escada);
   $factura_siat_2 = 0;

foreach ($escada as $codigo) {
    if (DB::table('excel__emision')->where('codigo', $codigo)->exists()) {
        $factura_siat_2 = 1;
        break;
    }
}

if ($factura_siat_2==0) {
    return "no existe un codigo a sociado a la tabla emision";
}

 $url_s2=$tablaCatalogo_siat->url;
 

        $cufdAnterior = DB::table('siat__cufd')
        ->where('id', $id_cufd_modal)
        ->value('dato');

        if ($cufdAnterior==null) {
        return "No existe el cufd o la tabla.";
        }
        
       $nit = DB::table('adm__config_erp')
        ->where('id',1)
        ->value('nit');

        if ($nit==null) {
        return "NIT sin configurar.";
        }

        $endPoints = DB::table('siat__endpoints as se')    
        ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
        ->where('se.tipo', intval($codigoAmbiente))
        ->where('se.id', 2)
        ->first(); 

                if (!$endPoints) {
                    return "no exite la tabla o el id fue cambiado ya que debe ser el 2 como id pivote";
                }

        $cadena_url=$endPoints->Url; 
         
        $wsdl = $cadena_url;
        // Asignación de la URL y API key
        $apikeyValue = 'TokenApi ' .$tokenDelegado; // Concatenar correctamente el valor del API key
                // Crear el cuerpo del mensaje SOAP, sustituyendo los valores con los parámetros correspondientes
    
        $xmlData = <<<EOD
         <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
            <soapenv:Header/>
            <soapenv:Body>
               <siat:registroEventoSignificativo>
                  <SolicitudEventoSignificativo>
                    <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                    <codigoMotivoEvento>{$codigoMotivoEvento}</codigoMotivoEvento>
                    <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                    <codigoSistema>{$codigoSistema}</codigoSistema>
                    <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                    <cufd>{$cufd}</cufd>
                    <cufdEvento>{$cufdAnterior}</cufdEvento>
                    <cuis>{$cuis}</cuis>
                    <descripcion>{$descripcion}</descripcion>
                    <fechaHoraFinEvento>{$fechaHoraFinEvento}</fechaHoraFinEvento>
                    <fechaHoraInicioEvento>{$fechaHoraInicioEvento}</fechaHoraInicioEvento>
                    <nit>{$nit}</nit>
                  </SolicitudEventoSignificativo>
               </siat:registroEventoSignificativo>
            </soapenv:Body>
         </soapenv:Envelope>
         EOD;
       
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
                if (empty($response)) {
    return("Error 2: ".$response);
}

// Convertir la respuesta en un objeto SimpleXMLElement
        $xml = simplexml_load_string($response);   
        $respuesta=$response;
         // Usar XPath para encontrar el nodo <transaccion>   
    
        $transaccion = $xml->xpath('//transaccion');
      
         if ($transaccion && isset($transaccion[0])) {

            if ($transaccion[0]== 'true') {  
                                 
                  $codigoRecepcionEventoSignificativo = $xml->xpath('//codigoRecepcionEventoSignificativo');
              $codigo_1=  html_entity_decode($codigoRecepcionEventoSignificativo[0], ENT_QUOTES, 'UTF-8');

                $fechaEnvio = Carbon::now('America/La_Paz')->format('Y-m-d\TH:i:s.v');

                
// XML que viene de la base de datos
$xml = $zip_factura;

// Validar que exista XML
if(empty($xml)){
    return "XML vacío";
}


// Crear ZIP temporal.............................
$tmpZip = tempnam(sys_get_temp_dir(), 'siat_');
$nombreTar = storage_path('app/paquete.tar');

if (file_exists($nombreTar)) {
    unlink($nombreTar);
}

$tar = new PharData($nombreTar);
 $rutaTemporal = storage_path('app/temp/'.$cuf.'.xml');
  file_put_contents($rutaTemporal,$xml);

  $tar->addFile($rutaTemporal,$cuf.'.xml');

  //... parte dos
  $contenidoTar = file_get_contents($nombreTar);

$gzip = gzencode($contenidoTar, 9);

$rutaGz = storage_path('app/paquete.tar.gz');

file_put_contents($rutaGz, $gzip);

//parte 3
$hashArchivo = hash_file('sha256',$rutaGz);
//parte 4
$archivoBase64 = base64_encode(file_get_contents($rutaGz));
//parte 5
$archivo = $archivoBase64;
$hashArchivo = $hashArchivo;
//$cantidadFacturas = count($factur);
/*
foreach ($facturas as $factura) {

    $rutaTemporal = storage_path(
        'app/temp/'.$factura->cuf.'.xml'
    );

    file_put_contents(
        $rutaTemporal,
        $factura->xml
    );

    $tar->addFile(
        $rutaTemporal,
        $factura->cuf.'.xml'
    );
}
*/

//..........................

$cadena_url=$url_s2; 
         
        $wsdl = $cadena_url;
        // Asignación de la URL y API key
        $apikeyValue = 'TokenApi ' .$tokenDelegado; // Concatenar correctamente el valor del API key
        
            
         $xmlData = <<<EOD
         <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/"> 
            <soapenv:Header/>
            <soapenv:Body>
               <siat:recepcionPaqueteFactura>
                    <SolicitudServicioRecepcionPaquete>
                        <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                        <codigoDocumentoSector>{$codSector}</codigoDocumentoSector>
                        <codigoEmision>{$tipo_emision_}</codigoEmision>
                        <codigoModalidad>{$modalidad_}</codigoModalidad>
                        <!--Optional:-->
                        <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                        <codigoSistema>{$codigoSistema}</codigoSistema>
                        <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                        <cufd>{$cufd}</cufd>
                        <cuis>{$cuis}</cuis>
                        <nit>{$nit}</nit>
                        <tipoFacturaDocumento>{$tipoFacturaDoc_}</tipoFacturaDocumento>
                        <archivo>{$archivo}</archivo>
                        <fechaEnvio>{$fechaEnvio}</fechaEnvio>
                        <hashArchivo>{$hashArchivo}</hashArchivo>                        
                        <cantidadFacturas>1</cantidadFacturas>
                        <codigoEvento>{$codigo_1}</codigoEvento>
                  </SolicitudServicioRecepcionPaquete>
               </siat:recepcionPaqueteFactura>
            </soapenv:Body>
         </soapenv:Envelope>
         EOD;
         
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
                if (empty($response)) {
    return("Error 2: ".$response);
}
    // Convertir la respuesta en un objeto SimpleXMLElement
        $xml = simplexml_load_string($response);   
        $respuesta=$response;
      
          // Usar XPath para encontrar el nodo <transaccion>   
    
        $transaccion = $xml->xpath('//transaccion');
      
         if ($transaccion && isset($transaccion[0])) {

            if ($transaccion[0]== 'true') {  
                sleep(2);
                $codigoDescripcion = $xml->xpath('//codigoDescripcion');
                $codigoEstado = $xml->xpath('//codigoEstado');
                $codigoRecepcion = $xml->xpath('//codigoRecepcion');

                $data_load = [
                    'tipo_contigencia' => intval($codigoMotivoEvento),
                    'codDescripcion' =>  html_entity_decode($codigoDescripcion[0], ENT_QUOTES, 'UTF-8')." E",
                    'codEstado' =>  html_entity_decode($codigoEstado[0], ENT_QUOTES, 'UTF-8'), 
                    'codRecepcion' => html_entity_decode($codigoRecepcion[0], ENT_QUOTES, 'UTF-8') 

                ];                
                 DB::table('ven__factura_siat')->where('id', $id)->update($data_load);  

              $codigoRecepcion=  html_entity_decode($codigoRecepcion[0], ENT_QUOTES, 'UTF-8');
$contador_2=0;

                while($contador_2<=2){

                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                    <soapenv:Header/>
                    <soapenv:Body>
                    <siat:validacionRecepcionPaqueteFactura>
                        <SolicitudServicioValidacionRecepcionPaquete>
                            <codigoAmbiente>{$codigoAmbiente}</codigoAmbiente>
                            <codigoDocumentoSector>{$codSector}</codigoDocumentoSector>
                            <codigoEmision>{$tipo_emision_}</codigoEmision>
                            <codigoModalidad>{$modalidad_}</codigoModalidad>
                            <!--Optional:-->
                            <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>
                            <codigoSistema>{$codigoSistema}</codigoSistema>
                            <codigoSucursal>{$codigoSucursal}</codigoSucursal>
                            <cufd>{$cufd}</cufd>
                            <cuis>{$cuis}</cuis>
                            <nit>{$nit}</nit>
                            <tipoFacturaDocumento>{$tipoFacturaDoc_}</tipoFacturaDocumento>
                        <codigoRecepcion>{$codigoRecepcion}</codigoRecepcion>                        
                    </SolicitudServicioValidacionRecepcionPaquete>
                    </siat:validacionRecepcionPaqueteFactura>
                    </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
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
                        if (empty($response)) {
                        return("Error 2: ".$response);
                        }
                        // Convertir la respuesta en un objeto SimpleXMLElement
                        $xml = simplexml_load_string($response);   
                        $respuesta=$response;      
                        // Usar XPath para encontrar el nodo <transaccion>     
                        $transaccion = $xml->xpath('//transaccion');
                        if($transaccion[0]== 'true'){
                        $contador_2=10;
                   
                            if ($transaccion && isset($transaccion[0])) {
                                if ($transaccion[0]== 'true') {
                                    $codigoDescripcion = $xml->xpath('//codigoDescripcion');
                                    $codigoEstado = $xml->xpath('//codigoEstado');
                                    $codigoRecepcion = $xml->xpath('//codigoRecepcion');

                                    $data_load = [
                                        'codDescripcion' =>  html_entity_decode($codigoDescripcion[0], ENT_QUOTES, 'UTF-8'),
                                        'codEstado' =>  html_entity_decode($codigoEstado[0], ENT_QUOTES, 'UTF-8'), 
                                        'codRecepcion' => html_entity_decode($codigoRecepcion[0], ENT_QUOTES, 'UTF-8'),
                                        'enviado'=>1
                                        ];                
                                        DB::table('ven__factura_siat')->where('id', $id)->update($data_load);  
                                            DB::commit();
                                           $files = Storage::files('temp');
                                                foreach ($files as $file) {
                                                    if (pathinfo($file, PATHINFO_EXTENSION) === 'xml') {
                                                        Storage::delete($file);
                                                    }
                                                } 

                                            return 0; 
                                    }else{
                                          DB::commit();
                                        return $respuesta;
                                    }  
                            }else{
                                  DB::commit();
                                return $respuesta;
                            }
                        }else{
                        $contador_2++;
                        }                      
                }
            }else{
                  DB::commit();
                return $respuesta;
            }

         }else{
              DB::commit();
            return $respuesta;
         }

         
            } else {
                  DB::commit();
               return $respuesta;
            }                
    } else {         
        return $respuesta;
    } 
        

                 DB::commit();
              
            } catch (\Throwable $th) {
                return $th;
            }          

    }



}