<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaSistema;
use App\Models\Sistema;
use App\Models\SistemaImagen;
use App\Models\SistemaUsuarioDemo;
use App\Support\Imagenes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** Los sistemas que se muestran en el sitio, con sus capturas. */
class SistemaController extends Controller
{
    public function index(): View
    {
        return view('admin.sistemas.index', [
            'sistemas' => Sistema::query()->with('categoria')->withCount(['imagenes', 'clientes', 'manuales'])->orderBy('orden')->orderBy('nombre')->get(),
            'categorias' => CategoriaSistema::query()->withCount('sistemas')->orderBy('orden')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.sistemas.form', [
            'sistema' => new Sistema([
                'visible' => true, 'icono' => 'fa-solid fa-laptop-code', 'orden' => Sistema::query()->max('orden') + 1,
                'modalidad' => 'premium', 'acepta_demo' => true, 'dias_prueba' => 15,
            ]),
            'categorias' => $this->categorias(),
        ]);
    }

    private function categorias()
    {
        return CategoriaSistema::query()->orderBy('orden')->orderBy('nombre')->pluck('nombre', 'id');
    }

    public function store(Request $request): RedirectResponse
    {
        $sistema = Sistema::query()->create($this->validar($request));
        Imagenes::guardarCampos($request, $sistema, ['imagen', 'imagen_oscura'], 'sistemas');

        return redirect()->route('admin.sistemas.edit', $sistema)->with('status', 'Sistema creado. Ahora puedes agregar capturas de pantalla.');
    }

    public function edit(Sistema $sistema): View
    {
        return view('admin.sistemas.form', [
            'sistema' => $sistema->load(['imagenes', 'usuariosDemo']),
            'categorias' => $this->categorias(),
        ]);
    }

    public function update(Request $request, Sistema $sistema): RedirectResponse
    {
        $sistema->update($this->validar($request, $sistema));
        Imagenes::guardarCampos($request, $sistema, ['imagen', 'imagen_oscura'], 'sistemas');

        return back()->with('status', 'Sistema guardado.');
    }

    public function destroy(Sistema $sistema): RedirectResponse
    {
        $rutas = $sistema->imagenes->pluck('ruta')->push($sistema->imagen, $sistema->imagen_oscura);
        $sistema->delete();
        $rutas->each(fn ($r) => Imagenes::borrar($r));

        return redirect()->route('admin.sistemas.index')->with('status', 'Sistema eliminado.');
    }

    /** Agrega una o varias capturas a la galería del sistema o de su tienda en línea. */
    public function subirImagenes(Request $request, Sistema $sistema): RedirectResponse
    {
        $datos = $request->validate([
            'tipo' => ['nullable', Rule::in(array_keys(SistemaImagen::TIPOS))],
            'capturas' => ['required', 'array', 'max:12'],
            'capturas.*' => ['file', 'max:4096', 'mimes:png,jpg,jpeg,webp'],
        ], ['capturas.required' => 'Elige al menos una imagen.', 'capturas.*.mimes' => Imagenes::MENSAJES['mimes'], 'capturas.*.max' => Imagenes::MENSAJES['max']]);

        $tipo = $datos['tipo'] ?? 'sistema';
        $orden = (int) $sistema->imagenes()->where('tipo', $tipo)->max('orden');
        try {
            foreach ($request->file('capturas') as $archivo) {
                $sistema->imagenes()->create([
                    'tipo' => $tipo,
                    'ruta' => Imagenes::subir($archivo, 'sistemas/'.$sistema->id),
                    'titulo' => Str::limit(pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME), 140, ''),
                    'orden' => ++$orden,
                ]);
            }
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['capturas' => 'Alguna imagen no se pudo subir a Contabo. Intenta de nuevo.']);
        }

        return back()->with('status', $tipo === 'tienda' ? 'Imágenes de la tienda agregadas.' : 'Capturas agregadas.');
    }

    public function actualizarImagen(Request $request, Sistema $sistema, SistemaImagen $imagen): RedirectResponse
    {
        abort_unless($imagen->sistema_id === $sistema->id, 404);
        $imagen->update($request->validate([
            'titulo' => ['nullable', 'string', 'max:150'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]));

        return back()->with('status', 'Captura actualizada.');
    }

    public function borrarImagen(Sistema $sistema, SistemaImagen $imagen): RedirectResponse
    {
        abort_unless($imagen->sistema_id === $sistema->id, 404);
        $imagen->delete();
        Imagenes::borrar($imagen->ruta);

        return back()->with('status', 'Captura eliminada.');
    }

    public function guardarUsuarioDemo(Request $request, Sistema $sistema): RedirectResponse
    {
        $datos = $this->validarUsuarioDemo($request);
        if (! $request->filled('orden')) {
            $datos['orden'] = ((int) $sistema->usuariosDemo()->max('orden')) + 1;
        }
        $sistema->usuariosDemo()->create($datos);

        return back()->with('status', 'Usuario de prueba agregado.');
    }

    public function actualizarUsuarioDemo(Request $request, Sistema $sistema, SistemaUsuarioDemo $usuarioDemo): RedirectResponse
    {
        abort_unless($usuarioDemo->sistema_id === $sistema->id, 404);
        $usuarioDemo->update($this->validarUsuarioDemo($request));

        return back()->with('status', 'Usuario de prueba actualizado.');
    }

    public function borrarUsuarioDemo(Sistema $sistema, SistemaUsuarioDemo $usuarioDemo): RedirectResponse
    {
        abort_unless($usuarioDemo->sistema_id === $sistema->id, 404);
        $usuarioDemo->delete();

        return back()->with('status', 'Usuario de prueba eliminado.');
    }

    /** @return array<string, mixed> */
    private function validarUsuarioDemo(Request $request): array
    {
        $datos = $request->validate([
            'rol' => ['required', 'string', 'max:80'],
            'usuario' => ['required', 'string', 'max:120'],
            'clave' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        return $datos + [
            'orden' => (int) ($datos['orden'] ?? 0),
            'visible' => $request->boolean('visible'),
        ];
    }

    private function validar(Request $request, ?Sistema $sistema = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('nombre'))]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', Rule::unique('sistemas', 'slug')->ignore($sistema?->id)],
            'categoria_id' => ['nullable', 'exists:categorias_sistema,id'],
            'modalidad' => ['nullable', Rule::in(array_keys(Sistema::MODALIDADES))],
            'precio' => ['nullable', 'string', 'max:60'],
            'dias_prueba' => ['nullable', 'integer', 'min:1', 'max:365'],
            'resumen' => ['required', 'string', 'max:300'],
            'descripcion' => ['nullable', 'string', 'max:10000'],
            'icono' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9 \-]+$/'],
            'caracteristicas' => ['nullable', 'string', 'max:5000'],
            'tecnologias' => ['nullable', 'string', 'max:300'],
            'url_demo' => ['nullable', 'url', 'max:255'],
            'url_tienda' => ['nullable', 'url', 'max:255'],
            'orden' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'imagen' => Imagenes::regla(),
            'imagen_oscura' => Imagenes::regla(),
        ], ['slug.unique' => 'Ya hay otro sistema con esa dirección web.', 'icono.regex' => 'El ícono debe ser una clase de Font Awesome, p. ej. «fa-solid fa-utensils».'] + Imagenes::MENSAJES);

        return array_merge(collect($datos)->except(['imagen', 'imagen_oscura'])->all(), [
            'icono' => ($datos['icono'] ?? null) ?: 'fa-solid fa-laptop-code',
            'orden' => (int) ($datos['orden'] ?? 0),
            'visible' => $request->boolean('visible'),
            'destacado' => $request->boolean('destacado'),
            'modalidad' => $datos['modalidad'] ?? 'premium',
            'dias_prueba' => (int) ($datos['dias_prueba'] ?? 15),
            'acepta_demo' => $request->boolean('acepta_demo'),
            'acepta_prueba' => $request->boolean('acepta_prueba'),
            'proximamente' => $request->boolean('proximamente'),
            'demo_publico' => $request->boolean('demo_publico'),
        ]);
    }
}
