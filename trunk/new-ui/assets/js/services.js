/**
 * Easy Appointments - New Services UI.
 * Plain jQuery, no build step, no React.
 *
 * All reads/writes reuse the plugin's existing AJAX endpoints:
 *   - GET              ea_services                       (list)
 *   - GET/POST/PUT/DELETE ea_service                      (single service CRUD)
 *   - POST             ea_delete_multiple_services        (bulk delete)
 *   - POST             ea_update_order                   (drag-and-drop sequence)
 */
(function ($) {
    'use strict';

    $(function () {
        var $app = $('#ea-mnui-services-app');

        if (!$app.length || typeof eaNewServicesUI === 'undefined') {
            return;
        }

        var cfg = eaNewServicesUI;
        var i18n = cfg.i18n;

        var ALLOWED_PER_PAGE = [10, 25, 50, 100];
        var storedPerPage = parseInt(window.localStorage.getItem('ea-mnui-services-per-page') || 10, 10);

        var services = [];
        var searchTerm = '';
        var sortBy = 'sequence';
        var sortDir = 'ASC';
        var editingId = null;
        var processingId = null;
        var currentPage = 1;
        var perPage = $.inArray(storedPerPage, ALLOWED_PER_PAGE) !== -1 ? storedPerPage : 10;
        var totalPages = 0;
        var totalRecords = 0;
        var isSavingOrder = false;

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

        var FIELDS = ['name', 'duration', 'slot_step', 'block_before', 'block_after', 'daily_limit', 'advance_booking_days', 'price', 'service_color', 'is_active', 'description'];
        var SEARCH_FIELDS = ['id', 'name', 'duration', 'slot_step', 'price', 'service_color'];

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
         * Color picker functionality
         */
        function initColorPicker() {
            var $preview = $('#ea-mnui-color-preview');
            var $hidden = $('#ea-mnui-input-service_color');
            var $options = $('#ea-mnui-color-options');

            $options.on('click', '.ea-mnui-color-option', function () {
                var color = $(this).data('color');
                $preview.css('background-color', color);
                $hidden.val(color);
                $options.find('.ea-mnui-color-option').removeClass('selected');
                $(this).addClass('selected');
            });

            // Select first color by default if none selected
            if (!$options.find('.ea-mnui-color-option.selected').length) {
                var firstColor = $options.find('.ea-mnui-color-option:first');
                if (firstColor.length) {
                    firstColor.addClass('selected');
                    $hidden.val(firstColor.data('color'));
                    $preview.css('background-color', firstColor.data('color'));
                }
            }
        }

        function setDescriptionEditor(value) {
            var editor = typeof tinymce !== 'undefined' ? tinymce.get('ea-mnui-input-description') : null;

            if (editor) {
                editor.setContent(value || '');
            }

            $('#ea-mnui-input-description').val(value || '');
        }

        function syncDescriptionEditor() {
            if (typeof tinymce !== 'undefined' && typeof tinymce.triggerSave === 'function') {
                tinymce.triggerSave();
            }
        }

        /**
         * ---------- Fetch + render list ----------
         */
        function loadServices(page) {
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
                    action: 'ea_services',
                    _wpnonce: cfg.restNonce,
                    paged: currentPage,
                    per_page: perPage,
                    search: searchTerm,
                    sortBy: sortBy,
                    sortDir: sortDir
                }
            }).done(function (response) {
                if (response && response.data) {
                    services = $.isArray(response.data) ? response.data : [];
                    totalPages = response.total_pages || 0;
                    currentPage = response.paged || 1;
                    totalRecords = response.total_records !== undefined
                        ? (parseInt(response.total_records, 10) || 0)
                        : services.length;

                    if (!services.length && totalRecords > 0 && currentPage > 1) {
                        loadServices(Math.max(1, totalPages));
                        return;
                    }
                } else {
                    services = $.isArray(response) ? response : [];
                    totalPages = 0;
                    currentPage = 1;
                    totalRecords = services.length;
                }
                render();
                showNotice('');
                hideScreenLoader();
            }).fail(function () {
                showNotice(i18n.genericError);
                hideScreenLoader();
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

        function canDragReorder() {
            return !!$.fn.sortable && services.length >= 2 && !isSavingOrder && !searchTerm.trim();
        }

        function syncSortHeaderIndicators() {
            $('.ea-mnui-set-sort').each(function () {
                var $link = $(this);
                var key = $link.data('key');
                var isActive = sortBy === key;

                $link.toggleClass('ea-mnui-sort-active', isActive);
                $link.toggleClass('is-asc', isActive && sortDir === 'ASC');
                $link.toggleClass('is-desc', isActive && sortDir === 'DESC');
            });
        }

        function syncSortableState() {
            var draggable = canDragReorder();

            $tableBody.find('tr.ea-mnui-row')
                .toggleClass('ea-mnui-row-sortable', draggable)
                .attr('title', draggable ? (i18n.dragToReorder || 'Drag to reorder') : '');

            if ($.fn.sortable) {
                if (!$tableBody.hasClass('ui-sortable')) {
                    initSortable();
                }
                if ($tableBody.hasClass('ui-sortable')) {
                    $tableBody.sortable(draggable ? 'enable' : 'disable');
                    $tableBody.sortable('refresh');
                }
            }
        }

        function persistServiceOrder(previousSnapshot) {
            var sequenceData = [];
            var reorderedServices = [];
            var offset = (Math.max(1, currentPage) - 1) * perPage;

            $tableBody.children('tr.ea-mnui-row').each(function (index) {
                var $tr = $(this);
                var rowData = $tr.data('row');
                var id = parseInt($tr.attr('data-id'), 10);
                var newSeq = offset + index + 1;

                if (!id) {
                    return;
                }

                sequenceData.push({
                    id: id,
                    sequence: newSeq
                });

                if (rowData) {
                    var updatedRow = $.extend({}, rowData, { sequence: newSeq });
                    $tr.data('row', updatedRow);
                    reorderedServices.push(updatedRow);
                }
            });

            if (!sequenceData.length) {
                return;
            }

            services = reorderedServices;
            sortBy = 'sequence';
            sortDir = 'ASC';
            syncSortHeaderIndicators();

            isSavingOrder = true;
            syncSortableState();
            showNotice(i18n.reordering || 'Saving order…', true);

            var url = cfg.ajaxUrl + '?action=ea_update_order&_wpnonce=' + encodeURIComponent(cfg.restNonce);

            $.ajax({
                url: url,
                method: 'POST',
                contentType: 'application/json',
                dataType: 'json',
                data: JSON.stringify({ sequence_data: sequenceData })
            }).done(function (res) {
                if (res && res.status) {
                    showNotice(i18n.reorderSuccess || 'Services reordered.');
                } else {
                    services = previousSnapshot;
                    render();
                    showNotice(i18n.reorderFailed || i18n.genericError);
                }
            }).fail(function () {
                services = previousSnapshot;
                render();
                showNotice(i18n.reorderFailed || i18n.genericError);
            }).always(function () {
                isSavingOrder = false;
                syncSortableState();
            });
        }

        function initSortable() {
            if (!$.fn.sortable || $tableBody.hasClass('ui-sortable')) {
                return;
            }

            var preDragSnapshot = [];

            $tableBody.sortable({
                items: '> tr.ea-mnui-row',
                axis: 'y',
                cursor: 'move',
                distance: 4,
                tolerance: 'pointer',
                placeholder: 'ea-mnui-sortable-placeholder',
                cancel: 'input, button, a, select, textarea, .ea-mnui-col-check, .ea-mnui-col-actions',
                helper: function (e, $tr) {
                    var $originals = $tr.children();
                    var $helper = $tr.clone();
                    $helper.addClass('ea-mnui-sortable-helper');
                    $helper.width($tr.outerWidth());
                    $helper.children().each(function (index) {
                        $(this).outerWidth($originals.eq(index).outerWidth());
                    });
                    return $helper;
                },
                start: function (e, ui) {
                    preDragSnapshot = services.map(function (item) {
                        return $.extend({}, item);
                    });
                    var rowHeight = ui.helper.outerHeight();
                    var colCount = ui.item.children('td').length || 1;
                    ui.placeholder.height(rowHeight);
                    ui.placeholder.html('<td colspan="' + colCount + '" style="height:' + rowHeight + 'px;"></td>');
                },
                update: function () {
                    persistServiceOrder(preDragSnapshot);
                }
            });
        }

        function renderTotalCount() {
            if (!totalRecords || !services.length) {
                $totalCount.text('');
                $paginationContainer.hide();
                return;
            }

            var text;
            if (totalRecords === 1) {
                text = (i18n.showingSingle || 'Showing %d service').replace('%d', 1);
            } else {
                var start = ((currentPage - 1) * perPage) + 1;
                var end = Math.min(totalRecords, start + services.length - 1);
                text = (i18n.showingRange || 'Showing %1$d–%2$d of %3$d services')
                    .replace('%1$d', start)
                    .replace('%2$d', end)
                    .replace('%3$d', totalRecords);
            }

            $totalCount.text(text);
            $paginationContainer.css('display', 'flex');
        }

        function render() {
            $tableBody.empty();
            syncSortHeaderIndicators();

            if (!services.length) {
                $emptyState.show();
                $('#ea-mnui-pagination').empty();
                renderTotalCount();
                checkBulkButton();
                syncSortableState();
                return;
            }

            $emptyState.hide();

            $.each(services, function (index, row) {
                $tableBody.append(buildRow(row));
            });

            renderPagination();
            renderTotalCount();
            checkBulkButton();
            syncSortableState();
        }

        function isServiceActive(row) {
            if (!row || row.is_active === undefined || row.is_active === null || row.is_active === '') {
                return true;
            }
            return parseInt(row.is_active, 10) !== 0;
        }

        function buildRow(row) {
            var isProcessing = processingId !== null && String(processingId) === String(row.id);
            var color = row.service_color || '#2563eb';
            var connCount = parseInt(row.connections_count, 10) || 0;
            var connBadgeClass = connCount > 0 ? 'ea-mnui-badge ea-mnui-badge-scheduled' : 'ea-mnui-badge ea-mnui-badge-inactive';
            var connTitle = (i18n.linkedConnectionsTooltip || '%d linked connection(s)').replace('%d', connCount);
            var active = isServiceActive(row);
            var statusBadgeClass = active ? 'ea-mnui-badge ea-mnui-badge-working' : 'ea-mnui-badge ea-mnui-badge-not-working';
            var statusLabel = active ? (i18n.enabled || 'Enabled') : (i18n.disabled || 'Disabled');
            var statusTitle = active
                ? (i18n.clickToDisable || 'Click to disable for frontend booking')
                : (i18n.clickToEnable || 'Click to enable for frontend booking');

            var $row = $(
                '<tr class="ea-mnui-row' + (active ? '' : ' ea-mnui-row-disabled') + '" data-id="' + escapeHtml(row.id) + '">' +
                    '<td class="ea-mnui-col-check">' +
                        '<input type="checkbox" class="ea-mnui-row-check" data-id="' + escapeHtml(row.id) + '">' +
                    '</td>' +
                    '<td>' + escapeHtml(row.id) + '</td>' +
                    '<td class="ea-mnui-col-name">' +
                        '<div class="ea-mnui-name-with-grip">' +
                            '<span class="ea-mnui-drag-grip" aria-hidden="true">' +
                                '<svg viewBox="0 0 24 24" width="14" height="14" fill="none">' +
                                    '<circle cx="9" cy="6" r="1.5" fill="currentColor"/>' +
                                    '<circle cx="9" cy="12" r="1.5" fill="currentColor"/>' +
                                    '<circle cx="9" cy="18" r="1.5" fill="currentColor"/>' +
                                    '<circle cx="15" cy="6" r="1.5" fill="currentColor"/>' +
                                    '<circle cx="15" cy="12" r="1.5" fill="currentColor"/>' +
                                    '<circle cx="15" cy="18" r="1.5" fill="currentColor"/>' +
                                '</svg>' +
                            '</span>' +
                            '<strong>' + escapeHtml(row.name) + '</strong>' +
                        '</div>' +
                    '</td>' +
                    '<td>' + escapeHtml(row.duration) + ' ' + escapeHtml(i18n.minutes) + '</td>' +
                    '<td>' + escapeHtml(row.slot_step) + ' ' + escapeHtml(i18n.minutes) + '</td>' +
                    '<td>' + escapeHtml(row.block_before || 0) + ' ' + escapeHtml(i18n.minutes) + '</td>' +
                    '<td>' + escapeHtml(row.block_after || 0) + ' ' + escapeHtml(i18n.minutes) + '</td>' +
                    '<td>' + escapeHtml(row.daily_limit || 0) + '</td>' +
                    '<td>' + escapeHtml(row.price || 0) + '</td>' +
                    '<td><span class="ea-mnui-color-dot" style="background-color:' + escapeHtml(color) + ';"></span></td>' +
                    '<td><span class="' + connBadgeClass + '" title="' + escapeHtml(connTitle) + '">' + escapeHtml(connCount) + '</span></td>' +
                    '<td>' +
                        '<button type="button" class="' + statusBadgeClass + ' ea-mnui-status-toggle"' + (isProcessing ? ' disabled' : '') + ' title="' + escapeHtml(statusTitle) + '">' +
                            escapeHtml(statusLabel) +
                        '</button>' +
                    '</td>' +
                    '<td class="ea-mnui-col-actions">' +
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
                    ? (i18n.confirmDeleteSelectedWithConnSingle || 'Delete %1$d services? This will also delete %2$d linked connection.')
                    : (i18n.confirmDeleteSelectedWithConnPlural || 'Delete %1$d services? This will also delete %2$d linked connections.');
                confirmMsg = tpl.replace('%1$d', ids.length).replace('%2$d', linkedCount);
            } else {
                confirmMsg = i18n.confirmDeleteSelected.replace('%d', ids.length);
            }

            window.eaConfirm({
                title: (i18n.deleteServices || 'Delete Services'),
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
                        data: JSON.stringify({ action: 'ea_delete_multiple_services', ids: ids }),
                        dataType: 'json'
                    }).done(function () {
                        showNotice(i18n.deletedSuccess);
                        if (ids.length >= services.length && currentPage > 1) {
                            currentPage -= 1;
                        }
                        loadServices();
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
                loadServices(1);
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

            loadServices(1);
        });

        $app.on('click', '.ea-mnui-page-btn', function (e) {
            e.preventDefault();
            var page = parseInt($(this).data('page'), 10);
            if (page && page !== currentPage) {
                loadServices(page);
            }
        });

        $app.on('change', '#ea-mnui-per-page-select', function () {
            var val = parseInt($(this).val(), 10);
            perPage = $.inArray(val, ALLOWED_PER_PAGE) !== -1 ? val : 10;
            window.localStorage.setItem('ea-mnui-services-per-page', perPage);
            loadServices(1);
        });

        $app.on('click', '.ea-mnui-refresh', function (e) {
            e.preventDefault();
            loadServices();
        });

        /**
         * ---------- Add / Edit / Delete ----------
         */
        function fieldValidationOk() {
            var ok = true;

            // Name validation
            var $nameField = $('#ea-mnui-input-name').closest('.ea-mnui-field');
            var nameValue = String($('#ea-mnui-input-name').val() || '').trim();
            $nameField.toggleClass('has-error', !nameValue);
            if (!nameValue) {
                ok = false;
            }

            // Duration validation
            var $durationField = $('#ea-mnui-input-duration').closest('.ea-mnui-field');
            var durationValue = parseInt($('#ea-mnui-input-duration').val(), 10);
            $durationField.toggleClass('has-error', !durationValue || durationValue < 1);
            if (!durationValue || durationValue < 1) {
                ok = false;
            }

            // Slot step validation
            var $slotStepField = $('#ea-mnui-input-slot_step').closest('.ea-mnui-field');
            var slotStepValue = parseInt($('#ea-mnui-input-slot_step').val(), 10);
            $slotStepField.toggleClass('has-error', !slotStepValue || slotStepValue < 1);
            if (!slotStepValue || slotStepValue < 1) {
                ok = false;
            }

            // Price validation
            var $priceField = $('#ea-mnui-input-price').closest('.ea-mnui-field');
            var priceValue = parseFloat($('#ea-mnui-input-price').val());
            $priceField.toggleClass('has-error', isNaN(priceValue) || priceValue < 0);
            if (isNaN(priceValue) || priceValue < 0) {
                ok = false;
            }

            return ok;
        }

        /**
         * Slot step options calculation (matches old UI React SlotStepField.js logic)
         */
        function calculateSlotStepOptions(duration) {
            var value = parseInt(duration, 10);
            var options = [];

            if (!value || value === 0) {
                return options;
            }

            for (var i = 1; i <= value; i++) {
                if (value % i !== 0 || (i < 5 && value > 5) || i === 1) {
                    continue;
                }

                options.push({
                    value: String(i),
                    label: i
                });
            }

            return options.reverse();
        }

        function updateSlotStepSelect(selectedValue) {
            var durationVal = $('#ea-mnui-input-duration').val();
            var options = calculateSlotStepOptions(durationVal);
            var $select = $('#ea-mnui-input-slot_step');

            $select.empty();

            if (!options.length) {
                $select.prop('disabled', true);
                return;
            }

            $select.prop('disabled', false);

            var currentVal = (selectedValue !== undefined && selectedValue !== null && selectedValue !== '')
                ? String(selectedValue)
                : String($select.val() || '');

            var found = false;

            $.each(options, function (i, opt) {
                var isSelected = (opt.value === currentVal);
                if (isSelected) {
                    found = true;
                }
                $select.append($('<option>', {
                    value: opt.value,
                    text: opt.label,
                    selected: isSelected
                }));
            });

            if (!found && options.length > 0) {
                $select.val(options[0].value);
            }
        }

        function openDrawer(row) {
            editingId = row && row.id ? row.id : null;

            $('#ea-mnui-drawer-title').text(editingId ? i18n.editService : i18n.addNew);

            $.each(FIELDS, function (i, field) {
                var value = row && row[field] !== undefined && row[field] !== null ? row[field] : '';

                if (field === 'block_before' || field === 'block_after' || field === 'daily_limit' || field === 'advance_booking_days') {
                    if (!row || value === '' || value === undefined || value === null) {
                        value = 0;
                    }
                }

                if (field === 'service_color' && !value) {
                    value = '#2563eb';
                }
                if (field === 'is_active') {
                    value = isServiceActive(row) ? '1' : '0';
                }
                if (field === 'description') {
                    setDescriptionEditor(value);
                    return;
                }
                $('#ea-mnui-input-' + field).val(value);
            });

            // Update slot step select dropdown options based on duration & set active value
            var initialSlotStep = row ? row.slot_step : null;
            updateSlotStepSelect(initialSlotStep);

            // Update color preview
            var color = row ? (row.service_color || '#2563eb') : '#2563eb';
            $('#ea-mnui-color-preview').css('background-color', color);
            $('#ea-mnui-color-options .ea-mnui-color-option').removeClass('selected');
            $('#ea-mnui-color-options .ea-mnui-color-option[data-color="' + color + '"]').addClass('selected');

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

        $app.on('click', '.ea-mnui-status-toggle', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var $tr = $btn.closest('tr');
            var row = $tr.data('row');

            if (!row || !row.id || $btn.is('[disabled]')) {
                return;
            }

            var nextActive = isServiceActive(row) ? 0 : 1;
            var isDisabling = nextActive === 0;
            var confirmTitle = isDisabling
                ? (i18n.disableService || 'Disable Service')
                : (i18n.enableService || 'Enable Service');
            var confirmMsg = (isDisabling
                ? (i18n.confirmDisableService || 'Are you sure you want to disable "%s"? Customers will not be able to select or book it on the frontend.')
                : (i18n.confirmEnableService || 'Are you sure you want to enable "%s"? Customers will be able to select and book it on the frontend.')
            ).replace('%s', row.name || '');
            var confirmLabel = isDisabling
                ? (i18n.disable || 'Disable')
                : (i18n.enable || 'Enable');

            window.eaConfirm({
                title: confirmTitle,
                message: confirmMsg,
                confirmLabel: confirmLabel,
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: isDisabling,
                onConfirm: function () {
                    processingId = row.id;
                    render();
                    showScreenLoader();

                    var url = cfg.ajaxUrl + '?action=ea_service&id=' + encodeURIComponent(row.id) +
                        '&_wpnonce=' + encodeURIComponent(cfg.restNonce) + '&_method=PUT';

                    $.ajax({
                        url: url,
                        method: 'POST',
                        contentType: 'application/json',
                        dataType: 'json',
                        data: JSON.stringify({ id: row.id, is_active: nextActive })
                    }).done(function () {
                        row.is_active = nextActive;
                        $.each(services, function (i, item) {
                            if (String(item.id) === String(row.id)) {
                                item.is_active = nextActive;
                                return false;
                            }
                        });
                        processingId = null;
                        hideScreenLoader();
                        showNotice(nextActive ? (i18n.statusUpdatedEnabled || i18n.savedSuccess) : (i18n.statusUpdatedDisabled || i18n.savedSuccess));
                        render();
                    }).fail(function () {
                        processingId = null;
                        hideScreenLoader();
                        showNotice(i18n.genericError);
                        render();
                    });
                }
            });
        });

        $app.on('dblclick', '.ea-mnui-row', function (e) {
            if ($(e.target).closest('.ea-mnui-col-check, .ea-mnui-col-actions, input, button').length) {
                return;
            }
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
                    ? (i18n.confirmDeleteWithConnSingle || 'Are you sure you want to delete "%1$s"? This service is linked to %2$d connection, which will also be deleted.')
                    : (i18n.confirmDeleteWithConnPlural || 'Are you sure you want to delete "%1$s"? This service is linked to %2$d connections, which will also be deleted.');
                confirmMsg = tpl.replace('%1$s', row.name || '').replace('%2$d', connCount);
            } else {
                confirmMsg = i18n.confirmDelete.replace('%s', row.name || '');
            }

            window.eaConfirm({
                title: (i18n.deleteService || 'Delete Service'),
                message: confirmMsg,
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    processingId = row.id;
                    render();
                    showScreenLoader();

                    var url = cfg.ajaxUrl + '?action=ea_service&id=' + encodeURIComponent(row.id) +
                        '&_wpnonce=' + encodeURIComponent(cfg.restNonce) + '&_method=DELETE';

                    $.post(url).done(function () {
                        showNotice(i18n.deletedSuccess);
                        if (services.length <= 1 && currentPage > 1) {
                            currentPage -= 1;
                        }
                        processingId = null;
                        loadServices();
                    }).fail(function () {
                        processingId = null;
                        showNotice(i18n.genericError);
                        hideScreenLoader();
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

        $drawerForm.on('input change keyup', '#ea-mnui-input-duration', function () {
            updateSlotStepSelect();
        });

        $drawerForm.on('submit', function (e) {
            e.preventDefault();

            if (!fieldValidationOk()) {
                // Scroll to first error
                var $firstError = $drawerForm.find('.ea-mnui-field.has-error:first');
                if ($firstError.length) {
                    $firstError.find('input, textarea').focus();
                }
                return;
            }

            var payload = { id: editingId || undefined };

            syncDescriptionEditor();

            $.each(FIELDS, function (i, field) {
                var value = $('#ea-mnui-input-' + field).val();
                if (field === 'duration' || field === 'slot_step' || field === 'block_before' ||
                    field === 'block_after' || field === 'daily_limit' || field === 'advance_booking_days') {
                    value = parseInt(value, 10) || 0;
                } else if (field === 'is_active') {
                    value = parseInt(value, 10) ? 1 : 0;
                } else if (field === 'price') {
                    value = parseFloat(value) || 0;
                }
                payload[field] = value;
            });

            var $submitBtn = $drawerForm.find('.ea-mnui-drawer-save');
            $submitBtn.prop('disabled', true).text(i18n.saving);
            showScreenLoader();

            var url = cfg.ajaxUrl + '?action=ea_service&_wpnonce=' + encodeURIComponent(cfg.restNonce);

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
                loadServices();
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

        /**
         * ---------- Init ----------
         */
        $perPageSelect.val(String(perPage));
        initColorPicker();
        loadServices();
    });
})(jQuery);
