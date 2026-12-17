<?php

namespace App\Http\Controllers;

use App\Helpers\operacionDosificacion;
use App\Helpers\facturasSoap;
use App\Models\Tda_ingresoProducto2;
use App\Models\Ven_GestorVenta;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Crypt;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Helpers\converso_numero_a_texto;
use App\Helpers\CufHelper;
use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

use SimpleXMLElement;

class VenGestorVentaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
    }

    private function verComunicacion(int $ambiente, string $token_delegado){
      
        switch ($ambiente) {
            case 1:
                
                return 1;
            break;

            case 2:
                $endPoints = DB::table('siat__endpoints as se')    
                    ->select(['se.id', 'se.Descripcion', 'se.Url', 'se.Version'])
                    ->where('se.tipo', intval($ambiente))
                    ->where('se.id',4)
                    ->first();
                
                if ($endPoints) {
                    $cadena_url = $endPoints->Url;
                 
                    $wsdl = $cadena_url;
                        // Asignación de la URL y API key
                        $wsdl = $cadena_url; 
                        $apikeyValue = 'TokenApi ' .$token_delegado; // Concatenar correctamente el valor del API key
                    
                    // Crear el cuerpo del mensaje SOAP, sustituyendo los valores con los parámetros correspondientes        
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                        <soapenv:Header/>
                        <soapenv:Body>
                            <siat:verificarComunicacion/>
                        </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;                 
                    
                        // Inicializar cURL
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
                    // Convertir la respuesta en un objeto SimpleXMLElement
                    $xml = simplexml_load_string($response);                    
                    $respuesta=$response;

                   // Usar XPath para encontrar el nodo <transaccion>    
                   $transaccion = $xml->xpath('//transaccion');
                   if ($transaccion && isset($transaccion[0])) {
                    if ($transaccion[0]== 'true') { 
                        return 1;
                        }else{
                            return 10;
                        }
                    }                   
                }else{
                    return 0;
                }    
                          
            break;
            
            default:
                return 0;
            break;
        }
         
    }

 

private function fac__firma_doc($claveEncriptada, $factura)
{
    try {

        // 1. Obtener archivo .p12
        $archivoP12 = collect(Storage::files('firma'))->first();

        if (!$archivoP12) {
            throw new \Exception('No se encontró ningún archivo .p12 en storage/app/firma');
        }

        // 2. Desencriptar contraseña
        $claveReducida = preg_replace('/^.{2}(.*).{3}$/', '$1', $claveEncriptada);
        $claveP12 = Crypt::decrypt($claveReducida);

        // 3. Leer contenido del archivo
        $contenidoP12 = Storage::get($archivoP12);

        // 4. Extraer claves y certificado
        $certs = [];

        if (!openssl_pkcs12_read($contenidoP12, $certs, $claveP12)) {
            throw new \Exception('No se pudo leer el archivo .p12 o la clave es incorrecta.');
        }

        $privateKey = $certs['pkey'];
        $publicCert = $certs['cert'];

        // 5. Obtener información del certificado
        $datosCertificado = openssl_x509_parse($publicCert);

        if (!$datosCertificado) {
            throw new \Exception('No se pudo obtener la información del certificado.');
        }

        $fechaInicioTimestamp = $datosCertificado['validFrom_time_t'];
        $fechaCaducidadTimestamp = $datosCertificado['validTo_time_t'];

        $fechaInicio = date('Y-m-d H:i:s', $fechaInicioTimestamp);
        $fechaCaducidad = date('Y-m-d H:i:s', $fechaCaducidadTimestamp);

        $diasRestantes = (int) floor(
            ($fechaCaducidadTimestamp - time()) / 86400
        );

        $certificadoVigente = (
            time() >= $fechaInicioTimestamp &&
            time() <= $fechaCaducidadTimestamp
        );

        // 6. Cargar XML
        $doc = new \DOMDocument();
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput = false;

        if (!$doc->loadXML($factura)) {
            throw new \Exception('No se pudo cargar el XML de la factura.');
        }

        // 7. Crear firma digital
        $objDSig = new XMLSecurityDSig();

        $objDSig->setCanonicalMethod(XMLSecurityDSig::EXC_C14N_COMMENTS);

        $objDSig->addReference(
            $doc,
            XMLSecurityDSig::SHA256,
            [
                'http://www.w3.org/2000/09/xmldsig#enveloped-signature',
                'http://www.w3.org/2001/10/xml-exc-c14n#WithComments'
            ],
            [
                'uri' => '',
                'force_uri' => true
            ]
        );

        // 8. Crear clave RSA SHA256
        $objKey = new XMLSecurityKey(
            XMLSecurityKey::RSA_SHA256,
            ['type' => 'private']
        );

        $objKey->loadKey($privateKey, false);

        // 9. Firmar
        $objDSig->sign($objKey);

        // 10. Agregar certificado público
        $objDSig->add509Cert($publicCert);

        // 11. Agregar firma al XML
        $objDSig->appendSignature($doc->documentElement);

        // 12. Guardar XML firmado
        $xmlFirmado = $doc->saveXML();

        // 13. GZIP + Base64
        $gzipped = gzencode($xmlFirmado);
        $archivo = base64_encode($gzipped);

        // 14. HASH SHA256
        $hashArchivo = hash('sha256', $gzipped);

        return [
            'error' => false,
            'hash' => $hashArchivo,
            'archivo' => $archivo,
            'xmlFirmado' => $xmlFirmado,
            'fecha_inicio' => $fechaInicio,
            'fecha_caducidad' => $fechaCaducidad,
            'dias_restantes' => $diasRestantes,
            'certificado_vigente' => $certificadoVigente
        ];

    } catch (\Throwable $e) {

        return [
            'error' => true,
            'mensaje' => $e->getMessage()
        ];

    }
}



    private function fac__electronica_compra_venta($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion,$tipo_pago_ejemplo){
       $detalles = ''; // Aquí se guardarán todos los detalles
                $sumatoria=0;
foreach ($arrayProRecibo as $item) {
    // Convertir cantidad a entero
    $cantidad_array = intval($item['cant']);
    
    // Convertir precios a float
    $precioUnitario = (float)$item['p_u'];
    $montoDescuento = (float)$item['descuento'];
 
    // Calcular subtotal y luego formatear
    $subTotalCalculado = ($cantidad_array * $precioUnitario) - $montoDescuento;
    $subTotal = number_format($subTotalCalculado, 2, '.', '');
    $sumatoria=$subTotal+$sumatoria;
    $detalles .= '<detalle>
    <actividadEconomica>' . $item['codigoActividad'] . '</actividadEconomica>
    <codigoProductoSin>' . $item['codigoProducto'] . '</codigoProductoSin>
    <codigoProducto>' . $item['cod_pro'] . '</codigoProducto>
    <descripcion>' . $item['descrip'] . '</descripcion>
    <cantidad>' . $item['cant'] . '</cantidad>
    <unidadMedida>' . $item['id_unidad_me'] . '</unidadMedida>
    <precioUnitario>' . $precioUnitario . '</precioUnitario>
    <montoDescuento>' . $montoDescuento . '</montoDescuento>
    <subTotal>' . $subTotal . '</subTotal>
    <numeroSerie xsi:nil="true"/>
    <numeroImei xsi:nil="true"/>        
</detalle>';
}
//Operaciones	Descripción
//subTotal=(cantidad × precioUnitario)−montoDescuento
//montoTotal=Σ(subTotal)−descuentoAdicional	 
//montoTotalMoneda=montoTotal / tipoCambio	 
//montoTotalSujetoIva=montoTotal−montoGiftCard	Si metodoPago es con Gift Card
//montoTotalSujetoIva=montoTotal	Si metodoPago no es con Gift Card


$montoTotal=$sumatoria-$descuentoAdicional;
$montoTotalMoneda=$montoTotal / $tipoCambio;

if((int)$tipo_pago_ejemplo==4){

$montoTotalSujetoIva=$montoTotal-$montoGiftCard; 
}else{    
$montoTotalSujetoIva=$montoTotal;
}

$montoTotalSujetoIva=number_format($montoTotalSujetoIva, 2, '.', '');
$montoTotalMoneda = number_format($montoTotalMoneda, 2, '.', '');
$montoTotal = number_format($montoTotal, 2, '.', '');

$factura = <<<EOD
<facturaElectronicaCompraVenta xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="facturaElectronicaCompraVenta.xsd">
    <cabecera>
        <nitEmisor>{$nitEmisor}</nitEmisor>
        <razonSocialEmisor>{$razonSocialEmisor}</razonSocialEmisor>
        <municipio>{$municipio}</municipio>
        <telefono>{$telefono}</telefono>
        <numeroFactura>{$numeroFactura}</numeroFactura>
        <cuf>{$cuf}</cuf>
        <cufd>{$cufd}</cufd>
        <codigoSucursal>{$codigoSucursal}</codigoSucursal>
        <direccion>{$direccion}</direccion>
        <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>       
        <fechaEmision>{$fechaEmision}</fechaEmision>
        <nombreRazonSocial>{$nombreRazonSocial}</nombreRazonSocial>
        <codigoTipoDocumentoIdentidad>{$codigoTipoDocumentoIdentidad}</codigoTipoDocumentoIdentidad>
        <numeroDocumento>{$numeroDocumento}</numeroDocumento>
        {$complemento}
        <codigoCliente>{$codigoCliente}</codigoCliente>
        <codigoMetodoPago>{$codigoMetodoPago}</codigoMetodoPago>
        {$numeroTarjeta}
        <montoTotal>{$montoTotal}</montoTotal>
        <montoTotalSujetoIva>{$montoTotalSujetoIva}</montoTotalSujetoIva>
        <codigoMoneda>{$codigoMoneda}</codigoMoneda>
        <tipoCambio>{$tipoCambio}</tipoCambio>
        <montoTotalMoneda>{$montoTotalMoneda}</montoTotalMoneda>
        <montoGiftCard>{$montoGiftCard}</montoGiftCard>      
        <descuentoAdicional>{$descuentoAdicional}</descuentoAdicional>
        {$codigoExcepcion}
        <cafc xsi:nil="true"/>        
        <leyenda>{$leyenda}</leyenda>
        <usuario>{$usuario}</usuario>
        <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
    </cabecera>
    {$detalles}
 </facturaElectronicaCompraVenta>
EOD;

                return $factura;
    }

    private function fac__computarizada_compra_venta($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion,$tipo_pago_ejemplo){
     $detalles = ''; // Aquí se guardarán todos los detalles
$sumatoria=0;
foreach ($arrayProRecibo as $item) {
    // Convertir cantidad a entero
    $cantidad_array = intval($item['cant']);
    
    // Convertir precios a float
    $precioUnitario = (float)$item['p_u'];
    $montoDescuento = (float)$item['descuento'];
 
    // Calcular subtotal y luego formatear
    $subTotalCalculado = ($cantidad_array * $precioUnitario) - $montoDescuento;
    $subTotal = number_format($subTotalCalculado, 2, '.', '');
  $sumatoria=$subTotal+$sumatoria;
    $detalles .= '<detalle>
    <actividadEconomica>' . $item['codigoActividad'] . '</actividadEconomica>
    <codigoProductoSin>' . $item['codigoProducto'] . '</codigoProductoSin>
    <codigoProducto>' . $item['cod_pro'] . '</codigoProducto>
    <descripcion>' . $item['descrip'] . '</descripcion>
    <cantidad>' . $item['cant'] . '</cantidad>
    <unidadMedida>' . $item['id_unidad_me'] . '</unidadMedida>
    <precioUnitario>' . $precioUnitario . '</precioUnitario>
    <montoDescuento>' . $montoDescuento . '</montoDescuento>
    <subTotal>' . $subTotal . '</subTotal>
    <numeroSerie xsi:nil="true"/>
    <numeroImei xsi:nil="true"/>        
</detalle>';
}
//Operaciones	Descripción
//montoTotal=Σ(subTotal)−descuentoAdicional	 
//montoTotalMoneda=montoTotal / tipoCambio	 
//montoTotalSujetoIva=montoTotal−montoGiftCard	Si metodoPago es con Gift Card
//montoTotalSujetoIva=montoTotal	Si metodoPago no es con Gift Card
//subTotal=(cantidad × precioUnitario)−montoDescuento

$montoTotal=$sumatoria-$descuentoAdicional;
$montoTotalMoneda=$montoTotal / $tipoCambio;

if((int)$tipo_pago_ejemplo==4){

$montoTotalSujetoIva=$montoTotal-$montoGiftCard; 
}else{    
$montoTotalSujetoIva=$montoTotal;
}

$montoTotalSujetoIva=number_format($montoTotalSujetoIva, 2, '.', '');
$montoTotalMoneda = number_format($montoTotalMoneda, 2, '.', '');
$montoTotal = number_format($montoTotal, 2, '.', '');
$factura = <<<EOD
<facturaComputarizadaCompraVenta xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="facturaComputarizadaCompraVenta.xsd">
    <cabecera>
        <nitEmisor>{$nitEmisor}</nitEmisor>
        <razonSocialEmisor>{$razonSocialEmisor}</razonSocialEmisor>
        <municipio>{$municipio}</municipio>
        <telefono>{$telefono}</telefono>
        <numeroFactura>{$numeroFactura}</numeroFactura>
        <cuf>{$cuf}</cuf>
        <cufd>{$cufd}</cufd>
        <codigoSucursal>{$codigoSucursal}</codigoSucursal>
        <direccion>{$direccion}</direccion>
        <codigoPuntoVenta>{$codigoPuntoVenta}</codigoPuntoVenta>       
        <fechaEmision>{$fechaEmision}</fechaEmision>
        <nombreRazonSocial>{$nombreRazonSocial}</nombreRazonSocial>
        <codigoTipoDocumentoIdentidad>{$codigoTipoDocumentoIdentidad}</codigoTipoDocumentoIdentidad>
        <numeroDocumento>{$numeroDocumento}</numeroDocumento>
        {$complemento}
        <codigoCliente>{$codigoCliente}</codigoCliente>
        <codigoMetodoPago>{$codigoMetodoPago}</codigoMetodoPago>
        {$numeroTarjeta}
        <montoTotal>{$montoTotal}</montoTotal>
        <montoTotalSujetoIva>{$montoTotalSujetoIva}</montoTotalSujetoIva>
        <codigoMoneda>{$codigoMoneda}</codigoMoneda>
        <tipoCambio>{$tipoCambio}</tipoCambio>
        <montoTotalMoneda>{$montoTotalMoneda}</montoTotalMoneda>
        <montoGiftCard>{$montoGiftCard}</montoGiftCard>      
        <descuentoAdicional>{$descuentoAdicional}</descuentoAdicional>
        {$codigoExcepcion}
        <cafc xsi:nil="true"/>        
        <leyenda>{$leyenda}</leyenda>
        <usuario>{$usuario}</usuario>
        <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
    </cabecera>
    {$detalles}
 </facturaComputarizadaCompraVenta>
EOD;

                return $factura;
    }


 private function detectarContingencia($am)
{
    // VERIFICAR INTERNET
    $output = [];
    $result = 0;

    exec("ping -n 1 google.com", $output, $result);

    // SIN INTERNET
    if ($result != 0) {
        return 1;
    }

    // VERIFICAR SIAT
    $host = '';

    if ($am == 1) {
        $host = 'siatservicios.impuestos.gob.bo';
    }

    if ($am == 2) {
        $host = 'pilotosiatservicios.impuestos.gob.bo';
    }

    $output = [];
    $result = 0;

    exec("ping -n 1 " . $host, $output, $result);

    // SIAT NO RESPONDE
    if ($result != 0) {
        return 1;
    }

    return 0;
}



public function facturaNparaNcasos(Request $request){
    $n=0;
    for ($i=0; $i <500 ; $i++) { 
       $this->ventaFacturaSiat($request);
      
    $n++;
       }
              
return "facturacion demo automatica  ". $n;
}
    public function ventaFacturaSiat(Request $request){
        try {
            DB::beginTransaction();
              
            if($request->nom_a_facturar==null || $request->num_documento==null || $request->nom_a_facturar=="" || $request->num_documento==""){
                return response()->json([ 
                    'error_msn' => 'nit o razon social estan vacios, operacion no puede continuar, verifique los datos de cliente',
                    'estado' => 1
                 ]);

            }

           //4
          
                $tipo_pago_ejemplo=(int) $request->tipo_pago_Qr_con_tar;

          
            if((int) $request->monto_a_pagar<=0&& $tipo_pago_ejemplo!=4){
                return response()->json([ 
                            'error_msn' => 'Error monto total no puede ser menor o igual a cero. Para la transacción con descuento debe añadir un producto mas',
                            'estado' => 1
                         ]);
                                              
            }    


            $fechaHora = Carbon::now(); // Se usará automáticamente el formato correcto
        
            $arrayEstado_dosificacion_facctura=$request->arrayEstado_dosificacion_facctura;
            $arrayQuery_siat_=$request->arrayQuery_siat_;
            $arrayProRecibo=$request->arrayProRecibo;
            $arrayDescuentoOperacion=$request->arrayDescuentoOperacion;
            $arrayDesatlleVenta=$request->arrayDesatlleVenta;
            $moneda= $arrayEstado_dosificacion_facctura['moneda'];
            $tipoFactura_22= $arrayEstado_dosificacion_facctura['tipo_factura'];
            $tipo_modalidad=$arrayEstado_dosificacion_facctura['tipo_modalidad'];
            $valor_ca=$arrayProRecibo[0]['rubro_siat_2'];
            $fartura_zip=null; 

                
           
            $tipo_ambiente=$arrayEstado_dosificacion_facctura['tipo_ambiente'];
              
           if($request->num_documento==0 || $request->num_documento==99001 || $request->num_documento== 99002 || $request->num_documento==99003){
                return response()->json([ 
                    'error_msn' => 'Por el momento los codigos no esta disponibles en sistema.',
                    'estado' => 1
                 ]);  
           } 
           $endPoints = DB::table('siat__endpoints as se')    
        ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
        ->where('se.tipo', intval($tipo_ambiente))
        ->where('se.id',4)
        ->first();

         if ($endPoints === null) {
    return response()->json([
        'error_msn' => 'No existe endpoint de id 4.',
        'estado' => 1
    ]);
}
$cadena_url = $endPoints->Url;
$version =$endPoints->Version;


 $contingencia_v32 = DB::table('siat__configuracions')         
        ->where('id',1)
        ->value('contingencia');
  $envio_factura_v32 = DB::table('siat__configuracions')         
        ->where('id',1)
        ->value('envio_factura');       

if($contingencia_v32==2){
                $contigencia=$this->detectarContingencia($tipo_ambiente);

            if($contigencia==1){
                $emision_c=2;
            }else{
               $emision_c=1; 
            }
}else{
    if($contingencia_v32==1){
//contigencia director
$contigencia=1;
$emision_c=2;
    }  else{
       $emision_c=1; 
       $contigencia=0;
    }           
}
            

            //-------ciclo--------

            $user_1 = auth()->user()->id;   
             $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
                 return response()->json([ 
                    'error_msn' => 'El usuario root no puede hacer ventas',
                    'estado' => 1
                 ]);              
            }
          
            
           if ($valor_ca==0||$valor_ca==null||$valor_ca=='') {
            return response()->json([ 
                    'error_msn' => 'Error de rubro, no debe exitir una lista seleccionada o rubro creado, solucion verifique el modulo de rubro si esta seleccionado',
                    'estado' => 1
                 ]);

           }    
        
 $listaQuery_siat_catalogo = DB::table('siat__catalogo_lista_siat')->select('*')
                    ->get();
                
            if (count($listaQuery_siat_catalogo)<5) {
                 return response()->json([ 
                    'error_msn' => 'existe datos siat en el catalogo de lista siat, por favor configure el catalogo con los datos correspondientes, debe tener todos los campos requeridos',
                    'estado' => 1
                 ]);
              
            }
                
$comunicacion =1;
             //-----verifica el tipo de emision 
           //return $comunicacion = $this->verComunicacion($arrayEstado_dosificacion_facctura['tipo_ambiente'],$arrayEstado_dosificacion_facctura['token_delegado']);
           //    return $contigencia;  
           if ($comunicacion==0) {
            return response()->json([ 
                    'error_msn' => 'Error de comunicación con el SIAT, por favor revise la configuración del ambiente y el token delegado, si el error persiste contacte al administrador',
                    'estado' => 1
                 ]);
           }
  //$id_sucursal_sistemas__=$arrayQuery_siat_['id_sucursal_sistemas'];
  $id_sucursal_sistemas__=$request->id_sucursal;
  $departamento = DB::table('adm__sucursals as s')
            ->join('adm__departamentos as d', 'd.id', '=', 's.departamento')
            ->select('s.razon_social', 's.telefonos', 's.direccion', 'd.nombre')
            ->where('s.id', $id_sucursal_sistemas__)
            ->first();
         
            if(!$departamento){
                return response()->json([ 
                    'error_msn' => 'Error de departamento',
                    'estado' => 1
                 ]);  
               
            }
  
           
            $tipoEmision_desc_1="";
            $tipoEmision_cod_1=0;

            $tipoEmision_desc_2="";
            $tipoEmision_cod_2=0;

            $tipoEmision_desc_3="";
            $tipoEmision_cod_3=0;

            $tipoEmision_desc_4="";
            $tipoEmision_cod_4=0;

            $tipoEmision_desc_5="";
            $tipoEmision_cod_5=0;
             
             foreach ($listaQuery_siat_catalogo as $key => $value) {
                if ($value->id_catalogo==1) {
                    $tipoEmision_desc_1=$value->descripcion;
                    $tipoEmision_cod_1=$value->codigo;
                }
                if ($value->id_catalogo==2) {
                    $tipoEmision_desc_2=$value->descripcion;
                    $tipoEmision_cod_2=$value->codigo;
                }
                if ($value->id_catalogo==3) {
                    $tipoEmision_desc_3=$value->descripcion;
                    $tipoEmision_cod_3=$value->codigo;
                }
                if ($value->id_catalogo==9) {
                    $tipoEmision_desc_4=$value->descripcion;
                    $tipoEmision_cod_4=$value->codigo;
                }
                if ($value->id_catalogo==11) {
                    $tipoEmision_desc_5=$value->descripcion;
                    $tipoEmision_cod_5=$value->codigo;
                }
             }

             $leyenda = DB::table('excel__emision')
    ->where('id_catalogo', 11)
    ->inRandomOrder()
    ->value('descripcion');


//$leyenda = $tipoEmision_desc_5;
           
            
            $queryNumeroFactura = DB::table('ven__factura_siat')
            ->orderBy('id', 'desc')->limit(1)->value('numFactura');
            if($queryNumeroFactura){
            $numero__=$queryNumeroFactura+1;
            }else{ 
                $numero__=1;
             }

            $nitEmisor = $arrayEstado_dosificacion_facctura['nit'];
   
            $razonSocialEmisor=$request->arrayEstado_dosificacion_facctura['emisor_razon_soc'];////<----------------------------------------2 cabecera      
            
            
            

            $municipio=$departamento->nombre;//<----------------------------------------3 cabecera
            $telefono=$arrayEstado_dosificacion_facctura['nro_celular'];//<----------------------------------------4 cabecera
            $numeroFactura = $numero__;//<----------------------------------------5 cabecera
           $fechaFormateada = $fechaHora->format('YmdHisv'); // yyyyMMddHHmmssSSS 
           $sucursal = $arrayQuery_siat_['id_sucursal_siat'];//<----------------------------------------8 cabecera
           $modalidad = $arrayEstado_dosificacion_facctura['tipo_modalidad'];
           $tipoEmision = $emision_c;
           $tipoFactura = $request->id_tipo_doc;//<----------------------------------------13 cabecera
            $tipoDocumentoSector = $tipoEmision_cod_3;
             $puntoVenta = $arrayQuery_siat_['punto_venta'];//<----------------------------------------10 cabecera
             $codigoControl = $arrayQuery_siat_['codigo_control_cufd']; // Este valor lo obtienes del WebService de la SIN   
             $cuf = CufHelper::generarCUF($nitEmisor, $fechaFormateada, $sucursal, $modalidad, $tipoEmision, $tipoFactura, $tipoDocumentoSector, $numeroFactura, $puntoVenta, $codigoControl);//<----------------------------------------6 cabecera
            $cufd=$arrayQuery_siat_['cufd'];//<----------------------------------------7 cabecera
            $codigoSucursal=$sucursal;
            // $direccion=$arrayQuery_siat_['direccion_cufd'];           
             $direccion=$departamento->direccion; //<----------------------------------------9 cabecera    
            $codigoPuntoVenta=$puntoVenta;
            $fechaEmision=$fechaHora->format('Y-m-d\TH:i:s.v');//<----------------------------------------11 cabecera
            $nombreRazonSocial=$request->nom_a_facturar;//<----------------------------------------12 cabecera
            $codigoTipoDocumentoIdentidad=$tipoFactura;
            $numeroDocumento=$request->num_documento;//<----------------------------------------14 cabecera   
             $complemento_siat=$request->complemento_siat;//---- revisar si es null //<----------------------------------------15 cabecera
              
            // Crear el cuerpo del mensaje SOAP, sustituyendo los valores con los parámetros correspondientes      
//    <codigoPuntoVenta>0</codigoPuntoVenta>  <codigoPuntoVenta xsi:nil="true"/>   <complemento xsi:nil="true"/> <numeroTarjeta xsi:nil="true"/>  <montoGiftCard xsi:nil="true"/>

   $codigoCliente=$request->cliente_id;//---- revisar si es null //<----------------------------------------16 cabecera
          $codigoMetodoPago=$request->tipoPago;//<----------------------------------------17 cabecera  
       
            if($codigoMetodoPago=="2"){
                if($request->numeroTarjeta==null || $request->numeroTarjeta==''){
                    //<----------------------------------------18 casos nulo cabecera
                    $numeroTarjeta_sis='<numeroTarjeta xsi:nil="true"/>';
                } else{ 
                    $numeroTarjeta_op = $this->ofuscarTarjeta($request->numeroTarjeta); //<----------------------------------------18 filtrar informacion cabecera
                    if($numeroTarjeta_op==null){
                   // $numeroTarjeta_sis = '<numeroTarjeta></numeroTarjeta>';
                    $numeroTarjeta_sis='<numeroTarjeta xsi:nil="true"/>'; 
                    }else{
                    $numeroTarjeta_sis="<numeroTarjeta>{$numeroTarjeta_op}</numeroTarjeta>";  
                    }
                }
            }else{
                $numeroTarjeta_sis='<numeroTarjeta xsi:nil="true"/>';
              // $numeroTarjeta_sis = '<numeroTarjeta></numeroTarjeta>';
            }  
             
            $hashArchivo=null;
            $archivo=null;
$numeroTarjeta=$numeroTarjeta_sis;

  $montoTotal=number_format($request->total_venta, 2, '.', '');  //<----------------------------------------19 cabecera 
    $montoTotalSujetoIva=number_format($request->total_venta, 2, '.', '');  //<----------------------------------------20 cabecera 
                   $codigoMoneda=$tipoEmision_cod_4;//<----------------------------------------21 cabecera 
       $tipoCambio=$tipoEmision_cod_4;//<----------------------------------------22 cabecera 
           $montoTotalMoneda=$montoTotal;

 $id_user2 = session('id_user2'); 
            $user_nom=auth()->user()->id;
            $nombreCompletoObj = DB::table('rrh__personals as re')
            ->join('users as u', 're.id', '=', 'u.idempleado')
            ->where('u.id', $user_nom)
            ->value(DB::raw('UPPER(re.nombre)'));
$usuario=$nombreCompletoObj;

      $codigoDocumentoSector=$tipoEmision_cod_3;// configurar depedeniendo de laf actura comoe s compra y venta es 1            
       
if($request->gift_value==null||$request->gift_value==""||$request->gift_value==" "||$request->gift_value==0){
                $montoGiftCard=0;
            }else{
                $montoGiftCard=number_format($request->gift_value, 2, '.', '');  
            }

            $descuentoAdicional=number_format($request->descuento_a_total, 2, '.', '');
            if ($request->descuento_a_total==null||$request->descuento_a_total==""||$request->descuento_a_total==" "||$request->descuento_a_total==0) {
                $descuentoAdicional=0;
            } else {
                $descuentoAdicional=number_format($request->descuento_a_total, 2, '.', '');
            }
 //<---------------solo cuando Solo cuando se desee autorizar al SIN el registro de una factura emitida a un NIT inválido se debe enviar el valor de uno (1) en el mismo .
        
  
            $endPoints = DB::table('siat__endpoints as se')    
            ->select('se.id', 'se.Descripcion', 'se.Url', 'se.Version')
            ->where('se.tipo', intval($tipo_ambiente))
            ->where('se.id',4)
            ->get(); 
$token_delegado= $arrayEstado_dosificacion_facctura['token_delegado'];
$codigoSistema=$arrayEstado_dosificacion_facctura['cod_sis']; 
         $cuis=$arrayQuery_siat_['cuis'];

    $docFactura=$tipoEmision_cod_2;

     $sector_venta=intval($codigoDocumentoSector);

//////////////////////////////ENVIO DE FACTURA//////////////////////////////////////////////
if($version ==2){
    $codigoExcepcion ='<codigoExcepcion>0</codigoExcepcion>';
    if ($complemento_siat == null) {
    $complemento_siat_sis = '<complemento xsi:nil="true"/>';    
  
} else {
    $complemento_siat_sis = "<complemento>{$complemento_siat}</complemento>";  
} 

        $complemento=$complemento_siat_sis;
 if ($tipo_modalidad==1) {
    $factura___e=$this->fac__electronica_compra_venta($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion,$tipo_pago_ejemplo);
     
                $subTotalNeto =0;
   $totalPrecioNeto = 0;
$iva = 0;
$montoaPagar = 0;
                $claveEncriptada = $arrayEstado_dosificacion_facctura['password']; //----------------------

                $firma_f= $this->fac__firma_doc($claveEncriptada,$factura___e);                
          
$hashArchivo = $firma_f['hash'];
$archivo = $firma_f['archivo'];
$xmlFirmado_2 = $firma_f['xmlFirmado'];




// Quitar la declaración XML del inicio
$xmlFirmado_2 = preg_replace(
    '/^\s*<\?xml[^?]*\?>\s*/',
    '',
    $xmlFirmado_2,
    1
);


// Crear una copia formateada para visualizar
$dom = new \DOMDocument();
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;

if ($dom->loadXML($xmlFirmado_2)) {
    $xmlVisualizado = $dom->saveXML();
}

$fartura_zip=$xmlFirmado_2;
if($contigencia == 0) {
                // 15. Enviar al SIAT docFactura
 $soap_llamada = $this->enviarFactura_siat(
     $tipo_ambiente, $token_delegado, $codigoDocumentoSector, $tipoEmision,
     $modalidad, $puntoVenta, $codigoSistema, $sucursal,
     $cufd, $cuis, $nitEmisor, $docFactura, $archivo, $fechaEmision, $hashArchivo,$cadena_url
 );
}  
            }else{

                if ($tipo_modalidad==2) {
                    $factura___c=$this->fac__computarizada_compra_venta($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion,$tipo_pago_ejemplo);
             $subTotalNeto =0;
   $totalPrecioNeto = 0;
$iva = 0;
$montoaPagar = 0;
//$montoTotalMoneda = $data['montoTotalMoneda'];
                    // 13. GZIP + Base64
 $gzipped = gzencode($factura___c);
 $archivo = base64_encode($gzipped);
 $fartura_zip=$factura___c;
 // 14. Calcular el HASH SHA256
 $hashArchivo = hash('sha256', $gzipped);
 if($contigencia == 0) {
   
                $soap_llamada = $this->enviarFactura_siat(
     $tipo_ambiente, $token_delegado, $codigoDocumentoSector, $tipoEmision,
     $modalidad, $puntoVenta, $codigoSistema, $sucursal,
     $cufd, $cuis, $nitEmisor, $docFactura, $archivo, $fechaEmision, $hashArchivo,$cadena_url 
 );

 }
                    // 15. Enviar al SIAT
 
                }else{
                     return response()->json([ 
                    'error_msn' => 'Error de tipo de modalidad',
                    'estado' => 1
                 ]); 
                     DB::commit();
                
                }

            }  
}else{
    if($version == 3){
        $codigoExcepcion = '<codigoExcepcion xsi:nil="true"/>'; 
         if ($complemento_siat == null) {    
   $complemento_siat_sis = "<complemento>0</complemento>";
   
} else {
    $complemento_siat_sis = "<complemento>{$complemento_siat}</complemento>";
} 

        $complemento=$complemento_siat_sis;
if ($tipo_modalidad==1) {
                  $factura___e= facturasSoap::factura_electronica_v3($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion,$tipo_pago_ejemplo);
   $data = $factura___e->getData(true);
$factura = $data['factura'];
   $subTotalNeto = $data['subTotalNeto'];
   $totalPrecioNeto = $data['totalPrecioNeto'];
$iva = $data['iva'];
$montoaPagar = $data['montoaPagar'];
$montoTotalMoneda = $data['montoTotalMoneda'];

                $claveEncriptada = $arrayEstado_dosificacion_facctura['password']; //----------------------
                $firma_f= $this->fac__firma_doc($claveEncriptada,$factura);                
              //  return $firma_f;
$hashArchivo = $firma_f['hash'];
$archivo = $firma_f['archivo'];
$xmlFirmado_2 = $firma_f['xmlFirmado'];

// Quitar la declaración XML del inicio
$xmlFirmado_2 = preg_replace(
    '/^\s*<\?xml[^?]*\?>\s*/',
    '',
    $xmlFirmado_2,
    1
);


// Crear una copia formateada para visualizar
$dom = new \DOMDocument();
$dom->preserveWhiteSpace = false;
$dom->formatOutput = true;

if ($dom->loadXML($xmlFirmado_2)) {
    $xmlVisualizado = $dom->saveXML();
}

$fartura_zip=$xmlFirmado_2;
if($contigencia == 0) {
                // 15. Enviar al SIAT docFactura
 $soap_llamada = $this->enviarFactura_siat(
     $tipo_ambiente, $token_delegado, $codigoDocumentoSector, $tipoEmision,
     $modalidad, $puntoVenta, $codigoSistema, $sucursal,
     $cufd, $cuis, $nitEmisor, $docFactura, $archivo, $fechaEmision, $hashArchivo,$cadena_url
 );

}  
            }else{

                if ($tipo_modalidad==2) {
                  $factura___c = facturasSoap::factura_computacion_v3($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion);
    $data = $factura___c->getData(true);
$factura = $data['factura'];
   $subTotalNeto = $data['subTotalNeto'];
   $totalPrecioNeto = $data['totalPrecioNeto'];
$iva = $data['iva'];
$montoaPagar = $data['montoaPagar'];
$montoTotalMoneda = $data['montoTotalMoneda'];
                    // 13. GZIP + Base64
 $gzipped = gzencode($data);
 $archivo = base64_encode($gzipped);
 $fartura_zip=$data;
 // 14. Calcular el HASH SHA256
 $hashArchivo = hash('sha256', $gzipped);
 if($contigencia == 0) {
   
                $soap_llamada = $this->enviarFactura_siat(
     $tipo_ambiente, $token_delegado, $codigoDocumentoSector, $tipoEmision,
     $modalidad, $puntoVenta, $codigoSistema, $sucursal,
     $cufd, $cuis, $nitEmisor, $docFactura, $archivo, $fechaEmision, $hashArchivo,$cadena_url 
 );

 }
                    // 15. Enviar al SIAT
 
                }else{
                     return response()->json([ 
                    'error_msn' => 'Error de tipo de modalidad',
                    'estado' => 1
                 ]); 
                     DB::commit();
                
                }

            } 
    }else{
         return response()->json([ 
                    'error_msn' => 'Solo esta configurado para la version  2 y 3',
                    'estado' => 1
                 ]); 
    }
}

       
   
            $total_venta=$request->total_venta;
            $efectivo_venta=$request->efectivo_venta;
            $cambio_venta=$request->cambio_venta;
            $descuento_venta=$request->descuento_venta;
            $total_sin_des= $total_venta+$descuento_venta;
            $dato_tipo=intval($request->TipoComprobate);
            $codigo_tienda_almacen_0=$request->codigo_tienda_almacen_0;
            $id_lista_v2=$request->id_lista_v2;

          
        
  
        $dir__clientes = DB::table('dir__clientes')
        ->where('id', $codigoCliente)    
        ->first();
        $refff=$dir__clientes->telefono;
        $correo_v2=$dir__clientes->correo;
     


    if ($refff==null) {
        $numero_referencia="000";
    }else{
        $numero_referencia=$refff;
    }

    if ($modalidad==1) {
         $estado_dosificacion_facctura=1;
    }else{
       if ($modalidad==2) {
        $estado_dosificacion_facctura=3;
       }else{
        $estado_dosificacion_facctura=4;
       } 
    }
    $id_apertura_cierre=$request->id_apertura_cierre;
     $tipo_venta= (integer)$request->tipo_pago_Qr_con_tar;
     $monto_vale =$request->gift_value;
    $monto_apagar=$request->monto_a_pagar;
    $cadenaOtros=$request->cadenaOtros;// null
    $tipoBanco=$request->tipoBanco;// cadena 
    $id_cufd=$arrayQuery_siat_['id_cufd'];
    $id_cuis=$arrayQuery_siat_['id_cuis'];
    $id_credenciales=$arrayQuery_siat_['id'];
    $sucursal_siat=$arrayQuery_siat_['id_sucursal_siat'];
    $punto_venta=$arrayQuery_siat_['punto_venta'];
    $codigoDescripcion= "PENDIENTE";
            $codigoEstado = "901";
            $codigoRecepcion = "Sin datos";


          if($contigencia==0){
                libxml_use_internal_errors(true);
 $xml = simplexml_load_string($soap_llamada);

if ($xml === false) {
    return response()->json([ 
                    'error_msn' => $soap_llamada,
                    'estado' => 2
                 ]);
}
          // Usar XPath para encontrar el nodo <transaccion>    
    $transaccion = $xml->xpath('//transaccion');
    if ($transaccion && isset($transaccion[0])) {
        if ($transaccion[0]== 'true') {  
            $codigoDescripcion= $xml->xpath('//codigoDescripcion');
            $codigoEstado = $xml->xpath('//codigoEstado');
            $codigoRecepcion = $xml->xpath('//codigoRecepcion');
                if($codigoDescripcion[0]=='VALIDADA'){
            
     
    $codigoRecepcion   = (string) ($codigoRecepcion[0] ?? '');
$codigoEstado      = (string) ($codigoEstado[0] ?? '');
$codigoDescripcion = (string) ($codigoDescripcion[0] ?? '');
// Asegurar XML como string
$soap_llamada = (string) $soap_llamada;
//$soap_llamada ="error";


           $insertarVenta_v= $this->insertarVenta($codigoCliente,$total_venta,$efectivo_venta,$cambio_venta,$descuento_venta,$total_sin_des,$dato_tipo,
           $codigo_tienda_almacen_0,$id_lista_v2,$numero_referencia,$numeroDocumento,$nombreRazonSocial,$estado_dosificacion_facctura,$id_apertura_cierre,$tipo_venta,
    $monto_vale,$monto_apagar,$codigoMoneda,$arrayDescuentoOperacion,$arrayDesatlleVenta,$request->numeroTarjeta,$cadenaOtros,$tipoBanco,$id_cufd,$id_cuis
    ,$cuf,$id_credenciales,$sucursal_siat,$punto_venta,$direccion,$municipio, $numeroFactura, $fechaEmision, $soap_llamada, $tipoEmision_cod_5,$codigoRecepcion, $codigoEstado, $codigoDescripcion,$contigencia,$sector_venta,$fartura_zip,$tipoEmision,$modalidad,$docFactura,$tipo_ambiente,1,$hashArchivo, $archivo,
    $version,$subTotalNeto,$totalPrecioNeto,$iva,$montoaPagar,$montoTotalMoneda);     
       
    
    $data_22 = $insertarVenta_v->getData(true);
    if($data_22['data_1']==0){
         DB::commit();
           $nombre_negocio =   strtoupper($departamento->razon_social);
            $direccionMayusculas =   strtoupper($departamento->direccion);           
            $fecha = $fechaHora->format('d/m/Y');     // 08/08/202x
          $hora  = $fechaHora->format('h:i A'); 
          $nom_a_facturar =   strtoupper($nombreRazonSocial); 
           $descuento_final_2= $data_22['descuento_final_2'];
          // $num_auto=$arrayQuery_siat_['codigo_control_cufd'];
          $num_auto=$cuf;  
          if($version ==2){
             $total_venta=$total_venta-$montoGiftCard;   
             $total_literal = converso_numero_a_texto::convertirNumeroATexto($total_venta);
          }       
            if($version ==3){
             $total_literal = converso_numero_a_texto::convertirNumeroATexto($montoaPagar);
          }   
                
        $texto = $tipoEmision_desc_2;
        $resultado = str_replace("FACTURA", "", strtoupper($texto));
        $url_xd=$arrayEstado_dosificacion_facctura['url_qr'];

 //  https://pilotosiat.impuestos.gob.bo/consulta/QR?nit={nit_emisor}&cuf={cuf}&numero={nro_factura}&t={formato 1=rollo/ 2= A4 carta default= 2}    
$t_xd=2;
$url = str_replace(
    ['{nit_emisor}', '{cuf}', '{nro_factura}','{formato 1=rollo/ 2= A4 carta default= 2}'],
    [$numeroDocumento, $num_auto, $numeroFactura, $t_xd],
    $url_xd
);

        $texto_2= strtoupper($tipoEmision_desc_3);
        if ($texto_2=="FACTURA COMPRA-VENTA"|| "FACTURA COMPRA VENTA" || "COMPRA-VENTA" || "COMPRA VENTA") {
           $cadena_2="FACTURA";
        }else{
            $cadena_2=$texto_2;
        }



          return response()->json([ 
                    'error_msn' => 'venta exitosa',
                    'estado' => 0,

                    'factura_' => $cadena_2,
                    'credito_fiscal' => $resultado,
                    'nombre_empresa' => $razonSocialEmisor, 
                     'nomsucursal' => $nombre_negocio,
                     'puntoVenta' => $puntoVenta,
           'direccionMayusculas' => $direccionMayusculas,
            'numero_referencia' => $telefono,  
            'ciudad_su_1' => $municipio, 
            'departamento_su_1' => $municipio,

            'nit_2' =>$nitEmisor,
'numero_factura' => $numeroFactura,
 'num_auto' => $num_auto,
            'cod_autorizacion' => $num_auto,

 'nom_a_facturar' => $nom_a_facturar,
 'num_documento' => $numeroDocumento,
  'cliente_id' => $codigoCliente,
  'fecha' => $fecha,
            'hora' => $hora, 

'array_recibo' => $arrayProRecibo, 
 

           'nuevoComprobante' => 0,
                  
           'total_sin_des' => $total_sin_des,
            'efectivo_venta' => $efectivo_venta,            
            'total_venta' =>$total_venta,            
            'descuento_venta' => $descuento_venta,            
            'cambio_venta' => $cambio_venta,            
            'fechaMas7Dias' => '00/00/0000',                     
            'nombreCompleto_1' => 'N/S',
            'tipocom'=> $dato_tipo,   
            'descuento_final_2' => $descuento_final_2,            
            
            'actividad_economica' => 'N/S',
           
            'fecha_e_2' => '00/00/0000',
            'ambiente' => $tipo_ambiente,
           
            'total_literal' => $total_literal,
            'id_apertura'=>$request->id_apertura_cierre,            
        'tipo_venta'=>$tipo_venta,        
        'monto_vale'=>$monto_vale,
        'monto_apagar'=>$monto_apagar,
         'montoGiftCard'=>$montoGiftCard,       
        'leyenda'=>$leyenda,
        'url_qr'=>$url,
        'moneda'=>$moneda,
        'tipoFactura_22'=>$tipoFactura_22,
'subTotalNeto' => $subTotalNeto,
'totalPrecioNeto' => $totalPrecioNeto,
'iva' => $iva,
'montoaPagar' => $montoaPagar,
'montoTotalMoneda' => $montoTotalMoneda,
'version' => $version,
'envio_factura_v32' => $envio_factura_v32,
'correo_v2'=>$correo_v2,
'fartura_zip'=>$fartura_zip,
                 ]); 
       
    } else{
         DB::commit();
          return response()->json([ 
                    'error_msn' => 'Error de inserción de venta, contacte al administrador',
                    'estado' => 1
                 ]); 
        return $insertarVenta_v;
    }           
                }else{
                     DB::commit();
                      return response()->json([ 
                    'error_msn' => $soap_llamada,
                    'estado' => 2
                 ]);
                }            
           
                
        }else{
             DB::commit();
             return response()->json([ 
                    'error_msn' => $soap_llamada,
                    'estado' => 2
                 ]);
        }       
    }else{
         DB::commit();
        return response()->json([ 
                    'error_msn' => $soap_llamada,
                    'estado' => 2
                 ]);
    }     

}else{
//----------contingencia -----------------------------------
//--------------------------------------------------------------
//-------------------------------------------------------------------
$soap_llamada="sin datos";
   $insertarVenta_v= $this->insertarVenta($codigoCliente,$total_venta,$efectivo_venta,$cambio_venta,$descuento_venta,$total_sin_des,$dato_tipo,
           $codigo_tienda_almacen_0,$id_lista_v2,$numero_referencia,$numeroDocumento,$nombreRazonSocial,$estado_dosificacion_facctura,$id_apertura_cierre,$tipo_venta,
    $monto_vale,$monto_apagar,$codigoMoneda,$arrayDescuentoOperacion,$arrayDesatlleVenta,$request->numeroTarjeta,$cadenaOtros,$tipoBanco,$id_cufd,$id_cuis
    ,$cuf,$id_credenciales,$sucursal_siat,$punto_venta,$direccion,$municipio, $numeroFactura, $fechaEmision, $soap_llamada, $tipoEmision_cod_5,$codigoRecepcion, $codigoEstado, $codigoDescripcion,$contigencia,$sector_venta,$fartura_zip,$tipoEmision,$modalidad,$docFactura,$tipo_ambiente,0,$hashArchivo, $archivo,
    $version,$subTotalNeto,$totalPrecioNeto,$iva,$montoaPagar,$montoTotalMoneda);    
    $data_22 = $insertarVenta_v->getData(true);

    if($data_22['data_1']==0){
         DB::commit();
          return response()->json([ 
                    'error_msn' => 'venta registrada por CONTINGENCIA, no se pudo comunicar con el SIAT, revise su conexión a internet o el estado del SIAT, si el error persiste contacte al administrador',
                    'estado' => 10
                 ]);
          
        }else{
               DB::commit();
          return response()->json([ 
                    'error_msn' => 'Error de inserción de venta, contacte al administrador',
                    'estado' => 1
                 ]); 

        }    
    
    
    
    }
           
        } catch (\Throwable $th) {
            return $th;
        }
    }

    public function venta(Request $request){
      
        try {
               // Iniciar una transacción
       
               $num_factura="";
               $fechaHoy = Carbon::now()->format('Y-m-d');
               DB::beginTransaction();
               $user_1 = auth()->user()->id;
               $nomsucursal="";
               $iduserrolesuc = "";
               $idsuc = "";
               $name_user = ""; 
               $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
                $valor = '1';
                return response()->json(['data' => $valor]);
               }else{
                $nomsucursal= session('nomsucursal');
                $iduserrolesuc = session('iduserrolesuc');
                $idsuc = session('idsuc');
                $id_user2 = session('id_user2'); 
               } 
                
               $ultimoComprobante = DB::table('ven__recibos')
    ->orderBy('contador', 'desc')
    ->value('contador');

    $credencial = DB::table('adm__config_erp')
    ->select('nro_celular', 'nom_empresa', 'actividad_economica','nit','moneda')
    ->get();
    
$nombre_e = $credencial[0]->nom_empresa;
$num_e = $credencial[0]->nro_celular;       
$actividad_economica = strtoupper($credencial[0]->actividad_economica);
$nit_2=$credencial[0]->nit;
$moneda=$credencial[0]->moneda;
    $currentDateTime = Carbon::now();
if (is_null($ultimoComprobante)) {
    // La tabla está vacía, iniciar con 1    
    $contador_2 = 1;
} else {
    // Incrementar el último número de comprobante
    $contador_2 = $ultimoComprobante + 1;
}

$year = strval($currentDateTime->year); 
$contadorCadena=strval($contador_2);
$controlador_2_1=$year.$contadorCadena;

$num_documento = $request->input('num_documento');
$nom_a_facturar = strtoupper($request->input('nom_a_facturar'));
$numero_referencia = $num_e;
$nombre_empresa = strtoupper($nombre_e); 

 //-------------- facturacion dosificacion
 if ($request->TipoComprobate==1) {
    $estado_dosificacion_facctura=0;
 }else{
    if ($request->TipoComprobate==2) {
        $estado_dosificacion_facctura=$request->estado_dosificacion_facctura;
    }else{
        dd("error... de entrada de tipod e factura recibo");
    }
 }


    // datos para cargar 
        $total_venta=$request->total_venta;
        $efectivo_venta=$request->efectivo_venta;
        $cambio_venta=$request->cambio_venta;
        $descuento_venta=$request->descuento_venta;
        $total_sin_des= $total_venta+$descuento_venta;
        $dato_tipo=intval($request->TipoComprobate);
        $codigo_tienda_almacen_0=$request->codigo_tienda_almacen_0;
        $id_lista_v2=$request->id_lista_v2;
        $cliente_id=$request->cliente_id;
        $id_apertura_cierre=$request->id_apertura_cierre;
        $monto_apagar=$request->monto_a_pagar;
        $monto_vale =$request->gift_value;
        $tipo_venta= (integer)$request->tipo_pago_Qr_con_tar;
    $data_recibo = [
        'id_sucursal' => $idsuc,
        'id_cliente' => $cliente_id,
        'id_usuario'=>$id_user2,
        'nro_comprobante_venta' => $controlador_2_1,
        'total_venta' => $total_venta,
        'efectivo_venta' => $efectivo_venta, 
        'cambio_venta' => $cambio_venta,       
        'descuento_venta' => $descuento_venta,
        'created_at' => $currentDateTime,
        'updated_at' => $currentDateTime,
        'total_sin_des' => $total_sin_des,
        'tipo_venta_reci_fac' => $dato_tipo,
        'contador'=> $contador_2,
        'cod'=> $codigo_tienda_almacen_0,
        'id_lista'=>$id_lista_v2,
        'nro_ref'=>$numero_referencia,
        'nro_doc'=> $num_documento,
        'razon_social'=>$nom_a_facturar,
        'dosificacion_o_electronica'=>$estado_dosificacion_facctura,
        'id_apertura'=>$id_apertura_cierre,
        'tipo_venta'=>$tipo_venta,
        'monto_vale'=>$monto_vale,
        'monto_apagar'=>$monto_apagar,
        'moneda'=>$moneda,
       ];   
      
       $id_recibo = DB::table('ven__recibos')->insertGetId($data_recibo);
      
    
    
     $num_auto="";
     $cod_autorizacion="";
     $fecha_e_1="";
     $fecha_e_2="";
     
       if ($estado_dosificacion_facctura==2&&$request->TipoComprobate==2) {

        $id_dosificacaion_1=$request->id_dosificacaion_1;
        $num_auto=$request->nro_autorizacion_1;  
        $Llave_Dosificacion=$request->dosificacion_1;               
        $fecha_e_1=$request->fecha_e_1;            
        $n_ini_facturacion_1=$request->n_ini_facturacion_1;     
        $n_fin_facturacion_1=$request->n_fin_facturacion_1;  
        $n_act_facturacion_1=$request->n_act_facturacion_1;  
        $fecha_e_2 = Carbon::createFromFormat('Y-m-d', $fecha_e_1)->format('d-m-Y');
        $ultimo_factura_dosi = DB::table('ven__factura_dosi')
        ->orderBy('numero_factura', 'desc')
        ->value('numero_factura');
        if (is_null($ultimo_factura_dosi)) {
            // La tabla está vacía, iniciar con 1    
            $num_factura = $n_ini_facturacion_1;
        } else {
            // Incrementar el último número de comprobante
            $num_factura = $ultimo_factura_dosi + 1;
            if($num_factura>999999999999){
                $error_logitud=12;
                return $error_logitud;
            }
        }
        
        $fecha_transaccion = Carbon::createFromFormat('Y-m-d', $fechaHoy)->format('Ymd');
        //return "*-----*".$Llave_Dosificacion." ".$num_auto." ".$num_factura." ".$num_documento." ".$fecha_transaccion." ".$total_venta; 
        $cod_autorizacion= operacionDosificacion::operacion($Llave_Dosificacion, $num_auto,$num_factura,$num_documento,$fecha_transaccion,$total_venta); 
        
        $data_fac_dosi = [
            'id_venta' => $id_recibo,         
            'id_dosificacion'=>$id_dosificacaion_1,
            'numero_factura' => $num_factura,
            'total' => $total_venta,
            'codigo_control' => $cod_autorizacion,             
           ];  

           
            DB::table('ven__factura_dosi')->insert($data_fac_dosi);
      

     
    }
    
       /////// detalle_descuento
       $descuento_final_2=0;
       $bloque_descuento = $request->arrayDescuentoOperacion;
       foreach ($bloque_descuento as $item) {
        $id_tabla = $item['id_tabla'];
        $id_descuento = $item['id_descuento'];
        $cantidad_descuento = $item['cantidad_descuento'];
        $tipo_num_des =$item['id_contador'];
        $tipo_2=$item['tipo'];
        $data_descuento = [
            'id_venta' => $id_recibo,
            'id_tabla' => $id_tabla,  
            'id_descuento' => $id_descuento,
            'cantidad_descuento' => $cantidad_descuento, 
            'id_detalle_descuento'=> $tipo_num_des,
            'tipo' => $tipo_2      
           ];    
           DB::table('ven__detalle_descuentos')->insert($data_descuento);
           if($tipo_2==2&&$tipo_num_des==0){
            $descuento_final_2=$descuento_final_2+$cantidad_descuento;
           }
          
       }  
        /////// detalle_venta
        //$es_lista si es lita esta por default 0 pero si es lista es 1
        $bloque_venta_detalle=$request->arrayDesatlleVenta;
        foreach ($bloque_venta_detalle as $item) {
            $id_contador=$item['id_contador'];
            $es_lista=$item['es_lista'];
            $id_ges_pre=$item['id_ges_pre'];
            $id_ingreso=$item['id_ingreso'];
            $id_producto=$item['id_producto'];
            $id_linea=$item['id_linea'];
            $precio_venta=$item['precio_venta'];
            $cantidad_venta=$item['cantidad_venta'];
            $codigo_tienda_almacen=$item['codigo_tienda_almacen'];
            $descuento=$item['descuento'];
            $envase=$item['envase'];
            $data_det_venta = [
                'id_detalle_descuento'=>$id_contador,
                'id_venta' => $id_recibo,          
                'es_lista' => $es_lista,
                'id_ges_pre' => $id_ges_pre,
                'id_ingreso' => $id_ingreso, 
                'id_producto' => $id_producto,       
                'id_linea' => $id_linea,    
                'precio_venta' => $precio_venta,
                'cantidad_venta' => $cantidad_venta,
                'codigo_tienda_almacen'=>$codigo_tienda_almacen,
                'descuento'=>$descuento,
                'envase'=>$envase
               ];  
            DB::table('ven__detalle_ventas')->insert($data_det_venta);

           // Si todo sale bien, confirmar la transacción
           $update = Tda_ingresoProducto2::find($id_ingreso);
           $cantidad_v3=$update->stock_ingreso;
           $update->stock_ingreso = $cantidad_v3-$cantidad_venta;
           $update->save();    
        }
        $validador_1="";
        $valor_2=0;
        $numeroTarjeta="";
       
        switch ($tipo_venta) {
            case 2:
            $validador_1="QR";
            $numeroTarjeta=$request->numeroTarjeta;
            $valor_2=1;
                break;
            case 3:
            $validador_1="TRJ";      
          
            if($request->numeroTarjeta==null || $request->numeroTarjeta==''){
                $numeroTarjeta=$request->numeroTarjeta;  
            } else{ 
                $numeroTarjeta = $this->ofuscarTarjeta($request->numeroTarjeta); 
            } 
            $valor_2=1;
                break;
            case 0:
                $validador_1="ERROR";
                $numeroTarjeta=0;
                break;    
            default:
                $validador_1="ERROR";
                $numeroTarjeta=0;
                break;
        }   

        if($valor_2==1){
            $data_transaccion = [
                'id_venta'=>$id_recibo,
                'tipo' => $validador_1,          
                'num_tar_o_boleto' => $numeroTarjeta,
                'mas_datos' => $request->cadenaOtros,  
                'id_banco' => $request->tipoBanco           
               ];  
            DB::table('ven__trasferencias')->insert($data_transaccion);
        }   
        
    DB::commit();
        // Llamar a create_recibo
        //$reciboData = $this->create_recibo($idsuc,$id_user2,$nuevoComprobante,$nomsucursal,$num_documento,$currentDateTime,$nom_a_facturar,$numero_referencia,$request->arrayProRecibo,$total_sin_des,$descuento_venta, $total_venta,$efectivo_venta,$cambio_venta);
            // Devolver una respuesta JSON con un mensaje de éxito
          $array_recibo = $request->arrayProRecibo;
          

        $sucursal_0 =  DB::table('adm__sucursals as ass')
    ->join('adm__departamentos as ad', 'ass.departamento', '=', 'ad.id')
    ->select('ass.razon_social', 'ass.telefonos', 'ass.nit', 'ass.direccion', 'ass.ciudad', 'ad.nombre as departamento')
    ->where('ass.id', $idsuc)
    ->first();
    $razonSocial_su = $sucursal_0->razon_social;
    $telefonos_su = $sucursal_0->telefonos;
    $nit_su = $sucursal_0->nit;
    $direccion_su = $sucursal_0->direccion;
    $ciudad_su = $sucursal_0->ciudad;
    $departamento_su = $sucursal_0->departamento;
        //  $direccion = DB::table('adm__sucursals')
        //  ->where('id', $idsuc)
        //  ->value('direccion'); 
  
      $nombreCompletoObj = DB::table('rrh__personals as re')
          ->join('users as u', 're.id', '=', 'u.idempleado')
          ->where('u.id', $id_user2)
          ->select(DB::raw("CONCAT(
              COALESCE(re.nombre, ''), ' ',
              COALESCE(re.papellido, ''), ' ',
              COALESCE(re.sapellido, '')
          ) as nombre_completo"))
          ->first();
          $nombreCompleto = $nombreCompletoObj ? $nombreCompletoObj->nombre_completo : '';
              //datos para hacer factura vista
              $ciudad_su_1 = strtoupper($ciudad_su);
              $departamento_su_1 = strtoupper($departamento_su);       
        $nombre_negocio = strtoupper($nomsucursal);      
        $direccionMayusculas=strtoupper($direccion_su);     
        $fecha = $currentDateTime->format('d/m/Y');
       // $hora = $currentDateTime->format('H:i:s'); 
       $hora = $currentDateTime->format('h:i:s A');
       $fecha_7 = $currentDateTime->addDays(7);     
        $fechaMas7Dias = $fecha_7->format('d/m/Y');
        $nombreCompleto_1=strtoupper($nombreCompleto);
        
        
        $total_literal = converso_numero_a_texto::convertirNumeroATexto($total_venta);
        return response()->json([
           // 'idsuc' => $idsuc,
           // 'id_user2' => $id_user2,           
           'nomsucursal' => $nombre_negocio,
           'direccionMayusculas' => $direccionMayusculas, 
           'nuevoComprobante' => $controlador_2_1,          
            'fecha' => $fecha,
            'hora' => $hora, 
            'num_documento' => $num_documento,
            'nom_a_facturar' => $nom_a_facturar,
            //'currentDateTime' => $currentDateTime,
           'array_recibo' => $array_recibo,
           'total_sin_des' => $total_sin_des,                
            'efectivo_venta' => $efectivo_venta,
            'total_venta' =>$total_venta,
            'descuento_venta' => $descuento_venta,
            'cambio_venta' => $cambio_venta,
            'fechaMas7Dias' => $fechaMas7Dias,
            'numero_referencia' => $numero_referencia,
            'nombreCompleto_1' => $nombreCompleto_1,
            'tipocom'=> $dato_tipo,
            'nombre_empresa' => $nombre_empresa,  
            'ciudad_su_1' => $ciudad_su_1, 
            'departamento_su_1' => $departamento_su_1,
            'descuento_final_2' => $descuento_final_2,
            
            'nit_2' =>$nit_2,
            'actividad_economica' => $actividad_economica,
            'num_auto' => $num_auto,
            'cod_autorizacion' => $cod_autorizacion,
            'fecha_e_2' => $fecha_e_2,
            'numero_factura' => $num_factura,
            'cliente_id' => $cliente_id,
            'total_literal' => $total_literal,

            'id_apertura'=>$id_apertura_cierre,
        'tipo_venta'=>$tipo_venta,
        'monto_vale'=>$monto_vale,
        'monto_apagar'=>$monto_apagar
        ]);


    } catch (\Throwable $th) {
            // Revertir la transacción en caso de error
        DB::rollback();
 
              return response()->json(['error' => $th->getMessage()],500);
        }
      
    }


    public function get_producto_bloque(Request $request){

        $user_1 = auth()->user()->id;
        $user_2 = auth()->user()->name;
        //dd(session()->all());
         $user_3 = auth()->user()->user_unique;
     $valorCAmbio = DB::table('adm__config_erp')->where('id',1)->value('tipo_cambio');
        if($valorCAmbio==null){
           $valorCAmbio=1;     
        }
    if ($user_3 != 0 ) {   
            $idsuc=1;
        }else{
            $iduserrolesuc = session('iduserrolesuc');
            $idsuc = session('idsuc');
            $id_user2 = session('id_user2'); 
         }
        // Obtener todos los registros donde id_sucursal es 1
        // Obtener todos los registros donde id_sucursal es 1 usando el constructor de consultas
        $sucursales = DB::table('adm__sucursal_listas')->where('id_sucursal', $idsuc)->first();
        $pro=$request->producto;      

        // Dividimos la cadena por el espacio
        $a = explode(' ', $pro);  
        $partes = $a[0];
   
        if ($sucursales) {
            // si tiene  es con lista 
            $id_suc=$sucursales->id_sucursal;
            $id_lista=$sucursales->id_lista; 
            $resultados = DB::table('ges_pre__venta_listas as gpv')
            ->join('pivot__modulo_tienda_almacens as pivot', 'pivot.id', '=', 'gpv.id_table_ingreso_tienda_almacen')
            ->join('tda__ingreso_productos as tip', 'pivot.id_ingreso', '=', 'tip.id')
            ->join('tda__tiendas as tt', 'tt.id', '=', 'tip.idtienda')
            ->join('prod__productos as pp', 'pp.id', '=', 'tip.id_prod_producto')
             ->join('adm_actividad_economicas as ru', 'ru.id', '=', 'pp.idrubro')
            ->join('adm__sucursals as ass', 'ass.id', '=', 'tt.idsucursal')
            ->leftJoin('prod__dispensers as pd_1', 'pd_1.id', '=', 'pp.iddispenserprimario')
            ->leftJoin('prod__dispensers as pd_2', 'pd_2.id', '=', 'pp.iddispensersecundario')
            ->leftJoin('prod__dispensers as pd_3', 'pd_3.id', '=', 'pp.iddispenserterciario')
            ->leftJoin('prod__forma_farmaceuticas as ff_1', 'ff_1.id', '=', 'pp.idformafarmaceuticaprimario')
            ->leftJoin('prod__forma_farmaceuticas as ff_2', 'ff_2.id', '=', 'pp.idformafarmaceuticasecundario')
            ->leftJoin('prod__forma_farmaceuticas as ff_3', 'ff_3.id', '=', 'pp.idformafarmaceuticaterciario')
            ->join('prod__registro_pre_x_lists as prp', 'prp.id', '=', 'gpv.id_lista')
            ->join('prod__listas as pl', 'pl.id', '=', 'prp.id_lista')
            ->join('prod__lineas as pppl','pppl.id','=','pp.idlinea')
            ->leftJoin('par__producto_desc as ppd', 'ppd.id_prod', '=', 'pp.id')
            ->leftJoin('par__descuentos as pd2', 'ppd.id_descuento', '=', 'pd2.id')
            ->leftJoin('par__asignacion_descuento as pad2', function($join) {
                $join->on('pad2.id_descuento', '=', 'pd2.id')
                     ->where('pad2.id_sucursal', '=', 1);
            })
            ->select(
                'gpv.id as id',
             DB::raw('ROUND(gpv.precio_lista_gespreventa * '.$valorCAmbio.', 2) as precio_lista_gespreventa'),
                'gpv.precio_venta_gespreventa',
                'gpv.cantidad_envase_gespreventa',
                'gpv.costo_compra_gespreventa',
                'gpv.margen_20p_gespreventa',
                'gpv.margen_30p_gespreventa',
                'gpv.utilidad_bruta_gespreventa',
                'gpv.utilidad_neto_gespreventa',
                'tt.codigo as codigo_tienda_almacen' ,
                'tip.envase',
                'tip.cantidad',
                'tip.stock_ingreso',
                'tip.fecha_vencimiento',
                'tip.lote',
                'pp.codigo as codigo_prod',
                'pp.nombre as prod_name',
                'tip.id as id_ingreso',
                'ru.codigo_activdad_siat as rubro_siat',
                DB::raw("
                CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_1.nombre, ''), ' X ', COALESCE(pp.cantidadprimario, ''), ' ', COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_2.nombre, ''), ' X ', COALESCE(pp.cantidadsecundario, ''), ' ', COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_3.nombre, ''), ' X ', COALESCE(pp.cantidadterciario, ''), ' ', COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS leyenda
            "),
             DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS unidad_medida
             "),  
             DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN pp.idformafarmaceuticaprimario
                    WHEN tip.envase = 'secundario' THEN pp.idformafarmaceuticasecundario
                    WHEN tip.envase = 'terciario' THEN pp.idformafarmaceuticaterciario
                    ELSE NULL
                END AS id_unidad_medida
             "), 
                'gpv.id_lista','pppl.nombre as nombre_linea','pp.id as id_prod',
                DB::raw('DATEDIFF(fecha_vencimiento, NOW()) AS dias'),
                DB::raw("CASE 
                WHEN pd2.desc_num = 1 THEN '#'
                WHEN pd2.desc_num = 2 THEN '%'
                ELSE NULL
            END as tipo_num_des"),
    'pd2.monto_descuento',
    'pd2.activo as descuento_activo',
    'pad2.id_sucursal as id_11','pppl.id as id_linea',
     'pd2.id as id_descuento',
            'pd2.id_tipo_tabla as id_tabla','tip.prioridad_caducidad','pp.codigoActividad','pp.codigoProducto'  
            )
            ->where('ass.id', $id_suc)
            ->where('gpv.listo_venta', 1)
            ->where('pl.id', $id_lista)
            ->where('pp.activo', 1)
            ->where('tip.activo', 1)
            ->where('pp.nombre', 'like', '%' . $partes . '%')
            ->where('tip.fecha_vencimiento', '>=', DB::raw('CURDATE()'))
            ->orderBy('tip.prioridad_caducidad', 'desc')
            ->get(); 
            return $resultados;
       
        } else{
            // lista por defecto 
            $resultados = DB::table('ges_pre__venta2s as gpv')
            ->join('pivot__modulo_tienda_almacens as pivot', 'pivot.id', '=', 'gpv.id_table_ingreso_tienda_almacen')
            ->join('tda__ingreso_productos as tip', 'pivot.id_ingreso', '=', 'tip.id')
            ->join('tda__tiendas as tt', 'tt.id', '=', 'tip.idtienda')
            ->join('prod__productos as pp', 'pp.id', '=', 'tip.id_prod_producto')
             ->join('adm_actividad_economicas as ru', 'ru.id', '=', 'pp.idrubro')
            ->join('adm__sucursals as ass', 'ass.id', '=', 'tt.idsucursal')
            ->leftJoin('prod__dispensers as pd_1', 'pd_1.id', '=', 'pp.iddispenserprimario')
            ->leftJoin('prod__dispensers as pd_2', 'pd_2.id', '=', 'pp.iddispensersecundario')
            ->leftJoin('prod__dispensers as pd_3', 'pd_3.id', '=', 'pp.iddispenserterciario')
            ->leftJoin('prod__forma_farmaceuticas as ff_1', 'ff_1.id', '=', 'pp.idformafarmaceuticaprimario')
            ->leftJoin('prod__forma_farmaceuticas as ff_2', 'ff_2.id', '=', 'pp.idformafarmaceuticasecundario')
            ->leftJoin('prod__forma_farmaceuticas as ff_3', 'ff_3.id', '=', 'pp.idformafarmaceuticaterciario')
            ->join('prod__lineas as pppl','pppl.id','=','pp.idlinea')
            ->leftJoin('par__producto_desc as ppd', 'ppd.id_prod', '=', 'pp.id')
            ->leftJoin('par__descuentos as pd2', 'ppd.id_descuento', '=', 'pd2.id')
            ->leftJoin('par__asignacion_descuento as pad2', function($join) {
                $join->on('pad2.id_descuento', '=', 'pd2.id')
                     ->where('pad2.id_sucursal', '=', 1);
            })
   
            ->select(
                'gpv.id as id',
             DB::raw('gpv.precio_lista_gespreventa * '.$valorCAmbio.' as precio_lista_gespreventa'),
                'gpv.precio_venta_gespreventa',
                'gpv.cantidad_envase_gespreventa',
                'gpv.costo_compra_gespreventa',
                'gpv.margen_20p_gespreventa',
                'gpv.margen_30p_gespreventa',
                'gpv.utilidad_bruta_gespreventa',
                'gpv.utilidad_neto_gespreventa',
                'tt.codigo as codigo_tienda_almacen' ,
                'tip.envase',
                'tip.cantidad',
                'tip.stock_ingreso',
                'tip.fecha_vencimiento',
                'tip.lote',
                'pp.codigo as codigo_prod',
                'pp.nombre as prod_name',
                'tip.id as id_ingreso',
                'ru.codigo_activdad_siat as rubro_siat',
                DB::raw("
                CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_1.nombre, ''), ' X ', COALESCE(pp.cantidadprimario, ''), ' ', COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_2.nombre, ''), ' X ', COALESCE(pp.cantidadsecundario, ''), ' ', COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_3.nombre, ''), ' X ', COALESCE(pp.cantidadterciario, ''), ' ', COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS leyenda
            "),
            DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS unidad_medida
             "),  
             DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN pp.idformafarmaceuticaprimario
                    WHEN tip.envase = 'secundario' THEN pp.idformafarmaceuticasecundario
                    WHEN tip.envase = 'terciario' THEN pp.idformafarmaceuticaterciario
                    ELSE NULL
                END AS id_unidad_medida
             "),
                'gpv.id_lista','pppl.nombre as nombre_linea','pp.id as id_prod',
                DB::raw('DATEDIFF(fecha_vencimiento, NOW()) AS dias'),
                DB::raw("CASE 
                WHEN pd2.desc_num = 1 THEN '#'
                WHEN pd2.desc_num = 2 THEN '%'
                ELSE NULL
            END as tipo_num_des"),
    'pd2.monto_descuento',
    'pd2.activo as descuento_activo',
    'pad2.id_sucursal as id_11','pppl.id as id_linea',
    'pd2.id as id_descuento',
    'pd2.id_tipo_tabla as id_tabla','tip.prioridad_caducidad','pp.codigoActividad','pp.codigoProducto'         
            )
            ->where('ass.id', $idsuc)
            ->where('gpv.listo_venta', 1)
            ->where('pp.activo', 1)
            ->where('tip.activo', 1)
            ->where('pp.nombre', 'like', '%' . $partes . '%')
            ->where('tip.fecha_vencimiento', '>=', DB::raw('CURDATE()'))
            ->orderBy('tip.prioridad_caducidad', 'desc')
            ->get();
    
            return $resultados;    
        }

    }    


    public function get_sucusal(){
        
        $user_1 = auth()->user()->id;
        $user_2 = auth()->user()->name;

        $valorCAmbio = DB::table('adm__config_erp')->where('id',1)->value('tipo_cambio');
        if($valorCAmbio==null){
           $valorCAmbio=1;     
        }

        $user_rubro = auth()->user()->rubro_x_usuario;
        if($user_rubro==null || $user_rubro==""){
            return "000";
        }
        $idrubro = explode(',', $user_rubro);
        //dd(session()->all());
        $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
            $idsuc=1;
        }else{
            $iduserrolesuc = session('iduserrolesuc');
            $idsuc = session('idsuc');
            $id_user2 = session('id_user2'); 
        }

              // Obtener todos los registros donde id_sucursal es 1
          // Obtener todos los registros donde id_sucursal es 1 usando el constructor de consultas
        $sucursales = DB::table('adm__sucursal_listas')->where('id_sucursal', $idsuc)->first();
   
       
        if ($sucursales) {
            // si tiene  es con lista 
            $id_suc=$sucursales->id_sucursal;
            $id_lista=$sucursales->id_lista;  
            $resultados = DB::table('ges_pre__venta_listas as gpv')
            ->join('pivot__modulo_tienda_almacens as pivot', 'pivot.id', '=', 'gpv.id_table_ingreso_tienda_almacen')
            ->join('tda__ingreso_productos as tip', 'pivot.id_ingreso', '=', 'tip.id')
            ->join('tda__tiendas as tt', 'tt.id', '=', 'tip.idtienda')
            ->join('prod__productos as pp', 'pp.id', '=', 'tip.id_prod_producto')
             ->join('prod__productos as pp', 'pp.id', '=', 'tip.id_prod_producto')
            ->join('adm_actividad_economicas as ru', 'ru.id', '=', 'pp.idrubro')
            ->leftJoin('prod__dispensers as pd_1', 'pd_1.id', '=', 'pp.iddispenserprimario')
            ->leftJoin('prod__dispensers as pd_2', 'pd_2.id', '=', 'pp.iddispensersecundario')
            ->leftJoin('prod__dispensers as pd_3', 'pd_3.id', '=', 'pp.iddispenserterciario')
            ->leftJoin('prod__forma_farmaceuticas as ff_1', 'ff_1.id', '=', 'pp.idformafarmaceuticaprimario')
            ->leftJoin('prod__forma_farmaceuticas as ff_2', 'ff_2.id', '=', 'pp.idformafarmaceuticasecundario')
            ->leftJoin('prod__forma_farmaceuticas as ff_3', 'ff_3.id', '=', 'pp.idformafarmaceuticaterciario')
            ->join('prod__registro_pre_x_lists as prp', 'prp.id', '=', 'gpv.id_lista')
            ->join('prod__listas as pl', 'pl.id', '=', 'prp.id_lista')
            ->join('prod__lineas as pppl','pppl.id','=','pp.idlinea')
               ->leftJoin('inv__gestion_inventario_bloqueo_sucursal as iii', function($join) {
    $join->on('iii.id_linea', '=', 'pppl.id')
         ->on('iii.id_sucursal', '=', 'tt.idsucursal');
})
            ->leftJoin('par__producto_desc as ppd', 'ppd.id_prod', '=', 'pp.id')
            ->leftJoin('par__descuentos as pd2', 'ppd.id_descuento', '=', 'pd2.id')
            ->leftJoin('par__asignacion_descuento as pad2', function($join) {
                $join->on('pad2.id_descuento', '=', 'pd2.id')
                     ->where('pad2.id_sucursal', '=', 1);
            })
            ->select(
                'gpv.id as id',
           
              DB::raw('ROUND(gpv.precio_lista_gespreventa * '.$valorCAmbio.', 2) as precio_lista_gespreventa'),
                'gpv.precio_venta_gespreventa ',
                'gpv.cantidad_envase_gespreventa',
                'gpv.costo_compra_gespreventa',
                'gpv.margen_20p_gespreventa',
                'gpv.margen_30p_gespreventa',
                'gpv.utilidad_bruta_gespreventa',
                'gpv.utilidad_neto_gespreventa',
                'tt.codigo as codigo_tienda_almacen' ,
                'tip.envase',
                'iii.activo as activo_blo',
                'tip.cantidad',
                'tip.stock_ingreso',
                'tip.fecha_vencimiento',
                'tip.lote',
                'pp.codigo as codigo_prod',
             'pp.nombre as prod_name',
                'tip.id as id_ingreso',
                'ru.codigo_activdad_siat as rubro_siat',
               'tip.codigo_imprecion as codigo_imprecion',
                DB::raw("
                CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_1.nombre, ''), ' X ', COALESCE(pp.cantidadprimario, ''), ' ', COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_2.nombre, ''), ' X ', COALESCE(pp.cantidadsecundario, ''), ' ', COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_3.nombre, ''), ' X ', COALESCE(pp.cantidadterciario, ''), ' ', COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS leyenda
            "),
             DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS unidad_medida
             "),
             DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN pp.idformafarmaceuticaprimario
                    WHEN tip.envase = 'secundario' THEN pp.idformafarmaceuticasecundario
                    WHEN tip.envase = 'terciario' THEN pp.idformafarmaceuticaterciario
                    ELSE NULL
                END AS id_unidad_medida
             "),   
                'gpv.id_lista','pppl.nombre as nombre_linea','pp.id as id_prod',
                DB::raw('DATEDIFF(fecha_vencimiento, NOW()) AS dias'),
                DB::raw("CASE 
                WHEN pd2.desc_num = 1 THEN '#'
                WHEN pd2.desc_num = 2 THEN '%'
                ELSE NULL
            END as tipo_num_des"),
    'pd2.monto_descuento',
    'pd2.activo as descuento_activo',
    'pad2.id_sucursal as id_11','pppl.id as id_linea',
     'pd2.id as id_descuento',
            'pd2.id_tipo_tabla as id_tabla','tip.prioridad_caducidad','pp.codigoActividad','pp.codigoProducto','pp.idrubro'
            )
            ->where('ass.id', $id_suc)
            ->where('gpv.listo_venta', 1)
            ->where('pl.id', $id_lista)
            ->where('pp.activo', 1)
            ->where('tip.activo', 1)
            ->where('tip.stock_ingreso','>',0)
            ->whereIn('pp.idrubro', $idrubro)
            ->where('tip.fecha_vencimiento', '>=', DB::raw('CURDATE()'))
            ->orderBy('tip.prioridad_caducidad', 'desc')
            ->get(); 
            return $resultados;
       
        } else{
            // lista por defecto 
            $resultados = DB::table('ges_pre__venta2s as gpv')
            ->join('pivot__modulo_tienda_almacens as pivot', 'pivot.id', '=', 'gpv.id_table_ingreso_tienda_almacen')
            ->join('tda__ingreso_productos as tip', 'pivot.id_ingreso', '=', 'tip.id')
            ->join('tda__tiendas as tt', 'tt.id', '=', 'tip.idtienda')
            ->join('prod__productos as pp', 'pp.id', '=', 'tip.id_prod_producto')
             ->join('adm_actividad_economicas as ru', 'ru.id', '=', 'pp.idrubro')
            ->join('adm__sucursals as ass', 'ass.id', '=', 'tt.idsucursal')
            ->leftJoin('prod__dispensers as pd_1', 'pd_1.id', '=', 'pp.iddispenserprimario')
            ->leftJoin('prod__dispensers as pd_2', 'pd_2.id', '=', 'pp.iddispensersecundario')
            ->leftJoin('prod__dispensers as pd_3', 'pd_3.id', '=', 'pp.iddispenserterciario')
            ->leftJoin('prod__forma_farmaceuticas as ff_1', 'ff_1.id', '=', 'pp.idformafarmaceuticaprimario')
            ->leftJoin('prod__forma_farmaceuticas as ff_2', 'ff_2.id', '=', 'pp.idformafarmaceuticasecundario')
            ->leftJoin('prod__forma_farmaceuticas as ff_3', 'ff_3.id', '=', 'pp.idformafarmaceuticaterciario')
            ->join('prod__lineas as pppl','pppl.id','=','pp.idlinea')
                  ->leftJoin('inv__gestion_inventario_bloqueo_sucursal as iii', function($join) {
    $join->on('iii.id_linea', '=', 'pppl.id')
         ->on('iii.id_sucursal', '=', 'tt.idsucursal');
})
            ->leftJoin('par__producto_desc as ppd', 'ppd.id_prod', '=', 'pp.id')
            ->leftJoin('par__descuentos as pd2', 'ppd.id_descuento', '=', 'pd2.id')
            ->leftJoin('par__asignacion_descuento as pad2', function($join) {
                $join->on('pad2.id_descuento', '=', 'pd2.id')
                     ->where('pad2.id_sucursal', '=', 1);
            })
   
            ->select(
                'gpv.id as id',
              DB::raw('ROUND(gpv.precio_lista_gespreventa * '.$valorCAmbio.', 2) as precio_lista_gespreventa'),
                'gpv.precio_venta_gespreventa',
                'gpv.cantidad_envase_gespreventa',
                'gpv.costo_compra_gespreventa',
                'gpv.margen_20p_gespreventa',
                'gpv.margen_30p_gespreventa',
                'gpv.utilidad_bruta_gespreventa',
                'gpv.utilidad_neto_gespreventa',
                'tt.codigo as codigo_tienda_almacen' ,
                'tip.envase',
                'iii.activo as activo_blo',
                'tip.cantidad',
                'tip.stock_ingreso',
                'tip.fecha_vencimiento',
                'tip.lote',
                'pp.codigo as codigo_prod',
              'pp.nombre as prod_name',
                'tip.id as id_ingreso',
                'ru.codigo_activdad_siat as rubro_siat',
                'tip.codigo_imprecion as codigo_imprecion',
                DB::raw("
                CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_1.nombre, ''), ' X ', COALESCE(pp.cantidadprimario, ''), ' ', COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_2.nombre, ''), ' X ', COALESCE(pp.cantidadsecundario, ''), ' ', COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(pp.nombre, ''), ' ', COALESCE(pd_3.nombre, ''), ' X ', COALESCE(pp.cantidadterciario, ''), ' ', COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS leyenda
            "),
            DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN UPPER(CONCAT(COALESCE(ff_1.nombre, '')))
                    WHEN tip.envase = 'secundario' THEN UPPER(CONCAT(COALESCE(ff_2.nombre, '')))
                    WHEN tip.envase = 'terciario' THEN UPPER(CONCAT(COALESCE(ff_3.nombre, '')))
                    ELSE NULL
                END AS unidad_medida
             "),  
             DB::raw("
             CASE 
                    WHEN tip.envase = 'primario' THEN pp.idformafarmaceuticaprimario
                    WHEN tip.envase = 'secundario' THEN pp.idformafarmaceuticasecundario
                    WHEN tip.envase = 'terciario' THEN pp.idformafarmaceuticaterciario
                    ELSE NULL
                END AS id_unidad_medida
             "),
                'gpv.id_lista','pppl.nombre as nombre_linea','pp.id as id_prod',
                DB::raw('DATEDIFF(fecha_vencimiento, NOW()) AS dias'),
                DB::raw("CASE 
                WHEN pd2.desc_num = 1 THEN '#'
                WHEN pd2.desc_num = 2 THEN '%'
                ELSE NULL
            END as tipo_num_des"),
    'pd2.monto_descuento',
    'pd2.activo as descuento_activo',
    'pad2.id_sucursal as id_11','pppl.id as id_linea',
    'pd2.id as id_descuento',
    'pd2.id_tipo_tabla as id_tabla','tip.prioridad_caducidad','pp.codigoActividad','pp.codigoProducto','pp.idrubro'         
            )
            ->where('ass.id', $idsuc)
            ->where('gpv.listo_venta', 1)
            ->where('pp.activo', 1)
            ->where('tip.activo', 1)
                 ->where('tip.stock_ingreso','>',0)
            ->whereIn('pp.idrubro', $idrubro)
            ->where('tip.fecha_vencimiento', '>=', DB::raw('CURDATE()'))
            ->orderBy('tip.prioridad_caducidad', 'desc')
            ->get();
            return $resultados;    
        }

       
    }
   
 
   
    public function listarUsuario(Request $request){
        $clientes = DB::table('dir__clientes as dc')
        ->join('dir__tipo_doc as dtd', 'dc.id_tipo_doc', '=', 'dtd.id')
        ->leftJoin('dir__personas as dp', function ($join) {
            $join->on('dp.id', '=', 'dc.id_per_emp')
                 ->where('dc.tipo_per_emp', '=', 1);
        })
        ->leftJoin('dir__empresas as de', function ($join) {
            $join->on('de.id', '=', 'dc.id_per_emp')
                 ->where('dc.tipo_per_emp', '=', 2);
        })
        ->leftJoin('par__cliente_producto as pcp', 'pcp.id_cliente_p', '=', 'dc.id')
        ->leftJoin('par__descuentos as pd2', 'pd2.id', '=', 'pcp.id_descuento')
        ->leftJoin('par__asignacion_descuento as pad2', function($join) {
            $join->on('pad2.id_descuento', '=', 'pd2.id')
                 ->where('pad2.id_sucursal', '=', 1);
        })
        ->where('dc.activo', 1)
        ->where('dc.num_documento', $request->num_doc)
 
        ->select([
            'dc.id',
            'dc.nom_a_facturar',
            'dc.id_per_emp',
            'dc.num_documento',
            'dtd.id as id_tipo_doc',
            'dtd.nombre_doc as tipo_doc_nombre',
            'dtd.datos as tipo_doc_datos',
            DB::raw('CASE 
                        WHEN dp.id IS NOT NULL THEN CONCAT(dp.nombres, " ", dp.apellidos)
                        WHEN de.id IS NOT NULL THEN de.razon_social
                        ELSE NULL
                    END as nombre_completo'),
            'dc.created_at as fecha',
            DB::raw('CASE 
                        WHEN pd2.desc_num = 1 THEN "#"
                        WHEN pd2.desc_num = 2 THEN "%"
                        ELSE NULL
                    END as tipo_num_des'),
            'pd2.monto_descuento',
            'pd2.activo as descuento_activo',
            'pad2.id_sucursal as id_11',
            'pd2.id as id_descuento',
            'pd2.id_tipo_tabla as id_tabla',
            'dp.complemento as complemento_s'
        ])        
       
        ->first();
  
        return $clientes;
    }

    public function listarUsuarioRetorno(Request $request)
{
    $buscararray = array();
    if (!empty($request->buscar)) {
        $buscararray = explode(" ", $request->buscar);
        $valor = sizeof($buscararray);
        if ($valor > 0) {
            $sqls = '';
            foreach ($buscararray as $key => $valor) {
                // Corrección: Se verifica si $sqls está vacío antes de añadir la primera condición
                if (empty($sqls)) {
                    $sqls = "(
                        dc.nom_a_facturar like '%" . $valor . "%' 
                        or dc.num_documento like '%" . $valor . "%'
                    )";
                } else {
                    // Corrección: Se añade un paréntesis de apertura y se corrige la concatenación
                    $sqls .= " and (
                        dc.nom_a_facturar like '%" . $valor . "%' 
                        or dc.num_documento like '%" . $valor . "%'
                    )";
                }
            }
            
            $clientes = DB::table('dir__clientes as dc')
                ->join('dir__tipo_doc as dtd', 'dc.id_tipo_doc', '=', 'dtd.id')
                ->leftJoin('dir__personas as dp', function ($join) {
                    $join->on('dp.id', '=', 'dc.id_per_emp')
                         ->where('dc.tipo_per_emp', '=', 1);
                })
                ->leftJoin('dir__empresas as de', function ($join) {
                    $join->on('de.id', '=', 'dc.id_per_emp')
                         ->where('dc.tipo_per_emp', '=', 2);
                })
                ->leftJoin('par__cliente_producto as pcp', 'pcp.id_cliente_p', '=', 'dc.id')
                ->leftJoin('par__descuentos as pd2', 'pd2.id', '=', 'pcp.id_descuento')
                ->leftJoin('par__asignacion_descuento as pad2', function($join) {
                    $join->on('pad2.id_descuento', '=', 'pd2.id')
                         ->where('pad2.id_sucursal', '=', 1);
                })
                ->where('dc.activo', 1)
                ->whereRaw($sqls)
                ->take(10)
                ->orderBy('id', 'desc')
                ->select([
                    'dc.id',
                    'dc.nom_a_facturar',
                    'dc.id_per_emp',
                    'dc.num_documento',
                    'dtd.id as id_tipo_doc',
                    'dtd.nombre_doc as tipo_doc_nombre',
                    'dtd.datos as tipo_doc_datos',
                    DB::raw('CASE 
                                WHEN dp.id IS NOT NULL THEN CONCAT(dp.nombres, " ", dp.apellidos)
                                WHEN de.id IS NOT NULL THEN de.razon_social
                                ELSE NULL
                            END as nombre_completo'),
                    'dc.created_at as fecha',
                    DB::raw('CASE 
                                WHEN pd2.desc_num = 1 THEN "#"
                                WHEN pd2.desc_num = 2 THEN "%"
                                ELSE NULL
                            END as tipo_num_des'),
                    'pd2.monto_descuento',
                    'pd2.activo as descuento_activo',
            'pad2.id_sucursal as id_11',
            'pd2.id as id_descuento',
            'pd2.id_tipo_tabla as id_tabla'
                ])
                ->get();

            return $clientes;
        }
    } else {
        // Si no hay parámetro de búsqueda, se ejecuta esta parte del código
        $clientes = DB::table('dir__clientes as dc')
            ->join('dir__tipo_doc as dtd', 'dc.id_tipo_doc', '=', 'dtd.id')
            ->leftJoin('dir__personas as dp', function ($join) {
                $join->on('dp.id', '=', 'dc.id_per_emp')
                     ->where('dc.tipo_per_emp', '=', 1);
            })
            ->leftJoin('dir__empresas as de', function ($join) {
                $join->on('de.id', '=', 'dc.id_per_emp')
                     ->where('dc.tipo_per_emp', '=', 2);
            })
            ->leftJoin('par__cliente_producto as pcp', 'pcp.id_cliente_p', '=', 'dc.id')
            ->leftJoin('par__descuentos as pd2', 'pd2.id', '=', 'pcp.id_descuento')
            ->leftJoin('par__asignacion_descuento as pad2', function($join) {
                $join->on('pad2.id_descuento', '=', 'pd2.id')
                     ->where('pad2.id_sucursal', '=', 1);
            })
            ->where('dc.activo', 1)
            ->orderBy('id', 'desc')
            ->take(40)
            ->select([
                'dc.id',
                'dc.nom_a_facturar',
                'dc.id_per_emp',
                'dc.num_documento',
                'dtd.id as id_tipo_doc',
                'dtd.nombre_doc as tipo_doc_nombre',
                'dtd.datos as tipo_doc_datos',
                DB::raw('CASE 
                            WHEN dp.id IS NOT NULL THEN CONCAT(dp.nombres, " ", dp.apellidos)
                            WHEN de.id IS NOT NULL THEN de.razon_social
                            ELSE NULL
                        END as nombre_completo'),
                'dc.created_at as fecha',
                DB::raw('CASE 
                            WHEN pd2.desc_num = 1 THEN "#"
                            WHEN pd2.desc_num = 2 THEN "%"
                            ELSE NULL
                        END as tipo_num_des'),
                'pd2.monto_descuento',
                'pd2.activo as descuento_activo',
            'pad2.id_sucursal as id_11',
            'pd2.id as id_descuento',
            'pd2.id_tipo_tabla as id_tabla'
            ])
            ->get();

        return $clientes;
    }
}

    

    public function listarDescuentos_listas(Request $request){

        $user_1 = auth()->user()->id;   

        $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
            $idsuc=1;
        }else{
            $iduserrolesuc = session('iduserrolesuc');
            $idsuc = session('idsuc');
            $id_user2 = session('id_user2'); 
        }
       // Consulta optimizada
        $validador = DB::table('par__asignacion_descuento')
        ->where('id_sucursal', $idsuc)
        ->where(DB::raw('LEFT(cod, 3)'), 'TDA')
        ->where('personalizado', 1)
        ->exists();

        // Verificar el resultado
        if ($validador) {
            $descuento =  DB::table('par__asignacion_descuento as pad1')
        ->join('par__descuentos as pd', 'pd.id', '=', 'pad1.id_descuento')
        ->join('par_tipo_tabla as ptt', 'ptt.id', '=', 'pd.id_tipo_tabla')
        ->select(
            'pad1.id_descuento as id',
            'pad1.cod',
            'pd.nombre_descuento',
            'ptt.id as id_tabla',
            'ptt.nombre as nombre_tabla',
            'pad1.personalizado as per'
        )
        ->where('pd.activo', 1)
        ->where(DB::raw('LEFT(pad1.cod, 3)'), 'TDA')
        ->where('pad1.id_sucursal', $idsuc)
        ->where('pad1.personalizado','=',1)
        ->get();  
        
            } else {
                $descuento = DB::table('par__asignacion_descuento AS pad1')
                ->join('par__descuentos AS pd', 'pd.id', '=', 'pad1.id_descuento')
                ->join('par_tipo_tabla AS ptt', 'ptt.id', '=', 'pd.id_tipo_tabla')
                ->select(
                    'pad1.id_descuento as id',
                    'pad1.cod',
                    'pd.nombre_descuento',
                    'ptt.id as id_tabla',
                    'ptt.nombre as nombre_tabla',
                    'pad1.personalizado as per'
                )
                ->where('pd.activo', 1)
                ->where(DB::raw('LEFT(pad1.cod, 3)'), 'TDA')
                ->where('pad1.id_sucursal', $idsuc)
                ->where('pad1.personalizado', '=', 0)->get();       
  
            }

            $lista = DB::table('adm__sucursal_listas as asl')
            ->join('prod__listas as pl', 'asl.id_lista', '=', 'pl.id')
            ->select('pl.id', 'pl.nombre_lista')
            ->where('pl.activo', '=',1)
            ->where('asl.id_sucursal','=',$idsuc)
            ->first();
          
    return response()->json(['descuento' => $descuento, 'lista' => $lista,'id_descuento_x'=>$idsuc]);
    }


    public function listarDescuento_Tipo_tabla(){
        $user_1 = auth()->user()->id;   

         $user_3 = auth()->user()->user_unique;
    
    if ($user_3 != 0 ) {   
            $idsuc=1;
        }else{
            $iduserrolesuc = session('iduserrolesuc');
            $idsuc = session('idsuc');
            $id_user2 = session('id_user2'); 
        }
         // Consulta optimizada
         $validador = DB::table('par__asignacion_descuento')
         ->where('id_sucursal', $idsuc)
         ->where(DB::raw('LEFT(cod, 3)'), 'TDA')
         ->where('personalizado', 1)
         ->exists();
          // Verificar el resultado
        if ($validador) {
            $descuento = DB::table('par__asignacion_descuento as pad1')
            ->join('par__descuentos as pd', 'pd.id', '=', 'pad1.id_descuento')
            ->join('par_tipo_tabla as ptt', 'ptt.id', '=', 'pd.id_tipo_tabla')
            ->leftJoin('par__cantidad_precio as pcp', 'pcp.id_descuento', '=', 'pd.id')
            ->leftJoin('par__cliente_producto as pcli', 'pcli.id_descuento', '=', 'pd.id')
            ->leftJoin('par__producto_desc as ppd', 'ppd.id_descuento', '=', 'pd.id')
            ->leftJoin('par__personalizado as pp2','pp2.id_descuento','=','pd.id') 
            ->select(
                'pad1.id_descuento as id',
                'pad1.cod',
                'pd.nombre_descuento',
                DB::raw("
                    CASE
                        WHEN pd.desc_num = 1 THEN '#'
                        WHEN pd.desc_num = 2 THEN '%'
                        ELSE NULL
                    END AS tipo_num_des
                "),
                'pd.monto_descuento',
                'ptt.id as id_nom_tabla',
                'ptt.nombre as nombre_tabla',
                DB::raw("
                    CASE
                        WHEN pcp.es_cantidad_es_monto = 1 THEN '#'
                        WHEN pcp.es_cantidad_es_monto = 2 THEN 'BS'
                        ELSE NULL
                    END AS tipo_can_valor
                "),
                DB::raw("
                    CASE
                        WHEN pcp.regla = 1 THEN '<'
                        WHEN pcp.regla = 2 THEN '>'
                        WHEN pcp.regla = 3 THEN '='
                        ELSE NULL
                    END AS regla
                "),
                'pcp.cantidad_valor',
                'pcli.id_cliente_p',
                'ppd.id_prod',
                'pcp.id as id_tabla_cant_valor',
                'pcli.id as id_tabla_cliente',
                'ppd.id as id_tabla_prod',
                'pp2.id as id_perso',
                DB::raw("
                CASE
                WHEN ptt.id=1 THEN '0'
                WHEN ptt.id=2 THEN 	pcp.id
                WHEN ptt.id=3 THEN 	pcli.id
                WHEN ptt.id=4 THEN ppd.id
                WHEN ptt.id=5 THEN pp2.id
                WHEN ptt.id=6 THEN 'f' 
            ELSE NULL
              END as id_tablas_x
                "),
                'pad1.personalizado as per'
            )
            ->where('pd.activo', 1)
            ->where(DB::raw('LEFT(pad1.cod, 3)'), 'TDA')
            ->where('pad1.id_sucursal', $idsuc)
            ->where('pad1.personalizado','=',1)
            ->get();
        
           
            return response()->json(['descuento' => $descuento, 'validador' => $validador]);
        }else{
            $descuento = DB::table('par__asignacion_descuento as pad1')
            ->join('par__descuentos as pd', 'pd.id', '=', 'pad1.id_descuento')
            ->join('par_tipo_tabla as ptt', 'ptt.id', '=', 'pd.id_tipo_tabla')
            ->leftJoin('par__cantidad_precio as pcp', 'pcp.id_descuento', '=', 'pd.id')
            ->leftJoin('par__cliente_producto as pcli', 'pcli.id_descuento', '=', 'pd.id')
            ->leftJoin('par__producto_desc as ppd', 'ppd.id_descuento', '=', 'pd.id')
            ->leftJoin('par__personalizado as pp2','pp2.id_descuento','=','pd.id') 
            ->select(
                'pad1.id_descuento as id',
                'pad1.cod',
                'pd.nombre_descuento',
                DB::raw("
                    CASE
                        WHEN pd.desc_num = 1 THEN '#'
                        WHEN pd.desc_num = 2 THEN '%'
                        ELSE NULL
                    END AS tipo_num_des
                "),
                'pd.monto_descuento',
                'ptt.id as id_nom_tabla',
                'ptt.nombre as nombre_tabla',
                DB::raw("
                    CASE
                        WHEN pcp.es_cantidad_es_monto = 1 THEN '#'
                        WHEN pcp.es_cantidad_es_monto = 2 THEN 'BS'
                        ELSE NULL
                    END AS tipo_can_valor
                "),
                DB::raw("
                    CASE
                        WHEN pcp.regla = 1 THEN '<'
                        WHEN pcp.regla = 2 THEN '>'
                        WHEN pcp.regla = 3 THEN '='
                        ELSE NULL
                    END AS regla
                "),
                'pcp.cantidad_valor',
                'pcli.id_cliente_p',
                'ppd.id_prod',
                'pcp.id as id_tabla_cant_valor',
                'pcli.id as id_tabla_cliente',
                'ppd.id as id_tabla_prod',
                'pp2.id as id_perso',
                DB::raw("
                CASE
                WHEN ptt.id=1 THEN '0'
                WHEN ptt.id=2 THEN 	pcp.id
                WHEN ptt.id=3 THEN 	pcli.id
                WHEN ptt.id=4 THEN ppd.id
                WHEN ptt.id=5 THEN pp2.id
                WHEN ptt.id=6 THEN 'f' 
            ELSE NULL
              END as id_tablas_x
                "),
                'pad1.personalizado as per'
            )
            ->where('pd.activo', 1)
            ->where(DB::raw('LEFT(pad1.cod, 3)'), 'TDA')
            ->where('pad1.id_sucursal', $idsuc)
            ->get();
        
            return response()->json(['descuento' => $descuento, 'validador' => $validador]);
        }
       

    }


    public function verificador_dosificacion_o_facturacion(Request $request){
        
        $credencialesCorreos = DB::table('adm__config_erp as acc')
    ->select('acc.id', 'acc.factura_dosificacion','acc.tipo_caja')  
    ->where('id',1)   
    ->first();
    $data_return_estado="";
    $fechaHoy = Carbon::now()->format('Y-m-d');  
  
    if ($credencialesCorreos->factura_dosificacion==null || $credencialesCorreos->factura_dosificacion=="" || $credencialesCorreos->factura_dosificacion==0) {
        return response()->json(['estado' => 0, 'consulta' => null,'query'=>null]);
    } else{

            switch ($credencialesCorreos->factura_dosificacion) {
                case 1:
                       ///---- falta datos de factura en linea siat
                       $query_1 =  DB::table('adm__config_erp as a')
                       ->join('adm__nacionalidads as n', 'a.moneda', '=', 'n.id')
                       ->where('a.id', 1)
                       ->first();
                       
                        $query_2 = DB::table('siat__configuracions')
                        ->where('id', 1)
                        ->first();
                   
$query_emisor= DB::table('siat__emisors as e')
    ->select('e.id','e.id_caja','e.tipo','e.id_punto_venta as punto_venta','e.id_cuis','e.id_cufd','s.codigo_siat as id_sucursal_siat','s.id_sucursal as id_sucursal_sistemas',
        'c.id_users','cuis.dato as cuis','cuis.fecha_vigencia as fecha_vigencia_cuis','cufd.dato as cufd','cufd.fecha_vigencia as fecha_vigencia_cufd','cufd.codigoControl as codigo_control_cufd',
        'cufd.direccion as direccion_cufd'
    )
    ->leftJoin('siat__sucursals as s', 's.id', '=', 'e.id_siat_sucursal')
    ->leftJoin('caja__creacions as c', 'c.id', '=', 'e.id_caja')
    ->leftJoin('siat__cuis as cuis', 'cuis.id', '=', 'e.id_cuis')
    ->leftJoin('siat__cufd as cufd', 'cufd.id', '=', 'e.id_cufd')
    ->where('e.estado', 1)
    ->where('cuis.estado', 1)
    ->where('cufd.estado', 1)
    ->whereNotNull('e.id_caja')
    ->where('e.id_caja', $request->id_caja)//emisor
    ->where('c.id_sucursal', $request->id_sucursal)//sucursal de sistema
    ->where('c.tipo_caja', $request->tipo)
    ->first();
  
                        
                     //   $a=$query_2->password;
// Eliminar los dos primeros y los tres últimos caracteres
//$cadena_modificada = substr($a, 2, -3);
//$textoDesencriptado = Crypt::decrypt($cadena_modificada);
//query_2->password,path->query_2, query_2->name 
     $cod_exito=0;
$fechaHoy = Carbon::today(); // Fecha actual (YYYY-MM-DD)
$fechaFutura = Carbon::parse($query_2->vencimiento_token); // Fecha futura límite

$hoy = Carbon::now()->startOfDay(); // Fecha actual sin hora
if ($hoy->greaterThan($fechaFutura)) {
   // dd("Ya pasó la fecha $fechaFutura");
   return response()->json(['estado' => 10, 'consulta' => null,'query'=>null]); 
} else {
   // dd("Está en rango, aún no ha pasado la fecha $fechaFutura");
   // Convertir a Carbon

$fechaA = Carbon::parse($query_emisor->fecha_vigencia_cufd);
$fechaC = Carbon::parse($query_emisor->fecha_vigencia_cuis);
// Obtener la fecha actual en el mismo formato
$hoy = Carbon::now();

// Comparar fechas
if ($hoy->greaterThan($fechaC)) { 
    return response()->json(['estado' => 11, 'consulta' => null,'query'=>null]);
} else { 
    $cod_exito++;
}
// Comparar fechas
if ($hoy->greaterThan($fechaA)) {
    return response()->json(['estado' => 12, 'consulta' => null,'query'=>null]);
} else {
    $cod_exito++;
}

    if ($cod_exito>=2) {
        $datos = [
            'nit' => $query_1->nit,
            'nro_celular' => $query_1->nro_celular,    
            'emisor_razon_soc' =>$query_1->nom_empresa, 
            'cod_sis' => $query_2->cod_sis, 
            'name' => $query_2->name,
            'password' => $query_2->password,
            'path' => $query_2->path,
            'tipo_ambiente' => $query_2->tipo_ambiente,
            'tipo_certificado' => $query_2->tipo_certificado,
            'tipo_modalidad' => $query_2->tipo_modalidad,
            'token_delegado' => $query_2->token_delegado,  
            'moneda' => $query_1->simbolo,   
            'url_qr' => $query_2->url_QR,
            'tipo_factura'=>$query_2->tipo_factura,  
            ];
    
        return response()->json(['estado' => 1, 'consulta' => $datos,'query'=>$query_emisor]); 
    }else{
        return response()->json(['estado' => 13, 'consulta' => null,'query'=>null]);  
    }
}
//10= error de fecha de token, 11= error de fecha vencimiento cuis o no activo ,12=error de fecha vencimiento cufd o no activo
 
                break;

                case 2:
                    if (auth()->user()->id===1) {                 
                        $idsuc = 1;
                        } else {                
                            $idsuc = session('idsuc');
                        }
                  
                    $dosificaciones = DB::table('dos__dosificacion as dd')
                    ->select(
                        'dd.id',
                        'dd.nro_autorizacion',
                        'dd.dosificacion',
                        'dd.fecha_e',
                        'dd.n_ini_facturacion',
                        'dd.n_fin_facturacion',
                        'dd.n_act_facturacion',
                        'dd.nit',
                        DB::raw("DATEDIFF(dd.fecha_e, '$fechaHoy') as diferencia_dias")
                    )
                    ->where('dd.id_sucursal', $idsuc)
                    ->where('dd.estado', 1)
                    ->first();
        
                        if ( $dosificaciones) {
                            return response()->json(['estado' => 2, 'consulta' => $dosificaciones,'query'=>null]);
                   
                        }
                        else {
                            return response()->json(['estado' => "error", 'consulta' => null,'query'=>null]);
                        }
                 
                break;
                
                case 3:
                    ///---- recibo
                 return response()->json(['estado' => 3, 'consulta' => null,'query'=>null]); 
                break;

                default:
                return response()->json(['estado' => 0, 'consulta' => null,'query'=>null]); 
                break;
            }
    }
    
    }

    public function tieneApertura(Request $request){

                  //  dd($request->all());
                    $id_caja=$request->id_caja;
        $id_user=auth()->user()->id; 
        if ($id_user==1) {
            $idsuc = 1;
        } else {
            $idsuc = session('idsuc');
        }
    //$apertura = DB::table('caja__apertura_cierres')
    //->select('id')
    //->where('id_sucursal', '=',$idsuc)
    //->where('id_apertura_cierre', '=',0)
    //->get();
    //return $apertura;


   // $ultimoRegistro = DB::table('caja__apertura_cierres')
   // ->select('id','turno_caja', 'tipo_caja_c_a', 'total_caja', 'estado_caja', 'id_arqueo','id_apertura_cierre')
   // ->where('id_sucursal', $idsuc)
   // ->where('id_apertura_cierre', '=',0)
   // ->orderBy('id', 'desc')
   // ->first();
$tipo_caja= DB::table('adm__config_erp')
->where('id',1)->value('tipo_caja');



if($tipo_caja==null || $tipo_caja==0){
    return response()->json([
            'error' => 1,
            'datos'=>null,
            'tipo'=>null, 
            'usuario' => $id_user,
            'sucursal' => $idsuc,  
            'msn' => 'La configuracion de la caja no esta o esta con valor cero necesita configuracion',
        ]);
}
/* 
$id_caja = DB::table('caja__creacions')
          ->select('id','codigo','nombre_caja','monto_caja','moneda')
          ->whereRaw('FIND_IN_SET(?,id_users)',[$id_user])
    ->where('id_sucursal', $idsuc)
    ->where('tipo_caja', $tipo_caja)
    ->where('estado', 1)
    ->first();
$id_caja = $id_caja->id;
*/

  
//dd($idsuc." ".$id_caja." ".$id_user." ".$tipo_caja);

 
     $ultimoRegistro=DB::table('caja__apertura_cierres as cac')
            ->join('caja__arqueo as ca', 'cac.id_arqueo', '=', 'ca.id')
            ->join('users as u', 'u.id', '=', 'ca.id_usuario')
            ->select( 'cac.id','cac.turno_caja', 'cac.tipo_caja_c_a', 'cac.total_caja', 'cac.estado_caja','cac.id_arqueo','cac.id_cierre as id_apertura_cierre','cac.id_caja','cac.id_sucursal')
            ->where('cac.id_sucursal', $idsuc)
            ->where('cac.id_caja', $id_caja)   
            ->where('ca.id_usuario', $id_user)
            ->where('cac.tipo_caja_c_a', 0)
            ->where('cac.id_cierre', 0)
            ->where('cac.estado',1)
            ->where('cac.tipo_caja', $tipo_caja)
            ->orderBy('cac.created_at', 'desc')
            ->first();   

    if($ultimoRegistro==null){        
        return response()->json([
            'error' => 1,
            'datos'=>null,  
            'tipo'=>$tipo_caja,
            'usuario' => $id_user,
            'sucursal' => $idsuc,          
            'msn' => 'Debe aperturar una caja. Caja no existente',
        ]);
    }else{       
        if($ultimoRegistro->tipo_caja_c_a==9||$ultimoRegistro->id_apertura_cierre!=0){
             return response()->json([
            'error' => 1,
            'datos'=>null,  
            'tipo'=>$tipo_caja,   
            'usuario' => $id_user,
            'sucursal' => $idsuc,          
            'msn' => 'Debe aperturar una caja nivel. Duplicidad de caja o caja ya existente',
        ]);          
        }else{
            return response()->json([
            'error' => 0,
            'datos'=>$ultimoRegistro,  
            'tipo'=>$tipo_caja, 
            'usuario' => $id_user,
            'sucursal' => $idsuc,            
            'msn' => 'Carga correcta',
        ]);  
        }
          
}



    
 
 



    }


    public function tipo_caja_v2(){
         $id_user=auth()->user()->id; 
        if ($id_user==1) {
            $idsuc = 1;
        } else {
            $idsuc = session('idsuc');
        }

          $tipo_caja = DB::table('adm__config_erp')       
            ->where('id', 1)
            ->value('tipo_caja');
        if($tipo_caja==null||$tipo_caja==""){
            $tipo_caja=0;
        }
            
          $caja = DB::table('caja__creacions')
          ->select('id','codigo','nombre_caja','monto_caja','moneda')
          ->whereRaw('FIND_IN_SET(?,id_users)',[$id_user])
    ->where('id_sucursal', $idsuc)
    ->where('tipo_caja', $tipo_caja)
    ->where('estado', 1)
    ->get();
                    return $caja;
    }
    

    public function tipoPago(){
        $registros = DB::table('excel__emision')
    ->where('id_catalogo', 8)
    ->get();
        return $registros;
    }

    private function ofuscarTarjeta($numeroTarjeta) {
      
    
        // Asegurar que la tarjeta tiene al menos 8 dígitos
        if (strlen($numeroTarjeta) < 8) {
            return null;
        }
    
        // Obtener los primeros 4 y últimos 4 dígitos
        $primeros4 = substr($numeroTarjeta, 0, 4);
        $ultimos4 = substr($numeroTarjeta, -4);
    
        // Rellenar el medio con ceros
        $ceros = str_repeat('0', strlen($numeroTarjeta) - 8);
    
        return $primeros4 . $ceros . $ultimos4;
    }

    private function enviarFactura_siat($codigo_ambiente,$token_delegado,$codigoDocumentoSector,$codigoEmision,$codigoModalidad,$codigoPuntoVenta
    ,$codigoSistema,$codigoSucursal,$cufd,$cuis,$nit,$tipoFacturaDocumento,$archivo,$fechaEnvio,$hashArchivo,$cadena_url){
        


        
              
                        // Asignación de la URL y API key
                        $wsdl = $cadena_url; 
                        $apikeyValue = 'TokenApi ' .$token_delegado; // Concatenar correctamente el valor del API key
                    
                    // Crear el cuerpo del mensaje SOAP, sustituyendo los valores con los parámetros correspondientes        
                    $xmlData = <<<EOD
                    <soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:siat="https://siat.impuestos.gob.bo/">
                       <soapenv:Header/>
                       <soapenv:Body>
                          <siat:recepcionFactura>
                             <SolicitudServicioRecepcionFactura>
                                <codigoAmbiente>{$codigo_ambiente}</codigoAmbiente>
                                <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
                                <codigoEmision>{$codigoEmision}</codigoEmision>
                                <codigoModalidad>{$codigoModalidad}</codigoModalidad>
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
                             </SolicitudServicioRecepcionFactura>
                          </siat:recepcionFactura>
                       </soapenv:Body>
                    </soapenv:Envelope>
                    EOD;
                             
             
                        // Inicializar cURL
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
                    // Convertir la respuesta en un objeto SimpleXMLElement
                //    $xml = simplexml_load_string($response);                    
                    $respuesta=$response;

                    return $respuesta;



    }
 
    private function  insertarVenta($cliente_id,$total_venta,$efectivo_venta,$cambio_venta,$descuento_venta,$total_sin_des,$dato_tipo,$codigo_tienda_almacen_0
    ,$id_lista_v2,$numero_referencia,$num_documento,$nom_a_facturar,$estado_dosificacion_facctura,$id_apertura_cierre,$tipo_venta,
    $monto_vale,$monto_apagar,$moneda,$arrayDescuentoOperacion,$arrayDesatlleVenta,$numeroTarjeta,$cadenaOtros,$tipoBanco,$id_cufd,$id_cuis
    ,$cuf,$id_credenciales,$sucursal_siat,$punto_venta,$direccion,$municipio, $numFactura, $fechaEmision, $xml, $id_leyenda, $codigoRecepcion,$codigoEstado,$codigoDescripcion,$contigencia,$sector_venta,$fartura_zip,$tipoEmision,$modalidad,$docFactura,$tipo_ambiente,$enviado_2,$hashArchivo, $archivo,
    $version,$subTotalNeto,$totalPrecioNeto,$iva,$montoaPagar,$montoTotalMoneda){
    try {
     DB::beginTransaction();
        $user_1 = auth()->user()->id;
        $nomsucursal="";
        $iduserrolesuc = "";
        $idsuc = "";
        $name_user = ""; 
     
        
         $nomsucursal= session('nomsucursal');
         $iduserrolesuc = session('iduserrolesuc');
         $idsuc = session('idsuc');
         $id_user2 = session('id_user2'); 
        

        $ultimoComprobante = DB::table('ven__recibos')
    ->orderBy('contador', 'desc')
    ->value('contador');
    if (is_null($ultimoComprobante)) {
        // La tabla está vacía, iniciar con 1    
        $contador_2 = 1;
    } else {
        // Incrementar el último número de comprobante
        $contador_2 = $ultimoComprobante + 1;
    }
    
    $currentDateTime = Carbon::now();
    $year = strval($currentDateTime->year); 
$contadorCadena=strval($contador_2);
$controlador_2_1=$year.$contadorCadena;

////tabla recibo
$data_recibo = [
    'id_sucursal' => $idsuc,
    'id_cliente' => (int)$cliente_id,
    'id_usuario'=>$id_user2,
    'nro_comprobante_venta' => $controlador_2_1,
    'total_venta' => $total_venta,
    'efectivo_venta' => $efectivo_venta, 
    'cambio_venta' => $cambio_venta,       
    'descuento_venta' => $descuento_venta,
    'created_at' => $currentDateTime,
    'updated_at' => $currentDateTime,
    'total_sin_des' => $total_sin_des,
    'tipo_venta_reci_fac' => $dato_tipo,
    'contador'=> $contador_2,
    'cod'=> $codigo_tienda_almacen_0,
    'id_lista'=>$id_lista_v2,
    'nro_ref'=>$numero_referencia,
    'nro_doc'=> $num_documento,
    'razon_social'=>$nom_a_facturar,
    'dosificacion_o_electronica'=>3,
    'id_apertura'=>$id_apertura_cierre,
    'tipo_venta'=>$tipo_venta,
    'monto_vale'=>$monto_vale,
    'monto_apagar'=>$monto_apagar,
    'moneda'=>$moneda,
    'subTotalNeto'=>$subTotalNeto,
    'totalPrecioNeto'=>$totalPrecioNeto,
    'iva'=>$iva,
    'montoaPagar'=>$montoaPagar,
    'montoTotalMoneda'=>$montoTotalMoneda
    
   ];     
   $id_recibo = DB::table('ven__recibos')->insertGetId($data_recibo);
           
   /////// detalle_descuento
   $descuento_final_2=0;
   $bloque_descuento = $arrayDescuentoOperacion;
   foreach ($bloque_descuento as $item) {
    $id_tabla = $item['id_tabla'];
    $id_descuento = $item['id_descuento'];
    $cantidad_descuento = $item['cantidad_descuento'];
    $tipo_num_des =$item['id_contador'];
    $tipo_2=$item['tipo'];
    $data_descuento = [
        'id_venta' => $id_recibo,
        'id_tabla' => $id_tabla,  
        'id_descuento' => $id_descuento,
        'cantidad_descuento' => $cantidad_descuento, 
        'id_detalle_descuento'=> $tipo_num_des,
        'tipo' => $tipo_2      
       ];    
       DB::table('ven__detalle_descuentos')->insert($data_descuento);
       if($tipo_2==2&&$tipo_num_des==0){
        $descuento_final_2=$descuento_final_2+$cantidad_descuento;
       }      
   }

    /////// detalle_venta
        //$es_lista si es lita esta por default 0 pero si es lista es 1
        $bloque_venta_detalle=$arrayDesatlleVenta;
        foreach ($bloque_venta_detalle as $item) {
            $id_contador=$item['id_contador'];
            $es_lista=$item['es_lista'];
            $id_ges_pre=$item['id_ges_pre'];
            $id_ingreso=$item['id_ingreso'];
            $id_producto=$item['id_producto'];
            $id_linea=$item['id_linea'];
            $precio_venta=$item['precio_venta'];
            $cantidad_venta=$item['cantidad_venta'];
            $codigo_tienda_almacen=$item['codigo_tienda_almacen'];
            $descuento=$item['descuento'];
            $envase=$item['envase'];
            $data_det_venta = [
                 'id_venta' => $id_recibo, 
                'id_detalle_descuento'=>$id_contador,                        
                'es_lista' => $es_lista,
                'id_ges_pre' => $id_ges_pre,
                'id_ingreso' => $id_ingreso, 
                'id_producto' => $id_producto,       
                'id_linea' => $id_linea,    
                'precio_venta' => $precio_venta,
                'cantidad_venta' => $cantidad_venta,
                'codigo_tienda_almacen'=>$codigo_tienda_almacen,
                 'descuento'=>$descuento,
                 'envase'=>$envase
               ];  
            DB::table('ven__detalle_ventas')->insert($data_det_venta);
            // Si todo sale bien, confirmar la transacción
           $update = Tda_ingresoProducto2::find($id_ingreso);
           $cantidad_v3=$update->stock_ingreso;
           $update->stock_ingreso = $cantidad_v3-$cantidad_venta;
           $update->save();  
            }
           
            $validador_1="";
        $valor_2=0;
     
     
        switch ($tipo_venta) {
            case 2:
            $validador_1="QR";
        
            $valor_2=1;
                break;
            case 3:
            $validador_1="TRJ";      
          
            if($numeroTarjeta==null || $numeroTarjeta==''){
                $numeroTarjeta=$numeroTarjeta;  
            } else{ 
                $numeroTarjeta = $this->ofuscarTarjeta($numeroTarjeta); 
            } 
            $valor_2=1;
                break;
            case 0:
                $validador_1="ERROR";
                $numeroTarjeta=0;
                break;    
            default:
                $validador_1="ERROR";
                $numeroTarjeta=0;
                break;
        }   
              
        if($valor_2==1){
            $data_transaccion = [
                'id_venta'=>$id_recibo,
                'tipo' => $validador_1,          
                'num_tar_o_boleto' => $numeroTarjeta,
                'mas_datos' => $cadenaOtros,  
                'id_banco' => $tipoBanco           
               ];  
            DB::table('ven__trasferencias')->insert($data_transaccion);
        }   

          
///////////////////////////insercion a latabla factura siat//////////////////////////////
if ($contigencia==0) {
   if ($xml instanceof \SimpleXMLElement) {
        $xml = $xml->asXML();
    }
} 

   

$data_siat = [
    'id_venta'=>$id_recibo,
    'id_cufd' => $id_cufd,          
    'id_cuis' => $id_cuis,
    'cuf' => $cuf,  
    'id_credenciales' => $id_credenciales,
    'sucursal_siat'=>$sucursal_siat,
    'punto_venta' => $punto_venta,          
    'direccion' => $direccion,
    'municipio' => $municipio,   
    'numFactura' => $numFactura,
    'fechaEmision' => $fechaEmision,
    'xml' => (string) $xml,
    'id_leyenda' => $id_leyenda, 
    'codRecepcion' => $codigoRecepcion,
    'codDescripcion' => $codigoDescripcion,
    'codEstado' => $codigoEstado,
    'codSector' => $sector_venta,
    'zip_factura' => $fartura_zip,
    'tipo_emision' => $tipoEmision,
    'modalidad' => $modalidad,
    'tipoFacturaDoc' => $docFactura,
    'ambiente'   => $tipo_ambiente,
    'enviado' => $enviado_2,
    'hashArchivo_siat' => $hashArchivo, 
    'archivo_siat' => $archivo,
    'tipo_version_facturacion' => $version
   ];  
     
  DB::table('ven__factura_siat')->insert($data_siat);

    DB::commit();
     return response()->json(['data_1' => 0, 'descuento_final_2' => $descuento_final_2]);
           

    } catch (\Throwable $th) {
        DB::rollBack();   
        return $th->getMessage();
        return response()->json(['data_1' => 0, 'descuento_final_2' => $descuento_final_2]);   
        
    }   
   
  }   
  
  


}
