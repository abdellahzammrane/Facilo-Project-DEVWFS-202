<?php
// TEST TEMPORAIRE : à supprimer après vérification
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../config/mongodb.php';

try {
    ok(['bridge' => mongo_bridge('GET')]);
} catch (Throwable $e) {
    error_log('Mongo test: ' . $e->getMessage());
    fail('Pont MongoDB en échec. Voir les logs Vercel.', 500);
}
