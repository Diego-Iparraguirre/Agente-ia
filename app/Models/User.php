<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Demo\CuentaDemo;
use App\Services\Plan\PlanOrganizacion;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'rol'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROL_ADMIN = 'admin';

    public const ROL_RECLUTADOR = 'reclutador';

    /**
     * Roles that can be assigned from Configuración › Usuarios y permisos.
     *
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROL_ADMIN => 'Administrador',
        self::ROL_RECLUTADOR => 'Reclutador',
    ];

    protected $attributes = [
        'activo' => true,
        'es_demo' => false,
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'es_demo' => 'boolean',
        ];
    }

    /**
     * Display name, or "Desconocido" when the account has none.
     */
    public function nombreVisible(): string
    {
        $nombre = trim((string) $this->name);

        return $nombre !== '' ? $nombre : 'Desconocido';
    }

    public function rolEtiqueta(): string
    {
        return self::ROLES[$this->rol] ?? 'Sin rol';
    }

    /**
     * Whether the account can sign in (logical deactivation keeps the record).
     */
    public function estaActivo(): bool
    {
        return $this->activo !== false;
    }

    /**
     * Permission matrix shown in Configuración, derived from the real authorization helpers
     * so it can never drift from what the system actually enforces.
     *
     * @return array<string, array<string, bool>> permission label => [role => allowed]
     */
    public static function matrizPermisos(): array
    {
        $permisos = [
            'Firmar requerimientos y emitir actas' => fn (self $u): bool => $u->puedeFirmar(),
            'Eliminar requerimientos pendientes' => fn (self $u): bool => $u->esAdmin(),
            'Contratar planes y descargar comprobantes' => fn (self $u): bool => $u->puedeGestionarPlan(),
            'Editar datos de la empresa y gestionar usuarios' => fn (self $u): bool => $u->puedeGestionarUsuarios(),
            'Operar el pipeline (CV, LinkedIn, contratar)' => fn (self $u): bool => $u->puedeGestionarPostulaciones(),
            'Crear y editar requerimientos y empleados' => fn (self $u): bool => true,
        ];

        $matriz = [];

        foreach ($permisos as $etiqueta => $comprobar) {
            foreach (array_keys(self::ROLES) as $rol) {
                $matriz[$etiqueta][$rol] = $comprobar(new self(['rol' => $rol]));
            }
        }

        return $matriz;
    }

    /**
     * Determine whether the user can manage accounts, roles and access.
     */
    public function puedeGestionarUsuarios(): bool
    {
        return $this->esAdmin() && ! $this->esDemo();
    }

    /**
     * Determine whether the user can administer the system settings
     * (catalogs, AI integrations, security, data retention and audit log).
     */
    public function puedeAdministrarSistema(): bool
    {
        return $this->esAdmin() && ! $this->esDemo();
    }

    /**
     * Determine whether this user is a member of the Dinamite Team vendor staff.
     * Only on the vendor sales site, and only for e-mails listed in
     * `services.ventas.administradores`; customer admins never qualify.
     */
    public function esEquipoDinamite(): bool
    {
        return config('app.sitio_venta') === true
            && $this->puedeAdministrarSistema()
            && in_array(strtolower((string) $this->email), config('services.ventas.administradores', []), true);
    }

    /**
     * Determine whether the user can see the contact requests of the landing page.
     */
    public function puedeVerSolicitudesContacto(): bool
    {
        return $this->esEquipoDinamite();
    }

    /**
     * Determine whether the user has the admin role.
     */
    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    /**
     * Determine whether the user has the recruiter role.
     */
    public function esReclutador(): bool
    {
        return $this->rol === self::ROL_RECLUTADOR;
    }

    /**
     * Determine whether the user is allowed to sign requirements and closing acts.
     * Only administrators can sign.
     */
    public function puedeFirmar(): bool
    {
        return $this->esAdmin();
    }

    /**
     * Determine whether this is the public demo account of the landing page.
     */
    public function esDemo(): bool
    {
        return $this->es_demo === true;
    }

    /**
     * Determine whether the AI agents are available for this user.
     * The subscription is global, so every user shares the plan answer; the demo
     * account uses them with a daily quota per visitor instead (checked per agent
     * by the `agentes` middleware), as long as any agent has uses left.
     */
    public function tieneAgentes(): bool
    {
        if ($this->esDemo()) {
            return array_sum(app(CuentaDemo::class)->resumenUsos(request())) > 0;
        }

        return app(PlanOrganizacion::class)->permiteAgentes();
    }

    /**
     * Determine whether the user can contract or change the organization plan.
     */
    public function puedeGestionarPlan(): bool
    {
        return $this->esAdmin() && ! $this->esDemo();
    }

    /**
     * Determine whether the user can delete or disable records (requirements,
     * employees, hirings). The demo account never can.
     */
    public function puedeEliminarDatos(): bool
    {
        return ! $this->esDemo();
    }

    /**
     * Determine whether the user can operate the recruitment pipeline.
     */
    public function puedeGestionarPostulaciones(): bool
    {
        return $this->esAdmin() || $this->esReclutador();
    }
}
