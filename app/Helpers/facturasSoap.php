<?php

namespace App\Helpers;

use Exception;

class facturasSoap
{
    public static function factura_computacion_v3($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion)
    {
      $detalles = ''; // Aquí se guardarán todos los detalles
      $subTotalNeto=0;
//$subTotal = (cantidad × precioNetoUnitario) − montoDescuento	 
//subTotalNeto = Σ(subTotal)	 


foreach ($arrayProRecibo as $item) {
    // Convertir cantidad a entero
    $cantidad_array = intval($item['cant']);
    
    // Convertir precios a float
    $precioUnitario = (float)$item['p_u'];
    $montoDescuento = (float)$item['descuento'];
 
    // Calcular subtotal y luego formatear
    $subTotalCalculado = ($cantidad_array * $precioUnitario) - $montoDescuento;
    $subTotal = number_format($subTotalCalculado, 2, '.', '');
    $subTotalNeto = $subTotalNeto + $subTotal;
    $detalles .= '<detalle>
    <actividadEconomica>' . $item['codigoActividad'] . '</actividadEconomica>
    <codigoProductoSin>' . $item['codigoProducto'] . '</codigoProductoSin>
    <codigoProducto>' . $item['cod_pro'] . '</codigoProducto>
    <descripcion>' . $item['descrip'] . '</descripcion>
    <cantidad>' . $item['cant'] . '</cantidad>
    <unidadMedida>' . $item['id_unidad_me'] . '</unidadMedida>
    <precioNetoUnitario>' . $precioUnitario . '</precioNetoUnitario>
    <montoDescuento>' . $montoDescuento . '</montoDescuento>
    <subTotal>' . $subTotal . '</subTotal>
    <numeroSerie>0</numeroSerie>
    <numeroImei>0</numeroImei>       
</detalle>';
}

$totalPrecioNeto = round($subTotalNeto - $montoGiftCard - $descuentoAdicional, 2);
$iva = round($totalPrecioNeto * 0.13, 2);
$montoaPagar = round($totalPrecioNeto + $iva, 2);
$montoTotalMoneda = round($montoaPagar / $tipoCambio, 2);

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
        <subTotalNeto>{$subTotalNeto}</subTotalNeto>
        <totalPrecioNeto>{$totalPrecioNeto}</totalPrecioNeto>
        <iva>{$iva}</iva>
        <montoaPagar>{$montoaPagar}</montoaPagar>
        <codigoMoneda>{$codigoMoneda}</codigoMoneda>
        <tipoCambio>{$tipoCambio}</tipoCambio>
        <montoTotalMoneda>{$montoTotalMoneda}</montoTotalMoneda>
        <montoGiftCard>{$montoGiftCard}</montoGiftCard>      
        <descuentoAdicional>{$descuentoAdicional}</descuentoAdicional>
        {$codigoExcepcion}           
        <leyenda>{$leyenda}</leyenda>
        <usuario>{$usuario}</usuario>
        <codigoInterno>C</codigoInterno>
        <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
    </cabecera>
    {$detalles}
 </facturaComputarizadaCompraVenta>
EOD;
return response()->json([         
                    'factura' => $factura,
                    'subTotalNeto' => $subTotalNeto,
                    'totalPrecioNeto' => $totalPrecioNeto,   
                    'iva' => $iva,
                    'montoaPagar' => $montoaPagar,
                    'montoTotalMoneda' => $montoTotalMoneda
                 ]); 
    }



 public static function factura_electronica_v3($nitEmisor,$razonSocialEmisor,$municipio,$telefono,$numeroFactura,$cuf,$cufd,$codigoSucursal,$direccion,$codigoPuntoVenta,$fechaEmision,$nombreRazonSocial,$codigoTipoDocumentoIdentidad,$numeroDocumento,$complemento,$codigoCliente,$codigoMetodoPago,$numeroTarjeta,$montoTotal,$montoTotalSujetoIva,$codigoMoneda,$tipoCambio,$montoTotalMoneda,$leyenda,$usuario,$codigoDocumentoSector,$arrayProRecibo,$montoGiftCard,$descuentoAdicional,$codigoExcepcion,$tipo_pago_ejemplo)
    {
        $detalles = ''; // Aquí se guardarán todos los detalles
  $subTotalNeto=0.00;
foreach ($arrayProRecibo as $item) {
    // Convertir cantidad a entero
    $cantidad_array = intval($item['cant']);
    
    // Convertir precios a float
    $precioUnitario = (float)$item['p_u'];
    $montoDescuento = (float)$item['descuento'];
 
    // Calcular subtotal y luego formatear
    $subTotalCalculado = ($cantidad_array * $precioUnitario) - $montoDescuento;
    $subTotal = number_format($subTotalCalculado, 2, '.', '');
    $subTotalNeto = $subTotalNeto + $subTotal;
    $detalles .= '<detalle>
    <actividadEconomica>' . $item['codigoActividad'] . '</actividadEconomica>
    <codigoProductoSin>' . $item['codigoProducto'] . '</codigoProductoSin>
    <codigoProducto>' . $item['cod_pro'] . '</codigoProducto>
    <descripcion>' . $item['descrip'] . '</descripcion>
    <cantidad>' . $item['cant'] . '</cantidad>
    <unidadMedida>' . $item['id_unidad_me'] . '</unidadMedida>
    <precioNetoUnitario>' . $precioUnitario . '</precioNetoUnitario>
    <montoDescuento>' . $montoDescuento . '</montoDescuento>
    <subTotal>' . $subTotal . '</subTotal>
    <numeroSerie>0</numeroSerie>
    <numeroImei>0</numeroImei>       
</detalle>';

}

$totalPrecioNeto = round($subTotalNeto - $montoGiftCard - $descuentoAdicional, 2);
$iva = round($totalPrecioNeto * 0.13, 2);
$montoaPagar = round($totalPrecioNeto + $iva, 2);
$montoTotalMoneda = round($montoaPagar / $tipoCambio, 2);

//27  Y 35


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
        <subTotalNeto>{$subTotalNeto}</subTotalNeto>
        <totalPrecioNeto>{$totalPrecioNeto}</totalPrecioNeto>
        <iva>{$iva}</iva>
        <montoaPagar>{$montoaPagar}</montoaPagar>
        <codigoMoneda>{$codigoMoneda}</codigoMoneda>
        <tipoCambio>{$tipoCambio}</tipoCambio>
       <montoTotalMoneda>{$montoTotalMoneda}</montoTotalMoneda>
        <montoGiftCard>{$montoGiftCard}</montoGiftCard>      
        <descuentoAdicional>{$descuentoAdicional}</descuentoAdicional>
        {$codigoExcepcion}      
        <leyenda>{$leyenda}</leyenda>
        <usuario>{$usuario}</usuario>
        <codigoInterno>C</codigoInterno>
        <codigoDocumentoSector>{$codigoDocumentoSector}</codigoDocumentoSector>
    </cabecera>
    {$detalles}
 </facturaElectronicaCompraVenta>
EOD;
 return response()->json([         
                    'factura' => $factura,
                    'subTotalNeto' => $subTotalNeto,
                    'totalPrecioNeto' => $totalPrecioNeto,   
                    'iva' => $iva,
                    'montoaPagar' => $montoaPagar,
                    'montoTotalMoneda' => $montoTotalMoneda
                 ]); 

         
    }


}