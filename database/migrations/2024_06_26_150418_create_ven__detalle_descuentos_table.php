<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ven__detalle_descuentos', function (Blueprint $table) {
      
            $table->bigInteger('id_venta');
            $table->mediumInteger('id_tabla');
            $table->mediumInteger('id_descuento');            
            $table->decimal('cantidad_descuento', 11, 2);  
            $table->integer('id_detalle_descuento');
            $table->tinyInteger('tipo')->comment('verifica sie s decuento norma =1 o descuento final =2');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ven__detalle_descuentos');
    }
};
