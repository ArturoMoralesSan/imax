<?php

return [

    // Token de la URL /auto/cierre-dia/{token} que llama el cron del servidor.
    'auto_close_token' => env('AUTO_CLOSE_TOKEN'),

    // Hora a partir de la cual se permite el cierre automático (0-23).
    'auto_close_hour' => 15,

    // Carteles de los eventos. Carpeta normal del proyecto: el servidor compartido no permite usar storage.
    'events_path' => base_path('uploads/events'),

    // Correos (separados por coma) que reciben las solicitudes de eliminación y el cierre diario.
    'deletion_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('IMAX_DELETION_EMAILS', ''))))),
    'closure_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('IMAX_CLOSURE_EMAILS', ''))))),
    'closure_bcc' => array_values(array_filter(array_map('trim', explode(',', (string) env('IMAX_CLOSURE_BCC', ''))))),

];
