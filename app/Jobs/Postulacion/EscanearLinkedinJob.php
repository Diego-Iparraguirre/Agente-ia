<?php

namespace App\Jobs\Postulacion;

use App\Models\EscaneoLinkedin;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Services\Postulacion\NormalizadorCandidatos;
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

        if (! $escaneo || ! in_array($escaneo->estado, [EscaneoLinkedin::EN_COLA, EscaneoLinkedin::EN_PROCESO], true)) {
            return;
        }

        $escaneo->forceFill([
            'estado' => EscaneoLinkedin::EN_PROCESO,
            'iniciado_at' => now(),
        ])->save();

        $requerimiento = $escaneo->requerimiento;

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
        $this->escaneo->fresh()?->finalizar(
            EscaneoLinkedin::FALLIDO,
            'El escaneo de LinkedIn no pudo completarse. Intenta nuevamente.'
        );
    }

    /**
     * Persist the returned profiles, skipping empty and duplicated ones.
     *
     * @param  array<int, array<string, mixed>>  $candidatos
     */
    private function registrarCandidatos(Requerimiento $requerimiento, array $candidatos, NormalizadorCandidatos $normalizador): int
    {
        return DB::transaction(function () use ($requerimiento, $candidatos, $normalizador): int {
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

                $persona = Persona::create([
                    'nombres' => $candidato['nombres'],
                    'apellidos' => $candidato['apellidos'],
                    'celular' => $candidato['celular'],
                    'correo' => $candidato['correo'],
                    'habilidades' => $candidato['habilidades'],
                ]);

                Postulacion::create([
                    'fk_persona' => $persona->getKey(),
                    'fk_requerimiento' => $requerimiento->getKey(),
                    'fk_origen' => $origenId,
                    'enlace_perfil' => $candidato['enlace_perfil'],
                    'fec_postulacion' => now()->toDateString(),
                    'estado' => Postulacion::ESTADO_INICIAL,
                ]);

                $registrados++;
            }

            return $registrados;
        });
    }
}
