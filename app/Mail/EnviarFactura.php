<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnviarFactura extends Mailable
{
    use Queueable, SerializesModels;

public $pdfPath;
    public $xmlPath;
    public $numeroFactura;

    public function __construct($pdfPath, $xmlPath, $numeroFactura)
    {
           $this->pdfPath = $pdfPath;
        $this->xmlPath = $xmlPath;
        $this->numeroFactura = $numeroFactura;
    }

     public function build()
    {
      return $this->subject(
            'Envío de factura electrónica N.º '.$this->numeroFactura
        )
        ->html('
            <h3>Estimado cliente</h3>
            <p>Adjuntamos su factura electrónica.</p>
            <p>Puede descargar los siguientes documentos:</p>
            <ul>
                <li>Representación gráfica PDF</li>
                <li>Documento fiscal digital XML</li>
            </ul>
            <p>Gracias por su preferencia.</p>
        ')
        ->attach($this->pdfPath, [
            'as' => 'Factura-'.$this->numeroFactura.'.pdf',
            'mime' => 'application/pdf',
        ])
        ->attach($this->xmlPath, [
            'as' => 'Factura-'.$this->numeroFactura.'.xml',
            'mime' => 'application/xml',
        ]);
    }
}