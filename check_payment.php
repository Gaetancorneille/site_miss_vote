<?php
/**
 * check_payment.php
 *
 * Vérifie l'état d'un paiement NkwaPay via GET /payments/{id}
 * Usage: check_payment.php?id=<payment_id>
 *
 * ⚠️ Destiné surtout au debug/admin, pas aux utilisateurs finaux.
 */

require_once 'db.php';

// Charger config NkwaPay si dispo
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
    $API_KEY = defined('NKWAPAY_API_KEY') ? NKWAPAY_API_KEY : null;
    $API_URL_BASE = 'https://api.pay.mynkwa.com'; // en prod
} else {
    // fallback: clés en dur (éviter en prod, juste pour tests)
    $API_KEY = 'UugbvViRS1N8gRRdUYnM7';
    $API_URL_BASE = 'https://api.pay.mynkwa.com';
}

$paymentId = trim($_GET['id'] ?? '');
$tId = trim($_GET['tid'] ?? '');


if ($paymentId === '') {
    http_response_code(400);
    echo "Paramètre 'id' manquant. Utilisation: check_payment.php?id=<payment_id>";
    exit;
}

$url = rtrim($API_URL_BASE, '/') . '/payments/' . urlencode($paymentId);

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-API-Key: ' . $API_KEY,
    ],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
$curl_errno = curl_errno($ch);
curl_close($ch);
$data = json_decode($response, true);
$status = $data['status'];
// Mettre à jour le statut de la transaction
$stmt = $pdo->prepare('UPDATE transactions SET statut = ? WHERE id = ?');
$stmt->execute([$status, $tId]);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Vérification paiement NkwaPay</title>
  <style>
    body{font-family:Arial,Helvetica,sans-serif;background:#0A1A2F;color:#EDEDED;padding:20px;}
    .card{background:#1F2A36;padding:20px;border-radius:10px;max-width:800px;margin:40px auto;border:1px solid rgba(255,255,255,0.1);}
    h1{margin-top:0;font-size:22px;}
    pre{background:#111827;padding:10px;border-radius:6px;overflow:auto;max-height:400px;}
    .ok{color:#5cb85c;}
    .warn{color:#f0ad4e;}
    .err{color:#ff6b6b;}
  </style>
</head>
<body>
  <div class="card">
    <h1>Vérification du paiement</h1>
    <p>ID paiement : <strong><?= htmlspecialchars($paymentId) ?></strong></p>
    <p>URL appelée : <code><?= htmlspecialchars($url) ?></code></p>
    <p>HTTP Code : <strong><?= (int)$http_code ?></strong></p>

    <?php if ($curl_error): ?>
      <p class="err">Erreur cURL #<?= (int)$curl_errno ?> : <?= htmlspecialchars($curl_error) ?></p>
    <?php endif; ?>

    <h2>Réponse brute</h2>
    <pre><?= htmlspecialchars($response) ?></pre>

    <?php
    
    if (is_array($data)):
    ?>
      <h2>Données parsées</h2>
      <pre><?php print_r($data); ?></pre>

      <?php if (isset($data['status'])): ?>
        <p>Statut du paiement : 
          <?php if ($data['status'] === 'success'): ?>
            <span class="ok">success ✅</span>
          <?php elseif ($data['status'] === 'pending'): ?>
            <span class="warn">pending ⏳</span>
          <?php else: ?>
            <span class="err"><?= htmlspecialchars($data['status']) ?> ❌</span>
          <?php endif; ?>
        </p>
      <?php endif; ?>
    <?php else: ?>
      <p class="warn">Impossible de parser la réponse JSON.</p>
    <?php endif; ?>
  </div>
</body>
</html>

<!-- je veux que tu prennes le fichiers checkpayment pour la logique des vote car lui il reussit mieux a obtenir les bonnes informations de paiements  donc il faudra que le fichier monetbill renvoit vers lui avec le numéro de transaction donne par nkwapay pour qu'il puisse en verifier le statut et mettre à jour la transaction et les votes dns la bd avant de renvoyer vers retour.php avec le bon statut . est ce faisable ? -->