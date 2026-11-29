<?php

namespace Tests\Feature;

use App\Models\Contacto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContactoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_to_contact_list_and_list_can_search_all_contact_fields(): void
    {
        $usuario = $this->authenticateUser();
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create([
            'nombres' => 'María',
            'apellidos' => 'García',
            'dni' => '12345678',
        ]);
        $contacto->telefonos()->create(['telefono' => '987654321']);
        $contacto->correos()->create(['correo' => 'maria@example.com']);

        $this->get('/')->assertRedirect(route('contactos.index'));
        $this->get(route('contactos.create'))->assertOk()->assertSee('Nuevo contacto');
        $this->get(route('contactos.edit', $contacto))->assertOk()->assertSee('maria@example.com');
        $this->get(route('contactos.index'))->assertOk()->assertSee('María');
        $this->get(route('contactos.index', ['buscar' => 'García']))->assertOk()->assertSee('María');
        $this->get(route('contactos.index', ['buscar' => '12345678']))->assertOk()->assertSee('García');
        $this->get(route('contactos.show', $contacto))
            ->assertOk()
            ->assertSee('987654321')
            ->assertSee('maria@example.com');
    }

    public function test_contact_list_paginates_results(): void
    {
        $usuario = $this->authenticateUser();
        Contacto::factory()->for($usuario, 'usuario')->count(11)->create();

        $this->get(route('contactos.index'))
            ->assertOk()
            ->assertSee('page=2');
    }

    public function test_store_creates_contact_and_related_details_with_a_photo(): void
    {
        $this->authenticateUser();
        Storage::fake('public');

        $response = $this->post(route('contactos.store'), $this->validContactData());
        $contacto = Contacto::query()->where('dni', '12345678')->firstOrFail();

        $response->assertRedirect(route('contactos.show', $contacto));
        $this->assertDatabaseHas('contactos', [
            'id' => $contacto->id,
            'nombres' => 'María',
            'apellidos' => 'García',
            'dni' => '12345678',
        ]);
        $this->assertDatabaseHas('contacto_telefonos', [
            'contacto_id' => $contacto->id,
            'telefono' => '987654321',
        ]);
        $this->assertDatabaseHas('contacto_correos', [
            'contacto_id' => $contacto->id,
            'correo' => 'maria@example.com',
        ]);
        Storage::disk('public')->assertExists($contacto->foto);
    }

    public function test_store_rejects_invalid_contact_data_without_persisting_it(): void
    {
        $this->authenticateUser();
        Storage::fake('public');

        $response = $this->from(route('contactos.create'))->post(route('contactos.store'), [
            'nombres' => 'María1',
            'apellidos' => 'García!',
            'dni' => '123',
            'telefonos' => ['123', '021234567'],
            'correos' => ['correo-invalido'],
        ]);

        $response->assertRedirectBackWithErrors(['nombres', 'apellidos', 'dni', 'telefonos.0', 'telefonos.1', 'correos.0', 'foto']);
        $this->assertDatabaseEmpty('contactos');
        Storage::disk('public')->assertEmpty();
    }

    public function test_update_keeps_the_existing_dni_and_photo_when_no_new_photo_is_uploaded(): void
    {
        $usuario = $this->authenticateUser();
        Storage::fake('public');
        Storage::disk('public')->put('contactos/foto-anterior.jpg', 'foto');
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create([
            'nombres' => 'María',
            'apellidos' => 'García',
            'dni' => '12345678',
            'foto' => 'contactos/foto-anterior.jpg',
        ]);
        $contacto->telefonos()->create(['telefono' => '987654321']);
        $contacto->correos()->create(['correo' => 'maria@example.com']);

        $datos = $this->validContactData();
        unset($datos['foto']);
        $datos['nombres'] = 'María Elena';
        $datos['telefonos'] = ['912345678'];
        $datos['correos'] = ['elena@example.com'];

        $response = $this->put(route('contactos.update', $contacto), $datos);

        $response->assertRedirect(route('contactos.show', $contacto));
        $this->assertDatabaseHas('contactos', [
            'id' => $contacto->id,
            'nombres' => 'María Elena',
            'dni' => '12345678',
            'foto' => 'contactos/foto-anterior.jpg',
        ]);
        $this->assertDatabaseMissing('contacto_telefonos', [
            'contacto_id' => $contacto->id,
            'telefono' => '987654321',
        ]);
        $this->assertDatabaseHas('contacto_telefonos', [
            'contacto_id' => $contacto->id,
            'telefono' => '912345678',
        ]);
        $this->assertDatabaseHas('contacto_correos', [
            'contacto_id' => $contacto->id,
            'correo' => 'elena@example.com',
        ]);
        Storage::disk('public')->assertExists('contactos/foto-anterior.jpg');
    }

    public function test_update_rejects_a_phone_number_with_an_invalid_peruvian_area_code(): void
    {
        $usuario = $this->authenticateUser();
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create();
        $datos = $this->validContactData();
        unset($datos['foto']);
        $datos['telefonos'] = ['021234567'];

        $response = $this->from(route('contactos.edit', $contacto))
            ->put(route('contactos.update', $contacto), $datos);

        $response->assertRedirectBackWithErrors(['telefonos.0']);
        $this->assertDatabaseMissing('contacto_telefonos', [
            'contacto_id' => $contacto->id,
            'telefono' => '021234567',
        ]);
    }

    public function test_update_rejects_another_contacts_dni_without_deleting_the_existing_photo(): void
    {
        $usuario = $this->authenticateUser();
        Storage::fake('public');
        Storage::disk('public')->put('contactos/foto-anterior.jpg', 'foto');
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create([
            'dni' => '12345678',
            'foto' => 'contactos/foto-anterior.jpg',
        ]);
        Contacto::factory()->for($usuario, 'usuario')->create(['dni' => '87654321']);
        $datos = $this->validContactData();
        $datos['dni'] = '87654321';
        $datos['foto'] = UploadedFile::fake()->create('foto-nueva.webp', 20, 'image/webp');

        $response = $this->from(route('contactos.edit', $contacto))
            ->put(route('contactos.update', $contacto), $datos);

        $response->assertRedirectBackWithErrors(['dni']);
        $this->assertDatabaseHas('contactos', [
            'id' => $contacto->id,
            'dni' => '12345678',
            'foto' => 'contactos/foto-anterior.jpg',
        ]);
        Storage::disk('public')->assertExists('contactos/foto-anterior.jpg');
        Storage::disk('public')->assertCount('contactos', 1);
    }

    public function test_update_replaces_the_old_photo_after_successful_validation(): void
    {
        $usuario = $this->authenticateUser();
        Storage::fake('public');
        Storage::disk('public')->put('contactos/foto-anterior.jpg', 'foto');
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create([
            'dni' => '12345678',
            'foto' => 'contactos/foto-anterior.jpg',
        ]);
        $datos = $this->validContactData();
        $datos['foto'] = UploadedFile::fake()->create('foto-nueva.webp', 20, 'image/webp');

        $response = $this->put(route('contactos.update', $contacto), $datos);
        $contacto->refresh();

        $response->assertRedirect(route('contactos.show', $contacto));
        $this->assertDatabaseHas('contactos', [
            'id' => $contacto->id,
            'dni' => '12345678',
            'foto' => $contacto->foto,
        ]);
        $this->assertNotSame('contactos/foto-anterior.jpg', $contacto->foto);
        Storage::disk('public')->assertMissing('contactos/foto-anterior.jpg');
        Storage::disk('public')->assertExists($contacto->foto);
    }

    public function test_destroy_deletes_contact_children_and_photo(): void
    {
        $usuario = $this->authenticateUser();
        Storage::fake('public');
        Storage::disk('public')->put('contactos/foto.jpg', 'foto');
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create(['foto' => 'contactos/foto.jpg']);
        $contacto->telefonos()->create(['telefono' => '987654321']);
        $contacto->correos()->create(['correo' => 'maria@example.com']);

        $response = $this->delete(route('contactos.destroy', $contacto));

        $response->assertRedirect(route('contactos.index'));
        $this->assertDatabaseMissing('contactos', ['id' => $contacto->id]);
        $this->assertDatabaseMissing('contacto_telefonos', ['contacto_id' => $contacto->id]);
        $this->assertDatabaseMissing('contacto_correos', ['contacto_id' => $contacto->id]);
        Storage::disk('public')->assertMissing('contactos/foto.jpg');
    }

    /**
     * @return array<string, mixed>
     */
    private function validContactData(): array
    {
        return [
            'nombres' => 'María',
            'apellidos' => 'García',
            'dni' => '12345678',
            'telefonos' => ['987654321'],
            'correos' => ['maria@example.com'],
            'foto' => UploadedFile::fake()->create('foto.jpg', 20, 'image/jpeg'),
        ];
    }

    private function authenticateUser(): User
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);

        return $usuario;
    }
}
