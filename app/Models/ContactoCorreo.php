<?php

namespace App\Models;

use Database\Factories\ContactoCorreoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactoCorreo extends Model
{
    /** @use HasFactory<ContactoCorreoFactory> */
    use HasFactory;

    protected $fillable = [
        'correo',
    ];

    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }
}
