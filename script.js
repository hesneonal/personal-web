// ── INTERACTIVE CANVAS DOT GRID ──
const canvas = document.getElementById('dot-grid');
const ctx = canvas.getContext('2d');
let width, height;
let dots = [];
const dotSpacing = 28;
let mouse = { x: -999, y: -999 };

function initCanvas() {
  width = window.innerWidth;
  height = window.innerHeight;
  canvas.width = width;
  canvas.height = height;
  
  const cols = Math.ceil(width / dotSpacing) + 1;
  const rows = Math.ceil(height / dotSpacing) + 1;
  
  dots = [];
  for (let i = 0; i < cols; i++) {
    for (let j = 0; j < rows; j++) {
      dots.push({
        baseX: i * dotSpacing,
        baseY: j * dotSpacing,
        scale: 1,
        opacity: 0.2
      });
    }
  }
}

window.addEventListener('resize', initCanvas);
document.addEventListener('mousemove', (e) => {
  mouse.x = e.clientX;
  mouse.y = e.clientY;
});
// Reset mouse position when leaving window
document.addEventListener('mouseleave', () => { mouse.x = -999; mouse.y = -999; });

function drawGrid() {
  ctx.clearRect(0, 0, width, height);
  const isDark = document.body.classList.contains('dark');
  
  // Base colors derived from your CSS palette
  const rgb = isDark ? '232, 230, 225' : '196, 191, 182';
  const baseOpacity = isDark ? 0.08 : 0.4;
  
  dots.forEach(dot => {
    const dx = mouse.x - dot.baseX;
    const dy = mouse.y - dot.baseY;
    const dist = Math.sqrt(dx * dx + dy * dy);
    
    let targetScale = 1;
    let targetOpacity = baseOpacity;
    
    if (dist < 120) {
      const factor = (120 - dist) / 120; // 0 to 1
      targetScale = 1 + (2.0 * factor); // Max scale 3px
      targetOpacity = baseOpacity + ((1 - baseOpacity) * factor); // Max opacity 1
    }
    
    // Smooth Lerp
    dot.scale += (targetScale - dot.scale) * 0.15;
    dot.opacity += (targetOpacity - dot.opacity) * 0.15;
    
    ctx.fillStyle = `rgba(${rgb}, ${dot.opacity})`;
    ctx.beginPath();
    ctx.arc(dot.baseX, dot.baseY, dot.scale, 0, Math.PI * 2);
    ctx.fill();
  });
  
  requestAnimationFrame(drawGrid);
}

initCanvas();
drawGrid();

// ── ROTATING GREETINGS ──
const greetings = [
  'halo', 'こんにちは', 'hola', 'hallo', 'bonjour', 'ciao', 
  '안녕하세요', 'مرحبا', 'привет', 'aloha', 'jambo', 'sawubona'
];
let greetIdx = 0;
const greetEl = document.getElementById('greeting-text');

setInterval(() => {
  // Fade out ke atas
  greetEl.classList.add('hide-up');
  
  setTimeout(() => {
    greetIdx = (greetIdx + 1) % greetings.length;
    greetEl.textContent = greetings[greetIdx];
    
    // Pindahkan element ke bawah tanpa animasi
    greetEl.classList.add('prepare-down');
    greetEl.classList.remove('hide-up');
    
    // Force reflow agar perpindahan posisi terjadi instan
    void greetEl.offsetWidth;
    
    // Animasikan masuk ke posisi asli
    greetEl.classList.remove('prepare-down');
  }, 250); // Sesuaikan dengan durasi CSS transition (250ms)
}, 2000);


// ── HAMBURGER MENU ──
const hamburger     = document.getElementById('hamburger');
const mobileMenu    = document.getElementById('mobile-menu');
const mobileOverlay = document.getElementById('mobile-overlay');
const mobileLinks   = document.querySelectorAll('.mobile-menu a');

function toggleMenu(force) {
  const isOpen = force !== undefined ? force : !mobileMenu.classList.contains('open');
  mobileMenu.classList.toggle('open', isOpen);
  mobileOverlay.classList.toggle('open', isOpen);
  hamburger.classList.toggle('open', isOpen);
}

hamburger.addEventListener('click', () => toggleMenu());
mobileOverlay.addEventListener('click', () => toggleMenu(false));
mobileLinks.forEach(a => a.addEventListener('click', () => toggleMenu(false)));

// ── AVATAR LIGHTBOX ──
// Klik foto avatar → membesar dengan overlay. Klik di mana saja (termasuk foto) → tutup.
const avatarTrigger  = document.getElementById('avatar-trigger');
const avatarLightbox = document.getElementById('avatar-lightbox');

function openAvatarLightbox() {
  avatarLightbox.classList.add('open');
  avatarLightbox.setAttribute('aria-hidden', 'false');
  document.body.style.overflow = 'hidden';
}

function closeAvatarLightbox() {
  avatarLightbox.classList.remove('open');
  avatarLightbox.setAttribute('aria-hidden', 'true');
  document.body.style.overflow = '';
}

if (avatarTrigger && avatarLightbox) {
  avatarTrigger.addEventListener('click', openAvatarLightbox);
  avatarLightbox.addEventListener('click', closeAvatarLightbox);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && avatarLightbox.classList.contains('open')) {
      closeAvatarLightbox();
    }
  });
}

// ── FEATURED PROJECTS DECK SWAP (drag/swipe seperti kartu, mouse & touch) ──
const deckWrap = document.getElementById('deck-wrap');

if (deckWrap) {
  let deckCards = Array.from(deckWrap.querySelectorAll('.deck-card'));
  // Urutan aktif saat ini (index ke array `deckCards`), kartu paling depan di posisi [0]
  let deckOrder = deckCards.map((_, i) => i);

  function renderDeckStack() {
    deckOrder.forEach((cardIdx, stackPos) => {
      deckCards[cardIdx].dataset.stack = stackPos;
    });
  }
  renderDeckStack();

  let deckStartX = 0, deckStartY = 0, deckCurrentX = 0, deckCurrentY = 0;
  let deckIsDragging = false;
  let deckActiveCard = null;
  let deckLockedAxis = null; // 'x' atau 'y', ditentukan di awal drag agar tidak konflik dgn scroll vertikal
  let deckDidDrag = false;   // true kalau drag horizontal sempat bergerak signifikan

  function getFrontDeckCard() {
    return deckCards[deckOrder[0]];
  }

  function onDeckDragStart(clientX, clientY) {
    deckActiveCard = getFrontDeckCard();
    if (!deckActiveCard) return;
    deckIsDragging = true;
    deckLockedAxis = null;
    deckDidDrag = false;
    deckStartX = clientX;
    deckStartY = clientY;
    deckCurrentX = clientX;
    deckCurrentY = clientY;
    deckActiveCard.classList.add('dragging');
  }

  function onDeckDragMove(clientX, clientY) {
    if (!deckIsDragging || !deckActiveCard) return;
    deckCurrentX = clientX;
    deckCurrentY = clientY;
    const dx = deckCurrentX - deckStartX;
    const dy = deckCurrentY - deckStartY;

    if (!deckLockedAxis) {
      if (Math.abs(dx) > 6 || Math.abs(dy) > 6) {
        deckLockedAxis = Math.abs(dx) > Math.abs(dy) ? 'x' : 'y';
      } else {
        return;
      }
    }

    if (deckLockedAxis !== 'x') return; // biarkan scroll vertikal halaman berjalan normal

    if (Math.abs(dx) > 10) deckDidDrag = true;

    const rotate = dx / 18;
    deckActiveCard.style.transform = `translateX(${dx}px) rotate(${rotate}deg)`;
    deckActiveCard.style.opacity = String(1 - Math.min(Math.abs(dx) / 260, 0.5));
  }

  function onDeckDragEnd() {
    if (!deckIsDragging || !deckActiveCard) { deckIsDragging = false; return; }
    const dx = deckCurrentX - deckStartX;
    const threshold = 70;

    deckActiveCard.classList.remove('dragging');
    deckActiveCard.style.transform = '';
    deckActiveCard.style.opacity = '';

    if (deckLockedAxis === 'x' && Math.abs(dx) > threshold) {
      const goingLeft = dx < 0;
      deckActiveCard.classList.add(goingLeft ? 'leaving-left' : 'leaving-right');

      // Pindahkan kartu depan ke belakang antrian setelah animasi keluar selesai
      const frontIdx = deckOrder.shift();
      deckOrder.push(frontIdx);

      const leavingCard = deckActiveCard;
      setTimeout(() => {
        leavingCard.classList.remove('leaving-left', 'leaving-right');
        renderDeckStack();
      }, 380);
    }

    deckIsDragging = false;
    deckActiveCard = null;
    deckLockedAxis = null;
  }

  // Mouse events (drag pakai mouse di desktop)
  deckWrap.addEventListener('mousedown', (e) => {
    const card = e.target.closest('.deck-card');
    if (!card || card !== getFrontDeckCard()) return;
    e.preventDefault();
    onDeckDragStart(e.clientX, e.clientY);
  });
  window.addEventListener('mousemove', (e) => onDeckDragMove(e.clientX, e.clientY));
  window.addEventListener('mouseup', onDeckDragEnd);

  // Touch events (swipe di mobile)
  deckWrap.addEventListener('touchstart', (e) => {
    const card = e.target.closest('.deck-card');
    if (!card || card !== getFrontDeckCard()) return;
    const t = e.touches[0];
    onDeckDragStart(t.clientX, t.clientY);
  }, { passive: true });

  deckWrap.addEventListener('touchmove', (e) => {
    if (!deckIsDragging) return;
    const t = e.touches[0];
    onDeckDragMove(t.clientX, t.clientY);
    if (deckLockedAxis === 'x') e.preventDefault(); // cegah scroll horizontal halaman saat swipe kartu
  }, { passive: false });

  deckWrap.addEventListener('touchend', onDeckDragEnd);

  // Cegah link ikut ter-klik/navigasi kalau user baru saja melakukan drag horizontal signifikan.
  deckWrap.addEventListener('click', (e) => {
    if (deckDidDrag) {
      e.preventDefault();
      e.stopPropagation();
    }
  }, true);
}

// ── HORIZONTAL SHELF TRACK (musik & film): pause animasi otomatis saat user scroll manual ──
(function initShelfTracks() {
  const wraps = document.querySelectorAll('.shelf-track-wrap');

  wraps.forEach((wrap) => {
    let scrollTimeout;

    // Drag dengan mouse (desktop)
    let isDown = false;
    let startX, scrollLeftStart;

    wrap.addEventListener('mousedown', (e) => {
      isDown = true;
      wrap.classList.add('user-scrolling');
      startX = e.pageX - wrap.offsetLeft;
      scrollLeftStart = wrap.scrollLeft;
    });

    wrap.addEventListener('mouseleave', () => { isDown = false; });
    wrap.addEventListener('mouseup', () => { isDown = false; });

    wrap.addEventListener('mousemove', (e) => {
      if (!isDown) return;
      e.preventDefault();
      const x = e.pageX - wrap.offsetLeft;
      const walk = (x - startX) * 1.2;
      wrap.scrollLeft = scrollLeftStart - walk;
    });

    // Scroll manual (trackpad, touch, wheel) — deteksi lalu pause animasi sebentar
    wrap.addEventListener('scroll', () => {
      wrap.classList.add('user-scrolling');
      clearTimeout(scrollTimeout);
      scrollTimeout = setTimeout(() => {
        wrap.classList.remove('user-scrolling');
      }, 1500); // animasi lanjut lagi 1.5 detik setelah user berhenti scroll
    }, { passive: true });
  });
})();

// ── SCROLL REVEAL ──
const revealEls = document.querySelectorAll('.reveal, .reveal-group');
const revealObs = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('visible');
      revealObs.unobserve(e.target);
    }
  });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

revealEls.forEach(el => revealObs.observe(el));

// ── SECTION LABEL LINE DRAW ──
const labels = document.querySelectorAll('.section-label');
const lineObs = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('line-visible');
      lineObs.unobserve(e.target);
    }
  });
}, { threshold: 0.5 });

labels.forEach(el => lineObs.observe(el));

// ── NAV: SHRINK ON SCROLL + ACTIVE SECTION HIGHLIGHT ──
const nav      = document.querySelector('nav');
const navLinks = document.querySelectorAll('.nav-links a');
const sections = document.querySelectorAll('main section[id]');

let lastScrollY = window.scrollY;
window.addEventListener('scroll', () => {
  nav.classList.toggle('scrolled', window.scrollY > 40);
  const dy = window.scrollY - lastScrollY;
  if (window.scrollY < 140 || dy < -4) nav.classList.remove('compact');
  else if (dy > 4) nav.classList.add('compact');
  if (Math.abs(dy) > 4) lastScrollY = window.scrollY;

  let current = '';
  sections.forEach(sec => {
    if (window.scrollY >= sec.offsetTop - 80) current = sec.id;
  });

  navLinks.forEach(a => {
    a.classList.toggle('active', a.getAttribute('href') === '#' + current);
  });

  mobileLinks.forEach(a => {
    a.classList.toggle('active', a.getAttribute('href') === '#' + current);
  });
}, { passive: true });

// ── SMOOTH SCROLL (Lenis, desktop saja; touch & reduced-motion tetap native) ──
if (window.Lenis
    && window.matchMedia('(hover: hover) and (pointer: fine)').matches
    && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  const lenis = new Lenis({ duration: 1.15, smoothWheel: true, syncTouch: false });
  window.__lenis = lenis;
  const raf = (time) => { lenis.raf(time); requestAnimationFrame(raf); };
  requestAnimationFrame(raf);
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', (e) => {
      const target = document.querySelector(a.getAttribute('href'));
      if (!target) return;
      e.preventDefault();
      lenis.scrollTo(target, { offset: -84 });
      history.pushState(null, '', a.getAttribute('href'));
    });
  });
}

// ── SELF-HOSTED GUESTBOOK ──
const API_URL = 'api.php'; // Path ke file PHP

async function gbLoad() {
  const el = document.getElementById('gb-entries');
  try {
    const res  = await fetch(API_URL);
    if (!res.ok) throw new Error('Network error');
    
    const data = await res.json();
    if (!data.length) {
      el.innerHTML = '<div class="gb-loading">belum ada pesan. jadilah yang pertama! 👋</div>';
      return;
    }
    
    // Data dari backend sudah di-sanitasi, namun kita amankan lagi
    el.innerHTML = data.map(e => `
      <div class="gb-entry">
        <div class="gb-entry-header">
          <span class="gb-entry-name">${escapeHtml(e.name)}</span>
          <span class="gb-entry-date">${formatDate(e.created_at)}</span>
        </div>
        <div class="gb-entry-message">${escapeHtml(e.message)}</div>
      </div>`).join('');
  } catch (err) {
    el.innerHTML = '<div class="gb-loading">gagal memuat pesan dari server.</div>';
    console.error(err);
  }
}

async function gbSubmit() {
  const name    = document.getElementById('gb-name').value.trim();
  const message = document.getElementById('gb-message').value.trim();
  const status  = document.getElementById('gb-status');
  const btn     = document.getElementById('gb-submit');

  if (!name || !message) { status.textContent = 'nama dan pesan wajib diisi ya.'; return; }

  btn.disabled    = true;
  btn.textContent = 'mengirim...';
  status.textContent = '';

  try {
    const res = await fetch(API_URL, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ name, message })
    });
    
    if (!res.ok) throw new Error();
    
    document.getElementById('gb-name').value    = '';
    document.getElementById('gb-message').value = '';
    document.getElementById('gb-char').textContent = '280 karakter tersisa';
    status.textContent = 'pesan terkirim, terima kasih! 🎉';
    
    gbLoad();
  } catch (err) {
    status.textContent = 'ada yang salah dengan server, coba lagi ya.';
  } finally {
    btn.disabled    = false;
    btn.textContent = 'kirim →';
  }
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function formatDate(isoString) {
  // ISO dari PHP akan bisa di-parse
  return new Date(isoString).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' });
}

document.getElementById('gb-message').addEventListener('input', function() {
  const left = 280 - this.value.length;
  document.getElementById('gb-char').textContent = left + ' karakter tersisa';
});

document.getElementById('gb-submit').addEventListener('click', gbSubmit);

gbLoad();

// ── LAST UPDATED ──
const d = new Date(document.lastModified);
document.getElementById('last-updated').textContent =
  d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

// ── DARK MODE TOGGLE ──
const skyBtn = document.getElementById('sky-toggle');
const body   = document.body;

if (localStorage.getItem('dark') === 'true') body.classList.add('dark');

skyBtn.addEventListener('click', () => {
  const isDark = body.classList.contains('dark');
  if (!isDark) {
    skyBtn.classList.add('blowing');
    setTimeout(() => {
      skyBtn.classList.remove('blowing');
      body.classList.add('dark');
      localStorage.setItem('dark', 'true');
    }, 420);
  } else {
    body.classList.remove('dark');
    localStorage.setItem('dark', 'false');
  }
});


// ── SHELF LIVE: musik dari stats.fm, film dari Letterboxd (fallback kartu statis) ──
(function loadShelves() {
  const loadShelf = (id, url, titleKey, subKey) => {
    const track = document.getElementById(id);
    if (!track) return;
    fetch(url).then(r => r.ok ? r.json() : Promise.reject()).then(items => {
      if (!Array.isArray(items) || !items.length) return;
      const card = a => `<a class="shelf-card" href="${a.url}" target="_blank" rel="noopener">
        <div class="shelf-art"><img src="${a.image}" alt="" loading="lazy"></div>
        <div class="shelf-info"><div class="shelf-title"></div><div class="shelf-sub"></div></div></a>`;
      track.innerHTML = items.map(card).join('') + items.map(card).join('');
      track.querySelectorAll('.shelf-card').forEach((el, i) => {
        const a = items[i % items.length];
        el.querySelector('.shelf-title').textContent = a[titleKey];
        el.querySelector('.shelf-sub').textContent = a[subKey];
        if (i >= items.length) el.setAttribute('aria-hidden', 'true');
      });
    }).catch(() => {});
  };
  loadShelf('musik-track', 'spotify.php', 'album', 'artist');
  loadShelf('film-track', 'letterboxd.php', 'film', 'sub');
})();
