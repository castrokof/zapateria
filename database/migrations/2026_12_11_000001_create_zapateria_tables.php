<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('telefono', 30)->index();
            $table->string('documento', 30)->nullable();
            $table->string('direccion')->nullable();
            $table->string('ciudad')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('ordenes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero')->unique();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha_recibido');
            $table->date('fecha_entrega')->index();
            $table->time('hora_entrega')->nullable();
            $table->string('estado', 20)->default('recibido')->index();
            $table->unsignedBigInteger('total')->default(0);
            $table->text('notas')->nullable();
            $table->string('token', 40)->unique();
            $table->timestamp('entregado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orden_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->unsignedInteger('cantidad')->default(1);
            $table->string('descripcion');
            $table->unsignedBigInteger('precio')->default(0);
            $table->unsignedBigInteger('valor')->default(0);
            $table->timestamps();
        });

        Schema::create('abonos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('valor');
            $table->string('metodo', 20)->default('efectivo');
            $table->dateTime('fecha')->index();
            $table->string('nota')->nullable();
            $table->timestamps();
        });

        Schema::create('ajustes', function (Blueprint $table) {
            $table->string('clave')->primary();
            $table->text('valor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes');
        Schema::dropIfExists('abonos');
        Schema::dropIfExists('orden_items');
        Schema::dropIfExists('ordenes');
        Schema::dropIfExists('clientes');
    }
};
