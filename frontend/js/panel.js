/**
 * Wedding WA Generator – Standalone Frontend Panel JS
 */
document.addEventListener('DOMContentLoaded', () => {
  if (typeof wwgConfig === 'undefined') {
    console.error('wwgConfig is not defined.');
    return;
  }

  // --- APP STATE ---
  const state = {
    invitations: [],
    currentInvitation: null,
    guests: [],
    activeView: 'dashboard',
    selectedGeneratorGuest: null,
    selectedGuestIds: [],
    selectedContacts: [],
    waContacts: [],
    waConnected: false,
    bulkIsRunning: false,
    guestPage: 1,
    guestLimit: 10,
    // Inline blast state
    inlineBlastRunning: false,
    inlineBlastPaused: false,
    inlineBlastDelay: 5,
    inlineBlastCanBlast: true,
    // Daily limit state
    dailySendCount: wwgConfig.dailySendCount || 0,
    dailySendLimit: wwgConfig.dailySendLimit || 100
  };

  // --- DOM ELEMENTS ---
  const elements = {
    // Views
    views: {
      dashboard: document.getElementById('view-dashboard'),
      create: document.getElementById('view-create'),
      guests: document.getElementById('view-guests'),
      whatsapp: document.getElementById('view-whatsapp')
    },
    // Navigation
    nav: {
      dashboard: document.getElementById('nav-dashboard'),
      create: document.getElementById('nav-create'),
      guestsClient: document.getElementById('nav-guests-client'),
      editClient: document.getElementById('nav-edit-client'),
      whatsappAdmin: document.getElementById('nav-whatsapp-admin'),
      whatsappClient: document.getElementById('nav-whatsapp-client')
    },
    logoutBtn: document.getElementById('wwg-logout-btn'),
    sidebar: document.getElementById('wwg-sidebar'),
    menuToggle: document.getElementById('wwg-menu-toggle'),
    sidebarBackdrop: document.getElementById('wwg-sidebar-backdrop'),

    // Login
    loginForm: document.getElementById('wwg-login-form'),
    loginError: document.getElementById('wwg-login-error'),
    loginBtn: document.getElementById('wwg-login-btn'),
    togglePassBtn: document.getElementById('wwg-toggle-pass'),
    passwordInput: document.getElementById('wwg-password'),

    // Dashboard
    statInv: document.getElementById('stat-inv'),
    statGuests: document.getElementById('stat-guests'),
    invGrid: document.getElementById('wwg-inv-grid'),

    // Form Create/Edit
    createTitle: document.getElementById('create-title'),
    invForm: document.getElementById('wwg-inv-form'),
    invId: document.getElementById('inv-id'),
    invCoupleName: document.getElementById('inv-couple-name'),
    invSlug: document.getElementById('inv-slug'),
    invBaseUrl: document.getElementById('inv-base-url'),
    invTemplate: document.getElementById('inv-template'),
    invCreatePage: document.getElementById('inv-create-page'),
    createPageWrap: document.getElementById('create-page-wrap'),
    urlOpt: document.getElementById('url-opt'),
    slugPrefix: document.getElementById('slug-prefix'),
    presets: document.querySelectorAll('.wwg-preset'),
    invSaveBtn: document.getElementById('inv-save-btn'),

    // Guests View
    guestsInvName: document.getElementById('guests-inv-name'),
    guestNamesInput: document.getElementById('guest-names-input'),
    addGuestsBtn: document.getElementById('add-guests-btn'),
    guestCount: document.getElementById('guest-count'),
    guestSearch: document.getElementById('guest-search'),
    guestList: document.getElementById('wwg-guest-list'),

    // WhatsApp Gateway Elements
    waWidget: document.getElementById('wwg-wa-widget'),
    waStatusDot: document.getElementById('wa-view-status-dot'),
    waStatusText: document.getElementById('wa-view-status-text'),
    btnWaConnect: document.getElementById('btn-wa-view-connect'),
    btnWaDisconnect: document.getElementById('btn-wa-view-disconnect'),
    
    // Floating Bar
    floatingBar: document.getElementById('wwg-floating-bar'),
    selectedCount: document.getElementById('selected-guests-count'),
    btnBulkWaSend: document.getElementById('btn-bulk-wa-send'),
    btnBulkMarkSent: document.getElementById('btn-bulk-mark-sent'),
    btnBulkCancel: document.getElementById('btn-bulk-cancel'),
    
    // Modals
    modalWaQr: document.getElementById('modal-wa-qr'),
    waQrLoading: document.getElementById('wa-qr-loading'),
    waQrImage: document.getElementById('wa-qr-image'),
    waQrStatus: document.getElementById('wa-qr-status'),
    
    modalWaContacts: document.getElementById('modal-wa-contacts'),
    waContactSearch: document.getElementById('wa-contact-search'),
    waContactsContainer: document.getElementById('wa-contacts-container'),
    cbSelectAllContacts: document.getElementById('cb-select-all-contacts'),
    visibleContactsCount: document.getElementById('visible-contacts-count'),
    importSelectedCount: document.getElementById('import-selected-count'),
    btnWaImportTrigger: document.getElementById('btn-wa-import-trigger'),
    btnWaImportSubmit: document.getElementById('btn-wa-import-submit'),
    
    modalBulkProgress: document.getElementById('modal-bulk-progress'),
    btnCloseBulkModal: document.getElementById('btn-close-bulk-modal'),
    bulkMessagePreview: document.getElementById('bulk-message-preview'),
    bulkSendTotalCount: document.getElementById('bulk-send-total-count'),
    btnStartBulkSend: document.getElementById('btn-start-bulk-send'),
    bulkStartContainer: document.getElementById('bulk-start-container'),
    bulkProgressContainer: document.getElementById('bulk-progress-container'),
    bulkProgressBar: document.getElementById('bulk-progress-bar'),
    bulkProgressText: document.getElementById('bulk-progress-text'),
    bulkProgressPercent: document.getElementById('bulk-progress-percent'),
    bulkCountSuccess: document.getElementById('bulk-count-success'),
    bulkCountFailed: document.getElementById('bulk-count-failed'),
    bulkCountRemaining: document.getElementById('bulk-count-remaining'),
    bulkSendLog: document.getElementById('bulk-send-log'),
    btnStopBulkSend: document.getElementById('btn-stop-bulk-send')
  };

  // --- CORE AJAX API ---
  async function request(action, data = {}, method = 'POST') {
    const formData = new FormData();
    formData.append('action', action);

    if (action === 'wwg_do_login') {
      formData.append('nonce', wwgConfig.loginNonce);
    } else {
      formData.append('nonce', wwgConfig.panelNonce);
    }

    for (const key in data) {
      if (data.hasOwnProperty(key)) {
        formData.append(key, data[key]);
      }
    }

    let url = wwgConfig.ajaxUrl;
    const options = { method: 'POST' };

    if (method === 'GET') {
      const queryParams = new URLSearchParams();
      queryParams.append('action', action);
      for (const key in data) {
        if (data.hasOwnProperty(key)) {
          queryParams.append(key, data[key]);
        }
      }
      url = `${wwgConfig.ajaxUrl}?${queryParams.toString()}`;
      options.method = 'GET';
    } else {
      options.body = formData;
    }

    try {
      const response = await fetch(url, options);
      if (!response.ok) {
        throw new Error('Koneksi jaringan bermasalah.');
      }
      const json = await response.json();
      if (!json.success) {
        throw new Error(json.data || 'Terjadi kesalahan sistem.');
      }
      return json.data;
    } catch (err) {
      console.error('AJAX Error:', err);
      throw err;
    }
  }

  // --- APP CONTROLLER ---
  const app = {
    async init() {
      this.bindEvents();
      if (wwgConfig.isLoggedIn) {
        if (wwgConfig.isAdmin) {
          this.navigate('dashboard');
        } else {
          try {
            const inv = await request('wwg_front_get_client_invitation', {}, 'GET');
            state.currentInvitation = inv;
            this.navigate('guests', inv);
          } catch (err) {
            alert('Gagal memuat undangan Anda: ' + err.message);
          }
        }
      }
    },

    bindEvents() {
      // Mobile Sidebar Toggle
      if (elements.menuToggle && elements.sidebar && elements.sidebarBackdrop) {
        elements.menuToggle.addEventListener('click', () => {
          elements.sidebar.classList.toggle('active');
          elements.sidebarBackdrop.classList.toggle('active');
        });
        elements.sidebarBackdrop.addEventListener('click', () => {
          elements.sidebar.classList.remove('active');
          elements.sidebarBackdrop.classList.remove('active');
        });
      }

      // Login Password Toggle
      if (elements.togglePassBtn && elements.passwordInput) {
        elements.togglePassBtn.addEventListener('click', () => {
          if (elements.passwordInput.type === 'password') {
            elements.passwordInput.type = 'text';
            elements.togglePassBtn.textContent = '🙈';
          } else {
            elements.passwordInput.type = 'password';
            elements.togglePassBtn.textContent = '👁';
          }
        });
      }

      // Login Form Submit
      if (elements.loginForm) {
        elements.loginForm.addEventListener('submit', async (e) => {
          e.preventDefault();
          this.setBtnLoading(elements.loginBtn, true, 'Masuk');
          elements.loginError.style.display = 'none';

          const username = elements.loginForm.username.value;
          const password = elements.loginForm.password.value;

          try {
            const data = await request('wwg_do_login', { username, password });
            window.location.href = data.redirect;
          } catch (err) {
            elements.loginError.textContent = err.message;
            elements.loginError.style.display = 'block';
            this.setBtnLoading(elements.loginBtn, false, 'Masuk');
          }
        });
      }

      // Logout Button
      if (elements.logoutBtn) {
        elements.logoutBtn.addEventListener('click', async (e) => {
          e.preventDefault();
          if (confirm('Apakah Anda yakin ingin keluar?')) {
            try {
              const data = await request('wwg_do_logout');
              window.location.href = data.redirect;
            } catch (err) {
              alert('Gagal logout: ' + err.message);
            }
          }
        });
      }

      // Sidebar Navigation
      if (elements.nav.dashboard) {
        elements.nav.dashboard.addEventListener('click', (e) => {
          e.preventDefault();
          this.navigate('dashboard');
        });
      }
      if (elements.nav.create) {
        elements.nav.create.addEventListener('click', (e) => {
          e.preventDefault();
          this.navigate('create');
        });
      }
      if (elements.nav.guestsClient) {
        elements.nav.guestsClient.addEventListener('click', (e) => {
          e.preventDefault();
          this.navigate('guests', state.currentInvitation);
        });
      }
      if (elements.nav.editClient) {
        elements.nav.editClient.addEventListener('click', (e) => {
          e.preventDefault();
          this.navigate('create', state.currentInvitation);
        });
      }
      if (elements.nav.whatsappAdmin) {
        elements.nav.whatsappAdmin.addEventListener('click', (e) => {
          e.preventDefault();
          this.navigate('whatsapp', state.currentInvitation);
        });
      }
      if (elements.nav.whatsappClient) {
        elements.nav.whatsappClient.addEventListener('click', (e) => {
          e.preventDefault();
          this.navigate('whatsapp', state.currentInvitation);
        });
      }

      // Live Slug Generation
      if (elements.invCoupleName && elements.invSlug) {
        elements.invCoupleName.addEventListener('input', () => {
          // Only auto-generate if we are creating a new invitation
          if (parseInt(elements.invId.value, 10) === 0) {
            const slug = elements.invCoupleName.value
              .toLowerCase()
              .replace(/[^a-z0-9\s-]/g, '')
              .replace(/[\s_]+/g, '-')
              .replace(/^-+|-+$/g, '');
            elements.invSlug.value = slug;
            this.updateBaseUrlPreview();
          }
        });
        elements.invSlug.addEventListener('input', () => {
          this.updateBaseUrlPreview();
        });
      }

      // Form Preset Templates
      elements.presets.forEach(btn => {
        btn.addEventListener('click', () => {
          const type = btn.getAttribute('data-p');
          if (wwgConfig.templates[type]) {
            elements.invTemplate.value = wwgConfig.templates[type];
          }
        });
      });

      // Save Invitation Form Submit
      if (elements.invForm) {
        elements.invForm.addEventListener('submit', async (e) => {
          e.preventDefault();
          this.setBtnLoading(elements.invSaveBtn, true, 'Menyimpan...');

          const id = parseInt(elements.invId.value, 10);
          const data = {
            id: id,
            couple_name: elements.invCoupleName.value,
            slug: elements.invSlug.value,
            base_url: elements.invBaseUrl.value,
            message_template: elements.invTemplate.value,
            create_page: elements.invCreatePage.checked ? '1' : '0'
          };

          try {
            const result = await request('wwg_front_save_invitation', data);
            alert(result.message);
            this.navigate('dashboard');
          } catch (err) {
            alert('Gagal menyimpan undangan: ' + err.message);
          } finally {
            this.setBtnLoading(elements.invSaveBtn, false, '💾 Simpan Undangan');
          }
        });
      }

      // Add Guests Button
      if (elements.addGuestsBtn) {
        elements.addGuestsBtn.addEventListener('click', async () => {
          const rawNames = elements.guestNamesInput.value.trim();
          if (!rawNames) {
            alert('Masukkan minimal satu nama tamu.');
            return;
          }
          this.setBtnLoading(elements.addGuestsBtn, true, 'Menambah...');

          try {
            const res = await request('wwg_front_add_guests', {
              invitation_id: state.currentInvitation.id,
              guest_names: rawNames
            });
            alert(`Berhasil menambahkan ${res.added} tamu. (Skipped/Duplicate: ${res.skipped})`);
            elements.guestNamesInput.value = '';
            await this.loadGuests(state.currentInvitation.id);
          } catch (err) {
            alert('Gagal menambah tamu: ' + err.message);
          } finally {
            this.setBtnLoading(elements.addGuestsBtn, false, 'Tambah Tamu');
          }
        });
      }

      // Live Guest Search
      if (elements.guestSearch) {
        elements.guestSearch.addEventListener('input', () => {
          this.filterGuestsList();
        });
      }

      // Guest RSVP Status filter
      const elFilter = document.getElementById('guest-filter-rsvp');
      if (elFilter) {
        elFilter.addEventListener('change', () => {
          this.filterGuestsList();
        });
      }

      // Guest Export Button
      const elExport = document.getElementById('btn-export-guests');
      if (elExport) {
        elExport.addEventListener('click', () => {
          if (!state.currentInvitation) return;
          const url = `${wwgConfig.ajaxUrl}?action=wwg_front_export_guests&invitation_id=${state.currentInvitation.id}`;
          window.open(url, '_blank');
        });
      }

      // WhatsApp Connect Trigger
      if (elements.btnWaConnect) {
        elements.btnWaConnect.addEventListener('click', () => this.connectWA());
      }

      // WhatsApp Disconnect Trigger
      if (elements.btnWaDisconnect) {
        elements.btnWaDisconnect.addEventListener('click', () => this.disconnectWA());
      }

      // WhatsApp Import Trigger
      if (elements.btnWaImportTrigger) {
        elements.btnWaImportTrigger.addEventListener('click', () => {
          if (!state.waConnected) {
            alert('Silakan hubungkan WhatsApp terlebih dahulu untuk mengimpor kontak.');
            return;
          }
          this.loadWAContacts();
        });
      }

      // Contact Search
      if (elements.waContactSearch) {
        elements.waContactSearch.addEventListener('input', () => this.renderWAContacts());
      }

      // Import Submit
      if (elements.btnWaImportSubmit) {
        elements.btnWaImportSubmit.addEventListener('click', () => this.submitWAImport());
      }

      // Floating action bar actions
      if (elements.btnBulkWaSend) {
        elements.btnBulkWaSend.addEventListener('click', () => this.openBulkSendModal());
      }
      if (elements.btnBulkMarkSent) {
        elements.btnBulkMarkSent.addEventListener('click', () => this.bulkMarkSent());
      }
      if (elements.btnBulkCancel) {
        elements.btnBulkCancel.addEventListener('click', () => this.cancelBulkSelection());
      }

      // Bulk Send Start/Stop
      if (elements.btnStartBulkSend) {
        elements.btnStartBulkSend.addEventListener('click', () => {
          elements.bulkStartContainer.style.display = 'none';
          elements.bulkProgressContainer.style.display = 'block';
          state.bulkIsRunning = true;
          this.runBulkSend();
        });
      }
      if (elements.btnStopBulkSend) {
        elements.btnStopBulkSend.addEventListener('click', () => {
          state.bulkIsRunning = false;
        });
      }
      if (elements.btnCloseBulkModal) {
        elements.btnCloseBulkModal.addEventListener('click', () => {
          elements.modalBulkProgress.style.display = 'none';
        });
      }
    },

    setBtnLoading(btn, isLoading, text) {
      if (!btn) return;
      if (isLoading) {
        btn.disabled = true;
        const loader = btn.querySelector('.btn-loader');
        if (loader) loader.style.display = 'inline-block';
        const txt = btn.querySelector('.btn-text');
        if (txt) txt.textContent = text;
        else btn.textContent = text;
      } else {
        btn.disabled = false;
        const loader = btn.querySelector('.btn-loader');
        if (loader) loader.style.display = 'none';
        const txt = btn.querySelector('.btn-text');
        if (txt) txt.textContent = text;
        else btn.innerHTML = text;
      }
    },

    updateBaseUrlPreview() {
      const slug = elements.invSlug.value;
      const basePreview = wwgConfig.homeUrl + slug + '/';
      elements.invBaseUrl.placeholder = basePreview;
    },

    goBack() {
      if (wwgConfig.isAdmin) {
        this.navigate('dashboard');
      } else {
        this.navigate('guests', state.currentInvitation);
      }
    },

    goBackToGuests() {
      this.navigate('guests', state.currentInvitation);
    },

    async navigate(viewName, data = null) {
      if (viewName === 'create' && !wwgConfig.isAdmin && !data) {
        this.navigate('guests', state.currentInvitation);
        return;
      }

      state.activeView = viewName;

      // Close mobile sidebar on navigation
      if (elements.sidebar && elements.sidebarBackdrop) {
        elements.sidebar.classList.remove('active');
        elements.sidebarBackdrop.classList.remove('active');
      }

      // Update active nav links
      if (elements.nav.dashboard) elements.nav.dashboard.classList.remove('active');
      if (elements.nav.create) elements.nav.create.classList.remove('active');
      if (elements.nav.guestsClient) elements.nav.guestsClient.classList.remove('active');
      if (elements.nav.editClient) elements.nav.editClient.classList.remove('active');
      if (elements.nav.whatsappAdmin) elements.nav.whatsappAdmin.classList.remove('active');
      if (elements.nav.whatsappClient) elements.nav.whatsappClient.classList.remove('active');

      if (viewName === 'dashboard' && elements.nav.dashboard) {
        elements.nav.dashboard.classList.add('active');
      } else if (viewName === 'create') {
        if (wwgConfig.isAdmin && elements.nav.create) {
          elements.nav.create.classList.add('active');
        } else if (!wwgConfig.isAdmin && elements.nav.editClient) {
          elements.nav.editClient.classList.add('active');
        }
      } else if (viewName === 'guests' && elements.nav.guestsClient) {
        elements.nav.guestsClient.classList.add('active');
      } else if (viewName === 'whatsapp') {
        if (wwgConfig.isAdmin && elements.nav.whatsappAdmin) {
          elements.nav.whatsappAdmin.classList.add('active');
        } else if (!wwgConfig.isAdmin && elements.nav.whatsappClient) {
          elements.nav.whatsappClient.classList.add('active');
        }
      }

      // Show/hide Admin WhatsApp nav item based on invitation context
      if (wwgConfig.isAdmin && elements.nav.whatsappAdmin) {
        const hasInvitationContext = !!(data || state.currentInvitation);
        if (hasInvitationContext && (viewName === 'guests' || viewName === 'whatsapp' || (viewName === 'create' && data))) {
          elements.nav.whatsappAdmin.style.display = 'flex';
        } else {
          elements.nav.whatsappAdmin.style.display = 'none';
        }
      }

      // Toggle views visibility
      Object.keys(elements.views).forEach(key => {
        if (elements.views[key]) {
          if (key === viewName) {
            elements.views[key].style.display = 'block';
          } else {
            elements.views[key].style.display = 'none';
          }
        }
      });

      // View load actions
      if (viewName === 'dashboard') {
        this.stopWAPolling();
        await this.loadDashboard();
      } else if (viewName === 'create') {
        this.stopWAPolling();
        this.resetCreateForm(data);
      } else if (viewName === 'guests' && data) {
        state.currentInvitation = data;
        elements.guestsInvName.textContent = data.couple_name;
        elements.guestSearch.value = '';
        state.selectedGuestIds = [];
        this.updateFloatingBar();
        await this.loadGuests(data.id);
        this.startWAPolling();
        // Load inline panels dan bind ulang tombol
        this.loadInlineWaStatus();
        this.loadBlastSettings();
        this.bindInlinePanel();
      } else if (viewName === 'whatsapp') {
        const inv = data || state.currentInvitation;
        if (inv) {
          state.currentInvitation = inv;
          const elWaViewInvName = document.getElementById('wa-view-inv-name');
          if (elWaViewInvName) {
            elWaViewInvName.textContent = inv.couple_name;
          }
          this.startWAPolling();
        }
      }
    },

    // --- DASHBOARD CONTROLLER ---
    async loadDashboard() {
      elements.invGrid.innerHTML = '<div class="wwg-loading">⏳ Memuat data...</div>';
      elements.statInv.textContent = '...';
      elements.statGuests.textContent = '...';

      try {
        const list = await request('wwg_front_get_invitations', {}, 'GET');
        state.invitations = list;

        // Render stats
        elements.statInv.textContent = list.length;
        const totalGuests = list.reduce((acc, curr) => acc + parseInt(curr.guest_count || 0, 10), 0);
        elements.statGuests.textContent = totalGuests;

        this.renderInvitations();
      } catch (err) {
        elements.invGrid.innerHTML = `<div class="wwg-error-msg">Gagal memuat dashboard: ${err.message}</div>`;
      }
    },

    renderInvitations() {
      if (state.invitations.length === 0) {
        elements.invGrid.innerHTML = `
          <div class="wwg-empty-state">
            <div class="wwg-empty-icon">💌</div>
            <h3>Belum ada undangan</h3>
            <p>Mulai dengan membuat undangan pernikahan pertama Anda!</p>
            <button class="wwg-btn wwg-btn-primary" onclick="wwgApp.navigate('create')">➕ Buat Undangan</button>
          </div>
        `;
        return;
      }

      elements.invGrid.innerHTML = '';
      state.invitations.forEach(inv => {
        const card = document.createElement('div');
        card.className = 'wwg-inv-card';

        const rawUrl = inv.base_url || (wwgConfig.homeUrl + inv.slug + '/');

        card.innerHTML = `
          <div class="wwg-inv-card-header">
            <h3 class="wwg-inv-couple">${inv.couple_name}</h3>
            <span class="wwg-inv-badge">${inv.guest_count} Tamu</span>
          </div>
          <div class="wwg-inv-meta">
            <div class="wwg-meta-item">
              <span class="meta-label">Slug:</span> <code>${inv.slug}</code>
            </div>
            <div class="wwg-meta-item">
              <span class="meta-label">Link:</span> <a href="${rawUrl}" target="_blank" class="wwg-link">${rawUrl}</a>
            </div>
          </div>
          <div class="wwg-inv-actions">
            <button class="wwg-btn wwg-btn-secondary btn-manage">👥 Kelola Tamu</button>
            <button class="wwg-btn wwg-btn-ghost btn-edit">✏️ Edit</button>
            <button class="wwg-btn wwg-btn-danger btn-delete">🗑️ Hapus</button>
          </div>
        `;

        // Bind card actions
        card.querySelector('.btn-manage').addEventListener('click', () => {
          this.navigate('guests', inv);
        });
        card.querySelector('.btn-edit').addEventListener('click', () => {
          this.navigate('create', inv);
        });
        card.querySelector('.btn-delete').addEventListener('click', async () => {
          if (confirm(`Apakah Anda yakin ingin menghapus undangan "${inv.couple_name}" beserta semua tamu didalamnya?`)) {
            try {
              await request('wwg_front_delete_invitation', { id: inv.id });
              this.loadDashboard();
            } catch (err) {
              alert('Gagal menghapus: ' + err.message);
            }
          }
        });

        elements.invGrid.appendChild(card);
      });
    },

    // --- FORM CONTROLLER ---
    resetCreateForm(invData = null) {
      elements.invForm.reset();

      if (invData) {
        // Edit Mode
        elements.createTitle.textContent = 'Edit Undangan';
        elements.invId.value = invData.id;
        elements.invCoupleName.value = invData.couple_name;
        elements.invSlug.value = invData.slug;
        elements.invBaseUrl.value = invData.base_url;
        elements.invTemplate.value = invData.message_template;
        elements.createPageWrap.style.display = 'none'; // hide auto-create checkbox when editing
        elements.urlOpt.textContent = '(URL aktif saat ini)';
      } else {
        // Create Mode
        elements.createTitle.textContent = 'Buat Undangan Baru';
        elements.invId.value = '0';
        elements.createPageWrap.style.display = 'block';
        elements.invCreatePage.checked = true;
        elements.urlOpt.textContent = '(diisi otomatis)';
        // Set default template
        elements.invTemplate.value = wwgConfig.templates.formal;
      }

      // Disable or enable fields based on user role
      if (!wwgConfig.isAdmin) {
        elements.invCoupleName.disabled = true;
        elements.invSlug.disabled = true;
        elements.invBaseUrl.disabled = true;
      } else {
        elements.invCoupleName.disabled = false;
        elements.invSlug.disabled = false;
        elements.invBaseUrl.disabled = false;
      }

      this.updateBaseUrlPreview();
    },

    // --- GUESTS CONTROLLER ---
    async loadGuests(invitationId) {
      elements.guestList.innerHTML = '<div class="wwg-loading">⏳ Memuat tamu...</div>';
      try {
        const res = await request('wwg_front_get_guests', { invitation_id: invitationId }, 'GET');
        state.guests = res.guests;
        // Keep current invitation metadata in sync
        state.currentInvitation = res.invitation;
        state.guestPage = 1; // reset page to 1
        if (res.daily_count !== undefined) {
          state.dailySendCount = parseInt(res.daily_count, 10);
        }
        if (res.daily_limit !== undefined) {
          state.dailySendLimit = parseInt(res.daily_limit, 10);
        }
        this.updateDailyLimitUI();
        this.renderGuestRows();
      } catch (err) {
        elements.guestList.innerHTML = `<div class="wwg-error-msg">Gagal memuat tamu: ${err.message}</div>`;
      }
    },

    renderGuestRows() {
      // Calculate RSVP statistics (Image 2 style)
      let totalRsvp = 0;
      let totalHadir = 0;
      let totalAbsen = 0;
      let totalRagu = 0;

      state.guests.forEach(guest => {
        if (guest.attendance && guest.attendance.trim() !== '') {
          totalRsvp++;
          const att = guest.attendance.trim().toLowerCase();
          if (att.includes('tidak') || att.includes('absen') || att.includes('no')) {
            totalAbsen++;
          } else if (att.includes('hadir') || att.includes('yes')) {
            totalHadir++;
          } else if (att.includes('ragu') || att.includes('maybe')) {
            totalRagu++;
          } else {
            totalHadir++; // fallback
          }
        }
      });

      const elTotal = document.getElementById('rsvp-stat-total');
      const elHadir = document.getElementById('rsvp-stat-hadir');
      const elAbsen = document.getElementById('rsvp-stat-absen');
      const elRagu = document.getElementById('rsvp-stat-ragu');

      if (elTotal) elTotal.textContent = totalRsvp;
      if (elHadir) elHadir.textContent = totalHadir;
      if (elAbsen) elAbsen.textContent = totalAbsen;
      if (elRagu) elRagu.textContent = totalRagu;

      if (state.guests.length === 0) {
        elements.guestCount.textContent = 0;
        elements.guestList.innerHTML = `
          <div class="wwg-empty-state" style="padding:20px;">
            <p>Belum ada tamu terdaftar. Silakan tambah tamu menggunakan form di atas.</p>
          </div>
        `;
        return;
      }

      // Filter guests in memory
      const q = elements.guestSearch ? elements.guestSearch.value.trim().toLowerCase() : '';
      const elFilter = document.getElementById('guest-filter-rsvp');
      const filterVal = elFilter ? elFilter.value : 'all';

      const filteredGuests = state.guests.filter(guest => {
        const nameMatch = guest.name.toLowerCase().includes(q);
        if (filterVal === 'all') return nameMatch;

        const attText = (guest.attendance || '').toLowerCase();
        let rsvpMatch = true;
        if (filterVal === 'belum') {
          rsvpMatch = attText === '' || attText.includes('belum');
        } else if (filterVal === 'hadir') {
          rsvpMatch = attText.includes('hadir') || attText.includes('yes');
        } else if (filterVal === 'tidak_hadir') {
          rsvpMatch = attText.includes('tidak') || attText.includes('absen') || attText.includes('no');
        } else if (filterVal === 'ragu_ragu') {
          rsvpMatch = attText.includes('ragu') || attText.includes('maybe');
        }
        return nameMatch && rsvpMatch;
      });

      elements.guestCount.textContent = filteredGuests.length;

      if (filteredGuests.length === 0) {
        elements.guestList.innerHTML = `
          <div class="wwg-empty-state" style="padding:20px;">
            <p>Tidak ada tamu ditemukan.</p>
          </div>
        `;
        return;
      }

      // Paginate filtered list
      const totalGuests = filteredGuests.length;
      const limit = state.guestLimit || 10;
      const totalPages = Math.ceil(totalGuests / limit) || 1;

      if (state.guestPage > totalPages) {
        state.guestPage = totalPages;
      }
      if (state.guestPage < 1) {
        state.guestPage = 1;
      }

      const start = (state.guestPage - 1) * limit;
      const pagedGuests = filteredGuests.slice(start, start + limit);

      elements.guestList.innerHTML = '';
      const table = document.createElement('table');
      table.className = 'wwg-table';
      table.innerHTML = `
        <thead>
          <tr>
            <th style="width:36px;text-align:center;">
              <input type="checkbox" id="cb-select-all-guests" title="Pilih semua">
            </th>
            <th style="width:90px;">Status</th>
            <th>Nama Tamu</th>
            <th style="width:110px;">No. HP</th>
            <th style="width:90px;">RSVP</th>
            <th style="width:80px;">Ucapan</th>
            <th style="width:70px;">Link</th>
            <th style="width:90px;">Aksi</th>
          </tr>
        </thead>
        <tbody id="guest-table-body"></tbody>
      `;

      const tbody = table.querySelector('#guest-table-body');

      pagedGuests.forEach(guest => {
        const tr = document.createElement('tr');
        tr.className = 'guest-row';
        tr.setAttribute('data-name', guest.name.toLowerCase());

        const isChecked = guest.is_sent ? 'checked' : '';
        const badgeClass = guest.is_sent ? 'badge-sent' : 'badge-unsent';
        const badgeText = guest.is_sent ? 'Terkirim' : 'Belum Dikirim';
        
        const isGuestSelected = state.selectedGuestIds.includes(parseInt(guest.id, 10)) ? 'checked' : '';

        let rsvpText = '<span class="wwg-badge badge-grey">⏳ Belum RSVP</span>';
        if (guest.attendance) {
          const att = guest.attendance.trim();
          let attClass = 'badge-grey';
          const attLower = att.toLowerCase();
          if (attLower.includes('tidak') || attLower.includes('absen') || attLower.includes('no')) {
            attClass = 'badge-danger';
          } else if (attLower.includes('hadir') || attLower.includes('yes')) {
            attClass = 'badge-sent';
          } else if (attLower.includes('ragu') || attLower.includes('maybe')) {
            attClass = 'badge-warning';
          }
          rsvpText = `<span class="wwg-badge ${attClass}" style="text-transform: capitalize;">${att}</span>`;
        }

        let messageText = '';
        if (guest.message) {
          const msg = guest.message.trim();
          const truncated = msg.length > 28 ? msg.substring(0, 28) + '...' : msg;
          const escapedMsg = msg.replace(/"/g, '&quot;');
          messageText = `<span title="${escapedMsg}" style="font-size:12px;color:#374151;">${truncated}</span> `
            + `<button class="btn-edit-message" title="Edit ucapan" style="background:none;border:none;cursor:pointer;font-size:11px;color:var(--primary);padding:0;">&#9999;</button>`
            + ` <button class="btn-clear-message" title="Hapus ucapan" style="background:none;border:none;cursor:pointer;font-size:11px;color:var(--danger);padding:0;">&#x2715;</button>`;
        } else {
          messageText = `<span style="color:#cbd5e1;font-size:12px;">-</span> `
            + `<button class="btn-edit-message" title="Tambah ucapan" style="background:none;border:none;cursor:pointer;font-size:11px;color:var(--primary);padding:0;">&#9999;</button>`;
        }

        tr.innerHTML = `
          <td style="width:36px;text-align:center;vertical-align:middle;">
            <input type="checkbox" class="cb-select-guest" data-id="${guest.id}" ${isGuestSelected}>
          </td>
          <td class="col-status">
            <span class="wwg-badge ${badgeClass}">${badgeText}</span>
          </td>
          <td class="col-name"><strong>${guest.name}</strong></td>
          <td class="col-phone">
            <span class="guest-phone-display" style="font-size:11px;">${guest.phone ? guest.phone : '<span style="color:#cbd5e1">-</span>'}</span>
            <button class="btn-edit-phone" title="Edit No. HP" style="background:none;border:none;cursor:pointer;font-size:11px;color:var(--primary);margin-left:2px;padding:0;">&#9999;</button>
          </td>
          <td class="col-rsvp">${rsvpText}</td>
          <td class="col-message">${messageText}</td>
          <td class="col-link">
            <a href="${guest.link}" target="_blank" class="wwg-link-icon" title="Buka undangan">&#128279;</a>
          </td>
          <td class="col-actions" style="white-space:nowrap;">
            <button class="wwg-btn-sm btn-wa-send" title="Kirim WA Manual" style="font-size:12px;padding:4px 6px;cursor:pointer;border:1px solid #25d366;background:#f0fdf4;border-radius:4px;color:#16a34a;">&#128232;</button>
            <button class="wwg-btn-sm btn-copy-msg" title="Salin Pesan WA" style="font-size:12px;padding:4px 6px;cursor:pointer;border:1px solid #ccc;background:#f3f3f3;border-radius:4px;">&#128203;</button>
            <button class="wwg-btn-sm btn-del-guest" title="Hapus tamu" style="font-size:12px;padding:4px 6px;cursor:pointer;border:1px solid #fca5a5;background:#fef2f2;border-radius:4px;color:#dc2626;">&#128465;</button>
          </td>
        `;

        // Bind: select guest checkbox (untuk bulk)
        tr.querySelector('.cb-select-guest').addEventListener('change', (e) => {
          const id = parseInt(guest.id, 10);
          if (e.target.checked) {
            if (state.selectedGuestIds.length >= 100) {
              alert('Maksimal pengiriman bulk adalah 100 nomor.');
              e.target.checked = false;
              return;
            }
            if (!state.selectedGuestIds.includes(id)) {
              state.selectedGuestIds.push(id);
            }
          } else {
            state.selectedGuestIds = state.selectedGuestIds.filter(x => x !== id);
          }
          this.updateFloatingBar();
          this.updateSelectAllCheckboxState();
        });

        // Copy message & mark as sent
        tr.querySelector('.btn-copy-msg').addEventListener('click', async () => {
          const btn = tr.querySelector('.btn-copy-msg');
          const text = this.generateMessageText(guest);
          
          navigator.clipboard.writeText(text)
            .then(async () => {
              // Visual feedback
              const originalText = btn.textContent;
              btn.textContent = '✅';
              setTimeout(() => {
                btn.textContent = originalText;
              }, 1500);

              // Update DB status to sent (1)
              try {
                await request('wwg_front_update_sent', {
                  guest_id: guest.id,
                  status: 1
                });
                guest.is_sent = 1;
                this.renderGuestRows();
              } catch (err) {
                console.error('Failed to update status:', err);
              }
            })
            .catch(err => {
              alert('Gagal menyalin: ' + err);
            });
        });

        // Bind: Edit Message (Ucapan)
        tr.querySelector('.btn-edit-message').addEventListener('click', () => {
          this.showEditMessageModal(guest);
        });

        // Clear message
        const clearMsgBtn = tr.querySelector('.btn-clear-message');
        if (clearMsgBtn) {
          clearMsgBtn.addEventListener('click', async () => {
            if (confirm('Hapus ucapan untuk tamu ini?')) {
              clearMsgBtn.disabled = true;
              clearMsgBtn.style.opacity = 0.5;
              try {
                await request('wwg_front_clear_message', { guest_id: guest.id });
                guest.message = '';
                this.renderGuestRows();
              } catch (err) {
                alert('Gagal menghapus ucapan: ' + err.message);
                clearMsgBtn.disabled = false;
                clearMsgBtn.style.opacity = 1;
              }
            }
          });
        }

        // Delete guest
        tr.querySelector('.btn-del-guest').addEventListener('click', async () => {
          if (confirm(`Hapus tamu "${guest.name}"?`)) {
            try {
              await request('wwg_front_delete_guest', { guest_id: guest.id });
              await this.loadGuests(state.currentInvitation.id);
            } catch (err) {
              alert('Gagal menghapus tamu: ' + err.message);
            }
          }
        });

        // Bind: Edit Phone
        tr.querySelector('.btn-edit-phone').addEventListener('click', () => {
          this.showEditPhoneModal(guest);
        });

        // Bind: Per-guest WA send (📨)
        tr.querySelector('.btn-wa-send').addEventListener('click', async () => {
          // Block jika blast sedang berjalan
          if (state.inlineBlastRunning) {
            this.showBlastRunningNotif();
            return;
          }
          if (!wwgConfig.isAdmin && state.dailySendCount >= state.dailySendLimit) {
            this.showToast('⚠️ Batas pengiriman harian telah tercapai.', 'warn');
            alert('Batas pengiriman harian (100 pesan) telah tercapai. Silakan tunggu hingga besok untuk mengirim kembali.');
            return;
          }
          if (!state.waConnected) {
            this.showToast('⚠️ Hubungkan WhatsApp terlebih dahulu.', 'warn');
            return;
          }
          if (!guest.phone) {
            this.showToast('⚠️ Tamu ini belum memiliki nomor HP. Silakan isi dulu.', 'warn');
            return;
          }
          const btn = tr.querySelector('.btn-wa-send');
          btn.disabled = true;
          btn.textContent = '⏳';
          try {
            await request('wwg_front_wa_send_single', { guest_id: guest.id });
            guest.is_sent = 1;
            btn.textContent = '✅';
            if (!wwgConfig.isAdmin) {
              state.dailySendCount++;
              this.updateDailyLimitUI();
            }
            this.showToast(`✅ Pesan terkirim ke ${guest.name}`, 'ok');
            setTimeout(() => { btn.textContent = '📨'; btn.disabled = false; this.renderGuestRows(); }, 1500);
          } catch (err) {
            btn.textContent = '❌';
            this.showToast(`❌ Gagal: ${err.message}`, 'err');
            setTimeout(() => { btn.textContent = '📨'; btn.disabled = false; }, 2000);
          }
        });

        tbody.appendChild(tr);
      });

      // (bulk select removed – use per-guest 📨 or blast panel instead)

      // Bind select-all checkbox
      const selectAllCb = table.querySelector('#cb-select-all-guests');
      if (selectAllCb) {
        selectAllCb.addEventListener('change', (e) => {
          let idsToAdd = [];
          pagedGuests.forEach(g => { idsToAdd.push(parseInt(g.id, 10)); });

          if (e.target.checked) {
            if (state.selectedGuestIds.length + idsToAdd.length > 100) {
              alert('Maksimal 100 nomor yang dapat dipilih sekaligus.');
              const spacesLeft = 100 - state.selectedGuestIds.length;
              idsToAdd = idsToAdd.slice(0, spacesLeft);
            }
            idsToAdd.forEach(id => {
              if (!state.selectedGuestIds.includes(id)) state.selectedGuestIds.push(id);
            });
          } else {
            state.selectedGuestIds = state.selectedGuestIds.filter(id => !idsToAdd.includes(id));
          }
          // Sync UI
          table.querySelectorAll('.cb-select-guest').forEach(cb => {
            cb.checked = state.selectedGuestIds.includes(parseInt(cb.getAttribute('data-id'), 10));
          });
          this.updateFloatingBar();
        });
      }

      const tableWrapper = document.createElement('div');
      tableWrapper.className = 'wwg-table-responsive';
      tableWrapper.appendChild(table);
      elements.guestList.appendChild(tableWrapper);

      // Render pagination controls
      const paginationWrap = document.createElement('div');
      paginationWrap.className = 'wwg-pagination';
      paginationWrap.style.cssText = 'display: flex; align-items: center; justify-content: space-between; margin-top: 16px; padding: 10px 0; border-top: 1px solid var(--gray-200); flex-wrap: wrap; gap: 10px;';
      
      const pageInfo = document.createElement('div');
      pageInfo.style.cssText = 'font-size: 13px; color: var(--gray-500);';
      pageInfo.textContent = `Menampilkan ${totalGuests ? start + 1 : 0}–${Math.min(start + limit, totalGuests)} dari ${totalGuests} tamu`;
      
      const controls = document.createElement('div');
      controls.style.cssText = 'display: flex; gap: 8px;';
      
      const btnPrev = document.createElement('button');
      btnPrev.type = 'button';
      btnPrev.className = 'wwg-btn wwg-btn-ghost';
      btnPrev.style.cssText = 'font-size: 12px; padding: 6px 12px; cursor: pointer;';
      btnPrev.textContent = '◀';
      btnPrev.disabled = state.guestPage === 1;
      btnPrev.addEventListener('click', () => {
        state.guestPage--;
        this.renderGuestRows();
      });
      
      const pageNum = document.createElement('span');
      pageNum.style.cssText = 'align-self: center; font-size: 13px; font-weight: 600; padding: 0 4px;';
      pageNum.textContent = `${state.guestPage} / ${totalPages}`;
      
      const btnNext = document.createElement('button');
      btnNext.type = 'button';
      btnNext.className = 'wwg-btn wwg-btn-ghost';
      btnNext.style.cssText = 'font-size: 12px; padding: 6px 12px; cursor: pointer;';
      btnNext.textContent = '▶';
      btnNext.disabled = state.guestPage === totalPages;
      btnNext.addEventListener('click', () => {
        state.guestPage++;
        this.renderGuestRows();
      });
      
      controls.appendChild(btnPrev);
      controls.appendChild(pageNum);
      controls.appendChild(btnNext);
      
      paginationWrap.appendChild(pageInfo);
      paginationWrap.appendChild(controls);
      
      elements.guestList.appendChild(paginationWrap);

      this.updateSelectAllCheckboxState();
    },

    filterGuestsList() {
      state.guestPage = 1;
      this.renderGuestRows();
    },

    generateMessageText(guest) {
      let tpl = state.currentInvitation.message_template || '';
      if (!tpl.trim()) {
        tpl = wwgConfig.templates.formal;
      }
      return tpl
        .replace(/\[nama\]/g, guest.name)
        .replace(/\[nama-pengantin\]/g, state.currentInvitation.couple_name)
        .replace(/\[link-undangan\]/g, guest.link);
    },

    updateFloatingBar() {
      const selectedCount = state.selectedGuestIds.length;
      if (selectedCount > 0) {
        elements.selectedCount.textContent = selectedCount;
        elements.floatingBar.style.display = 'block';
      } else {
        elements.floatingBar.style.display = 'none';
      }
    },

    updateSelectAllCheckboxState() {
      const selectAllCb = document.getElementById('cb-select-all-guests');
      if (!selectAllCb) return;
      const visibleRows = elements.guestList.querySelectorAll('.guest-row');
      let allChecked = true;
      let hasVisible = false;
      visibleRows.forEach(row => {
        if (row.style.display !== 'none') {
          hasVisible = true;
          const cb = row.querySelector('.cb-select-guest');
          if (cb && !cb.checked) {
            allChecked = false;
          }
        }
      });
      selectAllCb.checked = hasVisible && allChecked;
    },

    waPollInterval: null,

    startWAPolling() {
      this.stopWAPolling();
      this.checkWAStatus();
      this.waPollInterval = setInterval(() => {
        this.checkWAStatus();
      }, 5000);
    },

    stopWAPolling() {
      if (this.waPollInterval) {
        clearInterval(this.waPollInterval);
        this.waPollInterval = null;
      }
    },

    async checkWAStatus() {
      if (!state.currentInvitation) return;
      try {
        const res = await request('wwg_front_wa_get_status', { invitation_id: state.currentInvitation.id }, 'GET');
        this.updateWAStatusUI(res.status, res.phoneNumber);
        this.updateInlineWaUI(res.status, res.phoneNumber);

        if (res.status === 'qr_ready') {
          if (elements.modalWaQr.style.display === 'block') {
            await this.fetchAndShowQRCode();
          }
        } else if (res.status === 'connected') {
          if (elements.modalWaQr.style.display === 'block') {
            elements.modalWaQr.style.display = 'none';
            this.showToast('✅ WhatsApp berhasil terhubung!', 'ok');
            this.stopWAPolling();
            await this.loadGuests(state.currentInvitation.id);
          }
        } else if (res.status === 'connecting') {
          // Session sedang inisialisasi, tunggu sebentar lagi
          if (elements.modalWaQr && elements.modalWaQr.style.display === 'block') {
            elements.waQrStatus.textContent = 'Menginisialisasi sesi, harap tunggu...';
          }
        }
      } catch (err) {
        // Network error: session mungkin tidak tersedia, update UI ke disconnected
        this.updateInlineWaUI('disconnected', '');
        console.warn('checkWAStatus error:', err.message);
      }
    },

    updateWAStatusUI(status, phoneNumber) {
      if (!elements.waStatusDot || !elements.waStatusText) return;
      
      elements.btnWaConnect.style.display = 'none';
      elements.btnWaDisconnect.style.display = 'none';
      
      if (status === 'connected') {
        elements.waStatusDot.style.backgroundColor = 'var(--wa)';
        elements.waStatusText.innerHTML = `Terhubung (<strong>${phoneNumber}</strong>)`;
        elements.btnWaDisconnect.style.display = 'inline-block';
        state.waConnected = true;
      } else if (status === 'connecting') {
        elements.waStatusDot.style.backgroundColor = 'var(--accent)';
        elements.waStatusText.textContent = 'Menghubungkan...';
        state.waConnected = false;
      } else if (status === 'qr_ready') {
        elements.waStatusDot.style.backgroundColor = 'var(--accent)';
        elements.waStatusText.textContent = 'Scan QR Code';
        elements.btnWaConnect.style.display = 'inline-block';
        state.waConnected = false;
      } else {
        elements.waStatusDot.style.backgroundColor = 'var(--danger)';
        elements.waStatusText.textContent = 'Belum Terhubung';
        elements.btnWaConnect.style.display = 'inline-block';
        state.waConnected = false;
      }
    },

    async connectWA() {
      if (!state.currentInvitation) return;

      // Tampilkan modal QR segera (sebelum request API)
      elements.modalWaQr.style.display = 'block';
      elements.waQrLoading.style.display = 'block';
      elements.waQrImage.style.display = 'none';
      elements.waQrStatus.textContent = 'Menghubungkan ke server...';

      try {
        await request('wwg_front_wa_connect', { invitation_id: state.currentInvitation.id });
      } catch (err) {
        // Jika gagal (session sudah ada / network), tetap lanjut polling.
        // Chatery mungkin sudah punya session aktif yang siap scan QR.
        console.warn('wwg_wa_connect error (lanjut polling):', err.message);
        elements.waQrStatus.textContent = 'Mencoba menampilkan QR Code...';
      }

      // Selalu start polling setelah attempt connect
      this.startWAPolling();
    },

    async disconnectWA() {
      if (!state.currentInvitation) return;
      if (!confirm('Apakah Anda yakin ingin memutuskan koneksi WhatsApp?')) return;
      try {
        await request('wwg_front_wa_disconnect', { invitation_id: state.currentInvitation.id });
        this.stopWAPolling();
        state.waConnected = false;
        this.updateInlineWaUI('disconnected', '');
        this.updateWAStatusUI('disconnected', '');
        this.showToast('✅ Koneksi WhatsApp berhasil diputuskan.', 'ok');
      } catch (err) {
        this.showToast('❌ Gagal putuskan: ' + err.message, 'err');
      }
    },

    async fetchAndShowQRCode() {
      if (!state.currentInvitation) return;
      try {
        const res = await request('wwg_front_wa_get_qr', { invitation_id: state.currentInvitation.id }, 'GET');
        if (res && res.qrCode) {
          elements.waQrLoading.style.display = 'none';
          elements.waQrImage.src = res.qrCode;
          elements.waQrImage.style.display = 'block';
          elements.waQrStatus.textContent = 'Silakan scan QR Code di atas menggunakan WhatsApp Anda.';
        }
      } catch (err) {
        console.error('Failed to fetch QR Code:', err);
      }
    },

    async loadWAContacts() {
      if (!state.currentInvitation) return;
      elements.modalWaContacts.style.display = 'block';
      elements.waContactsContainer.innerHTML = '<div class="wwg-loading" style="padding: 40px 0;">⏳ Memuat kontak WhatsApp...</div>';
      elements.cbSelectAllContacts.checked = false;
      elements.waContactSearch.value = '';
      elements.btnWaImportSubmit.disabled = true;
      elements.importSelectedCount.textContent = '0';
      state.selectedContacts = [];
      
      try {
        const res = await request('wwg_front_wa_get_contacts', { invitation_id: state.currentInvitation.id }, 'GET');
        const contacts = (res && res.data && Array.isArray(res.data)) ? res.data : (Array.isArray(res) ? res : []);
        state.waContacts = contacts;
        this.renderWAContacts();
      } catch (err) {
        elements.waContactsContainer.innerHTML = `<div class="wwg-error-msg" style="padding: 20px; text-align: center;">Gagal memuat kontak: ${err.message}</div>`;
      }
    },

    renderWAContacts() {
      const search = elements.waContactSearch.value.trim().toLowerCase();
      const filtered = state.waContacts.filter(c => {
        const name = (c.name || '').toLowerCase();
        const id = (c.id || '').toLowerCase();
        return name.includes(search) || id.includes(search);
      });

      elements.visibleContactsCount.textContent = filtered.length;

      if (filtered.length === 0) {
        elements.waContactsContainer.innerHTML = '<div class="wwg-empty" style="padding: 20px; text-align: center;">Tidak ada kontak ditemukan.</div>';
        return;
      }

      elements.waContactsContainer.innerHTML = '';
      const list = document.createElement('div');
      list.style.display = 'flex';
      list.style.flexDirection = 'column';

      filtered.forEach(c => {
        const item = document.createElement('div');
        item.className = 'wa-contact-item';

        const name = c.name || c.id.split('@')[0];
        const phone = c.id.split('@')[0];
        const isChecked = state.selectedContacts.some(sc => sc.phone === phone) ? 'checked' : '';

        item.innerHTML = `
          <input type="checkbox" class="cb-wa-contact" data-name="${name}" data-phone="${phone}" ${isChecked}>
          <div class="wa-contact-info">
            <div class="wa-contact-name">${name}</div>
            <div class="wa-contact-phone">${phone}</div>
          </div>
        `;

        item.addEventListener('click', (e) => {
          if (e.target.tagName.toLowerCase() === 'input') return;
          const cb = item.querySelector('.cb-wa-contact');
          cb.checked = !cb.checked;
          cb.dispatchEvent(new Event('change'));
        });

        item.querySelector('.cb-wa-contact').addEventListener('change', (e) => {
          const contact = { name, phone };
          if (e.target.checked) {
            if (state.selectedContacts.length >= 100) {
              alert('Maksimal impor adalah 100 kontak sekaligus.');
              e.target.checked = false;
              return;
            }
            if (!state.selectedContacts.some(sc => sc.phone === phone)) {
              state.selectedContacts.push(contact);
            }
          } else {
            state.selectedContacts = state.selectedContacts.filter(sc => sc.phone !== phone);
          }
          this.updateImportSubmitState();
        });

        list.appendChild(item);
      });

      elements.waContactsContainer.appendChild(list);
      this.updateImportSubmitState();
      
      // Bind select all contacts
      const selectAllContactsCb = elements.cbSelectAllContacts;
      if (selectAllContactsCb) {
        selectAllContactsCb.replaceWith(selectAllContactsCb.cloneNode(true));
        const newSelectAllContactsCb = document.getElementById('cb-select-all-contacts');
        elements.cbSelectAllContacts = newSelectAllContactsCb;
        
        newSelectAllContactsCb.addEventListener('change', (e) => {
          const checkboxes = elements.waContactsContainer.querySelectorAll('.cb-wa-contact');
          if (e.target.checked) {
            checkboxes.forEach(cb => {
              const name = cb.getAttribute('data-name');
              const phone = cb.getAttribute('data-phone');
              if (state.selectedContacts.length < 100) {
                cb.checked = true;
                if (!state.selectedContacts.some(sc => sc.phone === phone)) {
                  state.selectedContacts.push({ name, phone });
                }
              } else {
                cb.checked = false;
              }
            });
            if (state.selectedContacts.length >= 100) {
              alert('Maksimal 100 kontak yang dapat dipilih sekaligus.');
            }
          } else {
            checkboxes.forEach(cb => {
              cb.checked = false;
              const phone = cb.getAttribute('data-phone');
              state.selectedContacts = state.selectedContacts.filter(sc => sc.phone !== phone);
            });
          }
          this.updateImportSubmitState();
        });
      }
    },

    updateImportSubmitState() {
      const count = state.selectedContacts.length;
      elements.importSelectedCount.textContent = count;
      elements.btnWaImportSubmit.disabled = count === 0;
      
      const checkboxes = elements.waContactsContainer.querySelectorAll('.cb-wa-contact');
      let allChecked = checkboxes.length > 0;
      checkboxes.forEach(cb => {
        if (!cb.checked) allChecked = false;
      });
      elements.cbSelectAllContacts.checked = allChecked;
    },

    async submitWAImport() {
      if (state.selectedContacts.length === 0) return;
      this.setBtnLoading(elements.btnWaImportSubmit, true, 'Mengimpor...');
      
      try {
        const res = await request('wwg_front_wa_import_contacts', {
          invitation_id: state.currentInvitation.id,
          contacts: JSON.stringify(state.selectedContacts)
        });
        
        alert(`Berhasil mengimpor ${res.added} tamu. (Skipped/Duplicate: ${res.skipped})`);
        elements.modalWaContacts.style.display = 'none';
        await this.loadGuests(state.currentInvitation.id);
      } catch (err) {
        alert('Gagal mengimpor kontak: ' + err.message);
      } finally {
        this.setBtnLoading(elements.btnWaImportSubmit, false, `Impor Terpilih (${state.selectedContacts.length})`);
      }
    },

    openBulkSendModal() {
      if (state.selectedGuestIds.length === 0) return;
      
      elements.modalBulkProgress.style.display = 'block';
      elements.bulkStartContainer.style.display = 'block';
      elements.bulkProgressContainer.style.display = 'none';
      elements.btnCloseBulkModal.style.display = 'block';
      elements.btnStopBulkSend.style.display = 'inline-block';
      elements.bulkSendTotalCount.textContent = state.selectedGuestIds.length;
      
      const firstGuest = state.guests.find(g => parseInt(g.id, 10) === state.selectedGuestIds[0]);
      if (firstGuest) {
        elements.bulkMessagePreview.textContent = this.generateMessageText(firstGuest);
      } else {
        elements.bulkMessagePreview.textContent = '-';
      }
    },
 
    cancelBulkSelection() {
      state.selectedGuestIds = [];
      const checkboxes = elements.guestList.querySelectorAll('.cb-select-guest');
      checkboxes.forEach(cb => cb.checked = false);
      const selectAllCb = document.getElementById('cb-select-all-guests');
      if (selectAllCb) selectAllCb.checked = false;
      this.updateFloatingBar();
    },
 
    updateBulkProgressCounters(current, total, success, failed) {
      elements.bulkProgressText.textContent = `Mengirim ${current} dari ${total}...`;
      const pct = Math.round((current / total) * 100);
      elements.bulkProgressPercent.textContent = `${pct}%`;
      elements.bulkProgressBar.style.width = `${pct}%`;
      elements.bulkCountSuccess.textContent = success;
      elements.bulkCountFailed.textContent = failed;
      elements.bulkCountRemaining.textContent = total - current;
    },
 
    async runBulkSend() {
      const ids = [...state.selectedGuestIds];
      const total = ids.length;
      let successCount = 0;
      let failedCount = 0;
      
      elements.bulkProgressText.textContent = `Mengirim 0 dari ${total}...`;
      elements.bulkProgressPercent.textContent = '0%';
      elements.bulkProgressBar.style.width = '0%';
      elements.bulkCountSuccess.textContent = '0';
      elements.bulkCountFailed.textContent = '0';
      elements.bulkCountRemaining.textContent = total;
      elements.bulkSendLog.innerHTML = '';
      
      const log = (msg) => {
        const time = new Date().toLocaleTimeString();
        elements.bulkSendLog.innerHTML += `[${time}] ${msg}\n`;
        elements.bulkSendLog.scrollTop = elements.bulkSendLog.scrollHeight;
      };
      
      log(`Memulai pengiriman massal ke ${total} tamu...`);
      
      for (let i = 0; i < total; i++) {
        if (!state.bulkIsRunning) {
          log('❌ Pengiriman dihentikan oleh pengguna.');
          break;
        }
        
        const guestId = ids[i];
        const guest = state.guests.find(g => parseInt(g.id, 10) === guestId);
        
        if (!guest) {
          failedCount++;
          log(`⚠️ Tamu ID ${guestId} tidak ditemukan.`);
          this.updateBulkProgressCounters(i + 1, total, successCount, failedCount);
          continue;
        }
        
        log(`Mengirim ke ${guest.name} (${guest.phone || 'tanpa nomor'})...`);
        
        if (!guest.phone) {
          failedCount++;
          log(`❌ Gagal: Tamu tidak memiliki nomor HP.`);
          this.updateBulkProgressCounters(i + 1, total, successCount, failedCount);
          continue;
        }

        if (!wwgConfig.isAdmin && state.dailySendCount >= state.dailySendLimit) {
          log('⚠️ Batas pengiriman harian (100 pesan) telah tercapai. Pengiriman dihentikan.');
          alert('Batas pengiriman harian (100 pesan) telah tercapai. Pengiriman dihentikan.');
          state.bulkIsRunning = false;
          break;
        }
        
        try {
          await request('wwg_front_wa_send_single', { guest_id: guestId });
          successCount++;
          log(`✅ Sukses mengirim ke ${guest.name}`);
          guest.is_sent = 1;
          if (!wwgConfig.isAdmin) {
            state.dailySendCount++;
            this.updateDailyLimitUI();
          }
        } catch (err) {
          failedCount++;
          log(`❌ Gagal mengirim ke ${guest.name}: ${err.message}`);
        }
        
        this.updateBulkProgressCounters(i + 1, total, successCount, failedCount);
        
        if (i < total - 1 && state.bulkIsRunning) {
          await new Promise(resolve => setTimeout(resolve, 2000));
        }
      }
      
      state.bulkIsRunning = false;
      log('--- Selesai ---');
      log(`Berhasil: ${successCount}, Gagal: ${failedCount}`);
      
      elements.btnCloseBulkModal.style.display = 'block';
      elements.btnStopBulkSend.style.display = 'none';
      
      state.selectedGuestIds = [];
      this.updateFloatingBar();
      this.renderGuestRows();
    },
 
    async bulkMarkSent() {
      if (state.selectedGuestIds.length === 0) return;
      if (!confirm(`Tandai ${state.selectedGuestIds.length} tamu terpilih sebagai Terkirim?`)) return;
      
      let success = 0;
      for (const guestId of state.selectedGuestIds) {
        try {
          await request('wwg_front_update_sent', {
            guest_id: guestId,
            status: 1
          });
          const guest = state.guests.find(g => parseInt(g.id, 10) === guestId);
          if (guest) guest.is_sent = 1;
          success++;
        } catch (err) {
          console.error(`Gagal menandai tamu ${guestId}:`, err);
        }
      }
      
      alert(`Berhasil menandai ${success} tamu sebagai Terkirim.`);
      state.selectedGuestIds = [];
      this.updateFloatingBar();
      this.renderGuestRows();
    },

    // ── HELPER: getCurrentInvitation ──────────────────────────────
    getCurrentInvitation() {
      return state.currentInvitation;
    },

    // ── DAILY LIMIT UI UPDATE ─────────────────────────────────────
    updateDailyLimitUI() {
      const elCount = document.getElementById('wwg-daily-count');
      const elLimit = document.getElementById('wwg-daily-limit');
      const elBar = document.getElementById('wwg-daily-progress-bar');
      const blastBtn = document.getElementById('wwg-inline-blast-btn');
      const bulkBtn = document.getElementById('btn-bulk-wa-send');

      const limitPanel = document.getElementById('wwg-inline-limit-panel');
      if (wwgConfig.isAdmin) {
        if (limitPanel) limitPanel.style.display = 'none';
        return;
      } else {
        if (limitPanel) limitPanel.style.display = 'block';
      }

      if (elCount) elCount.textContent = state.dailySendCount;
      if (elLimit) elLimit.textContent = state.dailySendLimit;
      if (elBar) {
        const pct = Math.min(100, Math.max(0, Math.round((state.dailySendCount / state.dailySendLimit) * 100)));
        elBar.style.width = pct + '%';
        if (pct >= 100) {
          elBar.style.backgroundColor = 'var(--danger)';
        } else if (pct >= 80) {
          elBar.style.backgroundColor = 'var(--accent)';
        } else {
          elBar.style.backgroundColor = '#a855f7';
        }
      }

      const isReached = state.dailySendCount >= state.dailySendLimit;
      if (blastBtn) {
        if (isReached) {
          blastBtn.disabled = true;
          blastBtn.style.opacity = '0.5';
          blastBtn.title = 'Batas pengiriman harian tercapai';
        } else if (!state.inlineBlastRunning && state.waConnected && state.inlineBlastCanBlast) {
          blastBtn.disabled = false;
          blastBtn.style.opacity = '1';
          blastBtn.title = '';
        }
      }

      if (bulkBtn) {
        if (isReached) {
          bulkBtn.disabled = true;
          bulkBtn.style.opacity = '0.5';
          bulkBtn.title = 'Batas pengiriman harian tercapai';
        } else {
          bulkBtn.disabled = false;
          bulkBtn.style.opacity = '1';
          bulkBtn.title = '';
        }
      }
    },

    // ── TOAST NOTIFICATION ────────────────────────────────────────
    showToast(msg, type = 'ok') {
      let el = document.getElementById('wwg-toast');
      if (!el) {
        el = document.createElement('div');
        el.id = 'wwg-toast';
        el.style.cssText = 'position:fixed;bottom:28px;left:50%;transform:translateX(-50%);padding:10px 20px;border-radius:10px;font-size:13px;font-weight:600;z-index:9999;pointer-events:none;transition:opacity .3s;opacity:0;max-width:320px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,.15);';
        document.body.appendChild(el);
      }
      const colors = { ok: '#166534,#f0fdf4', warn: '#92400e,#fffbeb', err: '#991b1b,#fef2f2' };
      const [color, bg] = (colors[type] || colors.ok).split(',');
      el.style.color = color;
      el.style.background = bg;
      el.style.border = `1px solid ${color}30`;
      el.textContent = msg;
      el.style.opacity = '1';
      clearTimeout(el._t);
      el._t = setTimeout(() => { el.style.opacity = '0'; }, 3000);
    },

    // ── BLAST RUNNING NOTIF (blokir manual) ───────────────────────
    showBlastRunningNotif() {
      let overlay = document.getElementById('wwg-blast-block-notif');
      if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'wwg-blast-block-notif';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;';
        overlay.innerHTML = `
          <div style="background:#fff;border-radius:16px;padding:32px 28px;max-width:340px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.25);">
            <div style="font-size:48px;margin-bottom:12px;">🚀</div>
            <h3 style="margin:0 0 8px;color:#1e293b;font-size:17px;">Blast Sedang Berjalan</h3>
            <p style="color:#64748b;font-size:13px;margin:0 0 20px;line-height:1.6;">
              Pengiriman otomatis massal sedang berlangsung.<br>
              <strong>Kirim manual tidak tersedia</strong> saat ini.<br>
              Tunggu blast selesai atau hentikan blast terlebih dahulu.
            </p>
            <button id="wwg-blast-block-ok" style="background:#1e3a8a;color:#fff;border:none;border-radius:8px;padding:10px 24px;font-size:14px;font-weight:700;cursor:pointer;">Mengerti</button>
          </div>
        `;
        document.body.appendChild(overlay);
        overlay.querySelector('#wwg-blast-block-ok').addEventListener('click', () => {
          overlay.style.display = 'none';
        });
      }
      overlay.style.display = 'flex';
    },

    // ── EDIT PHONE MODAL ──────────────────────────────────────────
    showEditMessageModal(guest) {
      let modal = document.getElementById('wwg-edit-message-modal');
      if (!modal) {
        modal = document.createElement('div');
        modal.id = 'wwg-edit-message-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;';
        modal.innerHTML = `
          <div style="background:#fff;border-radius:14px;padding:28px 24px;max-width:400px;width:92%;box-shadow:0 10px 40px rgba(0,0,0,.2);">
            <h3 style="margin:0 0 4px;font-size:16px;">✏️ Edit Ucapan</h3>
            <p style="color:#64748b;font-size:12px;margin:0 0 14px;" id="em-name"></p>
            <textarea id="em-input" class="wwg-input" rows="5" placeholder="Tulis ucapan tamu di sini..."
              style="width:100%;resize:vertical;font-size:13px;line-height:1.5;margin-bottom:14px;"></textarea>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
              <button id="em-cancel" class="wwg-btn wwg-btn-ghost" style="font-size:13px;padding:7px 14px;">Batal</button>
              <button id="em-save" class="wwg-btn wwg-btn-primary" style="font-size:13px;padding:7px 14px;">💾 Simpan</button>
            </div>
          </div>
        `;
        document.body.appendChild(modal);
        modal.querySelector('#em-cancel').addEventListener('click', () => { modal.style.display = 'none'; });
        modal.addEventListener('click', (e) => { if (e.target === modal) modal.style.display = 'none'; });
      }
      modal.querySelector('#em-name').textContent = guest.name;
      modal.querySelector('#em-input').value = guest.message || '';
      modal.style.display = 'flex';
      setTimeout(() => modal.querySelector('#em-input').focus(), 100);

      // Clone save button to remove old listeners
      const saveBtn = modal.querySelector('#em-save');
      const newSaveBtn = saveBtn.cloneNode(true);
      saveBtn.replaceWith(newSaveBtn);
      newSaveBtn.addEventListener('click', async () => {
        const msg = modal.querySelector('#em-input').value.trim();
        newSaveBtn.disabled = true;
        newSaveBtn.textContent = '⏳';
        try {
          await request('wwg_front_update_message', { guest_id: guest.id, message: msg });
          guest.message = msg;
          modal.style.display = 'none';
          this.showToast(`✅ Ucapan ${guest.name} disimpan`, 'ok');
          this.renderGuestRows();
        } catch (err) {
          this.showToast('❌ Gagal menyimpan: ' + err.message, 'err');
        } finally {
          newSaveBtn.disabled = false;
          newSaveBtn.textContent = '💾 Simpan';
        }
      });
    },

    showEditPhoneModal(guest) {
      let modal = document.getElementById('wwg-edit-phone-modal');
      if (!modal) {
        modal = document.createElement('div');
        modal.id = 'wwg-edit-phone-modal';
        modal.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;';
        modal.innerHTML = `
          <div style="background:#fff;border-radius:14px;padding:28px 24px;max-width:320px;width:90%;box-shadow:0 10px 40px rgba(0,0,0,.2);">
            <h3 style="margin:0 0 6px;font-size:16px;" id="ep-title">Edit No. HP</h3>
            <p style="color:#64748b;font-size:12px;margin:0 0 14px;" id="ep-name"></p>
            <input type="tel" id="ep-phone-input" class="wwg-input" placeholder="08xxx atau 628xxx" style="margin:0 0 14px;">
            <div style="display:flex;gap:8px;justify-content:flex-end;">
              <button id="ep-cancel" class="wwg-btn wwg-btn-ghost" style="font-size:13px;padding:7px 14px;">Batal</button>
              <button id="ep-save" class="wwg-btn wwg-btn-primary" style="font-size:13px;padding:7px 14px;">💾 Simpan</button>
            </div>
          </div>
        `;
        document.body.appendChild(modal);
        modal.querySelector('#ep-cancel').addEventListener('click', () => { modal.style.display = 'none'; });
      }
      modal.querySelector('#ep-name').textContent = guest.name;
      modal.querySelector('#ep-phone-input').value = guest.phone || '';
      modal.style.display = 'flex';

      // Unbind old save handler
      const saveBtn = modal.querySelector('#ep-save');
      const newSaveBtn = saveBtn.cloneNode(true);
      saveBtn.replaceWith(newSaveBtn);
      newSaveBtn.addEventListener('click', async () => {
        let phone = modal.querySelector('#ep-phone-input').value.trim();
        phone = phone.replace(/[^0-9]/g, '');
        if (phone.startsWith('08')) phone = '628' + phone.slice(2);
        newSaveBtn.disabled = true;
        newSaveBtn.textContent = '⏳';
        try {
          await request('wwg_update_guest_phone', { guest_id: guest.id, phone });
          guest.phone = phone;
          modal.style.display = 'none';
          this.showToast(`✅ Nomor HP ${guest.name} disimpan`, 'ok');
          this.renderGuestRows();
        } catch (err) {
          this.showToast('❌ Gagal menyimpan: ' + err.message, 'err');
        } finally {
          newSaveBtn.disabled = false;
          newSaveBtn.textContent = '💾 Simpan';
        }
      });
    },

    // ── INLINE WA PANEL ───────────────────────────────────────────
    loadInlineWaStatus() {
      if (!state.currentInvitation) return;
      request('wwg_front_wa_get_status', { invitation_id: state.currentInvitation.id }, 'GET')
        .then(res => { this.updateInlineWaUI(res.status, res.phoneNumber); })
        .catch(() => { this.updateInlineWaUI('disconnected', ''); });
    },

    updateInlineWaUI(status, phoneNumber) {
      const dot    = document.getElementById('wwg-inline-wa-dot');
      const text   = document.getElementById('wwg-inline-wa-status');
      const btnCon = document.getElementById('btn-inline-wa-connect');
      const btnDis = document.getElementById('btn-inline-wa-disconnect');
      const blastBtn = document.getElementById('wwg-inline-blast-btn');
      if (!dot) return;

      dot.className = 'wwg-inline-dot';
      if (btnCon) btnCon.style.display = 'none';
      if (btnDis) btnDis.style.display = 'none';

      if (status === 'connected') {
        dot.classList.add('wwg-dot--connected');
        if (text) text.innerHTML = `✅ Terhubung &mdash; <strong>${phoneNumber}</strong>`;
        if (btnDis) btnDis.style.display = 'inline-block';
        state.waConnected = true;
        if (blastBtn) blastBtn.disabled = state.inlineBlastRunning || !state.inlineBlastCanBlast || (!wwgConfig.isAdmin && state.dailySendCount >= state.dailySendLimit);
      } else if (status === 'connecting' || status === 'qr_ready') {
        dot.classList.add('wwg-dot--connecting');
        if (text) text.textContent = status === 'qr_ready' ? 'Scan QR Code...' : 'Menghubungkan...';
        if (btnCon) btnCon.style.display = 'inline-block';
        state.waConnected = false;
        if (blastBtn) blastBtn.disabled = true;
      } else {
        dot.classList.add('wwg-dot--disconnected');
        if (text) text.textContent = 'Belum Terhubung';
        if (btnCon) btnCon.style.display = 'inline-block';
        state.waConnected = false;
        if (blastBtn) blastBtn.disabled = true;
      }
      this.updateDailyLimitUI();
      // Also update old view-whatsapp UI
      this.updateWAStatusUI(status, phoneNumber);
    },

    connectInlineWa() {
      if (!state.currentInvitation) {
        this.showToast('⚠️ Pilih undangan terlebih dahulu.', 'warn');
        return;
      }
      this.connectWA();
    },

    async disconnectInlineWa() {
      await this.disconnectWA();
      this.loadInlineWaStatus();
    },

    // ── BLAST SETTINGS ────────────────────────────────────────────
    async loadBlastSettings() {
      const notif = document.getElementById('wwg-blast-status-notif');
      const title = document.getElementById('wwg-blast-status-title');
      const desc  = document.getElementById('wwg-blast-status-desc');
      const delayInput = document.getElementById('wwg-inline-delay');

      const setStatus = (state_cls, icon, t, d) => {
        if (!notif) return;
        notif.className = `wwg-blast-status-notif ${state_cls}`;
        notif.querySelector('.wwg-blast-status-icon').textContent = icon;
        if (title) title.textContent = t;
        if (desc)  desc.textContent  = d;
      };

      setStatus('wwg-blast-status--loading', '⏳', 'Memeriksa status...', '');

      try {
        const res = await request('wwg_get_blast_status', {}, 'GET');
        state.inlineBlastDelay = parseInt(res.delay, 10) || 5;
        if (delayInput) delayInput.value = state.inlineBlastDelay;

        const now       = Math.floor(Date.now() / 1000);
        const lastBlast = parseInt(res.last_blast, 10) || 0;
        const remaining = 86400 - (now - lastBlast);

        if (lastBlast > 0 && remaining > 0) {
          state.inlineBlastCanBlast = false;
          const h = Math.floor(remaining / 3600);
          const m = Math.floor((remaining % 3600) / 60);
          setStatus('wwg-blast-status--cooldown', '⏳',
            'Cooldown Aktif',
            `Blast berikutnya tersedia dalam ${h} jam ${m} menit.`
          );
          // Re-check setiap 1 menit
          setTimeout(() => this.loadBlastSettings(), 60000);
        } else {
          state.inlineBlastCanBlast = true;
          const msg = lastBlast > 0 ? 'Cooldown selesai, siap blast kembali.' : 'Tidak ada cooldown aktif.';
          setStatus('wwg-blast-status--ready', '✅', 'Siap untuk Blast', msg);
        }
      } catch (e) {
        // Jika endpoint belum ada, anggap siap blast
        state.inlineBlastCanBlast = true;
        setStatus('wwg-blast-status--ready', '✅', 'Siap untuk Blast', 'Gunakan tombol 📨 per tamu atau bulk select.');
        console.warn('loadBlastSettings:', e);
      }
    },

    async saveBlastDelay() {
      const input = document.getElementById('wwg-inline-delay');
      let val = parseInt(input ? input.value : 5, 10);
      if (isNaN(val) || val < 3) { val = 3; if (input) input.value = 3; }
      try {
        await request('wwg_save_blast_delay', { delay: val });
        state.inlineBlastDelay = val;
        this.showToast(`✅ Jeda disimpan: ${val} detik`, 'ok');
      } catch (err) {
        this.showToast('❌ Gagal simpan: ' + err.message, 'err');
      }
    },

    // ── INLINE BLAST LOOP ─────────────────────────────────────────
    async startInlineBlast() {
      if (!state.waConnected)       { this.showToast('⚠️ Hubungkan WA terlebih dahulu.', 'warn'); return; }
      if (!state.inlineBlastCanBlast) { this.showToast('⏳ Masih dalam cooldown 24 jam.', 'warn'); return; }
      if (state.inlineBlastRunning)  { this.showToast('🚀 Blast sudah berjalan.', 'warn'); return; }

      const unsentGuests = state.guests.filter(g => !g.is_sent && g.phone);
      if (unsentGuests.length === 0) {
        this.showToast('✅ Semua tamu sudah terkirim atau belum ada nomor HP.', 'ok');
        return;
      }

      if (!confirm(`🚀 Mulai blast ke ${unsentGuests.length} tamu yang belum terkirim?`)) return;

      state.inlineBlastRunning = true;
      state.inlineBlastPaused  = false;

      const progressDiv  = document.getElementById('wwg-inline-blast-progress');
      const progressBar  = document.getElementById('wwg-inline-progress-bar');
      const progressInfo = document.getElementById('wwg-inline-progress-info');
      const progressNext = document.getElementById('wwg-inline-progress-next');
      const blastBtn     = document.getElementById('wwg-inline-blast-btn');

      if (progressDiv) progressDiv.style.display = 'block';
      if (blastBtn)    { blastBtn.disabled = true; blastBtn.textContent = '🔄 Blast berjalan...'; }

      const total = unsentGuests.length;
      let success = 0, failed = 0;

      for (let i = 0; i < total; i++) {
        // Wait while paused
        while (state.inlineBlastPaused && state.inlineBlastRunning) {
          await new Promise(r => setTimeout(r, 500));
        }
        if (!state.inlineBlastRunning) break;

        if (!wwgConfig.isAdmin && state.dailySendCount >= state.dailySendLimit) {
          this.showToast('⚠️ Batas pengiriman harian telah tercapai. Blast dihentikan.', 'warn');
          alert('Batas pengiriman harian (100 pesan) telah tercapai. Blast dihentikan.');
          state.inlineBlastRunning = false;
          break;
        }

        const guest = unsentGuests[i];
        const pct = Math.round((i / total) * 100);
        if (progressBar)  progressBar.style.width = pct + '%';
        if (progressInfo) progressInfo.textContent = `${i + 1}/${total} — ${guest.name}`;

        try {
          await request('wwg_front_wa_send_single', { guest_id: guest.id });
          guest.is_sent = 1;
          success++;
          if (!wwgConfig.isAdmin) {
            state.dailySendCount++;
            this.updateDailyLimitUI();
          }
        } catch (err) {
          failed++;
          console.error('blast failed:', guest.name, err.message);
        }

        // Next guest preview
        if (i < total - 1 && progressNext) {
          progressNext.textContent = `Berikutnya: ${unsentGuests[i + 1].name}`;
        }

        // Delay sebelum tamu berikutnya
        if (i < total - 1 && state.inlineBlastRunning) {
          const delay = (state.inlineBlastDelay || 5) * 1000;
          await new Promise(r => setTimeout(r, delay));
        }
      }

      // Selesai
      state.inlineBlastRunning = false;
      if (progressBar)  progressBar.style.width = '100%';
      if (progressInfo) progressInfo.textContent = `Selesai! ✅ ${success} terkirim, ❌ ${failed} gagal`;
      if (progressNext) progressNext.textContent = '';
      if (blastBtn)     { blastBtn.textContent = '🚀 Blast Semua Tamu'; }

      // Catat blast di server (cooldown)
      try { await request('wwg_record_blast', { invitation_id: state.currentInvitation.id }); } catch (_) {}
      await this.loadBlastSettings();
      this.renderGuestRows();
      this.showToast(`✅ Blast selesai: ${success} terkirim, ${failed} gagal`, 'ok');
    },

    // ── BIND INLINE PANEL BUTTONS ─────────────────────────────────
    bindInlinePanel() {
      // Re-query elements every call (called again after navigating to guests)
      const btnConnect    = document.getElementById('btn-inline-wa-connect');
      const btnDisconnect = document.getElementById('btn-inline-wa-disconnect');
      const btnSaveDelay  = document.getElementById('wwg-inline-save-delay');

      // Clone to remove stale listeners
      if (btnConnect) {
        const fresh = btnConnect.cloneNode(true);
        btnConnect.replaceWith(fresh);
        fresh.addEventListener('click', () => this.connectInlineWa());
      }
      if (btnDisconnect) {
        const fresh = btnDisconnect.cloneNode(true);
        btnDisconnect.replaceWith(fresh);
        fresh.addEventListener('click', () => this.disconnectInlineWa());
      }
      if (btnSaveDelay) {
        const fresh = btnSaveDelay.cloneNode(true);
        btnSaveDelay.replaceWith(fresh);
        fresh.addEventListener('click', () => this.saveBlastDelay());
      }
    }
  };

  // Expose to window so onclick handlers in PHP templates work
  window.wwgApp = app;

  // Initialize App
  app.bindInlinePanel();
  app.init();
});
