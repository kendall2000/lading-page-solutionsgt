@extends('layouts.publico', ['titulo' => $sistema->nombre, 'descripcion' => $sistema->resumen, 'imagenOg' => $sistema->url('imagen')])

@section('contenido')
    {{-- Encabezado del sistema --}}
    <section class="pb-8 overflow-hidden">
        <div class="hero-header-container-alternate position-relative">
            <div class="container-small px-lg-7 px-xxl-3">
                <nav class="mb-4 pt-6" aria-label="Ruta">
                    <ol class="breadcrumb mb-0 fs--1">
                        <li class="breadcrumb-item"><a href="{{ route('inicio') }}">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="{{ \App\Support\Sitio::enlaceBloque('sistemas') }}">Software</a></li>
                        @if ($sistema->categoria)<li class="breadcrumb-item">{{ $sistema->categoria->nombre }}</li>@endif
                        <li class="breadcrumb-item active" aria-current="page">{{ $sistema->nombre }}</li>
                    </ol>
                </nav>
                <div class="row align-items-center g-6">
                    <div class="col-lg-6 text-center text-lg-start">
                        <span class="sgt-icono mb-4"><span class="{{ $sistema->icono }}"></span></span>
                        <h1 class="fs-4 fs-md-5 fs-xl-6 fw-black mb-3">{{ $sistema->nombre }}</h1>
                        <div class="mb-4">@include('publico.partes.insignias', ['sis' => $sistema])</div>
                        <p class="fs-0 mb-5">{{ $sistema->resumen }}</p>
                        @if ($sistema->listaTecnologias())
                            <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start mb-5">
                                @foreach ($sistema->listaTecnologias() as $tec)
                                    <span class="badge badge-phoenix badge-phoenix-secondary">{{ $tec }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if ($productos->isNotEmpty())
                            <a class="btn btn-lg btn-primary rounded-pill me-2 mb-2" href="#precios"><span class="fa-solid fa-tag me-2"></span>Ver precios</a>
                        @endif
                        @if ($sistema->ofrecePrueba())
                            <a class="btn btn-lg btn-success rounded-pill me-2 mb-2" href="?tipo=prueba#solicitar"><span class="fa-solid fa-flask me-2"></span>Probar {{ $sistema->dias_prueba }} días gratis</a>
                        @endif
                        @if ($sistema->ofreceDemo())
                            <a class="btn btn-lg btn-primary rounded-pill me-2 mb-2" href="?tipo=demo#solicitar">Solicitar una demo</a>
                            @if ($waDemoSistema = $cfg->enlaceWhatsapp("Hola, vi {$sistema->nombre} en su sitio y quiero ver una demostración."))
                                <a class="btn btn-lg btn-success rounded-pill me-2 mb-2" href="{{ $waDemoSistema }}" target="_blank" rel="noopener"><span class="fa-brands fa-whatsapp me-2"></span>Demo por WhatsApp</a>
                            @endif
                        @endif
                        @if ($sistema->url_tienda && ! $sistema->proximamente)
                            <a class="btn btn-lg btn-outline-primary rounded-pill me-2 mb-2" href="{{ $sistema->url_tienda }}" target="_blank" rel="noopener"><span class="fa-solid fa-store me-2"></span>Ver tienda en línea</a>
                        @endif
                        @if ($sistema->url_demo)
                            <a class="btn btn-link fs-0 p-0 mb-2" href="{{ $sistema->url_demo }}" target="_blank" rel="noopener">{{ $sistema->modalidad === 'gratis' ? 'Usar gratis' : 'Ver demo en línea' }}<span class="fa-solid fa-arrow-up-right-from-square ms-2 fs--1"></span></a>
                        @endif
                    </div>
                    <div class="col-lg-6 text-center">
                        @if ($sistema->imagen)
                            <img class="w-100 sgt-captura {{ $sistema->imagen_oscura ? 'd-dark-none' : '' }}" src="{{ $sistema->url('imagen') }}" alt="{{ $sistema->nombre }}" />
                            @if ($sistema->imagen_oscura)
                                <img class="w-100 sgt-captura d-light-none" src="{{ $sistema->url('imagen_oscura') }}" alt="{{ $sistema->nombre }}" />
                            @endif
                        @else
                            <img class="w-75 d-dark-none" src="{{ asset('assets/img/spot-illustrations/34.png') }}" alt="" />
                            <img class="w-75 d-light-none" src="{{ asset('assets/img/spot-illustrations/34_2.png') }}" alt="" />
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Descripción y características --}}
    <section class="pt-8 pb-10">
        <div class="container-small px-lg-7 px-xxl-3">
            <div class="row g-8">
                @if ($sistema->descripcion)
                    <div class="{{ $sistema->listaCaracteristicas() ? 'col-lg-5' : 'col-12' }}">
                        <h5 class="text-info mb-3">¿Qué es?</h5>
                        @foreach (\App\Support\Imagenes::lineas($sistema->descripcion) as $parrafo)
                            <p class="text-800">{{ $parrafo }}</p>
                        @endforeach
                    </div>
                @endif
                @if ($sistema->listaCaracteristicas())
                    <div class="{{ $sistema->descripcion ? 'col-lg-7' : 'col-12' }}">
                        <h5 class="text-info mb-3">¿Qué incluye?</h5>
                        <div class="row g-3">
                            @foreach ($sistema->listaCaracteristicas() as $caract)
                                <div class="col-sm-6">
                                    <div class="d-flex align-items-start">
                                        <span class="fa-solid fa-circle-check text-success mt-1 me-2"></span>
                                        <span class="text-900">{{ $caract }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Precios (productos de Ventas ligados a este sistema) --}}
    @if ($productos->isNotEmpty())
        <section class="pt-0 pb-10" id="precios">
            <div class="container-small px-lg-7 px-xxl-3">
                <div class="text-center mb-7">
                    <h5 class="text-info mb-3">Precios</h5>
                    <h2 class="mb-2">Elige cómo quieres pagarlo</h2>
                </div>
                @include('publico.partes.productos', ['productos' => $productos])
            </div>
        </section>
    @endif

    {{-- Usuarios de prueba (Demo público o con verificación de correo/WhatsApp) --}}
    @if (! $sistema->proximamente && $sistema->usuariosDemoPublicos->isNotEmpty())
        <section class="pt-0 pb-10" id="usuarios-demo">
            <div class="container-small px-lg-7 px-xxl-3">
                <div class="text-center mb-6">
                    <h5 class="text-info mb-3">Acceso demo</h5>
                    <h2 class="mb-2">Usuarios de prueba</h2>
                    <p class="text-700 mb-0">
                        {{ $sistema->demo_publico
                            ? 'Entra con cualquiera de estos perfiles para explorar el sistema por dentro.'
                            : 'Perfiles disponibles en la demo. Ingresa tus datos y recibe los accesos en tu correo al instante.' }}
                    </p>
                </div>

                @if ($sistema->demo_publico)
                    <div class="row g-4 justify-content-center">
                        @foreach ($sistema->usuariosDemoPublicos as $ud)
                            <div class="col-md-6 col-lg-4">
                                <div class="card h-100 border-0 shadow-sm">
                                    <div class="card-body p-4 d-flex flex-column">
                                        <div class="d-flex align-items-center gap-2 mb-3">
                                            <span class="sgt-icono sgt-icono-sm"><span class="fa-solid fa-user-shield"></span></span>
                                            <h5 class="mb-0">{{ $ud->rol }}</h5>
                                        </div>
                                        @if ($ud->descripcion)
                                            <p class="text-700 fs--1 mb-3">{{ $ud->descripcion }}</p>
                                        @endif
                                        <div class="bg-soft-primary dark__bg-1100 rounded-3 p-3 fs--1 mt-auto">
                                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                                <div>
                                                    <span class="text-600 d-block fs--2">Usuario</span>
                                                    <code class="text-1000 fw-bold">{{ $ud->usuario }}</code>
                                                </div>
                                                <button class="btn btn-phoenix-secondary btn-sm py-1 px-2" type="button" onclick="navigator.clipboard?.writeText(@js($ud->usuario))" title="Copiar usuario"><span class="fa-regular fa-copy"></span></button>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center gap-2">
                                                <div>
                                                    <span class="text-600 d-block fs--2">Contraseña</span>
                                                    <code class="text-1000 fw-bold">{{ $ud->clave }}</code>
                                                </div>
                                                <button class="btn btn-phoenix-secondary btn-sm py-1 px-2" type="button" onclick="navigator.clipboard?.writeText(@js($ud->clave))" title="Copiar contraseña"><span class="fa-regular fa-copy"></span></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($sistema->url_demo)
                        <div class="text-center mt-5">
                            <a class="btn btn-primary rounded-pill px-5" href="{{ $sistema->url_demo }}" target="_blank" rel="noopener">Ir a la demo en línea<span class="fa-solid fa-arrow-up-right-from-square ms-2 fs--1"></span></a>
                        </div>
                    @endif
                @else
                    <div class="row g-4 align-items-start">
                        <div class="col-lg-5">
                            <div class="d-flex flex-column gap-3">
                                @foreach ($sistema->usuariosDemoPublicos as $ud)
                                    <div class="card border-0 shadow-sm">
                                        <div class="card-body p-4 d-flex align-items-start gap-3">
                                            <span class="sgt-icono sgt-icono-sm"><span class="fa-solid fa-user-shield"></span></span>
                                            <div>
                                                <h5 class="mb-1">{{ $ud->rol }}</h5>
                                                @if ($ud->descripcion)
                                                    <p class="text-700 fs--1 mb-0">{{ $ud->descripcion }}</p>
                                                @else
                                                    <p class="text-700 fs--1 mb-0">Perfil habilitado en el entorno de demostración.</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body p-4 p-md-5">
                                    <h4 class="mb-1">Recibe los accesos en tu correo al instante</h4>
                                    <p class="text-700 fs--1 mb-4">Te enviaremos de inmediato el usuario, contraseña y enlace de acceso directo.</p>

                                    @if (session('demo_enviado'))
                                        <div class="alert alert-soft-success" role="alert">
                                            <strong>¡Listo!</strong> Enviamos los accesos de prueba a <strong>{{ session('demo_enviado') }}</strong>. Revisa tu bandeja de entrada o spam.
                                        </div>
                                    @endif
                                    @if (session('demo_error'))
                                        <div class="alert alert-soft-warning" role="alert">{{ session('demo_error') }}</div>
                                    @endif

                                    <form method="POST" action="{{ route('sistema.demo-acceso', $sistema->slug) }}">
                                        @csrf
                                        <div class="d-none" aria-hidden="true">
                                            <input name="empresa_web" type="text" tabindex="-1" autocomplete="off" />
                                        </div>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label" for="demo_nombre">Nombre completo *</label>
                                                <input class="form-control @error('nombre') is-invalid @enderror" id="demo_nombre" name="nombre" value="{{ old('nombre') }}" required maxlength="120" />
                                                @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="demo_empresa">Empresa / Negocio (opcional)</label>
                                                <input class="form-control @error('empresa') is-invalid @enderror" id="demo_empresa" name="empresa" value="{{ old('empresa') }}" maxlength="150" />
                                                @error('empresa')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="demo_telefono">WhatsApp *</label>
                                                <div class="input-group">
                                                    <select class="form-select" id="demo_codigo_pais" name="codigo_pais" style="max-width: 7.5rem" aria-label="Código de país">
                                                        <option value="502" @selected(old('codigo_pais', '502') === '502')>🇬🇹 +502</option>
                                                        <option value="503" @selected(old('codigo_pais') === '503')>🇸🇻 +503</option>
                                                        <option value="504" @selected(old('codigo_pais') === '504')>🇭🇳 +504</option>
                                                        <option value="505" @selected(old('codigo_pais') === '505')>🇳🇮 +505</option>
                                                        <option value="506" @selected(old('codigo_pais') === '506')>🇨🇷 +506</option>
                                                        <option value="507" @selected(old('codigo_pais') === '507')>🇵🇦 +507</option>
                                                        <option value="52" @selected(old('codigo_pais') === '52')>🇲🇽 +52</option>
                                                        <option value="1" @selected(old('codigo_pais') === '1')>🇺🇸 +1</option>
                                                        <option value="57" @selected(old('codigo_pais') === '57')>🇨🇴 +57</option>
                                                        <option value="34" @selected(old('codigo_pais') === '34')>🇪🇸 +34</option>
                                                        <option value="otro" @selected(old('codigo_pais') === 'otro')>Otro</option>
                                                    </select>
                                                    <input class="form-control @error('telefono') is-invalid @enderror" id="demo_telefono" name="telefono" type="tel" value="{{ old('telefono') }}" required maxlength="30" placeholder="5512 3456" />
                                                    @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                </div>
                                                <div class="form-text">Si elegiste «Otro», incluye el código de país.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label" for="demo_correo">Correo electrónico *</label>
                                                <input class="form-control @error('correo') is-invalid @enderror" id="demo_correo" name="correo" type="email" value="{{ old('correo') }}" required maxlength="150" placeholder="tucorreo@empresa.com" />
                                                @error('correo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            </div>
                                            <div class="col-12">
                                                <button class="btn btn-primary rounded-pill px-4" type="submit"><span class="fa-solid fa-paper-plane me-2"></span>Enviar accesos a mi correo</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Capturas --}}
    @php
        $imagenesSistema = $sistema->imagenes->where('tipo', '!=', 'tienda');
        $imagenesTienda = $sistema->imagenes->where('tipo', 'tienda');
    @endphp
    @if ($imagenesSistema->isNotEmpty())
        <section class="gallery pt-0 {{ $imagenesTienda->isNotEmpty() ? 'pb-8' : '' }}">
            <div class="container-small position-relative px-lg-7 px-xxl-3">
                <div class="text-center mb-7">
                    <h5 class="text-info mb-3">Capturas</h5>
                    <h2 class="mb-2">Así se ve por dentro</h2>
                </div>
                <div class="row g-3" id="galeria_sistema">
                    @foreach ($imagenesSistema as $img)
                        <div class="col-6 col-md-4">
                            <a href="#!" data-bigpicture='{"gallery":"#galeria_sistema"}' data-bp="{{ $img->url() }}" title="{{ $img->titulo }}">
                                <img class="rounded img-fluid w-100 sgt-captura" src="{{ $img->url() }}" alt="{{ $img->titulo ?: $sistema->nombre }}" loading="lazy" />
                            </a>
                            @if ($img->titulo)<p class="fs--1 text-700 text-center mt-2 mb-0">{{ $img->titulo }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Tienda en línea (capturas) --}}
    @if ($imagenesTienda->isNotEmpty())
        <section class="gallery pt-0">
            <div class="container-small position-relative px-lg-7 px-xxl-3">
                <div class="text-center mb-7">
                    <h5 class="text-info mb-3">Tienda en línea</h5>
                    <h2 class="mb-2">Así se ve la tienda en línea</h2>
                    @if ($sistema->url_tienda && ! $sistema->proximamente)
                        <a class="btn btn-outline-primary btn-sm rounded-pill mt-2" href="{{ $sistema->url_tienda }}" target="_blank" rel="noopener"><span class="fa-solid fa-store me-2"></span>Visitar tienda en línea</a>
                    @endif
                </div>
                <div class="row g-3" id="galeria_tienda">
                    @foreach ($imagenesTienda as $img)
                        <div class="col-6 col-md-4">
                            <a href="#!" data-bigpicture='{"gallery":"#galeria_tienda"}' data-bp="{{ $img->url() }}" title="{{ $img->titulo }}">
                                <img class="rounded img-fluid w-100 sgt-captura" src="{{ $img->url() }}" alt="{{ $img->titulo ?: $sistema->nombre . ' - Tienda en línea' }}" loading="lazy" />
                            </a>
                            @if ($img->titulo)<p class="fs--1 text-700 text-center mt-2 mb-0">{{ $img->titulo }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Testimonios de clientes de este sistema --}}
    @if ($clientes->isNotEmpty())
        <section class="pb-10">
            <div class="container-small px-lg-7 px-xxl-3">
                <div class="text-center mb-7">
                    <h5 class="text-info mb-3">Clientes</h5>
                    <h2 class="mb-2">Quiénes ya lo usan</h2>
                </div>
                <div class="row g-4 justify-content-center">
                    @foreach ($clientes as $t)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    @for ($e = 1; $e <= 5; $e++)
                                        <span class="{{ $e <= $t->calificacion ? 'fa fa-star text-warning' : 'fa-regular fa-star text-warning-300' }} fs--1"></span>
                                    @endfor
                                    <p class="fst-italic mt-3">“{{ $t->testimonio }}”</p>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="avatar avatar-l">
                                            @if ($t->foto)
                                                <img class="rounded-circle" src="{{ $t->url('foto') }}" alt="" />
                                            @else
                                                <div class="avatar-name rounded-circle"><span>{{ $t->iniciales() }}</span></div>
                                            @endif
                                        </div>
                                        <div>
                                            <h6 class="mb-0">{{ $t->contacto ?: $t->empresa }}</h6>
                                            <p class="fs--1 text-700 mb-0">{{ collect([$t->cargo, $t->contacto ? $t->empresa : null])->filter()->implode(' · ') }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Manuales del sistema --}}
    @if ($sistema->manuales->isNotEmpty())
        <section class="pb-10">
            <div class="container-small px-lg-7 px-xxl-3">
                <div class="text-center mb-7">
                    <h5 class="text-info mb-3">Manuales</h5>
                    <h2 class="mb-2">Aprende a usarlo</h2>
                </div>
                <div class="row g-3 justify-content-center">
                    @foreach ($sistema->manuales as $m)
                        <div class="col-md-6 col-lg-4">
                            <a class="card h-100 border-0 shadow-sm sgt-tarjeta text-decoration-none" href="{{ route('manual', $m->slug) }}">
                                <div class="card-body d-flex gap-3 p-4">
                                    <span class="sgt-icono sgt-icono-sm"><span class="fa-solid fa-book"></span></span>
                                    <div>
                                        <h5 class="text-1000 mb-1">{{ $m->titulo }}</h5>
                                        @if ($m->resumen)<p class="text-700 fs--1 mb-0">{{ \Illuminate\Support\Str::limit($m->resumen, 100) }}</p>@endif
                                        @if ($m->solo_clientes)<span class="badge badge-phoenix badge-phoenix-warning mt-2"><span class="fa-solid fa-lock me-1"></span>Solo clientes</span>@endif
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Otros sistemas --}}
    @if ($otros->isNotEmpty())
        <section class="bg-soft-primary dark__bg-1100 py-10">
            <div class="container-small px-lg-7 px-xxl-3">
                <div class="text-center mb-7">
                    <h5 class="text-info mb-3">Más sistemas</h5>
                    <h2 class="mb-2">También te puede interesar</h2>
                </div>
                <div class="row g-4 justify-content-center">
                    @foreach ($otros as $o)
                        <div class="col-md-6 col-lg-4">
                            <a class="card h-100 text-decoration-none hover-actions-trigger" href="{{ route('sistema', $o->slug) }}">
                                <div class="card-body">
                                    <span class="sgt-icono mb-3"><span class="{{ $o->icono }}"></span></span>
                                    <h4 class="text-1000 mb-2">{{ $o->nombre }}</h4>
                                    <p class="text-700 fs--1 mb-3">{{ \Illuminate\Support\Str::limit($o->resumen, 140) }}</p>
                                    <span class="fs--1 fw-bold text-primary">Ver detalle<span class="fa-solid fa-angle-right ms-2"></span></span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Solicitar demostración o prueba --}}
    @if ($sistema->ofreceDemo() || $sistema->ofrecePrueba() || $sistema->proximamente)
        <section class="py-10" id="solicitar">
            <div class="container-small px-lg-7 px-xxl-3">
                <div class="row g-6 align-items-center">
                    <div class="col-lg-5 text-center text-lg-start">
                        @if ($sistema->proximamente)
                            <h5 class="text-info mb-3">Próximamente</h5>
                            <h2 class="mb-3">Estamos terminando este sistema</h2>
                            <p class="text-800 mb-5">Déjanos tus datos y te avisamos en cuanto esté disponible, con una demostración para tu institución.</p>
                        @else
                        <h5 class="text-info mb-3">¿Te gustaría verlo funcionando?</h5>
                        <h2 class="mb-3">{{ $sistema->ofrecePrueba() ? 'Pruébalo o pide una demostración' : 'Pide una demostración' }}</h2>
                        <ul class="list-unstyled text-800 mb-5">
                            @if ($sistema->ofreceDemo())
                                <li class="mb-2"><span class="fa-solid fa-display text-primary me-2"></span><strong>Demostración:</strong> te mostramos el sistema en una llamada y resolvemos tus dudas.</li>
                            @endif
                            @if ($sistema->ofrecePrueba())
                                <li class="mb-2"><span class="fa-solid fa-flask text-success me-2"></span><strong>Prueba de {{ $sistema->dias_prueba }} días:</strong> te enviamos por correo un usuario y contraseña para que lo uses tú mismo.</li>
                            @endif
                            <li class="mb-2"><span class="fa-solid fa-circle-check text-success me-2"></span>Sin compromiso de compra.</li>
                        </ul>
                        @endif
                        @if ($wa = $cfg->enlaceWhatsapp('Hola, quiero información de '.$sistema->nombre.'.'))
                            <a class="btn btn-success" href="{{ $wa }}" target="_blank" rel="noopener"><span class="fa-brands fa-whatsapp me-2"></span>Prefiero WhatsApp</a>
                        @endif
                    </div>
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-5">
                                @include('publico.partes.formulario', ['sistemaFijo' => $sistema, 'ancla' => 'solicitar'])
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Ficha del sistema para Google. El precio es texto libre: solo se publica el de los gratuitos. --}}
    @push('datos_estructurados')
        @php
            $ficha = array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => $sistema->nombre,
                'description' => $sistema->resumen,
                'url' => route('sistema', $sistema->slug),
                'image' => $sistema->url('imagen'),
                'applicationCategory' => 'BusinessApplication',
                'applicationSubCategory' => $sistema->categoria?->nombre,
                'operatingSystem' => 'Web',
                'offers' => $sistema->modalidad === 'gratis' ? ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'GTQ'] : null,
                'publisher' => ['@type' => 'Organization', 'name' => \App\Support\Sitio::nombre(), 'url' => route('inicio')],
            ]);
        @endphp
        <script type="application/ld+json">{!! json_encode($ficha, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endpush
@endsection
