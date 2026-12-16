<?php
use MongoDB\Client;
use MongoDB\Collection;
use MongoDB\Database;

const MONGO_DB_NAME = 'facilo_db';
const MONGO_COLLECTION = 'annonces_validees';

// Connexion MongoDB Atlas (une seule instance par requête)
function getMongoDatabase(): Database
{
    static $db = null;
    if ($db instanceof Database) {
        return $db;
    }

    $uri = getenv('MONGODB_URI');
    if (!$uri) {
        throw new RuntimeException('MONGODB_URI manquant');
    }

    $client = new Client($uri, ['serverSelectionTimeoutMS' => 5000]);
    $db = $client->selectDatabase(MONGO_DB_NAME);
    return $db;
}

// Collection des annonces validées
function getAnnoncesValidees(): Collection
{
    return getMongoDatabase()->selectCollection(MONGO_COLLECTION);
}
