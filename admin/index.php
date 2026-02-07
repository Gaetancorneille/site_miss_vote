<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}
require_once __DIR__ . '/../db.php';

// données
$candidats = $pdo->query("SELECT * FROM candidats ORDER BY id DESC")->fetchAll();
$total_votes = (int)$pdo->query("SELECT SUM(vote_count) FROM candidats")->fetchColumn();
$total_transactions = (int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
$total_candidats = (int)$pdo->query("SELECT COUNT(*) FROM candidats")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="shortcut icon" href="../favicon.png" type="image/x-icon">
<style>
body{ background:linear-gradient(180deg,#051025,#081226); color:#EDEDED; font-family:'Poppins',sans-serif; padding:14px; }
.header{ display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:14px;}
.card{ background:#122034; padding:12px;border-radius:10px; border:1px solid rgba(255,255,255,0.03); text-align:center;}
.table{ width:100%; border-collapse:collapse; margin-top:12px; }
.table th, .table td{ padding:8px; border-bottom:1px solid rgba(255,255,255,0.03); text-align:left; font-size:14px; }
.btn{ padding:6px 10px; border-radius:6px; text-decoration:none; font-weight:600; cursor:pointer; border:none; }
.btn-primary{ background:#C9A227; color:#0D0D0D; }
.btn-secondary{ background:#444; color:#fff; }
.btn-danger{ background:#d9534f; color:#fff; }
.actions{ display:flex; gap:6px; flex-wrap:wrap; }
.badge-small{ font-size:12px; color:#BFBFBF; }
@media(max-width:600px){
 .header{ flex-direction:column; align-items:flex-start; }
 .table td{ font-size:13px; }
}

/* Modale simple */
.modal-backdrop{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,0.7);
  display:flex;
  align-items:center;
  justify-content:center;
  z-index:999;
}
.modal-hidden{ display:none; }
.modal-card{
  background:#122034;
  border-radius:12px;
  padding:18px;
  width:100%;
  max-width:480px;
  box-shadow:0 18px 40px rgba(2,6,12,0.7);
  border:1px solid rgba(255,255,255,0.06);
}
.modal-card h3{ margin-top:0; margin-bottom:10px; }
.form-group{ margin-bottom:10px; }
.form-group label{ display:block; font-size:13px; margin-bottom:4px; }
.form-control{
  width:100%;
  padding:8px 10px;
  border-radius:8px;
  border:1px solid rgba(255,255,255,0.1);
  background:rgba(255,255,255,0.03);
  color:#EDEDED;
  font-family:'Poppins',sans-serif;
  font-size:13px;
}
.form-control:focus{ outline:none; border-color:#C9A227; }
.modal-footer{ display:flex; justify-content:flex-end; gap:8px; margin-top:12px; }
.thumb{ width:60px; height:60px; border-radius:8px; object-fit:cover; }
</style>
</head>
<body>
<div class="header">
  <div>
    <h2>Admin Dashboard</h2>
    <div style="color:#BFBFBF">Bienvenue <?= htmlspecialchars($_SESSION['admin']['nom'] ?? $_SESSION['admin']['username'] ?? '') ?></div>
  </div>
  <div style="display:flex;gap:8px">
    <div class="card">Votes<br><strong><?= $total_votes ?></strong></div>
    <div class="card">Transactions<br><strong><?= $total_transactions ?></strong></div>
    <div class="card">Candidats<br><strong><?= $total_candidats ?></strong></div>
  </div>
  <div>
    <button class="btn btn-secondary" onclick="window.location='logout.php'">Déconnexion</button>
  </div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
  <h3>Liste des candidats</h3>
  <button class="btn btn-primary" onclick="openAddModal()">+ Ajouter un candidat</button>
</div>

<table class="table">
  <thead>
    <tr>
      <th>Photo</th>
      <th>Nom</th>
      <th>Filière</th>
      <th>Votes</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach($candidats as $c): ?>
    <tr>
      <td><img src="../<?= htmlspecialchars($c['photo']) ?>" alt="" class="thumb"></td>
      <td><?= htmlspecialchars($c['prenom'].' '.$c['nom']) ?></td>
      <td><?= htmlspecialchars($c['filiere']) ?></td>
      <td>
        <span class="badge-small"><?= (int)($c['vote_count'] ?? 0) ?> votes</span>
      </td>
      <td>
        <div class="actions">
          <button class="btn btn-primary" onclick='openEditModal(<?= json_encode($c) ?>)'>Éditer</button>
          <button class="btn btn-danger" onclick="confirmDelete(<?= $c['id'] ?>)">Supprimer</button>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<!-- Modale Ajouter / Éditer -->
<div id="modal-candidat" class="modal-backdrop modal-hidden">
  <div class="modal-card">
    <h3 id="modal-title">Ajouter un candidat</h3>
    <form id="form-candidat">
      <input type="hidden" name="id" id="cand-id">
      <div class="form-group">
        <label>Prénom</label>
        <input type="text" name="prenom" id="cand-prenom" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Nom</label>
        <input type="text" name="nom" id="cand-nom" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Filière</label>
        <input type="text" name="filiere" id="cand-filiere" class="form-control">
      </div>
      <div class="form-group">
        <label>Slogan</label>
        <textarea name="slogan" id="cand-slogan" class="form-control" rows="2"></textarea>
      </div>
      <div class="form-group">
        <label>URL Photo (ou utiliser l'upload)</label>
        <input type="text" name="photo" id="cand-photo" class="form-control">
      </div>
      <div class="form-group">
        <label>Upload Photo</label>
        <input type="file" id="upload-input" class="form-control" accept="image/*">
        <small style="font-size:11px;color:#BFBFBF;">Optionnel. La photo sera uploadée dans le dossier <code>img/</code>.</small>
      </div>
      <div id="modal-error" style="color:#ff6b6b;font-size:13px;display:none;margin-top:6px;"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<!-- Modale Confirmation suppression -->
<div id="modal-delete" class="modal-backdrop modal-hidden">
  <div class="modal-card">
    <h3>Confirmer la suppression</h3>
    <p>Voulez-vous vraiment supprimer ce candidat ? Cette action est irréversible.</p>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Annuler</button>
      <button type="button" class="btn btn-danger" id="btn-delete-confirm">Supprimer</button>
    </div>
  </div>
</div>

<script>
const modal = document.getElementById('modal-candidat');
const modalTitle = document.getElementById('modal-title');
const modalError = document.getElementById('modal-error');
const form = document.getElementById('form-candidat');
const uploadInput = document.getElementById('upload-input');
const photoInput = document.getElementById('cand-photo');

function openAddModal() {
  modalTitle.textContent = 'Ajouter un candidat';
  form.reset();
  document.getElementById('cand-id').value = '';
  modalError.style.display = 'none';
  modal.classList.remove('modal-hidden');
}

function openEditModal(c) {
  modalTitle.textContent = 'Éditer le candidat';
  document.getElementById('cand-id').value = c.id;
  document.getElementById('cand-prenom').value = c.prenom;
  document.getElementById('cand-nom').value = c.nom;
  document.getElementById('cand-filiere').value = c.filiere || '';
  document.getElementById('cand-slogan').value = c.slogan || '';
  document.getElementById('cand-photo').value = c.photo || '';
  modalError.style.display = 'none';
  modal.classList.remove('modal-hidden');
}

function closeModal() {
  modal.classList.add('modal-hidden');
}

// Upload de photo
uploadInput.addEventListener('change', function () {
  if (!uploadInput.files.length) return;
  const file = uploadInput.files[0];
  const formData = new FormData();
  formData.append('photo', file);

  modalError.style.display = 'none';
  modalError.textContent = '';

  fetch('upload_photo.php', {
    method: 'POST',
    body: formData
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        photoInput.value = data.filename;
      } else {
        modalError.textContent = data.message || 'Erreur lors de l\'upload';
        modalError.style.display = 'block';
      }
    })
    .catch(() => {
      modalError.textContent = 'Erreur réseau lors de l\'upload';
      modalError.style.display = 'block';
    });
});

// Soumission formulaire add/edit
form.addEventListener('submit', function (e) {
  e.preventDefault();
  modalError.style.display = 'none';

  const formData = new FormData(form);
  const id = formData.get('id');
  const action = id ? 'edit' : 'add';
  formData.append('action', action);

  fetch('api.php', {
    method: 'POST',
    body: formData
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // Recharger la page pour voir les changements
        window.location.reload();
      } else {
        modalError.textContent = data.message || 'Erreur lors de l\'enregistrement';
        modalError.style.display = 'block';
      }
    })
    .catch(() => {
      modalError.textContent = 'Erreur réseau lors de l\'enregistrement';
      modalError.style.display = 'block';
    });
});

// Suppression
const modalDelete = document.getElementById('modal-delete');
const btnDeleteConfirm = document.getElementById('btn-delete-confirm');
let deleteId = null;

function confirmDelete(id) {
  deleteId = id;
  modalDelete.classList.remove('modal-hidden');
}

function closeDeleteModal() {
  deleteId = null;
  modalDelete.classList.add('modal-hidden');
}

btnDeleteConfirm.addEventListener('click', function () {
  if (!deleteId) return;

  fetch('api.php?action=delete&id=' + encodeURIComponent(deleteId), {
    method: 'GET'
  })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        window.location.reload();
      } else {
        alert(data.message || 'Erreur lors de la suppression');
      }
    })
    .catch(() => {
      alert('Erreur réseau lors de la suppression');
    });
});
</script>
</body>

</html>

