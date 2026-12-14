<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

$pdo = getDB();
$query = trim($_GET['q'] ?? '');
$bookings = [];
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_code'])) {
    $cancelCode = trim($_POST['cancel_code']);
    $stmt = $pdo->prepare(
    "UPDATE bookings
     SET status = 'cancelled'
     WHERE booking_code = ? AND status = 'confirmed' AND booking_date >= ?"
    );
    $stmt->execute([$cancelCode, date('Y-m-d')]); 
    if ($stmt->rowCount() > 0) {
        $notice = 'Reservasi ' . e($cancelCode) . ' berhasil dibatalkan.';
    } else {
        $notice = 'Reservasi tidak dapat dibatalkan atau sudah lewat.';
    }
    $query = $cancelCode;
}

if ($query !== '') {
    $stmt = $pdo->prepare(
        "SELECT b.*, c.name AS court_name, c.type AS court_type
         FROM bookings b
         JOIN courts c ON c.id = b.court_id
         WHERE b.booking_code = ? OR b.customer_phone = ?
         ORDER BY b.booking_date DESC, b.start_time DESC"
    );
    $stmt->execute([$query, $query]);
    $bookings = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cek Reservasi — PadelClub</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <?php require __DIR__ . '/includes/video-bg.php'; ?>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="index.php" class="brand">PadelClub<span>.id</span></a>
      <nav class="nav-links">
        <a href="index.php">Reservasi</a>
        <a href="my-bookings.php" class="active">Cek Reservasi</a>
        <a href="admin.php">Admin</a>
      </nav>
    </div>
  </header>

  <main class="container main-content">
    <section class="card" style="max-width: 760px; margin: 0 auto;">
      <h1>Cek &amp; Kelola Reservasi</h1>
      <p class="muted" style="margin-bottom: 1rem;">Masukkan Kode Booking (contoh: <code>PDL-20261209-XXXX</code>) atau Nomor HP Anda.</p>

      <?php if ($notice !== ''): ?>
        <div class="feedback success" style="margin-bottom: 1rem;"><?= $notice ?></div>
      <?php endif; ?>

      <form method="GET" class="search-bar">
        <input type="text" name="q" value="<?= e($query) ?>" placeholder="Kode Booking atau Nomor HP..." required>
        <button type="submit" class="btn-primary" style="width: auto;">Cari</button>
      </form>

      <?php if ($query !== ''): ?>
        <?php if (empty($bookings)): ?>
          <p class="muted" style="margin-top: 1.5rem;">Tidak ditemukan data reservasi untuk pencarian tersebut.</p>
        <?php else: ?>
          <div class="booking-list">
            <?php foreach ($bookings as $b): ?>
              <div class="booking-item">
                <div>
                  <div class="booking-head">
                    <code><?= e($b['booking_code']) ?></code>
                    <span class="status-pill status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span>
                  </div>
                  <h3><?= e($b['court_name']) ?> (<?= e($b['court_type']) ?>)</h3>
                  <p>
                    <?= e($b['booking_date']) ?> •
                    <?= e(substr($b['start_time'], 0, 5)) ?> - <?= e(substr($b['end_time'], 0, 5)) ?>
                    • <strong><?= e(formatRupiah((int) $b['total_price'])) ?></strong>
                  </p>
                  <p class="muted">Pemesan: <?= e($b['customer_name']) ?> (<?= e($b['customer_phone']) ?>)</p>
                </div>
                <?php if ($b['status'] === 'confirmed' && $b['booking_date'] >= date('Y-m-d')): ?>
                  <form method="POST" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?');">
                    <input type="hidden" name="cancel_code" value="<?= e($b['booking_code']) ?>">
                    <button type="submit" class="btn-danger">Batalkan</button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
