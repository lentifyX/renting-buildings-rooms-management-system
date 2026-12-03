// Blue Rent Interactive UI Prototype Helpers (Static Clickable Mockup)

function toggleElement(id) {
  const el = document.getElementById(id);
  if (el) el.classList.toggle('hidden');
}

function showModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('hidden');
}

function hideModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('hidden');
}

function showToast(toastId, messageId, message) {
  const toast = document.getElementById(toastId);
  const msg = document.getElementById(messageId);
  if (toast && msg) {
    msg.textContent = message;
    toast.classList.remove('hidden');
  }
}

function togglePwd(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  if (!input || !icon) return;
  if (input.type === 'password') {
    input.type = 'text';
    icon.textContent = 'visibility_off';
  } else {
    input.type = 'password';
    icon.textContent = 'visibility';
  }
}

// Catalog room filtering on index.html and rooms.html
function initRoomsFilter() {
  const grid = document.getElementById('rooms-grid');
  if (!grid) return;

  const searchInput = document.getElementById('filter-search');
  const buildingSelect = document.getElementById('filter-building');
  const emptyState = document.getElementById('rooms-empty');
  const countEl = document.getElementById('rooms-count');
  let activeCategory = 'all';

  function applyFilter() {
    const q = (searchInput?.value || '').trim().toLowerCase();
    const bId = buildingSelect?.value || '';
    const cards = grid.querySelectorAll('[data-room-card]');
    let visible = 0;

    cards.forEach((card) => {
      const text = (card.getAttribute('data-search') || '').toLowerCase();
      const cardBuilding = card.getAttribute('data-building') || '';
      const capacity = parseInt(card.getAttribute('data-capacity') || '2', 10);

      const matchesSearch = !q || text.includes(q);
      const matchesBuilding = !bId || cardBuilding === bId;
      const matchesCat =
        activeCategory === 'all' ||
        (activeCategory === 'couple' && capacity <= 2) ||
        (activeCategory === 'family' && capacity >= 3);

      if (matchesSearch && matchesBuilding && matchesCat) {
        card.classList.remove('hidden');
        visible++;
      } else {
        card.classList.add('hidden');
      }
    });

    if (countEl) countEl.textContent = String(visible);
    if (emptyState) {
      emptyState.classList.toggle('hidden', visible > 0);
      grid.classList.toggle('hidden', visible === 0);
    }
  }

  document.querySelectorAll('[data-cat-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeCategory = btn.getAttribute('data-cat-btn') || 'all';
      document.querySelectorAll('[data-cat-btn]').forEach((b) => {
        const isActive = b === btn;
        b.className = isActive
          ? 'px-space-lg py-2.5 rounded-full font-label-pill text-label-pill shadow-sm transition-all flex items-center gap-2 bg-ocean-base text-offwhite-light'
          : 'px-space-lg py-2.5 rounded-full font-label-pill text-label-pill shadow-sm transition-all flex items-center gap-2 bg-offwhite-light/70 hover:bg-offwhite-light text-navy-base border border-offwhite-dark/60';
      });
      applyFilter();
    });
  });

  if (searchInput) searchInput.addEventListener('input', applyFilter);
  if (buildingSelect) buildingSelect.addEventListener('change', applyFilter);

  const resetBtn = document.getElementById('filter-reset');
  const emptyResetBtn = document.getElementById('empty-reset');
  [resetBtn, emptyResetBtn].forEach((btn) => {
    if (!btn) return;
    btn.addEventListener('click', () => {
      if (searchInput) searchInput.value = '';
      if (buildingSelect) buildingSelect.value = '';
      const allBtn = document.querySelector('[data-cat-btn="all"]');
      if (allBtn) allBtn.click();
      else applyFilter();
    });
  });

  // Pre-filter via URL query params (?building=...&search=...)
  const params = new URLSearchParams(window.location.search);
  if (params.get('building') && buildingSelect) buildingSelect.value = params.get('building');
  if (params.get('search') && searchInput) searchInput.value = params.get('search');
  applyFilter();
}

// Reserve checkout interactive calculator + confirmation receipt toggle
function initReservePrototype() {
  const form = document.getElementById('reserve-form');
  if (!form) return;

  const roomSelect = document.getElementById('res-room');
  const checkInInput = document.getElementById('res-checkin');
  const checkOutInput = document.getElementById('res-checkout');
  const guestsInput = document.getElementById('res-guests');
  const summaryTitle = document.getElementById('sum-room-title');
  const summaryBuilding = document.getElementById('sum-building');
  const summaryMeta = document.getElementById('sum-room-meta');
  const summaryImg = document.getElementById('sum-room-img');
  const summaryLabel = document.getElementById('sum-rate-label');
  const summaryBase = document.getElementById('sum-base');
  const summaryTotal = document.getElementById('sum-total');

  const rooms = {
    '105': { title: 'Courtyard Garden Room', building: 'Azure Courtyard', meta: 'Room #105 · Floor 1 · Max 2 guests', price: 82, img: '../public/images/home-page/slider/R.jpeg' },
    '101': { title: 'Sapphire Studio Loft', building: 'Sapphire Tower', meta: 'Room #101 · Floor 1 · Max 2 guests', price: 95, img: '../public/images/home-page/dam-images-decor-2015-08-blue-bedrooms-blue-bedrooms-01.webp' },
    '801': { title: 'Cobalt Executive Pod', building: 'Cobalt Skyline Suites', meta: 'Room #801 · Floor 8 · Max 2 guests', price: 125, img: '../public/images/home-page/dam-images-decor-2015-08-blue-bedrooms-blue-bedrooms-01.webp' },
    '204': { title: 'Harbor Corner Suite', building: 'Sapphire Tower', meta: 'Room #204 · Floor 2 · Max 4 guests', price: 145, img: '../public/images/home-page/slider/OIP.jpeg' },
    '302': { title: 'Azure Deluxe Suite', building: 'Azure Courtyard', meta: 'Room #302 · Floor 3 · Max 5 guests', price: 180, img: '../public/images/home-page/hero-section.jpg' },
    '1102': { title: 'Executive Panoramic Suite', building: 'Cobalt Skyline Suites', meta: 'Room #1102 · Floor 11 · Max 6 guests', price: 210, img: '../public/images/home-page/slider/OIP.jpeg' },
  };

  function updateSummary() {
    const r = rooms[roomSelect?.value] || rooms['204'];
    const d1 = new Date(checkInInput?.value || '2026-12-10');
    const d2 = new Date(checkOutInput?.value || '2026-12-13');
    const nights = Math.max(1, Math.round((d2 - d1) / 86400000) || 3);
    const total = r.price * nights;

    if (summaryTitle) summaryTitle.textContent = r.title;
    if (summaryBuilding) summaryBuilding.textContent = r.building;
    if (summaryMeta) summaryMeta.textContent = r.meta;
    if (summaryImg) summaryImg.src = r.img;
    if (summaryLabel) summaryLabel.textContent = `Nightly Accommodation ($${r.price.toFixed(2)} × ${nights} nights)`;
    if (summaryBase) summaryBase.textContent = `$${total.toFixed(2)}`;
    if (summaryTotal) summaryTotal.textContent = `$${total.toFixed(2)}`;
    return { r, nights, total };
  }

  const params = new URLSearchParams(window.location.search);
  if (params.get('room') && rooms[params.get('room')] && roomSelect) {
    roomSelect.value = params.get('room');
  }
  [roomSelect, checkInInput, checkOutInput, guestsInput].forEach((el) => {
    if (el) el.addEventListener('change', updateSummary);
  });
  updateSummary();

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const { r, nights, total } = updateSummary();
    const pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    let code = 'A7K9M';
    if (document.getElementById('res-name')?.value) {
      code = 'A' + Math.floor(2 + Math.random() * 7) + pool[Math.floor(Math.random() * 22)] + Math.floor(1 + Math.random() * 8) + pool[Math.floor(Math.random() * 22)];
    }
    const receipt = document.getElementById('reserve-receipt');
    if (receipt) {
      document.getElementById('rcpt-code').textContent = code;
      document.getElementById('rcpt-guest').textContent = document.getElementById('res-name')?.value || 'Sora Takahashi';
      document.getElementById('rcpt-email').textContent = document.getElementById('res-email')?.value || 'sora@example.com';
      document.getElementById('rcpt-room').textContent = r.title;
      document.getElementById('rcpt-building').textContent = `${r.building} · ${r.meta.split('·')[0].trim()}`;
      document.getElementById('rcpt-nights').textContent = `${nights} nights · Check-in ${document.getElementById('res-time')?.value || '14:00'}`;
      document.getElementById('rcpt-total').textContent = `$${total.toFixed(2)}`;
      form.classList.add('hidden');
      receipt.classList.remove('hidden');
    }
  });
}

// Booking lookup by 5-char code on booking.html
function initLookupPrototype() {
  const form = document.getElementById('lookup-form');
  if (!form) return;

  const input = document.getElementById('lookup-code');
  const resultCard = document.getElementById('lookup-result');
  const emptyCard = document.getElementById('lookup-empty');

  const records = {
    A7K9M: { guest: 'Demo Buyer', email: 'buyer@bluerent.test', room: 'Harbor Corner Suite', building: 'Sapphire Tower · Room #204', dates: 'Dec 04, 2026 → Dec 07, 2026', nights: '3 nights · Check-in 14:00', total: '$435.00', status: 'Confirmed' },
    K4P2X: { guest: 'Demo Buyer', email: 'buyer@bluerent.test', room: 'Courtyard Garden Room', building: 'Azure Courtyard · Room #105', dates: 'Dec 06, 2026 → Dec 08, 2026', nights: '2 nights · Check-in 14:00', total: '$164.00', status: 'Pending' },
    R9T3W: { guest: 'Marcus Vance', email: 'm.vance@solaris.io', room: 'Sapphire Studio Loft', building: 'Sapphire Tower · Room #101', dates: 'Dec 03, 2026 → Dec 06, 2026', nights: '3 nights · Check-in 14:00', total: '$285.00', status: 'Checked In' },
    M8N5Q: { guest: "Liam O'Connor", email: 'liam.oc@example.com', room: 'Cobalt Executive Pod', building: 'Cobalt Skyline Suites · Room #801', dates: 'Nov 28, 2026 → Dec 01, 2026', nights: '3 nights · Check-in 14:00', total: '$375.00', status: 'Completed' },
  };

  function runLookup(rawCode) {
    const code = (rawCode || '').trim().toUpperCase();
    if (input) input.value = code;
    const rec = records[code];
    if (rec && resultCard) {
      document.getElementById('lk-code').textContent = code;
      document.getElementById('lk-status').textContent = rec.status;
      document.getElementById('lk-guest').textContent = rec.guest;
      document.getElementById('lk-email').textContent = rec.email;
      document.getElementById('lk-room').textContent = rec.room;
      document.getElementById('lk-building').textContent = rec.building;
      document.getElementById('lk-dates').textContent = rec.dates;
      document.getElementById('lk-nights').textContent = rec.nights;
      document.getElementById('lk-total').textContent = rec.total;
      resultCard.classList.remove('hidden');
      if (emptyCard) emptyCard.classList.add('hidden');
    } else {
      if (resultCard) resultCard.classList.add('hidden');
      if (emptyCard) {
        document.getElementById('lk-missing-code').textContent = code || '-----';
        emptyCard.classList.remove('hidden');
      }
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    runLookup(input?.value || '');
  });

  const clearBtn = document.getElementById('lookup-clear');
  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      if (input) input.value = '';
      if (resultCard) resultCard.classList.add('hidden');
      if (emptyCard) emptyCard.classList.add('hidden');
    });
  }

  const params = new URLSearchParams(window.location.search);
  if (params.get('code')) {
    runLookup(params.get('code'));
  }
}

document.addEventListener('DOMContentLoaded', () => {
  initRoomsFilter();
  initReservePrototype();
  initLookupPrototype();
});
