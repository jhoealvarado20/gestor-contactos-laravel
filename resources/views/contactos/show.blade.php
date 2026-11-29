<div>
    <!-- I have not failed. I've just found 10,000 ways that won't work. - Thomas Edison -->
</div>
@extends('layouts.app')

@section('title', 'Detalle del contacto')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h2 mb-1">Detalle del contacto</h1>
            <p class="text-secondary mb-0">Información personal y medios de contacto.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('contactos.index') }}">Volver al listado</a>
            <a class="btn btn-primary" href="{{ route('contactos.edit', $contacto) }}">Editar contacto</a>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-4 text-center">
                    <img class="contact-photo-large rounded shadow-sm" src="{{ asset('storage/'.$contacto->foto) }}" alt="Foto de {{ $contacto->nombres }} {{ $contacto->apellidos }}">
                </div>
                <div class="col-md-8">
                    <h2 class="h3">{{ $contacto->nombres }} {{ $contacto->apellidos }}</h2>
                    <dl class="row mt-4">
                        <dt class="col-sm-4">DNI</dt>
                        <dd class="col-sm-8">{{ $contacto->dni }}</dd>

                        <dt class="col-sm-4">Teléfonos</dt>
                        <dd class="col-sm-8">
                            <ul class="list-unstyled mb-0">
                                @foreach ($contacto->telefonos as $telefono)
                                    <li>{{ $telefono->telefono }}</li>
                                @endforeach
                            </ul>
                        </dd>

                        <dt class="col-sm-4">Correos electrónicos</dt>
                        <dd class="col-sm-8">
                            <ul class="list-unstyled mb-0">
                                @foreach ($contacto->correos as $correo)
                                    <li>{{ $correo->correo }}</li>
                                @endforeach
                            </ul>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
