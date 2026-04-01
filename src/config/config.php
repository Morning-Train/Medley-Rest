<?php

return [
    'namespace' => 'medley/v1',
    'paths' => [
        ['MedleyApp\\Http\\Rest', 'app/Http/Rest'],
    ],
    'controller_namespace' => env('REST_CONTROLLER_NAMESPACE', '\MedleyApp\Http\Rest'),
];
