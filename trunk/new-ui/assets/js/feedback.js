/**
 * Easy Appointments - Customer Feedback UI.
 * Matches the .ea-mnui interaction pattern used on Locations, Services,
 * Employees, Connections and Customers.
 */
(function ($) {
    'use strict';

    $(function () {
        var $app = $('#ea-mnui-feedback-app, #ea-classic-feedback-app');

        if (!$app.length || typeof eaNewFeedbackUI === 'undefined') {
            return;
        }

        var cfg = eaNewFeedbackUI;
        var i18n = cfg.i18n || {};

        var $tableBody = $('#ea-mnui-rows');
        var $emptyState = $('#ea-mnui-empty');
        var $statusMsg = $('#ea-mnui-status-msg');
        var $bulkDeleteBtn = $('.ea-mnui-delete-selected');
        var $selectAll = $('#ea-mnui-select-all');
        var $filterForm = $('#ea-mnui-fb-filter-form');
        var $paginationContainer = $('.ea-mnui-pagination-container');
        var $totalCount = $('#ea-mnui-total-count');
        var $perPageSelect = $('#ea-mnui-per-page-select');
        var currentPage = parseInt($paginationContainer.attr('data-paged'), 10) || 1;
        var perPage = parseInt($paginationContainer.attr('data-per-page'), 10) || 10;
        var totalRecords = parseInt($paginationContainer.attr('data-total-records'), 10) || 0;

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

        function checkBulkButton() {
            var checked = $('.ea-mnui-row-check:checked').length;
            $bulkDeleteBtn.toggle(checked > 0);

            var total = $('.ea-mnui-row-check').length;
            $selectAll.prop('checked', total > 0 && checked === total);
        }

        function selectedIds() {
            var ids = [];
            $('.ea-mnui-row-check:checked').each(function () {
                var id = $(this).data('id');
                if (id) {
                    ids.push(id);
                }
            });
            return ids;
        }

        function updateStatsFromResponse(data) {
            if (!data) {
                return;
            }
            if (typeof data.total_count !== 'undefined') {
                $('#ea-mnui-fb-total').text(data.total_count);
            }
            if (typeof data.avg_rating !== 'undefined') {
                $('#ea-mnui-fb-avg').text(data.avg_rating);
            }
        }

        function updateEmptyState() {
            var remaining = $tableBody.find('tr.ea-mnui-row').length;
            if (remaining === 0) {
                if ($emptyState.length) {
                    $emptyState.show();
                } else {
                    $tableBody.empty().append(
                        $('<tr id="ea-fb-empty-row"></tr>').append(
                            $('<td colspan="8"></td>').text(i18n.noResults || 'No customer feedback found.')
                        )
                    );
                }
                $('#ea-mnui-pagination').empty();
                $paginationContainer.hide();
                $totalCount.text('');
            } else {
                $emptyState.hide();
                if (typeof window.eaRenderTotalCount === 'function') {
                    window.eaRenderTotalCount({
                        container: $paginationContainer,
                        countEl: $totalCount,
                        currentPage: currentPage,
                        perPage: perPage,
                        pageLength: remaining,
                        totalRecords: totalRecords,
                        showingSingle: i18n.showingSingle || 'Showing %d entry',
                        showingRange: i18n.showingRange || 'Showing %1$d–%2$d of %3$d entries'
                    });
                }
            }
            checkBulkButton();
        }

        function confirmAction(title, message, onConfirm) {
            if (typeof window.eaConfirm === 'function') {
                window.eaConfirm({
                    title: title,
                    message: message,
                    confirmLabel: i18n.delete || 'Delete',
                    cancelLabel: i18n.cancel || 'Cancel',
                    isDanger: true,
                    onConfirm: onConfirm
                });
            } else if (window.confirm(message)) {
                onConfirm();
            }
        }

        function deleteFeedbackIds(ids, $triggerBtns) {
            if (!ids || !ids.length) {
                return;
            }

            if ($triggerBtns && $triggerBtns.length) {
                $triggerBtns.prop('disabled', true);
            }
            showScreenLoader();

            var payload = {
                action: 'ea_delete_feedback',
                nonce: cfg.nonce
            };

            if (ids.length === 1) {
                payload.id = ids[0];
            } else {
                payload.ids = ids;
            }

            $.post(cfg.ajaxUrl, payload, null, 'json').done(function (res) {
                if (res && res.success) {
                    $.each(ids, function (_, id) {
                        var $removed = $('tr[data-feedback-row="' + id + '"]');
                        if ($removed.length) {
                            totalRecords = Math.max(0, totalRecords - 1);
                            $removed.remove();
                        }
                    });
                    updateStatsFromResponse(res.data);
                    updateEmptyState();
                    showNotice(i18n.deletedSuccess || 'Feedback deleted successfully.');
                } else {
                    if ($triggerBtns && $triggerBtns.length) {
                        $triggerBtns.prop('disabled', false);
                    }
                    showNotice((res && res.data && res.data.message) || i18n.genericError || 'Something went wrong. Please try again.');
                }
            }).fail(function () {
                if ($triggerBtns && $triggerBtns.length) {
                    $triggerBtns.prop('disabled', false);
                }
                showNotice(i18n.genericError || 'Something went wrong. Please try again.');
            }).always(function () {
                hideScreenLoader();
            });
        }

        // Select All toggle
        $app.on('change', '#ea-mnui-select-all', function () {
            $('.ea-mnui-row-check').prop('checked', $(this).prop('checked'));
            checkBulkButton();
        });

        $app.on('change', '.ea-mnui-row-check', checkBulkButton);

        // Rating filter change submits GET form on page 1
        $app.on('change', '#ea-fb-rating-filter', function () {
            $filterForm.trigger('submit');
        });

        // Per-page selector submits GET form on page 1
        $app.on('change', '#ea-mnui-per-page-select', function () {
            var val = $(this).val();
            if (typeof window.eaNormalizePerPage === 'function') {
                val = window.eaNormalizePerPage(val, [10, 25, 50, 100], 10);
            }
            $filterForm.find('input[name="per_page"]').val(val);
            $filterForm.trigger('submit');
        });

        // Search input Enter key submits GET form on page 1
        $app.on('keydown', '#ea-mnui-search', function (e) {
            if (e.which === 13) {
                e.preventDefault();
                $filterForm.trigger('submit');
            }
        });

        // Single delete
        $app.on('click', '.ea-mnui-delete', function (e) {
            e.preventDefault();
            var $btn = $(this);
            var id = $btn.data('id');
            if (!id) {
                return;
            }

            confirmAction(
                i18n.deleteTitle || 'Delete Feedback',
                i18n.confirmDelete || 'Are you sure you want to delete this feedback entry?',
                function () {
                    deleteFeedbackIds([id], $btn);
                }
            );
        });

        // Bulk delete
        $app.on('click', '.ea-mnui-delete-selected', function (e) {
            e.preventDefault();
            var ids = selectedIds();
            if (!ids.length) {
                return;
            }

            var message = (i18n.confirmDeleteSelected || 'Delete %d selected feedback entries?').replace('%d', ids.length);

            confirmAction(
                i18n.deleteSelectedTitle || 'Delete Feedback',
                message,
                function () {
                    deleteFeedbackIds(ids, $bulkDeleteBtn);
                }
            );
        });

        checkBulkButton();
    });
})(jQuery);
