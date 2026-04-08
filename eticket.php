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
    <title>Digital Pass | <?php echo htmlspecialchars($ticket['concert_title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #f1f5f9; 
            padding: 60px 0;
            color: #0f172a;
        }
        .ticket-wrapper { max-width: 900px; margin: auto; }
        
        /* The Actual Ticket Card (Premium White) */
        .ticket-card {
            background: white; 
            border-radius: 40px; 
            overflow: hidden; 
            position: relative;
            box-shadow: 0 40px 100px rgba(0,0,0,0.5);
            color: #0f172a;
        }
        
        .ticket-visual {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            padding: 50px;
            color: white;
            position: relative;
        }
        
        .ticket-visual::after {
            content: '';
            position: absolute;
            top: 0; right: 0; bottom: 0; left: 0;
            background: url('uploads/concert_posters/<?php echo $ticket['image']; ?>');
            background-size: cover;
            background-position: center;
            opacity: 0.2;
            mix-blend-mode: overlay;
        }
        
        .ticket-details { padding: 50px; position: relative; border-top: 3px dashed #e2e8f0; background: #fff; }
        
        /* Ticket Cutouts */
        .ticket-details::before, .ticket-details::after {
            content: ''; position: absolute; top: -20px; width: 40px; height: 40px;
            background: #f1f5f9; border-radius: 50%;
        }
        .ticket-details::before { left: -20px; }
        .ticket-details::after { right: -20px; }
        
        .qr-container {
            background: #f8fafc;
            padding: 24px;
            border-radius: 32px;
            border: 1px solid #e2e8f0;
            display: inline-block;
        }
        
        .info-label { color: #94a3b8; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 800; margin-bottom: 8px; }
        .info-value { font-weight: 800; color: #1e293b; font-size: 1.25rem; ls-tight: -0.02em; }
        
        .brand-pill { background: rgba(139, 92, 246, 0.1); color: var(--primary); font-weight: 800; padding: 10px 20px; border-radius: 99px; font-size: 0.75rem; border: 1px solid rgba(139, 92, 246, 0.2); }

        @media print {
            body { background: white; padding: 0; color: black; }
            .no-print { display: none; }
            .ticket-card { box-shadow: none; border: 1px solid #eee; border-radius: 0; }
            .ticket-visual { background: #f8fafc !important; color: black !important; }
            .ticket-visual::after { display: none; }
            .ticket-details::before, .ticket-details::after { display: none; }
            .ticket-details { border-top: 1px solid #eee; }
        }
    </style>
</head>
<body>

<div class="container ticket-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-5 no-print">
        <a href="history.php" class="btn btn-sonic btn-sonic-outline px-4">
            <i class="bi bi-arrow-left me-2"></i> Back to Pulse
        </a>
        <button class="btn btn-sonic btn-sonic-cyan px-4" onclick="window.print()">
            <i class="bi bi-printer-fill me-2"></i> Print Transmission
        </button>
    </div>

    <div class="ticket-card animate-fade-in">
        <div class="ticket-visual">
            <div class="position-relative z-index-2">
                <div class="d-flex justify-content-between align-items-start mb-5">
                    <div>
                        <div class="brand-pill mb-4 text-uppercase">E-Tiket Resmi TiketHub</div>
                        <h1 class="display-3 fw-800 mb-0 ls-tight"><?php echo htmlspecialchars($ticket['concert_title']); ?></h1>
                        <h4 class="text-white opacity-75 fw-800 mb-0 text-uppercase"><?php echo htmlspecialchars($ticket['artist']); ?></h4>
                    </div>
                    <div class="text-end">
                        <div class="badge bg-white text-primary py-3 px-4 rounded-4 fw-800 fs-5 mb-3 shadow-lg"><?php echo strtoupper($ticket['category_name']); ?></div>
                        <div class="text-white opacity-50 small fw-bold">ID TIKET: #<?php echo str_pad($ticket['id'], 6, '0', STR_PAD_LEFT); ?></div>
                    </div>
                </div>
                
                <div class="row mt-5">
                    <div class="col-6 col-md-4">
                        <div class="info-label text-white opacity-50">TANGGAL / WAKTU</div>
                        <div class="info-value text-white"><?php echo date('d M Y, H:i', strtotime($ticket['date_start'])); ?></div>
                    </div>
                    <div class="col-6 col-md-8">
                        <div class="info-label text-white opacity-50">LOKASI EVENT</div>
                        <div class="info-value text-white"><?php echo htmlspecialchars($ticket['location']); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ticket-details">
            <div class="row align-items-center g-5">
                <div class="col-md-7">
                    <div class="row g-4">
                        <div class="col-12 col-md-6">
                            <div class="info-label">PEMILIK TIKET</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['user_name']); ?></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="info-label">JUMLAH TIKET</div>
                            <div class="info-value"><?php echo $ticket['quantity']; ?> PAX</div>
                        </div>
                        <div class="col-12 mt-5">
                            <div class="bg-light p-4 rounded-4 border">
                                <div class="info-label mb-2">SYSTEM TRANSMISSION KEY</div>
                                <div class="info-value font-monospace fs-4 text-primary"><?php echo $ticket['qr_code_data']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-5 text-center">
                    <div class="qr-container shadow-sm mb-3">
                        <div id="qrcode"></div>
                    </div>
                    <p class="small text-muted fw-bold mb-0 mt-3 text-uppercase ls-tight">Scan for Access Authorization</p>
                </div>
            </div>
            
            <div class="mt-5 pt-5 border-top text-center opacity-50">
                <p class="small fw-bold mb-0">Tiket ini secara otomatis divalidasi oleh sistem. Mohon tidak memberikan akses kepada siapapun.</p>
            </div>
        </div>
    </div>
</div>

<!-- QR Code Library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById("qrcode"), {
        text: "<?php echo $ticket['qr_code_data']; ?>",
        width: 180,
        height: 180,
        colorDark : "#0f172a",
        colorLight : "#f8fafc",
        correctLevel : QRCode.CorrectLevel.H
    });
</script>

<style>
.animate-fade-in { animation: fadeIn 0.8s cubic-bezier(0.16, 1, 0.3, 1) both; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
</style>

</body>
</html>

