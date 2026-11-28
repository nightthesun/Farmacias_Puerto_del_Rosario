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
        Schema::create('ven__detalle_ventas', function (Blueprint $table) {
         
            $table->bigInteger('id_venta');
            $table->integer('id_detalle_descuento')->default(0);
            $table->integer('es_lista')->default(0)->comment('0 es para lista por defecto 1 es para lista');
            $table->integer('id_ges_pre');            
            $table->integer('id_ingreso');
            $table->integer('id_producto');
            $table->integer('id_linea');
            $table->decimal('precio_venta', 11, 2);
            $table->integer('cantidad_venta');
            $table->string('codigo_tienda_almacen',25)->nullable();    
            $table->decimal('descuento', 11, 2);
            $table->string('envase')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ven__detalle_ventas');
    }
};
