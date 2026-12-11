<?php
/**
 * whatsapp.php — shared helper used by contact.php and appointment.php
 * to deliver a message to the site owner's WhatsApp (settings live in config.php).
 */
declare(strict_types=1);

/** HTTP helper: returns [httpStatus, responseBody, errorString]. */
function http_request(string $url, array $opts = []): array {
    if (!function_exists('curl_init')) {
        $ctx = stream_context_create(['http' => [
            'method'  => $opts['method'] ?? 'GET',
            'header'  => implode("\r\n", $opts['headers'] ?? []),
            'content' => $opts['body'] ?? '',
            'timeout' => 15,
            'ignore_errors' => true,
        ]]);
        $res = @file_get_contents($url, false, $ctx);
        $status = 0;
        foreach (($http_response_header ?? []) as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) $status = (int)$m[1];
        }
        return [$status, (string)$res, $res === false ? 'Request failed' : ''];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
    ]);
    if (($opts['method'] ?? 'GET') === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $opts['body'] ?? '');
    }
    if (!empty($opts['headers'])) curl_setopt($ch, CURLOPT_HTTPHEADER, $opts['headers']);
    $res    = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);
    return [$status, (string)$res, $err];
}

/** Send $text to the owner's WhatsApp. Returns [bool sent, string error]. */
function send_whatsapp(array $config, string $text): array {
    $to = preg_replace('/\D+/', '', (string)($config['owner_phone'] ?? ''));
    if ($to === '') return [false, 'owner_phone is not set in config.php'];

    if (($config['provider'] ?? 'callmebot') === 'cloud') {
        $id = (string)($config['cloud_phone_number_id'] ?? '');
        $token = (string)($config['cloud_token'] ?? '');
        if ($id === '' || $token === '') return [false, 'Cloud API is not configured in config.php'];

        [$status, $body, $err] = http_request("https://graph.facebook.com/v21.0/$id/messages", [
            'method'  => 'POST',
            'headers' => ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
            'body'    => json_encode([
                'messaging_product' => 'whatsapp',
                'to'   => $to,
                'type' => 'text',
                'text' => ['body' => $text],
            ]),
        ]);
        return ($status >= 200 && $status < 300)
            ? [true, '']
            : [false, "Cloud API HTTP $status $err " . substr($body, 0, 300)];
    }

    // CallMeBot
    $key = (string)($config['callmebot_apikey'] ?? '');
    if ($key === '' || str_contains($key, 'PASTE-CALLMEBOT')) {
        return [false, 'CallMeBot API key is not set in config.php'];
    }
    $url = 'https://api.callmebot.com/whatsapp.php?' . http_build_query([
        'phone'  => $to,
        'text'   => $text,
        'apikey' => $key,
    ], '', '&', PHP_QUERY_RFC3986);
    [$status, $body, $err] = http_request($url);
    $failed = $status !== 200 || stripos($body, 'error') !== false || stripos($body, 'apikey is invalid') !== false;
    return $failed
        ? [false, "CallMeBot HTTP $status $err " . trim(strip_tags(substr($body, 0, 300)))]
        : [true, ''];
}
