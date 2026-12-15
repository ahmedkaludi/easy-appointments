/**
 * Easy Appointments - New Connections UI.
 * Plain jQuery, no build step, no React.
 *
 * A "connection" ties a Location + Service + Employee together with the
 * days of week / date range / time range it is bookable in.
 *
 * All reads/writes reuse the plugin's existing AJAX + REST endpoints:
 *   - GET                  ea_connections                    (list)
 *   - GET/POST/PUT/DELETE  ea_connection                     (single connection CRUD)
 *   - POST                 ea_delete_multiple_connections    (bulk delete)
 *   - POST                 <extend-connections REST route>   (bulk-extend connections
 *                          ending Dec 31 last year by one more year)
 *   - GET                  ea_locations / ea_services / ea_workers
 *                          (reference lists - pre-loaded server side into
 *                          eaNewConnectionsUI.cache, see class-ea-connections-new-ui.php)
 */
(function ($) {
    'use strict';

    $(function () {
        var $app = $('#ea-mnui-connections-app');

        if (!$app.length || typeof eaNewConnectionsUI === 'undefined') {
            return;
        }

        var cfg = eaNewConnectionsUI;
        var i18n = cfg.i18n;
        var cache = cfg.cache || {};

        var locations = cache.locations || [];
        var services = cache.services || [];
        var workers = cache.workers || [];

        var WEEK_DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        var connections = [];
        var searchTerm = '';
        var filterFromIso = '';
        var filterToIso = '';
        var sortBy = 'id';
        var sortDir = 'DESC';
        var editingId = null;
        var processingId = null;
        var isBulk = false;
        var ALLOWED_PER_PAGE = [10, 25, 50, 100];
        var storedPerPage = window.localStorage.getItem('ea-mnui-connections-per-page') || window.localStorage.getItem('ea-naui-per-page');
        var currentPage = 1;
        var perPage = typeof window.eaNormalizePerPage === 'function'
            ? window.eaNormalizePerPage(storedPerPage, ALLOWED_PER_PAGE, 10)
            : 10;

        var $tableBody = $('#ea-mnui-rows');
        var $emptyState = $('#ea-mnui-empty');
        var $statusMsg = $('#ea-mnui-status-msg');
        var $bulkDeleteBtn = $('.ea-mnui-delete-selected');
        var $paginationContainer = $('.ea-mnui-pagination-container');
        var $totalCount = $('#ea-mnui-total-count');
        var $perPageSelect = $('#ea-mnui-per-page-select');
        var $filterFrom = $('#ea-mnui-filter-from');
        var $filterTo = $('#ea-mnui-filter-to');
        var $filterClearDates = $('#ea-mnui-filter-clear-dates');

        var $drawer = $('#ea-mnui-drawer');
        var $drawerForm = $('#ea-mnui-drawer-form');
        var $drawerOverlay = $('#ea-mnui-drawer-overlay');
        var $drawerTitle = $('#ea-mnui-drawer-title');

        var $dayFrom = $('#ea-mnui-input-day_from');
        var $dayTo = $('#ea-mnui-input-day_to');
        var $isUnlimited = $('#ea-mnui-input-is_unlimited');
        var $repeatWeek = $('#ea-mnui-input-repeat_week');
        var $repeatCustomWrap = $('#ea-mnui-repeat-week-custom-wrap');
        var $repeatCustomInput = $('#ea-mnui-input-repeat_week_custom');

        jQuery.datepicker.setDefaults(jQuery.datepicker.regional[cfg.datepickerLocale] || {});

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
                }, 3500);
            }
        }
        function showScreenLoader() {
            $('#ea-screen-loader').css('display', 'flex');
        }

        function hideScreenLoader() {
            $('#ea-screen-loader').hide();
        }
        /**
         * ---------- Formatting helpers ----------
         */
        function timeFormatPattern() {
            return cfg.timeFormat === 'am-pm' ? 'hh:mm:ss A' : 'HH:mm:ss';
        }

        function formatDate(dateStr) {
            var m = moment(dateStr, 'YYYY-MM-DD');
            return m.isValid() ? m.format(cfg.dateFormat || 'YYYY-MM-DD') : dateStr;
        }

        function formatTime(timeStr) {
            var m = moment(timeStr, 'HH:mm:ss');
            return m.isValid() ? m.format(timeFormatPattern()) : timeStr;
        }

        function formatCancelTime(val) {
            if (!val) {
                return '';
            }
            var str = String(val).trim();
            if (!str || str === '0') {
                return '';
            }
            var parts = str.split(':');
            if (parts.length >= 2) {
                var h = parts[0];
                var m = parts[1];
                if (h.length === 1) {
                    h = '0' + h;
                }
                if (m.length === 1) {
                    m = '0' + m;
                }
                return h + ':' + m;
            }
            if (!isNaN(str)) {
                var num = parseInt(str, 10);
                return (num < 10 ? '0' + num : num) + ':00';
            }
            return str;
        }

        // Same timezone-safe "local date -> YYYY-MM-DD" conversion used by
        // the legacy React DatePicker fields.
        function isoDate(date) {
            var d = new Date(date.getTime());
            d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
            return d.toJSON().slice(0, 10);
        }

        function addDays(dateStr, days) {
            var d = new Date(dateStr);
            d.setDate(d.getDate() + days);
            return d;
        }

        function addYears(dateStr, years) {
            var d = new Date(dateStr);
            d.setFullYear(d.getFullYear() + years);
            return d;
        }

        function diffYears(fromStr, toStr) {
            var from = new Date(fromStr);
            var to = new Date(toStr);
            return to.getFullYear() - from.getFullYear();
        }

        function byId(list, id) {
            var found = null;

            $.each(list, function (i, item) {
                if (String(item.id) === String(id)) {
                    found = item;
                    return false;
                }
            });

            return found;
        }

        /**
         * ---------- Reference selects / chip groups ----------
         */
        function populateReferenceUi() {
            var $locationSelect = $('#ea-mnui-input-location');
            var $serviceSelect = $('#ea-mnui-input-service');
            var $workerSelect = $('#ea-mnui-input-worker');

            $.each(locations, function (i, row) {
                $locationSelect.append($('<option>').val(row.id).text(row.name));
            });

            $.each(services, function (i, row) {
                $serviceSelect.append($('<option>').val(row.id).text(row.name));
            });

            $.each(workers, function (i, row) {
                $workerSelect.append($('<option>').val(row.id).text(row.name));
            });

            buildChipGroup('#ea-mnui-bulk-locations', locations);
            buildChipGroup('#ea-mnui-bulk-services', services);
            buildChipGroup('#ea-mnui-bulk-workers', workers);
        }

        function buildChipGroup(selector, list) {
            var $wrap = $(selector);
            var html = '';

            $.each(list, function (i, row) {
                html += '<label class="ea-mnui-chip"><input type="checkbox" value="' + escapeHtml(row.id) + '">' +
                    '<span>' + escapeHtml(row.name) + '</span></label>';
            });

            $wrap.html(html);
        }

        $app.add($drawer).on('change', '.ea-mnui-chip input[type="checkbox"]', function () {
            $(this).closest('.ea-mnui-chip').toggleClass('is-checked', this.checked);
        });

        /**
         * ---------- Fetch + render list ----------
         */
        function loadConnections() {
            showNotice(i18n.loading, true);
            showScreenLoader();

            $.ajax({
                url: cfg.ajaxUrl,
                method: 'GET',
                dataType: 'json',
                data: { action: 'ea_connections', _wpnonce: cfg.restNonce }
            }).done(function (response) {
                connections = $.isArray(response) ? response : [];
                currentPage = 1;
                render();
                renderExtendBar();
                showNotice('');
                hideScreenLoader();
            }).fail(function () {
                showNotice(i18n.genericError);
                hideScreenLoader();
            });
        }

        function filteredSorted() {
            var term = searchTerm.trim().toLowerCase();

            var list = $.grep(connections, function (record) {
                return !!byId(locations, record.location) && !!byId(services, record.service) && !!byId(workers, record.worker);
            });

            if (filterFromIso || filterToIso) {
                list = $.grep(list, function (record) {
                    var connFrom = record.day_from || '';

                    if (filterFromIso) {
                        if (connFrom && connFrom < filterFromIso) {
                            return false;
                        }
                    }

                    if (filterToIso) {
                        if (connFrom && connFrom > filterToIso) {
                            return false;
                        }
                    }

                    return true;
                });
            }

            if (term) {
                list = $.grep(list, function (record) {
                    var loc = byId(locations, record.location);
                    var ser = byId(services, record.service);
                    var wrk = byId(workers, record.worker);

                    var haystack = [
                        record.id,
                        loc ? loc.name : '',
                        ser ? ser.name : '',
                        wrk ? wrk.name : '',
                        record.day_of_week,
                        record.cancel_time || ''
                    ].join(' ').toLowerCase();

                    return haystack.indexOf(term) !== -1;
                });
            }

            list.sort(function (a, b) {
                var av = sortBy === 'id' ? (parseInt(a.id, 10) || 0) : String(a[sortBy] || '').toLowerCase();
                var bv = sortBy === 'id' ? (parseInt(b.id, 10) || 0) : String(b[sortBy] || '').toLowerCase();

                if (av < bv) {
                    return sortDir === 'DESC' ? 1 : -1;
                }

                if (av > bv) {
                    return sortDir === 'DESC' ? -1 : 1;
                }

                return 0;
            });

            return list;
        }

        function connectionStatus(record) {
            var today = isoDate(new Date());

            if (String(record.is_working) !== '1') {
                return { badge: 'ea-mnui-badge-not-working', label: i18n.notWorking, statusClass: 'ea-mnui-row-not-working' };
            }

            if (record.day_from && today < record.day_from) {
                return { badge: 'ea-mnui-badge-scheduled', label: i18n.scheduled || 'Scheduled', statusClass: 'ea-mnui-row-scheduled' };
            }

            if (record.day_to && today > record.day_to) {
                return { badge: 'ea-mnui-badge-inactive', label: i18n.expired || 'Expired', statusClass: 'ea-mnui-row-expired' };
            }

            return { badge: 'ea-mnui-badge-working', label: i18n.working, statusClass: 'ea-mnui-row-working' };
        }

        function renderPagination(totalCount) {
            var totalPages = Math.ceil(totalCount / perPage);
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

        function renderTotalCount(totalCount, pageLength) {
            if (typeof window.eaRenderTotalCount === 'function') {
                window.eaRenderTotalCount({
                    container: $paginationContainer,
                    countEl: $totalCount,
                    currentPage: currentPage,
                    perPage: perPage,
                    pageLength: pageLength,
                    totalRecords: totalCount,
                    showingSingle: i18n.showingSingle || 'Showing %d connection',
                    showingRange: i18n.showingRange || 'Showing %1$d–%2$d of %3$d connections'
                });
            }
        }

        function render() {
            var list = filteredSorted();

            $tableBody.empty();

            if (!list.length) {
                $emptyState.show();
                $('#ea-mnui-pagination').empty();
                renderTotalCount(0, 0);
                checkBulkButton();
                return;
            }

            $emptyState.hide();

            var totalPages = Math.max(1, Math.ceil(list.length / perPage));
            if (currentPage > totalPages) {
                currentPage = totalPages;
            }
            if (currentPage < 1) {
                currentPage = 1;
            }

            var startIndex = (currentPage - 1) * perPage;
            var endIndex = startIndex + perPage;
            var pageRecords = list.slice(startIndex, endIndex);

            $.each(pageRecords, function (index, row) {
                $tableBody.append(buildRow(row));
            });

            renderPagination(list.length);
            renderTotalCount(list.length, pageRecords.length);
            checkBulkButton();
        }

        function buildRow(row) {
            var isProcessing = processingId !== null && String(processingId) === String(row.id);
            var status = connectionStatus(row);

            var loc = byId(locations, row.location);
            var ser = byId(services, row.service);
            var wrk = byId(workers, row.worker);

            var days = row.day_of_week ? row.day_of_week.split(',') : [];
            var dayBadges = '';
            $.each(days, function (i, day) {
                dayBadges += '<span class="ea-mnui-day-badge">' + escapeHtml(day) + '</span>';
            });

            var cancelBeforeHtml = '—';
            if (row.cancel_time && $.trim(row.cancel_time) !== '' && $.trim(row.cancel_time) !== '0' && $.trim(row.cancel_time) !== '00:00' && $.trim(row.cancel_time) !== '00:00:00') {
                cancelBeforeHtml = '<span class="ea-mnui-cell-text" style="font-weight:600;">' + escapeHtml(formatCancelTime(row.cancel_time)) + '</span>';
            } else if (cfg.globalCancelTime && $.trim(cfg.globalCancelTime) !== '' && $.trim(cfg.globalCancelTime) !== '0' && $.trim(cfg.globalCancelTime) !== '00:00' && $.trim(cfg.globalCancelTime) !== '00:00:00') {
                cancelBeforeHtml = '<span class="ea-mnui-cell-text" style="color:var(--ea-text-muted);" title="' + escapeHtml(i18n.globalDefault || 'Global default') + '">' + escapeHtml(formatCancelTime(cfg.globalCancelTime)) + ' <span style="font-size:11px;">(' + escapeHtml(i18n.defaultLabel || 'default') + ')</span></span>';
            }

            var $row = $(
                '<tr class="ea-mnui-row ' + escapeHtml(status.statusClass) + '" data-id="' + escapeHtml(row.id) + '">' +
                    '<td class="ea-mnui-col-check">' +
                        '<input type="checkbox" class="ea-mnui-row-check" data-id="' + escapeHtml(row.id) + '">' +
                    '</td>' +
                    '<td>' + escapeHtml(row.id) + '</td>' +
                    '<td class="ea-mnui-col-connection">' +
                        '<div class="ea-mnui-connection-lines">' +
                            '<span class="ea-mnui-connection-location">' + escapeHtml(loc.name) + '</span>' +
                            '<span class="ea-mnui-connection-sub">' + escapeHtml(ser.name) + '</span>' +
                            '<span class="ea-mnui-connection-sub">' + escapeHtml(wrk.name) + '</span>' +
                        '</div>' +
                    '</td>' +
                    '<td>' + escapeHtml(row.slot_count) + '</td>' +
                    '<td><div class="ea-mnui-day-badges">' + dayBadges + '</div></td>' +
                    '<td>' +
                        '<span class="ea-mnui-cell-label">' + escapeHtml(i18n.startsAt) + '</span>' +
                        '<span class="ea-mnui-cell-text">' + escapeHtml(formatTime(row.time_from)) + '</span>' +
                        '<span class="ea-mnui-cell-label">' + escapeHtml(i18n.endsAt) + '</span>' +
                        '<span class="ea-mnui-cell-text">' + escapeHtml(formatTime(row.time_to)) + '</span>' +
                    '</td>' +
                    '<td>' +
                        '<span class="ea-mnui-cell-label">' + escapeHtml(i18n.activeFrom) + '</span>' +
                        '<span class="ea-mnui-cell-text">' + escapeHtml(formatDate(row.day_from)) + '</span>' +
                        '<span class="ea-mnui-cell-label">' + escapeHtml(i18n.to) + '</span>' +
                        '<span class="ea-mnui-cell-text">' + (row.day_from && row.day_to && diffYears(row.day_from, row.day_to) >= 10 ? '∞ (Infinite)' : escapeHtml(formatDate(row.day_to))) + '</span>' +
                    '</td>' +
                    '<td>' + cancelBeforeHtml + '</td>' +
                    '<td>' +
                        '<span class="ea-mnui-badge ' + status.badge + '">' + escapeHtml(status.label) + '</span>' +
                    '</td>' +
                    '<td class="ea-mnui-col-actions">' +
                        '<button type="button" class="ea-mnui-icon-btn ea-mnui-edit" title="' + escapeHtml(i18n.edit) + '">' +
                            '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>' +
                        '</button>' +
                        '<button type="button" class="ea-mnui-icon-btn ea-mnui-clone" title="' + escapeHtml(i18n.clone) + '">' +
                            '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>' +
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
         * ---------- Bulk selection (row delete) ----------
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

            window.eaConfirm({
                title: (i18n.deleteConnections || 'Delete Connections'),
                message: i18n.confirmDeleteSelected.replace('%d', ids.length),
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    showScreenLoader();
                    var url = cfg.ajaxUrl + '?action=ea_delete_multiple_connections&_wpnonce=' + encodeURIComponent(cfg.restNonce);

                    $.ajax({
                        url: url,
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ ids: ids })
                    }).done(function () {
                        showNotice(i18n.deletedSuccess);
                        loadConnections();
                    }).fail(function () {
                        showNotice(i18n.genericError);
                        hideScreenLoader();
                    });
                }
            });
        });

        $app.on('click', '.ea-mnui-delete-expired-no-app', function (e) {
            e.preventDefault();

            var $btn = $(this);
            if ($btn.is('[disabled]') || $btn.hasClass('is-loading')) {
                return;
            }

            showScreenLoader();

            // First check how many expired connections with no appointment exist
            $.ajax({
                url: cfg.ajaxUrl,
                method: 'POST',
                dataType: 'json',
                data: {
                    action: 'ea_delete_expired_connections_no_appointments',
                    action_type: 'check',
                    _wpnonce: cfg.restNonce
                }
            }).done(function (res) {
                hideScreenLoader();

                if (!res || !res.success) {
                    var errMsg = (res && res.data && res.data.message) ? res.data.message : i18n.genericError;
                    showNotice(errMsg);
                    return;
                }

                var count = res.data ? parseInt(res.data.count, 10) : 0;
                var ids = (res.data && res.data.ids) ? res.data.ids : [];

                if (count <= 0) {
                    showNotice(i18n.noExpiredNoAppFound || 'No expired connections with no appointment found.');
                    return;
                }

                var confirmMsg = (i18n.confirmDeleteExpiredNoApp || 'Are you sure you want to delete %d expired connection(s) with no appointment? This action cannot be undone.')
                    .replace('%d', count);

                window.eaConfirm({
                    title: (i18n.deleteExpiredConnections || 'Delete Expired Connections'),
                    message: confirmMsg,
                    confirmLabel: (i18n.delete || 'Delete'),
                    cancelLabel: (i18n.cancel || 'Cancel'),
                    isDanger: true,
                    onConfirm: function () {
                        showScreenLoader();

                        $.ajax({
                            url: cfg.ajaxUrl,
                            method: 'POST',
                            dataType: 'json',
                            data: {
                                action: 'ea_delete_expired_connections_no_appointments',
                                action_type: 'delete',
                                ids: ids,
                                _wpnonce: cfg.restNonce
                            }
                        }).done(function (delRes) {
                            hideScreenLoader();

                            if (delRes && delRes.success) {
                                var delCount = delRes.data ? parseInt(delRes.data.count, 10) : count;
                                var succMsg = (delRes.data && delRes.data.message)
                                    ? delRes.data.message
                                    : (i18n.deleteExpiredNoAppSuccess || '%d expired connection(s) with no appointment deleted successfully.').replace('%d', delCount);

                                showNotice(succMsg);
                                loadConnections();
                            } else {
                                var err = (delRes && delRes.data && delRes.data.message) ? delRes.data.message : i18n.genericError;
                                showNotice(err);
                            }
                        }).fail(function (xhr) {
                            hideScreenLoader();
                            var err = i18n.genericError;
                            if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                                err = xhr.responseJSON.data.message;
                            }
                            showNotice(err);
                        });
                    }
                });
            }).fail(function (xhr) {
                hideScreenLoader();
                var err = i18n.genericError;
                if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    err = xhr.responseJSON.data.message;
                }
                showNotice(err);
            });
        });

        /**
         * ---------- Search + sort + filters ----------
         */
        $app.on('keyup change', '#ea-mnui-search', function () {
            searchTerm = $(this).val() || '';
            currentPage = 1;
            render();
        });

        $app.on('change', '#ea-mnui-per-page-select', function () {
            perPage = typeof window.eaNormalizePerPage === 'function'
                ? window.eaNormalizePerPage($(this).val(), ALLOWED_PER_PAGE, 10)
                : 10;
            window.localStorage.setItem('ea-mnui-connections-per-page', perPage);
            currentPage = 1;
            render();
        });

        function initFilterDatepickers() {
            var regional = jQuery.datepicker.regional[cfg.datepickerLocale] || {};
            var dateFormat = regional.dateFormat || 'yy-mm-dd';

            $filterFrom.datepicker({
                dateFormat: dateFormat,
                changeMonth: true,
                changeYear: true,
                yearRange: 'c-15:c+15',
                beforeShow: function (input, inst) {
                    inst.dpDiv.addClass('ea-mnui-datepicker-popup').removeClass('ea-timepicker-only');
                },
                onSelect: function (dateText, inst) {
                    var dateObj = $filterFrom.datepicker('getDate');
                    filterFromIso = dateObj ? isoDate(dateObj) : '';
                    $filterTo.datepicker('option', 'minDate', dateObj || null);
                    updateClearDatesBtn();
                    currentPage = 1;
                    render();
                }
            });

            $filterTo.datepicker({
                dateFormat: dateFormat,
                changeMonth: true,
                changeYear: true,
                yearRange: 'c-15:c+15',
                beforeShow: function (input, inst) {
                    inst.dpDiv.addClass('ea-mnui-datepicker-popup').removeClass('ea-timepicker-only');
                },
                onSelect: function (dateText, inst) {
                    var dateObj = $filterTo.datepicker('getDate');
                    filterToIso = dateObj ? isoDate(dateObj) : '';
                    $filterFrom.datepicker('option', 'maxDate', dateObj || null);
                    updateClearDatesBtn();
                    currentPage = 1;
                    render();
                }
            });

            function updateClearDatesBtn() {
                if (filterFromIso || filterToIso || $filterFrom.val() || $filterTo.val()) {
                    $filterClearDates.show();
                } else {
                    $filterClearDates.hide();
                }
            }

            $filterClearDates.on('click', function (e) {
                e.preventDefault();
                filterFromIso = '';
                filterToIso = '';
                $filterFrom.val('').datepicker('setDate', null).datepicker('option', 'maxDate', null);
                $filterTo.val('').datepicker('setDate', null).datepicker('option', 'minDate', null);
                $filterClearDates.hide();
                currentPage = 1;
                render();
            });
        }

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

            currentPage = 1;
            render();
        });

        $app.on('click', '.ea-mnui-page-btn', function (e) {
            e.preventDefault();
            var page = parseInt($(this).data('page'), 10);
            if (page && page !== currentPage) {
                currentPage = page;
                render();
            }
        });

        $app.on('click', '.ea-mnui-refresh', function (e) {
            e.preventDefault();
            loadConnections();
        });

        /**
         * ---------- Extend connections ----------
         */
        /**
         * ---------- Extend connections ----------
         */
        function getExpiredConnections() {
            var today = isoDate(new Date());

            return $.grep(connections, function (record) {
                if (!byId(locations, record.location) || !byId(services, record.service) || !byId(workers, record.worker)) {
                    return false;
                }

                if (record.day_to) {
                    var isFarFuture = diffYears(record.day_from, record.day_to) >= 10;
                    if (!isFarFuture && today > record.day_to) {
                        return true;
                    }
                }
                return false;
            });
        }

        function renderExtendBar() {
            if (!cfg.extendUrl) {
                $('.ea-mnui-extend-bar').hide();
                return;
            }

            var expired = getExpiredConnections();
            var count = expired.length;

            if (count === 0) {
                $('.ea-mnui-extend-bar').hide();
            } else if (count === 1) {
                $('.ea-mnui-extend-bar').show();
                $('#ea-mnui-extend-info').html('<strong>' + (i18n.oneConnExpired || '1 connection has expired') + '</strong>' + (i18n.andRequiresEndDateExt || ' and requires an end date extension to remain active.'));
                $('.ea-mnui-extend-connections').removeClass('ea-mnui-btn-disabled').prop('disabled', false).css('opacity', '1');
            } else {
                $('.ea-mnui-extend-bar').show();
                $('#ea-mnui-extend-info').html('<strong>' + count + (i18n.connsHaveExpired || ' connections have expired') + '</strong>' + (i18n.andRequireEndDateExt || ' and require an end date extension to remain active.'));
                $('.ea-mnui-extend-connections').removeClass('ea-mnui-btn-disabled').prop('disabled', false).css('opacity', '1');
            }
        }

        /**
         * ---------- Extend Connections Modal Popup ----------
         */
        var $extendModal = $('#ea-mnui-extend-modal');
        var $extendOverlay = $('#ea-mnui-extend-modal-overlay');
        var $extendSelectAll = $('#ea-mnui-extend-select-all');
        var $extendRows = $('#ea-mnui-extend-rows');
        var $extendEmpty = $('#ea-mnui-extend-empty');
        var $extendSelectedCount = $('#ea-mnui-extend-selected-count');

        function openExtendModal() {
            var expiredList = getExpiredConnections();
            $extendRows.empty();

            var nextYear = new Date().getFullYear() + 1;
            var defaultDateIso = nextYear + '-12-31';

            if (!expiredList.length) {
                $extendEmpty.show();
                $extendSelectedCount.text('');
            } else {
                $extendEmpty.hide();
                $.each(expiredList, function (i, row) {
                    var loc = byId(locations, row.location);
                    var ser = byId(services, row.service);
                    var wrk = byId(workers, row.worker);

                    var $tr = $(
                        '<tr data-id="' + escapeHtml(row.id) + '">' +
                            '<td class="ea-mnui-col-check">' +
                                '<input type="checkbox" class="ea-mnui-extend-row-check" data-id="' + escapeHtml(row.id) + '" checked>' +
                            '</td>' +
                            '<td>' + escapeHtml(row.id) + '</td>' +
                            '<td>' +
                                '<div class="ea-mnui-connection-lines">' +
                                    '<span class="ea-mnui-connection-location">' + escapeHtml(loc ? loc.name : '') + '</span>' +
                                    '<span class="ea-mnui-connection-sub">' + escapeHtml(ser ? ser.name : '') + ' / ' + escapeHtml(wrk ? wrk.name : '') + '</span>' +
                                '</div>' +
                            '</td>' +
                            '<td><span class="ea-mnui-badge ea-mnui-badge-inactive">' + escapeHtml(formatDate(row.day_to)) + '</span></td>' +
                            '<td>' +
                                '<input type="text" class="ea-mnui-date-input ea-mnui-row-date-input" data-id="' + escapeHtml(row.id) + '" autocomplete="off" readonly>' +
                            '</td>' +
                            '<td style="text-align: center;">' +
                                '<label style="cursor: pointer; font-size: 13px; display: inline-flex; align-items: center; gap: 4px;">' +
                                    '<input type="checkbox" class="ea-mnui-row-infinite-check" data-id="' + escapeHtml(row.id) + '">' +
                                    '<span style="font-size: 15px; font-weight: bold; color: #2563eb;">∞</span>' +
                                '</label>' +
                            '</td>' +
                        '</tr>'
                    );

                    $extendRows.append($tr);

                    var $rowDateInput = $tr.find('.ea-mnui-row-date-input');
                    $rowDateInput.val(formatDate(defaultDateIso)).data('iso', defaultDateIso);

                    $rowDateInput.datepicker({
                        dateFormat: (jQuery.datepicker.regional[cfg.datepickerLocale] || {}).dateFormat || 'yy-mm-dd',
                        changeMonth: true,
                        changeYear: true,
                        yearRange: 'c-15:c+15',
                        minDate: 0,
                        beforeShow: function (input, inst) {
                            inst.dpDiv.addClass('ea-mnui-datepicker-popup').removeClass('ea-timepicker-only');
                        },
                        onSelect: function (dateText, inst) {
                            var dateObj = $rowDateInput.datepicker('getDate');
                            if (dateObj) {
                                $rowDateInput.data('iso', isoDate(dateObj));
                            }
                        }
                    });
                    $rowDateInput.datepicker('setDate', new Date(defaultDateIso));
                });
            }

            $extendSelectAll.prop('checked', expiredList.length > 0);
            updateExtendSelectedCount();

            $extendOverlay.addClass('is-open');
            $extendModal.addClass('is-open');
        }

        function closeExtendModal() {
            $extendOverlay.removeClass('is-open');
            $extendModal.removeClass('is-open');
        }

        function updateExtendSelectedCount() {
            var total = $('.ea-mnui-extend-row-check').length;
            var checked = $('.ea-mnui-extend-row-check:checked').length;
            $extendSelectedCount.text(checked + (i18n.of || ' of ') + total + (i18n.selected || ' selected'));
            $extendSelectAll.prop('checked', total > 0 && checked === total);
        }

        // Toggle per-row Infinite checkbox
        $(document).on('change', '.ea-mnui-row-infinite-check', function () {
            var $check = $(this);
            var $row = $check.closest('tr');
            var $rowDateInput = $row.find('.ea-mnui-row-date-input');

            if ($check.is(':checked')) {
                var todayIso = isoDate(new Date());
                var infiniteIso = isoDate(addYears(todayIso, 50));
                $rowDateInput.data('previous-iso', $rowDateInput.data('iso') || isoDate(new Date()));
                $rowDateInput.val(i18n.infinite || '∞ (Infinite)').data('iso', infiniteIso).prop('disabled', true).css('opacity', '0.5');
            } else {
                var restoredIso = $rowDateInput.data('previous-iso') || isoDate(new Date());
                $rowDateInput.prop('disabled', false).css('opacity', '1');
                $rowDateInput.val(formatDate(restoredIso)).data('iso', restoredIso);
                $rowDateInput.datepicker('setDate', new Date(restoredIso));
            }
        });

        $app.on('click', '.ea-mnui-extend-connections', function (e) {
            e.preventDefault();
            if (!cfg.extendUrl || $(this).hasClass('ea-mnui-btn-disabled')) {
                return;
            }
            openExtendModal();
        });

        $('#ea-mnui-extend-modal-close, .ea-mnui-extend-modal-cancel, #ea-mnui-extend-modal-overlay').on('click', function (e) {
            e.preventDefault();
            closeExtendModal();
        });

        $extendSelectAll.on('change', function () {
            $('.ea-mnui-extend-row-check').prop('checked', $(this).prop('checked'));
            updateExtendSelectedCount();
        });

        $(document).on('change', '.ea-mnui-extend-row-check', function () {
            updateExtendSelectedCount();
        });

        $('#ea-mnui-extend-form').on('submit', function (e) {
            e.preventDefault();

            var selectedConnections = [];
            $('.ea-mnui-extend-row-check:checked').each(function () {
                var $row = $(this).closest('tr');
                var id = $(this).data('id');
                var $dateInput = $row.find('.ea-mnui-row-date-input');
                var targetIso = $dateInput.data('iso');

                if (!targetIso) {
                    var dateObj = $dateInput.datepicker('getDate');
                    targetIso = dateObj ? isoDate(dateObj) : $dateInput.val();
                }

                selectedConnections.push({
                    id: id,
                    day_to: targetIso
                });
            });

            if (!selectedConnections.length) {
                window.alert(i18n.pleaseSelectOneConnToExt || 'Please select at least one connection to extend.');
                return;
            }

            var $btn = $('.ea-mnui-extend-modal-submit');
            $btn.prop('disabled', true).text(i18n.extending || 'Extending...');
            showScreenLoader();

            var url = cfg.extendUrl + (cfg.extendUrl.indexOf('?') === -1 ? '?' : '&') + '_wpnonce=' + encodeURIComponent(cfg.restNonce);

            $.ajax({
                url: url,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    connections: selectedConnections
                })
            }).done(function (response) {
                closeExtendModal();
                var msg = (typeof response === 'string' ? response : (response && response.message)) || ((i18n.successExtended || 'Successfully extended ') + selectedConnections.length + (i18n.connectionS || ' connection(s)'));
                showNotice(msg);
                loadConnections();
            }).fail(function () {
                showNotice(i18n.genericError);
                hideScreenLoader();
            }).always(function () {
                $btn.prop('disabled', false).text(i18n.extendSelConns || 'Extend Selected Connections');
            });
        });

        /**
         * ---------- Days of week chip group ----------
         */
        function getSelectedDays() {
            var selected = [];

            $('#ea-mnui-days-of-week input:checked').each(function () {
                selected.push($(this).val());
            });

            // Keep them ordered Monday -> Sunday regardless of click order,
            // matching the legacy React field's orderBy(['id'], ['asc']).
            selected.sort(function (a, b) {
                return WEEK_DAYS.indexOf(a) - WEEK_DAYS.indexOf(b);
            });

            return selected;
        }

        function setSelectedDays(days) {
            var list = days ? days.split(',') : [];

            $('#ea-mnui-days-of-week input').each(function () {
                var checked = $.inArray($(this).val(), list) !== -1;
                $(this).prop('checked', checked);
                $(this).closest('.ea-mnui-chip').toggleClass('is-checked', checked);
            });
        }

        /**
         * ---------- Repeat weeks ----------
         */
        $repeatWeek.on('change', function () {
            var val = $(this).val();
            var isCustom = val === 'custom';
            var isTomorrowOnly = val === '-1';

            $repeatCustomWrap.toggle(isCustom);

            if (isCustom && !$repeatCustomInput.val()) {
                $repeatCustomInput.val('3');
            }

            // "Tomorrow Only" mode: auto-select all days, set infinite date range, lock fields.
            if (isTomorrowOnly) {
                applyTomorrowOnlyLock();
            } else {
                removeTomorrowOnlyLock();
            }
        });

        /**
         * Lock down fields for "Tomorrow Only" mode.
         */
        function applyTomorrowOnlyLock() {
            // Select all days of week and disable the chips
            $('#ea-mnui-days-of-week input').each(function () {
                $(this).prop('checked', true).prop('disabled', true);
                $(this).closest('.ea-mnui-chip').addClass('is-checked');
            });

            // Set date range: today → infinite, lock fields
            var today = isoDate(new Date());
            setDayFrom(today);
            applyUnlimitedEndDate(today);
            $isUnlimited.prop('checked', true).prop('disabled', true);
            $dayFrom.prop('disabled', true);
            $dayFrom.datepicker('disable');
            toggleDayToDisabled(true);

            // Show helper text
            if (!$('#ea-mnui-tomorrow-only-note').length) {
                $('#ea-mnui-days-of-week').after(
                    '<div id="ea-mnui-tomorrow-only-note" style="margin-top:6px;color:#2563eb;font-size:13px;font-style:italic;">' +
                    '📅 ' + escapeHtml(i18n.tomorrowOnlyNote || 'Customers can only book appointments for tomorrow\'s date.') +
                    '</div>'
                );
            }
        }

        /**
         * Remove "Tomorrow Only" field locks.
         */
        function removeTomorrowOnlyLock() {
            // Re-enable days of week chips
            $('#ea-mnui-days-of-week input').prop('disabled', false);

            // Re-enable date range fields
            $isUnlimited.prop('disabled', false);
            $dayFrom.prop('disabled', false);
            $dayFrom.datepicker('enable');

            if (!$isUnlimited.is(':checked')) {
                toggleDayToDisabled(false);
            }

            // Remove helper text
            $('#ea-mnui-tomorrow-only-note').remove();
        }

        function getRepeatWeekValue() {
            if ($repeatWeek.val() === '-1') {
                return -1;
            }

            if ($repeatWeek.val() === 'custom') {
                var custom = parseInt($repeatCustomInput.val(), 10);
                return custom >= 3 ? custom : 3;
            }

            return parseInt($repeatWeek.val(), 10) || 0;
        }

        function setRepeatWeekValue(value) {
            var num = parseInt(value, 10) || 0;

            if (num === -1) {
                $repeatWeek.val('-1');
                $repeatCustomWrap.hide();
                $repeatCustomInput.val('');
                applyTomorrowOnlyLock();
            } else if (num === 0 || num === 2) {
                $repeatWeek.val(String(num));
                $repeatCustomWrap.hide();
                $repeatCustomInput.val('');
                removeTomorrowOnlyLock();
            } else {
                $repeatWeek.val('custom');
                $repeatCustomWrap.show();
                $repeatCustomInput.val(num >= 3 ? num : 3);
                removeTomorrowOnlyLock();
            }
        }

        /**
         * ---------- Date range (jQuery UI datepicker) ----------
         */
        function toggleDayToDisabled(disabled) {
            $dayTo.prop('disabled', !!disabled);
            if (disabled) {
                $dayTo.datepicker('disable');
            } else {
                $dayTo.datepicker('enable');
            }
        }

        function initDatepickers() {
            $dayFrom.datepicker({
                dateFormat: (jQuery.datepicker.regional[cfg.datepickerLocale] || {}).dateFormat,
                changeMonth: true,
                changeYear: true,
                yearRange: 'c-15:c+15',
                minDate: 0,
                beforeShow: function (input, inst) {
                    inst.dpDiv.addClass('ea-mnui-datepicker-popup').removeClass('ea-timepicker-only');
                },
                onSelect: function (dateText, inst) {
                    var fromDate = $dayFrom.datepicker('getDate');
                    var fromIso = isoDate(fromDate);
                    $dayFrom.data('iso', fromIso);

                    $dayTo.datepicker('option', 'minDate', fromDate || 0);

                    if ($isUnlimited.is(':checked')) {
                        applyUnlimitedEndDate(fromIso);
                        return;
                    }

                    var toIso = $dayTo.val() ? isoDate($dayTo.datepicker('getDate')) : '';

                    if (!toIso || toIso <= fromIso) {
                        setDayTo(isoDate(addDays(fromIso, 1)));
                    }

                    maybeAutoDetectUnlimited();
                }
            }).datepicker('hide').trigger('blur');

            $dayTo.datepicker({
                dateFormat: (jQuery.datepicker.regional[cfg.datepickerLocale] || {}).dateFormat,
                changeMonth: true,
                changeYear: true,
                yearRange: 'c-15:c+15',
                minDate: 0,
                beforeShow: function (input, inst) {
                    inst.dpDiv.addClass('ea-mnui-datepicker-popup').removeClass('ea-timepicker-only');
                },
                onSelect: function () {
                    $dayTo.data('iso', isoDate($dayTo.datepicker('getDate')));
                    maybeAutoDetectUnlimited();
                }
            }).datepicker('hide').trigger('blur');
        }

        function initTimepickers() {
            var $timeFrom = $('#ea-mnui-input-time_from');
            var $timeTo = $('#ea-mnui-input-time_to');
            var $cancelTime = $('#ea-mnui-input-cancel_time');
            if ($.fn.timepicker) {
                var opts = {
                    timeOnly: true,
                    timeFormat: 'HH:mm:ss',
                    showSecond: true,
                    controlType: 'select',
                    oneLine: true,
                    beforeShow: function() {
                        setTimeout(function() {
                            $('#ui-datepicker-div').addClass('ea-timepicker-only');
                        }, 0);
                    }
                };
                $timeFrom.timepicker(opts);
                $timeTo.timepicker(opts);

                var cancelOpts = {
                    timeOnly: true,
                    timeFormat: 'HH:mm',
                    showSecond: false,
                    controlType: 'select',
                    oneLine: true,
                    beforeShow: function() {
                        setTimeout(function() {
                            $('#ui-datepicker-div').addClass('ea-timepicker-only');
                        }, 0);
                    }
                };
                $cancelTime.timepicker(cancelOpts);
            }
        }

        function setDayFrom(iso) {
            $dayFrom.val(iso ? formatDate(iso) : '');
            $dayFrom.data('iso', iso);
            var dateObj = iso ? new Date(iso) : null;
            $dayFrom.datepicker('setDate', dateObj);
            if (dateObj) {
                $dayTo.datepicker('option', 'minDate', dateObj);
            }
        }

        function setDayTo(iso) {
            $dayTo.val(iso ? formatDate(iso) : '');
            $dayTo.data('iso', iso);
            $dayTo.datepicker('setDate', iso ? new Date(iso) : null);
        }

        function getDayFromIso() {
            return $dayFrom.data('iso') || '';
        }

        function getDayToIso() {
            return $dayTo.data('iso') || '';
        }

        function applyUnlimitedEndDate(fromIso) {
            if (!fromIso) {
                return;
            }

            setDayTo(isoDate(addYears(fromIso, 50)));
        }

        function maybeAutoDetectUnlimited() {
            var fromIso = getDayFromIso();
            var toIso = getDayToIso();

            if (!fromIso || !toIso) {
                return;
            }

            var isFarFuture = diffYears(fromIso, toIso) >= 10;
            $isUnlimited.prop('checked', isFarFuture);
            toggleDayToDisabled(isFarFuture);
        }

        $isUnlimited.on('change', function () {
            var fromIso = getDayFromIso();
            var checked = $(this).is(':checked');

            toggleDayToDisabled(checked);

            if (!fromIso) {
                return;
            }

            if (checked) {
                applyUnlimitedEndDate(fromIso);
            } else {
                setDayTo(isoDate(addDays(fromIso, 1)));
            }
        });

        /**
         * ---------- Time range ----------
         */
        function timeToMinutes(val) {
            if (!val) {
                return 0;
            }
            var parts = val.split(':');
            var h = parseInt(parts[0], 10) || 0;
            var m = parseInt(parts[1], 10) || 0;
            return (h * 60) + m;
        }

        function timeFieldErrorCheck() {
            var from = $('#ea-mnui-input-time_from').val();
            var to = $('#ea-mnui-input-time_to').val();

            if (!from || !to) {
                return;
            }

            var fromMinutes = timeToMinutes(from);
            var toMinutes = timeToMinutes(to);
            var invalid = toMinutes <= fromMinutes;
            var errorMsg = i18n.timeOrderError || 'End time must be after start time.';

            if (!invalid) {
                var connDuration = toMinutes - fromMinutes;
                if (!isBulk) {
                    var serviceId = $('#ea-mnui-input-service').val();
                    if (serviceId) {
                        var service = byId(services, serviceId);
                        if (service && service.duration) {
                            var sDur = parseInt(service.duration, 10) || 0;
                            if (sDur > 0 && connDuration < sDur) {
                                invalid = true;
                                errorMsg = (i18n.connDurationLessThanService || 'Connection duration (%1$d min) must be greater than or equal to service duration (%2$d min).')
                                    .replace('%1$d', connDuration)
                                    .replace('%2$d', sDur);
                            }
                        }
                    }
                } else {
                    var selectedServices = checkedValues('#ea-mnui-bulk-services');
                    var invalidNames = [];
                    $.each(selectedServices, function (i, sId) {
                        var s = byId(services, sId);
                        if (s && s.duration) {
                            var sDur = parseInt(s.duration, 10) || 0;
                            if (sDur > 0 && connDuration < sDur) {
                                invalidNames.push(s.name + ' (' + sDur + ' min)');
                            }
                        }
                    });
                    if (invalidNames.length) {
                        invalid = true;
                        errorMsg = (i18n.connDurationLessThanServices || 'Connection duration (%1$d min) is shorter than duration for: %2$s.')
                            .replace('%1$d', connDuration)
                            .replace('%2$s', invalidNames.join(', '));
                    }
                }
            }

            $('#ea-mnui-input-time_from').closest('.ea-mnui-field').toggleClass('has-error', invalid);
            $('#ea-mnui-input-time_to').closest('.ea-mnui-field').toggleClass('has-error', invalid);
            $('#ea-mnui-time-to-error').text(errorMsg);
        }

        $drawerForm.on('change', '#ea-mnui-input-time_from, #ea-mnui-input-time_to, #ea-mnui-input-service, #ea-mnui-bulk-services input', timeFieldErrorCheck);
        $drawerForm.on('blur', '#ea-mnui-input-time_from, #ea-mnui-input-time_to', function () {
            var val = $(this).val();
            var formatted = formatTimeTo24h(val);
            $(this).val(formatted);
            timeFieldErrorCheck();
        });
        $drawerForm.on('blur', '#ea-mnui-input-cancel_time', function () {
            var val = $.trim($(this).val());
            if (val) {
                $(this).val(formatCancelTime(val));
            }
        });

        /**
         * ---------- Add / Edit / Delete ----------
         */
        function clearErrors() {
            $drawerForm.find('.ea-mnui-field').removeClass('has-error');
            $('#ea-mnui-time-to-error').text(i18n.timeOrderError || 'End time must be after start time.');
        }

        function fieldValidationOk() {
            clearErrors();
            var ok = true;

            function fail($field) {
                $field.closest('.ea-mnui-field').addClass('has-error');
                ok = false;
            }

            if (isBulk) {
                if (!$('#ea-mnui-bulk-locations input:checked').length) {
                    fail($('#ea-mnui-bulk-locations'));
                }
                if (!$('#ea-mnui-bulk-services input:checked').length) {
                    fail($('#ea-mnui-bulk-services'));
                }
                if (!$('#ea-mnui-bulk-workers input:checked').length) {
                    fail($('#ea-mnui-bulk-workers'));
                }
            } else {
                if (!$('#ea-mnui-input-location').val()) {
                    fail($('#ea-mnui-input-location'));
                }
                if (!$('#ea-mnui-input-service').val()) {
                    fail($('#ea-mnui-input-service'));
                }
                if (!$('#ea-mnui-input-worker').val()) {
                    fail($('#ea-mnui-input-worker'));
                }
            }

            var slotCount = parseInt($('#ea-mnui-input-slot_count').val(), 10);
            if (!slotCount || slotCount < 1) {
                fail($('#ea-mnui-input-slot_count'));
            }

            if ($repeatWeek.val() !== '-1' && !getSelectedDays().length) {
                fail($('#ea-mnui-days-of-week'));
            }

            if ($repeatWeek.val() === 'custom') {
                var customVal = parseInt($repeatCustomInput.val(), 10);
                if (!customVal || customVal < 3) {
                    fail($repeatCustomInput);
                }
            }

            if (!getDayFromIso()) {
                fail($dayFrom);
            }

            if (!getDayToIso()) {
                fail($dayTo);
            }

            var $timeFromInput = $('#ea-mnui-input-time_from');
            var $timeToInput = $('#ea-mnui-input-time_to');
            $timeFromInput.val(formatTimeTo24h($timeFromInput.val()));
            $timeToInput.val(formatTimeTo24h($timeToInput.val()));

            var timeFrom = $timeFromInput.val();
            var timeTo = $timeToInput.val();

            if (!timeFrom) {
                fail($timeFromInput);
            }

            if (!timeTo) {
                fail($timeToInput);
            }

            if (timeFrom && timeTo) {
                var fromMinutes = timeToMinutes(timeFrom);
                var toMinutes = timeToMinutes(timeTo);

                if (toMinutes <= fromMinutes) {
                    fail($timeFromInput);
                    fail($timeToInput);
                    $('#ea-mnui-time-to-error').text(i18n.timeOrderError || 'End time must be after start time.');
                } else {
                    var connDuration = toMinutes - fromMinutes;
                    if (!isBulk) {
                        var serviceId = $('#ea-mnui-input-service').val();
                        if (serviceId) {
                            var service = byId(services, serviceId);
                            if (service && service.duration) {
                                var sDur = parseInt(service.duration, 10) || 0;
                                if (sDur > 0 && connDuration < sDur) {
                                    fail($timeFromInput);
                                    fail($timeToInput);
                                    var errMsg = (i18n.connDurationLessThanService || 'Connection duration (%1$d min) must be greater than or equal to service duration (%2$d min).')
                                        .replace('%1$d', connDuration)
                                        .replace('%2$d', sDur);
                                    $('#ea-mnui-time-to-error').text(errMsg);
                                    showNotice(errMsg, true);
                                }
                            }
                        }
                    } else {
                        var selectedServices = checkedValues('#ea-mnui-bulk-services');
                        var invalidNames = [];
                        $.each(selectedServices, function (i, sId) {
                            var s = byId(services, sId);
                            if (s && s.duration) {
                                var sDur = parseInt(s.duration, 10) || 0;
                                if (sDur > 0 && connDuration < sDur) {
                                    invalidNames.push(s.name + ' (' + sDur + ' min)');
                                }
                            }
                        });
                        if (invalidNames.length) {
                            fail($timeFromInput);
                            fail($timeToInput);
                            fail($('#ea-mnui-bulk-services'));
                            var bulkErrMsg = (i18n.connDurationLessThanServices || 'Connection duration (%1$d min) is shorter than duration for: %2$s.')
                                .replace('%1$d', connDuration)
                                .replace('%2$s', invalidNames.join(', '));
                            $('#ea-mnui-time-to-error').text(bulkErrMsg);
                            showNotice(bulkErrMsg, true);
                        }
                    }
                }
            }

            var $cancelInput = $('#ea-mnui-input-cancel_time');
            var cancelVal = $.trim($cancelInput.val());
            if (cancelVal) {
                var validCancel = /^\d{1,3}(:\d{1,2})?$/.test(cancelVal);
                if (!validCancel) {
                    fail($cancelInput);
                }
            }

            return ok;
        }

        // Native <input type="time" step="1"> stores/returns "HH:mm:ss".
        function withSeconds(value) {
            if (!value) {
                return '';
            }

            return value.length === 5 ? value + ':00' : value;
        }

        function formatTimeTo24h(val) {
            if (!val) {
                return '';
            }
            val = val.trim();
            var isPm = false;
            var isAm = false;
            if (/[ap]m/i.test(val)) {
                isPm = /pm/i.test(val);
                isAm = /am/i.test(val);
                val = val.replace(/[ap]m/i, '').trim();
            }

            var parts = val.split(':');
            var h = parseInt(parts[0], 10) || 0;
            var m = parseInt(parts[1], 10) || 0;
            var s = parseInt(parts[2], 10) || 0;

            if (isPm && h < 12) {
                h += 12;
            }
            if (isAm && h === 12) {
                h = 0;
            }

            h = Math.min(23, Math.max(0, h));
            m = Math.min(59, Math.max(0, m));
            s = Math.min(59, Math.max(0, s));

            var pad = function(n) {
                return n < 10 ? '0' + n : n;
            };

            return pad(h) + ':' + pad(m) + ':' + pad(s);
        }

        function resetSharedFields() {
            $('#ea-mnui-input-slot_count').val('1');
            $('#ea-mnui-input-is_working').val('1');
            setRepeatWeekValue('0');
            setSelectedDays('');

            var today = isoDate(new Date());
            setDayFrom(today);
            setDayTo(isoDate(addDays(today, 1)));
            $isUnlimited.prop('checked', false);
            toggleDayToDisabled(false);

            $('#ea-mnui-input-time_from').val('09:00:00');
            $('#ea-mnui-input-time_to').val('17:00:00');
            $('#ea-mnui-input-cancel_time').val('');
        }

        function openDrawer(row, bulk) {
            isBulk = !!bulk;
            editingId = row && row.id ? row.id : null;

            $drawer.toggleClass('is-bulk', isBulk);

            if (isBulk) {
                $drawerTitle.text(i18n.addBulk);
                $('#ea-mnui-bulk-locations input, #ea-mnui-bulk-services input, #ea-mnui-bulk-workers input')
                    .prop('checked', false)
                    .closest('.ea-mnui-chip').removeClass('is-checked');
            } else {
                $drawerTitle.text(editingId ? i18n.editConnection : i18n.addNew);
                $('#ea-mnui-input-location').val(row ? row.location : '');
                $('#ea-mnui-input-service').val(row ? row.service : '');
                $('#ea-mnui-input-worker').val(row ? row.worker : '');
            }

            if (row) {
                $('#ea-mnui-input-slot_count').val(row.slot_count || '1');
                $('#ea-mnui-input-is_working').val(String(row.is_working) === '0' ? '0' : '1');
                setRepeatWeekValue(row.repeat_week);
                setSelectedDays(row.day_of_week);

                setDayFrom(row.day_from);
                setDayTo(row.day_to);

                var unlimited = row.day_from && row.day_to && diffYears(row.day_from, row.day_to) >= 10;
                $isUnlimited.prop('checked', unlimited);
                toggleDayToDisabled(unlimited);

                $('#ea-mnui-input-time_from').val(withSeconds(row.time_from) || '09:00:00');
                $('#ea-mnui-input-time_to').val(withSeconds(row.time_to) || '17:00:00');
                $('#ea-mnui-input-cancel_time').val(row.cancel_time ? formatCancelTime(row.cancel_time) : '');
            } else {
                resetSharedFields();
            }

            clearErrors();

            $drawer.addClass('is-open');
            $drawerOverlay.addClass('is-open');
        }

        function closeDrawer() {
            $drawer.removeClass('is-open');
            $drawerOverlay.removeClass('is-open');
            $dayFrom.datepicker('hide').trigger('blur');
            $dayTo.datepicker('hide').trigger('blur');
            editingId = null;
            isBulk = false;
        }

        $app.on('click', '.ea-mnui-add-new', function (e) {
            e.preventDefault();
            openDrawer(null, false);
        });

        $app.on('click', '.ea-mnui-add-bulk', function (e) {
            e.preventDefault();
            openDrawer(null, true);
        });

        $app.on('click', '.ea-mnui-edit', function () {
            var row = $(this).closest('tr').data('row');
            openDrawer(row, false);
        });

        $app.on('dblclick', '.ea-mnui-row', function () {
            openDrawer($(this).data('row'), false);
        });

        $app.on('click', '.ea-mnui-clone', function () {
            var $btn = $(this);
            var row = $btn.closest('tr').data('row');
            var copied = $.extend({}, row);
            delete copied.id;

            $btn.prop('disabled', true);
            showScreenLoader();

            saveConnection(copied).done(function () {
                showNotice(i18n.savedSuccess);
                loadConnections();
            }).fail(function (xhr) {
                var message = i18n.genericError;
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showNotice(message);
                hideScreenLoader();
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $app.on('click', '.ea-mnui-delete', function () {
            var $btn = $(this);
            var row = $btn.closest('tr').data('row');

            if ($btn.is('[disabled]')) {
                return;
            }

            window.eaConfirm({
                title: (i18n.deleteConnection || 'Delete Connection'),
                message: i18n.confirmDelete,
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    processingId = row.id;
                    render();
                    showScreenLoader();

                    var url = cfg.ajaxUrl + '?action=ea_connection&id=' + encodeURIComponent(row.id) +
                        '&_wpnonce=' + encodeURIComponent(cfg.restNonce) + '&_method=DELETE';

                    $.post(url).done(function () {
                        connections = connections.filter(function (item) {
                            return String(item.id) !== String(row.id);
                        });
                        showNotice(i18n.deletedSuccess);
                        loadConnections(); // Reload list to refresh table/pagination
                    }).fail(function () {
                        showNotice(i18n.genericError);
                        hideScreenLoader();
                    }).always(function () {
                        processingId = null;
                        render();
                    });
                }
            });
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

        /**
         * ---------- Save (single + bulk) ----------
         */
        function buildSharedPayload() {
            var repeatVal = getRepeatWeekValue();
            // "Tomorrow Only" mode: force all days (disabled checkboxes won't be picked up).
            var dayOfWeek = repeatVal === -1
                ? WEEK_DAYS.join(',')
                : getSelectedDays().join(',');

            var cancelVal = $.trim($('#ea-mnui-input-cancel_time').val());

            return {
                slot_count: parseInt($('#ea-mnui-input-slot_count').val(), 10) || 1,
                day_of_week: dayOfWeek,
                repeat_week: repeatVal,
                day_from: getDayFromIso(),
                day_to: getDayToIso(),
                time_from: withSeconds($('#ea-mnui-input-time_from').val()),
                time_to: withSeconds($('#ea-mnui-input-time_to').val()),
                cancel_time: cancelVal ? cancelVal : null,
                is_working: $('#ea-mnui-input-is_working').val()
            };
        }

        function saveConnection(payload) {
            var url = cfg.ajaxUrl + '?action=ea_connection&_wpnonce=' + encodeURIComponent(cfg.restNonce);

            if (payload.id) {
                url += '&id=' + encodeURIComponent(payload.id) + '&_method=PUT';
            }

            return $.ajax({
                url: url,
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(payload)
            });
        }

        function checkedValues(selector) {
            var values = [];

            $(selector + ' input:checked').each(function () {
                values.push($(this).val());
            });

            return values;
        }

        $drawerForm.on('submit', function (e) {
            e.preventDefault();

            if (!fieldValidationOk()) {
                var $firstError = $drawerForm.find('.ea-mnui-field.has-error:first');
                if ($firstError.length) {
                    $firstError.find('input, select').first().focus();
                }
                return;
            }

            var $submitBtn = $drawerForm.find('.ea-mnui-drawer-save');
            var shared = buildSharedPayload();

            if (!isBulk) {
                var payload = $.extend({ id: editingId || undefined }, shared, {
                    location: $('#ea-mnui-input-location').val(),
                    service: $('#ea-mnui-input-service').val(),
                    worker: $('#ea-mnui-input-worker').val()
                });

                $submitBtn.prop('disabled', true).text(i18n.saving);
                showScreenLoader();

                saveConnection(payload).done(function () {
                    showNotice(i18n.savedSuccess);
                    closeDrawer();
                    loadConnections();
                }).fail(function (xhr) {
                    var message = i18n.genericError;
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    window.alert(message);
                    hideScreenLoader();
                }).always(function () {
                    $submitBtn.prop('disabled', false).text(i18n.save);
                });

                return;
            }

            // ---- Bulk: cartesian product of Locations x Services x Employees ----
            var selectedLocations = checkedValues('#ea-mnui-bulk-locations');
            var selectedServices = checkedValues('#ea-mnui-bulk-services');
            var selectedWorkers = checkedValues('#ea-mnui-bulk-workers');

            var combos = [];

            $.each(selectedLocations, function (i, locationId) {
                $.each(selectedServices, function (j, serviceId) {
                    $.each(selectedWorkers, function (k, workerId) {
                        combos.push($.extend({}, shared, {
                            location: locationId,
                            service: serviceId,
                            worker: workerId
                        }));
                    });
                });
            });

            if (!combos.length) {
                window.alert(i18n.noneSelected);
                return;
            }

            $submitBtn.prop('disabled', true).text(i18n.saving);
            showScreenLoader();

            var requests = $.map(combos, function (combo) {
                return saveConnection(combo);
            });

            $.when.apply($, requests).done(function () {
                showNotice(i18n.bulkSavedSuccess.replace('%d', combos.length));
                closeDrawer();
                loadConnections();
            }).fail(function (xhr) {
                var message = i18n.genericError;
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                window.alert(message);
                loadConnections();
            }).always(function () {
                $submitBtn.prop('disabled', false).text(i18n.save);
            });
        });

        /**
         * ---------- Init ----------
         */
        populateReferenceUi();
        $perPageSelect.val(String(perPage));
        renderExtendBar();
        initDatepickers();
        initFilterDatepickers();
        initTimepickers();
        loadConnections();
    });
})(jQuery);
