<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

$courtId       = filter_input(INPUT_POST, 'court_id', FILTER_VALIDATE_INT);
$bookingDate   = trim($_POST['booking_date'] ?? '');
$startHour     = filter_input(INPUT_POST, 'start_hour', FILTER_VALIDATE_INT);
$duration      = filter_input(INPUT_POST, 'duration_hours', FILTER_VALIDATE_INT);
$customerName  = trim($_POST['customer_name'] ?? '');
$customerPhone = trim($_POST['customer_phone'] ?? '');
$customerEmail = trim($_POST['customer_email'] ?? '');
$notes         = trim($_POST['notes'] ?? '');

if (!$courtId || !$bookingDate || $startHour === false || $startHour === null || !$duration) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Data jadwal lapangan belum lengkap.']);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate) || $bookingDate < date('Y-m-d')) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Tanggal reservasi tidak valid atau sudah lewat.']);
    exit;
}

if ($duration < 1 || $duration > 4) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Durasi sewa harus antara 1 hingga 4 jam.']);
    exit;
}

$endHour = $startHour + $duration;
if ($startHour < OPEN_HOUR || $endHour > CLOSE_HOUR) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Jam bermain di luar jam operasional klub.']);
    exit;
}

if ($bookingDate === date('Y-m-d') && $startHour <= (int) date('G')) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Jam mulai yang dipilih sudah terlewat hari ini.']);
    exit;
}

if ($customerName === '' || $customerPhone === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Nama lengkap dan nomor WhatsApp/HP wajib diisi.']);
    exit;
}

if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Format email tidak valid.']);
    exit;
}

$startTime = sprintf('%02d:00:00', $startHour);
$endTime   = sprintf('%02d:00:00', $endHour);

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    $courtStmt = $pdo->prepare('SELECT id, name, price_per_hour FROM courts WHERE id = ? AND is_active = 1');
    $courtStmt->execute([$courtId]);
    $court = $courtStmt->fetch();

    if (!$court) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Lapangan tidak tersedia.']);
        exit;
    }

    // Kunci baris & cek bentrok jadwal (overlap)
    $conflictStmt = $pdo->prepare(
        "SELECT id FROM bookings
        WHERE court_id = ?
            AND booking_date = ?
            AND status IN ('confirmed', 'completed')
            AND NOT (end_time <= ? OR start_time >= ?)
        FOR UPDATE"
    );
    $conflictStmt->execute([$courtId, $bookingDate, $startTime, $endTime]);

    if ($conflictStmt->fetch()) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Maaf, slot jam tersebut baru saja dipesan orang lain. Silakan pilih jam lain.',
        ]);
        exit;
    }

    $totalPrice  = (int) $court['price_per_hour'] * $duration;
    $bookingCode = 'PDL-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

    $insertStmt = $pdo->prepare(
        "INSERT INTO bookings
         (booking_code, court_id, customer_name, customer_phone, customer_email, booking_date, start_time, end_time, duration_hours, total_price, status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?)"
    );
    $insertStmt->execute([
        $bookingCode,
        $courtId,
        $customerName,
        $customerPhone,
        $customerEmail !== '' ? $customerEmail : null,
        $bookingDate,
        $startTime,
        $endTime,
        $duration,
        $totalPrice,
        $notes !== '' ? $notes : null,
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Reservasi berhasil dibuat!',
        'booking' => [
            'booking_code'   => $bookingCode,
            'court_name'     => $court['name'],
            'booking_date'   => $bookingDate,
            'time_range'     => sprintf('%02d:00 - %02d:00', $startHour, $endHour),
            'duration_hours' => $duration,
            'total_price'    => formatRupiah($totalPrice),
        ],
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan reservasi.']);
}
