# Intégration NkwaPay - Documentation

## 📋 Vue d'ensemble

Ce projet utilise l'API NkwaPay pour collecter les paiements par mobile money (MTN/Orange) au Cameroun.

## 🔧 Configuration

### 1. Endpoint API

- **Sandbox**: `https://api.pay.staging.mynkwa.com/collect`
- **Production**: `https://api.pay.mynkwa.com/collect`

### 2. Authentification

- **Header**: `X-API-Key: <votre-clé-api>`
- **Content-Type**: `application/json`

### 3. Flux de paiement

#### POST /collect - Initier un paiement

**Request Body:**
```json
{
  "amount": 1000,
  "phoneNumber": "237650000000"
}
```

**Response 201:**
```json
{
  "id": "uuid-de-la-transaction",
  "amount": 1000,
  "status": "pending",
  "phoneNumber": "237650000000",
  "createdAt": "2023-11-07T05:31:56Z",
  ...
}
```

Le paiement est initié directement par SMS/USSD. L'utilisateur reçoit une demande de confirmation sur son téléphone.

#### GET /payments/{id} - Vérifier le statut

Permet de vérifier le statut d'un paiement en utilisant l'ID retourné par POST /collect.

## 📁 Fichiers modifiés

### 1. `monetbil.php`
- ✅ Utilise l'endpoint `/collect` (pas `/nkwa-pay/collect`)
- ✅ Envoie `amount` et `phoneNumber` dans le body
- ✅ Valide et normalise le numéro de téléphone (format camerounais)
- ✅ Gère la réponse 201 avec l'ID de transaction
- ✅ Sauvegarde l'ID NkwaPay dans `transaction_id_ext`
- ✅ Redirige vers `retour.php` avec statut "pending"

### 2. `notify.php` (Webhook)
- ✅ Reçoit les notifications de statut de paiement
- ✅ Vérifie la signature HMAC SHA256 (header `X-Sig`)
- ✅ Met à jour le statut de la transaction
- ✅ Crée les votes lorsque le paiement est réussi
- ✅ Met à jour `vote_count` dans la table `candidats`

### 3. `retour.php`
- ✅ Affiche le statut du paiement (success/pending/failed)
- ✅ Message adapté selon le statut
- ✅ Confettis uniquement en cas de succès

### 4. `schema.sql`
- ✅ Ajout de la colonne `vote_count` dans la table `candidats`

## 🔐 Sécurité

### Webhook Signature

NkwaPay envoie une signature HMAC SHA256 dans le header `X-Sig`:
```
X-Sig: hash_hmac('sha256', $body, $API_SECRET)
```

Le fichier `notify.php` vérifie cette signature avant de traiter le webhook.

### Configuration des clés

1. Créer `config.php` à partir de `config.example.php`
2. Remplir vos clés API réelles
3. **NE JAMAIS** commiter `config.php` dans Git

## 🧪 Tests

### Format du numéro de téléphone

- Format accepté: `237XXXXXXXXX` ou `6XXXXXXXX`
- Le système normalise automatiquement en ajoutant `237` si nécessaire

### Statuts de transaction

- `pending`: Paiement en attente de confirmation
- `success`: Paiement confirmé
- `failed`: Paiement échoué

## 📝 Logs

Les logs sont enregistrés dans:
- `nkwapay_error.log`: Erreurs (HTTP, cURL, base de données)
- `nkwapay_webhook.log`: Webhooks reçus (pour debug)

## 🚀 Passage en production

1. Modifier `monetbil.php`:
   ```php
   $API_URL = 'https://api.pay.mynkwa.com/collect';
   $API_KEY = 'VOTRE_CLE_PRODUCTION';
   ```

2. Modifier `notify.php`:
   ```php
   $API_SECRET = 'VOTRE_SECRET_PRODUCTION';
   ```

3. Vérifier que les URLs de webhook sont accessibles en HTTPS

4. Tester avec de petits montants avant de passer en production complète

## ⚠️ Notes importantes

- Le paiement est initié directement, pas de page de redirection
- L'utilisateur doit confirmer le paiement sur son téléphone
- Le webhook peut prendre quelques secondes à arriver
- En cas de doute, utiliser GET /payments/{id} pour vérifier le statut

