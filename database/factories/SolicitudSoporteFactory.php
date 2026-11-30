<?php

namespace Database\Factories;

use App\Models\SolicitudSoporte;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SolicitudSoporte>
 */
class SolicitudSoporteFactory extends Factory
{
    protected $model = SolicitudSoporte::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fk_user' => User::factory(),
            'tipo' => fake()->randomElement(array_keys(SolicitudSoporte::TIPOS)),
            'asunto' => fake()->sentence(5),
            'mensaje' => fake()->paragraph(),
            'estado' => SolicitudSoporte::PENDIENTE,
        ];
    }

    public function atendido(): static
    {
        return $this->state([
            'estado' => SolicitudSoporte::ATENDIDO,
            'atendido_at' => now(),
        ]);
    }
}
