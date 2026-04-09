<?php
/**
 * Script untuk migrasi database secara otomatis.
 * Letakkan di root project, lalu akses http://localhost/figo/migrate_db.php
 */

require_once __DIR__ . '/config/config.php';

// Koneksi tanpa database dulu untuk membuat database jika belum ada
$dsn_no_db = 'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn_no_db, DB_USER, DB_PASS, $options);
    
    echo "<h1>Migrasi Database</h1>";
    
    // Ambil konten SQL
    $sqlFile = __DIR__ . '/database.sql';
    if (!file_exists($sqlFile)) {
        die("Error: File database.sql tidak ditemukan di " . $sqlFile);
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Membersihkan komentar dan memecah query (sederhana)
    // Catatan: Ini cara sederhana, tidak mendukung Prosedur/Trigger kompleks tapi cukup untuk database.sql ini.
    $queries = explode(';', $sql);
    
    echo "<ul>";
    foreach ($queries as $q) {
        $q = trim($q);
        if ($q === '') continue;
        
        try {
            $pdo->exec($q);
            // Ambil snippet untuk log
            $snippet = substr($q, 0, 50) . "...";
            echo "<li><span style='color:green'>[BERHASIL]</span> $snippet</li>";
        } catch (PDOException $e) {
            echo "<li><span style='color:orange'>[INFO/ERROR]</span> " . $e->getMessage() . "</li>";
        }
    }
    echo "</ul>";
    
    echo "<h2 style='color:green'>Migrasi Selesai!</h2>";
    echo "<p>Silakan cek halaman admin <a href='admin/pembelian/index.php'>Konfirmasi Pembelian</a> sekarang.</p>";
    echo "<p><strong>PENTING:</strong> Hapus file <code>migrate_db.php</code> ini demi keamanan setelah selesai.</p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red'>Gagal Koneksi ke MySQL</h2>";
    echo "<p>Pesan Error: " . $e->getMessage() . "</p>";
    echo "<p>Pastikan XAMPP MySQL sudah menyala (Start).</p>";
}
