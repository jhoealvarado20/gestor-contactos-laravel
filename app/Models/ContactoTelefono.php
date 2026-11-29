<?php

namespace App\Models;

use Database\Factories\ContactoTelefonoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactoTelefono extends Model
{
    /** @use HasFactory<ContactoTelefonoFactory> */
    use HasFactory;

    protected $fillable = [
        'telefono',
    ];

    public function contacto(): BelongsTo
    {
        return $this->belongsTo(Contacto::class);
    }
}
