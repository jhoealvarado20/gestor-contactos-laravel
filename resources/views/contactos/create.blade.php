<div>
    <!-- Simplicity is the essence of happiness. - Cedric Bledsoe -->
</div>
@extends('layouts.app')

@section('title', 'Nuevo contacto')

@section('content')
    <div class="mb-4">
        <h1 class="h2 mb-1">Nuevo contacto</h1>
        <p class="text-secondary mb-0">Completa los datos para registrar un contacto.</p>
    </div>

    <form class="card card-body shadow-sm" method="POST" action="{{ route('contactos.store') }}" enctype="multipart/form-data">
        @csrf
        @include('contactos._form')
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-outline-secondary" href="{{ route('contactos.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit">Guardar contacto</button>
        </div>
    </form>
@endsection
