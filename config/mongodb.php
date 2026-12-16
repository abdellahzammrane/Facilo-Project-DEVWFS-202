<?php
// Accès à MongoDB Atlas via le pont Node (api/mongo-bridge.js).
// Variables Vercel : MONGO_BRIDGE_URL (ex. https://mon-projet.vercel.app/api/mongo-bridge)
//                    MONGO_BRIDGE_SECRET (même valeur que côté pont)

function mongo_bridge(string $method, ?array $payload = null): array
{
    $url    = getenv('MONGO_BRIDGE_URL');
    $secret = getenv('MONGO_BRIDGE_SECRET');
    if (!$url || !$secret) {
        throw new RuntimeException('MONGO_BRIDGE_URL / MONGO_BRIDGE_SECRET manquant');
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'X-Bridge-Secret: ' . $secret],
    ]);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }
    $body   = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);

    if ($body === false) {
        throw new RuntimeException('Pont MongoDB injoignable : ' . $err);
    }
    $data = json_decode($body, true);
    if ($status !== 200 || !is_array($data) || empty($data['success'])) {
        throw new RuntimeException('Pont MongoDB : HTTP ' . $status . ' ' . substr((string)$body, 0, 200));
    }
    return $data;
}

// Copie une annonce validée dans MongoDB (sans doublon grâce à annonce_id)
function mongo_save_annonce_validee(array $annonce): bool
{
    return (bool)(mongo_bridge('POST', ['annonce' => $annonce])['inserted'] ?? false);
}

// Copie plusieurs annonces d'un coup (synchronisation) : retourne ['inserted' => n, 'already' => m]
function mongo_save_annonces_validees(array $annonces): array
{
    if (!$annonces) {
        return ['inserted' => 0, 'already' => 0];
    }
    $r = mongo_bridge('POST', ['annonces' => array_values($annonces)]);
    return ['inserted' => (int)($r['inserted'] ?? 0), 'already' => (int)($r['already'] ?? 0)];
}
