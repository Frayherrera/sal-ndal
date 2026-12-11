<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Usuarios del sistema (administradores y vendedores). No se borran porque las
 * ventas los referencian: se desactivan.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('usuarios.index', [
            'usuarios' => User::withCount('ventas')->orderByDesc('activo')->orderBy('rol')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.create', ['usuario' => new User(['rol' => User::ROL_VENDEDOR, 'activo' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validar($request);

        $usuario = User::create($data);

        return redirect()->route('usuarios.index')
            ->with('success', "Usuario {$usuario->name} creado como {$usuario->rolNombre()}.");
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.edit', compact('usuario'));
    }

    public function update(Request $request, User $usuario): RedirectResponse
    {
        $data = $this->validar($request, $usuario);

        // La contraseña solo cambia si se escribe una nueva
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $this->protegerAdministradores($request, $usuario, $data['rol'], (bool) $data['activo']);
        $usuario->update($data);

        return redirect()->route('usuarios.index')
            ->with('success', "Usuario {$usuario->name} actualizado.");
    }

    public function toggleActivo(Request $request, User $usuario): RedirectResponse
    {
        try {
            $this->protegerAdministradores($request, $usuario, $usuario->rol, ! $usuario->activo);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        $usuario->update(['activo' => ! $usuario->activo]);

        return back()->with('success', $usuario->activo
            ? "Usuario {$usuario->name} activado."
            : "Usuario {$usuario->name} desactivado: ya no podrá entrar.");
    }

    /**
     * Nadie se quita a sí mismo el acceso de administrador y siempre queda al menos un admin activo.
     */
    private function protegerAdministradores(Request $request, User $usuario, string $rol, bool $activo): void
    {
        $pierdeAdmin = $usuario->esAdmin() && $usuario->activo && ($rol !== User::ROL_ADMIN || ! $activo);

        if (! $pierdeAdmin) {
            return;
        }

        if ($usuario->is($request->user())) {
            throw ValidationException::withMessages(['rol' => 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.']);
        }

        $otrosAdmins = User::where('rol', User::ROL_ADMIN)->where('activo', true)->whereKeyNot($usuario->id)->exists();

        if (! $otrosAdmins) {
            throw ValidationException::withMessages(['rol' => 'Debe quedar al menos un administrador activo.']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?User $usuario = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'activo' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo es obligatorio.',
            'email.email' => 'Escribe un correo válido.',
            'email.unique' => 'Ya existe un usuario con ese correo.',
            'rol.in' => 'Elige un rol válido.',
            'password.required' => 'Escribe una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        ]);

        // Campo oculto 0 + casilla 1; si no viene, queda activo
        $data['activo'] = (bool) ($data['activo'] ?? true);
        $data['email'] = mb_strtolower(trim($data['email']));

        return $data;
    }
}
