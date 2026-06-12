/* ==============================================
   TOUTATIX — historique.js
   Personne 3 : Auth + Page Historique
   ============================================== */

'use strict';

/* -----------------------------------------------
   CONFIG
----------------------------------------------- */
const API_BASE = 'http://localhost:8080';

/* -----------------------------------------------
   STATE
----------------------------------------------- */
let token       = sessionStorage.getItem('toutatix_token') || null;
let allGuesses  = [];
let currentFilter = 'all';

/* -----------------------------------------------
   DOM REFERENCES
----------------------------------------------- */
const pageContent   = document.getElementById('page-content');
const loginModal    = document.getElementById('login-modal');
const confirmModal  = document.getElementById('confirm-modal');
const guessesListEl = document.getElementById('guesses-list');
const toastEl       = document.getElementById('toast');
const btnDeconnexion = document.getElementById('btn-deconnexion');

const inputUsername = document.getElementById('input-username');
const inputPassword = document.getElementById('input-password');
const loginErrorEl  = document.getElementById('login-error');
const btnLogin      = document.getElementById('btn-login');

/* -----------------------------------------------
   UTILS
----------------------------------------------- */

/** Show a toast notification */
function showToast(msg, type = '') {
  toastEl.textContent = msg;
  toastEl.className   = 'show ' + type;
  setTimeout(() => { toastEl.className = ''; }, 3200);
}

/** Format ISO date string to "DD/MM/YYYY – HH:MM" */
function formatDate(dateStr) {
  try {
    const d = new Date(dateStr);
    const date = d.toLocaleDateString('fr-FR', { day:'2-digit', month:'2-digit', year:'numeric' });
    const time = d.toLocaleTimeString('fr-FR', { hour:'2-digit', minute:'2-digit' });
    return `${date} - ${time}`;
  } catch {
    return dateStr;
  }
}

/* -----------------------------------------------
   AUTH — login modal
----------------------------------------------- */

function isLoggedIn() {
  return !!token;
}

function showLoginModal() {
  loginModal.classList.remove('hidden');
  pageContent.classList.add('page-blur');
  inputUsername.focus();
}

function hideLoginModal() {
  loginModal.classList.add('hidden');
  pageContent.classList.remove('page-blur');
}

function logout() {
  token = null;
  sessionStorage.removeItem('toutatix_token');
  allGuesses = [];
  btnDeconnexion.style.display = 'none';
  resetStats();
  guessesListEl.innerHTML = '<div class="state-msg"><p>Veuillez vous connecter.</p></div>';
  loginErrorEl.textContent = '';
  inputUsername.value = '';
  inputPassword.value = '';
  showLoginModal();
}

/** POST /api/login with form-urlencoded */
async function doLogin() {
  const email = inputUsername.value.trim();      // CHAVE: 'email' não 'username'
  const password = inputPassword.value;           // CHAVE: 'pass' não 'password'

  loginErrorEl.textContent = '';

  if (!email || !password) {
    loginErrorEl.textContent = 'Veuillez remplir tous les champs.';
    return;
  }

  // loading state
  btnLogin.classList.add('loading');
  btnLogin.disabled = true;

  try {
    // Criar o body no formato x-www-form-urlencoded
    const formBody = new URLSearchParams();
    formBody.append('email', email);
    formBody.append('pass', password);

    console.log('Envoi requête login...');
    console.log('URL:', `${API_BASE}/api/login`);
    console.log('Body:', formBody.toString());

    const res = await fetch(`${API_BASE}/api/login`, {
      method: 'POST',
      headers: { 
        'Content-Type': 'application/x-www-form-urlencoded',
        'Accept': 'application/json'
      },
      body: formBody.toString()
    });

    console.log('Status réponse:', res.status);
    console.log('Status text:', res.statusText);

    // Tentar parsear o JSON mesmo se for erro
    let data;
    try {
      data = await res.json();
      console.log('Data:', data);
    } catch (e) {
      console.error('Erro ao parsear JSON:', e);
      const text = await res.text();
      console.log('Resposta bruta:', text);
      throw new Error('Resposta inválida do servidor');
    }

    if (res.status === 201 || res.ok) {
      // success
      token = data.token;
      sessionStorage.setItem('toutatix_token', token);
      hideLoginModal();
      btnDeconnexion.style.display = 'inline-flex';
      showToast('Connexion réussie !', 'success');
      loadGuesses();
    } else {
      loginErrorEl.textContent = data.message || 'Identifiants incorrects.';
    }

  } catch (err) {
    console.error('Erro completo:', err);
    loginErrorEl.textContent = 'Impossible de contacter le serveur. Erreur: ' + err.message;
  } finally {
    btnLogin.classList.remove('loading');
    btnLogin.disabled = false;
  }
}

/* -----------------------------------------------
   LOAD & DISPLAY GUESSES
----------------------------------------------- */

/** GET /api/guesses  (protected) */
async function loadGuesses() {
  if (!token) return;
  
  guessesListEl.innerHTML = `
    <div class="state-msg">
      <div class="spinner"></div>
      <p>Chargement…</p>
    </div>`;

  try {
    const res = await fetch(`${API_BASE}/api/guesses`, {
      headers: { 
        'Authorization': 'Bearer ' + token,
        'Accept': 'application/json'
      }
    });

    console.log('Load guesses status:', res.status);

    if (res.status === 401) {
      logout();
      return;
    }

    if (!res.ok) {
      throw new Error(`Erreur ${res.status}`);
    }

    allGuesses = await res.json();
    console.log('Guesses chargés:', allGuesses.length);
    updateStats();
    renderGuesses();

  } catch (err) {
    console.error('Erreur loadGuesses:', err);
    guessesListEl.innerHTML = `
      <div class="state-msg">
        <p>Erreur lors du chargement. Veuillez réessayer.</p>
      </div>`;
  }
}

/** Recompute and display summary counters */
function updateStats() {
  const total = allGuesses.length;
  const wins  = allGuesses.filter(g => g.win === 1).length;
  const loses = allGuesses.filter(g => g.win === -1).length;
  const nulls = allGuesses.filter(g => g.win === 0).length;
  const nofb  = allGuesses.filter(g => g.win === null || g.win === undefined).length;

  document.getElementById('stat-total').textContent = total;
  document.getElementById('stat-win').textContent   = wins;
  document.getElementById('stat-lose').textContent  = loses;
  document.getElementById('stat-null').textContent  = nulls;

  document.getElementById('count-all').textContent  = total;
  document.getElementById('count-win').textContent  = wins;
  document.getElementById('count-lose').textContent = loses;
  document.getElementById('count-null').textContent = nulls;
  document.getElementById('count-nofb').textContent = nofb;
}

/** Reset all counters to – */
function resetStats() {
  const ids = [
    'stat-total','stat-win','stat-lose','stat-null',
    'count-all','count-win','count-lose','count-null','count-nofb'
  ];
  ids.forEach(id => {
    const el = document.getElementById(id);
    if (el) el.textContent = '–';
  });
}

/** Return guesses filtered by currentFilter */
function getFiltered() {
  switch (currentFilter) {
    case 'win':  return allGuesses.filter(g => g.win === 1);
    case 'lose': return allGuesses.filter(g => g.win === -1);
    case 'null': return allGuesses.filter(g => g.win === 0);
    case 'nofb': return allGuesses.filter(g => g.win === null || g.win === undefined);
    default:     return allGuesses;
  }
}

/** Render the guess cards list */
function renderGuesses() {
  const filtered = getFiltered();

  if (filtered.length === 0) {
    guessesListEl.innerHTML = '<div class="state-msg"><p>Aucune prédiction pour ce filtre.</p></div>';
    return;
  }

  guessesListEl.innerHTML = filtered.map(g => buildGuessCard(g)).join('');
}

/** Build one guess card HTML string */
function buildGuessCard(g) {
  let cardClass  = 'no-feedback';
  let iconClass  = 'icon-nofb';
  let iconEmoji  = '❓';
  let winTagHtml = `<span class="tag tag-nofb">Sans feedback</span>`;

  if (g.win === 1) {
    cardClass  = 'win';
    iconClass  = 'icon-win';
    iconEmoji  = '✅';
    winTagHtml = `<span class="tag tag-win">Win +1</span>`;
  } else if (g.win === -1) {
    cardClass  = 'lose';
    iconClass  = 'icon-lose';
    iconEmoji  = '❌';
    winTagHtml = `<span class="tag tag-lose">Lose -1</span>`;
  } else if (g.win === 0) {
    cardClass  = 'stalemate';
    iconClass  = 'icon-null';
    iconEmoji  = '➖';
    winTagHtml = `<span class="tag tag-null">Nul</span>`;
  }

  const charTagHtml = (g.guess === 'Asterix')
    ? `<span class="tag tag-asterix">Astérix</span>`
    : `<span class="tag tag-obelix">Obélix</span>`;

  const imgContent = g.imagepath
    ? `<img src="${API_BASE}/${g.imagepath}" alt="photo prédiction"
            onerror="this.parentElement.innerHTML='IMG<br>PHOTO'">`
    : 'IMG<br>PHOTO';

  return `
    <div class="guess-card ${cardClass}">
      <div class="guess-card-top">
        <div class="guess-img">${imgContent}</div>
        <div class="guess-info">
          <div class="guess-id">Guess #${g.id}</div>
          <div class="guess-date">📅 ${formatDate(g.date)}</div>
        </div>
        <div class="guess-status-icon ${iconClass}">${iconEmoji}</div>
      </div>
      <hr class="guess-card-divider">
      <div class="guess-card-bottom">
        <div class="guess-tags">
          ${charTagHtml}
          ${winTagHtml}
        </div>
      </div>
    </div>`;
}

/* -----------------------------------------------
   DOWNLOAD ZIP — GET /api/guesses/images
----------------------------------------------- */
async function downloadZip() {
  showToast('Préparation du ZIP…');

  try {
    const res = await fetch(`${API_BASE}/api/guesses/images`, {
      headers: { 
        'Authorization': 'Bearer ' + token,
        'Accept': 'application/zip'
      }
    });

    if (res.status === 401) { logout(); return; }
    if (!res.ok) throw new Error();

    const blob = await res.blob();
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href     = url;
    a.download = 'toutatix_images.zip';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);

    showToast('Téléchargement lancé !', 'success');

  } catch {
    showToast('Erreur lors du téléchargement.', 'error');
  }
}

/* -----------------------------------------------
   DELETE ALL — DELETE /api/guesses  (admin only)
----------------------------------------------- */
function openConfirmModal() {
  confirmModal.classList.remove('hidden');
}

function closeConfirmModal() {
  confirmModal.classList.add('hidden');
}

async function deleteAll() {
  closeConfirmModal();

  try {
    const res = await fetch(`${API_BASE}/api/guesses`, {
      method:  'DELETE',
      headers: { 'Authorization': 'Bearer ' + token }
    });

    if (res.status === 401) { logout(); return; }

    if (res.status === 403) {
      showToast('Accès refusé : action réservée à l\'admin.', 'error');
      return;
    }

    if (!res.ok) throw new Error();

    allGuesses = [];
    updateStats();
    renderGuesses();
    showToast('Historique réinitialisé.', 'success');

  } catch {
    showToast('Erreur lors de la suppression.', 'error');
  }
}

/* -----------------------------------------------
   EVENT LISTENERS
----------------------------------------------- */

// --- Login ---
btnLogin.addEventListener('click', doLogin);

inputPassword.addEventListener('keydown', e => {
  if (e.key === 'Enter') doLogin();
});

inputUsername.addEventListener('keydown', e => {
  if (e.key === 'Enter') inputPassword.focus();
});

// --- Logout ---
btnDeconnexion.addEventListener('click', logout);

// --- Filters ---
document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    currentFilter = btn.dataset.filter;
    renderGuesses();
  });
});

// --- Download ZIP ---
const downloadBtn = document.getElementById('btn-download-zip');
if (downloadBtn) downloadBtn.addEventListener('click', downloadZip);

const sidebarZipBtn = document.getElementById('btn-sidebar-zip');
if (sidebarZipBtn) sidebarZipBtn.addEventListener('click', downloadZip);

// --- Reset ---
const resetBtn = document.getElementById('btn-sidebar-reset');
if (resetBtn) resetBtn.addEventListener('click', openConfirmModal);

const cancelBtn = document.getElementById('btn-cancel-del');
if (cancelBtn) cancelBtn.addEventListener('click', closeConfirmModal);

const confirmDelBtn = document.getElementById('btn-confirm-del');
if (confirmDelBtn) confirmDelBtn.addEventListener('click', deleteAll);

/* -----------------------------------------------
   INIT — check session on page load
----------------------------------------------- */
(function init() {
  console.log('Initialisation...');
  console.log('API_BASE:', API_BASE);
  console.log('Token existe?', !!token);
  
  if (isLoggedIn()) {
    console.log('Utilisateur déjà connecté');
    btnDeconnexion.style.display = 'inline-flex';
    loadGuesses();
  } else {
    console.log('Non connecté, affichage modal');
    showLoginModal();
  }
})();