<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['status'])) {
    $id     = (int) $_POST['booking_id'];
    $status = $_POST['status'];
    if (in_array($status, ['confirmed', 'completed', 'cancelled'], true)) {
        $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
    }
    header('Location: admin.php');
    exit;
}

$filterDate = $_GET['date'] ?? '';
$sql = "SELECT b.*, c.name AS court_name
        FROM bookings b
        JOIN courts c ON c.id = b.court_id";
$params = [];

if ($filterDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $sql .= " WHERE b.booking_date = ?";
    $params[] = $filterDate;
}

$sql .= " ORDER BY b.booking_date DESC, b.start_time ASC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$stats = $pdo->query(
    "SELECT
       COUNT(*) AS total_bookings,
       SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS active_bookings,
       COALESCE(SUM(CASE WHEN status IN ('confirmed', 'completed') THEN total_price ELSE 0 END), 0) AS total_revenue
     FROM bookings"
)->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — PadelClub</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <?php require __DIR__ . '/includes/video-bg.php'; ?>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="index.php" class="brand">PadelClub<span>.id</span></a>
      <nav class="nav-links">
        <a href="index.php">Reservasi</a>
        <a href="my-bookings.php">Cek Reservasi</a>
        <a href="admin.php" class="active">Admin</a>
      </nav>
    </div>
  </header>

  <main class="container main-content">
    <div class="stats-grid">
      <div class="card stat-card">
        <span>Total Reservasi</span>
        <strong><?= (int) $stats['total_bookings'] ?></strong>
      </div>
      <div class="card stat-card">
        <span>Jadwal Aktif</span>
        <strong><?= (int) $stats['active_bookings'] ?></strong>
      </div>
      <div class="card stat-card">
        <span>Estimasi Pendapatan</span>
        <strong><?= e(formatRupiah((int) $stats['total_revenue'])) ?></strong>
      </div>
    </div>

    <section class="card" style="margin-top: 1.5rem;">
      <div class="table-header">
        <h2>Daftar Reservasi Masuk</h2>
        <form method="GET" class="filter-form">
          <input type="date" name="date" value="<?= e($filterDate) ?>">
          <button type="submit" class="btn-secondary">Filter</button>
          <?php if ($filterDate !== ''): ?>
            <a href="admin.php" class="btn-link">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Kode</th>
              <th>Tanggal &amp; Jam</th>
              <th>Lapangan</th>
              <th>Pemesan</th>
              <th>Total</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($bookings)): ?>
              <tr><td colspan="7" class="muted" style="text-align:center;">Belum ada data reservasi.</td></tr>
            <?php else: ?>
              <?php foreach ($bookings as $b): ?>
                <tr>
                  <td><code><?= e($b['booking_code']) ?></code></td>
                  <td>
                    <?= e($b['booking_date']) ?><br>
                    <small class="muted"><?= e(substr($b['start_time'], 0, 5)) ?> - <?= e(substr($b['end_time'], 0, 5)) ?></small>
                  </td>
                  <td><?= e($b['court_name']) ?></td>
                  <td>
                    <?= e($b['customer_name']) ?><br>
                    <small class="muted"><?= e($b['customer_phone']) ?></small>
                  </td>
                  <td><?= e(formatRupiah((int) $b['total_price'])) ?></td>
                  <td><span class="status-pill status-<?= e($b['status']) ?>"><?= e(ucfirst($b['status'])) ?></span></td>
                  <td>
                    <form method="POST" class="inline-form">
                      <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                      <select name="status" onchange="this.form.submit()">
                        <option value="confirmed" <?= $b['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                        <option value="completed" <?= $b['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $b['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                      </select>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>
