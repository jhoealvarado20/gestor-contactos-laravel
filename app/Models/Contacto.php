<?php

namespace App\Models;

use Database\Factories\ContactoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contacto extends Model
{
    /** @use HasFactory<ContactoFactory> */
    use HasFactory;

    protected $fillable = [
        'nombres',
        'apellidos',
        'dni',
        'foto',
    ];

    public function telefonos(): HasMany
    {
        return $this->hasMany(ContactoTelefono::class);
    }

    public function correos(): HasMany
    {
        return $this->hasMany(ContactoCorreo::class);
    }
}
