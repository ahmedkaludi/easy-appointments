/**
 * Easy Appointments - Modern 2026 FullCalendar Controller
 * Single shared controller handling filters, live search, status pills, and body-mounted detail modal.
 */
(function ($) {
    'use strict';

    var STATUS_CLASSES = {
        confirmed: 'ea-evt-confirmed',
        pending: 'ea-evt-pending',
        reserved: 'ea-evt-reserved',
        canceled: 'ea-evt-canceled',
        expired: 'ea-evt-expired'
    };

    function escapeHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function buildSelectOptions($select, items, placeholder, lockedVal) {
        $select.empty();
        $select.append('<option value="">' + escapeHtml(placeholder) + '</option>');
        $.each(items || [], function (_, item) {
            $select.append('<option value="' + escapeHtml(item.id) + '">' + escapeHtml(item.name) + '</option>');
        });
        if (lockedVal) {
            $select.val(String(lockedVal)).prop('disabled', true);
        }
    }

    function viewDisplayLabel(viewName, buttonText) {
        if (viewName === 'month') return buttonText.month || 'Month';
        if (viewName.indexOf('Week') !== -1 && viewName.indexOf('list') === -1) return buttonText.week || 'Week';
        if (viewName.indexOf('Day') !== -1 && viewName.indexOf('list') === -1) return buttonText.day || 'Day';
        if (viewName.indexOf('list') === 0) return buttonText.list || 'List';
        return viewName;
    }

    function getSharedModal(i18nClose) {
        var $backdrop = $('#ea-fc-modal-backdrop');
        if (!$backdrop.length) {
            $backdrop = $(
                '<div id="ea-fc-modal-backdrop" class="ea-fc-modal-backdrop" role="dialog" aria-modal="true">' +
                    '<div class="ea-fc-modal">' +
                        '<div class="ea-fc-modal-head">' +
                            '<div class="ea-fc-modal-head-left">' +
                                '<span class="ea-fc-modal-id"></span>' +
                                '<h3 class="ea-fc-modal-title"></h3>' +
                                '<span class="ea-fc-modal-badge"></span>' +
                            '</div>' +
                            '<button type="button" class="ea-fc-modal-close" aria-label="' + escapeHtml(i18nClose) + '">&times;</button>' +
                        '</div>' +
                        '<div class="ea-fc-modal-body"></div>' +
                    '</div>' +
                '</div>'
            ).appendTo(document.body);

            $backdrop.on('click', function (e) {
                if (e.target === this || $(e.target).closest('.ea-fc-modal-close').length) {
                    $backdrop.removeClass('is-open');
                }
            });

            $(document).on('keydown.eaFcModal', function (e) {
                if (e.key === 'Escape') {
                    $backdrop.removeClass('is-open');
                }
            });
        }
        return $backdrop;
    }

    window.EAModernFullCalendar = {
        init: function (cfg) {
            var $wrap = $('#' + cfg.wrapId);
            var $cal = $('#' + cfg.calId);
            if (!$wrap.length || !$cal.length) return;

            var state = {
                activeStatus: null,
                hoverStatus: null,
                searchTerm: '',
                location: cfg.location || '',
                service: cfg.service || '',
                worker: cfg.worker || ''
            };

            var $modalBackdrop = getSharedModal(cfg.i18n.close || 'Close');

            if (cfg.showFilters) {
                var syncDropdown = function (selector, items, placeholder, lockedVal) {
                    var $sel = $wrap.find(selector);
                    if (!lockedVal && (!items || !items.length)) {
                        $sel.hide();
                        return;
                    }
                    buildSelectOptions($sel.show(), items, placeholder, lockedVal);
                };
                syncDropdown('.ea-fc-filter-location', cfg.locations, cfg.i18n.allLocations, cfg.location);
                syncDropdown('.ea-fc-filter-worker', cfg.workers, cfg.i18n.allStaff, cfg.worker === 'logged' ? '' : cfg.worker);
                syncDropdown('.ea-fc-filter-service', cfg.services, cfg.i18n.allServices, cfg.service);
            }

            var $viewSwitcher = $wrap.find('.ea-fc-view-switcher').empty();
            var viewList = $.grep((cfg.views || '').split(','), function (v) { return $.trim(v) !== ''; });
            $.each(viewList, function (_, vName) {
                vName = $.trim(vName);
                var $btn = $('<button type="button" class="ea-fc-view-btn" data-view="' + escapeHtml(vName) + '">' + escapeHtml(viewDisplayLabel(vName, cfg.buttonText)) + '</button>');
                if (vName === cfg.defaultView) $btn.addClass('is-active');
                $viewSwitcher.append($btn);
            });

            function syncResetButton() {
                var hasFilter = !!state.activeStatus || $.trim(state.searchTerm) !== '' ||
                    (!cfg.location && !!state.location) ||
                    (!cfg.service && !!state.service) ||
                    (cfg.worker !== 'logged' && !cfg.worker && !!state.worker);
                $wrap.find('.ea-fc-clear-filters').toggle(hasFilter);
            }

            function applyClientFilters() {
                var q = $.trim(state.searchTerm).toLowerCase();
                $cal.find('.fc-event, .fc-list-item').each(function () {
                    var $el = $(this);
                    var status = $el.attr('data-status') || '';
                    var text = $el.attr('data-search') || '';
                    var matchStatus = !state.activeStatus || status === state.activeStatus;
                    var matchSearch = !q || text.indexOf(q) !== -1;
                    $el.toggleClass('is-filtered-out', !(matchStatus && matchSearch));

                    if (state.hoverStatus && !state.activeStatus) {
                        $el.css('opacity', status === state.hoverStatus ? '1' : '0.42');
                    } else {
                        $el.css('opacity', '');
                    }
                });
                syncResetButton();
            }

            function updateStatusCounts(events) {
                var counts = { confirmed: 0, pending: 0, reserved: 0, canceled: 0 };
                $.each(events || [], function (_, ev) {
                    if (counts.hasOwnProperty(ev.status)) counts[ev.status]++;
                });
                $wrap.find('.ea-fc-status-pill').each(function () {
                    var $pill = $(this);
                    var key = $pill.data('status');
                    $pill.find('.ea-fc-status-count').text(counts[key] || 0);
                });
            }

            function openDetailModal(calEvent) {
                var canView = !!cfg.eventShow;
                var canEdit = !!cfg.manageShow && !!cfg.currentUser && (cfg.canManageAll || String(cfg.currentUser) === String(calEvent.user));
                if (!canView && !canEdit) return;

                var statusKey = calEvent.status || 'confirmed';
                $modalBackdrop.find('.ea-fc-modal-id').text('#' + calEvent.id);
                $modalBackdrop.find('.ea-fc-modal-title').text(calEvent.title || '');
                $modalBackdrop.find('.ea-fc-modal-badge')
                    .attr('class', 'ea-fc-modal-badge is-' + escapeHtml(statusKey))
                    .text(cfg.statusLabels[statusKey] || statusKey);

                var $body = $modalBackdrop.find('.ea-fc-modal-body');
                $body.html('<p style="color:#64748b;margin:0;">' + escapeHtml(cfg.i18n.loading) + '</p>');
                $modalBackdrop.addClass('is-open');

                // Store active calendar instance on modal for edit/submit handlers
                $modalBackdrop.data('eaFcInstance', $cal).data('eaFcCfg', cfg);

                var sep = (wpApiSettings.root.indexOf('?') !== -1) ? '&' : '?';
                var url = wpApiSettings.root + 'easy-appointments/v1/appointment/' + calEvent.id + sep +
                    'hash=' + encodeURIComponent(calEvent.hash || '') +
                    (canView ? '&eventpopup=yes' : '') +
                    (canEdit ? '&edit=yes' : '') +
                    '&return_url=' + encodeURIComponent(window.location.href) +
                    '&_wpnonce=' + encodeURIComponent(wpApiSettings.nonce);

                $.get(url).done(function (html) {
                    $body.html(html);
                }).fail(function () {
                    $body.html('<div class="ea-fc-panel-msg is-err">' + escapeHtml(cfg.i18n.loadFailed) + '</div>');
                });
            }

            var fcViews = {
                month: { titleFormat: cfg.monthHeaderFormat },
                week: { titleFormat: cfg.weekHeaderFormat },
                day: { titleFormat: cfg.dayHeaderFormat }
            };
            if (cfg.monthColumnHeaderFormat) fcViews.month.columnHeaderFormat = cfg.monthColumnHeaderFormat;
            if (cfg.weekColumnHeaderFormat) fcViews.week.columnHeaderFormat = cfg.weekColumnHeaderFormat;
            if (cfg.dayColumnHeaderFormat) fcViews.day.columnHeaderFormat = cfg.dayColumnHeaderFormat;
            if (cfg.listHeaderFormat) fcViews.list = { titleFormat: cfg.listHeaderFormat };
            if (cfg.monthTimeFormat) fcViews.month.timeFormat = cfg.monthTimeFormat;
            if (cfg.weekTimeFormat) fcViews.week.timeFormat = cfg.weekTimeFormat;
            if (cfg.dayTimeFormat) fcViews.day.timeFormat = cfg.dayTimeFormat;
            if (cfg.listTimeFormat) {
                fcViews.list = fcViews.list || {};
                fcViews.list.timeFormat = cfg.listTimeFormat;
            }

            var fcOpts = {
                header: false,
                dayNamesShort: cfg.dayNamesShort,
                dayNames: cfg.dayNames,
                monthNamesShort: cfg.monthNamesShort,
                monthNames: cfg.monthNames,
                buttonText: cfg.buttonText,
                allDayText: cfg.allDayText || 'all-day',
                eventLimitText: cfg.eventLimitText || 'more',
                noEventsMessage: cfg.noEventsMessage || 'No events to display',
                views: fcViews,
                isRTL: !!cfg.isRTL,
                defaultView: cfg.defaultView,
                showNonCurrentDates: false,
                timeFormat: cfg.timeFormat,
                displayEventEnd: !!cfg.displayEventEnd,
                weekNumbers: !!cfg.weekNumbers,
                firstDay: cfg.firstDay,
                defaultDate: cfg.defaultDate,
                nowIndicator: true,
                navLinks: true,
                editable: false,
                eventLimit: 3,
                events: {
                    url: wpApiSettings.root + 'easy-appointments/v1/appointments',
                    type: 'GET',
                    data: function () {
                        var params = {
                            _wpnonce: wpApiSettings.nonce,
                            hide_cancelled: cfg.hideCancelled,
                            title_field: cfg.titleField
                        };
                        if (state.location) params.location = state.location;
                        if (state.service) params.service = state.service;
                        if (state.worker) params.worker = state.worker;
                        if (cfg.serviceColor) params.color = 'true';
                        return params;
                    },
                    error: function () {
                        console.log('there was an error while fetching events!');
                    }
                },
                viewRender: function (view) {
                    $wrap.find('.ea-fc-modern-title').text(view.title || '');
                    $viewSwitcher.find('.ea-fc-view-btn').each(function () {
                        $(this).toggleClass('is-active', $(this).data('view') === view.name);
                    });
                },
                eventRender: function (event, element, view) {
                    var statusClass = STATUS_CLASSES[event.status] || 'ea-evt-reserved';
                    element.addClass(statusClass);
                    element.attr('data-status', event.status || '');
                    element.attr('data-search', (event.title || '').toLowerCase());

                    var activeTimeFormat = (view && typeof view.opt === 'function' && view.opt('timeFormat')) || cfg.timeFormat || 'H:mm';
                    var startText = event.start ? moment(event.start).format(activeTimeFormat) : '';
                    element.attr('title', (startText ? startText + ' — ' : '') + (event.title || ''));

                    if (cfg.serviceColor && event.color) {
                        element.attr('style', 'border-color:' + event.color + ' !important; background:' + event.color + '1a !important; color:#0f172a !important;');
                    }
                    if (element.hasClass('fc-day-grid-event')) {
                        element.find('.fc-content').prepend('<span class="ea-fc-evt-dot"></span>');
                    }
                },
                eventAfterAllRender: function () {
                    updateStatusCounts($cal.fullCalendar('clientEvents'));
                    applyClientFilters();
                },
                eventClick: function (calEvent, jsEvent) {
                    jsEvent.preventDefault();
                    openDetailModal(calEvent);
                }
            };

            if (cfg.columnHeaderFormat) {
                fcOpts.columnHeaderFormat = cfg.columnHeaderFormat;
            }
            if (cfg.slotLabelFormat) {
                fcOpts.slotLabelFormat = cfg.slotLabelFormat;
            }
            if (cfg.listDayFormat) {
                fcOpts.listDayFormat = cfg.listDayFormat;
            }
            if (cfg.listDayAltFormat !== null && cfg.listDayAltFormat !== undefined && cfg.listDayAltFormat !== '') {
                fcOpts.listDayAltFormat = cfg.listDayAltFormat;
            }
            if (cfg.dayPopoverFormat) {
                fcOpts.dayPopoverFormat = cfg.dayPopoverFormat;
            }
            if (cfg.titleRangeSeparator) {
                fcOpts.titleRangeSeparator = cfg.titleRangeSeparator;
            }
            if (cfg.displayEventTime !== null && cfg.displayEventTime !== undefined) {
                fcOpts.displayEventTime = !!cfg.displayEventTime;
            }
            if (cfg.minDate || cfg.maxDate) {
                fcOpts.validRange = {};
                if (cfg.minDate) fcOpts.validRange.start = cfg.minDate;
                if (cfg.maxDate) fcOpts.validRange.end = cfg.maxDate;
            }

            $cal.fullCalendar(fcOpts);

            $wrap.on('click', '.ea-fc-nav-today', function () { $cal.fullCalendar('today'); });
            $wrap.on('click', '.ea-fc-nav-prev', function () { $cal.fullCalendar('prev'); });
            $wrap.on('click', '.ea-fc-nav-next', function () { $cal.fullCalendar('next'); });
            $wrap.on('click', '.ea-fc-view-btn', function () { $cal.fullCalendar('changeView', $(this).data('view')); });

            $wrap.on('change', '.ea-fc-filter-location, .ea-fc-filter-worker, .ea-fc-filter-service', function () {
                var $sel = $(this);
                var key = $sel.data('filter');
                if (key === 'worker' && cfg.worker === 'logged' && !$sel.val()) {
                    state.worker = 'logged';
                } else {
                    state[key] = $sel.val() || '';
                }
                syncResetButton();
                $cal.fullCalendar('refetchEvents');
            });

            $wrap.on('input', '.ea-fc-search-input', function () {
                state.searchTerm = $(this).val() || '';
                applyClientFilters();
            });

            $wrap.on('click', '.ea-fc-status-pill', function () {
                var clicked = $(this).data('status');
                state.activeStatus = (state.activeStatus === clicked) ? null : clicked;
                $wrap.find('.ea-fc-status-pill').each(function () {
                    var s = $(this).data('status');
                    $(this)
                        .toggleClass('is-active', state.activeStatus === s)
                        .toggleClass('is-dimmed', !!state.activeStatus && state.activeStatus !== s);
                });
                applyClientFilters();
            });

            $wrap.on('mouseenter', '.ea-fc-status-pill', function () {
                state.hoverStatus = $(this).data('status');
                applyClientFilters();
            }).on('mouseleave', '.ea-fc-status-pill', function () {
                state.hoverStatus = null;
                applyClientFilters();
            });

            $wrap.on('click', '.ea-fc-clear-filters', function () {
                var refetch = false;
                state.activeStatus = null;
                state.searchTerm = '';
                $wrap.find('.ea-fc-search-input').val('');
                $wrap.find('.ea-fc-status-pill').removeClass('is-active is-dimmed');

                if (!cfg.location && state.location) { state.location = ''; $wrap.find('.ea-fc-filter-location').val(''); refetch = true; }
                if (!cfg.service && state.service) { state.service = ''; $wrap.find('.ea-fc-filter-service').val(''); refetch = true; }
                if (!cfg.worker && state.worker) { state.worker = ''; $wrap.find('.ea-fc-filter-worker').val(''); refetch = true; }

                applyClientFilters();
                if (refetch) $cal.fullCalendar('refetchEvents');
            });

            // Bind modal edit/cancel/submit handlers once per modal backdrop
            if (!$modalBackdrop.data('eaFcEventsBound')) {
                $modalBackdrop.data('eaFcEventsBound', true);

                $modalBackdrop.on('click', '.ea-edit-appointment-icon', function () {
                    $modalBackdrop.find('.ea-edit-appointment-wrapper').show();
                    $modalBackdrop.find('#ea_event_popup, .ea-edit-appointment-icon').hide();
                });

                $modalBackdrop.on('click', '.ea-cancel-edit', function () {
                    $modalBackdrop.find('.ea-edit-appointment-wrapper').hide();
                    $modalBackdrop.find('#ea_event_popup, .ea-edit-appointment-icon').show();
                });

                $modalBackdrop.on('submit', '#ea-appointment-edit-form', function (e) {
                    e.preventDefault();
                    var activeCfg = $modalBackdrop.data('eaFcCfg');
                    var $activeCal = $modalBackdrop.data('eaFcInstance');
                    if (!activeCfg || !activeCfg.manageShow || !activeCfg.currentUser) return;

                    var formData = $(this).serialize();
                    $.post(activeCfg.ajaxUrl, formData + '&action=ea_update_customer_data', function (res) {
                        var $body = $modalBackdrop.find('.ea-fc-modal-body');
                        $body.find('.ea-fc-panel-msg').remove();
                        if (res && res.success) {
                            $body.prepend('<div class="ea-fc-panel-msg is-ok">' + escapeHtml(activeCfg.i18n.updatedOk) + '</div>');
                            if ($activeCal && $activeCal.length) {
                                $activeCal.fullCalendar('refetchEvents');
                            }
                        } else {
                            $body.prepend('<div class="ea-fc-panel-msg is-err">' + escapeHtml(activeCfg.i18n.updatedErr) + '</div>');
                        }
                    });
                });
            }
        }
    };
})(jQuery);
