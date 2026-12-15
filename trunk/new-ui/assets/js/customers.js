/* global jQuery, eaNewCustomersUI */
(function ($) {
    'use strict';

    if (typeof eaNewCustomersUI === 'undefined') {
        return;
    }

    var cfg = eaNewCustomersUI;
    var i18n = cfg.i18n || {};

    // ---------------------------------------------------------------
    // State
    // ---------------------------------------------------------------
    var ALLOWED_PER_PAGE = [10, 25, 50, 100];
    var storedPerPage = window.localStorage.getItem('ea-mnui-customers-per-page');
    var currentPage = 1;
    var perPage = typeof window.eaNormalizePerPage === 'function'
        ? window.eaNormalizePerPage(storedPerPage, ALLOWED_PER_PAGE, 10)
        : 10;
    var totalRecords = 0;
    var currentSearch = '';
    var currentCustomerId = null;
    var currentApptType = 'upcoming';

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------
    function escapeHtml(str) {
        if (typeof window.eaEscapeHtml === 'function') {
            return window.eaEscapeHtml(str);
        }
        if (str === undefined || str === null) {
            return '';
        }
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function setStatus(msg) {
        $('#ea-mnui-status-msg').text(msg || '');
    }

    function showScreenLoader() {
        $('#ea-screen-loader').css('display', 'flex');
    }

    function hideScreenLoader() {
        $('#ea-screen-loader').hide();
    }

    function ajaxPost(action, data, nonceAction) {
        var payload = $.extend({ action: action, ea_nonce: nonceAction }, data);
        return $.post(cfg.ajaxUrl, payload);
    }

    // ---------------------------------------------------------------
    // List (paginated, searchable) - ea_get_customers_ajax
    // ---------------------------------------------------------------
    function fetchCustomers(search, page) {
        currentSearch = typeof search === 'undefined' ? currentSearch : search;
        currentPage = page || 1;

        var $rows = $('#ea-mnui-rows');
        $rows.html('<tr><td colspan="5">' + escapeHtml(i18n.loading || 'Loading customers…') + '</td></tr>');
        $('#ea-mnui-empty').hide();
        showScreenLoader();

        ajaxPost('ea_get_customers_ajax', {
            search: currentSearch,
            paged: currentPage,
            per_page: perPage
        }, cfg.nonces.list).done(function (res) {
            if (!res || !res.success && !res.data) {
                totalRecords = 0;
                renderRows([], 1, 0);
                hideScreenLoader();
                return;
            }

            var list = res.data || [];
            var totalPages = res.total_pages || 0;
            var resPage = res.paged || currentPage;
            totalRecords = res.total_records !== undefined
                ? (parseInt(res.total_records, 10) || 0)
                : list.length;

            if (!list.length && totalRecords > 0 && resPage > 1) {
                fetchCustomers(currentSearch, Math.max(1, totalPages));
                return;
            }

            renderRows(list, resPage, totalPages);
            hideScreenLoader();
        }).fail(function () {
            hideScreenLoader();
            totalRecords = 0;
            $rows.html('');
            renderTotalCount(1, 0);
            setStatus(i18n.genericError || 'Something went wrong. Please try again.');
        });
    }

    function renderRows(list, paged, totalPages) {
        var $rows = $('#ea-mnui-rows');
        $rows.empty();

        $('#ea-mnui-select-all').prop('checked', false);
        $('.ea-mnui-delete-selected').hide();

        if (!list.length) {
            $('#ea-mnui-empty').show();
            renderPagination(paged, totalPages);
            renderTotalCount(paged, 0);
            return;
        }
        $('#ea-mnui-empty').hide();

        list.forEach(function (c, index) {
            var $tr = $('<tr class="ea-mnui-row"></tr>').attr('data-id', c.id);

            $tr.append('<td class="ea-mnui-col-check"><input type="checkbox" class="ea-mnui-row-check" data-id="' + c.id + '"></td>');
            $tr.append(
                '<td class="ea-mnui-col-main">' + escapeHtml(c.name) + '</td>'
            );
            $tr.append('<td>' + escapeHtml(c.email) + '</td>');
            $tr.append('<td>' + escapeHtml(c.mobile) + '</td>');
            $tr.append(
                '<td class="ea-mnui-col-actions">' +
                    '<button type="button" class="ea-mnui-icon-btn ea-mnui-view-bookings-row" title="' + escapeHtml(i18n.viewBookings || 'View Bookings') + '">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>' +
                    '</button>' +
                    '<button type="button" class="ea-mnui-icon-btn ea-mnui-edit-row" title="' + escapeHtml(i18n.edit || 'Edit') + '">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>' +
                    '</button>' +
                    '<button type="button" class="ea-mnui-icon-btn ea-mnui-danger ea-mnui-delete-row" title="' + escapeHtml(i18n.delete || 'Delete') + '">' +
                        '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>' +
                    '</button>' +
                    '</td>'
            );

            $rows.append($tr);
        });

        renderPagination(paged, totalPages);
        renderTotalCount(paged, list.length);
    }

    function renderTotalCount(paged, pageLength) {
        if (typeof window.eaRenderTotalCount === 'function') {
            window.eaRenderTotalCount({
                container: '.ea-mnui-pagination-container',
                countEl: '#ea-mnui-total-count',
                currentPage: paged,
                perPage: perPage,
                pageLength: pageLength,
                totalRecords: totalRecords,
                showingSingle: i18n.showingSingle || 'Showing %d customer',
                showingRange: i18n.showingRange || 'Showing %1$d–%2$d of %3$d customers'
            });
        }
    }

    function renderPagination(paged, totalPages) {
        if (typeof window.eaRenderPagination === 'function') {
            window.eaRenderPagination('#ea-mnui-pagination', {
                currentPage: paged,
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

        var isPrevDisabled = paged === 1;
        var $prevBtn = $(
            '<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn' + (isPrevDisabled ? ' is-disabled' : '') + '" data-page="' + (paged - 1) + '"' +
            (isPrevDisabled ? ' disabled' : '') + '>&larr;</button>'
        );
        $pag.append($prevBtn);

        for (var i = 1; i <= totalPages; i++) {
            var isActive = i === paged;
            var $btn = $(
                '<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn' + (isActive ? ' is-active' : '') + '" data-page="' + i + '"' +
                (isActive ? ' disabled' : '') + '>' + i + '</button>'
            );
            $pag.append($btn);
        }

        var isNextDisabled = paged === totalPages;
        var $nextBtn = $(
            '<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn' + (isNextDisabled ? ' is-disabled' : '') + '" data-page="' + (paged + 1) + '"' +
            (isNextDisabled ? ' disabled' : '') + '>&rarr;</button>'
        );
        $pag.append($nextBtn);
    }

    // ---------------------------------------------------------------
    // Detail + appointment history - ea_get_customer_detail_ajax
    // ---------------------------------------------------------------
    function openCustomerBookings(id) {
        resetForm(false);
        currentCustomerId = id;
        currentApptType = 'upcoming';

        setDrawerMode('view-bookings');
        $('#ea-mnui-drawer-title').text(i18n.customerBookings || 'Customer Bookings');
        $('.ea-mnui-appt-tab').removeClass('is-active');
        $('.ea-mnui-appt-tab[data-type="upcoming"]').addClass('is-open'); // class-handling done below too
        $('.ea-mnui-appt-tab[data-type="upcoming"]').addClass('is-active');

        openDrawer();
        loadCustomerDetail(id, currentApptType);
    }

    function openCustomerEdit(id) {
        resetForm(false);
        currentCustomerId = id;

        setDrawerMode('edit');
        $('#ea-mnui-drawer-title').text(i18n.editCustomer || 'Edit Customer');

        openDrawer();
        loadCustomerDetail(id, null);
    }

    function loadCustomerDetail(id, type) {
        if (type) {
            $('#ea-mnui-appt-rows').html(
                '<tr><td colspan="7">' + escapeHtml(i18n.loadingAppointments || 'Loading appointments…') + '</td></tr>'
            );
        }
        showScreenLoader();

        ajaxPost('ea_get_customer_detail_ajax', { id: id, type: type || 'upcoming' }, cfg.nonces.detail)
            .done(function (res) {
                if (!res || !res.success) {
                    hideScreenLoader();
                    setStatus(i18n.genericError || 'Something went wrong. Please try again.');
                    return;
                }

                var customer = res.data.customer || {};
                var appointments = res.data.appointments || [];

                $('#ea-mnui-input-id').val(customer.id || '');
                $('#ea-mnui-input-name').val(customer.name || '');
                $('#ea-mnui-input-email').val(customer.email || '');
                $('#ea-mnui-input-mobile').val(customer.mobile || '');
                $('#ea-mnui-input-address').val(customer.address || '');

                // Populate compact info strip
                $('#ea-mnui-info-name').text(customer.name || '');
                $('#ea-mnui-info-email').text(customer.email || '');
                $('#ea-mnui-info-mobile').text(customer.mobile || '');
                $('#ea-mnui-info-address').text(customer.address || '—');

                if (type) {
                    renderAppointmentRows(appointments);
                }
                hideScreenLoader();
            })
            .fail(function () {
                hideScreenLoader();
                setStatus(i18n.genericError || 'Something went wrong. Please try again.');
            });
    }

    function renderAppointmentRows(list) {
        var $rows = $('#ea-mnui-appt-rows');
        $rows.empty();

        if (!list.length) {
            $rows.html('<tr><td colspan="7">' + escapeHtml(i18n.noAppointments || 'No appointments found.') + '</td></tr>');
            return;
        }

        list.forEach(function (item, index) {
            $rows.append(
                '<tr>' +
                    '<td>' + (index + 1) + '</td>' +
                    '<td>' + escapeHtml(item.date) + '</td>' +
                    '<td>' + escapeHtml(item.start) + '</td>' +
                    '<td>' + escapeHtml(item.end) + '</td>' +
                    '<td>' + escapeHtml(item.location_name) + '</td>' +
                    '<td>' + escapeHtml(item.service_name) + '</td>' +
                    '<td>' + escapeHtml(item.staff_name) + '</td>' +
                '</tr>'
            );
        });
    }

    // ---------------------------------------------------------------
    // Drawer open/close/reset
    // ---------------------------------------------------------------
    function openDrawer() {
        $('#ea-mnui-drawer-overlay').addClass('is-open');
        $('#ea-mnui-drawer').addClass('is-open');
    }

    function closeDrawer() {
        $('#ea-mnui-drawer-overlay').removeClass('is-open');
        $('#ea-mnui-drawer').removeClass('is-open');
        clearFieldErrors();
    }

    function setDrawerError(msg) {
        var $err = $('#ea-mnui-drawer-error');
        if ($err.length) {
            if (msg) {
                $err.text(msg).show();
            } else {
                $err.hide().text('');
            }
        }
    }

    function clearFieldErrors() {
        $('.ea-mnui-field').removeClass('has-error');
        $('[data-field="email"]').find('.ea-mnui-field-error').text(i18n.validEmailRequired || 'A valid email is required.');
        setDrawerError('');
    }

    function setDrawerMode(mode) {
        var $form = $('#ea-mnui-drawer-form');
        var $drawer = $('#ea-mnui-drawer');
        var $saveBtn = $form.find('.ea-mnui-drawer-save');
        var $cancelBtn = $form.find('.ea-mnui-drawer-cancel');

        if (mode === 'view-bookings') {
            $drawer.addClass('ea-mnui-drawer-wide');
            $form.find('input, textarea').prop('readonly', true);
            $saveBtn.hide();
            $cancelBtn.text(i18n.close || 'Close');
            $('#ea-mnui-customer-edit-section').hide();
            $('#ea-mnui-customer-info-strip').show();
            $('#ea-mnui-appointments-section').show();
        } else {
            $drawer.removeClass('ea-mnui-drawer-wide');
            $form.find('input, textarea').prop('readonly', false);
            $saveBtn.show();
            $cancelBtn.text(i18n.cancel || 'Cancel');
            $('#ea-mnui-customer-info-strip').hide();
            $('#ea-mnui-customer-edit-section').show();
            $('#ea-mnui-appointments-section').hide();
        }
    }

    function resetForm(isAddMode) {
        currentCustomerId = null;
        clearFieldErrors();

        $('#ea-mnui-input-id').val('');
        $('#ea-mnui-input-name').val('');
        $('#ea-mnui-input-email').val('');
        $('#ea-mnui-input-mobile').val('');
        $('#ea-mnui-input-address').val('');

        $('#ea-mnui-info-name').text('');
        $('#ea-mnui-info-email').text('');
        $('#ea-mnui-info-mobile').text('');
        $('#ea-mnui-info-address').text('');

        if (isAddMode) {
            $('#ea-mnui-drawer-title').text(i18n.addNew || 'Add Customer');
            setDrawerMode('add');
        }
    }

    // ---------------------------------------------------------------
    // Validation + save - ea_insert_customer_ajax / ea_update_customer_ajax
    // ---------------------------------------------------------------
    function validate() {
        clearFieldErrors();
        var valid = true;

        var name = $.trim($('#ea-mnui-input-name').val());
        if (!name) {
            $('[data-field="name"]').addClass('has-error');
            valid = false;
        }

        var email = $.trim($('#ea-mnui-input-email').val());
        if (!email || email.indexOf('@') === -1) {
            $('[data-field="email"]').addClass('has-error');
            valid = false;
        }

        var mobile = $.trim($('#ea-mnui-input-mobile').val());
        if (!mobile) {
            $('[data-field="mobile"]').addClass('has-error');
            valid = false;
        }

        return valid;
    }

    function saveCustomer() {
        if (!validate()) {
            return;
        }

        var id = $('#ea-mnui-input-id').val();
        var isEdit = !!id;
        var action = isEdit ? 'ea_update_customer_ajax' : 'ea_insert_customer_ajax';

        var data = {
            name: $.trim($('#ea-mnui-input-name').val()),
            email: $.trim($('#ea-mnui-input-email').val()),
            mobile: $.trim($('#ea-mnui-input-mobile').val()),
            address: $.trim($('#ea-mnui-input-address').val())
        };
        if (isEdit) {
            data.id = id;
        }

        var $btn = $('.ea-mnui-drawer-save');
        $btn.prop('disabled', true).text(i18n.saving || 'Saving…');
        showScreenLoader();

        ajaxPost(action, data, cfg.nonces.edit)
            .done(function (res) {
                if (res && res.success) {
                    closeDrawer();
                    fetchCustomers(currentSearch, currentPage);
                    setStatus(i18n.savedSuccess || 'Customer saved successfully.');
                } else {
                    hideScreenLoader();
                    var msg = (res && res.data && res.data.message) || (i18n.genericError || 'Something went wrong.');
                    setDrawerError(msg);
                    if (msg.toLowerCase().indexOf('email') !== -1) {
                        $('[data-field="email"]').addClass('has-error');
                        $('[data-field="email"]').find('.ea-mnui-field-error').text(msg);
                    }
                    setStatus(msg);
                }
            })
            .fail(function () {
                hideScreenLoader();
                var msg = i18n.genericError || 'Something went wrong. Please try again.';
                setDrawerError(msg);
                setStatus(msg);
            })
            .always(function () {
                $btn.prop('disabled', false).text(i18n.save || 'Save');
            });
    }

    // ---------------------------------------------------------------
    // Delete - ea_delete_customer / ea_delete_all_customers
    // ---------------------------------------------------------------
    function deleteCustomer(id) {
        showScreenLoader();
        ajaxPost('ea_delete_customer', { customer_id: id }, cfg.nonces.delete)
            .done(function (res) {
                if (res && res.success) {
                    fetchCustomers(currentSearch, currentPage);
                    setStatus(i18n.deletedSuccess || 'Customer deleted successfully.');
                } else {
                    hideScreenLoader();
                    var msg = (res && res.data && res.data.message) || (i18n.genericError || 'Something went wrong.');
                    setStatus(msg);
                }
            })
            .fail(function () {
                hideScreenLoader();
                setStatus(i18n.genericError || 'Something went wrong. Please try again.');
            });
    }

    function deleteAllCustomers() {
        showScreenLoader();
        ajaxPost('ea_delete_all_customers', {}, cfg.nonces.delete)
            .done(function (res) {
                if (res && res.success) {
                    setStatus(i18n.deletedAllSuccess || 'All customers deleted.');
                    fetchCustomers('', 1);
                } else {
                    hideScreenLoader();
                    var msg = (res && res.data && res.data.message) || (i18n.genericError || 'Something went wrong.');
                    setStatus(msg);
                }
            })
            .fail(function () {
                hideScreenLoader();
                setStatus(i18n.genericError || 'Something went wrong. Please try again.');
            });
    }

    function deleteMultipleCustomers(ids) {
        showScreenLoader();
        var requests = ids.map(function(id) {
            return ajaxPost('ea_delete_customer', { customer_id: id }, cfg.nonces.delete);
        });

        $.when.apply($, requests)
            .done(function () {
                fetchCustomers(currentSearch, currentPage);
                setStatus(i18n.deletedSuccess || 'Customers deleted successfully.');
            })
            .fail(function () {
                hideScreenLoader();
                setStatus(i18n.genericError || 'Something went wrong. Please try again.');
            });
    }

    // ---------------------------------------------------------------
    // Events
    // ---------------------------------------------------------------
    $(function () {
        $('#ea-mnui-per-page-select').val(String(perPage));
        fetchCustomers('', 1);

        $('.ea-mnui-add-new').on('click', function (e) {
            e.preventDefault();
            resetForm(true);
            openDrawer();
        });

        $(document).on('click', '.ea-mnui-view-bookings-row', function (e) {
            e.preventDefault();
            var id = $(this).closest('tr').data('id');
            openCustomerBookings(id);
        });

        $(document).on('click', '.ea-mnui-edit-row', function (e) {
            e.preventDefault();
            var id = $(this).closest('tr').data('id');
            openCustomerEdit(id);
        });

        $(document).on('click', '.ea-mnui-delete-row', function () {
            var id = $(this).closest('tr').data('id');
            window.eaConfirm({
                title: (i18n.deleteCustomer || 'Delete Customer'),
                message: i18n.confirmDelete || 'Are you sure you want to delete this customer?',
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    deleteCustomer(id);
                }
            });
        });

        $(document).on('click', '.ea-mnui-appt-tab', function () {
            var type = $(this).data('type');
            $('.ea-mnui-appt-tab').removeClass('is-active');
            $(this).addClass('is-active');
            currentApptType = type;
            if (currentCustomerId) {
                loadCustomerDetail(currentCustomerId, type);
            }
        });

        function checkBulkButton() {
            var checked = $('.ea-mnui-row-check:checked').length;
            $('.ea-mnui-delete-selected').toggle(checked > 0);

            var total = $('.ea-mnui-row-check').length;
            $('#ea-mnui-select-all').prop('checked', total > 0 && checked === total);
        }

        function selectedIds() {
            var ids = [];
            $('.ea-mnui-row-check:checked').each(function () {
                ids.push($(this).closest('tr').data('id'));
            });
            return ids;
        }

        $(document).on('change', '#ea-mnui-select-all', function () {
            $('.ea-mnui-row-check').prop('checked', $(this).prop('checked'));
            checkBulkButton();
        });

        $(document).on('change', '.ea-mnui-row-check', checkBulkButton);

        $('.ea-mnui-delete-selected').on('click', function (e) {
            e.preventDefault();
            var ids = selectedIds();
            if (!ids.length) return;

            window.eaConfirm({
                title: (i18n.deleteCustomers || 'Delete Customers'),
                message: (i18n.confirmDeleteSelected || 'Are you sure you want to delete %d selected customers?').replace('%d', ids.length),
                confirmLabel: i18n.delete || 'Delete',
                cancelLabel: i18n.cancel || 'Cancel',
                isDanger: true,
                onConfirm: function () {
                    deleteMultipleCustomers(ids);
                }
            });
        });

        var searchTimer = null;
        $('#ea-mnui-search').on('keyup change', function () {
            var val = $.trim($(this).val()) || '';
            if (currentSearch === val) {
                return;
            }
            currentSearch = val;

            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                fetchCustomers(currentSearch, 1);
            }, 300);
        });

        $(document).on('click', '.ea-mnui-page-btn', function (e) {
            e.preventDefault();
            var page = parseInt($(this).data('page'), 10);
            if (page) {
                fetchCustomers(currentSearch, page);
            }
        });

        $(document).on('change', '#ea-mnui-per-page-select', function () {
            perPage = typeof window.eaNormalizePerPage === 'function'
                ? window.eaNormalizePerPage($(this).val(), ALLOWED_PER_PAGE, 10)
                : 10;
            window.localStorage.setItem('ea-mnui-customers-per-page', perPage);
            fetchCustomers(currentSearch, 1);
        });

        $('#ea-mnui-drawer-close, .ea-mnui-drawer-cancel').on('click', function (e) {
            e.preventDefault();
            closeDrawer();
        });

        $('#ea-mnui-drawer-overlay').on('click', closeDrawer);

        $('#ea-mnui-drawer-form').on('submit', function (e) {
            e.preventDefault();
            saveCustomer();
        });
    });
}(jQuery));