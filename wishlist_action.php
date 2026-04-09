<?php
require_once 'config/database.php';
require_once 'config/session.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $concert_id = $_POST['concert_id'];

    try {
        // Check if already in wishlist
        $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND concert_id = ?");
        $stmt->execute([$user_id, $concert_id]);
        $wishlist = $stmt->fetch();

        if ($wishlist) {
            // Remove from wishlist
            $stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ?");
            $stmt->execute([$wishlist['id']]);
            echo json_encode(['status' => 'success', 'action' => 'removed']);
        } else {
            // Add to wishlist
            $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, concert_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $concert_id]);
            echo json_encode(['status' => 'success', 'action' => 'added']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Gagal memproses wishlist: ' . $e->getMessage()]);
    }
}
?>
