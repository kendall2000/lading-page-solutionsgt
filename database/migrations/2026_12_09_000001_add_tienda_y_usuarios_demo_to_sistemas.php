<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sistemas', function (Blueprint $table) {
            $table->string('url_tienda')->nullable()->after('url_demo');
        });

        Schema::table('sistema_imagenes', function (Blueprint $table) {
            $table->string('tipo', 20)->default('sistema')->after('sistema_id');
            $table->index(['sistema_id', 'tipo']);
        });

        Schema::create('sistema_usuarios_demo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sistema_id')->constrained('sistemas')->cascadeOnDelete();
            $table->string('rol', 80);
            $table->string('usuario', 120);
            $table->string('clave', 120);
            $table->string('descripcion', 200)->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('visible')->default(true);
            $table->timestamps();

            $table->index(['sistema_id', 'visible', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sistema_usuarios_demo');

        Schema::table('sistema_imagenes', function (Blueprint $table) {
            $table->dropIndex(['sistema_id', 'tipo']);
            $table->dropColumn('tipo');
        });

        Schema::table('sistemas', function (Blueprint $table) {
            $table->dropColumn('url_tienda');
        });
    }
};
