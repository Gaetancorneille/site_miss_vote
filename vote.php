<?php
require_once 'db.php';
$baseUrl = 'https://doughiest-leporine-edelmira.ngrok-free.dev/miss/';
// Récupération du candidat AVANT le header pour pouvoir définir les meta OG
$candidat_id = isset($_GET['candidat_id']) ? (int)$_GET['candidat_id'] : 0;
$cand = null;

if ($candidat_id) {
    $s = $pdo->prepare("SELECT * FROM candidats WHERE id = ?");
    $s->execute([$candidat_id]);
    $cand = $s->fetch();
}

// Préparer le titre de page et les meta OG si candidat trouvé
if ($cand) {
    $fullName = trim($cand['prenom'] . ' ' . $cand['nom']);
    $pageTitle = 'Vote pour ' . $fullName . ' — Miss & Mister ISSJP2';
    $ogTitle = $pageTitle;
    $ogDescription = 'Je vote pour ' . $fullName . ' au concours Miss & Mister ISSJP2. Soutiens-la/lui en votant aussi !';
  if (!empty($cand['photo'])) {
    $ogImage = $baseUrl . '/' . ltrim($cand['photo'], '/');
}
   else {
    $ogImage = $baseUrl . 'logo.png';
  }
    $ogUrl = $baseUrl . 'vote.php?candidat_id=' . $cand['id'];
  }  

require_once 'header.php';
?>

<style>
.form-card{ background:var(--panel); padding:16px;border-radius:12px; }
.form-card h3{ margin-top:0; font-size:18px; }
.form-control{ background:rgba(255,255,255,0.02); border:1px solid rgba(255,255,255,0.03); color:var(--text); }
.small-note{ color:var(--muted); font-size:13px; margin-top:8px; }
</style>

<div style="margin-top:10px;">
  <div class="form-card">
    <?php if ($cand): ?>
      <h3>Voter pour <?= htmlspecialchars($cand['prenom'].' '.$cand['nom']) ?></h3>

      <!-- Photo du candidat -->
      <?php if (!empty($cand['photo'])): ?>
        <div style="text-align:center;margin-bottom:16px;">
          <img src="<?= htmlspecialchars($cand['photo']) ?>"
               alt="Photo <?= htmlspecialchars($cand['prenom']) ?>"
               style="max-width:260px;max-height:420px;border-radius:12px;object-fit:cover;box-shadow:0 10px 30px rgba(0,0,0,0.5);">
        </div>
      <?php endif; ?>

      <form action="monetbil.php" method="POST">
        <input type="hidden" name="candidat_id" value="<?= $cand['id'] ?>"> 
        <label>Montant</label>
        <input type="number" name="nombre_votes" class="form-control" min="100" value="100" required> <br>
        <small>1 vote = 100 FCFA (Veuillez renseigner un multiple de 100)</small><br>
        <label class="form-label">Numéro de téléphone (MTN / Orange)</label>
        <input name="phone" required class="form-control mb-2" placeholder="695000000" inputmode="numeric" pattern="[0-9]{8,12}">
        <button class="btn" type="submit" style="background:var(--accent);color:#0D0D0D;font-weight:700;width:100%;border-radius:12px;padding:10px;margin-top:12px">Payer & Voter</button>
      </form>

    <?php else: ?>
      <h3>Candidat introuvable</h3>
      <p class="small-note">Retour à la liste des candidats.</p>
      <a href="index.php" class="btn btn-link" style="color:var(--accent)">Retour</a>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'footer.php'; ?>