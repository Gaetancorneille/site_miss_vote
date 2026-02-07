<?php
require_once 'db.php';
// Ne pas inclure header.php ici car on peut avoir besoin de rediriger ou afficher des erreurs

/*
  monetbil.php (NkwaPay Integration)
  - Environnement: SANDBOX par défaut
  - API_KEY et API_SECRET doivent être configurés
  - Avant mise en production:
      - remplacer API_KEY et API_URL (voir commentaires)
      - vérifier les URLs de callback/return
*/

$prix_vote = 100; // 1 vote = 100 XAF

$candidat_id = (int)($_POST['candidat_id'] ?? 0);
$nombre_votes = (int)($_POST['montant'] ?? 100);
$phone = trim($_POST['phone'] ?? '');
$votes = $nombre_votes / $prix_vote;

// Validation des paramètres
if (!$candidat_id || $nombre_votes < 1) {
    http_response_code(400);
    echo "Paramètres invalides";
    exit;
}

// Validation du numéro de téléphone (format camerounais: 237XXXXXXXXX ou 6XXXXXXXX)
if (empty($phone) || !preg_match('/^(237)?[0-9]{9}$/', preg_replace('/[^0-9]/', '', $phone))) {
    http_response_code(400);
    echo "Numéro de téléphone invalide. Format attendu: 237XXXXXXXXX ou 6XXXXXXXX";
    exit;
}

// Normaliser le numéro de téléphone (ajouter l'indicatif 237 si absent)
$phone_clean = preg_replace('/[^0-9]/', '', $phone);
if (strlen($phone_clean) == 9 && substr($phone_clean, 0, 1) == '6') {
    $phone_clean = '237' . $phone_clean;
}

$montant = $nombre_votes;

/* Enregistrer transaction pending */
$stmt = $pdo->prepare("INSERT INTO transactions (transaction_id_ext, candidat_id, telephone, montant, provider, statut, votes) VALUES ('', ?, ?, ?, 'nkwapay', 'pending', ?)");
$stmt->execute([$candidat_id, $phone_clean, $montant, $votes]);
$transaction_id = $pdo->lastInsertId();

/* NkwaPay - Configuration selon la documentation */
// Utiliser config.php si disponible, sinon utiliser les valeurs par défaut
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
    $API_KEY = defined('NKWAPAY_API_KEY') ? NKWAPAY_API_KEY : '';
    $API_URL = defined('NKWAPAY_API_URL') ? NKWAPAY_API_URL : 'https://api.pay.mynkwa.com/collect';
} else {
    $API_KEY = ''; // Clé API Sandbox
    $API_URL = 'https://api.pay.mynkwa.com/collect';
    // Pour production: $API_URL = 'https://api.pay.mynkwa.com/collect';
}
$envi = 'production';
/* Payload selon la documentation NkwaPay POST /collect
 * Body requis: amount (integer) et phoneNumber (string)
 */


// Log de la requête pour debug
file_put_contents(__DIR__ . '/nkwapay_debug.log', date('c') . " - Request to: $API_URL" . PHP_EOL . "Payload: " . json_encode($payload) . PHP_EOL, FILE_APPEND);

$ch = curl_init();
$payload = [
    'amount' => $montant,
    'currency' => 'XAF',
    'payer' => [
        "partyIdType" => "MSIDN",
        "partyId" => $phone_clean
    ],
    "payerMessage" => "Paiement pour vote",
    "payeeNote" => "Digitalis"
];
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://api.digitalispay.com/api/pay/request-to-pay',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_HTTPHEADER => [
        'accept: application/json',
        'Content-Type: application/json',
        'X-api-env: production'
        'X-API-Key: '''
    ],
    CURLOPT_TIMEOUT => 60, // Identique au test qui fonctionne
    CURLOPT_CONNECTTIMEOUT => 10, // Identique au test qui fonctionne
    CURLOPT_SSL_VERIFYPEER => false, // Identique au test qui fonctionne
    CURLOPT_SSL_VERIFYHOST => false, // Identique au test qui fonctionne
    // Suppression de FOLLOWLOCATION et MAXREDIRS qui ne sont pas dans le test
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
$curl_errno = curl_errno($ch);
$curl_info = curl_getinfo($ch);
curl_close($ch);

// Log de la réponse pour debug
file_put_contents(__DIR__ . '/nkwapay_debug.log', date('c') . " - Response HTTP Code: $http_code" . PHP_EOL . "Response: " . substr($response, 0, 500) . PHP_EOL . "cURL Info: " . json_encode($curl_info) . PHP_EOL . "---" . PHP_EOL, FILE_APPEND);

/* Gestion des erreurs cURL */
if ($curl_error || $curl_errno) {
    $error_msg = "cURL Error #$curl_errno: $curl_error";
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - $error_msg" . PHP_EOL . "URL: $API_URL" . PHP_EOL . "Payload: " . json_encode($payload) . PHP_EOL, FILE_APPEND);
    http_response_code(500);
    
    // Messages d'erreur plus détaillés
    if ($curl_errno == CURLE_OPERATION_TIMEOUTED || $curl_errno == CURLE_OPERATION_TIMEDOUT) {
        echo "Erreur: Timeout de connexion à NkwaPay. Vérifiez votre connexion internet ou réessayez plus tard.";
    } elseif ($curl_errno == CURLE_COULDNT_CONNECT) {
        echo "Erreur: Impossible de se connecter au serveur NkwaPay. Vérifiez votre connexion internet.";
    } elseif ($curl_errno == CURLE_SSL_CONNECT_ERROR) {
        echo "Erreur: Problème de connexion SSL avec NkwaPay.";
    } else {
        echo "Erreur de connexion à NkwaPay: " . htmlspecialchars($curl_error) . " (Code: $curl_errno)";
    }
    exit;
}

/* Gestion des erreurs HTTP - La documentation indique 201 pour succès */
if ($http_code !== 201 && $http_code !== 200) {
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - HTTP:$http_code - " . $response . PHP_EOL, FILE_APPEND);
    
    // Parser la réponse pour obtenir plus de détails
    $error_data = json_decode($response, true);
    $error_message = $error_data['message'] ?? 'Erreur inconnue';
    
    http_response_code(500);
    
    // Message d'erreur plus détaillé selon le code
    if ($http_code === 400) {
        require_once 'header.php';
        ?>
        <div class="error-card" style="background:var(--panel);padding:20px;border-radius:12px;margin:20px 0;border-left:4px solid #f0ad4e;">
            <h3 style="margin-top:0;color:#f0ad4e;">⚠️ Données invalides</h3>
            <p>Vérifiez le montant et le numéro de téléphone.</p>
            <div class="error-details" style="background:rgba(255,255,255,0.02);padding:10px;border-radius:6px;margin-top:12px;font-size:12px;color:var(--muted);">
                <strong>Détails:</strong> <?= htmlspecialchars($error_message) ?>
            </div>
            <div style="margin-top:16px;">
                <a href="vote.php?candidat_id=<?= $candidat_id ?>" class="btn" style="background:var(--accent);color:#0D0D0D;padding:10px 18px;border-radius:12px;font-weight:700;text-decoration:none;display:inline-block;">
                    ← Réessayer
                </a>
            </div>
        </div>
        <?php
        require_once 'footer.php';
    } elseif ($http_code === 401) {
        ?>
        <div class="error-card" style="background:var(--panel);padding:20px;border-radius:12px;margin:20px 0;border-left:4px solid #d9534f;">
            <h3 style="margin-top:0;color:#d9534f;">🔐 Clé API invalide</h3>
            <p>La clé API utilisée n'est pas valide ou a expiré.</p>
            <div class="error-details" style="background:rgba(255,255,255,0.02);padding:10px;border-radius:6px;margin-top:12px;font-size:12px;color:var(--muted);">
                <strong>Détails:</strong> <?= htmlspecialchars($error_message) ?>
            </div>
            <p style="margin-top:16px;color:var(--muted);font-size:13px;">Contactez l'administrateur pour résoudre ce problème.</p>
        </div>
        <?php
        require_once 'footer.php';
    } elseif ($http_code === 403) {
        ?>
        <div class="error-card" style="background:var(--panel);padding:20px;border-radius:12px;margin:20px 0;border-left:4px solid #d9534f;">
            <h3 style="margin-top:0;color:#d9534f;">🚫 Accès refusé</h3>
            <p>Vos permissions API ne permettent pas cette opération.</p>
            <div class="error-details" style="background:rgba(255,255,255,0.02);padding:10px;border-radius:6px;margin-top:12px;font-size:12px;color:var(--muted);">
                <strong>Détails:</strong> <?= htmlspecialchars($error_message) ?>
            </div>
            <p style="margin-top:16px;color:var(--muted);font-size:13px;">Vérifiez vos permissions dans votre compte NkwaPay.</p>
        </div>
        <?php
        require_once 'footer.php';
    } elseif ($http_code === 500) {
        require_once 'header.php';
        
        // Vérifier si on est en production
        $is_production = (strpos($API_URL, 'api.pay.mynkwa.com') !== false && strpos($API_URL, 'staging') === false);
        
        ?>
        <style>
        .error-card {
            background: var(--panel);
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            border-left: 4px solid #d9534f;
        }
        .error-card h3 {
            margin-top: 0;
            color: #d9534f;
        }
        .error-card ul {
            text-align: left;
            margin: 12px 0;
            padding-left: 20px;
        }
        .error-card li {
            margin: 6px 0;
        }
        .error-details {
            background: rgba(255,255,255,0.02);
            padding: 10px;
            border-radius: 6px;
            margin-top: 12px;
            font-size: 12px;
            color: var(--muted);
        }
        </style>
        <div class="error-card">
            <h3>❌ Erreur serveur</h3>
            <p>Désolé ce numéro ne peut pas effectuer de vote actuellement. Essayez avec d'autres numéros. <hr> Nous avons reçus les informations relatives à votre numéros et nous fixerons ce problème au plus vite. <hr> Merci </p>
            <div style="margin-top: 16px;">
                <a href="vote.php?candidat_id=<?= $candidat_id ?>" class="btn" style="background:var(--accent);color:#0D0D0D;padding:10px 18px;border-radius:12px;font-weight:700;text-decoration:none;display:inline-block;">
                    ← Réessayer
                </a>
            </div>
        </div>
        <?php
        require_once 'footer.php';
    } else {
        ?>
        <div class="error-card" style="background:var(--panel);padding:20px;border-radius:12px;margin:20px 0;border-left:4px solid #d9534f;">
            <h3 style="margin-top:0;color:#d9534f;">❌ Erreur lors de la création du paiement</h3>
            <p>Code HTTP: <strong><?= $http_code ?></strong></p>
            <div class="error-details" style="background:rgba(255,255,255,0.02);padding:10px;border-radius:6px;margin-top:12px;font-size:12px;color:var(--muted);">
                <strong>Détails:</strong> <?= htmlspecialchars($error_message) ?>
            </div>
            <p style="margin-top:16px;color:var(--muted);font-size:13px;">Consultez le fichier nkwapay_error.log pour plus de détails.</p>
            <div style="margin-top:16px;">
                <a href="vote.php?candidat_id=<?= $candidat_id ?>" class="btn" style="background:var(--accent);color:#0D0D0D;padding:10px 18px;border-radius:12px;font-weight:700;text-decoration:none;display:inline-block;">
                    ← Réessayer
                </a>
            </div>
        </div>
        <?php
        require_once 'footer.php';
    }
    exit;
}

$res = json_decode($response, true);

if (!$res) {
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - Invalid JSON response: " . $response . PHP_EOL, FILE_APPEND);
    http_response_code(500);
    echo "Réponse invalide de NkwaPay. Voir nkwapay_error.log";
    exit;
}

/* Selon la documentation, la réponse 201 contient:
 * - id: ID de la transaction NkwaPay
 * - amount, status, phoneNumber, etc.
 */
if (!isset($res['id'])) {
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - Missing 'id' in response: " . $response . PHP_EOL, FILE_APPEND);
    http_response_code(500);
    echo "Réponse inattendue de NkwaPay (ID manquant). Voir nkwapay_error.log";
    exit;
}

// Sauvegarder l'ID de transaction NkwaPay
$nkwapay_transaction_id = $res['id'];
try {
    $stmt = $pdo->prepare("UPDATE transactions SET transaction_id_ext = ? WHERE id = ?");
    $stmt->execute([$nkwapay_transaction_id, $transaction_id]);
    
    // Log pour debug
    file_put_contents(__DIR__ . '/nkwapay_debug.log', date('c') . " - Transaction $transaction_id updated with NkwaPay ID: $nkwapay_transaction_id" . PHP_EOL, FILE_APPEND);
} catch (Exception $e) {
    // Log l'erreur mais continue quand même
    file_put_contents(__DIR__ . '/nkwapay_error.log', date('c') . " - Error updating transaction $transaction_id: " . $e->getMessage() . PHP_EOL, FILE_APPEND);
}

// Le paiement est initié directement par SMS/USSD, pas de redirection
$votes= $nombre_votes / 100;
$pdo->prepare("
        UPDATE candidats
        SET vote_count = vote_count + ?
        WHERE id=?
    ")->execute([$votes, $candidat_id]);
// Rediriger vers la page de confirmation avec le statut "pending"
header('Location: retour.php?tid=' . $transaction_id);
exit;
?>
<!-- https://doughiest-leporine-edelmira.ngrok-free.dev/miss/retour.php?tid=10&status=pending -->