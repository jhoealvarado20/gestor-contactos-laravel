<?php

namespace App\Http\Requests;

use App\Models\Contacto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContactoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contacto = $this->route('contacto');

        return $contacto instanceof Contacto
            && $contacto->user_id === $this->user()?->getAuthIdentifier();
    }

    public function rules(): array
    {
        /** @var Contacto $contacto */
        $contacto = $this->route('contacto');

        return [
            'nombres' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\p{M} ]+$/u'],
            'apellidos' => ['required', 'string', 'max:100', 'regex:/^[\p{L}\p{M} ]+$/u'],
            'dni' => ['required', 'string', 'regex:/^[0-9]{8}$/', Rule::unique('contactos', 'dni')->ignore($contacto)],
            'telefonos' => ['required', 'array', 'min:1'],
            'telefonos.*' => ['required', 'string', 'digits:9', 'regex:/^(9\d{8}|01\d{7}|0[4-8]\d{7})$/'],
            'correos' => ['required', 'array', 'min:1'],
            'correos.*' => ['required', 'string', 'email:rfc', 'max:255'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombres.regex' => 'El nombre solo puede contener letras y espacios.',
            'apellidos.regex' => 'Los apellidos solo pueden contener letras y espacios.',
            'dni.regex' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'El DNI ingresado ya está registrado.',
            'telefonos.min' => 'Debe ingresar al menos un teléfono.',
            'telefonos.*.regex' => 'Ingrese un teléfono peruano válido de 9 dígitos.',
            'correos.min' => 'Debe ingresar al menos un correo electrónico.',
            'correos.*.email' => 'Ingrese un correo electrónico válido.',
            'foto.image' => 'El archivo debe ser una imagen.',
            'foto.mimes' => 'La foto debe estar en formato JPG, PNG o WEBP.',
            'foto.extensions' => 'La foto debe tener extensión JPG, PNG o WEBP.',
            'foto.max' => 'La foto no debe superar los 2 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'dni' => 'DNI',
            'telefonos' => 'teléfonos',
            'correos' => 'correos',
            'foto' => 'foto',
        ];
    }
}
