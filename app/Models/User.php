<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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
        ];
    }

    /**
     * Determine whether the user has the admin role.
     */
    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    /**
     * Determine whether the user has the recruiter role.
     */
    public function esReclutador(): bool
    {
        return $this->rol === 'reclutador';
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
     * Determine whether the organization plan unlocks the AI agents for this user.
     * The subscription is global, so every user shares the same answer.
     */
    public function tieneAgentes(): bool
    {
        return app(PlanOrganizacion::class)->permiteAgentes();
    }

    /**
     * Determine whether the user can contract or change the organization plan.
     */
    public function puedeGestionarPlan(): bool
    {
        return $this->esAdmin();
    }

    /**
     * Determine whether the user can operate the recruitment pipeline.
     */
    public function puedeGestionarPostulaciones(): bool
    {
        return $this->esAdmin() || $this->esReclutador();
    }
}
