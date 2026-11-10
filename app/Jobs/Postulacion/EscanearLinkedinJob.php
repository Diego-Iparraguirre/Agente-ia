<?php

namespace App\Jobs\Postulacion;

use App\Http\Middleware\AsegurarAgentesDisponibles;
use App\Models\EscaneoLinkedin;
use App\Models\OrigenCandidato;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Services\Plan\PlanOrganizacion;
use App\Services\Postulacion\NormalizadorCandidatos;
use App\Services\Postulacion\RegistroCandidatosExternos;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs the n8n LinkedIn scan (AI agent + Tavily) in the background and
 * registers up to five returned profiles in the requirement pipeline.
 */
class EscanearLinkedinJob implements ShouldQueue
{
    use Queueable;

    /**
     * Maximum number of profiles registered per scan.
     */
    public const LIMITE = 5;

    /**
     * A scan is never retried automatically: every attempt consumes Tavily
     * searches and LLM calls, and the user can start a new one from the UI.
     */
    public int $tries = 1;

    public function __construct(public EscaneoLinkedin $escaneo)
    {
        $this->timeout = self::timeoutN8n() + 30;
    }

    /**
     * Seconds to wait for the n8n agent response.
     */
    public static function timeoutN8n(): int
    {
        return max(10, (int) config('services.n8n.postulaciones_linkedin_timeout', 90));
    }

    public function handle(NormalizadorCandidatos $normalizador): void
    {
        $escaneo = $this->escaneo->fresh(['requerimiento']);

        // Cancelled or already finished scans are skipped.
        if (! $escaneo || ! $escaneo->estaPendiente()) {
            return;
        }

        // A scan that waited too long (for example, the worker was started much later) is not executed.
        if (! $escaneo->estaActivo()) {
            $escaneo->finalizar(EscaneoLinkedin::FALLIDO, 'El escaneo expiró antes de iniciarse.');

            return;
        }

        // Conditional update: a cancellation made at this exact moment is not overwritten.
        $iniciado = EscaneoLinkedin::query()
            ->whereKey($escaneo->getKey())
            ->whereIn('estado', [EscaneoLinkedin::EN_COLA, EscaneoLinkedin::EN_PROCESO])
            ->update([
                'estado' => EscaneoLinkedin::EN_PROCESO,
                'iniciado_at' => now(),
                'updated_at' => now(),
            ]);

        if ($iniciado === 0) {
            return;
        }

        $escaneo->refresh();

        $requerimiento = $escaneo->requerimiento;

        // The plan may have expired while the scan was queued. Demo scans already used their quota.
        if (! app(PlanOrganizacion::class)->permiteAgentes() && $escaneo->user?->esDemo() !== true) {
            $escaneo->finalizar(EscaneoLinkedin::FALLIDO, AsegurarAgentesDisponibles::MENSAJE);

            return;
        }

        // The requirement may have been completed while the scan was queued.
        if ($aviso = $requerimiento->avisoPipelineCerrado()) {
            $escaneo->finalizar(EscaneoLinkedin::FALLIDO, $aviso);

            return;
        }

        $url = config('services.n8n.postulaciones_linkedin_webhook_url');

        if (! $url) {
            $escaneo->finalizar(EscaneoLinkedin::FALLIDO, 'Configura el webhook de n8n para escanear candidatos de LinkedIn.');

            return;
        }

        try {
            $respuesta = Http::timeout(self::timeoutN8n())
                ->acceptJson()
                ->post($url, [
                    'requerimiento_id' => $requerimiento->getKey(),
                    'titulo' => $requerimiento->titulo,
                    'habilidades_tecnicas' => $requerimiento->habilidadesTecnicas(),
                    'limite' => self::LIMITE,
                ]);
        } catch (Throwable $excepcion) {
            report($excepcion);

            $escaneo->finalizar(EscaneoLinkedin::FALLIDO, 'No se pudo conectar con el escáner de LinkedIn. Verifica que n8n esté en ejecución.');

            return;
        }

        if ($respuesta->failed()) {
            // The body is not logged: it may contain candidate personal data.
            Log::error('Fallo del escáner de LinkedIn en n8n', [
                'status' => $respuesta->status(),
                'requerimiento_id' => $requerimiento->getKey(),
            ]);

            $escaneo->finalizar(EscaneoLinkedin::FALLIDO, 'El escáner de LinkedIn respondió con un error ('.$respuesta->status().').');

            return;
        }

        // The user may have stopped the scan while n8n was working: discard the results.
        if ($this->fueCancelado()) {
            return;
        }

        $candidatos = $normalizador->extraerListaCandidatos($respuesta->json());

        if (count($candidatos) === 0) {
            $escaneo->finalizar(EscaneoLinkedin::COMPLETADO, 'El escáner no devolvió candidatos para el perfil solicitado.');

            return;
        }

        $registrados = $this->registrarCandidatos($requerimiento, $candidatos, $normalizador);

        $escaneo->finalizar(
            EscaneoLinkedin::COMPLETADO,
            $registrados === 0
                ? 'Los perfiles encontrados ya estaban registrados en este requerimiento.'
                : $registrados.' candidato(s) de LinkedIn registrado(s) correctamente.',
            $registrados
        );
    }

    /**
     * Mark the scan as failed when the job crashes or times out.
     */
    public function failed(?Throwable $excepcion): void
    {
        $escaneo = $this->escaneo->fresh();

        if ($escaneo?->estaPendiente()) {
            $escaneo->finalizar(
                EscaneoLinkedin::FALLIDO,
                'El escaneo de LinkedIn no pudo completarse. Intenta nuevamente.'
            );
        }
    }

    /**
     * Whether the user stopped the scan from the interface.
     */
    private function fueCancelado(): bool
    {
        return $this->escaneo->fresh()?->estaCancelado() ?? true;
    }

    /**
     * Persist the returned profiles, skipping empty and duplicated ones.
     *
     * @param  array<int, array<string, mixed>>  $candidatos
     */
    private function registrarCandidatos(Requerimiento $requerimiento, array $candidatos, NormalizadorCandidatos $normalizador): int
    {
        return DB::transaction(function () use ($requerimiento, $candidatos, $normalizador): int {
            // Lock the scan row so a concurrent cancellation either happens before (nothing is
            // registered) or after (the candidates were already saved) this transaction.
            $estado = EscaneoLinkedin::query()->whereKey($this->escaneo->getKey())->lockForUpdate()->value('estado');

            if ($estado === EscaneoLinkedin::CANCELADO) {
                return 0;
            }

            $origenId = OrigenCandidato::idPorNombre(OrigenCandidato::LINKEDIN);
            $registrados = 0;

            foreach (array_slice($candidatos, 0, self::LIMITE) as $datos) {
                $candidato = $normalizador->normalizarCandidato($normalizador->extraerCandidatoDesdeRespuesta($datos));

                if ($candidato['nombres'] === 'desconocido' && $candidato['apellidos'] === 'desconocido' && $candidato['enlace_perfil'] === null) {
                    continue;
                }

                if ($candidato['enlace_perfil'] !== null && Postulacion::query()
                    ->where('fk_requerimiento', $requerimiento->getKey())
                    ->where('enlace_perfil', $candidato['enlace_perfil'])
                    ->exists()) {
                    continue;
                }

                // External candidates are stored outside `persona` until they are hired.
                $externo = app(RegistroCandidatosExternos::class)->registrar($candidato);

                $postulacion = Postulacion::query()->firstOrNew([
                    'fk_candidato' => $externo->getKey(),
                    'fk_requerimiento' => $requerimiento->getKey(),
                ]);

                if ($postulacion->exists) {
                    continue;
                }

                $postulacion->fill([
                    'fk_origen' => $origenId,
                    'enlace_perfil' => $candidato['enlace_perfil'],
                    'fec_postulacion' => now()->toDateString(),
                    'estado' => Postulacion::ESTADO_INICIAL,
                ])->save();

                $registrados++;
            }

            return $registrados;
        });
    }
}
