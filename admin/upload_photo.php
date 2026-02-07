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

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['photo'])) {
    echo json_encode(['success' => false, 'message' => 'Aucun fichier envoyé']);
    exit;
}

$file = $_FILES['photo'];
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
$max_size = 5 * 1024 * 1024; // 5MB

// Vérifier le type
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé. Utilisez JPG, PNG ou GIF']);
    exit;
}

// Vérifier la taille
if ($file['size'] > $max_size) {
    echo json_encode(['success' => false, 'message' => 'Fichier trop volumineux (max 5MB)']);
    exit;
}

// Créer le dossier img s'il n'existe pas
$upload_dir = __DIR__ . '/../img/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Générer un nom unique
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'candidat_' . time() . '_' . uniqid() . '.' . $extension;
$filepath = $upload_dir . $filename;

// Déplacer le fichier
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    echo json_encode([
        'success' => true,
        'filename' => 'img/' . $filename,
        'message' => 'Photo uploadée avec succès'
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload']);
}

