<x-guest-layout card-width="max-w-3xl" :dividida="false">
    <div class="border-b border-stone-200 pb-6">
        <h1 class="text-xl font-semibold text-stone-900">Política de Privacidad</h1>
        <p class="mt-1 text-sm text-stone-500">
            Política de Privacidad y Tratamiento de Datos Personales
        </p>
        <p class="mt-2 text-xs text-stone-400">Última actualización: 25 de octubre de 2026</p>
    </div>

    <div class="mt-6 space-y-6 text-sm leading-relaxed text-stone-600">
        <section>
            <h2 class="text-base font-semibold text-stone-900">1. Responsable del Tratamiento</h2>
            <p class="mt-2">
                La plataforma de Gestión de Personal y Evaluación de Competencias actúa como responsable
                del tratamiento de los datos personales recopilados a través de este sistema corporativo.
            </p>
        </section>

        <section>
            <h2 class="text-base font-semibold text-stone-900">2. Finalidad del Tratamiento</h2>
            <p class="mt-2">
                Los datos personales recabados durante el registro, evaluación y postulación serán
                utilizados estrictamente para:
            </p>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>
                    <span class="font-medium text-stone-900">Gestión de convocatorias internas y externas:</span>
                    registro de perfiles, evaluación de competencias técnicas y blandas, asignación de
                    postulaciones y seguimiento de procesos de selección.
                </li>
                <li>
                    <span class="font-medium text-stone-900">Validación e integridad documental:</span>
                    certificación de firmas electrónicas (SHA-256) y verificación de auditoría en la
                    emisión de requerimientos de personal.
                </li>
                <li>
                    <span class="font-medium text-stone-900">Comunicaciones operativas:</span>
                    notificación sobre el estado de postulaciones, requerimientos y asignación de roles.
                </li>
            </ul>
        </section>

        <section>
            <h2 class="text-base font-semibold text-stone-900">3. Integridad Documental y Auditoría</h2>
            <p class="mt-2">
                El sistema implementa mecanismos criptográficos de hashing SHA-256 para garantizar la
                inmutabilidad de los requerimientos firmados. Cada firma electrónica conserva el hash de
                los datos de negocio y el hash binario del documento emitido, junto con la dirección IP
                de origen y la marca de tiempo, permitiendo su verificación y auditoría pública sin
                exponer información sensible.
            </p>
        </section>

        <section>
            <h2 class="text-base font-semibold text-stone-900">4. Tratamiento Diferenciado</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>
                    <span class="font-medium text-stone-900">Candidatos internos (colaboradores):</span>
                    la información se vinculará a su legajo laboral interno y rol operativo para
                    promociones o reasignaciones de puesto.
                </li>
                <li>
                    <span class="font-medium text-stone-900">Candidatos externos:</span>
                    la información se conservará únicamente durante la vigencia del proceso de selección
                    y para futuras convocatorias afines, previo consentimiento.
                </li>
            </ul>
        </section>

        <section>
            <h2 class="text-base font-semibold text-stone-900">5. Derechos ARCO y No Cesión</h2>
            <p class="mt-2">
                El usuario puede solicitar el acceso, rectificación, cancelación u oposición (derechos
                ARCO) respecto a sus datos personales escribiendo a los canales oficiales de
                administración del sistema.
            </p>
            <p class="mt-2">
                Los datos no serán vendidos, cedidos ni compartidos con terceros ajenos a la organización.
                El tratamiento se limita a las finalidades descritas en esta política.
            </p>
        </section>
    </div>

    <div class="mt-8 flex flex-col gap-3 border-t border-stone-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
        <x-button variant="secondary" :href="url('/').'#contacto'">
            Volver a Contáctanos
        </x-button>
        <a href="{{ route('login') }}" class="text-sm text-stone-600 hover:text-stone-900 underline">
            Volver a iniciar sesión
        </a>
    </div>
</x-guest-layout>
