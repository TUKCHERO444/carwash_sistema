<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\PasswordSegura;
use App\Services\AdministratorProtectionService;
use App\Services\AuditService;
use App\Support\FiltrosListado;
use App\Support\RoleNames;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Solo letras (con acentos españoles y ñ) y espacios internos simples.
     * Rechaza números, símbolos y espacios dobles.
     */
    private const SOLO_LETRAS_RULE = 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    private const MENSAJES_PASSWORD = [
        'password.required' => 'La contraseña es obligatoria.',
        'password.string' => 'La contraseña debe ser texto.',
        'password.confirmed' => 'La confirmación de la contraseña no coincide.',
    ];

    public function __construct(
        private AuditService $auditService,
        private AdministratorProtectionService $administratorProtection,
    ) {}

    /**
     * Listado de usuarios con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);
        $this->validarFiltros($request);

        $users = FiltrosListado::orden(
            $this->aplicarFiltros(User::with(['roles.permissions', 'permissions']), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->paginate(10)->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => $this->roles(),
        ]);
    }

    /**
     * Búsqueda AJAX del listado de usuarios.
     */
    public function buscar(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(User::with(['roles.permissions', 'permissions']), $request);
        $total = (clone $query)->count();

        $users = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $users->count(),
            'truncado' => $total > $users->count(),
            'html' => view('users.partials.filas', compact('users'))->render(),
            'html_tarjetas' => view('users.partials.tarjetas', compact('users'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'rol' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'email_verificado' => ['nullable', 'in:0,1'],
            'bloqueado' => ['nullable', 'in:0,1'],
            'orden' => ['nullable', 'in:nombre_asc,nombre_desc,ultimo_acceso_desc'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($request->filled('rol'),
                fn (Builder $q) => $q->whereHas('roles',
                    fn (Builder $role) => $role->where('name', $request->string('rol')->toString())))
            ->when($request->input('estado') === 'activo', fn (Builder $q) => $q->where('activo', true))
            ->when($request->input('estado') === 'inactivo', fn (Builder $q) => $q->where('activo', false))
            ->when($request->filled('email_verificado'),
                fn (Builder $q) => $request->boolean('email_verificado')
                    ? $q->whereNotNull('email_verified_at')
                    : $q->whereNull('email_verified_at'))
            ->when($request->filled('bloqueado'),
                fn (Builder $q) => $request->boolean('bloqueado')
                    ? $q->where('locked_until', '>', now())
                    : $q->where(function (Builder $libre) {
                        $libre->whereNull('locked_until')->orWhere('locked_until', '<=', now());
                    }));
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'nombre_asc' => fn (Builder $q) => $q->orderBy('name')->orderBy('id'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('name')->orderByDesc('id'),
            'ultimo_acceso_desc' => fn (Builder $q) => $q->orderByDesc('last_login_at')->orderBy('name'),
        ];
    }

    /**
     * @return Collection<int, string>
     */
    private function roles()
    {
        return Role::orderBy('name')->pluck('name');
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        $roles = $this->rolesParaFormulario();

        return view('users.create', compact('roles'));
    }

    /**
     * Store a newly created user in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $request->validate([
            'name' => ['required', 'string', 'max:20', self::SOLO_LETRAS_RULE],
            'email' => ['required', 'string', 'email:rfc', 'max:100', 'unique:users'],
            'password' => $this->reglasPassword($request),
            'role' => ['required', 'string', Rule::in($this->rolesAsignables()->pluck('name')->all())],
        ], self::MENSAJES_PASSWORD);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->syncRoles([$request->role]);

        $this->auditService->registrar($user, 'asignar rol', null, ['rol' => $request->role]);

        return redirect()->route('users.index')
            ->with('success', 'Usuario creado correctamente.');
    }

    /**
     * Show the form for editing an existing user.
     */
    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $roles = $this->rolesParaFormulario($user);

        return view('users.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified user in the database.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $esPropio = $user->is(auth()->user());
        $rolesAntes = $user->getRoleNames()->sort()->values()->all();

        $request->validate([
            'name' => ['required', 'string', 'max:20', self::SOLO_LETRAS_RULE],
            'email' => ['required', 'string', 'email:rfc', 'max:100', 'unique:users,email,'.$user->id],
            'password' => $this->reglasPassword($request, $user),
            'role' => $esPropio
                ? ['nullable', 'string']
                : ['required', 'string', Rule::in($this->rolesAsignables()->pluck('name')->all())],
        ], self::MENSAJES_PASSWORD);

        if ($esPropio && $request->filled('role') && ! in_array($request->role, $rolesAntes, true)) {
            throw ValidationException::withMessages([
                'role' => 'No puedes cambiar tu propio rol.',
            ]);
        }

        if (! $esPropio) {
            $quitaAdministrador = in_array(RoleNames::ADMINISTRADOR, $rolesAntes, true)
                && $request->role !== RoleNames::ADMINISTRADOR;

            if ($quitaAdministrador && $this->administratorProtection->esAdministradorCritico($user)) {
                throw ValidationException::withMessages([
                    'role' => 'No puedes quitar el rol al último Administrador.',
                ]);
            }
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if (! empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if (! $esPropio) {
            $user->syncRoles([$request->role]);

            $rolesDespues = $user->getRoleNames()->sort()->values()->all();

            if ($rolesAntes !== $rolesDespues) {
                $this->auditService->registrar(
                    $user,
                    'cambiar rol',
                    ['roles' => $rolesAntes],
                    ['roles' => $rolesDespues]
                );
            }
        }

        return redirect()->route('users.index')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    /**
     * Remove the specified user from the database.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return redirect()->route('users.index')
                ->with('error', 'No puedes eliminar tu propio usuario.');
        }

        Gate::authorize('delete', $user);

        if ($this->administratorProtection->esAdministradorCritico($user)) {
            return redirect()->route('users.index')
                ->with('error', 'No puedes eliminar al último Administrador.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }

    /**
     * @return array<int, mixed>
     */
    private function reglasPassword(Request $request, ?User $user = null): array
    {
        $name = $request->input('name');
        $email = $request->input('email');

        return [
            $user === null ? 'required' : 'nullable',
            ...($user === null ? [] : ['sometimes']),
            'string',
            'confirmed',
            new PasswordSegura(
                $user,
                is_string($name) ? $name : null,
                is_string($email) ? $email : null,
            ),
        ];
    }

    private function rolesAsignables(): Collection
    {
        return $this->administratorProtection->rolesAsignablesPara(auth()->user());
    }

    /**
     * Roles que se ofrecen en el select del formulario de usuarios.
     * El rol Cliente se crea solo desde el registro público del portal, así que
     * no se ofrece aquí; se conserva únicamente si es el rol actual del usuario
     * editado, para no forzar un cambio de rol al guardar su cuenta.
     */
    private function rolesParaFormulario(?User $user = null): Collection
    {
        $roles = $this->rolesAsignables();

        if ($user !== null && $user->hasRole(RoleNames::CLIENTE)) {
            return $roles;
        }

        return $roles
            ->reject(fn ($role) => $role->name === RoleNames::CLIENTE)
            ->values();
    }
}
