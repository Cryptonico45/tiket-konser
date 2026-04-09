<?php
require_once 'config/database.php';

try {
    echo "<h2>Memeriksa Tabel Wishlist...</h2>";
    $pdo->exec("CREATE TABLE IF NOT EXISTS wishlist (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        concert_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (concert_id) REFERENCES concerts(id) ON DELETE CASCADE,
        UNIQUE(user_id, concert_id)
    )");
    echo "<p style='color:green;'>✓ Tabel 'wishlist' berhasil disiapkan.</p>";
    echo "<hr><a href='explore.php'>Kembali ke Halaman Jelajahi</a>";
} catch (PDOException $e) {
    echo "<p style='color:red;'>Gagal: " . $e->getMessage() . "</p>";
}
?>
