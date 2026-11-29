<div>
    <!-- He who is contented is rich. - Laozi -->
</div>
@extends('layouts.app')

@section('title', 'Editar contacto')

@section('content')
    <div class="mb-4">
        <h1 class="h2 mb-1">Editar contacto</h1>
        <p class="text-secondary mb-0">Actualiza los datos de {{ $contacto->nombres }} {{ $contacto->apellidos }}.</p>
    </div>

    <form class="card card-body shadow-sm" method="POST" action="{{ route('contactos.update', $contacto) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('contactos._form')
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-outline-secondary" href="{{ route('contactos.show', $contacto) }}">Cancelar</a>
            <button class="btn btn-primary" type="submit">Guardar cambios</button>
        </div>
    </form>
@endsection
