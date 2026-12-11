<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\PagoVenta;
use App\Models\Venta;
use App\Services\ClienteService;
use App\Services\VentaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Módulo del vendedor: registra ventas a crédito, ve sus ventas y su cartera
 * y crea clientes. Solo ve las ventas que él registró (ventas.user_id).
 */
class VendedorController extends Controller
{
    public function __construct(
        protected VentaService $ventas,
        protected ClienteService $clientes,
    ) {}

    public function inicio(Request $request): View
    {
        $mes = $this->misVentas($request)
            ->where('estado', Venta::ESTADO_CONFIRMADA)
            ->whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()]);

        $pendientes = $this->misVentas($request)->conSaldo()->withSum('pagos', 'monto')->get();

        return view('vendedor.inicio', [
            'ventasMesTotal' => (float) (clone $mes)->sum('total'),
            'ventasMesCount' => (clone $mes)->count(),
            'carteraTotal' => round($pendientes->sum(fn (Venta $v) => $v->saldo()), 2),
            'carteraCount' => $pendientes->count(),
            'vencidas' => $pendientes->filter(fn (Venta $v) => $v->estaVencida())->count(),
            'recientes' => $this->misVentas($request)->with('cliente')->withSum('pagos', 'monto')
                ->latest('fecha')->latest('id')->limit(5)->get(),
        ]);
    }

    public function ventas(Request $request): View
    {
        $ventas = $this->misVentas($request)
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $term = '%'.$request->q.'%';
                $q->where(fn (Builder $sub) => $sub->where('numero', 'like', $term)
                    ->orWhereHas('cliente', fn (Builder $c) => $c->where('nombre', 'like', $term)->orWhere('local', 'like', $term)));
            })
            ->when($request->filled('estado'), fn (Builder $q) => $q->conEstadoPago((string) $request->estado))
            ->with('cliente')
            ->withSum('pagos', 'monto')
            ->latest('fecha')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('vendedor.ventas.index', [
            'ventas' => $ventas,
            'estados' => Venta::ESTADO_PAGO_LABELS,
        ]);
    }

    public function crearVenta(Request $request): View
    {
        return view('vendedor.ventas.create', [
            'clientes' => Cliente::orderBy('nombre')->get(),
            'metodos' => PagoVenta::METODOS,
            // Viene de «Nuevo cliente»: el cliente queda elegido
            'clienteId' => old('cliente_id', $request->query('cliente_id')),
        ]);
    }

    public function guardarVenta(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cliente_id' => ['required', 'exists:clientes,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:fecha'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'abono_inicial' => ['nullable', 'numeric', 'min:0'],
            'metodo_pago' => ['nullable', 'in:'.implode(',', array_keys(PagoVenta::METODOS))],
            'referencia_pago' => ['nullable', 'string', 'max:100'],
            'total' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
        ], [
            'cliente_id.required' => 'Elige el cliente de la venta.',
            'cliente_id.exists' => 'El cliente seleccionado no existe.',
            'fecha.required' => 'La fecha de la venta es obligatoria.',
            'fecha.before_or_equal' => 'La fecha de la venta no puede ser futura.',
            'fecha_vencimiento.after_or_equal' => 'El vencimiento no puede ser anterior a la fecha de la venta.',
            'total.required' => 'Indica el valor total de la venta.',
            'total.numeric' => 'El valor total debe ser un número.',
            'total.gt' => 'El valor total de la venta debe ser mayor a cero.',
        ]);

        try {
            // El vendedor solo registra ventas a crédito, a su nombre
            $venta = $this->ventas->crear([
                ...$data,
                'forma_pago' => Venta::FORMA_CREDITO,
                'user_id' => $request->user()->id,
            ]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('vendedor.ventas.show', $venta)
            ->with('success', "Venta {$venta->numero} a crédito registrada.");
    }

    public function verVenta(Request $request, Venta $venta): View
    {
        // Solo sus propias ventas
        abort_unless($venta->user_id === $request->user()->id, 404);

        $venta->load(['cliente', 'pagos' => fn ($q) => $q->orderBy('fecha')->orderBy('id')]);

        return view('vendedor.ventas.show', compact('venta'));
    }

    public function cartera(Request $request): View
    {
        $ventas = $this->misVentas($request)
            ->conSaldo()
            ->with('cliente')
            ->withSum('pagos', 'monto')
            ->orderByRaw('fecha_vencimiento is null')
            ->orderBy('fecha_vencimiento')
            ->orderBy('fecha')
            ->get();

        return view('vendedor.cartera', [
            'ventas' => $ventas,
            'total' => round($ventas->sum(fn (Venta $v) => $v->saldo()), 2),
            'vencidas' => $ventas->filter(fn (Venta $v) => $v->estaVencida())->count(),
        ]);
    }

    public function crearCliente(): View
    {
        return view('vendedor.clientes.create');
    }

    public function guardarCliente(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'local' => ['nullable', 'string', 'max:120'],
            'ciudad' => ['nullable', 'string', 'max:120'],
            'telefono' => ['nullable', 'string', 'max:30'],
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
        ]);

        $cliente = $this->clientes->crear($data);

        return redirect()->route('vendedor.ventas.create', ['cliente_id' => $cliente->id])
            ->with('success', "Cliente {$cliente->nombre} registrado. Ya puedes registrar su venta.");
    }

    /** Ventas registradas por el usuario autenticado. */
    private function misVentas(Request $request): Builder
    {
        return Venta::query()->where('user_id', $request->user()->id);
    }
}
