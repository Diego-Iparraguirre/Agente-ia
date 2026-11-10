<x-mail::message>
# Nueva solicitud de contacto

**{{ $solicitud->nombres }}** de **{{ $solicitud->empresa }}** quiere conocer {{ config('app.name') }}.

- Correo: {{ $solicitud->correo }}
- Celular: {{ $solicitud->celular ?? '—' }}
- Plan de interés: {{ $solicitud->plan?->nombre_plan ?? 'Sin definir' }}

**Mensaje**

{{ $solicitud->mensaje }}

<x-mail::button :url="route('configuracion.contacto.index')">
Ver solicitudes
</x-mail::button>

Responde este correo para escribirle directamente.
</x-mail::message>
