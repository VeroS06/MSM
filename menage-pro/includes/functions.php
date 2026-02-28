<?php
define('BASE_URL', '/MSM2/menage-pro');

function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) redirect('/login.php');
}

function requireRole($role) {
    if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
        redirect('/index.php');
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function uploadFile($file, $folder = 'documents') {
    // Chemin absolu direct vers la racine du projet
    $uploadDir = 'C:/xampp/htdocs/MSM2/menage-pro/uploads/' . $folder . '/';

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) return false;
    if ($file['size'] > 5 * 1024 * 1024) return false;

    $filename = uniqid() . '_' . time() . '.' . $ext;
    $path = $uploadDir . $filename;

    if (move_uploaded_file($file['tmp_name'], $path)) {
        return 'uploads/' . $folder . '/' . $filename;
    }
    return false;
}


function updateNote($conn, $menage_id) {
    $stmt = $conn->prepare("SELECT AVG(note) as moy, COUNT(*) as nb FROM avis WHERE menage_id = ?");
    $stmt->bind_param("i", $menage_id);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    $stmt = $conn->prepare("UPDATE profils_menage SET note_moyenne = ?, nb_avis = ? WHERE user_id = ?");
    $stmt->bind_param("dii", $r['moy'], $r['nb'], $menage_id);
    $stmt->execute();
}

function stars($note) {
    $html = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= $i <= $note ? '★' : '☆';
    }
    $html .= '</span>';
    return $html;
}
