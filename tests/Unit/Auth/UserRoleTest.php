<?php

namespace Tests\Unit\Auth;

use App\Models\User;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    public function test_admin_role_helpers_return_expected_values(): void
    {
        $user = new User(['rol' => 'admin']);

        $this->assertTrue($user->esAdmin());
        $this->assertFalse($user->esReclutador());
        $this->assertTrue($user->puedeFirmar());
    }

    public function test_reclutador_role_helpers_return_expected_values(): void
    {
        $user = new User(['rol' => 'reclutador']);

        $this->assertFalse($user->esAdmin());
        $this->assertTrue($user->esReclutador());
        $this->assertFalse($user->puedeFirmar());
        $this->assertTrue($user->puedeGestionarPostulaciones());
    }

    public function test_unknown_role_cannot_sign(): void
    {
        $user = new User(['rol' => 'consulta']);

        $this->assertFalse($user->esAdmin());
        $this->assertFalse($user->esReclutador());
        $this->assertFalse($user->puedeFirmar());
        $this->assertFalse($user->puedeGestionarPostulaciones());
    }
}
