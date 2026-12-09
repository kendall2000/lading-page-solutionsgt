<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sistemas', function (Blueprint $table) {
            $table->boolean('demo_publico')->default(false)->after('url_demo');
        });

        $ahora = now();
        DB::table('plantillas_correo')->insertOrIgnore([
            'codigo' => 'demo_inmediato',
            'nombre' => 'Acceso demo inmediato',
            'del_sistema' => true,
            'is_active' => true,
            'descripcion' => 'Se envía automáticamente al visitante cuando solicita ver las credenciales de prueba de un sistema.',
            'asunto' => 'Tu acceso demo a {{ sistema_nombre }}',
            'contenido' => '<h2 style="margin:0 0 12px;">Hola, {{ nombre }}</h2>'
                .'<p>Aquí tienes los datos de acceso de prueba para explorar <strong>{{ sistema_nombre }}</strong>:</p>'
                .'<div style="background:#f5f7fa;border-radius:8px;padding:16px;font-family:monospace;font-size:14px;white-space:pre-line;margin:16px 0;">{{ credenciales }}</div>'
                .'<p style="text-align:center;margin:28px 0;"><a href="{{ url_demo }}" style="background:{{ color }};color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;font-weight:bold;">Ir al sistema demo</a></p>'
                .'<p>Si quieres una demostración guiada o tienes dudas, responde a este correo o escríbenos por WhatsApp.</p>',
            'variables' => json_encode(['nombre', 'sistema_nombre', 'url_demo', 'credenciales', 'sistema', 'color']),
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    public function down(): void
    {
        DB::table('plantillas_correo')->where('codigo', 'demo_inmediato')->delete();

        Schema::table('sistemas', function (Blueprint $table) {
            $table->dropColumn('demo_publico');
        });
    }
};
