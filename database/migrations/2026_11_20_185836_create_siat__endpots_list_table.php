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
        Schema::create('siat__endpots_list', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('indicador');
            $table->string('servico',255);
            $table->string('ruta',255);
            $table->tinyInteger('version');
            $table->tinyInteger('tipo');
      
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('siat__endpots_list');
    }
};
