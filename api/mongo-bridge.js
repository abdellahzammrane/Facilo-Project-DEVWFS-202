// Pont Node.js vers MongoDB Atlas (le runtime PHP de Vercel n'a pas ext-mongodb).
// Appelé uniquement par le PHP, protégé par le secret MONGO_BRIDGE_SECRET.
const { MongoClient } = require('mongodb');

// Variable optionnelle MONGODB_DB (par défaut : facilo_db, la base déjà créée)
const DB_NAME = process.env.MONGODB_DB || 'facilo_db';
const COLLECTION = 'annonces_validees';
let client = null;
let indexReady = false;

async function getCollection() {
  if (!client) {
    client = new MongoClient(process.env.MONGODB_URI, { serverSelectionTimeoutMS: 5000 });
  }
  await client.connect();
  const col = client.db(DB_NAME).collection(COLLECTION);
  if (!indexReady) {
    await col.createIndex({ annonce_id: 1 }, { unique: true }); // évite les doublons
    indexReady = true;
  }
  return col;
}

// Valide et normalise une annonce au format du sprint ; null si invalide
function toDoc(a) {
  a = a || {};
  const id = Number(a.annonce_id);
  if (!Number.isInteger(id) || id <= 0 || !a.titre || !a.ville) return null;
  return {
    annonce_id: id,
    titre: String(a.titre),
    categorie: String(a.categorie || ''),
    ville: String(a.ville),
    prix: Number(a.prix) || 0,
    vendeur: String(a.vendeur || ''),
    date_validation: new Date(),
    statut: 'validee',
  };
}

module.exports = async (req, res) => {
  const secret = process.env.MONGO_BRIDGE_SECRET;
  if (!secret || req.headers['x-bridge-secret'] !== secret) {
    return res.status(401).json({ success: false, message: 'Non autorisé.' });
  }
  if (!process.env.MONGODB_URI) {
    return res.status(500).json({ success: false, message: 'MONGODB_URI manquant.' });
  }

  try {
    const col = await getCollection();

    if (req.method === 'GET') {
      await client.db(DB_NAME).command({ ping: 1 });
      return res.status(200).json({ success: true, ping: true, documents: await col.countDocuments() });
    }

    if (req.method === 'POST') {
      const body = req.body || {};

      // Plusieurs annonces (synchronisation)
      if (Array.isArray(body.annonces)) {
        const ops = body.annonces.map(toDoc).filter(Boolean)
          .map((doc) => ({ updateOne: { filter: { annonce_id: doc.annonce_id }, update: { $setOnInsert: doc }, upsert: true } }));
        if (!ops.length) return res.status(400).json({ success: false, message: 'Aucune annonce valide.' });
        const r = await col.bulkWrite(ops, { ordered: false });
        return res.status(200).json({ success: true, inserted: r.upsertedCount, already: ops.length - r.upsertedCount });
      }

      // Une seule annonce (validation)
      const doc = toDoc(body.annonce);
      if (!doc) return res.status(400).json({ success: false, message: 'Annonce invalide.' });
      const r = await col.updateOne({ annonce_id: doc.annonce_id }, { $setOnInsert: doc }, { upsert: true });
      return res.status(200).json({ success: true, inserted: r.upsertedCount === 1 });
    }

    return res.status(405).json({ success: false, message: 'Méthode non autorisée.' });
  } catch (e) {
    console.error('mongo-bridge:', e.message);
    return res.status(500).json({ success: false, message: 'Erreur MongoDB.' });
  }
};
