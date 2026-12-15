/**
 * Easy Appointments - Common UI utilities.
 */
(function ($) {
    'use strict';

    function decodeEntities(str) {
        if (!str) return '';
        return str
            .replace(/&quot;/g, '"')
            .replace(/&#039;/g, "'")
            .replace(/&#39;/g, "'")
            .replace(/&lt;/g, '<')
            .replace(/&gt;/g, '>')
            .replace(/&amp;/g, '&');
    }

    /**
     * Safely escape a string for insertion into HTML elements and HTML attributes.
     * Escapes &, <, >, ", and '.
     *
     * @param {*} value
     * @return {string}
     */
    window.eaEscapeHtml = function (value) {
        if (value === undefined || value === null) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    /**
     * Show a custom confirmation modal in the new UI style.
     *
     * @param {Object} options Configuration options.
     *   - title {string} Title of the modal.
     *   - message {string} Body message.
     *   - confirmLabel {string} Text for the confirm button.
     *   - cancelLabel {string} Text for the cancel button.
     *   - isDanger {boolean} Whether the confirm action is a danger action (styled red).
     *   - onConfirm {function} Callback when confirmed.
     *   - onCancel {function} Callback when cancelled/closed.
     */
    window.eaConfirm = function (options) {
        var defaults = {
            title: (window.eaCommonI18n && window.eaCommonI18n.confirmAction) || 'Confirm Action',
            message: (window.eaCommonI18n && window.eaCommonI18n.areYouSureProceed) || 'Are you sure you want to proceed?',
            confirmLabel: (window.eaCommonI18n && window.eaCommonI18n.confirm) || 'Confirm',
            cancelLabel: (window.eaCommonI18n && window.eaCommonI18n.cancel) || 'Cancel',
            isDanger: true,
            onConfirm: function () {},
            onCancel: function () {}
        };

        var settings = $.extend({}, defaults, options);

        // Create overlay and box
        var $overlay = $('<div class="ea-mnui-confirm-overlay"></div>');
        var $box = $('<div class="ea-mnui-confirm-box"></div>');

        // Content container
        var $content = $('<div class="ea-mnui-confirm-content"></div>');

        // Icon based on type
        var iconColorClass = settings.isDanger ? 'is-danger' : 'is-primary';
        var $iconWrap = $('<div class="ea-mnui-confirm-icon-wrap"></div>').addClass(iconColorClass);
        
        var iconSvg = settings.isDanger 
            ? '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>'
            : '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
        
        $iconWrap.html(iconSvg);
        $content.append($iconWrap);

        // Text Group (Title + Message)
        var $textGroup = $('<div class="ea-mnui-confirm-text"></div>');
        $textGroup.append($('<h3 class="ea-mnui-confirm-title"></h3>').text(decodeEntities(settings.title)));
        $textGroup.append($('<p class="ea-mnui-confirm-message"></p>').text(decodeEntities(settings.message)));
        $content.append($textGroup);

        // Footer
        var $footer = $('<div class="ea-mnui-confirm-footer"></div>');
        var $cancelBtn = null;
        if (settings.cancelLabel) {
            $cancelBtn = $('<button type="button" class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-confirm-cancel"></button>').text(settings.cancelLabel);
            $footer.append($cancelBtn);
        }
        
        var submitClass = settings.isDanger ? 'ea-mnui-btn-danger' : 'ea-mnui-btn-primary';
        var $submitBtn = $('<button type="button" class="ea-mnui-btn ea-mnui-confirm-submit"></button>')
            .addClass(submitClass)
            .text(settings.confirmLabel);

        $footer.append($submitBtn);

        $box.append($content).append($footer);
        $overlay.append($box);
        $('body').append($overlay);

        // Animate open
        // We trigger reflow first to ensure the transition runs
        $overlay[0].offsetHeight;
        $overlay.addClass('is-open');

        function closeConfirm(callback) {
            $overlay.removeClass('is-open');
            setTimeout(function () {
                $overlay.remove();
                if (typeof callback === 'function') {
                    callback();
                }
            }, 200);
        }

        $submitBtn.on('click', function (e) {
            e.preventDefault();
            closeConfirm(settings.onConfirm);
        });

        $cancelBtn.on('click', function (e) {
            e.preventDefault();
            closeConfirm(settings.onCancel);
        });

        // Close on ESC key
        var handleEsc = function (e) {
            if (e.which === 27) {
                $(document).off('keydown', handleEsc);
                closeConfirm(settings.onCancel);
            }
        };
        $(document).on('keydown', handleEsc);

        // Close on clicking overlay background
        $overlay.on('click', function (e) {
            if (e.target === this) {
                closeConfirm(settings.onCancel);
            }
        });
    };

    /**
     * Render smart pagination controls with ellipsis into a container element.
     *
     * @param {jQuery|string} container Container element or selector.
     * @param {Object} options Options:
     *   - currentPage {number} Current page number (1-based).
     *   - totalPages {number} Total number of pages.
     *   - btnClass {string} CSS class for page buttons.
     *   - ellipsisClass {string} CSS class for ellipsis span.
     *   - activeClass {string} CSS class for the active page button.
     *   - disabledClass {string} CSS class for disabled buttons.
     */
    window.eaRenderPagination = function (container, options) {
        var $pag = $(container);
        if (!$pag.length) {
            return;
        }
        $pag.empty();

        var totalPages = parseInt(options && options.totalPages, 10) || 0;
        var currentPage = parseInt(options && options.currentPage, 10) || 1;
        var btnClass = (options && options.btnClass) || 'ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn';
        var ellipsisClass = (options && options.ellipsisClass) || 'ea-mnui-pagination-ellipsis';
        var activeClass = (options && options.activeClass) || 'is-active';
        var disabledClass = (options && options.disabledClass) || 'is-disabled';

        if (totalPages <= 1) {
            return;
        }

        if (currentPage < 1) {
            currentPage = 1;
        }
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }

        // Previous button
        var isPrevDisabled = currentPage <= 1;
        var $prevBtn = $('<button type="button" class="' + btnClass + (isPrevDisabled ? ' ' + disabledClass : '') + '" data-page="' + (currentPage - 1) + '"' + (isPrevDisabled ? ' disabled' : '') + ' aria-label="Previous page">&larr;</button>');
        $pag.append($prevBtn);

        // Calculate page list with ellipsis
        var items = [];
        if (totalPages <= 7) {
            for (var i = 1; i <= totalPages; i++) {
                items.push(i);
            }
        } else if (currentPage <= 4) {
            for (var j = 1; j <= 5; j++) {
                items.push(j);
            }
            items.push('...');
            items.push(totalPages);
        } else if (currentPage >= totalPages - 3) {
            items.push(1);
            items.push('...');
            for (var k = totalPages - 4; k <= totalPages; k++) {
                items.push(k);
            }
        } else {
            items.push(1);
            items.push('...');
            for (var m = currentPage - 1; m <= currentPage + 1; m++) {
                items.push(m);
            }
            items.push('...');
            items.push(totalPages);
        }

        $.each(items, function (index, item) {
            if (item === '...') {
                $pag.append($('<span class="' + ellipsisClass + '">&hellip;</span>'));
            } else {
                var isActive = item === currentPage;
                var $btn = $('<button type="button" class="' + btnClass + (isActive ? ' ' + activeClass : '') + '" data-page="' + item + '"' + (isActive ? ' disabled' : '') + '>' + item + '</button>');
                $pag.append($btn);
            }
        });

        // Next button
        var isNextDisabled = currentPage >= totalPages;
        var $nextBtn = $('<button type="button" class="' + btnClass + (isNextDisabled ? ' ' + disabledClass : '') + '" data-page="' + (currentPage + 1) + '"' + (isNextDisabled ? ' disabled' : '') + ' aria-label="Next page">&rarr;</button>');
        $pag.append($nextBtn);
    };

    /**
     * Validate a per-page setting against an allowed list.
     *
     * @param {*} value Candidate value.
     * @param {number[]} allowed Allowed positive integer values (0 allowed if included).
     * @param {number} fallback Default value when invalid.
     * @return {number}
     */
    window.eaNormalizePerPage = function (value, allowed, fallback) {
        var list = $.isArray(allowed) && allowed.length ? allowed : [10, 25, 50, 100];
        var def = typeof fallback === 'number' ? fallback : 10;
        var parsed = parseInt(value, 10);
        return $.inArray(parsed, list) !== -1 ? parsed : def;
    };

    /**
     * Render the "Showing X-Y of Z ..." summary and toggle the pagination footer.
     *
     * @param {Object} options
     */
    window.eaRenderTotalCount = function (options) {
        var opts = options || {};
        var $container = $(opts.container);
        var $countEl = $(opts.countEl);
        var totalRecords = parseInt(opts.totalRecords, 10) || 0;
        var pageLength = parseInt(opts.pageLength, 10) || 0;
        var currentPage = Math.max(1, parseInt(opts.currentPage, 10) || 1);
        var perPage = parseInt(opts.perPage, 10);
        if (isNaN(perPage)) {
            perPage = 10;
        }

        if (!totalRecords || !pageLength) {
            if ($countEl.length) {
                $countEl.text('');
            }
            if ($container.length) {
                $container.hide();
            }
            return;
        }

        var text = '';
        if (totalRecords === 1) {
            text = (opts.showingSingle || 'Showing %d item').replace('%d', 1);
        } else if (perPage <= 0) {
            if (opts.showingAll) {
                text = opts.showingAll.replace('%d', totalRecords);
            } else {
                text = (opts.showingRange || 'Showing %1$d–%2$d of %3$d items')
                    .replace('%1$d', 1)
                    .replace('%2$d', totalRecords)
                    .replace('%3$d', totalRecords);
            }
        } else {
            var start = ((currentPage - 1) * perPage) + 1;
            var end = Math.min(totalRecords, start + pageLength - 1);
            text = (opts.showingRange || 'Showing %1$d–%2$d of %3$d items')
                .replace('%1$d', start)
                .replace('%2$d', end)
                .replace('%3$d', totalRecords);
        }

        if ($countEl.length) {
            $countEl.text(text);
        }
        if ($container.length) {
            $container.css('display', 'flex');
        }
    };

    // Auto-select text on clicking or focusing time input fields so typing replaces text starting with first number
    $(document).on('focus click', 'input.ea-mnui-time-input, input.ea-nsui-time-input, input[data-key="cancel_time"], #ea-mnui-input-time_from, #ea-mnui-input-time_to', function () {
        var input = this;
        setTimeout(function () {
            if (typeof input.select === 'function') {
                input.select();
            }
        }, 50);
    });

})(jQuery);
