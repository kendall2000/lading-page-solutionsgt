<div class="card mt-4">
    <div class="card-body">
        <h4 class="mb-1">{{ $titulo }}</h4>
        <p class="text-700 fs--1 mb-3">{{ $descripcion }}</p>
        <form class="d-flex flex-wrap gap-2 mb-4" method="POST" action="{{ route('admin.sistemas.imagenes.store', $sistema) }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="tipo" value="{{ $tipo }}" />
            <input class="form-control" style="max-width: 420px" name="capturas[]" type="file" accept="image/png,image/jpeg,image/webp" multiple required />
            <button class="btn btn-phoenix-primary" type="submit"><span class="fa-solid fa-upload me-2"></span>{{ $boton }}</button>
        </form>
        @if ($imagenes->isEmpty())
            <p class="text-700 fs--1 mb-0">{{ $vacio }}</p>
        @else
            <div class="row g-3">
                @foreach ($imagenes as $img)
                    <div class="col-sm-6 col-md-4 col-xl-3">
                        <div class="border border-300 rounded-3 p-2 h-100">
                            <img class="rounded-2 w-100 mb-2" src="{{ $img->url() }}" alt="" style="aspect-ratio: 16/10; object-fit: cover;" />
                            <form method="POST" action="{{ route('admin.sistemas.imagenes.update', [$sistema, $img]) }}" class="d-flex gap-1 mb-1">
                                @csrf
                                @method('PUT')
                                <input class="form-control form-control-sm" name="titulo" value="{{ $img->titulo }}" placeholder="Título" maxlength="150" aria-label="Título" />
                                <input class="form-control form-control-sm" name="orden" type="number" min="0" value="{{ $img->orden }}" style="width: 4.5rem" aria-label="Orden" />
                                <button class="btn btn-phoenix-secondary btn-sm" type="submit" title="Guardar"><span class="fa-solid fa-check"></span></button>
                            </form>
                            <form method="POST" action="{{ route('admin.sistemas.imagenes.destroy', [$sistema, $img]) }}" onsubmit="return confirm('¿Eliminar esta imagen?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-link text-danger p-0 fs--2" type="submit"><span class="fa-solid fa-trash me-1"></span>Eliminar</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
