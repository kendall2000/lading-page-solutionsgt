<?php

namespace Tests\Feature;

use App\Mail\CorreoPlantilla;
use App\Models\ConfiguracionCorreo;
use App\Models\MensajeContacto;
use App\Models\Sistema;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_el_catalogo_muestra_todos_los_sistemas_y_categorias(): void
    {
        $this->assertSame(14, Sistema::query()->count());

        $this->get('/software')->assertOk()
            ->assertSee(['Nexus ERP', 'Chatea con tu Empresa (IA)', 'Sistema para Salones de Belleza', 'Sistema para Boutiques',
                'Sistema para Ferreterías', 'Sistema para Condominios', 'Sistema Escolar', 'Sistema de Protección Civil',
                'Sistema de Transporte (Buses)', 'Sitio Web para tu Empresa'])
            ->assertSee(['Gestión empresarial', 'Educación', 'Transporte', 'Próximamente']);

        $this->get('/servicios')->assertSee('Integración con SAP Business One')->assertSee('INFILE');
        $this->get('/sistemas/sistema-de-transporte-urban')->assertOk()->assertSee('FEL con INFILE y otros certificadores SAT');
    }

    public function test_el_seeder_no_duplica_ni_pisa_lo_editado(): void
    {
        Sistema::query()->where('slug', 'nexus-erp')->update(['resumen' => 'Editado a mano']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(14, Sistema::query()->count());
        $this->assertSame('Editado a mano', Sistema::query()->where('slug', 'nexus-erp')->value('resumen'));
    }

    public function test_un_sistema_proximamente_no_ofrece_demo_ni_prueba_y_registra_el_aviso(): void
    {
        $escolar = Sistema::query()->where('slug', 'sistema-escolar')->firstOrFail();
        $escolar->update(['acepta_demo' => true, 'acepta_prueba' => true]);

        $this->get('/sistemas/sistema-escolar')->assertOk()
            ->assertSee('Estamos terminando este sistema')
            ->assertDontSee('Una demostración')
            ->assertDontSee('días gratis');

        // Aunque alguien fuerce «prueba», queda como aviso (contacto).
        $this->from('/sistemas/sistema-escolar')->post('/contacto', $this->antispam() + [
            'tipo' => 'prueba', 'nombre' => 'Colegio San José', 'correo' => 'direccion@colegio.edu.gt', 'sistema_id' => $escolar->id, 'ancla' => 'solicitar',
        ])->assertSessionHasNoErrors();

        $m = MensajeContacto::query()->firstOrFail();
        $this->assertSame('contacto', $m->tipo);
        $this->assertSame('Avísenme cuando Sistema Escolar esté disponible.', $m->mensaje);
    }

    public function test_marcar_proximamente_desde_el_panel(): void
    {
        $admin = User::query()->firstOrFail();
        $sistema = Sistema::query()->where('slug', 'nexus-erp')->firstOrFail();

        $this->actingAs($admin)->put("/admin/sistemas/{$sistema->id}", [
            'nombre' => $sistema->nombre, 'slug' => $sistema->slug, 'resumen' => $sistema->resumen, 'modalidad' => 'premium',
            'acepta_demo' => '1', 'proximamente' => '1', 'visible' => '1',
        ])->assertSessionHasNoErrors();

        $sistema->refresh();
        $this->assertTrue($sistema->proximamente);
        $this->assertFalse($sistema->ofreceDemo());
    }

    public function test_admin_puede_configurar_url_tienda_usuarios_demo_y_imagenes_de_tienda(): void
    {
        $admin = User::query()->firstOrFail();
        $sistema = Sistema::query()->where('slug', 'nexus-erp')->firstOrFail();

        $this->actingAs($admin)->put("/admin/sistemas/{$sistema->id}", [
            'nombre' => $sistema->nombre, 'slug' => $sistema->slug, 'resumen' => $sistema->resumen, 'modalidad' => 'premium',
            'url_demo' => 'https://demo.ejemplo.com', 'url_tienda' => 'https://tienda.ejemplo.com', 'demo_publico' => '1', 'visible' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post("/admin/sistemas/{$sistema->id}/usuarios-demo", [
            'rol' => 'Administrador', 'usuario' => 'admin@demo.gt', 'clave' => 'Demo2026!', 'descripcion' => 'Acceso completo', 'visible' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post("/admin/sistemas/{$sistema->id}/usuarios-demo", [
            'rol' => 'Oculto', 'usuario' => 'oculto@demo.gt', 'clave' => 'Secreto123', 'visible' => '1',
        ])->assertSessionHasNoErrors();

        $oculto = $sistema->usuariosDemo()->where('rol', 'Oculto')->firstOrFail();
        $this->actingAs($admin)->put("/admin/sistemas/{$sistema->id}/usuarios-demo/{$oculto->id}", [
            'rol' => 'Oculto', 'usuario' => 'oculto@demo.gt', 'clave' => 'Secreto123', 'orden' => 2,
        ])->assertSessionHasNoErrors();

        $sistema->imagenes()->create(['tipo' => 'sistema', 'ruta' => 'sistemas/panel.png', 'titulo' => 'Panel principal', 'orden' => 1]);
        $sistema->imagenes()->create(['tipo' => 'tienda', 'ruta' => 'sistemas/tienda.png', 'titulo' => 'Catálogo tienda', 'orden' => 1]);

        $this->get('/sistemas/nexus-erp')->assertOk()
            ->assertSee('https://tienda.ejemplo.com')
            ->assertSee('Ver tienda en línea')
            ->assertSee(['Usuarios de prueba', 'Administrador', 'admin@demo.gt', 'Demo2026!', 'Acceso completo'])
            ->assertDontSee(['oculto@demo.gt', 'Secreto123'])
            ->assertSee(['Así se ve por dentro', 'Panel principal'])
            ->assertSee(['Así se ve la tienda en línea', 'Catálogo tienda']);

        $this->actingAs($admin)->delete("/admin/sistemas/{$sistema->id}/usuarios-demo/{$oculto->id}")
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sistema_usuarios_demo', ['id' => $oculto->id]);
    }

    public function test_demo_protegido_valida_correo_y_whatsapp_reales_y_envia_credenciales_por_correo(): void
    {
        Mail::fake();
        ConfiguracionCorreo::actual()->update(['is_active' => true, 'mailer' => 'smtp', 'host' => 'smtp.test', 'from_address' => 'no-reply@solutionsgt.test']);

        $sistema = Sistema::query()->where('slug', 'nexus-erp')->firstOrFail();
        $sistema->update(['demo_publico' => false, 'url_demo' => 'https://demo.ejemplo.com']);
        $sistema->usuariosDemo()->create([
            'rol' => 'Administrador', 'usuario' => 'admin@demo.gt', 'clave' => 'Demo2026!', 'visible' => true, 'orden' => 1,
        ]);

        // Sin demo_publico, no muestra usuario ni contraseña en el HTML público.
        $this->get('/sistemas/nexus-erp')->assertOk()
            ->assertSee(['Recibe los accesos en tu correo al instante', 'Administrador'])
            ->assertDontSee(['admin@demo.gt', 'Demo2026!']);

        // Rechaza teléfono ficticio y correo temporal.
        $this->post('/sistemas/nexus-erp/demo-acceso', [
            'nombre' => 'Juan Pérez', 'telefono' => '12345678', 'correo' => 'prueba@mailinator.com',
        ])->assertSessionHasErrors(['telefono', 'correo']);

        $this->post('/sistemas/nexus-erp/demo-acceso', [
            'nombre' => 'Juan Pérez', 'telefono' => '00000000', 'correo' => 'prueba@yopmail.com',
        ])->assertSessionHasErrors(['telefono', 'correo']);

        // Con datos reales (Guatemala +502), guarda el prospecto con prefijo internacional y envía el correo.
        $this->post('/sistemas/nexus-erp/demo-acceso', [
            'nombre' => 'María López', 'empresa' => 'Comercial GT', 'codigo_pais' => '502', 'telefono' => '5512 3456', 'correo' => 'maria@gmail.com',
        ])->assertSessionHasNoErrors()->assertSessionHas('demo_enviado', 'maria@gmail.com');

        $this->assertDatabaseHas('mensajes_contacto', [
            'tipo' => 'demo', 'sistema_id' => $sistema->id, 'correo' => 'maria@gmail.com', 'telefono' => '+502 55123456', 'estado' => 'atendido',
        ]);

        // También acepta otros países (ej. México +52).
        $this->post('/sistemas/nexus-erp/demo-acceso', [
            'nombre' => 'Carlos Ruiz', 'codigo_pais' => '52', 'telefono' => '55 4321 9876', 'correo' => 'carlos@gmail.com',
        ])->assertSessionHasNoErrors()->assertSessionHas('demo_enviado', 'carlos@gmail.com');

        $this->assertDatabaseHas('mensajes_contacto', [
            'tipo' => 'demo', 'sistema_id' => $sistema->id, 'correo' => 'carlos@gmail.com', 'telefono' => '+52 5543219876',
        ]);

        Mail::assertSent(CorreoPlantilla::class, function (CorreoPlantilla $mail) {
            $mail->assertSeeInHtml('admin@demo.gt');
            $mail->assertSeeInHtml('Demo2026!');

            return $mail->hasTo('maria@gmail.com');
        });
    }
}
