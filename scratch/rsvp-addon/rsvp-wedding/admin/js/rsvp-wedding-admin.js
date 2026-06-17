/* global jQuery, rsvpWeddingAdmin */
(function ($) {
    'use strict';

    $(document).ready(function () {

        // ---- Inisialisasi Color Picker ----
        $('.rsvp-color-picker').wpColorPicker();

        // ---- Salin Shortcode ----
        $('#rsvp-copy-shortcode').on('click', function () {
            var text = '[rsvp_wedding]';
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(function () {
                    showCopyFeedback();
                });
            } else {
                // Fallback
                var $tmp = $('<input>').val(text).appendTo('body').select();
                document.execCommand('copy');
                $tmp.remove();
                showCopyFeedback();
            }

            function showCopyFeedback() {
                var $btn = $('#rsvp-copy-shortcode');
                $btn.text('✓ Disalin!');
                setTimeout(function () {
                    $btn.text('Salin');
                }, 2000);
            }
        });

        // ---- Hapus satu entri ----
        $(document).on('click', '.rsvp-delete-btn', function () {
            var $btn = $(this);
            var id   = $btn.data('id');

            if (!confirm(rsvpWeddingAdmin.confirm_hapus)) {
                return;
            }

            $btn.prop('disabled', true).text('...');

            $.ajax({
                url:    rsvpWeddingAdmin.ajax_url,
                method: 'POST',
                data: {
                    action: 'rsvp_wedding_delete',
                    nonce:  rsvpWeddingAdmin.nonce,
                    id:     id
                },
                success: function (response) {
                    if (response.success) {
                        $('#rsvp-row-' + id).fadeOut(300, function () {
                            $(this).remove();

                            // Jika tabel kosong, tampilkan pesan
                            if ($('#rsvp-table-body tr').length === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        alert(response.data.message || 'Gagal menghapus.');
                        $btn.prop('disabled', false).text('🗑️');
                    }
                },
                error: function () {
                    alert('Terjadi kesalahan koneksi.');
                    $btn.prop('disabled', false).text('🗑️');
                }
            });
        });

        // ---- Hapus semua ----
        $('#rsvp-delete-all-btn').on('click', function () {
            if (!confirm(rsvpWeddingAdmin.confirm_hapus_all)) {
                return;
            }

            var $btn = $(this);
            $btn.prop('disabled', true).text('Menghapus...');

            $.ajax({
                url:    rsvpWeddingAdmin.ajax_url,
                method: 'POST',
                data: {
                    action: 'rsvp_wedding_delete_all',
                    nonce:  rsvpWeddingAdmin.nonce
                },
                success: function (response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert(response.data.message || 'Gagal menghapus semua.');
                        $btn.prop('disabled', false).text('🗑️ Hapus Semua RSVP');
                    }
                },
                error: function () {
                    alert('Terjadi kesalahan koneksi.');
                    $btn.prop('disabled', false).text('🗑️ Hapus Semua RSVP');
                }
            });
        });

    });

}(jQuery));
