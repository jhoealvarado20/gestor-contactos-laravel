@php
    $telefonos = old('telefonos', isset($contacto) ? $contacto->telefonos->pluck('telefono')->all() : ['']);
    $correos = old('correos', isset($contacto) ? $contacto->correos->pluck('correo')->all() : ['']);
    $telefonos = count($telefonos) > 0 ? $telefonos : [''];
    $correos = count($correos) > 0 ? $correos : [''];
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label required-label" for="nombres">Nombres</label>
        <input class="form-control @error('nombres') is-invalid @enderror" id="nombres" name="nombres" type="text" value="{{ old('nombres', $contacto->nombres ?? '') }}" maxlength="100" required>
        @error('nombres')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label required-label" for="apellidos">Apellidos</label>
        <input class="form-control @error('apellidos') is-invalid @enderror" id="apellidos" name="apellidos" type="text" value="{{ old('apellidos', $contacto->apellidos ?? '') }}" maxlength="100" required>
        @error('apellidos')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label required-label" for="dni">DNI</label>
        <input class="form-control @error('dni') is-invalid @enderror" id="dni" name="dni" type="text" value="{{ old('dni', $contacto->dni ?? '') }}" inputmode="numeric" pattern="[0-9]{8}" minlength="8" maxlength="8" required>
        @error('dni')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label {{ isset($contacto) ? '' : 'required-label' }}" for="foto">{{ isset($contacto) ? 'Cambiar foto (opcional)' : 'Foto' }}</label>
        <input class="form-control @error('foto') is-invalid @enderror" id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" {{ isset($contacto) ? '' : 'required' }}>
        <div class="form-text">JPG, PNG o WEBP. Tamaño máximo: 2 MB.</div>
        @error('foto')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
        <img
            class="contact-photo-large rounded mt-3 {{ isset($contacto) ? '' : 'd-none' }}"
            id="foto-preview"
            src="{{ isset($contacto) ? asset('storage/'.$contacto->foto) : '' }}"
            alt="Previsualización de la foto"
        >
    </div>
</div>

<hr class="my-4">

<div class="mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h2 class="h5 mb-0">Teléfonos</h2>
            <p class="form-text mt-1 mb-0">Celular peruano o teléfono fijo con código de área (9 dígitos).</p>
        </div>
        <button class="btn btn-sm btn-outline-primary" type="button" data-add-field="telefonos">Agregar teléfono</button>
    </div>
    <div class="vstack gap-2" data-fields="telefonos">
        @foreach ($telefonos as $index => $telefono)
            <div class="input-group" data-field-row>
                <input class="form-control" name="telefonos[]" type="tel" value="{{ $telefono }}" inputmode="numeric" pattern="(9[0-9]{8}|01[0-9]{7}|0[4-8][0-9]{7})" minlength="9" maxlength="9" placeholder="Ej.: 987654321" required>
                <button class="btn btn-outline-danger" type="button" data-remove-field>Quitar</button>
                @error("telefonos.$index")
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        @endforeach
    </div>
</div>

<div>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h2 class="h5 mb-0">Correos electrónicos</h2>
            <p class="form-text mt-1 mb-0">Agrega uno o más correos válidos.</p>
        </div>
        <button class="btn btn-sm btn-outline-primary" type="button" data-add-field="correos">Agregar correo</button>
    </div>
    <div class="vstack gap-2" data-fields="correos">
        @foreach ($correos as $index => $correo)
            <div class="input-group" data-field-row>
                <input class="form-control" name="correos[]" type="email" value="{{ $correo }}" placeholder="nombre@ejemplo.com" maxlength="255" required>
                <button class="btn btn-outline-danger" type="button" data-remove-field>Quitar</button>
                @error("correos.$index")
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        @endforeach
    </div>
</div>

<template id="telefono-template">
    <div class="input-group" data-field-row>
        <input class="form-control" name="telefonos[]" type="tel" inputmode="numeric" pattern="(9[0-9]{8}|01[0-9]{7}|0[4-8][0-9]{7})" maxlength="9" placeholder="Ej.: 987654321" required>
        <button class="btn btn-outline-danger" type="button" data-remove-field>Quitar</button>
    </div>
</template>

<template id="correo-template">
    <div class="input-group" data-field-row>
        <input class="form-control" name="correos[]" type="email" placeholder="nombre@ejemplo.com" maxlength="255" required>
        <button class="btn btn-outline-danger" type="button" data-remove-field>Quitar</button>
    </div>
</template>

@push('scripts')
    <script>
        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) {
                return;
            }

            const removeButton = event.target.closest('[data-remove-field]');
            if (removeButton) {
                removeButton.closest('[data-field-row]').remove();
                return;
            }

            const addButton = event.target.closest('[data-add-field]');
            if (addButton) {
                const fieldName = addButton.dataset.addField;
                const template = document.getElementById(fieldName === 'telefonos' ? 'telefono-template' : 'correo-template');
                document.querySelector(`[data-fields="${fieldName}"]`).append(template.content.firstElementChild.cloneNode(true));
            }
        });

        document.getElementById('foto')?.addEventListener('change', (event) => {
            const [file] = event.target.files;
            const preview = document.getElementById('foto-preview');

            if (!file) {
                return;
            }

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
        });
    </script>
@endpush
