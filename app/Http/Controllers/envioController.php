<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;


class envioController extends Controller
{
    public function enviarFacturaCorreo(Request $request)
{

    $request->validate([
        'pdf' => 'required|file|mimes:pdf|max:10240',
        'email' => 'required|email',
        'numero_factura' => 'required',
         'xml' => 'required|file|max:10240',
    ]);

    try {

   
            // Obtener PDF
            $pdf = file_get_contents(
                $request->file('pdf')->getRealPath()
            );

            // Obtener XML
            $xml = file_get_contents(
                $request->file('xml')->getRealPath()
            );

        $numeroFactura = $request->numero_factura;

        // Enviar correo con PDF adjunto
        Mail::raw(
            'Estimado cliente, adjuntamos su factura electrónica.',
            function ($message) use ($request, $pdf, $numeroFactura,$xml) {

                $message->to($request->email)
                    ->subject('Factura electrónica N.º ' . $numeroFactura)
                    ->attachData(
                        $pdf,
                        'Factura-' . $numeroFactura . '.pdf',
                        [
                            'mime' => 'application/pdf'
                        ],                        
                    )
                     // Adjuntar XML
                        ->attachData(
                            $xml,
                            'Factura-' . $numeroFactura . '.xml',
                            [
                                'mime' => 'application/xml'
                            ]
                        );

            }
        );

        return response()->json([
            'error' => false,
            'mensaje' => 'Factura enviada correctamente'
        ]);

    } catch (\Exception $e) {

        return response()->json([
            'error' => true,
            'mensaje' => 'Error al enviar factura: ' . $e->getMessage()
        ], 500);

    }
}
}
