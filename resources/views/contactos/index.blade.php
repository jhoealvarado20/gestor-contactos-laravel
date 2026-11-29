<div>
    <!-- The best way to take care of the future is to take care of the present moment. - Thich Nhat Hanh -->
</div>
@extends('layouts.app')

@section('title', 'Contactos')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h2 mb-1">Contactos</h1>
            <p class="text-secondary mb-0">Administra tus contactos, teléfonos y correos.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('contactos.create') }}">Agregar contacto</a>
    </div>

    <form class="card card-body mb-4" method="GET" action="{{ route('contactos.index') }}">
        <label class="form-label" for="buscar">Buscar por nombre, apellido o DNI</label>
        <div class="input-group">
            <input class="form-control" id="buscar" name="buscar" type="search" value="{{ $buscar }}" placeholder="Escribe para buscar">
            <button class="btn btn-outline-primary" type="submit">Buscar</button>
            @if ($buscar !== '')
                <a class="btn btn-outline-secondary" href="{{ route('contactos.index') }}">Limpiar</a>
            @endif
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Foto</th>
                        <th scope="col">Nombre completo</th>
                        <th scope="col">DNI</th>
                        <th scope="col">Teléfonos</th>
                        <th scope="col">Correos</th>
                        <th scope="col" class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contactos as $contacto)
                        <tr>
                            <td>
                                <img class="contact-photo rounded-circle" src="{{ asset('storage/'.$contacto->foto) }}" alt="Foto de {{ $contacto->nombres }}">
                            </td>
                            <td class="fw-semibold">{{ $contacto->nombres }} {{ $contacto->apellidos }}</td>
                            <td>{{ $contacto->dni }}</td>
                            <td>{{ $contacto->telefonos->pluck('telefono')->implode(', ') }}</td>
                            <td>{{ $contacto->correos->pluck('correo')->implode(', ') }}</td>
                            <td>
                                <div class="d-flex justify-content-end gap-2">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('contactos.show', $contacto) }}">Ver</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('contactos.edit', $contacto) }}">Editar</a>
                                    <form method="POST" action="{{ route('contactos.destroy', $contacto) }}" onsubmit="return confirm('¿Eliminar este contacto?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="py-5 text-center text-secondary" colspan="6">
                                @if ($buscar !== '')
                                    No se encontraron contactos para "{{ $buscar }}".
                                @else
                                    Aún no hay contactos registrados.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($contactos->hasPages())
            <div class="card-footer bg-white">
                {{ $contactos->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection
