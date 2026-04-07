<?php
// admin/export_bookings.php
require_once '../config/database.php';
require_once '../config/session.php';

if (!isAdmin()) {
    die("Akses ditolak.");
}

$status_filter = $_GET['status'] ?? '';
$format = $_GET['format'] ?? 'csv';

$query = "
    SELECT b.id, u.name as user_name, u.email as user_email, c.title as concert_title, tc.category_name, bd.quantity, b.total_price, b.status, b.created_at
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN booking_details bd ON b.id = bd.booking_id
    JOIN ticket_categories tc ON bd.category_id = tc.id
    JOIN concerts c ON tc.concert_id = c.id
";

if ($status_filter && $status_filter !== '') {
    if ($status_filter === 'cancelled_all') {
        $query .= " WHERE b.status IN ('cancelled', 'rejected')";
    } else {
        $query .= " WHERE b.status = " . $pdo->quote($status_filter);
    }
}

$query .= " ORDER BY b.created_at DESC";
$stmt = $pdo->query($query);
$bookings = $stmt->fetchAll();

$filename = 'laporan_tiket_' . date('Y-m-d');

// --- EXPORT JSON ---
if ($format === 'json') {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '.json"');
    echo json_encode($bookings, JSON_PRETTY_PRINT);
    exit();
}

// --- EXPORT CSV ---
if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID Booking', 'Pelanggan', 'Email', 'Konser', 'Kategori', 'Jumlah', 'Total', 'Status', 'Tanggal']);
    foreach ($bookings as $b) {
        fputcsv($output, ['#' . str_pad($b['id'], 5, '0', STR_PAD_LEFT), $b['user_name'], $b['user_email'], $b['concert_title'], $b['category_name'], $b['quantity'], $b['total_price'], strtoupper($b['status']), $b['created_at']]);
    }
    fclose($output);
    exit();
}

// --- EXPORT WORD / EXCEL (HTML Based) ---
if ($format === 'word' || $format === 'excel') {
    if ($format === 'word') {
        header("Content-type: application/vnd.ms-word");
        header("Content-Disposition: attachment;Filename=" . $filename . ".doc");
    } else {
        header("Content-type: application/vnd.ms-excel");
        header("Content-Disposition: attachment;Filename=" . $filename . ".xls");
    }
    ?>
    <style>table { border-collapse: collapse; width: 100%; } th, td { border: 1px solid #000; padding: 10px; text-align: left; }</style>
    <h2>LAPORAN PENJUALAN TIKET KONSER</h2>
    <p>Tanggal Ekspor: <?php echo date('d/m/Y H:i'); ?></p>
    <table>
        <thead>
            <tr>
                <th style="background:#eee">ID</th>
                <th style="background:#eee">Pelanggan</th>
                <th style="background:#eee">Konser</th>
                <th style="background:#eee">Kategori</th>
                <th style="background:#eee">Jumlah</th>
                <th style="background:#eee">Total</th>
                <th style="background:#eee">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($bookings as $b): ?>
            <tr>
                <td>#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></td>
                <td><?php echo $b['user_name']; ?> (<?php echo $b['user_email']; ?>)</td>
                <td><?php echo $b['concert_title']; ?></td>
                <td><?php echo $b['category_name']; ?></td>
                <td><?php echo $b['quantity']; ?></td>
                <td>Rp <?php echo number_format($b['total_price'], 0, ',', '.'); ?></td>
                <td><?php echo strtoupper($b['status']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php
    exit();
}

// --- EXPORT PDF (Browser Print Layout) ---
if ($format === 'pdf') {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Download Laporan PDF</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            @media print {
                .no-print { display: none; }
                body { padding: 0; margin: 0; }
                .container { max-width: 100%; width: 100%; }
            }
            body { font-family: sans-serif; }
            table th { background-color: #f1f5f9 !important; }
        </style>
    </head>
    <body onload="window.print()">
        <div class="container py-5">
            <div class="text-center mb-5">
                <h1 class="fw-bold">LAPORAN PENJUALAN TIKET</h1>
                <p class="text-muted">Platform TiketKonser - Dicetak pada <?php echo date('d/m/Y H:i'); ?></p>
            </div>

            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pelanggan</th>
                        <th>Event</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($bookings as $b): ?>
                    <tr>
                        <td class="small fw-bold">#<?php echo str_pad($b['id'], 5, '0', STR_PAD_LEFT); ?></td>
                        <td><?php echo $b['user_name']; ?></td>
                        <td><?php echo $b['concert_title']; ?></td>
                        <td><?php echo $b['category_name']; ?></td>
                        <td><?php echo $b['quantity']; ?></td>
                        <td>Rp <?php echo number_format($b['total_price'], 0, ',', '.'); ?></td>
                        <td><span class="badge bg-secondary"><?php echo strtoupper($b['status']); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="no-print mt-5 text-center">
                <button onclick="window.close()" class="btn btn-secondary">Tutup Halaman</button>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}
?>
