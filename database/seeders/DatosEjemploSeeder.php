<?php

namespace Database\Seeders;

use App\Models\ActaContratacion;
use App\Models\Auditoria;
use App\Models\CandidatoExterno;
use App\Models\Comprobante;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\OrigenCandidato;
use App\Models\Pago;
use App\Models\Persona;
use App\Models\Plan;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\SolicitudContacto;
use App\Models\User;
use App\Models\VisitaPagina;
use App\Services\Plan\EmisionComprobantes;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample data covering the last three months of recruitment activity, so the
 * dashboard, pipeline, hires and plan screens show realistic figures.
 * Run on demand: php artisan db:seed --class=DatosEjemploSeeder
 * Running it again only generates the PDFs that are missing.
 */
class DatosEjemploSeeder extends Seeder
{
    private const NOMBRES = [
        'Lucía', 'Mateo', 'Valeria', 'Santiago', 'Camila', 'Sebastián', 'Daniela', 'Diego', 'Fernanda', 'Joaquín',
        'Mariana', 'Gabriel', 'Ximena', 'Rodrigo', 'Andrea', 'Adrián', 'Sofía', 'Renzo', 'Alessandra', 'Gonzalo',
        'Paola', 'Bruno', 'Milagros', 'Piero', 'Rosa', 'Luis', 'Carmen', 'Jorge', 'Claudia', 'Miguel',
    ];

    private const APELLIDOS = [
        'Quispe', 'Flores', 'Huamán', 'Rojas', 'Mendoza', 'Vargas', 'Chávez', 'Castillo', 'Ramírez', 'Torres',
        'Gutiérrez', 'Espinoza', 'Sánchez', 'Díaz', 'Ramos', 'Salazar', 'Paredes', 'Cárdenas', 'Delgado', 'Villanueva',
        'Mamani', 'Córdova', 'Aguilar', 'Herrera', 'Medina', 'Silva', 'Ríos', 'Palacios', 'Benites', 'Zapata',
    ];

    private const TECNICAS = [
        'PHP', 'Laravel', 'JavaScript', 'Vue.js', 'React', 'MySQL', 'Python', 'Docker', 'Git', 'Excel avanzado',
        'Power BI', 'SAP', 'Contabilidad', 'Reclutamiento', 'Nómina', 'CRM', 'Negociación comercial', 'SQL',
    ];

    private const BLANDAS = [
        'Trabajo en equipo', 'Comunicación efectiva', 'Liderazgo', 'Proactividad', 'Resolución de problemas',
        'Adaptabilidad', 'Orientación a resultados', 'Empatía', 'Organización',
    ];

    private const USER_AGENT = 'Mozilla/5.0 (X11; Linux x86_64; rv:160.0) Gecko/20100101 Firefox/160.0';

    private User $admin;

    /** @var array<string, int> */
    private array $origenes = [];

    /** @var array<string, true> */
    private array $nombresUsados = [];

    /** @var list<Persona> */
    private array $internosDisponibles = [];

    public function run(): void
    {
        if (Requerimiento::query()->exists()) {
            $this->command?->warn('Ya existen requerimientos: no se cargan los datos de ejemplo.');
            $this->completarDocumentos();

            if (! VisitaPagina::query()->exists()) {
                $this->crearVisitas();
            }

            return;
        }

        $admin = User::query()->where('es_demo', false)->where('rol', 'admin')->oldest('id')->first();

        if ($admin === null) {
            $this->command?->error('Primero ejecuta DatabaseSeeder (se necesita un administrador).');

            return;
        }

        $this->admin = $admin;
        mt_srand(2026);

        DB::transaction(function (): void {
            $this->origenes = OrigenCandidato::query()->pluck('id', 'nombre_origen')->all();

            foreach (['Ventas', 'Finanzas'] as $nombre) {
                Departamento::query()->firstOrCreate(['nombre_departamento' => $nombre]);
            }

            $this->crearEmpresa();
            $reclutadores = $this->crearEmpleados();
            $this->crearRequerimientos($reclutadores);
            $this->crearSuscripciones();
            $this->crearSolicitudesContacto();
            $this->crearVisitas();
        });

        $this->completarDocumentos();
        $this->command?->info('Datos de ejemplo de los últimos 3 meses cargados.');
    }

    /**
     * Generate the missing PDFs of signed requirements, closing acts and receipts, the same
     * way the application does when they are signed, issued or paid. Safe to run again.
     */
    private function completarDocumentos(): void
    {
        $disco = Storage::disk('local');
        $faltaArchivo = fn (?string $ruta): bool => $ruta === null || ! $disco->exists($ruta);
        $generados = 0;

        Requerimiento::query()
            ->whereHas('firmas')
            ->with(['empleado.persona', 'empleado.rol', 'departamento', 'modalidad'])
            ->get()
            ->filter(fn (Requerimiento $requerimiento): bool => $faltaArchivo($requerimiento->ruta_documento))
            ->each(function (Requerimiento $requerimiento) use ($disco, &$generados): void {
                $firma = $requerimiento->firmas()->with('user')->oldest('id')->first();
                $firma->setRelation('requerimiento', $requerimiento);
                $ruta = 'requerimientos/requerimiento_'.$requerimiento->getKey().'.pdf';

                $pdf = Pdf::loadView('requerimientos.pdf', [
                    'requerimiento' => $requerimiento,
                    'firma' => $firma,
                    'codigo' => $this->codigo($requerimiento),
                ])->setPaper('a4', 'portrait');
                $pdf->setOption('isRemoteEnabled', false);
                $pdf->setOption('isFontSubsettingEnabled', true);
                $disco->put($ruta, $pdf->output());

                $firma->timestamps = false;
                $firma->forceFill(['hash_archivo' => hash_file('sha256', $disco->path($ruta))])->save();
                $requerimiento->forceFill(['ruta_documento' => $ruta])->save();
                $generados++;
            });

        ActaContratacion::query()
            ->with(['user', 'requerimiento.empleado.persona', 'requerimiento.empleado.rol', 'requerimiento.departamento', 'requerimiento.modalidad'])
            ->get()
            ->filter(fn (ActaContratacion $acta): bool => $faltaArchivo($acta->ruta_documento))
            ->each(function (ActaContratacion $acta) use ($disco, &$generados): void {
                $requerimiento = $acta->requerimiento;
                $ids = collect($acta->contratados ?? [])->pluck('postulacion_id')->filter()->all();
                $contratados = Postulacion::query()
                    ->with(['persona', 'candidato', 'origen'])
                    ->when($ids !== [], fn ($consulta) => $consulta->whereKey($ids), fn ($consulta) => $consulta
                        ->where('fk_requerimiento', $requerimiento->getKey())
                        ->where('estado', Postulacion::ESTADO_CONTRATADO))
                    ->orderBy('id')
                    ->get();
                $ruta = 'actas/acta_'.$requerimiento->getKey().'_'.$acta->getKey().'.pdf';

                $pdf = Pdf::loadView('postulaciones.pdf.acta', [
                    'requerimiento' => $requerimiento,
                    'acta' => $acta,
                    'contratados' => $contratados,
                    'codigo' => 'ACT-'.str_pad((string) $requerimiento->getKey(), 5, '0', STR_PAD_LEFT),
                ])->setPaper('a4', 'portrait');
                $pdf->setOption('isRemoteEnabled', false);
                $pdf->setOption('isFontSubsettingEnabled', true);
                $disco->put($ruta, $pdf->output());

                $acta->timestamps = false;
                $acta->forceFill(['ruta_documento' => $ruta, 'hash_archivo' => hash_file('sha256', $disco->path($ruta))])->save();
                $generados++;
            });

        $emision = app(EmisionComprobantes::class);

        Comprobante::query()->get()
            ->filter(fn (Comprobante $comprobante): bool => $faltaArchivo($comprobante->ruta_documento))
            ->each(function (Comprobante $comprobante) use ($emision, &$generados): void {
                $emision->generarPdf($comprobante);
                $generados++;
            });

        $this->command?->info('PDFs generados: '.$generados.'.');
    }

    private function crearEmpresa(): void
    {
        $empresa = Empresa::guardarPerfil([
            'tipo_documento' => Empresa::RUC,
            'numero_documento' => '20612345678',
            'razon_social' => 'Andina Soluciones S.A.C.',
            'direccion' => 'Av. Javier Prado Este 1234, San Isidro, Lima',
            'correo' => 'administracion@andinasoluciones.pe',
        ]);

        $fecha = now()->subDays(92)->setTime(9, 15);
        $empresa->forceFill(['created_at' => $fecha, 'updated_at' => $fecha])->save();
        $this->auditar('configuracion.empresa', 'Registró los datos de la empresa', $fecha, $empresa);
    }

    /**
     * Create the internal staff and return the active recruiters.
     *
     * @return list<Empleado>
     */
    private function crearEmpleados(): array
    {
        $reclutadores = [];

        for ($i = 0; $i < 18; $i++) {
            $esReclutador = $i < 3;
            $incorporacion = now()->subDays(mt_rand(120, 900))->startOfDay();
            $persona = $this->crearPersona($this->habilidades());

            if ($i === 17) {
                $persona->forceFill(['celular' => null])->save();
            }

            $empleado = new Empleado([
                'fk_persona' => $persona->getKey(),
                'fk_rol' => $esReclutador ? Rol::RECLUTADOR : $this->rolColaborador(),
                'fec_incorporacion' => $incorporacion->toDateString(),
                'activo' => $i !== 16,
            ]);
            $empleado->created_at = $incorporacion;
            $empleado->updated_at = $incorporacion;
            $empleado->save();

            if ($esReclutador) {
                $reclutadores[] = $empleado;
            } elseif ($i < 16) {
                $this->internosDisponibles[] = $persona;
            }
        }

        return $reclutadores;
    }

    /**
     * @param  list<Empleado>  $reclutadores
     */
    private function crearRequerimientos(array $reclutadores): void
    {
        $departamentos = Departamento::query()->pluck('id', 'nombre_departamento');
        $modalidades = Modalidad::query()->pluck('id', 'nombre_modalidad');

        // [título, departamento, modalidad, vacantes, días desde la firma, estado, días a la fecha límite]
        $especificaciones = [
            ['Desarrollador Backend PHP', 'Tecnología', 'Remoto', 2, 88, 'completo', -40],
            ['Analista de Recursos Humanos', 'Recursos Humanos', 'Presencial', 1, 84, 'finalizado', -50],
            ['Ejecutivo de Ventas Corporativas', 'Ventas', 'Híbrido', 3, 78, 'completo', -30],
            ['Asistente Contable', 'Finanzas', 'Presencial', 1, 70, 'completo', -25],
            ['Desarrollador Frontend Vue.js', 'Tecnología', 'Híbrido', 2, 62, 'firmado', -4],
            ['Analista de Datos', 'Tecnología', 'Remoto', 1, 55, 'finalizado', -10],
            ['Especialista en Reclutamiento', 'Recursos Humanos', 'Híbrido', 2, 41, 'firmado', 5],
            ['Supervisor de Ventas', 'Ventas', 'Presencial', 1, 30, 'completo', 20],
            ['Ingeniero DevOps', 'Tecnología', 'Remoto', 1, 21, 'firmado', 30],
            ['Analista Financiero', 'Finanzas', 'Híbrido', 2, 12, 'firmado', 45],
            ['Practicante de Marketing', 'Ventas', 'Presencial', 2, null, 'pendiente', 40],
            ['Soporte Técnico TI', 'Tecnología', 'Presencial', 1, null, 'pendiente', 35],
        ];

        foreach ($especificaciones as $indice => [$titulo, $departamento, $modalidad, $vacantes, $diasFirma, $estado, $diasLimite]) {
            $creado = now()->subDays(($diasFirma ?? mt_rand(1, 6)) + mt_rand(1, 3))->setTime(mt_rand(8, 17), mt_rand(0, 59));

            $requerimiento = Requerimiento::create([
                'titulo' => $titulo,
                'fecha_limite' => now()->addDays($diasLimite)->toDateString(),
                'fk_empleado' => $reclutadores[$indice % count($reclutadores)]->getKey(),
                'detalles' => [
                    'habilidades_tecnicas' => $this->elegir(self::TECNICAS, 3),
                    'habilidades_blandas' => $this->elegir(self::BLANDAS, 2),
                ],
                'estado' => 'pendiente',
                'cantidad_vacantes' => $vacantes,
                'fk_departamento' => $departamentos[$departamento],
                'fk_modalidad' => $modalidades[$modalidad],
            ]);

            $this->auditar('requerimiento.creado', 'Registró el requerimiento «'.$titulo.'» ('.$this->codigo($requerimiento).')', $creado, $requerimiento);

            if ($diasFirma === null) {
                continue;
            }

            $firmadoAt = now()->subDays($diasFirma)->setTime(mt_rand(9, 18), mt_rand(0, 59));
            $this->firmar($requerimiento, $firmadoAt);
            $this->crearPostulaciones($requerimiento, $firmadoAt, $estado);
        }
    }

    private function firmar(Requerimiento $requerimiento, Carbon $firmadoAt): void
    {
        $firma = new FirmaRequerimiento([
            'fk_requerimiento' => $requerimiento->getKey(),
            'fk_user' => $this->admin->getKey(),
            'hash' => hash('sha256', implode('|', [
                $requerimiento->getKey(),
                $requerimiento->titulo,
                $requerimiento->cantidad_vacantes,
                $requerimiento->fecha_limite?->format('Y-m-d') ?? '',
                $requerimiento->fk_departamento,
                $requerimiento->fk_empleado,
                json_encode($requerimiento->detalles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $this->admin->getKey(),
                '127.0.0.1',
                $firmadoAt->toIso8601String(),
            ])),
            'ip_origen' => '127.0.0.1',
        ]);
        $firma->created_at = $firmadoAt;
        $firma->updated_at = $firmadoAt;
        $firma->save();

        $requerimiento->update(['estado' => 'firmado']);
        $this->auditar('requerimiento.firmado', 'Firmó digitalmente el requerimiento «'.$requerimiento->titulo.'» ('.$this->codigo($requerimiento).')', $firmadoAt, $requerimiento);
    }

    /**
     * Build the pipeline of a signed requirement and leave it in its final state.
     */
    private function crearPostulaciones(Requerimiento $requerimiento, Carbon $firmadoAt, string $estadoFinal): void
    {
        $diasAbierto = max(2, (int) $firmadoAt->diffInDays(now()));
        $cantidad = mt_rand(4, 7) + $requerimiento->cantidad_vacantes;
        $internosUsados = [];
        $postulaciones = [];

        for ($i = 0; $i < $cantidad; $i++) {
            $postuladoAt = $firmadoAt->copy()->addDays(mt_rand(1, max(1, min(20, $diasAbierto - 1))))->setTime(mt_rand(8, 20), mt_rand(0, 59));
            $postulaciones[] = $this->crearPostulacion($requerimiento, $postuladoAt, $internosUsados);
        }

        usort($postulaciones, fn (Postulacion $a, Postulacion $b): int => $a->created_at <=> $b->created_at);

        $contratar = match ($estadoFinal) {
            'completo' => $requerimiento->cantidad_vacantes,
            'finalizado' => $requerimiento->cantidad_vacantes > 1 ? 1 : mt_rand(0, 1),
            default => $requerimiento->cantidad_vacantes - 1,
        };

        // The longest-open signed requirement had a hire who resigned and whose vacancy was reopened.
        $conRenuncia = $estadoFinal === 'firmado' && $firmadoAt->diffInDays(now()) > 55;

        $contratados = [];
        $ultimaContratacion = null;

        foreach ($postulaciones as $indice => $postulacion) {
            $esContratado = $indice < $contratar + ($conRenuncia ? 1 : 0);
            $evaluadoAt = $postulacion->created_at->copy()->addDays(mt_rand(1, 4));

            if (! $esContratado) {
                $estado = (mt_rand(1, 100) <= 45 && $evaluadoAt->lessThan(now())) ? Postulacion::ESTADO_EVALUADO : Postulacion::ESTADO_INICIAL;
                $this->guardarPostulacion($postulacion, ['estado' => $estado], $estado === Postulacion::ESTADO_EVALUADO ? $evaluadoAt : $postulacion->created_at);

                continue;
            }

            $contratadoAt = $evaluadoAt->copy()->addDays(mt_rand(2, 8))->setTime(mt_rand(9, 18), mt_rand(0, 59));

            if ($contratadoAt->greaterThan(now()->subDay())) {
                $contratadoAt = now()->subDays(1)->setTime(10, 0);
            }

            $this->contratar($postulacion, $contratadoAt);
            $contratados[] = $postulacion;
            $ultimaContratacion = $ultimaContratacion === null || $contratadoAt->greaterThan($ultimaContratacion) ? $contratadoAt : $ultimaContratacion;
        }

        if ($conRenuncia && $contratados !== []) {
            $renuncia = array_shift($contratados);
            $this->liberar($renuncia, 'renuncia', $renuncia->contratado_at->copy()->addDays(mt_rand(15, 25)), 'Renunció por una mejor oferta laboral.');
        }

        if ($estadoFinal === 'completo') {
            $requerimiento->update(['estado' => 'completo', 'completado_at' => $ultimaContratacion]);
            $this->emitirActa($requerimiento, $contratados, $ultimaContratacion->copy()->addHours(3));
        }

        if ($estadoFinal === 'finalizado') {
            $finalizadoAt = ($ultimaContratacion ?? $firmadoAt)->copy()->addDays(mt_rand(10, 20))->min(now()->subDay());
            $requerimiento->update([
                'estado' => Requerimiento::ESTADO_FINALIZADO,
                'finalizado_at' => $finalizadoAt,
                'completado_at' => $ultimaContratacion,
            ]);

            foreach ($contratados as $contratado) {
                $this->liberar($contratado, 'requerimiento_finalizado', $finalizadoAt, null);
            }

            $this->auditar('requerimiento.finalizacion', 'Finalizó el requerimiento «'.$requerimiento->titulo.'».', $finalizadoAt, $requerimiento);
        }
    }

    /**
     * @param  array<int, true>  $internosUsados
     */
    private function crearPostulacion(Requerimiento $requerimiento, Carbon $postuladoAt, array &$internosUsados): Postulacion
    {
        $azar = mt_rand(1, 100);
        $origen = $azar <= 25 ? OrigenCandidato::INTERNO : ($azar <= 65 ? OrigenCandidato::CV : OrigenCandidato::LINKEDIN);
        $datos = [
            'fk_requerimiento' => $requerimiento->getKey(),
            'fk_origen' => $this->origenes[$origen],
            'fec_postulacion' => $postuladoAt->toDateString(),
        ];

        $interno = $origen === OrigenCandidato::INTERNO
            ? collect($this->internosDisponibles)->first(fn (Persona $persona): bool => ! isset($internosUsados[$persona->getKey()]) && mt_rand(0, 2) === 0)
            : null;

        if ($interno !== null) {
            $internosUsados[$interno->getKey()] = true;
            $datos['fk_persona'] = $interno->getKey();
        } else {
            $origen = $origen === OrigenCandidato::INTERNO ? OrigenCandidato::CV : $origen;
            $candidato = $this->crearCandidato($origen, $postuladoAt->copy()->subMinutes(mt_rand(5, 90)));
            $datos['fk_origen'] = $this->origenes[$origen];
            $datos['fk_candidato'] = $candidato->getKey();
            $datos['enlace_perfil'] = $candidato->enlace_linkedin;
        }

        $postulacion = new Postulacion($datos);
        $this->guardarPostulacion($postulacion, [], $postuladoAt, $postuladoAt);

        return $postulacion;
    }

    /**
     * @param  array<string, mixed>  $atributos
     */
    private function guardarPostulacion(Postulacion $postulacion, array $atributos, Carbon $actualizado, ?Carbon $creado = null): void
    {
        $postulacion->forceFill($atributos);
        $postulacion->timestamps = false;

        if ($creado !== null) {
            $postulacion->created_at = $creado;
        }

        $postulacion->updated_at = $actualizado;
        $postulacion->save();
    }

    private function crearCandidato(string $origen, Carbon $fecha): CandidatoExterno
    {
        [$nombres, $apellidos] = $this->nombreUnico();
        $usuario = Str::slug($nombres.'-'.$apellidos);

        $candidato = new CandidatoExterno([
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'celular' => '9'.mt_rand(10000000, 99999999),
            'correo' => str_replace('-', '.', $usuario).'@gmail.com',
            'habilidades' => $this->habilidades(),
            'enlace_linkedin' => $origen === OrigenCandidato::LINKEDIN ? 'https://www.linkedin.com/in/'.$usuario : null,
        ]);
        $candidato->created_at = $fecha;
        $candidato->updated_at = $fecha;
        $candidato->save();

        return $candidato;
    }

    /**
     * Hire a candidate the same way the pipeline does: an external candidate becomes an employee.
     */
    private function contratar(Postulacion $postulacion, Carbon $contratadoAt): void
    {
        if ($postulacion->esExterna() && $postulacion->fk_persona === null) {
            $candidato = $postulacion->candidato;
            $persona = Persona::create([
                'nombres' => $candidato->nombres,
                'apellidos' => $candidato->apellidos,
                'celular' => $candidato->celular,
                'correo' => $candidato->correo,
                'habilidades' => $candidato->habilidades,
            ]);

            $empleado = new Empleado([
                'fk_persona' => $persona->getKey(),
                'fk_rol' => $this->rolColaborador(),
                'fec_incorporacion' => $contratadoAt->toDateString(),
                'activo' => true,
            ]);
            $empleado->created_at = $contratadoAt;
            $empleado->updated_at = $contratadoAt;
            $empleado->save();

            $candidato->timestamps = false;
            $candidato->forceFill([
                'fk_persona_contratada' => $persona->getKey(),
                'contratado_at' => $contratadoAt,
                'updated_at' => $contratadoAt,
            ])->save();

            $postulacion->fk_persona = $persona->getKey();
        }

        $this->guardarPostulacion($postulacion, [
            'estado' => Postulacion::ESTADO_CONTRATADO,
            'contratado_at' => $contratadoAt,
            'fin_contrato' => $this->finContrato(),
        ], $contratadoAt);

        $nombre = $postulacion->refresh()->postulante()?->nombre_completo ?? 'un candidato';
        $this->auditar('postulacion.contratacion', 'Contrató a '.$nombre.' para «'.$postulacion->requerimiento->titulo.'»', $contratadoAt, $postulacion);
    }

    /**
     * Varied contract ends: one already overdue, one ending within 15 days, the rest later.
     */
    private function finContrato(): string
    {
        static $asignados = 0;
        $asignados++;

        return match ($asignados) {
            2 => now()->subDays(3)->toDateString(),
            4 => now()->addDays(10)->toDateString(),
            default => now()->addDays(mt_rand(60, 330))->toDateString(),
        };
    }

    private function liberar(Postulacion $postulacion, string $motivo, Carbon $fecha, ?string $observacion): void
    {
        $this->guardarPostulacion($postulacion, [
            'estado' => Postulacion::ESTADO_LIBERADO,
            'liberado_at' => $fecha->toDateString(),
            'motivo_liberacion' => $motivo,
            'observacion_liberacion' => $observacion,
        ], $fecha);

        $nombre = $postulacion->postulante()?->nombre_completo ?? 'un candidato';
        $this->auditar('postulacion.liberacion', 'Liberó a '.$nombre.' ('.Postulacion::MOTIVOS_LIBERACION[$motivo].')', $fecha, $postulacion);
    }

    /**
     * @param  list<Postulacion>  $contratados
     */
    private function emitirActa(Requerimiento $requerimiento, array $contratados, Carbon $fecha): void
    {
        $lista = collect($contratados)->map(fn (Postulacion $postulacion): array => [
            'postulacion_id' => $postulacion->getKey(),
            'nombre' => $postulacion->postulante()?->nombre_completo ?? 'Candidato sin nombre',
            'correo' => $postulacion->postulante()?->correo,
            'celular' => $postulacion->postulante()?->celular,
            'origen' => $postulacion->origen?->nombre_origen,
        ])->values()->all();

        $acta = new ActaContratacion([
            'fk_requerimiento' => $requerimiento->getKey(),
            'fk_user' => $this->admin->getKey(),
            'hash' => hash('sha256', $requerimiento->getKey().'|'.json_encode($lista, JSON_UNESCAPED_UNICODE).'|'.$fecha->toIso8601String()),
            'ip_origen' => '127.0.0.1',
            'contratados' => $lista,
        ]);
        $acta->created_at = $fecha;
        $acta->updated_at = $fecha;
        $acta->save();

        $this->auditar('postulacion.acta_emitida', 'Emitió el acta de contratación de «'.$requerimiento->titulo.'»', $fecha, $acta);
    }

    /**
     * Monthly Superior plan paid three times; the current period ends in two days.
     */
    private function crearSuscripciones(): void
    {
        $plan = Plan::query()->porNombre(Plan::SUPERIOR_MENSUAL)->firstOrFail();
        $emision = app(EmisionComprobantes::class);
        $empresa = Empresa::actual();
        $emisor = config('facturacion.emisor');
        $serie = (string) config('facturacion.series.'.Comprobante::FACTURA);
        $correlativo = (int) Comprobante::query()->where('serie', $serie)->max('correlativo');
        $venceAt = now()->addDays(2)->subDays(90)->setTime(10, 30);
        $metodos = [Pago::METODO_TARJETA, Pago::METODO_YAPE, Pago::METODO_PLIN];

        foreach ([90, 60, 30] as $periodo => $diasAtras) {
            $pagadoAt = now()->subDays($diasAtras)->setTime(10, 30);
            $venceAt = $venceAt->copy()->addDays($plan->duracion_dias);

            $suscripcion = $plan->suscripciones()->make([
                'fk_user' => $this->admin->getKey(),
                'estado' => $periodo === 2,
                'vence_at' => $venceAt,
            ]);
            $suscripcion->created_at = $pagadoAt;
            $suscripcion->updated_at = $pagadoAt;
            $suscripcion->save();

            $metodo = $metodos[$periodo];
            $celular = '9'.mt_rand(10000000, 99999999);
            $pago = new Pago([
                'fk_suscripcion' => $suscripcion->getKey(),
                'monto' => $plan->precio,
                'metodo' => $metodo,
                'telefono_yape' => $metodo === Pago::METODO_TARJETA ? null : $celular,
                'transaccion_id' => 'SIM-'.Str::upper(Str::random(12)),
                'referencia' => $metodo === Pago::METODO_TARJETA ? 'Visa •••• 4242' : ucfirst($metodo).' •••• '.substr($celular, -3).' · Op. '.mt_rand(100000, 999999),
                'estado' => true,
            ]);
            $pago->created_at = $pagadoAt;
            $pago->updated_at = $pagadoAt;
            $pago->save();

            $comprobante = new Comprobante([
                'fk_pago' => $pago->getKey(),
                'tipo' => Comprobante::FACTURA,
                'serie' => $serie,
                'correlativo' => ++$correlativo,
                'emisor_ruc' => $emisor['ruc'],
                'emisor_razon_social' => $emisor['razon_social'],
                'emisor_direccion' => $emisor['direccion'],
                'emisor_correo' => $emisor['correo'],
                'receptor_tipo_documento' => $empresa->tipo_documento,
                'receptor_numero_documento' => $empresa->numero_documento,
                'receptor_razon_social' => $empresa->razon_social,
                'receptor_direccion' => $empresa->direccion,
                'receptor_correo' => $empresa->correo,
                'descripcion' => 'Suscripción Plan '.$plan->nombre_plan.' - Acceso Agentes IA',
                'moneda' => (string) config('facturacion.moneda', 'PEN'),
                ...$emision->calcularMontos((string) $plan->precio),
                'emitido_at' => $pagadoAt,
            ]);
            $comprobante->hash = hash('sha256', implode('|', [
                $comprobante->emisor_ruc, $comprobante->codigoTipo(), $comprobante->numero(),
                $comprobante->receptor_tipo_documento, $comprobante->receptor_numero_documento,
                $comprobante->op_gravada, $comprobante->igv, $comprobante->total,
                $pagadoAt->toIso8601String(), $pago->transaccion_id,
            ]));
            $comprobante->created_at = $pagadoAt;
            $comprobante->updated_at = $pagadoAt;
            $comprobante->save();

            $this->auditar('plan.pago', 'Pagó el plan '.$plan->nombre_plan.' ('.$pago->metodoEtiqueta().')', $pagadoAt, $pago);
        }
    }

    private function crearSolicitudesContacto(): void
    {
        $solicitudes = [
            ['Carlos Medina', 'Textiles del Sur S.A.', 'Queremos digitalizar el reclutamiento de nuestras plantas.', 75, true],
            ['Patricia Rojas', 'Clínica San Gabriel', 'Necesitamos una demo para el área de RR. HH.', 48, true],
            ['Héctor Salazar', 'Constructora Pacífico', '¿El plan Superior incluye lectura de CV?', 20, false],
            ['Gisela Paredes', 'Agroexport Ica', 'Somos 200 colaboradores, ¿tienen plan anual?', 9, false],
            ['Martín Córdova', 'Logística Andina', 'Me interesa una reunión la próxima semana.', 2, false],
        ];
        $planes = Plan::query()->pluck('id')->all();

        foreach ($solicitudes as [$nombre, $empresa, $mensaje, $diasAtras, $atendido]) {
            $fecha = now()->subDays($diasAtras)->setTime(mt_rand(8, 20), mt_rand(0, 59));
            $solicitud = new SolicitudContacto([
                'nombres' => $nombre,
                'empresa' => $empresa,
                'correo' => Str::slug($nombre, '.').'@'.Str::slug($empresa).'.pe',
                'celular' => '9'.mt_rand(10000000, 99999999),
                'fk_plan' => $planes[array_rand($planes)],
                'mensaje' => $mensaje,
                'ip' => '190.'.mt_rand(10, 250).'.'.mt_rand(1, 250).'.'.mt_rand(1, 250),
            ]);
            $solicitud->created_at = $fecha;
            $solicitud->updated_at = $fecha;
            $solicitud->save();

            if ($atendido) {
                $atendidoAt = $fecha->copy()->addDays(1);
                $solicitud->forceFill(['atendido' => true, 'atendido_at' => $atendidoAt])->save();
                $this->auditar('contacto.atendido', 'Marcó como atendida la solicitud de '.$nombre.' ('.$empresa.')', $atendidoAt, $solicitud);
            }
        }
    }

    /**
     * Two developers checking the landing page over the last 30 days.
     * [diasAtras => [visitas_dev1, visitas_dev2]]
     */
    private function crearVisitas(): void
    {
        $ips = ['186.33.45.12', '190.78.112.5'];

        $dias = [
            30 => [2, 1], 29 => [1, 0], 28 => [1, 1], 27 => [0, 0], 26 => [0, 0],
            25 => [2, 2], 24 => [1, 1], 23 => [3, 2], 22 => [1, 0], 21 => [2, 1], 20 => [0, 1], 19 => [0, 0],
            18 => [2, 3], 17 => [1, 1], 16 => [2, 2], 15 => [3, 1], 14 => [1, 2], 13 => [0, 0], 12 => [0, 0],
            11 => [3, 2], 10 => [2, 1],  9 => [4, 3],  8 => [2, 2],  7 => [1, 1],  6 => [0, 0],  5 => [0, 0],
            4 => [2, 2],  3 => [3, 2],  2 => [1, 1],  1 => [2, 1],  0 => [1, 0],
        ];

        foreach ($dias as $diasAtras => $conteos) {
            $dia = now()->subDays($diasAtras)->startOfDay();

            foreach ($conteos as $i => $cantidad) {
                for ($v = 0; $v < $cantidad; $v++) {
                    $visita = new VisitaPagina(['ip' => $ips[$i]]);
                    $visita->created_at = $dia->copy()->setTime(mt_rand(9, 22), mt_rand(0, 59));
                    $visita->save();
                }
            }
        }
    }

    /**
     * @param  array{tecnicas: list<string>, blandas: list<string>}  $habilidades
     */
    private function crearPersona(array $habilidades): Persona
    {
        [$nombres, $apellidos] = $this->nombreUnico();

        return Persona::create([
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'celular' => '9'.mt_rand(10000000, 99999999),
            'correo' => Str::slug($nombres.'.'.$apellidos, '.').'@andinasoluciones.pe',
            'habilidades' => $habilidades,
        ]);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function nombreUnico(): array
    {
        do {
            $nombres = self::NOMBRES[mt_rand(0, count(self::NOMBRES) - 1)];
            $apellidos = self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)].' '.self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)];
        } while (isset($this->nombresUsados[$nombres.' '.$apellidos]));

        $this->nombresUsados[$nombres.' '.$apellidos] = true;

        return [$nombres, $apellidos];
    }

    /**
     * @return array{tecnicas: list<string>, blandas: list<string>}
     */
    private function habilidades(): array
    {
        return ['tecnicas' => $this->elegir(self::TECNICAS, mt_rand(2, 4)), 'blandas' => $this->elegir(self::BLANDAS, mt_rand(2, 3))];
    }

    /**
     * Pick distinct items using the seeded generator, so runs are reproducible.
     *
     * @param  list<string>  $opciones
     * @return list<string>
     */
    private function elegir(array $opciones, int $cantidad): array
    {
        $elegidas = [];

        while (count($elegidas) < $cantidad) {
            $elegidas[$opciones[mt_rand(0, count($opciones) - 1)]] = true;
        }

        return array_keys($elegidas);
    }

    private function rolColaborador(): int
    {
        static $id = null;

        return $id ??= (int) Rol::query()->where('nombre_rol', Rol::COLABORADOR)->value('id');
    }

    private function codigo(Requerimiento $requerimiento): string
    {
        return 'REQ-'.str_pad((string) $requerimiento->getKey(), 5, '0', STR_PAD_LEFT);
    }

    private function auditar(string $accion, string $descripcion, Carbon $fecha, ?Model $entidad = null): void
    {
        $registro = new Auditoria([
            'fk_user' => $this->admin->getKey(),
            'accion' => $accion,
            'descripcion' => $descripcion,
            'entidad' => $entidad ? class_basename($entidad) : null,
            'entidad_id' => $entidad?->getKey(),
            'ip' => '127.0.0.1',
            'user_agent' => self::USER_AGENT,
        ]);
        $registro->created_at = $fecha;
        $registro->save();
    }
}
