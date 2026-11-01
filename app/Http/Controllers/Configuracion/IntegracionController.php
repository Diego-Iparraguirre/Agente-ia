<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Services\Configuracion\Ajustes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

/**
 * Configuración › Integraciones de IA: n8n webhook URLs and timeout. Admin only.
 * Values saved here override the .env ones; leaving a field empty falls back to .env.
 */
class IntegracionController extends Controller
{
    /**
     * Editable integrations: setting key => metadata.
     */
    private const CAMPOS = [
        'n8n.requerimientos_webhook_url' => [
            'campo' => 'requerimientos_webhook_url',
            'titulo' => 'Asistente de perfil',
            'descripcion' => 'Chat que ayuda a definir el puesto en Requerimientos.',
            'env' => 'N8N_REQUERIMIENTOS_WEBHOOK_URL',
        ],
        'n8n.postulaciones_cv_webhook_url' => [
            'campo' => 'postulaciones_cv_webhook_url',
            'titulo' => 'Extracción de CV',
            'descripcion' => 'Lee el PDF del currículum y extrae los datos del candidato.',
            'env' => 'N8N_POSTULACIONES_CV_WEBHOOK_URL',
        ],
        'n8n.postulaciones_linkedin_webhook_url' => [
            'campo' => 'postulaciones_linkedin_webhook_url',
            'titulo' => 'Escaneo de LinkedIn',
            'descripcion' => 'Agente con Tavily que busca hasta 5 perfiles compatibles.',
            'env' => 'N8N_POSTULACIONES_LINKEDIN_WEBHOOK_URL',
        ],
    ];

    private const TIMEOUT = 'n8n.postulaciones_linkedin_timeout';

    public function __construct(private readonly Ajustes $ajustes) {}

    public function index(Request $request): View
    {
        $this->autorizar($request);

        $integraciones = [];

        foreach (self::CAMPOS as $clave => $meta) {
            $integraciones[] = [
                ...$meta,
                'valor' => $this->ajustes->obtener($clave),
                'original' => $this->ajustes->valorOriginal($clave),
                'origen' => $this->origen($clave),
            ];
        }

        return view('configuracion.integraciones', [
            'integraciones' => $integraciones,
            'timeout' => $this->ajustes->obtener(self::TIMEOUT),
            'timeoutOriginal' => (int) $this->ajustes->valorOriginal(self::TIMEOUT),
            'timeoutEfectivo' => (int) config('services.n8n.postulaciones_linkedin_timeout', 90),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->autorizar($request);

        $reglas = ['timeout' => ['nullable', 'integer', 'min:10', 'max:300']];

        foreach (self::CAMPOS as $meta) {
            $reglas[$meta['campo']] = ['nullable', 'string', 'max:255', 'url:http,https'];
        }

        $datos = $request->validate($reglas, [
            '*.url' => 'Debe ser una URL válida que empiece con http:// o https://.',
            'timeout.min' => 'El tiempo de espera mínimo es 10 segundos.',
            'timeout.max' => 'El tiempo de espera máximo es 300 segundos.',
        ]);

        $cambios = [];

        foreach (self::CAMPOS as $clave => $meta) {
            $nuevo = trim((string) ($datos[$meta['campo']] ?? ''));

            if ($nuevo !== (string) $this->ajustes->obtener($clave, '')) {
                $this->ajustes->guardar($clave, $nuevo);
                $cambios[] = $meta['titulo'].($nuevo === '' ? ' (vuelve al .env)' : '');
            }
        }

        $timeout = $datos['timeout'] ?? null;

        if ((string) $timeout !== (string) $this->ajustes->obtener(self::TIMEOUT, '')) {
            $this->ajustes->guardar(self::TIMEOUT, $timeout);
            $cambios[] = 'Tiempo de espera de LinkedIn';
        }

        if ($cambios === []) {
            return back()->with('warning', 'No hubo cambios en las integraciones.');
        }

        auditar('configuracion.integraciones', 'Actualizó las integraciones de IA: '.implode(', ', $cambios));

        return back()->with('success', 'Integraciones actualizadas: '.implode(', ', $cambios).'.');
    }

    /**
     * Check that the n8n server of a webhook answers. It calls the server health
     * endpoint, never the webhook itself, so no workflow runs (no Tavily / LLM cost).
     */
    public function probar(Request $request): JsonResponse
    {
        $this->autorizar($request);

        $request->validate(['url' => ['required', 'string', 'max:255', 'url:http,https']], [
            'url.required' => 'No hay una URL configurada para probar.',
            'url.url' => 'La URL no es válida.',
        ]);

        $partes = parse_url((string) $request->input('url'));
        $base = $partes['scheme'].'://'.$partes['host'].(isset($partes['port']) ? ':'.$partes['port'] : '');
        $inicio = microtime(true);

        try {
            $respuesta = Http::timeout(5)->acceptJson()->get($base.'/healthz');
        } catch (Throwable) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'No se pudo conectar con '.$base.'. Verifica que n8n esté en ejecución y que la dirección sea correcta.',
            ]);
        }

        $milisegundos = (int) round((microtime(true) - $inicio) * 1000);

        if ($respuesta->successful()) {
            return response()->json([
                'ok' => true,
                'mensaje' => 'n8n responde correctamente ('.$milisegundos.' ms). Recuerda que el workflow debe estar activo.',
            ]);
        }

        return response()->json([
            'ok' => false,
            'mensaje' => 'El servidor '.$base.' respondió con el estado '.$respuesta->status().'. Puede que no sea un servidor n8n.',
        ]);
    }

    private function origen(string $clave): string
    {
        if ($this->ajustes->definido($clave)) {
            return 'configuracion';
        }

        return filled($this->ajustes->valorOriginal($clave)) ? 'env' : 'ninguno';
    }

    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->puedeAdministrarSistema(), 403, 'Solo un administrador puede gestionar las integraciones.');
    }
}
