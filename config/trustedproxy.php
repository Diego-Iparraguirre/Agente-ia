<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Proxies allowed to report the original scheme and IP of the visitor, as
    | a comma separated list or "*". Set it only when every request arrives
    | through a proxy (Railway, for example); otherwise leave it empty.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
