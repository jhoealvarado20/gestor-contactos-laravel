<?php

namespace Database\Factories;

use App\Models\ContactoTelefono;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactoTelefono>
 */
class ContactoTelefonoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contacto_id' => Contacto::factory(),
            'telefono' => fake()->numerify('9########'),
        ];
    }
}
