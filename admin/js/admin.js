/**
 * Wedding WA Generator – Admin JavaScript
 *
 * Features:
 *  1. Auto-generate slug from couple name
 *  2. Template preset buttons
 *  3. Character counter for message textarea
 *  4. Guest search filter
 *  5. Generate WhatsApp messages
 *  6. Copy to clipboard (individual + all links)
 *  7. Open WhatsApp link
 *  8. Delete confirmation (modal)
 */

/* global wwgInvitation, wwgData */

(function ($) {
  'use strict';

  // ── Message Templates ──────────────────────────────────────────────
  const TEMPLATES = {
    formal: `Kepada Yth.\n[nama]\n\nDengan hormat,\n\nBersama ini kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam acara pernikahan kami:\n\n✨ [nama-pengantin] ✨\n\nInformasi lengkap mengenai acara dapat dilihat pada undangan digital kami:\n👇\n[link-undangan]\n\nMerupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.\n\nHormat kami,\n[nama-pengantin]`,

    muslim: `Assalamu'alaikum Wr. Wb. 🌿\n\nKepada Yth.\n[nama]\n\nDengan memohon Rahmat dan Ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk hadir merayakan pernikahan kami:\n\n💍 [nama-pengantin] 💍\n\nDetail acara dapat dilihat di undangan digital kami:\n👇\n[link-undangan]\n\nKehadiran dan doa restu Bapak/Ibu/Saudara/i merupakan kehormatan dan kebahagiaan yang sangat berarti bagi kami.\n\nWassalamu'alaikum Wr. Wb.\n[nama-pengantin]`,

    nasrani: `Salam Sejahtera 🙏\n\nKepada Yth.\n[nama]\n\nDengan penuh syukur kepada Tuhan Yang Maha Esa, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam perayaan pernikahan kami:\n\n💒 [nama-pengantin] 💒\n\nDetail acara dapat dilihat di:\n👇\n[link-undangan]\n\nKehadiran dan doa restu Bapak/Ibu/Saudara/i merupakan berkat yang luar biasa bagi kami.\n\nTuhan memberkati,\n[nama-pengantin]`,

    hindu: `Om Swastyastu 🙏\n\nKepada Yth.\n[nama]\n\nDengan memohon Asung Kerta Wara Nugraha Ida Sang Hyang Widhi Wasa, kami mengundang Bapak/Ibu/Saudara/i untuk hadir dalam upacara pernikahan kami:\n\n🌺 [nama-pengantin] 🌺\n\nInformasi lengkap dapat dilihat di:\n👇\n[link-undangan]\n\nKehadiran dan restu Bapak/Ibu/Saudara/i merupakan kebahagiaan yang sangat kami harapkan.\n\nOm Santih, Santih, Santih Om\n[nama-pengantin]`,
  };

  // ── Utility: Show toast notification ──────────────────────────────
  function showToast(message, duration) {
    duration = duration || 2500;
    var $toast = $('<div class="wwg-copy-feedback">').text(message);
    $('body').append($toast);
    setTimeout(function () {
      $toast.fadeOut(300, function () { $(this).remove(); });
    }, duration);
  }

  // ── Utility: Copy text to clipboard ───────────────────────────────
  function copyText(text, successMsg) {
    successMsg = successMsg || '✅ Tersalin ke clipboard!';
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function () {
        showToast(successMsg);
      });
    } else {
      // Fallback for non-HTTPS
      var $ta = $('<textarea>').val(text).css({ position: 'fixed', opacity: 0 });
      $('body').append($ta);
      $ta[0].select();
      document.execCommand('copy');
      $ta.remove();
      showToast(successMsg);
    }
  }

  // ── Utility: Process template variables ───────────────────────────
  function processTemplate(template, guestName, coupleName, link) {
    return template
      .replace(/\[nama\]/g, guestName)
      .replace(/\[nama-pengantin\]/g, coupleName)
      .replace(/\[link-undangan\]/g, link);
  }

  // ── Utility: Build WhatsApp URL ────────────────────────────────────
  function buildWhatsAppUrl(message) {
    return 'https://wa.me/?text=' + encodeURIComponent(message);
  }

  // ── 1. Slug Auto-generation ────────────────────────────────────────
  var $coupleInput = $('#wwg-couple-name');
  var $slugInput   = $('#wwg-slug');

  if ($coupleInput.length && $slugInput.length) {
    var slugManuallyEdited = $slugInput.val().length > 0;

    $coupleInput.on('input', function () {
      if (slugManuallyEdited) return;
      var slug = $(this).val()
        .toLowerCase()
        .replace(/[^a-z0-9\s&]/g, '')
        .replace(/\s*&\s*/g, '-')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
      $slugInput.val(slug);
    });

    $slugInput.on('input', function () {
      slugManuallyEdited = $(this).val().length > 0;
      // Sanitize while typing
      var val = $(this).val()
        .toLowerCase()
        .replace(/[^a-z0-9-]/g, '-')
        .replace(/-+/g, '-');
      if (val !== $(this).val()) $(this).val(val);
    });
  }

  // ── 2. Template Preset Buttons ─────────────────────────────────────
  var $templateArea = $('#wwg-message-template');

  $(document).on('click', '.wwg-preset-btn', function () {
    var preset = $(this).data('preset');
    if (!TEMPLATES[preset]) return;

    if ($templateArea.val().length > 0) {
      if (!confirm('Ganti template saat ini dengan preset "' + $(this).text().trim() + '"?')) return;
    }

    $templateArea.val(TEMPLATES[preset]).trigger('input');
    $('.wwg-preset-btn').removeClass('active');
    $(this).addClass('active');
  });

  // ── 3. Character Counter ───────────────────────────────────────────
  var $charCount    = $('#wwg-char-count');
  var $charCounter  = $('.wwg-char-counter');
  var WA_CHAR_LIMIT = 2000;

  if ($templateArea.length) {
    function updateCharCount() {
      var len = $templateArea.val().length;
      $charCount.text(len.toLocaleString('id-ID'));
      if (len > WA_CHAR_LIMIT) {
        $charCounter.addClass('wwg-over');
      } else {
        $charCounter.removeClass('wwg-over');
      }
    }
    $templateArea.on('input', updateCharCount);
    updateCharCount(); // init
  }

  // ── 4. Interactive Guest Status Toggle ──────────────────────────────
  $(document).on('click', '.wwg-status-badge', function () {
    var $badge = $(this);
    var guestId = $badge.data('guest-id');
    var currentStatus = parseInt($badge.data('status')) || 0;
    var newStatus = currentStatus === 1 ? 0 : 1;

    $badge.css('opacity', 0.5);

    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: {
        action: 'wwg_update_sent_status',
        guest_id: guestId,
        status: newStatus,
        nonce: wwgData.nonce
      },
      dataType: 'json',
      success: function (response) {
        $badge.css('opacity', 1);
        if (response.success) {
          $badge.data('status', newStatus);
          if (newStatus === 1) {
            $badge.removeClass('wwg-status-badge--unsent').addClass('wwg-status-badge--sent').text('✅ Terkirim');
            showToast('✅ Status tamu berhasil diubah menjadi Terkirim!');
          } else {
            $badge.removeClass('wwg-status-badge--sent').addClass('wwg-status-badge--unsent').text('⏳ Belum');
            showToast('ℹ️ Status tamu dikembalikan menjadi Belum Terkirim.');
          }
          // Sync with generator state if loaded
          if (window.wwgInvitation && window.wwgInvitation.guests) {
            var guest = window.wwgInvitation.guests.find(function (g) { return g.id == guestId; });
            if (guest) guest.is_sent = newStatus;
          }
        } else {
          alert('Gagal memperbarui status: ' + response.data);
        }
      },
      error: function () {
        $badge.css('opacity', 1);
        alert('Gagal memperbarui status akibat masalah jaringan.');
      }
    });
  });

  // ── 5. Generate WhatsApp Messages with Pagination & Filters ─────────
  var genState = {
    currentPage: 1,
    pageSize: 10,
    currentFilter: 'all',
    searchQuery: ''
  };

  $('#wwg-generate-btn').on('click', function () {
    if (typeof window.wwgInvitation === 'undefined') return;

    var inv = window.wwgInvitation;
    var template = inv.template;

    if (!template || template.trim() === '') {
      alert('⚠️ Template pesan belum diisi. Silakan edit undangan dan tambahkan template terlebih dahulu.');
      return;
    }

    var $btn = $(this);
    $btn.prop('disabled', true).text('⏳ Mengambil daftar tamu...');

    // If guests are not loaded yet, fetch via AJAX
    if (inv.guests === null) {
      $.ajax({
        url: wwgData.ajaxUrl,
        method: 'GET',
        data: {
          action: 'wwg_get_all_guests',
          invitation_id: inv.invitationId,
          nonce: wwgData.nonce
        },
        dataType: 'json',
        success: function (response) {
          if (response.success) {
            inv.guests = response.data.guests;
            inv.template = response.data.template;
            inv.coupleNameRaw = response.data.coupleName;
            inv.baseUrl = response.data.baseUrl;
            
            $btn.prop('disabled', false).text('⚡ Generate ' + inv.guests.length + ' Pesan WhatsApp');
            initGenerator();
          } else {
            alert('Gagal mengambil daftar tamu: ' + response.data);
            $btn.prop('disabled', false).text('⚡ Generate Pesan');
          }
        },
        error: function () {
          alert('Masalah koneksi jaringan saat mengambil daftar tamu.');
          $btn.prop('disabled', false).text('⚡ Generate Pesan');
        }
      });
    } else {
      $btn.prop('disabled', false).text('⚡ Generate ' + inv.guests.length + ' Pesan WhatsApp');
      initGenerator();
    }
  });

  function initGenerator() {
    var $list = $('#wwg-generated-messages');
    $list.removeAttr('hidden');
    
    // Reset state
    genState.currentPage = 1;
    genState.currentFilter = 'all';
    genState.searchQuery = '';
    
    $('#wwg-gen-search').val('');
    $('.wwg-gen-tab').removeClass('active');
    $('.wwg-gen-tab[data-filter="all"]').addClass('active');

    updateGeneratedList();

    // Scroll to generated list
    $('html, body').animate({ scrollTop: $list.offset().top - 60 }, 400);
  }

  function updateGeneratedList() {
    var inv = window.wwgInvitation;
    if (!inv || !inv.guests) return;

    var filtered = inv.guests.filter(function (guest) {
      // 1. Filter by status
      if (genState.currentFilter === 'sent' && guest.is_sent !== 1) return false;
      if (genState.currentFilter === 'unsent' && guest.is_sent === 1) return false;

      // 2. Filter by search query
      if (genState.searchQuery !== '') {
        var name = guest.name.toLowerCase();
        if (name.indexOf(genState.searchQuery) === -1) return false;
      }

      return true;
    });

    var totalItems = filtered.length;
    var totalPages = Math.ceil(totalItems / genState.pageSize) || 1;

    if (genState.currentPage > totalPages) {
      genState.currentPage = totalPages;
    }
    if (genState.currentPage < 1) {
      genState.currentPage = 1;
    }

    var startIndex = (genState.currentPage - 1) * genState.pageSize;
    var endIndex = Math.min(startIndex + genState.pageSize, totalItems);
    var pageItems = filtered.slice(startIndex, endIndex);

    var $container = $('#wwg-messages-container').empty();

    if (pageItems.length === 0) {
      $container.append('<div class="wwg-empty-state wwg-empty-state--sm"><p>Tidak ada pesan yang cocok dengan filter.</p></div>');
      $('#wwg-gen-pagination').empty();
      return;
    }

    $.each(pageItems, function (i, guest) {
      var message = processTemplate(inv.template, guest.name, inv.coupleNameRaw, guest.link);
      var $card = buildMessageCard(guest, message);
      $container.append($card);
    });

    renderGeneratorPagination(totalItems, totalPages, startIndex + 1, endIndex);
  }

  function renderGeneratorPagination(totalItems, totalPages, startNum, endNum) {
    var $pag = $('#wwg-gen-pagination').empty();

    // Page Info
    var $info = $('<span class="wwg-gen-pag-info">')
      .text('Menampilkan ' + startNum + '-' + endNum + ' dari ' + totalItems + ' pesan');
    $pag.append($info);

    var $btnContainer = $('<div class="wwg-gen-pag-buttons">').css({ display: 'flex', gap: '4px' });

    // Prev Button
    var $prevBtn = $('<button type="button" class="wwg-gen-pag-btn">')
      .text('«')
      .prop('disabled', genState.currentPage === 1)
      .on('click', function () {
        if (genState.currentPage > 1) {
          genState.currentPage--;
          updateGeneratedList();
        }
      });
    $btnContainer.append($prevBtn);

    // Number Buttons (limited window)
    var startPage = Math.max(1, genState.currentPage - 2);
    var endPage = Math.min(totalPages, startPage + 4);
    if (endPage - startPage < 4) {
      startPage = Math.max(1, endPage - 4);
    }

    for (var p = startPage; p <= endPage; p++) {
      if (p < 1) continue;
      (function (pageNumber) {
        var $btn = $('<button type="button" class="wwg-gen-pag-btn">')
          .text(pageNumber)
          .toggleClass('active', pageNumber === genState.currentPage)
          .on('click', function () {
            genState.currentPage = pageNumber;
            updateGeneratedList();
          });
        $btnContainer.append($btn);
      })(p);
    }

    // Next Button
    var $nextBtn = $('<button type="button" class="wwg-gen-pag-btn">')
      .text('»')
      .prop('disabled', genState.currentPage === totalPages)
      .on('click', function () {
        if (genState.currentPage < totalPages) {
          genState.currentPage++;
          updateGeneratedList();
        }
      });
    $btnContainer.append($nextBtn);
    $pag.append($btnContainer);
  }

  function buildMessageCard(guest, message) {
    var waUrl = buildWhatsAppUrl(message);
    var isSent = guest.is_sent === 1;

    var $card = $('<div class="wwg-message-item">')
      .addClass(isSent ? 'wwg-message-item--sent' : 'wwg-message-item--unsent')
      .attr('data-id', guest.id);

    var $header = $('<div class="wwg-message-item__header">');
    
    var $nameWrap = $('<div class="wwg-message-item__name-wrap">').css({ display: 'flex', 'align-items': 'center' });
    
    var $badge = $('<span class="wwg-message-badge">')
      .addClass(isSent ? 'wwg-message-badge--sent' : 'wwg-message-badge--unsent')
      .text(isSent ? 'Terkirim' : 'Belum Kirim');
      
    $nameWrap.append(
      $badge,
      $('<span class="wwg-message-item__name">').text('👤 ' + guest.name)
    );
    
    $header.append($nameWrap);

    var $actions = $('<div class="wwg-message-item__actions">');

    var $copyBtn = $('<button type="button" class="wwg-btn wwg-btn--secondary wwg-btn--xs">')
      .text('📋 Salin')
      .on('click', function () {
        copyText(message, '✅ Pesan untuk ' + guest.name + ' tersalin!');
      });

    var $copyLinkBtn = $('<button type="button" class="wwg-btn wwg-btn--secondary wwg-btn--xs">')
      .text('🔗 Link')
      .on('click', function () {
        copyText(guest.link, '✅ Link untuk ' + guest.name + ' tersalin!');
      });

    var $waBtn = $('<a class="wwg-btn wwg-btn--success wwg-btn--xs wwg-open-wa-btn">')
      .attr({ href: waUrl, target: '_blank', rel: 'noopener' })
      .text('💬 Buka WA')
      .on('click', function () {
        markGuestAsSent(guest.id);
      });

    $actions.append($copyBtn, $copyLinkBtn, $waBtn);
    $header.append($actions);

    var $body = $('<div class="wwg-message-item__body">').text(message);

    $card.append($header, $body);
    return $card;
  }

  function markGuestAsSent(guestId) {
    if (typeof window.wwgInvitation === 'undefined' || !window.wwgInvitation.guests) return;
    
    var guest = window.wwgInvitation.guests.find(function (g) { return g.id == guestId; });
    if (guest && guest.is_sent !== 1) {
      guest.is_sent = 1;
      
      // Update in DOM immediately (message card styling)
      var $card = $('.wwg-message-item[data-id="' + guestId + '"]');
      if ($card.length) {
        $card.removeClass('wwg-message-item--unsent').addClass('wwg-message-item--sent');
        $card.find('.wwg-message-badge')
          .removeClass('wwg-message-badge--unsent')
          .addClass('wwg-message-badge--sent')
          .text('Terkirim');
      }

      // Update in guest table if visible
      var $tableBadge = $('.wwg-status-badge[data-guest-id="' + guestId + '"]');
      if ($tableBadge.length) {
        $tableBadge.data('status', 1)
          .removeClass('wwg-status-badge--unsent')
          .addClass('wwg-status-badge--sent')
          .text('✅ Terkirim');
      }

      // Send AJAX update
      $.ajax({
        url: wwgData.ajaxUrl,
        method: 'POST',
        data: {
          action: 'wwg_update_sent_status',
          guest_id: guestId,
          status: 1,
          nonce: wwgData.nonce
        },
        dataType: 'json'
      });
    }
  }

  // ── 5.1 Generator Search Input ──────────────────────────────────────
  $(document).on('input', '#wwg-gen-search', function () {
    genState.searchQuery = $(this).val().toLowerCase().trim();
    genState.currentPage = 1;
    updateGeneratedList();
  });

  // ── 5.2 Generator Filter Tabs ───────────────────────────────────────
  $(document).on('click', '.wwg-gen-tab', function () {
    $('.wwg-gen-tab').removeClass('active');
    $(this).addClass('active');

    genState.currentFilter = $(this).data('filter');
    genState.currentPage = 1;
    updateGeneratedList();
  });

  // ── 6. Copy All Links ──────────────────────────────────────────────
  $('#wwg-copy-all').on('click', function () {
    if (typeof window.wwgInvitation === 'undefined' || !window.wwgInvitation.guests) {
      alert('Silakan generate pesan terlebih dahulu.');
      return;
    }
    var lines = window.wwgInvitation.guests.map(function (g) {
      return g.name + ': ' + g.link;
    });
    copyText(lines.join('\n'), '✅ ' + lines.length + ' link tersalin ke clipboard!');
  });

  // ── 7. Copy individual link (table row) ───────────────────────────
  $(document).on('click', '.wwg-copy-link', function () {
    var text = $(this).data('copy');
    copyText(text, '✅ Link tersalin!');
  });

  // Clear Guest Message / Wishes Only
  $(document).on('click', '.wwg-clear-message', function () {
    var $btn = $(this);
    var guestId = $btn.data('guest-id');

    if (!confirm('Hapus ucapan untuk tamu ini?')) return;

    $btn.prop('disabled', true).css('opacity', 0.5);

    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: {
        action: 'wwg_clear_guest_message',
        guest_id: guestId,
        nonce: wwgData.nonce
      },
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          showToast('✅ Ucapan tamu berhasil dihapus!');
          // Update DOM
          var $td = $btn.closest('td');
          $td.html('<span class="wwg-text-muted">-</span>');
          
          // Sync with generator state if loaded
          if (window.wwgInvitation && window.wwgInvitation.guests) {
            var guest = window.wwgInvitation.guests.find(function (g) { return g.id == guestId; });
            if (guest) guest.message = '';
          }
        } else {
          $btn.prop('disabled', false).css('opacity', 1);
          alert('Gagal menghapus ucapan: ' + response.data);
        }
      },
      error: function () {
        $btn.prop('disabled', false).css('opacity', 1);
        alert('Gagal menghapus ucapan akibat masalah jaringan.');
      }
    });
  });

  // ── 8. Delete Guest Confirm ────────────────────────────────────────
  $(document).on('click', '.wwg-confirm-delete', function (e) {
    var msg = $(this).data('confirm') || 'Hapus item ini?';
    if (!confirm(msg)) {
      e.preventDefault();
      return false;
    }
  });

  // ── 9. Delete Invitation Modal ─────────────────────────────────────
  var $modal   = $('#wwg-modal-delete');
  var $btnDel  = null;

  $(document).on('click', '.wwg-btn--delete', function () {
    $btnDel = $(this);
    var href = $btnDel.data('href');
    var name = $btnDel.data('name');
    $('#wwg-modal-name').text(name);
    $('#wwg-modal-confirm').attr('href', href);
    $modal.removeAttr('hidden');
  });

  $('#wwg-modal-cancel, .wwg-modal__backdrop').on('click', function () {
    $modal.attr('hidden', true);
  });

  // Close modal on Escape
  $(document).on('keydown', function (e) {
    if (e.key === 'Escape') $modal.attr('hidden', true);
  });

  // RSVP Status filter in Admin view
  $(document).on('change', '#wwg-admin-filter-rsvp', function () {
    var val = $(this).val();
    var rows = $('#wwg-guest-table tbody tr');

    rows.each(function () {
      var $row = $(this);
      var text = $row.find('.wwg-td-rsvp').text().toLowerCase();
      var matches = true;

      if (val === 'belum') {
        matches = text.includes('belum');
      } else if (val === 'hadir') {
        matches = text.includes('hadir') || text.includes('yes');
      } else if (val === 'tidak_hadir') {
        matches = text.includes('tidak') || text.includes('absen') || text.includes('no');
      } else if (val === 'ragu_ragu') {
        matches = text.includes('ragu') || text.includes('maybe');
      }

      if (matches) {
        $row.show();
      } else {
        $row.hide();
      }
    });
  });

  // ── 9. Chatery API Panel ──────────────────────────────────────────

  // Test Koneksi API
  $(document).on('click', '#wwg-test-api-btn', function () {
    var $btn = $(this).prop('disabled', true).text('⏳ Testing...');
    var $result = $('#wwg-api-test-result');
    $result.html('');

    // If unconfigured, use values from input
    var apiUrl = $('#wwg-api-url-input').val();
    var apiKey  = $('#wwg-api-key-input').val();

    if (apiUrl) {
      // Save first then test (inline form)
      $.ajax({
        url: wwgData.ajaxUrl,
        method: 'POST',
        data: { action: 'wwg_save_api_inline', api_url: apiUrl, api_key: apiKey, nonce: wwgData.nonce },
        dataType: 'json',
        complete: function () { doTestApi($btn, $result); }
      });
    } else {
      doTestApi($btn, $result);
    }
  });

  function doTestApi($btn, $result) {
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_wa_test_connection', nonce: wwgData.nonce },
      dataType: 'json',
      success: function (r) {
        if (r.success) {
          $result.html('<span class="wwg-api-test-ok">✅ ' + r.data.message + '</span>');
        } else {
          $result.html('<span class="wwg-api-test-err">❌ ' + (r.data || 'Error') + '</span>');
        }
      },
      error: function () {
        $result.html('<span class="wwg-api-test-err">❌ Tidak bisa menjangkau server.</span>');
      },
      complete: function () {
        $btn.prop('disabled', false).text($btn.data('orig') || '🟡 Test Koneksi');
      }
    });
  }

  // Save API inline (belum terkonfigurasi)
  $('#wwg-save-api-btn').on('click', function () {
    var $btn   = $(this).prop('disabled', true).text('⏳');
    var apiUrl = $('#wwg-api-url-input').val().trim();
    var apiKey = $('#wwg-api-key-input').val().trim();
    if (!apiUrl) { showToast('⚠️ Masukkan API URL terlebih dahulu.', 3000); $btn.prop('disabled', false).text('💾 Simpan API'); return; }
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_save_api_inline', api_url: apiUrl, api_key: apiKey, nonce: wwgData.nonce },
      dataType: 'json',
      success: function (r) {
        if (r.success) {
          showToast('✅ API disimpan! Silakan test koneksi.', 3000);
          // Update status display
          $('#wwg-api-status').html(
            '<span class="wwg-api-dot wwg-api-dot--ok"></span>' +
            '<span>✅ API dikonfigurasi: <code>' + apiUrl + '</code></span>'
          );
          // Update global config
          if (window.wwgApiCfg) { window.wwgApiCfg.apiUrl = apiUrl; window.wwgApiCfg.apiConfigured = true; }
        } else {
          showToast('❌ Gagal simpan: ' + (r.data || 'Error'), 3000);
        }
      },
      complete: function () { $btn.prop('disabled', false).text('💾 Simpan API'); }
    });
  });

  // ── 10. WA Session Management ─────────────────────────────────────
  var waSession = {
    connected:   false,
    status:      'disconnected',
    phoneNumber: '',
    name:        '',
    qrTimer:     null,
    qrPolling:   null
  };

  function getInvitationId() {
    return window.wwgInvitation ? window.wwgInvitation.invitationId : 0;
  }

  function loadWaStatus() {
    if ( ! $('#wwg-wa-session-panel').length ) return;
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'GET',
      data: { action: 'wwg_wa_status', invitation_id: getInvitationId(), nonce: wwgData.nonce },
      dataType: 'json',
      success: function (r) {
        if (r.success) updateWaSessionUI(r.data);
      }
    });
  }

  function updateWaSessionUI(data) {
    waSession.connected   = data.connected;
    waSession.status      = data.status;
    waSession.phoneNumber = data.phoneNumber || '';
    waSession.name        = data.name || '';

    var $dot  = $('#wwg-wa-dot');
    var $text = $('#wwg-wa-status-text');
    var $conn = $('#wwg-wa-connect-btn');
    var $disc = $('#wwg-wa-disconnect-btn');
    var $blast = $('#wwg-blast-auto-btn');

    $dot.removeClass('wwg-wa-dot--connected wwg-wa-dot--connecting wwg-wa-dot--disconnected');

    if (data.connected) {
      $dot.addClass('wwg-wa-dot--connected');
      $text.html('✅ Terhubung: <strong>' + data.phoneNumber + '</strong>' + (data.name ? ' (' + data.name + ')' : ''));
      $conn.hide();
      $disc.removeAttr('hidden').show();
      $blast.prop('disabled', !blastState.canBlast);

      // Close QR modal if open
      $('#wwg-qr-modal').attr('hidden', true);
      stopQrPolling();

    } else if (data.status === 'connecting' || data.status === 'qr_ready') {
      $dot.addClass('wwg-wa-dot--connecting');
      $text.text('📲 Menunggu scan QR Code...');
      $conn.prop('disabled', true).text('⏳ Menghubungkan...');
      $disc.hide();
      $blast.prop('disabled', true);

      // Show QR code
      if (data.qrCode) {
        $('#wwg-qr-spinner').hide();
        $('#wwg-qr-image').attr('src', data.qrCode).removeAttr('hidden');
        $('#wwg-qr-modal').removeAttr('hidden');
      }
      startQrPolling();

    } else {
      $dot.addClass('wwg-wa-dot--disconnected');
      $text.text('⚫ Belum terhubung — klik Hubungkan WA');
      $conn.prop('disabled', false).text('🔌 Hubungkan WA').show();
      $disc.hide();
      $blast.prop('disabled', true);
      stopQrPolling();
    }
  }

  function startQrPolling() {
    if (waSession.qrPolling) return;
    waSession.qrPolling = setInterval(function () {
      loadWaStatus();
    }, 5000);
  }

  function stopQrPolling() {
    if (waSession.qrPolling) {
      clearInterval(waSession.qrPolling);
      waSession.qrPolling = null;
    }
  }

  // Connect WA button
  $('#wwg-wa-connect-btn').on('click', function () {
    var $btn = $(this).prop('disabled', true).text('⏳ Menghubungkan...');
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_wa_connect', invitation_id: getInvitationId(), nonce: wwgData.nonce },
      dataType: 'json',
      success: function (r) {
        if (r.success) {
          // Show QR spinner immediately
          $('#wwg-qr-spinner').show();
          $('#wwg-qr-image').attr('hidden', true);
          $('#wwg-qr-modal').removeAttr('hidden');
          // Poll for QR
          setTimeout(loadWaStatus, 2000);
          startQrPolling();
        } else {
          $btn.prop('disabled', false).text('🔌 Hubungkan WA');
          showToast('❌ Gagal terhubung: ' + (r.data || 'Error'), 4000);
        }
      },
      error: function () {
        $btn.prop('disabled', false).text('🔌 Hubungkan WA');
        showToast('❌ Gagal koneksi ke server.', 4000);
      }
    });
  });

  // Disconnect WA button
  $('#wwg-wa-disconnect-btn').on('click', function () {
    if (!confirm('Putuskan sesi WhatsApp untuk undangan ini?')) return;
    var $btn = $(this).prop('disabled', true);
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_wa_disconnect', invitation_id: getInvitationId(), nonce: wwgData.nonce },
      dataType: 'json',
      complete: function () {
        $btn.prop('disabled', false);
        waSession.connected = false;
        updateWaSessionUI({ connected: false, status: 'disconnected', phoneNumber: '', name: '', qrCode: null });
        showToast('✅ Sesi WA diputuskan.');
      }
    });
  });

  // QR Modal close
  $('#wwg-qr-close-btn, #wwg-qr-close').on('click', function () {
    $('#wwg-qr-modal').attr('hidden', true);
    stopQrPolling();
    // Reset connect button
    $('#wwg-wa-connect-btn').prop('disabled', false).text('🔌 Hubungkan WA').show();
  });

  // Init WA status on page load
  if ($('#wwg-wa-session-panel').length) {
    loadWaStatus();
  }

  // ── 11. Per-Guest API Send (Chatery) ──────────────────────────────

  // Show inline phone input popup
  function showPhonePopup($triggerBtn, guestId, guestName) {
    $('.wwg-phone-popup').remove();
    var currentPhone = $triggerBtn.data('phone') || '';

    var $popup = $('<div class="wwg-phone-popup">').html(
      '<div class="wwg-phone-popup__label">No. HP <strong>' + guestName + '</strong>:</div>' +
      '<div class="wwg-phone-popup__row">' +
        '<input type="tel" class="wwg-phone-popup__input" id="wwg-phone-input-' + guestId + '" ' +
               'placeholder="08123456789" value="' + currentPhone + '" autocomplete="off">' +
        '<button type="button" class="wwg-btn wwg-btn--success wwg-btn--xs wwg-phone-save" ' +
                'data-guest-id="' + guestId + '">Simpan & Kirim</button>' +
        '<button type="button" class="wwg-btn wwg-btn--ghost wwg-btn--xs wwg-phone-cancel">Batal</button>' +
      '</div>'
    );

    $triggerBtn.closest('td').append($popup);
    $('#wwg-phone-input-' + guestId).focus();
  }

  // Edit phone button (✏️ in table)
  $(document).on('click', '.wwg-edit-phone', function () {
    var $btn = $(this);
    var guestId   = $btn.data('guest-id');
    var guestName = $btn.closest('tr').find('.wwg-td-name strong').text();
    showPhonePopup($btn, guestId, guestName);
  });

  // Save phone from popup
  $(document).on('click', '.wwg-phone-save', function () {
    var $btn = $(this);
    var guestId = $btn.data('guest-id');
    var phone   = $btn.closest('.wwg-phone-popup').find('input').val().trim();
    if (!phone) { showToast('⚠️ Nomor HP tidak boleh kosong.', 3000); return; }

    $btn.prop('disabled', true).text('⏳');
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_update_guest_phone', guest_id: guestId, phone: phone, nonce: wwgData.nonce },
      dataType: 'json',
      success: function (r) {
        if (r.success) {
          var $row  = $btn.closest('tr');
          var $cell = $row.find('.wwg-td-phone');
          $cell.find('.wwg-phone-display').html(phone);
          $cell.find('.wwg-edit-phone').data('phone', phone);

          // Update API button phone data
          $row.find('.wwg-btn--wa-api').data('phone', phone);

          // Close popup and trigger send
          var $popup = $btn.closest('.wwg-phone-popup');
          var $apiBtn = $popup.closest('td').find('.wwg-btn--wa-api');
          $popup.remove();

          // If API btn exists, trigger send automatically
          if ($apiBtn.length) $apiBtn.trigger('click');
        }
      },
      error: function () {
        $btn.prop('disabled', false).text('Simpan & Kirim');
        showToast('❌ Gagal menyimpan nomor.', 3000);
      }
    });
  });

  // Cancel phone popup
  $(document).on('click', '.wwg-phone-cancel', function () {
    $(this).closest('.wwg-phone-popup').remove();
  });

  // ── Per-guest API send button (📨) ───────────────────────────────
  $(document).on('click', '.wwg-btn--wa-api', function () {
    var $btn      = $(this);
    var guestId   = $btn.data('guest-id');
    var phone     = $btn.data('phone') || '';
    var guestName = $btn.data('guest-name');
    var link      = $btn.data('link');

    // Check WA connected
    if (!waSession.connected) {
      showToast('⚠️ WA belum terhubung. Klik "🔌 Hubungkan WA" terlebih dahulu.', 4000);
      return;
    }

    // Check phone
    if (!phone) {
      showPhonePopup($btn, guestId, guestName);
      return;
    }

    var inv = window.wwgInvitation;
    if (!inv || !inv.template) {
      showToast('⚠️ Template pesan belum diisi. Edit undangan terlebih dahulu.', 4000);
      return;
    }

    var message = processTemplate(inv.template, guestName, inv.coupleNameRaw, link);
    $btn.prop('disabled', true).text('⏳');

    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: {
        action:        'wwg_wa_send_single',
        invitation_id: inv.invitationId,
        guest_id:      guestId,
        message:       message,
        phone:         phone,
        nonce:         wwgData.nonce
      },
      dataType: 'json',
      success: function (r) {
        if (r.success) {
          $btn.text('✅').addClass('wwg-btn--wa-api--sent');
          markGuestAsSent(guestId);
          showToast('✅ Pesan terkirim ke ' + guestName + '!');
          setTimeout(function () {
            $btn.text('📨').prop('disabled', false).removeClass('wwg-btn--wa-api--sent');
          }, 3000);
        } else {
          $btn.prop('disabled', false).text('📨');
          showToast('❌ Gagal kirim ke ' + guestName + ': ' + (r.data || 'Error'), 5000);
        }
      },
      error: function () {
        $btn.prop('disabled', false).text('📨');
        showToast('❌ Gagal koneksi ke server.', 4000);
      }
    });
  });

  // ── 12. Blast WA Settings & Auto-Blast (via Chatery API) ─────────
  var blastState = {
    delay:     5,
    canBlast:  true,
    remaining: 0,
    running:   false,
    paused:    false,
    stopped:   false,
    index:     0,
    queue:     [],
    timer:     null,
    countdownTimer: null
  };

  // ── Helper: format seconds to human-readable ──────────────────────
  function formatSeconds(sec) {
    sec = Math.max(0, Math.floor(sec));
    var h = Math.floor(sec / 3600);
    var m = Math.floor((sec % 3600) / 60);
    var s = sec % 60;
    if (h > 0) return h + ' jam ' + m + ' mnt';
    if (m > 0) return m + ' mnt ' + s + ' dtk';
    return s + ' dtk';
  }

  // ── Load blast status on page load ───────────────────────────────
  function loadBlastStatus() {
    if (!$('#wwg-blast-settings-panel').length) return;

    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'GET',
      data: { action: 'wwg_get_blast_status', nonce: wwgData.nonce },
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          var d = response.data;
          blastState.delay    = d.delay;
          blastState.canBlast = d.can_blast;
          blastState.remaining = d.remaining;

          $('#wwg-blast-delay').val(d.delay);
          updateCooldownUI(d);
        }
      }
    });
  }

  // ── Update cooldown UI element ────────────────────────────────────
  function updateCooldownUI(data) {
    var $dot  = $('.wwg-blast-cooldown__dot');
    var $text = $('#wwg-cooldown-text');
    var $btn  = $('#wwg-blast-auto-btn');

    $dot.removeClass('wwg-blast-cooldown__dot--loading wwg-blast-cooldown__dot--ready wwg-blast-cooldown__dot--wait');

    if (data.can_blast) {
      $dot.addClass('wwg-blast-cooldown__dot--ready');
      $text.text('✅ Siap blast — tidak ada cooldown aktif');
      $btn.prop('disabled', false).removeClass('wwg-btn--blast--disabled');
    } else {
      $dot.addClass('wwg-blast-cooldown__dot--wait');
      var remaining = blastState.remaining;
      $text.html('⏳ Cooldown aktif — blast lagi dalam <strong>' + formatSeconds(remaining) + '</strong>');
      $btn.prop('disabled', true).addClass('wwg-btn--blast--disabled');
      startCooldownCountdown();
    }
  }

  // ── Live countdown timer ──────────────────────────────────────────
  function startCooldownCountdown() {
    if (blastState.countdownTimer) clearInterval(blastState.countdownTimer);
    blastState.countdownTimer = setInterval(function () {
      blastState.remaining = Math.max(0, blastState.remaining - 1);
      var $text = $('#wwg-cooldown-text');
      var $dot  = $('.wwg-blast-cooldown__dot');
      var $btn  = $('#wwg-blast-auto-btn');

      if (blastState.remaining <= 0) {
        clearInterval(blastState.countdownTimer);
        blastState.canBlast = true;
        $dot.removeClass('wwg-blast-cooldown__dot--wait').addClass('wwg-blast-cooldown__dot--ready');
        $text.text('✅ Siap blast — cooldown selesai!');
        $btn.prop('disabled', false).removeClass('wwg-btn--blast--disabled');
        showToast('🎉 Cooldown selesai! Anda bisa blast lagi sekarang.', 4000);
      } else {
        $text.html('⏳ Cooldown aktif — blast lagi dalam <strong>' + formatSeconds(blastState.remaining) + '</strong>');
      }
    }, 1000);
  }

  // ── Save delay setting ────────────────────────────────────────────
  $('#wwg-save-blast-delay').on('click', function () {
    var delay = parseInt($('#wwg-blast-delay').val(), 10);
    if (isNaN(delay) || delay < 3) {
      delay = 3;
      $('#wwg-blast-delay').val(3);
    }
    var $btn = $(this).prop('disabled', true).text('⏳...');

    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_save_blast_settings', delay: delay, nonce: wwgData.nonce },
      dataType: 'json',
      success: function (response) {
        $btn.prop('disabled', false).text('💾 Simpan');
        if (response.success) {
          blastState.delay = response.data.delay;
          $('#wwg-blast-delay').val(response.data.delay);
          showToast('✅ Jeda blast disimpan: ' + response.data.delay + ' detik');
        }
      },
      error: function () {
        $btn.prop('disabled', false).text('💾 Simpan');
        showToast('❌ Gagal menyimpan pengaturan.', 3000);
      }
    });
  });

  // ── Start Auto-Blast ──────────────────────────────────────────────
  $('#wwg-blast-auto-btn').on('click', function () {
    if (!blastState.canBlast) {
      showToast('⏳ Masih cooldown. Tunggu ' + formatSeconds(blastState.remaining) + ' lagi.', 4000);
      return;
    }
    if (typeof window.wwgInvitation === 'undefined') {
      alert('⚠️ Harap klik "Generate Pesan" terlebih dahulu untuk memuat daftar tamu.');
      return;
    }
    var inv = window.wwgInvitation;
    if (!inv.guests || inv.guests.length === 0) {
      alert('⚠️ Harap klik "Generate Pesan" terlebih dahulu untuk memuat daftar tamu.');
      return;
    }

    // Build queue: only unsent guests
    var queue = inv.guests.filter(function (g) { return g.is_sent !== 1; });
    if (queue.length === 0) {
      showToast('✅ Semua tamu sudah terkirim!', 3000);
      return;
    }

    if (!confirm('Mulai blast otomatis ke ' + queue.length + ' tamu (belum terkirim) dengan jeda ' + blastState.delay + ' detik per tamu?')) {
      return;
    }

    // Record blast start timestamp → server
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: { action: 'wwg_record_blast', nonce: wwgData.nonce },
      dataType: 'json'
    });

    // Update cooldown state locally (no need to wait for response)
    blastState.canBlast  = false;
    blastState.remaining = 24 * 60 * 60;
    updateCooldownUI({ can_blast: false });

    blastState.running = true;
    blastState.paused  = false;
    blastState.stopped = false;
    blastState.index   = 0;
    blastState.queue   = queue;

    $('#wwg-blast-progress').removeAttr('hidden');
    $('#wwg-blast-auto-btn').prop('disabled', true);
    $('#wwg-generate-btn').prop('disabled', true);

    runNextBlast();
  });

  function runNextBlast() {
    if (blastState.stopped || blastState.index >= blastState.queue.length) {
      finishBlast();
      return;
    }
    if (blastState.paused) {
      // Check again every 500ms when paused
      blastState.timer = setTimeout(runNextBlast, 500);
      return;
    }

    var inv   = window.wwgInvitation;
    var guest = blastState.queue[blastState.index];
    var total = blastState.queue.length;
    var done  = blastState.index;
    var pct   = Math.round((done / total) * 100);

    // Update progress UI
    $('#wwg-blast-bar').css('width', pct + '%');
    $('#wwg-blast-info').html(
      '<strong>' + done + '</strong> / ' + total + ' tamu sudah dibuka' +
      ' &nbsp;·&nbsp; 👤 <strong>' + guest.name + '</strong>'
    );

    var message = processTemplate(inv.template, guest.name, inv.coupleNameRaw, guest.link);
    var waUrl   = buildWhatsAppUrl(message);

    // Open WA in new tab
    var winRef = window.open(waUrl, '_blank', 'noopener');
    if (!winRef) {
      showToast('⚠️ Pop-up diblokir browser. Izinkan pop-up untuk halaman ini.', 5000);
    }

    // Mark guest as sent
    markGuestAsSent(guest.id);

    blastState.index++;

    var nextGuest = blastState.queue[blastState.index];
    if (nextGuest) {
      var delayMs = blastState.delay * 1000;
      var remaining = blastState.delay;

      // Show countdown to next
      if (blastState.countdownInner) clearInterval(blastState.countdownInner);
      blastState.countdownInner = setInterval(function () {
        remaining--;
        if (remaining <= 0) {
          clearInterval(blastState.countdownInner);
          $('#wwg-blast-next').html('');
        } else {
          $('#wwg-blast-next').html('⏱️ Berikutnya: <strong>' + nextGuest.name + '</strong> dalam ' + remaining + ' detik...');
        }
      }, 1000);

      $('#wwg-blast-next').html('⏱️ Berikutnya: <strong>' + nextGuest.name + '</strong> dalam ' + blastState.delay + ' detik...');
      blastState.timer = setTimeout(runNextBlast, delayMs);
    } else {
      blastState.timer = setTimeout(runNextBlast, 500);
    }
  }

  function finishBlast() {
    blastState.running = false;
    if (blastState.countdownInner) clearInterval(blastState.countdownInner);

    var $progress = $('#wwg-blast-progress');
    var total = blastState.queue.length;
    var done  = blastState.stopped ? blastState.index : total;

    $('#wwg-blast-bar').css('width', Math.round((done / total) * 100) + '%');
    $('#wwg-blast-progress .wwg-blast-progress__title').html(
      blastState.stopped
        ? '⏹️ Blast dihentikan — ' + done + ' dari ' + total + ' tamu terkirim'
        : '✅ Blast selesai — ' + total + ' tamu berhasil dibuka!'
    );
    $('#wwg-blast-next').html('');
    $('#wwg-blast-pause').hide();
    $('#wwg-blast-stop').text('✕ Tutup').off('click').on('click', function () {
      $progress.attr('hidden', true);
      $(this).show().text('⏹️ Stop').off('click').on('click', stopBlast);
      $('#wwg-blast-pause').show();
      $('#wwg-generate-btn').prop('disabled', false);
    });

    showToast(
      blastState.stopped
        ? '⏹️ Blast dihentikan di tamu ke-' + done
        : '🎉 Blast selesai! ' + total + ' WA berhasil dibuka.',
      4000
    );
  }

  // ── Pause / Resume ────────────────────────────────────────────────
  $('#wwg-blast-pause').on('click', function () {
    if (blastState.paused) {
      blastState.paused = false;
      $(this).text('⏸️ Pause');
      $('#wwg-blast-progress .wwg-blast-progress__title').text('🔄 Blast berjalan...');
    } else {
      blastState.paused = true;
      $(this).text('▶️ Lanjut');
      if (blastState.countdownInner) clearInterval(blastState.countdownInner);
      $('#wwg-blast-progress .wwg-blast-progress__title').text('⏸️ Blast dijeda...');
      $('#wwg-blast-next').text('Dijeda. Klik "Lanjut" untuk melanjutkan.');
    }
  });

  // ── Stop ─────────────────────────────────────────────────────────
  function stopBlast() {
    blastState.stopped = true;
    blastState.running = false;
    if (blastState.timer) clearTimeout(blastState.timer);
    if (blastState.countdownInner) clearInterval(blastState.countdownInner);
    finishBlast();
  }
  $('#wwg-blast-stop').on('click', stopBlast);

  // ── Init: load blast status when guests page loads ────────────────
  if ($('#wwg-blast-settings-panel').length) {
    loadBlastStatus();
  }

  // ── 11. WA Contacts Importer ──────────────────────────────────────
  var contactsState = {
    selectedContacts: [],
    waContacts: []
  };

  $(document).on('click', '#btn-wa-import-trigger', function () {
    if (!waSession.connected) {
      alert('Silakan hubungkan WhatsApp terlebih dahulu untuk mengimpor kontak.');
      return;
    }
    loadWAContacts();
  });

  function loadWAContacts() {
    var invitationId = getInvitationId();
    if (!invitationId) return;

    var $modal = $('#modal-wa-contacts');
    $modal.show();
    
    var $container = $('#wa-contacts-container');
    $container.html('<div class="wwg-loading" style="padding: 40px 0; text-align: center; color: var(--wwg-gray-400);">⏳ Memuat kontak WhatsApp...</div>');
    
    $('#cb-select-all-contacts').prop('checked', false);
    $('#wa-contact-search').val('');
    $('#btn-wa-import-submit').prop('disabled', true);
    $('#import-selected-count').text('0');
    contactsState.selectedContacts = [];
    
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'GET',
      data: {
        action: 'wwg_admin_wa_get_contacts',
        invitation_id: invitationId,
        nonce: wwgData.nonce
      },
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          contactsState.waContacts = response.data || [];
          renderWAContacts();
        } else {
          $container.html('<div class="wwg-empty-state wwg-empty-state--sm" style="text-align: center; padding: 20px;"><p>Gagal memuat kontak: ' + (response.data || 'Error') + '</p></div>');
        }
      },
      error: function () {
        $container.html('<div class="wwg-empty-state wwg-empty-state--sm" style="text-align: center; padding: 20px;"><p>Gagal memuat kontak akibat masalah jaringan.</p></div>');
      }
    });
  }

  function renderWAContacts() {
    var search = $('#wa-contact-search').val().trim().toLowerCase();
    var filtered = contactsState.waContacts.filter(function (c) {
      var name = (c.name || '').toLowerCase();
      var id = (c.id || '').toLowerCase();
      return name.indexOf(search) !== -1 || id.indexOf(search) !== -1;
    });

    $('#visible-contacts-count').text(filtered.length);

    var $container = $('#wa-contacts-container');
    if (filtered.length === 0) {
      $container.html('<div class="wwg-empty-state wwg-empty-state--sm" style="text-align: center; padding: 20px;"><p>Tidak ada kontak ditemukan.</p></div>');
      return;
    }

    $container.empty();
    var $list = $('<div>').css({ display: 'flex', 'flex-direction': 'column' });

    $.each(filtered, function (i, c) {
      var name = c.name || c.id.split('@')[0];
      var phone = c.id.split('@')[0];
      var isChecked = contactsState.selectedContacts.some(function (sc) { return sc.phone === phone; });

      var $item = $('<div class="wa-contact-item">');
      var $cb = $('<input type="checkbox" class="cb-wa-contact">')
        .attr('data-name', name)
        .attr('data-phone', phone)
        .prop('checked', isChecked);

      var $info = $('<div class="wa-contact-info">');
      $info.append(
        $('<div class="wa-contact-name">').text(name),
        $('<div class="wa-contact-phone">').text(phone)
      );

      $item.append($cb, $info);

      $item.on('click', function (e) {
        if (e.target.tagName.toLowerCase() === 'input') return;
        var checked = !$cb.prop('checked');
        $cb.prop('checked', checked).trigger('change');
      });

      $cb.on('change', function () {
        var checked = $(this).prop('checked');
        var contact = { name: name, phone: phone };
        if (checked) {
          if (contactsState.selectedContacts.length >= 100) {
            alert('Maksimal impor adalah 100 kontak sekaligus.');
            $(this).prop('checked', false);
            return;
          }
          if (!contactsState.selectedContacts.some(function (sc) { return sc.phone === phone; })) {
            contactsState.selectedContacts.push(contact);
          }
        } else {
          contactsState.selectedContacts = contactsState.selectedContacts.filter(function (sc) { return sc.phone !== phone; });
        }
        updateImportSubmitState();
      });

      $list.append($item);
    });

    $container.append($list);
    updateImportSubmitState();
  }

  function updateImportSubmitState() {
    var count = contactsState.selectedContacts.length;
    $('#import-selected-count').text(count);
    $('#btn-wa-import-submit').prop('disabled', count === 0);
    
    var $checkboxes = $('#wa-contacts-container .cb-wa-contact');
    var allChecked = $checkboxes.length > 0;
    $checkboxes.each(function () {
      if (!$(this).prop('checked')) allChecked = false;
    });
    $('#cb-select-all-contacts').prop('checked', allChecked);
  }

  $(document).on('change', '#cb-select-all-contacts', function () {
    var checked = $(this).prop('checked');
    var $checkboxes = $('#wa-contacts-container .cb-wa-contact');
    
    if (checked) {
      $checkboxes.each(function () {
        var name = $(this).attr('data-name');
        var phone = $(this).attr('data-phone');
        if (contactsState.selectedContacts.length < 100) {
          $(this).prop('checked', true);
          if (!contactsState.selectedContacts.some(function (sc) { return sc.phone === phone; })) {
            contactsState.selectedContacts.push({ name: name, phone: phone });
          }
        } else {
          $(this).prop('checked', false);
        }
      });
      if (contactsState.selectedContacts.length >= 100) {
        alert('Maksimal 100 kontak yang dapat dipilih sekaligus.');
      }
    } else {
      $checkboxes.each(function () {
        $(this).prop('checked', false);
        var phone = $(this).attr('data-phone');
        contactsState.selectedContacts = contactsState.selectedContacts.filter(function (sc) { return sc.phone !== phone; });
      });
    }
    updateImportSubmitState();
  });

  $(document).on('input', '#wa-contact-search', function () {
    renderWAContacts();
  });

  $(document).on('click', '#btn-wa-import-submit', function () {
    if (contactsState.selectedContacts.length === 0) return;
    
    var $btn = $(this);
    $btn.prop('disabled', true).text('Mengimpor...');
    
    $.ajax({
      url: wwgData.ajaxUrl,
      method: 'POST',
      data: {
        action: 'wwg_admin_wa_import_contacts',
        invitation_id: getInvitationId(),
        contacts: JSON.stringify(contactsState.selectedContacts),
        nonce: wwgData.nonce
      },
      dataType: 'json',
      success: function (response) {
        if (response.success) {
          alert('Berhasil mengimpor ' + response.data.added + ' tamu. (Dilewati: ' + response.data.skipped + ')');
          $('#modal-wa-contacts').hide();
          window.location.reload();
        } else {
          alert('Gagal mengimpor kontak: ' + (response.data || 'Error'));
          $btn.prop('disabled', false).text('Impor Terpilih (' + contactsState.selectedContacts.length + ')');
        }
      },
      error: function () {
        alert('Gagal mengimpor kontak akibat masalah jaringan.');
        $btn.prop('disabled', false).text('Impor Terpilih (' + contactsState.selectedContacts.length + ')');
      }
    });
  });

})(jQuery);

