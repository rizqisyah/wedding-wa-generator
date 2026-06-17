/* global jQuery, rsvpWeddingAjax */
(function ($) {
    'use strict';

    $(document).ready(function () {
        initForm();
        initReview();
    });

    function initForm() {
        var $form      = $('#rsvp-wedding-form');
        var $submitBtn = $('#rsvp-submit-btn');
        var $message   = $('#rsvp-message');
        var $container = $('#rsvp-ucapan-container');
        var $empty     = $('#rsvp-empty');
        var $count     = $('#rsvp-total-count');

        if (!$form.length) {
            return;
        }

        function validateForm() {
            var nama      = $.trim($('#rsvp-nama').val());
            var ucapan    = $.trim($('#rsvp-ucapan').val());
            var kehadiran = $('#rsvp-kehadiran').val();
            var errors    = [];

            if (!nama) { errors.push('Nama tidak boleh kosong.'); }
            if (!ucapan) { errors.push('Ucapan tidak boleh kosong.'); }
            if (!kehadiran) { errors.push('Pilihan kehadiran harus dipilih.'); }

            return errors;
        }

        function showMessage(text, type) {
            $message.removeClass('rsvp-success rsvp-error').addClass('rsvp-' + type).html(text);
            $('html, body').animate({ scrollTop: $message.offset().top - 80 }, 300);

            if (type === 'success') {
                setTimeout(function () {
                    $message.fadeOut(400, function () {
                        $message.removeClass('rsvp-success rsvp-error').show().html('');
                    });
                }, 5000);
            }
        }

        function setLoading(loading) {
            if (loading) {
                $submitBtn.prop('disabled', true).addClass('rsvp-loading').find('.rsvp-btn-text').text(rsvpWeddingAjax.i18n.mengirim);
            } else {
                $submitBtn.prop('disabled', false).removeClass('rsvp-loading').find('.rsvp-btn-text').text(rsvpWeddingAjax.i18n.kirim);
            }
        }

        $form.on('submit', function (e) {
            e.preventDefault();

            var errors = validateForm();
            if (errors.length > 0) {
                showMessage('⚠️ ' + errors.join(' '), 'error');
                return;
            }

            $message.removeClass('rsvp-success rsvp-error').html('').hide().show();

            var nama      = $.trim($('#rsvp-nama').val());
            var ucapan    = $.trim($('#rsvp-ucapan').val());
            var kehadiran = $('#rsvp-kehadiran').val();
            var invitationSlug = $('#rsvp-invitation-slug').val() || '';

            setLoading(true);

            $.ajax({
                url: rsvpWeddingAjax.ajax_url,
                method: 'POST',
                data: {
                    action: 'rsvp_wedding_submit',
                    nonce: rsvpWeddingAjax.nonce,
                    nama: nama,
                    ucapan: ucapan,
                    kehadiran: kehadiran,
                    invitation_slug: invitationSlug
                },
                success: function (response) {
                    setLoading(false);
                    if (response.success) {
                        showMessage('🌸 ' + response.data.message, 'success');
                        var $newItem = $(response.data.html).hide();
                        if ($empty.length) { $empty.remove(); }
                        $container.prepend($newItem);
                        $newItem.fadeIn(400);
                        if (response.data.total !== undefined) {
                            $count.text(response.data.total);
                        } else {
                            $count.text(parseInt($count.text(), 10) + 1);
                        }
                        $form[0].reset();
                    } else {
                        showMessage('❌ ' + (response.data.message || rsvpWeddingAjax.i18n.error), 'error');
                    }
                },
                error: function () {
                    setLoading(false);
                    showMessage('❌ ' + rsvpWeddingAjax.i18n.error, 'error');
                }
            });
        });

        $form.find('input, textarea, select').on('blur', function () {
            var $el = $(this);
            if ($el.prop('required') && !$.trim($el.val())) {
                $el.css('border-color', '#dc3232');
            } else {
                $el.css('border-color', '');
            }
        }).on('input change', function () {
            $(this).css('border-color', '');
        });
    }

    function initReview() {
        var $app = $('#rsvp-review-app');
        if (!$app.length) {
            return;
        }

        var $rows = $('#rsvp-review-tbody .rsvp-review-row');
        var $search = $('#rsvp-review-search');
        var $status = $('#rsvp-review-filter-status');
        var $perPage = $('#rsvp-review-per-page');
        var $info = $('#rsvp-review-info');
        var $pagination = $('#rsvp-review-pagination');
        var currentPage = 1;

        function getFilteredRows() {
            var keyword = ($search.val() || '').toLowerCase();
            var statusVal = $status.val() || 'all';

            return $rows.filter(function () {
                var $row = $(this);
                var name = String($row.data('name') || '').toLowerCase();
                var message = String($row.data('message') || '').toLowerCase();
                var rowStatus = String($row.data('status') || '');
                var matchesKeyword = !keyword || name.indexOf(keyword) !== -1 || message.indexOf(keyword) !== -1;
                var matchesStatus = statusVal === 'all' || rowStatus === statusVal;
                return matchesKeyword && matchesStatus;
            });
        }

        function renderPagination(totalPages) {
            $pagination.empty();
            if (totalPages <= 1) {
                return;
            }

            var prevDisabled = currentPage <= 1 ? ' disabled' : '';
            $pagination.append('<button class="rsvp-page-btn'+ prevDisabled +'" data-page="prev">' + rsvpWeddingAjax.i18n.previous + '</button>');

            for (var i = 1; i <= totalPages; i++) {
                var active = i === currentPage ? ' is-active' : '';
                $pagination.append('<button class="rsvp-page-btn'+ active +'" data-page="'+ i +'">' + i + '</button>');
            }

            var nextDisabled = currentPage >= totalPages ? ' disabled' : '';
            $pagination.append('<button class="rsvp-page-btn'+ nextDisabled +'" data-page="next">' + rsvpWeddingAjax.i18n.next + '</button>');
        }

        function renderTable() {
            var filtered = getFilteredRows();
            var perPage = parseInt($perPage.val(), 10) || 10;
            var total = filtered.length;
            var totalPages = Math.max(1, Math.ceil(total / perPage));

            if (currentPage > totalPages) {
                currentPage = totalPages;
            }

            $rows.hide();
            $('#rsvp-review-tbody .rsvp-review-empty-row').remove();

            if (total === 0) {
                $('#rsvp-review-tbody').append('<tr class="rsvp-review-empty-row"><td colspan="4">' + $app.data('empty-text') + '</td></tr>');
                $info.text('Showing 0 to 0 of 0 entries');
                $pagination.empty();
                return;
            }

            var start = (currentPage - 1) * perPage;
            var end = Math.min(start + perPage, total);
            filtered.slice(start, end).show();
            $info.text('Showing ' + (start + 1) + ' to ' + end + ' of ' + total + ' entries');
            renderPagination(totalPages);
        }

        $search.on('input', function () {
            currentPage = 1;
            renderTable();
        });

        $status.on('change', function () {
            currentPage = 1;
            renderTable();
        });

        $perPage.on('change', function () {
            currentPage = 1;
            renderTable();
        });

        $pagination.on('click', '.rsvp-page-btn', function () {
            if ($(this).prop('disabled')) {
                return;
            }
            var page = $(this).data('page');
            var total = getFilteredRows().length;
            var totalPages = Math.max(1, Math.ceil(total / (parseInt($perPage.val(), 10) || 10)));

            if (page === 'prev' && currentPage > 1) {
                currentPage--;
            } else if (page === 'next' && currentPage < totalPages) {
                currentPage++;
            } else if (!isNaN(parseInt(page, 10))) {
                currentPage = parseInt(page, 10);
            }
            renderTable();
        });

        $('#rsvp-review-export').on('click', function () {
            var filtered = getFilteredRows();
            var csv = 'Nama Tamu,Ucapan,Status,Tanggal\n';

            filtered.each(function () {
                var $row = $(this);
                var name = cleanCsv($row.find('.rsvp-review-name').text());
                var message = cleanCsv($row.find('.rsvp-review-message').text());
                var statusText = cleanCsv($row.find('.rsvp-review-badge').text());
                var date = cleanCsv($row.find('.rsvp-review-date').text());
                csv += '"' + name + '","' + message + '","' + statusText + '","' + date + '"\n';
            });

            downloadCsv(csv, rsvpWeddingAjax.i18n.export_title + '.csv');
        });

        function cleanCsv(text) {
            return (text || '').replace(/"/g, '""').trim();
        }

        function downloadCsv(content, filename) {
            var blob = new Blob([content], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            var url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        renderTable();
    }
}(jQuery));
