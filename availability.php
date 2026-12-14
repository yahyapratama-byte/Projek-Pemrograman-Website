<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

$courtId = filter_input(INPUT_GET, 'court_id', FILTER_VALIDATE_INT);
$date    = $_GET['date'] ?? '';

if (!$courtId || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter court_id atau date tidak valid.']);
    exit;
}

try {
    $pdo = getDB();

    $courtStmt = $pdo->prepare('SELECT id, name, price_per_hour FROM courts WHERE id = ? AND is_active = 1');
    $courtStmt->execute([$courtId]);
    $court = $courtStmt->fetch();

    if (!$court) {
        http_response_code(404);
        echo json_encode(['error' => 'Lapangan tidak ditemukan.']);
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT start_time, end_time
        FROM bookings
        WHERE court_id = ? AND booking_date = ? AND status IN ('confirmed', 'completed')"
    );
    $stmt->execute([$courtId, $date]);
    $bookedRows = $stmt->fetchAll();

    $bookedHours = [];
    foreach ($bookedRows as $row) {
        $startH = (int) substr($row['start_time'], 0, 2);
        $endH   = (int) substr($row['end_time'], 0, 2);
        for ($h = $startH; $h < $endH; $h++) {
            $bookedHours[] = $h;
        }
    }

    $slots = [];
    $isToday = ($date === date('Y-m-d'));
    $currentHour = (int) date('G');

    for ($h = OPEN_HOUR; $h < CLOSE_HOUR; $h++) {
        $isPast = $isToday && ($h <= $currentHour);
        $isBooked = in_array($h, $bookedHours, true);
        $slots[] = [
            'hour'      => $h,
            'label'     => sprintf('%02d:00 - %02d:00', $h, $h + 1),
            'start'     => sprintf('%02d:00:00', $h),
            'available' => !$isPast && !$isBooked,
            'reason'    => $isBooked ? 'Sudah dipesan' : ($isPast ? 'Waktu terlewat' : 'Tersedia'),
        ];
    }

    echo json_encode([
        'court' => $court,
        'date'  => $date,
        'slots' => $slots,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Terjadi kesalahan server.']);
}
