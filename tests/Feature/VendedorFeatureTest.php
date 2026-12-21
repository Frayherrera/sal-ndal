<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\PagoVenta;
use App\Models\User;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VendedorFeatureTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $vendedor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->vendedor = User::factory()->vendedor()->create(['name' => 'Carlos Vendedor']);
    }

    private function ventaDe(User $user, Cliente $cliente, float $total, float $abono = 0, ?string $vence = null): Venta
    {
        return app(VentaService::class)->crear([
            'cliente_id' => $cliente->id,
            'total' => $total,
            'forma_pago' => Venta::FORMA_CREDITO,
            'abono_inicial' => $abono,
            'fecha_vencimiento' => $vence ?? now()->addDays(30)->toDateString(),
            'user_id' => $user->id,
        ]);
    }

    #[Test]
    public function el_vendedor_entra_a_su_modulo(): void
    {
        $this->post('/login', ['email' => $this->vendedor->email, 'password' => 'password'])
            ->assertRedirect(route('vendedor.inicio'));

        $this->get('/vendedor')->assertOk()
            ->assertSee('Nueva venta')
            ->assertSee('Mis ventas')
            ->assertDontSee('Materia Prima');
    }

    #[Test]
    public function el_admin_sigue_entrando_a_gestion(): void
    {
        $admin = User::factory()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('gestion'));
    }

    #[Test]
    public function el_vendedor_no_puede_usar_las_pantallas_del_administrador(): void
    {
        foreach (['/gestion', '/ventas', '/ventas/cartera', '/inventario/materia-prima', '/gastos', '/camion', '/usuarios', '/clientes'] as $url) {
            $this->actingAs($this->vendedor)->get($url)->assertRedirect(route('vendedor.inicio'));
        }

        $cliente = Cliente::factory()->create();
        $this->actingAs($this->vendedor)->post('/ventas', [
            'cliente_id' => $cliente->id, 'fecha' => now()->toDateString(), 'total' => 1000, 'forma_pago' => 'contado',
        ])->assertForbidden();
        $this->actingAs($this->vendedor)->post('/gastos', [])->assertForbidden();
        $this->assertSame(0, Venta::count());
    }

    #[Test]
    public function registra_una_venta_a_credito_a_su_nombre(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Tienda Yire']);

        $this->actingAs($this->vendedor)->get('/vendedor/ventas/crear')->assertOk()
            ->assertSee('id="cliente_buscar"', false)
            ->assertSee(route('vendedor.clientes.create'), false);

        $respuesta = $this->actingAs($this->vendedor)->post('/vendedor/ventas', [
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(15)->toDateString(),
            'total' => 150000,
            'abono_inicial' => 50000,
            'metodo_pago' => 'nequi',
            'observaciones' => '10 paquetes de comino',
        ]);

        $venta = Venta::firstOrFail();
        $respuesta->assertRedirect(route('vendedor.ventas.show', $venta));
        $this->assertSame($this->vendedor->id, $venta->user_id);
        $this->assertSame(Venta::FORMA_CREDITO, $venta->forma_pago);
        $this->assertSame(100000.0, $venta->saldo());
        $this->assertSame(now()->addDays(15)->toDateString(), $venta->fecha_vencimiento->toDateString());
        $this->assertSame('nequi', PagoVenta::firstOrFail()->metodo);

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.show', $venta))->assertOk()
            ->assertSee('Tienda Yire')
            ->assertSee('10 paquetes de comino')
            ->assertSee('$100.000');
    }

    #[Test]
    public function la_venta_sin_abono_queda_debiendo_todo_y_valida_los_datos(): void
    {
        $cliente = Cliente::factory()->create();

        $this->actingAs($this->vendedor)->post('/vendedor/ventas', [
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'fecha_vencimiento' => now()->addDays(30)->toDateString(),
            'total' => 80000,
        ])->assertSessionHasNoErrors();
        $this->assertSame(80000.0, Venta::firstOrFail()->saldo());

        // Sin cliente ni total
        $this->actingAs($this->vendedor)->from('/vendedor/ventas/crear')->post('/vendedor/ventas', [
            'fecha' => now()->toDateString(),
        ])->assertRedirect('/vendedor/ventas/crear')->assertSessionHasErrors(['cliente_id', 'total']);

        // Con saldo y sin vencimiento: lo rechaza el servicio
        $this->actingAs($this->vendedor)->from('/vendedor/ventas/crear')->post('/vendedor/ventas', [
            'cliente_id' => $cliente->id, 'fecha' => now()->toDateString(), 'total' => 5000,
        ])->assertRedirect('/vendedor/ventas/crear')->assertSessionHas('error');

        $this->assertSame(1, Venta::count());
    }

    #[Test]
    public function ve_solo_sus_ventas_y_su_cartera(): void
    {
        $otro = User::factory()->vendedor()->create();
        $mio = Cliente::factory()->create(['nombre' => 'Cliente Mío']);
        $ajeno = Cliente::factory()->create(['nombre' => 'Cliente Ajeno']);

        $mia = $this->ventaDe($this->vendedor, $mio, 100000, 0, now()->subDays(2)->toDateString()); // vencida
        $pagada = $this->ventaDe($this->vendedor, $mio, 30000, 30000);
        $deOtro = $this->ventaDe($otro, $ajeno, 70000);

        $this->actingAs($this->vendedor)->get('/vendedor/ventas')->assertOk()
            ->assertSee($mia->numero)->assertSee($pagada->numero)->assertDontSee('Cliente Ajeno');

        $this->actingAs($this->vendedor)->get('/vendedor/ventas?estado=vencida')->assertOk()
            ->assertSee($mia->numero)->assertDontSee($pagada->numero);

        $this->actingAs($this->vendedor)->get('/vendedor/cartera')->assertOk()
            ->assertSee($mia->numero)->assertDontSee($pagada->numero)->assertDontSee('Cliente Ajeno')
            ->assertSee('$100.000');

        $this->actingAs($this->vendedor)->get('/vendedor')->assertOk()->assertSee('$100.000');

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.show', $deOtro))->assertNotFound();
    }

    #[Test]
    public function registra_una_venta_de_contado_que_queda_pagada(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Tienda Contado']);

        $respuesta = $this->actingAs($this->vendedor)->post('/vendedor/ventas', [
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'total' => 60000,
            'forma_pago' => 'contado',
            'metodo_pago' => 'transferencia',
            'referencia_pago' => 'TRX-123',
        ]);

        $venta = Venta::firstOrFail();
        $respuesta->assertRedirect(route('vendedor.ventas.show', $venta));
        $this->assertSame($this->vendedor->id, $venta->user_id);
        $this->assertSame(Venta::FORMA_CONTADO, $venta->forma_pago);
        $this->assertSame(0.0, $venta->saldo());
        $this->assertTrue($venta->estaPagada());
        $this->assertNull($venta->fecha_vencimiento);

        $pago = PagoVenta::firstOrFail();
        $this->assertSame(60000.0, (float) $pago->monto);
        $this->assertSame('transferencia', $pago->metodo);
        $this->assertSame('TRX-123', $pago->referencia);
        $this->assertSame($this->vendedor->id, $pago->user_id);

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.show', $venta))->assertOk()
            ->assertSee('Tienda Contado')
            ->assertSee('Contado')
            ->assertSee('Pagada')
            ->assertDontSee(route('vendedor.ventas.abonos.create', $venta), false);

        // La venta de contado no aparece en la cartera
        $this->actingAs($this->vendedor)->get('/vendedor/cartera')->assertOk()
            ->assertDontSee($venta->numero);
    }

    #[Test]
    public function registra_abonos_a_su_venta(): void
    {
        $cliente = Cliente::factory()->create(['nombre' => 'Tienda Abonos']);
        $venta = $this->ventaDe($this->vendedor, $cliente, 100000);

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.show', $venta))->assertOk()
            ->assertSee(route('vendedor.ventas.abonos.create', $venta), false);

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.abonos.crear', $venta))->assertOk()
            ->assertSee('Registrar Abono')
            ->assertSee(route('vendedor.ventas.abonos.store', $venta), false);

        $respuesta = $this->actingAs($this->vendedor)->post(route('vendedor.ventas.abonos.store', $venta), [
            'monto' => 40000,
            'metodo' => 'efectivo',
            'nota' => 'Pago parcial',
        ]);

        $respuesta->assertRedirect(route('vendedor.ventas.show', $venta));
        $this->assertSame(60000.0, $venta->fresh()->saldo());

        $pago = PagoVenta::firstOrFail();
        $this->assertSame(40000.0, (float) $pago->monto);
        $this->assertSame('efectivo', $pago->metodo);
        $this->assertSame($this->vendedor->id, $pago->user_id);
        $this->assertSame('Pago parcial', $pago->nota);

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.show', $venta))->assertOk()
            ->assertSee('$60.000');

        // Completa el pago: la venta queda pagada y ya no ofrece abonar
        $this->actingAs($this->vendedor)->post(route('vendedor.ventas.abonos.store', $venta), [
            'monto' => 60000,
            'metodo' => 'transferencia',
        ])->assertRedirect(route('vendedor.ventas.show', $venta));

        $this->assertSame(0.0, $venta->fresh()->saldo());
        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.show', $venta))->assertOk()
            ->assertSee('Pagada')
            ->assertDontSee(route('vendedor.ventas.abonos.create', $venta), false);
    }

    #[Test]
    public function rechaza_abonos_invalidos(): void
    {
        $cliente = Cliente::factory()->create();
        $venta = $this->ventaDe($this->vendedor, $cliente, 100000);

        // Supera el saldo
        $this->actingAs($this->vendedor)->from(route('vendedor.ventas.abonos.crear', $venta))
            ->post(route('vendedor.ventas.abonos.store', $venta), ['monto' => 150000, 'metodo' => 'efectivo'])
            ->assertRedirect(route('vendedor.ventas.abonos.crear', $venta))
            ->assertSessionHas('error');
        $this->assertSame(0, PagoVenta::count());

        // Sin monto ni método
        $this->actingAs($this->vendedor)->from(route('vendedor.ventas.abonos.crear', $venta))
            ->post(route('vendedor.ventas.abonos.store', $venta), [])
            ->assertSessionHasErrors(['monto', 'metodo']);

        // Venta anulada
        $venta->update(['estado' => Venta::ESTADO_ANULADA]);
        $this->actingAs($this->vendedor)->from(route('vendedor.ventas.abonos.crear', $venta))
            ->post(route('vendedor.ventas.abonos.store', $venta), ['monto' => 1000, 'metodo' => 'efectivo'])
            ->assertSessionHas('error');
        $this->assertSame(0, PagoVenta::count());
    }

    #[Test]
    public function no_puede_abonar_ventas_de_otro_vendedor(): void
    {
        $otro = User::factory()->vendedor()->create();
        $venta = $this->ventaDe($otro, Cliente::factory()->create(), 50000);

        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.abonos.crear', $venta))->assertNotFound();

        $this->actingAs($this->vendedor)
            ->post(route('vendedor.ventas.abonos.store', $venta), ['monto' => 10000, 'metodo' => 'efectivo'])
            ->assertNotFound();

        $this->assertSame(0, PagoVenta::count());
    }

    #[Test]
    public function crea_un_cliente_y_vuelve_a_la_venta_con_el_cliente_elegido(): void
    {
        $this->actingAs($this->vendedor)->get('/vendedor/clientes/crear')->assertOk();

        $this->actingAs($this->vendedor)->post('/vendedor/clientes', [
            'nombre' => 'Granero La Paz', 'local' => 'Granero', 'ciudad' => 'Pailitas', 'telefono' => '3001112233',
        ])->assertRedirect(route('vendedor.ventas.create', ['cliente_id' => Cliente::firstOrFail()->id]));

        $cliente = Cliente::firstOrFail();
        $this->actingAs($this->vendedor)->get(route('vendedor.ventas.create', ['cliente_id' => $cliente->id]))->assertOk()
            ->assertSee('name="cliente_id" value="'.$cliente->id.'"', false);

        $this->actingAs($this->vendedor)->from('/vendedor/clientes/crear')->post('/vendedor/clientes', [])
            ->assertSessionHasErrors('nombre');
    }

    #[Test]
    public function un_vendedor_inactivo_no_puede_entrar_y_si_lo_desactivan_lo_saca(): void
    {
        $inactivo = User::factory()->vendedor()->inactivo()->create();

        $this->post('/login', ['email' => $inactivo->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Desactivado con la sesión abierta
        $this->actingAs($this->vendedor);
        $this->vendedor->update(['activo' => false]);
        $this->get('/vendedor')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    #[Test]
    public function el_admin_ve_quien_registro_la_venta(): void
    {
        $cliente = Cliente::factory()->create();
        $this->ventaDe($this->vendedor, $cliente, 20000);

        $this->actingAs(User::factory()->create())->get('/ventas')->assertOk()->assertSee('Carlos Vendedor');
    }
}
