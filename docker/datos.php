<?php

/*
 * Loads the demo data before the server starts. Only runs when the variable
 * DEMO_CLAVE_ADMIN exists, and replaces the default seeder passwords with it,
 * so the public address never accepts them.
 */

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$clave = (string) getenv('DEMO_CLAVE_ADMIN');

if (strlen($clave) < 12) {
    fwrite(STDERR, "DEMO_CLAVE_ADMIN debe tener al menos 12 caracteres.\n");
    exit(1);
}

if (User::query()->doesntExist()) {
    DB::transaction(function () use ($clave): void {
        Artisan::call('db:seed', ['--force' => true]);

        User::query()
            ->whereIn('email', ['admin@example.com', 'dinamite@example.com'])
            ->get()
            ->each(fn (User $usuario) => $usuario->forceFill(['password' => $clave])->save());
    });

    echo "Datos base cargados.\n";
}

// Running it again only generates the PDFs lost when the container restarted.
Artisan::call('db:seed', ['--class' => 'DatosEjemploSeeder', '--force' => true]);

echo "Datos de ejemplo listos.\n";
