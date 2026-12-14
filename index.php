<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';

$pdo = getDB();
$courts = $pdo->query('SELECT * FROM courts WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>PadelClub — Reservasi Lapangan Padel</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <?php require __DIR__ . '/includes/video-bg.php'; ?>
  <header class="navbar">
    <div class="container nav-inner">
      <a href="index.php" class="brand">PadelClub<span>.id</span></a>
      <nav class="nav-links">
        <a href="index.php" class="active">Reservasi</a>
        <a href="my-bookings.php">Cek Reservasi</a>
        <a href="admin.php">Admin</a>
      </nav>
    </div>
  </header>

  <main class="container main-content">
    <section class="hero">
      <h1>Booking Lapangan Padel</h1>
      <p>Pilih lapangan, cek ketersediaan jam secara real-time, dan amankan jadwal main Anda.</p>
    </section>

    <div class="booking-layout">
      <section class="card">
        <h2>1. Pilih Lapangan &amp; Tanggal</h2>

        <div class="form-row">
          <div class="form-group">
            <label for="booking_date">Tanggal Main</label>
            <input type="date" id="booking_date" value="<?= e($today) ?>" min="<?= e($today) ?>">
          </div>
          <div class="form-group">
            <label for="duration_hours">Durasi Bermain</label>
            <select id="duration_hours">
              <option value="1">1 Jam</option>
              <option value="2">2 Jam</option>
              <option value="3">3 Jam</option>
              <option value="4">4 Jam</option>
            </select>
          </div>
        </div>

        <div class="court-grid" id="courtGrid">
          <?php foreach ($courts as $index => $court): ?>
            <button
              type="button"
              class="court-card <?= $index === 0 ? 'selected' : '' ?>"
              data-id="<?= (int) $court['id'] ?>"
              data-name="<?= e($court['name']) ?>"
              data-price="<?= (int) $court['price_per_hour'] ?>"
            >
              <div class="court-top">
                <span class="badge badge-<?= strtolower($court['type']) ?>"><?= e($court['type']) ?></span>
                <span class="price"><?= e(formatRupiah((int) $court['price_per_hour'])) ?>/jam</span>
              </div>
              <h3><?= e($court['name']) ?></h3>
              <p class="surface"><?= e($court['surface']) ?></p>
              <p class="desc"><?= e($court['description'] ?? '') ?></p>
            </button>
          <?php endforeach; ?>
        </div>

        <h2 style="margin-top: 1.5rem;">2. Pilih Jam Mulai</h2>
        <div id="slotsContainer" class="slots-grid">
          <p class="muted">Memuat ketersediaan jam...</p>
        </div>
      </section>

      <aside class="card sticky-card">
        <h2>3. Detail Pemesan</h2>

        <div class="summary-box" id="summaryBox">
          <div><span>Lapangan</span><strong id="sumCourt">-</strong></div>
          <div><span>Tanggal</span><strong id="sumDate">-</strong></div>
          <div><span>Jam</span><strong id="sumTime">Belum dipilih</strong></div>
          <div class="total-row"><span>Total Biaya</span><strong id="sumTotal">Rp 0</strong></div>
        </div>

        <form id="bookingForm">
          <input type="hidden" name="court_id" id="formCourtId">
          <input type="hidden" name="booking_date" id="formDate">
          <input type="hidden" name="start_hour" id="formStartHour">
          <input type="hidden" name="duration_hours" id="formDuration">

          <div class="form-group">
            <label for="customer_name">Nama Lengkap *</label>
            <input type="text" id="customer_name" name="customer_name" required placeholder="Contoh: Budi Santoso">
          </div>

          <div class="form-group">
            <label for="customer_phone">Nomor WhatsApp / HP *</label>
            <input type="tel" id="customer_phone" name="customer_phone" required placeholder="0812xxxxxxxx">
          </div>

          <div class="form-group">
            <label for="customer_email">Email (Opsional)</label>
            <input type="email" id="customer_email" name="customer_email" placeholder="nama@email.com">
          </div>

          <div class="form-group">
            <label for="notes">Catatan (Opsional)</label>
            <input type="text" id="notes" name="notes" placeholder="Misal: Sewa 2 raket padel">
          </div>

          <button type="submit" class="btn-primary" id="submitBtn" disabled>
            Konfirmasi Reservasi
          </button>
        </form>

        <div id="feedbackBox" class="feedback hidden"></div>
      </aside>
    </div>
  </main>

  <script>
    const state = {
      courtId: null,
      courtName: '',
      pricePerHour: 0,
      date: document.getElementById('booking_date').value,
      duration: 1,
      startHour: null,
      slots: []
    };

    const courtCards = document.querySelectorAll('.court-card');
    const dateInput = document.getElementById('booking_date');
    const durationSelect = document.getElementById('duration_hours');
    const slotsContainer = document.getElementById('slotsContainer');
    const submitBtn = document.getElementById('submitBtn');
    const feedbackBox = document.getElementById('feedbackBox');

    function formatRp(num) {
      return 'Rp ' + num.toLocaleString('id-ID');
    }

    function updateSummary() {
      document.getElementById('sumCourt').textContent = state.courtName || '-';
      document.getElementById('sumDate').textContent = state.date || '-';

      if (state.startHour !== null) {
        const endH = state.startHour + state.duration;
        const pad = (n) => String(n).padStart(2, '0') + ':00';
        document.getElementById('sumTime').textContent = `${pad(state.startHour)} - ${pad(endH)} (${state.duration} jam)`;
        document.getElementById('sumTotal').textContent = formatRp(state.pricePerHour * state.duration);
        submitBtn.disabled = false;
      } else {
        document.getElementById('sumTime').textContent = 'Belum dipilih';
        document.getElementById('sumTotal').textContent = 'Rp 0';
        submitBtn.disabled = true;
      }

      document.getElementById('formCourtId').value = state.courtId || '';
      document.getElementById('formDate').value = state.date;
      document.getElementById('formStartHour').value = state.startHour ?? '';
      document.getElementById('formDuration').value = state.duration;
    }

    function canBookDuration(startHour) {
      for (let i = 0; i < state.duration; i++) {
        const slot = state.slots.find(s => s.hour === startHour + i);
        if (!slot || !slot.available) return false;
      }
      return true;
    }

    function renderSlots() {
      slotsContainer.innerHTML = '';
      if (!state.slots.length) {
        slotsContainer.innerHTML = '<p class="muted">Tidak ada slot tersedia.</p>';
        return;
      }

      state.slots.forEach(slot => {
        const btn = document.createElement('button');
        btn.type = 'button';
        const eligible = slot.available && canBookDuration(slot.hour);
        btn.className = 'slot-btn';

        if (!slot.available) {
          btn.classList.add('booked');
          btn.disabled = true;
        } else if (!eligible) {
          btn.classList.add('unavailable-duration');
          btn.disabled = true;
          btn.title = `Durasi ${state.duration} jam tidak mencukupi pada jam ini`;
        }

        if (state.startHour === slot.hour && eligible) {
          btn.classList.add('selected');
        }

        btn.innerHTML = `<span>${slot.label}</span><small>${slot.available ? (eligible ? 'Tersedia' : 'Durasi kurang') : slot.reason}</small>`;
        btn.addEventListener('click', () => {
          state.startHour = slot.hour;
          renderSlots();
          updateSummary();
        });
        slotsContainer.appendChild(btn);
      });
    }

    async function loadAvailability() {
      if (!state.courtId || !state.date) return;
      state.startHour = null;
      slotsContainer.innerHTML = '<p class="muted">Memuat ketersediaan jam...</p>';
      updateSummary();

      try {
        const res = await fetch(`api/availability.php?court_id=${state.courtId}&date=${encodeURIComponent(state.date)}`);
        const data = await res.json();
        state.slots = data.slots || [];
        renderSlots();
      } catch {
        slotsContainer.innerHTML = '<p class="error-text">Gagal memuat slot jam.</p>';
      }
    }

    courtCards.forEach(card => {
      card.addEventListener('click', () => {
        courtCards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        state.courtId = parseInt(card.dataset.id, 10);
        state.courtName = card.dataset.name;
        state.pricePerHour = parseInt(card.dataset.price, 10);
        loadAvailability();
      });
    });

    dateInput.addEventListener('change', () => {
      state.date = dateInput.value;
      loadAvailability();
    });

    durationSelect.addEventListener('change', () => {
      state.duration = parseInt(durationSelect.value, 10);
      if (state.startHour !== null && !canBookDuration(state.startHour)) {
        state.startHour = null;
      }
      renderSlots();
      updateSummary();
    });

    document.getElementById('bookingForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      feedbackBox.className = 'feedback hidden';
      submitBtn.disabled = true;
      submitBtn.textContent = 'Memproses...';

      try {
        const formData = new FormData(e.target);
        const res = await fetch('api/book.php', { method: 'POST', body: formData });
        const result = await res.json();

        if (result.success) {
          const b = result.booking;
          feedbackBox.className = 'feedback success';
          feedbackBox.innerHTML = `
            <strong>Reservasi Berhasil!</strong><br>
            Kode Booking: <code>${b.booking_code}</code><br>
            ${b.court_name} • ${b.booking_date} (${b.time_range})<br>
            Total: ${b.total_price}
          `;
          e.target.reset();
          await loadAvailability();
        } else {
          feedbackBox.className = 'feedback error';
          feedbackBox.textContent = result.message || 'Gagal membuat reservasi.';
          await loadAvailability();
        }
      } catch {
        feedbackBox.className = 'feedback error';
        feedbackBox.textContent = 'Terjadi kesalahan jaringan.';
      } finally {
        submitBtn.textContent = 'Konfirmasi Reservasi';
        updateSummary();
      }
    });

    // Segarkan daftar slot tiap 60 detik tanpa mereset pilihan pengguna
    setInterval(async () => {
      if (!state.courtId || !state.date) return;
      try {
        const res = await fetch(`api/availability.php?court_id=${state.courtId}&date=${encodeURIComponent(state.date)}`);
        const data = await res.json();
        state.slots = data.slots || [];
        if (state.startHour !== null && !canBookDuration(state.startHour)) {
          state.startHour = null;
        }
        renderSlots();
        updateSummary();
      } catch {}
    }, 60000);
    if (courtCards.length > 0) {
      const first = courtCards[0];
      state.courtId = parseInt(first.dataset.id, 10);
      state.courtName = first.dataset.name;
      state.pricePerHour = parseInt(first.dataset.price, 10);
      loadAvailability();
    }
  </script>
</body>
</html>
