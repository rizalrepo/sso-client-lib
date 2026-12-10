<?php

$routePrefix = trim((string) env('SSO_ROUTE_PREFIX', 'sso'), '/');
$callbackPath = ($routePrefix === '' ? '' : '/' . $routePrefix) . '/callback';

return [
    'callbackUrl' => env('SSO_CALLBACK_URL', rtrim((string) env('APP_URL', ''), '/') . $callbackPath),
    'serverUrl' => env('SSO_URL', 'https://sirisa.unism.ac.id'),
    'clientId' => env('SSO_CLIENT_ID'),
    'clientSecret' => env('SSO_CLIENT_SECRET'),
    'scope' => env('SSO_SCOPE', 'read-user'),
    'route_prefix' => $routePrefix,
    'user_model' => env('SSO_USER_MODEL', \App\Models\User::class),
    'register_routes' => env('SSO_REGISTER_ROUTES', true),
];
