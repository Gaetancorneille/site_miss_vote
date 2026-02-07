<?php
session_start();
require_once __DIR__ . '/../db.php';

// Vérifier l'authentification
if (!isset($_SESSION['admin'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'add':
            // Ajouter un candidat
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $filiere = trim($_POST['filiere'] ?? '');
            $slogan = trim($_POST['slogan'] ?? '');
            $photo = trim($_POST['photo'] ?? '');
            
            if (empty($nom) || empty($prenom)) {
                throw new Exception('Le nom et prénom sont obligatoires');
            }
            
            $stmt = $pdo->prepare("INSERT INTO candidats (nom, prenom, filiere, slogan, photo) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $prenom, $filiere, $slogan, $photo]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Candidat ajouté avec succès',
                'id' => $pdo->lastInsertId()
            ]);
            break;
            
        case 'edit':
            // Modifier un candidat
            $id = (int)($_POST['id'] ?? 0);
            $nom = trim($_POST['nom'] ?? '');
            $prenom = trim($_POST['prenom'] ?? '');
            $filiere = trim($_POST['filiere'] ?? '');
            $slogan = trim($_POST['slogan'] ?? '');
            $photo = trim($_POST['photo'] ?? '');
            
            if (!$id) {
                throw new Exception('ID invalide');
            }
            
            if (empty($nom) || empty($prenom)) {
                throw new Exception('Le nom et prénom sont obligatoires');
            }
            
            $stmt = $pdo->prepare("UPDATE candidats SET nom = ?, prenom = ?, filiere = ?, slogan = ?, photo = ? WHERE id = ?");
            $stmt->execute([$nom, $prenom, $filiere, $slogan, $photo, $id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Candidat modifié avec succès'
            ]);
            break;
            
        case 'delete':
            // Supprimer un candidat
            $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
            
            if (!$id) {
                throw new Exception('ID invalide');
            }
            
            $stmt = $pdo->prepare("DELETE FROM candidats WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Candidat supprimé avec succès'
            ]);
            break;
            
        case 'get':
            // Récupérer un candidat
            $id = (int)($_GET['id'] ?? 0);
            
            if (!$id) {
                throw new Exception('ID invalide');
            }
            
            $stmt = $pdo->prepare("SELECT * FROM candidats WHERE id = ?");
            $stmt->execute([$id]);
            $candidat = $stmt->fetch();
            
            if (!$candidat) {
                throw new Exception('Candidat introuvable');
            }
            
            echo json_encode([
                'success' => true,
                'data' => $candidat
            ]);
            break;
            
        default:
            throw new Exception('Action invalide');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

