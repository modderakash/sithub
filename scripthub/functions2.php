<?php
/**
 * Small HS256 JWT helper retained for compatibility with the bundled client.
 * Production may override the legacy signing key with APP_JWT_SECRET.
 */
function app_jwt_secret($secret = null): string
{
    if (is_string($secret) && $secret !== '') {
        return $secret;
    }
    $configured = trim((string)getenv('APP_JWT_SECRET'));
    return $configured !== '' ? $configured : 'bdgshonuuncensored';
}

function base64url_encode($value): string
{
    return rtrim(strtr(base64_encode((string)$value), '+/', '-_'), '=');
}

function base64url_decode_strict(string $value)
{
    if ($value === '' || preg_match('/[^A-Za-z0-9_-]/', $value)) {
        return false;
    }
    $padding = strlen($value) % 4;
    if ($padding !== 0) {
        $value .= str_repeat('=', 4 - $padding);
    }
    return base64_decode(strtr($value, '-_', '+/'), true);
}

function generate_jwt($headers, $payload, $secret = null): string
{
    $headerJson = json_encode($headers, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (!is_string($headerJson) || !is_string($payloadJson)) {
        throw new RuntimeException('JWT payload could not be encoded.');
    }
    $header = base64url_encode($headerJson);
    $body = base64url_encode($payloadJson);
    $signature = hash_hmac('sha256', $header . '.' . $body, app_jwt_secret($secret), true);
    return $header . '.' . $body . '.' . base64url_encode($signature);
}

function is_jwt_valid($jwt, $secret = null): string
{
    $response = ['status' => 'Failed', 'payload' => ''];
    if (!is_string($jwt) || strlen($jwt) < 20 || strlen($jwt) > 8192) {
        return json_encode($response);
    }

    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        return json_encode($response);
    }
    [$encodedHeader, $encodedPayload, $providedSignature] = $parts;
    $headerJson = base64url_decode_strict($encodedHeader);
    $payloadJson = base64url_decode_strict($encodedPayload);
    if ($headerJson === false || $payloadJson === false || $providedSignature === '') {
        return json_encode($response);
    }

    $header = json_decode($headerJson, true);
    $payload = json_decode($payloadJson, true);
    if (!is_array($header) || !is_array($payload) || ($header['alg'] ?? '') !== 'HS256') {
        return json_encode($response);
    }

    $expected = base64url_encode(hash_hmac(
        'sha256',
        $encodedHeader . '.' . $encodedPayload,
        app_jwt_secret($secret),
        true
    ));
    if (!hash_equals($expected, $providedSignature)) {
        return json_encode($response);
    }

    $now = time();
    // Legacy tokens use `expire`; standards-based callers may use `exp`.
    $expiresAt = isset($payload['exp']) ? (int)$payload['exp'] : (isset($payload['expire']) ? (int)$payload['expire'] : 0);
    if ($expiresAt > 0 && $expiresAt < ($now - 30)) {
        return json_encode($response);
    }
    if (isset($payload['nbf']) && (int)$payload['nbf'] > ($now + 30)) {
        return json_encode($response);
    }

    $response['status'] = 'Success';
    $response['payload'] = $payload;
    return json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}
