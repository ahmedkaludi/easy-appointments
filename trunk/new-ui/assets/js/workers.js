/**
 * Easy Appointments - New Workers (Employees) UI.
 * Plain jQuery, no build step, no React.
 *
 * All reads/writes reuse the plugin's existing AJAX endpoints:
 *   - GET              ea_workers                       (list)
 *   - GET/POST/PUT/DELETE ea_worker                      (single employee CRUD)
 *   - POST             ea_delete_multiple_workers        (bulk delete)
 *   - GET              ea_is_pro_exist                   (Connect add-on detection)
 *   - GET/DELETE       ea_check_google_calendar_token /
 *                      ea_remove_google_calendar          (provided by the
 *                      Connect/Pro add-on when active; guarded by isPro)
 */
(function ($) {
    'use strict';

    $(function () {
        var $app = $('#ea-mnui-workers-app');

        if (!$app.length || typeof eaNewWorkersUI === 'undefined') {
            return;
        }

        var cfg = eaNewWorkersUI;
        var i18n = cfg.i18n;

        var ALLOWED_PER_PAGE = [10, 25, 50, 100];
        var storedPerPage = window.localStorage.getItem('ea-mnui-workers-per-page');

        var workers = [];
        var searchTerm = '';
        var sortBy = 'id';
        var sortDir = 'DESC';
        var editingId = null;
        var processingId = null;
        var isPro = false;
        var currentPage = 1;
        var perPage = typeof window.eaNormalizePerPage === 'function'
            ? window.eaNormalizePerPage(storedPerPage, ALLOWED_PER_PAGE, 10)
            : 10;
        var totalPages = 0;
        var totalRecords = 0;

        var $tableBody = $('#ea-mnui-rows');
        var $emptyState = $('#ea-mnui-empty');
        var $statusMsg = $('#ea-mnui-status-msg');
        var $bulkDeleteBtn = $('.ea-mnui-delete-selected');
        var $paginationContainer = $('.ea-mnui-pagination-container');
        var $totalCount = $('#ea-mnui-total-count');
        var $perPageSelect = $('#ea-mnui-per-page-select');

        var $drawer = $('#ea-mnui-drawer');
        var $drawerForm = $('#ea-mnui-drawer-form');
        var $drawerOverlay = $('#ea-mnui-drawer-overlay');

        var FIELDS = ['name', 'description', 'email', 'phone'];
        var SEARCH_FIELDS = FIELDS.concat(['id']);

        function escapeHtml(value) {
            if (typeof window.eaEscapeHtml === 'function') {
                return window.eaEscapeHtml(value);
            }
            if (value === undefined || value === null) {
                return '';
            }
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        var noticeTimer = null;

        function showNotice(message, hold) {
            window.clearTimeout(noticeTimer);
            $statusMsg.text(message || '');

            if (!hold && message) {
                noticeTimer = window.setTimeout(function () {
                    $statusMsg.text('');
                }, 3000);
            }
        }

        function showScreenLoader() {
            $('#ea-screen-loader').css('display', 'flex');
        }

        function hideScreenLoader() {
            $('#ea-screen-loader').hide();
        }

        /**
         * ---------- Fetch + render list ----------
         */
        function loadWorkers(page) {
            if (page !== undefined) {
                currentPage = page;
            }
            showNotice(i18n.loading, true);
            showScreenLoader();

            $.ajax({
                url: cfg.ajaxUrl,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'ea_workers',
                    _wpnonce: cfg.restNonce,
                    paged: currentPage,
                    per_page: perPage,
                    search: searchTerm,
                    sortBy: sortBy,
                    sortDir: sortDir
                }
            }).done(function (response) {
                if (response && response.data) {
                    workers = $.isArray(response.data) ? response.data : [];
                    totalPages = response.total_pages || 0;
                    currentPage = response.paged || 1;
                    totalRecords = response.total_records !== undefined
                        ? (parseInt(response.total_records, 10) || 0)
                        : workers.length;

                    if (!workers.length && totalRecords > 0 && currentPage > 1) {
                        loadWorkers(Math.max(1, totalPages));
                        return;
                    }
                } else {
                    workers = $.isArray(response) ? response : [];
                    totalPages = 0;
                    currentPage = 1;
                    totalRecords = workers.length;
                }
                render();
                checkAllGoogleConnections();
                checkAllOutlookConnections();
                showNotice('');
                hideScreenLoader();
            }).fail(function () {
                showNotice(i18n.genericError);
                hideScreenLoader();
            });
        }

        function checkIsPro() {
            $.ajax({
                url: cfg.ajaxUrl,
                method: 'GET',
                dataType: 'json',
                data: { action: 'ea_is_pro_exist', _wpnonce: cfg.restNonce }
            }).done(function (response) {
                isPro = !!response;
                render();
                checkAllGoogleConnections();
                checkAllOutlookConnections();
            });
        }

        function renderPagination() {
            if (typeof window.eaRenderPagination === 'function') {
                window.eaRenderPagination('#ea-mnui-pagination', {
                    currentPage: currentPage,
                    totalPages: totalPages,
                    btnClass: 'ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn',
                    ellipsisClass: 'ea-mnui-pagination-ellipsis'
                });
                return;
            }

            var $pag = $('#ea-mnui-pagination');
            $pag.empty();

            if (totalPages <= 1) {
                return;
            }

            var isPrevDisabled = currentPage === 1;
            var $prevBtn = $('<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn' + (isPrevDisabled ? ' is-disabled' : '') + '" data-page="' + (currentPage - 1) + '"' + (isPrevDisabled ? ' disabled' : '') + '>&larr;</button>');
            $pag.append($prevBtn);

            for (var i = 1; i <= totalPages; i++) {
                var isActive = i === currentPage;
                var $btn = $('<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn' + (isActive ? ' is-active' : '') + '" data-page="' + i + '"' + (isActive ? ' disabled' : '') + '>' + i + '</button>');
                $pag.append($btn);
            }

            var isNextDisabled = currentPage === totalPages;
            var $nextBtn = $('<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn' + (isNextDisabled ? ' is-disabled' : '') + '" data-page="' + (currentPage + 1) + '"' + (isNextDisabled ? ' disabled' : '') + '>&rarr;</button>');
            $pag.append($nextBtn);
        }

        function renderTotalCount() {
            if (typeof window.eaRenderTotalCount === 'function') {
                window.eaRenderTotalCount({
                    container: $paginationContainer,
                    countEl: $totalCount,
                    currentPage: currentPage,
                    perPage: perPage,
                    pageLength: workers.length,
                    totalRecords: totalRecords,
                    showingSingle: i18n.showingSingle || 'Showing %d employee',
                    showingRange: i18n.showingRange || 'Showing %1$d–%2$d of %3$d employees'
                });
            }
        }

        function render() {
            $tableBody.empty();

            if (!workers.length) {
                $emptyState.show();
                $('#ea-mnui-pagination').empty();
                renderTotalCount();
                checkBulkButton();
                return;
            }

            $emptyState.hide();

            $.each(workers, function (index, row) {
                $tableBody.append(buildRow(row));
            });

            renderPagination();
            renderTotalCount();
            checkBulkButton();
        }

        function buildRow(row) {
            var isProcessing = processingId !== null && String(processingId) === String(row.id);
            var connCount = parseInt(row.connections_count, 10) || 0;
            var connBadgeClass = connCount > 0 ? 'ea-mnui-badge ea-mnui-badge-scheduled' : 'ea-mnui-badge ea-mnui-badge-inactive';
            var connTitle = (i18n.linkedConnectionsTooltip || '%d linked connection(s)').replace('%d', connCount);

            var $row = $(
                '<tr class="ea-mnui-row" data-id="' + escapeHtml(row.id) + '">' +
                    '<td class="ea-mnui-col-check">' +
                        '<input type="checkbox" class="ea-mnui-row-check" data-id="' + escapeHtml(row.id) + '">' +
                    '</td>' +
                    '<td>' + escapeHtml(row.id) + '</td>' +
                    '<td class="ea-mnui-col-name"><strong>' + escapeHtml(row.name) + '</strong></td>' +
                    '<td><span class="ea-mnui-sub">' + escapeHtml(row.description) + '</span></td>' +
                    '<td>' + escapeHtml(row.email) + '</td>' +
                    '<td>' + escapeHtml(row.phone) + '</td>' +
                    '<td><span class="' + connBadgeClass + '" title="' + escapeHtml(connTitle) + '">' + escapeHtml(connCount) + '</span></td>' +
                    '<td class="ea-mnui-col-actions">' +
                        buildGoogleButtonHtml(row) +
                        buildOutlookButtonHtml(row) +
                        '<button type="button" class="ea-mnui-icon-btn ea-mnui-edit" title="' + escapeHtml(i18n.edit) + '">' +
                            '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>' +
                        '</button>' +
                        '<button type="button" class="ea-mnui-icon-btn ea-mnui-danger ea-mnui-delete"' + (isProcessing ? ' disabled' : '') + ' title="' + escapeHtml(i18n.delete) + '">' +
                            (isProcessing ? '&#8635;' : '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>') +
                        '</button>' +
                    '</td>' +
                '</tr>'
            );

            $row.data('row', row);

            return $row;
        }

        /**
         * ---------- Google Calendar action icon (list view) ----------
         * Replaces the old drawer-based "Link Google Calendar" / "Sign Out"
         * controls. Only shown when the Connect (Pro) add-on is active
         * (isPro). Per-row connection state (row.googleConnected) starts
         * out `undefined` (unknown / still checking) and is filled in
         * asynchronously by checkAllGoogleConnections().
         */
        function buildGoogleButtonHtml(row) {
            if (!isPro) {
                return '';
            }

            if (row.googleConnected === true) {
                return '<button type="button" class="ea-mnui-icon-btn ea-mnui-google-btn ea-mnui-google-linked" ' +
                    'data-id="' + escapeHtml(row.id) + '" title="' + escapeHtml(i18n.googleConnected.replace('%s', row.name || '')) + '">' +
                    '<svg viewBox="0 0 24 24" width="14" height="14" fill="none"><circle cx="12" cy="12" r="10" fill="#e6f7ee"/><path d="M8 12.3l2.6 2.6L16.2 9" stroke="#17b26a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
                    '</button>';
            }

            if (row.googleConnected === false) {
                var href = '?init_google_employee=true&employ_id_google=' + encodeURIComponent(row.id);

                return '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer" ' +
                    'class="ea-mnui-icon-btn ea-mnui-google-btn ea-mnui-google-unlinked" data-id="' + escapeHtml(row.id) + '" title="' + escapeHtml(i18n.linkGoogleCalendar) + '">' +
                    '<svg viewBox="0 0 48 48" width="14" height="14"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.9 32.6 29.4 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.5 6.1 29.5 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.7-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.6 15.1 18.9 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.5 6.1 29.5 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.3 0 10.1-2 13.7-5.4l-6.3-5.3C29.4 35.4 26.8 36 24 36c-5.3 0-9.8-3.4-11.4-8.1l-6.5 5C9.6 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.3-2.3 4.3-4.2 5.7l6.3 5.3C39.9 36.6 44 31 44 24c0-1.3-.1-2.7-.4-3.5z"/></svg>' +
                    '</a>';
            }

            // Still checking - neutral placeholder so the row doesn't jump
            // once the real state comes back.
            return '<span class="ea-mnui-icon-btn ea-mnui-google-btn ea-mnui-google-checking" data-id="' + escapeHtml(row.id) + '" aria-hidden="true">&#8635;</span>';
        }

        function updateGoogleButtonForRow(row) {
            $tableBody.find('tr[data-id="' + row.id + '"] .ea-mnui-google-btn').replaceWith(buildGoogleButtonHtml(row));
        }

        function checkGoogleConnection(row) {
            $.ajax({
                url: cfg.ajaxUrl,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'ea_check_google_calendar_token',
                    id: row.id,
                    _wpnonce: cfg.restNonce
                }
            }).done(function (response) {
                row.googleConnected = !!response;
            }).fail(function () {
                row.googleConnected = false;
            }).always(function () {
                updateGoogleButtonForRow(row);
            });
        }

        function checkAllGoogleConnections() {
            if (!isPro) {
                return;
            }

            $.each(workers, function (i, row) {
                checkGoogleConnection(row);
            });
        }

        /**
         * ---------- Outlook Calendar action icon (list view) ----------
         */
        function buildOutlookButtonHtml(row) {
            if (!isPro) {
                return '';
            }

            if (row.outlookConnected === true) {
                return '<button type="button" class="ea-mnui-icon-btn ea-mnui-outlook-btn ea-mnui-outlook-linked" ' +
                    'data-id="' + escapeHtml(row.id) + '" title="' + escapeHtml((i18n.outlookConnected || 'Outlook Calendar connected for "%s". Click to disconnect.').replace('%s', row.name || '')) + '">' +
                    '<svg viewBox="0 0 24 24" width="14" height="14" fill="none"><circle cx="12" cy="12" r="10" fill="#e0f2fe"/><path d="M8 12.3l2.6 2.6L16.2 9" stroke="#0284c7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
                    '</button>';
            }

            if (row.outlookConnected === false) {
                var href = '?init_outlook_employee=true&employ_id_outlook=' + encodeURIComponent(row.id);

                return '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer" ' +
                    'class="ea-mnui-icon-btn ea-mnui-outlook-btn ea-mnui-outlook-unlinked" data-id="' + escapeHtml(row.id) + '" title="' + escapeHtml(i18n.linkOutlookCalendar || 'Link Outlook Calendar') + '">' +
                    '<svg viewBox="0 0 32 32" width="14" height="14"><path fill="#0078D4" d="M18 6h11a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H18V6z"/><path fill="#28A8EA" d="M18 10h10v12H18z"/><path fill="#0078D4" d="M2 9.5l14-4.5v22l-14-4.5z"/><ellipse cx="9" cy="16" rx="4" ry="5.5" fill="#fff"/><ellipse cx="9" cy="16" rx="2.2" ry="3.5" fill="#0078D4"/></svg>' +
                    '</a>';
            }

            // Still checking - neutral placeholder
            return '<span class="ea-mnui-icon-btn ea-mnui-outlook-btn ea-mnui-outlook-checking" data-id="' + escapeHtml(row.id) + '" aria-hidden="true">&#8635;</span>';
        }

        function updateOutlookButtonForRow(row) {
            $tableBody.find('tr[data-id="' + row.id + '"] .ea-mnui-outlook-btn').replaceWith(buildOutlookButtonHtml(row));
        }

        function checkOutlookConnection(row) {
            $.ajax({
                url: cfg.ajaxUrl,
                method: 'GET',
                dataType: 'json',
                data: {
                    action: 'ea_check_outlook_calendar_token',
                    id: row.id,
                    _wpnonce: cfg.restNonce
                }
            }).done(function (response) {
                var connected = response && (response === true || (response.data && response.data.connected) || response.connected);
                row.outlookConnected = !!connected;
            }).fail(function () {
                row.outlookConnected = false;
            }).always(function () {
                updateOutlookButtonForRow(row);
            });
        }

        function checkAllOutlookConnections() {
            if (!isPro) {
                return;
            }

            $.each(workers, function (i, row) {
                checkOutlookConnection(row);
            });
        }

        /**
         * ---------- Bulk selection ----------
         */
        function checkBulkButton() {
            var checked = $('.ea-mnui-row-check:checked').length;
            $bulkDeleteBtn.toggle(checked > 0);

            var total = $('.ea-mnui-row-check').length;
            $('#ea-mnui-select-all').prop('checked', total > 0 && checked === total);
        }

        function selectedIds() {
            var ids = [];

            $('.ea-mnui-row-check:checked').each(function () {
                ids.push($(this).data('id'));
            });

            return ids;
        }

        function selectedLinkedConnectionsCount() {
            var total = 0;

            $('.ea-mnui-row-check:checked').each(function () {
                var row = $(this).closest('tr').data('row');
                if (row && row.connections_count) {
                    total += parseInt(row.connections_count, 10) || 0;
                }
            });

            return total;
        }

        $app.on('change', '#ea-mnui-select-all', function () {
            $('.ea-mnui-row-check').prop('checked', $(this).prop('checked'));
            checkBulkButton();
        });

        $app.on('change', '.ea-mnui-row-check', checkBulkButton);

        $app.on('click', '.ea-mnui-delete-selected', function (e) {
            e.preventDefault();

            var ids = selectedIds();

            if (!ids.length) {
                return;
            }

            var linkedCount = selectedLinkedConnectionsCount();
            var confirmMsg;
            if (linkedCount > 0) {
                var tpl = linkedCount === 1
                    ? (i18n.confirmDeleteSelectedWithConnSingle || 'Delete %1$d employees? This will also delete %2$d linked connection.')
                    : (i18n.confirmDeleteSelectedWithConnPlural || 'Delete %1$d employees? This will also delete %2$d linked connections.');
                confirmMsg = tpl.replace('%1$d', ids.length).replace('%2$d', linkedCount);
            } else {
                confirmMsg = i18n.confirmDeleteSelected.replace('%d', ids.length);
            }

            window.eaConfirm({
                title: (i18n.deleteEmployees || 'Delete Employees'),
                message: confirmMsg,
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    showScreenLoader();
                    $.ajax({
                        url: cfg.ajaxUrl,
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ action: 'ea_delete_multiple_workers', ids: ids }),
                        dataType: 'json'
                    }).done(function () {
                        showNotice(i18n.deletedSuccess);
                        loadWorkers();
                    }).fail(function () {
                        showNotice(i18n.genericError);
                        hideScreenLoader();
                    });
                }
            });
        });

        /**
         * ---------- Search + sort + pagination ----------
         */
        var searchTimer = null;
        $app.on('keyup change', '#ea-mnui-search', function () {
            var val = $(this).val() || '';
            if (searchTerm === val) {
                return;
            }
            searchTerm = val;

            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                loadWorkers(1);
            }, 300);
        });

        $app.on('click', '.ea-mnui-set-sort', function (e) {
            e.preventDefault();

            var key = $(this).data('key');

            if (sortBy === key) {
                sortDir = sortDir === 'DESC' ? 'ASC' : 'DESC';
            } else {
                sortBy = key;
                sortDir = 'ASC';
            }

            $('.ea-mnui-set-sort').removeClass('ea-mnui-sort-active');
            $(this).addClass('ea-mnui-sort-active');

            loadWorkers(1);
        });

        $app.on('click', '.ea-mnui-page-btn', function (e) {
            e.preventDefault();
            var page = parseInt($(this).data('page'), 10);
            if (page && page !== currentPage) {
                loadWorkers(page);
            }
        });

        $app.on('change', '#ea-mnui-per-page-select', function () {
            perPage = typeof window.eaNormalizePerPage === 'function'
                ? window.eaNormalizePerPage($(this).val(), ALLOWED_PER_PAGE, 10)
                : 10;
            window.localStorage.setItem('ea-mnui-workers-per-page', perPage);
            loadWorkers(1);
        });

        $app.on('click', '.ea-mnui-refresh', function (e) {
            e.preventDefault();
            loadWorkers();
        });

        /**
         * ---------- Add / Edit / Delete ----------
         */
        function fieldValidationOk() {
            var ok = true;

            // Validate Name
            var $nameField = $('#ea-mnui-input-name').closest('.ea-mnui-field');
            var nameVal = String($('#ea-mnui-input-name').val() || '').trim();
            $nameField.toggleClass('has-error', !nameVal);
            if (!nameVal) {
                ok = false;
            }

            // Validate Email (Required, Format & Duplicate)
            var $emailField = $('#ea-mnui-input-email').closest('.ea-mnui-field');
            var emailVal = String($('#ea-mnui-input-email').val() || '').trim();
            var $emailError = $('#ea-mnui-email-error');

            $emailField.removeClass('has-error');
            $emailError.text('');

            if (!emailVal) {
                $emailField.addClass('has-error');
                $emailError.text(i18n.emailRequired || 'Email is required.');
                ok = false;
            } else {
                var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailVal)) {
                    $emailField.addClass('has-error');
                    $emailError.text(i18n.invalidEmail || 'Please enter a valid email address.');
                    ok = false;
                } else {
                    var isDuplicate = workers.some(function (w) {
                        return String(w.id) !== String(editingId) &&
                               w.email &&
                               String(w.email).trim().toLowerCase() === emailVal.toLowerCase();
                    });
                    if (isDuplicate) {
                        $emailField.addClass('has-error');
                        $emailError.text(i18n.duplicateEmail || 'This email address is already in use by another employee.');
                        ok = false;
                    }
                }
            }

            // Validate Phone (Required)
            var $phoneField = $('#ea-mnui-input-phone').closest('.ea-mnui-field');
            var phoneVal = String($('#ea-mnui-input-phone').val() || '').trim();
            var $phoneError = $('#ea-mnui-phone-error');

            $phoneField.removeClass('has-error');
            $phoneError.text('');

            if (!phoneVal) {
                $phoneField.addClass('has-error');
                $phoneError.text(i18n.phoneRequired || 'Phone number is required.');
                ok = false;
            }

            return ok;
        }

        function openDrawer(row) {
            editingId = row && row.id ? row.id : null;

            $('#ea-mnui-drawer-title').text(editingId ? i18n.editEmployee : i18n.addNew);

            $.each(FIELDS, function (i, field) {
                $('#ea-mnui-input-' + field).val(row ? (row[field] || '') : '');
            });

            $drawerForm.find('.ea-mnui-field').removeClass('has-error');

            $drawer.addClass('is-open');
            $drawerOverlay.addClass('is-open');
        }

        function closeDrawer() {
            $drawer.removeClass('is-open');
            $drawerOverlay.removeClass('is-open');
            editingId = null;
        }

        $app.on('click', '.ea-mnui-add-new', function (e) {
            e.preventDefault();
            openDrawer(null);
        });

        $app.on('click', '.ea-mnui-edit', function () {
            var row = $(this).closest('tr').data('row');
            openDrawer(row);
        });

        $app.on('dblclick', '.ea-mnui-row', function () {
            openDrawer($(this).data('row'));
        });

        $app.on('click', '.ea-mnui-delete', function () {
            var $btn = $(this);
            var row = $btn.closest('tr').data('row');

            if ($btn.is('[disabled]')) {
                return;
            }

            var connCount = parseInt(row.connections_count, 10) || 0;
            var confirmMsg;
            if (connCount > 0) {
                var tpl = connCount === 1
                    ? (i18n.confirmDeleteWithConnSingle || 'Are you sure you want to delete "%1$s"? This employee is linked to %2$d connection, which will also be deleted.')
                    : (i18n.confirmDeleteWithConnPlural || 'Are you sure you want to delete "%1$s"? This employee is linked to %2$d connections, which will also be deleted.');
                confirmMsg = tpl.replace('%1$s', row.name || '').replace('%2$d', connCount);
            } else {
                confirmMsg = i18n.confirmDelete.replace('%s', row.name || '');
            }

            window.eaConfirm({
                title: (i18n.deleteEmployee || 'Delete Employee'),
                message: confirmMsg,
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    processingId = row.id;
                    render();
                    showScreenLoader();

                    var url = cfg.ajaxUrl + '?action=ea_worker&id=' + encodeURIComponent(row.id) +
                        '&_wpnonce=' + encodeURIComponent(cfg.restNonce) + '&_method=DELETE';

                    $.post(url).done(function () {
                        showNotice(i18n.deletedSuccess);
                        if (workers.length <= 1 && currentPage > 1) {
                            currentPage -= 1;
                        }
                        processingId = null;
                        loadWorkers();
                    }).fail(function () {
                        processingId = null;
                        showNotice(i18n.genericError);
                        hideScreenLoader();
                        render();
                    });
                }
            });
        });

        /**
         * ---------- Google Calendar disconnect (list view) ----------
         * Clicking the "connected" icon on a row disconnects that
         * employee's Google Calendar (replaces the old drawer Sign Out
         * button).
         */
        $app.on('click', '.ea-mnui-google-linked', function (e) {
            e.preventDefault();

            var $btn = $(this);
            var id = $btn.data('id');
            var row = $tableBody.find('tr[data-id="' + id + '"]').data('row');

            if (!id) {
                return;
            }

            window.eaConfirm({
                title: (i18n.disconnectGC || 'Disconnect Google Calendar'),
                message: i18n.confirmUnlinkGoogle.replace('%s', (row && row.name) || ''),
                confirmLabel: (i18n.disconnectBtn || 'Disconnect'),
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    showScreenLoader();
                    var url = cfg.ajaxUrl + '?action=ea_remove_google_calendar&id=' + encodeURIComponent(id) +
                        '&_wpnonce=' + encodeURIComponent(cfg.restNonce) + '&_method=DELETE';

                    $.post(url).done(function () {
                        if (row) {
                            row.googleConnected = false;
                            updateGoogleButtonForRow(row);
                        }
                        showNotice(i18n.googleUnlinked);
                        hideScreenLoader();
                    }).fail(function () {
                        showNotice(i18n.genericError);
                        hideScreenLoader();
                    });
                }
            });
        });

        /**
         * ---------- Outlook Calendar disconnect (list view) ----------
         */
        $app.on('click', '.ea-mnui-outlook-linked', function (e) {
            e.preventDefault();

            var $btn = $(this);
            var id = $btn.data('id');
            var row = $tableBody.find('tr[data-id="' + id + '"]').data('row');

            if (!id) {
                return;
            }

            window.eaConfirm({
                title: (i18n.disconnectOutlook || 'Disconnect Outlook Calendar'),
                message: (i18n.confirmUnlinkOutlook || 'Disconnect Outlook Calendar for "%s"?').replace('%s', (row && row.name) || ''),
                confirmLabel: (i18n.disconnectBtn || 'Disconnect'),
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    showScreenLoader();
                    var url = cfg.ajaxUrl + '?action=ea_remove_outlook_calendar&id=' + encodeURIComponent(id) +
                        '&_wpnonce=' + encodeURIComponent(cfg.restNonce) + '&_method=DELETE';

                    $.post(url).done(function () {
                        if (row) {
                            row.outlookConnected = false;
                            updateOutlookButtonForRow(row);
                        }
                        showNotice(i18n.outlookUnlinked || 'Outlook Calendar disconnected.');
                        hideScreenLoader();
                    }).fail(function () {
                        showNotice(i18n.genericError);
                        hideScreenLoader();
                    });
                }
            });
        });

        /**
         * ---------- Open OAuth in popup ----------
         */
        $app.on('click', '.ea-mnui-google-unlinked, .ea-mnui-outlook-unlinked', function (e) {
            e.preventDefault();
            var href = $(this).attr('href');
            if (!href) return;
            var width = 600, height = 700;
            var left = (screen.width / 2) - (width / 2);
            var top = (screen.height / 2) - (height / 2);
            window.open(href, 'ea_oauth', 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',resizable,scrollbars,status');
        });

        $('#ea-mnui-drawer-close, .ea-mnui-drawer-cancel').on('click', function (e) {
            e.preventDefault();
            closeDrawer();
        });

        $drawerOverlay.on('click', closeDrawer);

        $app.add($drawer).on('keydown', function (e) {
            if (e.which === 27) {
                closeDrawer();
            }
        });

        $drawerForm.on('submit', function (e) {
            e.preventDefault();

            if (!fieldValidationOk()) {
                return;
            }

            var payload = { id: editingId || undefined };

            $.each(FIELDS, function (i, field) {
                payload[field] = $('#ea-mnui-input-' + field).val();
            });

            var $submitBtn = $drawerForm.find('.ea-mnui-drawer-save');
            $submitBtn.prop('disabled', true).text(i18n.saving);
            showScreenLoader();

            var url = cfg.ajaxUrl + '?action=ea_worker&_wpnonce=' + encodeURIComponent(cfg.restNonce);

            if (editingId) {
                url += '&id=' + encodeURIComponent(editingId) + '&_method=PUT';
            }

            $.ajax({
                url: url,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload)
            }).done(function () {
                showNotice(i18n.savedSuccess);
                closeDrawer();
                loadWorkers();
            }).fail(function (xhr) {
                hideScreenLoader();
                var message = i18n.genericError;

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }

                window.alert(message);
            }).always(function () {
                $submitBtn.prop('disabled', false).text(i18n.save);
            });
        });

        // The "Link Google/Outlook Calendar" icons open OAuth flow in a
        // new tab/window. When the admin comes back to this tab, re-check
        // connection status so a freshly-linked employee flips to the
        // "connected" icon without needing a manual refresh.
        $(window).on('focus', function () {
            checkAllGoogleConnections();
            checkAllOutlookConnections();
        });

        window.addEventListener('message', function (event) {
            if (event.data === 'eaol_auth_success' || event.data === 'eagc_auth_success') {
                checkAllGoogleConnections();
                checkAllOutlookConnections();
            }
        });

        /**
         * ---------- Init ----------
         */
        $perPageSelect.val(String(perPage));
        checkIsPro();
        loadWorkers();
    });
})(jQuery);
