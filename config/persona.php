<?php

return [

    /**
     * Persona API Base URL
     */
    'base_url' => env('PERSONA_BASE_URL', 'https://api.withpersona.com/api/v1'),

    /*
    * Persona API Key
    */
    'api_key' => env('PERSONA_API_KEY'),

    /**
     * Persona Template ID
     */
    'template_id' => env('PERSONA_TEMPLATE_ID'),

    /**
     * Webhook Secret
     */
    'webhook_secret' => env('PERSONA_WEBHOOK_SECRET'),

    /**
     * Request Timeout (in seconds)
     */
    'timeout' => env('PERSONA_TIMEOUT', 30),

    /**
     * Environment (sandbox or production)
     */
    'environment' => env('PERSONA_ENVIRONMENT', 'sandbox'),

];