<?php

namespace Tests\Feature;

use App\Models\Contacto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_stores_a_hashed_password_and_authenticates_with_a_persistent_session(): void
    {
        $this->get(route('register'))->assertOk();
        $sessionId = session()->getId();

        $response = $this->post(route('register.store'), [
            'name' => 'María García',
            'email' => 'maria@example.com',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);
        $usuario = User::query()->where('email', 'maria@example.com')->firstOrFail();

        $response->assertRedirect(route('contactos.index'))
            ->assertCookie(Auth::getRecallerName());
        $this->assertAuthenticatedAs($usuario);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame('SecurePass123', $usuario->password);
        $this->assertTrue(Hash::check('SecurePass123', $usuario->password));
        $this->assertSame(10080, config('session.lifetime'));

        $this->get(route('contactos.index'))
            ->assertOk()
            ->assertSee('María García')
            ->assertSee('Cerrar sesión');
    }

    public function test_registration_rejects_weak_or_unconfirmed_passwords(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'María García',
            'email' => 'maria@example.com',
            'password' => 'weakpassword',
            'password_confirmation' => 'differentpassword',
        ]);

        $response->assertRedirectBackWithErrors(['password']);
        $this->assertDatabaseEmpty('users');
    }

    public function test_login_uses_remember_cookie_and_regenerates_the_session_id(): void
    {
        $usuario = User::factory()->create([
            'email' => 'maria@example.com',
            'password' => 'SecurePass123',
        ]);
        $this->get(route('login'))->assertOk();
        $sessionId = session()->getId();

        $response = $this->post(route('login.store'), [
            'email' => 'maria@example.com',
            'password' => 'SecurePass123',
        ]);

        $response->assertRedirect(route('contactos.index'))
            ->assertCookie(Auth::getRecallerName());
        $this->assertAuthenticatedAs($usuario);
        $this->assertNotSame($sessionId, session()->getId());
    }

    public function test_invalid_login_is_throttled_after_five_attempts(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => 'unknown@example.com',
                    'password' => 'wrong-password',
                ])
                ->assertRedirectBackWithErrors(['email']);
        }

        $this->post(route('login.store'), [
            'email' => 'unknown@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario);
        $sessionToken = session()->token();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($sessionToken, session()->token());
    }

    public function test_guests_are_redirected_to_login_from_contact_routes(): void
    {
        $usuario = User::factory()->create();
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create();

        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('contactos.index'))->assertRedirect(route('login'));
        $this->get(route('contactos.create'))->assertRedirect(route('login'));
        $this->get(route('contactos.show', $contacto))->assertRedirect(route('login'));
        $this->get(route('contactos.edit', $contacto))->assertRedirect(route('login'));
        $this->post(route('contactos.store'))->assertRedirect(route('login'));
        $this->put(route('contactos.update', $contacto))->assertRedirect(route('login'));
        $this->delete(route('contactos.destroy', $contacto))->assertRedirect(route('login'));
    }

    public function test_users_cannot_view_or_change_contacts_owned_by_another_user_or_unassigned(): void
    {
        $usuario = User::factory()->create();
        $otroUsuario = User::factory()->create();
        $contactoPropio = Contacto::factory()->for($usuario, 'usuario')->create([
            'nombres' => 'Contacto Propio',
        ]);
        $contactoAjeno = Contacto::factory()->for($otroUsuario, 'usuario')->create([
            'nombres' => 'Contacto Privado',
        ]);
        $contactoSinAsignar = Contacto::factory()->create([
            'user_id' => null,
            'nombres' => 'Contacto Sin Asignar',
        ]);
        $this->actingAs($usuario);

        $this->get(route('contactos.index'))
            ->assertOk()
            ->assertSee('Contacto Propio')
            ->assertDontSee('Contacto Privado')
            ->assertDontSee('Contacto Sin Asignar');
        $this->get(route('contactos.index', ['buscar' => 'Privado']))
            ->assertOk()
            ->assertDontSee('Contacto Privado');
        $this->get(route('contactos.show', $contactoAjeno))->assertForbidden();
        $this->get(route('contactos.edit', $contactoAjeno))->assertForbidden();
        $this->put(route('contactos.update', $contactoAjeno), [])->assertForbidden();
        $this->delete(route('contactos.destroy', $contactoAjeno))->assertForbidden();
        $this->get(route('contactos.show', $contactoSinAsignar))->assertForbidden();

        $this->assertModelExists($contactoAjeno);
        $this->assertModelExists($contactoSinAsignar);
    }

    public function test_deleting_a_user_cascades_to_their_contacts(): void
    {
        $usuario = User::factory()->create();
        $contacto = Contacto::factory()->for($usuario, 'usuario')->create();

        $usuario->delete();

        $this->assertDatabaseMissing('contactos', ['id' => $contacto->id]);
    }
}
