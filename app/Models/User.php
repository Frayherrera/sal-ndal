<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROL_ADMIN = 'admin';

    public const ROL_VENDEDOR = 'vendedor';

    public const ROLES = [
        self::ROL_ADMIN => 'Administrador',
        self::ROL_VENDEDOR => 'Vendedor',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'activo',
    ];

    /** Sin rol (registro recién creado en memoria) cuenta como administrador, igual que el default de la BD. */
    protected $attributes = [
        'rol' => self::ROL_ADMIN,
        'activo' => true,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    /** Ventas registradas por este usuario (como vendedor). */
    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public function esVendedor(): bool
    {
        return $this->rol === self::ROL_VENDEDOR;
    }

    public function rolNombre(): string
    {
        return self::ROLES[$this->rol] ?? $this->rol;
    }

    /** Nombre de la ruta de inicio según el rol. */
    public function rutaInicio(): string
    {
        return $this->esVendedor() ? 'vendedor.inicio' : 'gestion';
    }
}
