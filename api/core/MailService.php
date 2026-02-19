<?php

function enviarEmailMandrill($email, $segmento, $templateSuffix = 'd9') {
    $apiKey = getenv('MANDRILL_API_KEY') ?: 'md-qysrih_9JGBY2jUHeCUppA';
    $url = 'https://mandrillapp.com/api/1.0/messages/send-template.json';

    // Map segments to template names
    $segmentMap = [
        'RES' => 'residencial',
        'NEG' => 'negocios',
        'GC'  => 'corporativo'
    ];
    
    $segmentKey = strtoupper($segmento);
    $segmentName = $segmentMap[$segmentKey] ?? 'general';
    
    // Construct dynamic template name: e.g. "welcome-d9-residencial" or "welcome-d30-residencial"
    // If suffix is empty, default to "d9" for safety/backward compatibility
    $suffix = $templateSuffix ?: 'd9';
    $templateName = "welcome-{$suffix}-{$segmentName}";

    $params = [
        'key' => $apiKey,
        'template_name' => $templateName,
        'template_content' => [], 
        'message' => [
            'to' => [
                [
                    'email' => $email,
                    'type' => 'to'
                ]
            ],
            'track_opens' => true,
            'track_clicks' => true
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($httpCode === 200);
}