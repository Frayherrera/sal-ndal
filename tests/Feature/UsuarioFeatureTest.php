<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UsuarioFeatureTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Admin Principal']);
    }

    #[Test]
    public function lista_y_crea_un_vendedor(): void
    {
        $this->actingAs($this->admin)->get('/usuarios')->assertOk()->assertSee('Admin Principal');
        $this->actingAs($this->admin)->get('/usuarios/create')->assertOk();

        $this->actingAs($this->admin)->post('/usuarios', [
            'name' => 'Pedro Ruta',
            'email' => 'Pedro@Santini.co',
            'rol' => 'vendedor',
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
            'activo' => '1',
        ])->assertRedirect(route('usuarios.index'));

        $pedro = User::where('email', 'pedro@santini.co')->firstOrFail();
        $this->assertTrue($pedro->esVendedor());
        $this->assertTrue($pedro->activo);
        $this->assertTrue(Hash::check('secreto123', $pedro->password));

        $this->actingAs($this->admin)->get('/usuarios')->assertSee('Pedro Ruta')->assertSee('Vendedor');
    }

    #[Test]
    public function valida_los_datos_del_usuario(): void
    {
        $this->actingAs($this->admin)->from('/usuarios/create')->post('/usuarios', [
            'name' => '',
            'email' => $this->admin->email,
            'rol' => 'jefe',
            'password' => 'corta',
            'password_confirmation' => 'otra',
        ])->assertSessionHasErrors(['name', 'email', 'rol', 'password']);

        $this->assertSame(1, User::count());
    }

    #[Test]
    public function la_contrasena_solo_cambia_si_se_escribe(): void
    {
        $vendedor = User::factory()->vendedor()->create();
        $hash = $vendedor->password;

        $this->actingAs($this->admin)->get("/usuarios/{$vendedor->id}/edit")->assertOk();

        $this->actingAs($this->admin)->put("/usuarios/{$vendedor->id}", [
            'name' => 'Nombre Nuevo', 'email' => $vendedor->email, 'rol' => 'vendedor', 'password' => '', 'activo' => '1',
        ])->assertRedirect(route('usuarios.index'));
        $this->assertSame($hash, $vendedor->fresh()->password);
        $this->assertSame('Nombre Nuevo', $vendedor->fresh()->name);

        $this->actingAs($this->admin)->put("/usuarios/{$vendedor->id}", [
            'name' => 'Nombre Nuevo', 'email' => $vendedor->email, 'rol' => 'vendedor',
            'password' => 'nuevaClave1', 'password_confirmation' => 'nuevaClave1', 'activo' => '1',
        ]);
        $this->assertTrue(Hash::check('nuevaClave1', $vendedor->fresh()->password));
    }

    #[Test]
    public function activa_y_desactiva_vendedores(): void
    {
        $vendedor = User::factory()->vendedor()->create();

        $this->actingAs($this->admin)->post("/usuarios/{$vendedor->id}/toggle")->assertSessionHas('success');
        $this->assertFalse($vendedor->fresh()->activo);

        $this->actingAs($this->admin)->post("/usuarios/{$vendedor->id}/toggle");
        $this->assertTrue($vendedor->fresh()->activo);
    }

    #[Test]
    public function el_admin_no_se_quita_el_acceso_y_siempre_queda_un_admin(): void
    {
        // A sí mismo: ni desactivarse ni volverse vendedor
        $this->actingAs($this->admin)->post("/usuarios/{$this->admin->id}/toggle")->assertSessionHas('error');
        $this->actingAs($this->admin)->put("/usuarios/{$this->admin->id}", [
            'name' => 'Admin Principal', 'email' => $this->admin->email, 'rol' => 'vendedor', 'activo' => '1',
        ])->assertSessionHasErrors('rol');
        $this->assertTrue($this->admin->fresh()->esAdmin());
        $this->assertTrue($this->admin->fresh()->activo);

        // Otro admin se puede desactivar mientras quede uno
        $otro = User::factory()->create();
        $this->actingAs($this->admin)->post("/usuarios/{$otro->id}/toggle")->assertSessionHas('success');
        $this->assertFalse($otro->fresh()->activo);
    }

    #[Test]
    public function un_vendedor_no_entra_a_usuarios(): void
    {
        $vendedor = User::factory()->vendedor()->create();

        $this->actingAs($vendedor)->get('/usuarios')->assertRedirect(route('vendedor.inicio'));
        $this->actingAs($vendedor)->post('/usuarios', ['name' => 'X'])->assertForbidden();
        $this->actingAs($vendedor)->post("/usuarios/{$this->admin->id}/toggle")->assertForbidden();
        $this->assertTrue($this->admin->fresh()->activo);
    }
}
