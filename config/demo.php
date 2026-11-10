<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public demo account
    |--------------------------------------------------------------------------
    |
    | The "Probar aplicación" button of the landing page signs visitors in to
    | a shared demo account. The demo can use the AI agents with a daily quota
    | per visitor and agent, regardless of the organization plan, and each
    | visit lasts a limited number of minutes.
    |
    */

    'habilitada' => (bool) env('DEMO_HABILITADA', true),

    'correo' => env('DEMO_CORREO', 'demo@dinamite.test'),

    // Shown in the demo banner: it is needed to sign requirements and acts.
    'password' => env('DEMO_PASSWORD', 'demo1234'),

    // Minutes a demo visit lasts before the session is closed.
    'minutos_sesion' => (int) env('DEMO_MINUTOS_SESION', 30),

    // Daily uses per visitor and agent (assistant messages, CV uploads, LinkedIn scans).
    // One IP can use up to this many times the visitor quota (a classroom shares a network).
    'multiplicador_ip' => (int) env('DEMO_MULTIPLICADOR_IP', 3),

    'limite_agentes' => [
        'asistente' => (int) env('DEMO_LIMITE_ASISTENTE', 15),
        'cv' => (int) env('DEMO_LIMITE_CV', 3),
        'linkedin' => (int) env('DEMO_LIMITE_LINKEDIN', 2),
    ],

];
