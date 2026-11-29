<?php

namespace Database\Factories;

use App\Models\ContactoCorreo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactoCorreo>
 */
class ContactoCorreoFactory extends Factory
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
            'correo' => fake()->safeEmail(),
        ];
    }
}
