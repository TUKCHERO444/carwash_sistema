<?php

namespace App\Models;

use App\Support\RoleNames;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'activo',
        'status',
        'email_verified_at',
        'password_changed_at',
        'failed_attempts',
        'locked_until',
        'last_login_at',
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
            'password_changed_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * Vínculo 1:1 con la ficha comercial del cliente (zona /cuenta/*).
     */
    public function customerLink(): HasOne
    {
        return $this->hasOne(CustomerUserLink::class);
    }

    /**
     * Fichas comerciales vinculadas (hoy 1:1; preparado para N:M futuro).
     */
    public function clientes(): BelongsToMany
    {
        return $this->belongsToMany(Cliente::class, 'customer_user_links')
            ->withPivot('estado', 'rol')
            ->withTimestamps();
    }

    /**
     * Tokens de un solo uso emitidos para esta cuenta.
     */
    public function oneTimeTokens(): HasMany
    {
        return $this->hasMany(OneTimeToken::class);
    }

    /**
     * Identidades externas vinculadas (Google OIDC).
     */
    public function socialIdentities(): HasMany
    {
        return $this->hasMany(SocialIdentity::class);
    }

    /**
     * Carrito de cotización (zona /cuenta/carrito, 1:1).
     */
    public function carrito(): HasOne
    {
        return $this->hasOne(Carrito::class);
    }

    /**
     * ¿La cuenta puede iniciar sesión en la zona pública?
     */
    public function puedeAccederCuenta(): bool
    {
        if (! $this->activo || $this->status !== 'ACTIVE' || ! $this->hasVerifiedEmail()) {
            return false;
        }

        if ($this->locked_until !== null && $this->locked_until->isFuture()) {
            return false;
        }

        return true;
    }

    /**
     * Indica si la cuenta pertenece exclusivamente al portal de clientes.
     *
     * Un usuario con roles de panel (aunque también tenga Cliente) sigue
     * siendo una cuenta del panel. Coincide con la regla de redirección de
     * LoginController y DashboardController.
     */
    public function esCuentaWeb(): bool
    {
        return $this->hasRole(RoleNames::CLIENTE)
            && $this->roles->pluck('name')->diff([RoleNames::CLIENTE])->isEmpty();
    }

    public function estaBloqueado(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /**
     * Indica si el usuario tiene operaciones registradas que impiden borrarlo.
     *
     * Las FK `restrict` de ventas, compras, caja, inventario, devoluciones y
     * auditoría protegen la trazabilidad. Cuando existe al menos un vínculo,
     * la UI ofrece desactivar la cuenta en lugar de eliminarla.
     */
    public function tieneOperacionesVinculadas(): bool
    {
        return Venta::where('user_id', $this->id)->exists()
            || Compra::where('user_id', $this->id)->exists()
            || Caja::where('user_id', $this->id)
                ->orWhere('arqueo_user_id', $this->id)
                ->orWhere('conteo_user_id', $this->id)
                ->exists()
            || EgresoCaja::where('user_id', $this->id)->exists()
            || MovimientoKardex::where('usuario_id', $this->id)->exists()
            || AjusteInventario::where('user_id', $this->id)->exists()
            || DevolucionVenta::where('user_id', $this->id)->exists()
            || CajaConciliacion::where('user_id', $this->id)->exists()
            || RegistroAuditoria::where('usuario_id', $this->id)->exists();
    }

    /**
     * Estado de la cuenta web, en el mismo orden de prioridad que la UI:
     * inactiva, bloqueada, pendiente de verificación o activa.
     */
    public function estadoCuentaWeb(): string
    {
        if (! $this->activo) {
            return 'inactiva';
        }

        if ($this->estaBloqueado()) {
            return 'bloqueada';
        }

        if ($this->status === 'PENDING_EMAIL_VERIFICATION' || ! $this->hasVerifiedEmail()) {
            return 'pendiente';
        }

        return 'activa';
    }

    public function etiquetaEstadoCuentaWeb(): string
    {
        return match ($this->estadoCuentaWeb()) {
            'activa' => 'Activa',
            'pendiente' => 'Pendiente',
            'bloqueada' => 'Bloqueada',
            'inactiva' => 'Inactiva',
            default => 'Sin cuenta',
        };
    }

    /**
     * Filtro de estados de cuenta web usado por el listado de Clientes.
     * Los estados son mutuamente excluyentes y respetan la prioridad de la UI.
     */
    public function scopeEstadoCuentaWeb(Builder $query, string $estado): Builder
    {
        return match ($estado) {
            'activa' => $query
                ->where('activo', true)
                ->where('status', 'ACTIVE')
                ->whereNotNull('email_verified_at')
                ->where(fn (Builder $q) => $q->whereNull('locked_until')->orWhere('locked_until', '<=', now())),
            'pendiente' => $query
                ->where('activo', true)
                ->where(fn (Builder $q) => $q->whereNull('locked_until')->orWhere('locked_until', '<=', now()))
                ->where(fn (Builder $q) => $q->whereNull('email_verified_at')->orWhere('status', 'PENDING_EMAIL_VERIFICATION')),
            'inactiva' => $query->where('activo', false),
            'bloqueada' => $query
                ->where('activo', true)
                ->where('locked_until', '>', now()),
            default => $query,
        };
    }

    public function tieneGoogle(): bool
    {
        if ($this->relationLoaded('socialIdentities')) {
            return $this->socialIdentities
                ->contains(fn (SocialIdentity $identidad) => $identidad->provider === SocialIdentity::PROVIDER_GOOGLE);
        }

        return $this->socialIdentities()
            ->where('provider', SocialIdentity::PROVIDER_GOOGLE)
            ->exists();
    }
}
