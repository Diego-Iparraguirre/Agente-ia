<?php

namespace App\Services\Postulacion;

use App\Models\CandidatoExterno;

/**
 * Finds or creates the external candidate for normalized n8n data, so the same
 * person (same LinkedIn profile or e-mail) is not duplicated across requirements.
 */
class RegistroCandidatosExternos
{
    /**
     * @param  array{nombres: string, apellidos: string, celular: ?string, correo: ?string, enlace_perfil: ?string, habilidades: array}  $candidato
     */
    public function registrar(array $candidato, ?string $cvRuta = null): CandidatoExterno
    {
        $datos = [
            'nombres' => $candidato['nombres'],
            'apellidos' => $candidato['apellidos'],
            'celular' => $candidato['celular'],
            'correo' => $candidato['correo'],
            'enlace_linkedin' => $candidato['enlace_perfil'],
            'cv_ruta' => $cvRuta,
            'habilidades' => $candidato['habilidades'],
        ];

        $existente = $this->buscar($datos['enlace_linkedin'], $datos['correo']);

        if (! $existente) {
            return CandidatoExterno::create($datos);
        }

        $existente->completarCon($datos);

        if ($cvRuta !== null) {
            // The latest CV sent is the reference document of the candidate.
            $existente->cv_ruta = $cvRuta;
        }

        $existente->save();

        return $existente;
    }

    private function buscar(?string $enlace, ?string $correo): ?CandidatoExterno
    {
        if ($enlace !== null) {
            $porEnlace = CandidatoExterno::query()->where('enlace_linkedin', $enlace)->first();

            if ($porEnlace) {
                return $porEnlace;
            }
        }

        if ($correo !== null) {
            return CandidatoExterno::query()->whereRaw('LOWER(correo) = ?', [mb_strtolower($correo)])->first();
        }

        return null;
    }
}
