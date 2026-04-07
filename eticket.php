<?php
// eticket.php
require_once 'config/database.php';
require_once 'config/session.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$id = $_GET['id'] ?? null;
if (!$id) {
    redirect('history.php');
}

// Ambil data tiket
$stmt = $pdo->prepare("
    SELECT b.*, c.title as concert_title, c.artist, c.location, c.date_start, tc.category_name, bd.quantity, u.name as user_name
    FROM bookings b
    JOIN booking_details bd ON b.id = bd.booking_id
    JOIN ticket_categories tc ON bd.category_id = tc.id
    JOIN concerts c ON tc.concert_id = c.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$id, $_SESSION['user_id']]);
$ticket = $stmt->fetch();

if (!$ticket || $ticket['status'] === 'pending' || $ticket['status'] === 'cancelled') {
    redirect('history.php');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket - <?php echo htmlspecialchars($ticket['concert_title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #6366f1; padding: 40px 0; }
        .ticket-page { max-width: 800px; margin: auto; }
        .ticket-card {
            background: white; border-radius: 30px; overflow: hidden; position: relative;
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
        }
        .ticket-header {
            background: #1e293b; color: white; padding: 40px; position: relative;
        }
        .ticket-body { padding: 40px; position: relative; border-top: 2px dashed #e2e8f0; }
        .ticket-body::before, .ticket-body::after {
            content: ''; position: absolute; top: -15px; width: 30px; height: 30px;
            background: #6366f1; border-radius: 50%;
        }
        .ticket-body::before { left: -15px; }
        .ticket-body::after { right: -15px; }
        
        .qr-box {
            background: white; padding: 15px; border-radius: 15px; border: 1px solid #e2e8f0;
            display: inline-block;
        }
        .info-label { color: #64748b; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px; }
        .info-value { font-weight: 700; color: #1e293b; font-size: 1.1rem; }
        
        @media print {
            body { background: white; padding: 0; }
            .btn-print { display: none; }
            .ticket-card { box-shadow: none; border: 1px solid #eee; }
            .ticket-body::before, .ticket-body::after { display: none; }
        }
    </style>
</head>
<body>

<div class="container ticket-page">
    <div class="text-center mb-4">
        <button class="btn btn-light btn-print rounded-pill px-4" onclick="window.print()">
            <i class="bi bi-printer me-2"></i> Cetak E-Ticket
        </button>
        <a href="history.php" class="btn btn-link text-white text-decoration-none ms-3">Kembali ke Riwayat</a>
    </div>

    <div class="ticket-card">
        <div class="ticket-header">
            <div class="row align-items-center">
                <div class="col-8">
                    <h5 class="text-primary fw-800 mb-1">TiketKonser OFFICIAL TICKET</h5>
                    <h1 class="fw-800 mb-0"><?php echo htmlspecialchars($ticket['concert_title']); ?></h1>
                    <p class="text-muted mb-0"><?php echo htmlspecialchars($ticket['artist']); ?></p>
                </div>
                <div class="col-4 text-end">
                    <div class="badge bg-primary py-2 px-3 rounded-pill"><?php echo strtoupper($ticket['category_name']); ?></div>
                </div>
            </div>
        </div>

        <div class="ticket-body">
            <div class="row g-4">
                <div class="col-md-8">
                    <div class="row g-4">
                        <div class="col-6">
                            <div class="info-label">Nama Pemegang</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['user_name']); ?></div>
                        </div>
                        <div class="col-6">
                            <div class="info-label">Kategori</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['category_name']); ?> (<?php echo $ticket['quantity']; ?>x)</div>
                        </div>
                        <div class="col-6">
                            <div class="info-label">Tanggal</div>
                            <div class="info-value"><?php echo date('d F Y', strtotime($ticket['date_start'])); ?></div>
                        </div>
                        <div class="col-6">
                            <div class="info-label">Lokasi</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['location']); ?></div>
                        </div>
                        <div class="col-12 mt-4">
                            <div class="info-label">Kode Unik Tiket</div>
                            <div class="info-value font-monospace fs-4 text-primary"><?php echo $ticket['qr_code_data']; ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="info-label mb-3">Scan QR untuk Check-in</div>
                    <div class="qr-box">
                        <div id="qrcode"></div>
                    </div>
                    <div class="mt-3 small text-muted">Bawa tiket ini saat acara berlangsung</div>
                </div>
            </div>
        </div>
        
        <div class="bg-light p-4 text-center border-top">
            <small class="text-muted">Syarat & Ketentuan berlaku. Satu tiket hanya berlaku untuk satu kali masuk.</small>
        </div>
    </div>
</div>

<!-- QR Code Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById("qrcode"), {
        text: "<?php echo $ticket['qr_code_data']; ?>",
        width: 150,
        height: 150,
        colorDark : "#1e293b",
        colorLight : "#ffffff",
        correctLevel : QRCode.CorrectLevel.H
    });
</script>

</body>
</html>
