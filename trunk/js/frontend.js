;(function ( $, window, document, undefined ) {

    var pluginName = "eaStandard",

        defaults = {
            overview_selector: "#ea-appointments-overview",
            overview_template: null,
            initScrollOff: false
        };

    // The actual plugin constructor
    function Plugin(element, options) {
        this.element = element;
        this.$element = jQuery(element);
        this.settings = jQuery.extend({}, defaults, options);
        this._defaults = defaults;
        this._name = pluginName;
        this.init();
    }

    jQuery.extend(Plugin.prototype, {
        isMultiServiceEnabled: function () {
            return typeof ea_settings !== 'undefined' && ea_settings['services.allow_multiple'] === '1';
        },

        getSelectedServiceIds: function () {
            if (!this.isMultiServiceEnabled()) {
                var v = this.$element.find('select[name="service"], [name="service"]').first().val();
                return v ? [String(v)] : [];
            }

            if (Array.isArray(this.selectedServiceIds)) {
                return this.selectedServiceIds.slice();
            }

            var rawVal = this.$element.find('select[name="service"], [name="service"]').first().val();
            if (!rawVal) {
                return [];
            }

            return String(rawVal).split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        },

        getSelectedServiceCsv: function () {
            return this.getSelectedServiceIds().join(',');
        },

        getSelectedServicesMeta: function () {
            var $select = this.$element.find('select[name="service"], [name="service"]').first();
            var ids = this.getSelectedServiceIds();
            var names = [];
            var rawNames = [];
            var descriptions = [];
            var totalPrice = 0;
            var totalDuration = 0;

            ids.forEach(function (id) {
                var $opt = $select.find('option').filter(function () {
                    return String(jQuery(this).val()) === String(id);
                }).first();
                if (!$opt.length) return;
                var text = $opt.text().trim();
                var rawName = $opt.data('raw-name') || text;
                if (text) names.push(text);
                if (rawName) rawNames.push(rawName);
                var p = parseFloat($opt.data('price'));
                if (!isNaN(p)) totalPrice += p;
                var d = parseInt($opt.data('duration'), 10);
                if (!isNaN(d)) totalDuration += d;
                var desc = $opt.data('description');
                if (desc) descriptions.push(desc);
            });

            return {
                count: names.length,
                namesText: names.join(', '),
                rawNamesText: rawNames.join(', '),
                price: Math.round(totalPrice * 100) / 100,
                duration: totalDuration,
                descriptions: descriptions.join('<br>')
            };
        },

        onMultiServiceChanged: function () {
            var $select = this.$element.find('select[name="service"], [name="service"]').first();
            var ids = this.getSelectedServiceIds();
            $select.val(ids.length ? ids[0] : '');
            this.getNextOptions({ target: $select[0] });
        },

        initStandardMultiServiceBox: function () {
            var plugin = this;
            var $select = plugin.$element.find('select[name="service"]').first();
            if (!$select.length || $select.next('.ea-multi-service-wrap').length) {
                return;
            }

            $select.addClass('ea-service-select-hidden');

            var $wrap = jQuery(
                '<div class="ea-multi-service-wrap">' +
                    '<div class="ea-multi-service-list"></div>' +
                    '<div class="ea-multi-service-summary" style="display:none;"></div>' +
                '</div>'
            );
            $select.after($wrap);

            function renderBoxes() {
                var $list = $wrap.find('.ea-multi-service-list');
                $list.empty();

                var validValues = [];
                $select.find('option').each(function () {
                    var v = String(jQuery(this).val() || '');
                    if (v !== '') validValues.push(v);
                });

                if (!Array.isArray(plugin.selectedServiceIds)) {
                    var pre = $select.val();
                    plugin.selectedServiceIds = (pre && validValues.indexOf(String(pre)) !== -1) ? [String(pre)] : [];
                } else {
                    plugin.selectedServiceIds = plugin.selectedServiceIds.filter(function (id) {
                        return validValues.indexOf(String(id)) !== -1;
                    });
                }

                $select.find('option').each(function () {
                    var $opt = jQuery(this);
                    var val = $opt.attr('value') !== undefined ? String($opt.attr('value')) : String($opt.val() || '');
                    if (val === '') {
                        return;
                    }
                    var labelText = $opt.data('raw-name') || $opt.text().trim();
                    var dur = parseInt($opt.data('duration'), 10);
                    var price = $opt.data('price');
                    var currency = $select.data('currency') || ea_settings['trans.currency'] || '';
                    var metaParts = [];
                    if (!isNaN(dur) && dur > 0) metaParts.push(dur + ' ' + (ea_settings['trans.min'] || 'min'));
                    if (price !== undefined && price !== '' && ea_settings['price.hide'] !== '1' && ea_settings['price.hide.service'] !== '1') {
                        var dispPrice = (ea_settings['hide.decimal_in_price'] == '1' && !isNaN(price)) ? Math.round(price) : price;
                        metaParts.push(ea_settings['currency.before'] === '1' ? (currency + dispPrice) : (dispPrice + currency));
                    }

                    var checked = plugin.selectedServiceIds.indexOf(val) !== -1;
                    var $item = jQuery(
                        '<label class="ea-multi-service-item' + (checked ? ' is-selected' : '') + '">' +
                            '<span class="ea-multi-service-left">' +
                                '<input type="checkbox" value="' + _.escape(val) + '"' + (checked ? ' checked' : '') + ' />' +
                                '<span class="ea-multi-service-name">' + _.escape(labelText) + '</span>' +
                            '</span>' +
                            (metaParts.length ? '<span class="ea-multi-service-meta">' + _.escape(metaParts.join(' · ')) + '</span>' : '') +
                        '</label>'
                    );

                    $item.find('input[type="checkbox"]').on('change', function () {
                        var idVal = String(jQuery(this).val());
                        var idx = plugin.selectedServiceIds.indexOf(idVal);
                        if (jQuery(this).is(':checked')) {
                            if (idx === -1) plugin.selectedServiceIds.push(idVal);
                            $item.addClass('is-selected');
                        } else {
                            if (idx !== -1) plugin.selectedServiceIds.splice(idx, 1);
                            $item.removeClass('is-selected');
                        }
                        updateSummary();
                        plugin.onMultiServiceChanged();
                    });

                    $list.append($item);
                });

                updateSummary();
            }

            function updateSummary() {
                var $summary = $wrap.find('.ea-multi-service-summary');
                var meta = plugin.getSelectedServicesMeta();
                if (meta.count === 0) {
                    $summary.hide().empty();
                    return;
                }
                var currency = ea_settings['trans.currency'] || '';
                var dispPrice = (ea_settings['hide.decimal_in_price'] == '1') ? Math.round(meta.price) : meta.price;
                var parts = [meta.count + ' ' + (ea_settings['trans.selected'] || 'selected')];
                if (meta.duration > 0) {
                    parts.push(meta.duration + ' ' + (ea_settings['trans.min'] || 'min'));
                }
                if (ea_settings['price.hide'] !== '1' && ea_settings['price.hide.service'] !== '1') {
                    parts.push(ea_settings['currency.before'] === '1' ? (currency + dispPrice) : (dispPrice + currency));
                }
                $summary.text(parts.join(' · ')).show();
            }

            if (window.MutationObserver && $select[0]) {
                var stdObserver = new MutationObserver(function () {
                    renderBoxes();
                });
                stdObserver.observe($select[0], { childList: true });
            }

            renderBoxes();
        },

        isInfiniteConnection: function (conn) {
            if (!conn || !conn.day_to || conn.day_to === '0000-00-00') {
                return true;
            }
            var startStr = (conn.day_from && conn.day_from !== '0000-00-00') ? conn.day_from : moment().format('YYYY-MM-DD');
            var mFrom = moment(startStr, 'YYYY-MM-DD', true);
            var mTo   = moment(conn.day_to, 'YYYY-MM-DD', true);
            if (!mFrom.isValid() || !mTo.isValid()) {
                return false;
            }
            return mTo.diff(mFrom, 'years', true) >= 10;
        },

        parseDateStringLocal: function (str) {
            if (!str || str === '0000-00-00') return null;
            var parts = String(str).split('-');
            if (parts.length !== 3) return null;
            var y = parseInt(parts[0], 10);
            var m = parseInt(parts[1], 10) - 1;
            var d = parseInt(parts[2], 10);
            if (isNaN(y) || isNaN(m) || isNaN(d)) return null;
            return new Date(y, m, d);
        },

        resolveSettingDateBound: function (settingVal, fallbackToday) {
            var now = new Date();
            var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            if (settingVal === null || typeof settingVal === 'undefined' || settingVal === '') {
                return fallbackToday ? today : null;
            }
            if (typeof settingVal === 'number' || /^-?\d+$/.test(String(settingVal).trim())) {
                var d = new Date(today.getTime());
                d.setDate(d.getDate() + parseInt(settingVal, 10));
                return d;
            }
            var parsed = this.parseDateStringLocal(String(settingVal).trim());
            if (parsed) {
                return parsed;
            }
            return fallbackToday ? today : null;
        },

        getConnectionDateBounds: function () {
            var baseMin = this.resolveSettingDateBound(ea_settings.min_date, true);
            var hasExplicitMax = !(ea_settings.max_date === null || typeof ea_settings.max_date === 'undefined' || ea_settings.max_date === '');
            var baseMax = hasExplicitMax ? this.resolveSettingDateBound(ea_settings.max_date, false) : null;

            var locationId = this.$element.find('[name="location"]').val();
            var serviceCsv = this.getSelectedServiceCsv();
            var workerId   = this.$element.find('[name="worker"]').val();

            if (typeof ea_connections === 'undefined' || !Array.isArray(ea_connections) || ea_connections.length === 0 || !locationId || !serviceCsv || !workerId) {
                return { minDate: baseMin, maxDate: hasExplicitMax ? (baseMax || ea_settings.max_date) : null };
            }

            var serviceIdList = this.isMultiServiceEnabled() ? this.getSelectedServiceIds() : [String(serviceCsv)];
            var now = new Date();
            var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            var tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
            var plugin = this;

            var overallConnMin = null;
            var overallConnMax = null;

            for (var sIdx = 0; sIdx < serviceIdList.length; sIdx++) {
                var reqSid = serviceIdList[sIdx];
                var svcMin = null;
                var svcMax = null;
                var svcHasInfinite = false;
                var matchedCount = 0;

                for (var cIdx = 0; cIdx < ea_connections.length; cIdx++) {
                    var conn = ea_connections[cIdx];
                    if (conn.location == locationId && conn.service == reqSid && conn.worker == workerId) {
                        matchedCount++;

                        if (parseInt(conn.repeat_week, 10) === -1) {
                            svcMin = (!svcMin || tomorrow < svcMin) ? new Date(tomorrow.getTime()) : svcMin;
                            if (!svcHasInfinite) {
                                svcMax = (!svcMax || tomorrow > svcMax) ? new Date(tomorrow.getTime()) : svcMax;
                            }
                            continue;
                        }

                        var cFrom = plugin.parseDateStringLocal(conn.day_from);
                        if (cFrom) {
                            svcMin = (!svcMin || cFrom < svcMin) ? cFrom : svcMin;
                        }

                        if (plugin.isInfiniteConnection(conn)) {
                            svcHasInfinite = true;
                            svcMax = null;
                        } else if (!svcHasInfinite) {
                            var cTo = plugin.parseDateStringLocal(conn.day_to);
                            if (cTo && (!svcMax || cTo > svcMax)) {
                                svcMax = cTo;
                            }
                        }
                    }
                }

                if (matchedCount === 0) {
                    continue;
                }

                if (svcMin && (!overallConnMin || svcMin > overallConnMin)) {
                    overallConnMin = svcMin;
                }
                if (!svcHasInfinite && svcMax) {
                    if (!overallConnMax || svcMax < overallConnMax) {
                        overallConnMax = svcMax;
                    }
                }
            }

            var finalMin = baseMin || today;
            if (overallConnMin && overallConnMin > finalMin) {
                finalMin = overallConnMin;
            }

            var finalMax = null;
            if (overallConnMax) {
                finalMax = (baseMax && baseMax < overallConnMax) ? baseMax : overallConnMax;
            } else if (hasExplicitMax) {
                finalMax = baseMax || ea_settings.max_date;
            }

            return { minDate: finalMin, maxDate: finalMax };
        },

        applyConnectionDateBounds: function () {
            var $date = this.$element.find('.date');
            if (!$date.length || !$date.hasClass('hasDatepicker')) {
                return;
            }
            var bounds = this.getConnectionDateBounds();
            var minKey = bounds.minDate instanceof Date ? bounds.minDate.getTime() : String(bounds.minDate);
            var maxKey = bounds.maxDate instanceof Date ? bounds.maxDate.getTime() : String(bounds.maxDate);
            var key = minKey + '|' + maxKey;
            if (this._lastDateBoundsKey === key) {
                return;
            }
            this._lastDateBoundsKey = key;
            $date.datepicker('option', { minDate: bounds.minDate, maxDate: bounds.maxDate });
        },

        hasLocalFeedbackSubmitted: function (email) {
            if (typeof localStorage === 'undefined') {
                return false;
            }
            try {
                var raw = localStorage.getItem('ea_feedback_submitted_users');
                var list = raw ? JSON.parse(raw) : [];
                if (!Array.isArray(list)) return false;
                var key = email ? String(email).trim().toLowerCase() : '__anon__';
                return list.indexOf(key) !== -1;
            } catch (e) {
                return false;
            }
        },

        markLocalFeedbackSubmitted: function (email) {
            if (typeof localStorage === 'undefined') {
                return;
            }
            try {
                var raw = localStorage.getItem('ea_feedback_submitted_users');
                var list = raw ? JSON.parse(raw) : [];
                if (!Array.isArray(list)) list = [];
                var key = email ? String(email).trim().toLowerCase() : '__anon__';
                if (list.indexOf(key) === -1) {
                    list.push(key);
                    localStorage.setItem('ea_feedback_submitted_users', JSON.stringify(list));
                }
            } catch (e) {}
        },

        renderCustomerFeedbackBox: function (response) {
            var plugin = this;
            if (typeof ea_settings === 'undefined' || ea_settings['feedback.enabled'] !== '1') {
                return;
            }
            if (!response || response.ask_feedback !== true || !response.appointment_id || !response.feedback_token) {
                return;
            }
            var custEmail = response.feedback_email || '';
            if (plugin.hasLocalFeedbackSubmitted(custEmail)) {
                return;
            }

            plugin.$element.find('#ea-feedback-box').remove();

            var $box = jQuery(
                '<div id="ea-feedback-box" class="ea-feedback-card">' +
                    '<h4 class="ea-feedback-title">' + _.escape(ea_settings['trans.feedback-title'] || 'How was your booking experience?') + '</h4>' +
                    '<p class="ea-feedback-subtitle">' + _.escape(ea_settings['trans.feedback-subtitle'] || 'We would love your quick rating and feedback.') + '</p>' +
                    '<div class="ea-feedback-stars" role="radiogroup" aria-label="Rating">' +
                        '<button type="button" class="ea-feedback-star" data-rating="1" aria-label="1 star">&#9733;</button>' +
                        '<button type="button" class="ea-feedback-star" data-rating="2" aria-label="2 stars">&#9733;</button>' +
                        '<button type="button" class="ea-feedback-star" data-rating="3" aria-label="3 stars">&#9733;</button>' +
                        '<button type="button" class="ea-feedback-star" data-rating="4" aria-label="4 stars">&#9733;</button>' +
                        '<button type="button" class="ea-feedback-star" data-rating="5" aria-label="5 stars">&#9733;</button>' +
                    '</div>' +
                    '<textarea class="ea-feedback-comment" rows="3" maxlength="1000" placeholder="' + _.escape(ea_settings['trans.feedback-comment-placeholder'] || 'Share your thoughts or suggestions (optional)...') + '"></textarea>' +
                    '<div class="ea-feedback-error" style="display:none;"></div>' +
                    '<div class="ea-feedback-actions">' +
                        '<button type="button" class="ea-feedback-submit">' + _.escape(ea_settings['trans.feedback-submit'] || 'Submit Feedback') + '</button>' +
                        '<button type="button" class="ea-feedback-skip">' + _.escape(ea_settings['trans.feedback-skip'] || 'No thanks') + '</button>' +
                    '</div>' +
                '</div>'
            );

            var $successBox = plugin.$element.find('#ea-success-box:visible');
            if ($successBox.length) {
                var $btns = $successBox.find('#ea-overview-buttons');
                if ($btns.length) {
                    $btns.before($box);
                } else {
                    $successBox.append($box);
                }
            } else {
                var $final = plugin.$element.find('.step.final');
                if ($final.length) {
                    $final.append($box);
                } else {
                    plugin.$element.append($box);
                }
            }

            var selectedRating = 0;
            function paintStars(upto) {
                $box.find('.ea-feedback-star').each(function () {
                    var r = parseInt(jQuery(this).data('rating'), 10);
                    jQuery(this).toggleClass('is-active', r <= upto);
                });
            }

            $box.on('mouseenter', '.ea-feedback-star', function () {
                paintStars(parseInt(jQuery(this).data('rating'), 10));
            }).on('mouseleave', '.ea-feedback-stars', function () {
                paintStars(selectedRating);
            }).on('click', '.ea-feedback-star', function (e) {
                e.preventDefault();
                selectedRating = parseInt(jQuery(this).data('rating'), 10);
                paintStars(selectedRating);
                $box.find('.ea-feedback-error').hide().text('');
            });

            $box.on('click', '.ea-feedback-skip', function (e) {
                e.preventDefault();
                $box.fadeOut(150, function () { $box.remove(); });
            });

            $box.on('click', '.ea-feedback-submit', function (e) {
                e.preventDefault();
                if (selectedRating < 1 || selectedRating > 5) {
                    $box.find('.ea-feedback-error').text(ea_settings['trans.feedback-rating-required'] || 'Please select a star rating before submitting.').show();
                    return;
                }
                var $btn = jQuery(this);
                $btn.prop('disabled', true).text(ea_settings['trans.feedback-submitting'] || 'Submitting...');
                $box.find('.ea-feedback-error').hide();

                jQuery.post(ea_ajaxurl, {
                    action: 'ea_submit_feedback',
                    check: ea_settings['check'],
                    appointment_id: response.appointment_id,
                    feedback_token: response.feedback_token,
                    feedback_email: response.feedback_email || '',
                    feedback_name: response.feedback_name || '',
                    rating: selectedRating,
                    comment: $box.find('.ea-feedback-comment').val()
                }, function (res) {
                    plugin.markLocalFeedbackSubmitted(custEmail);
                    $box.html(
                        '<div class="ea-feedback-thanks">' +
                            '<span class="ea-feedback-thanks-icon">&#10003;</span> ' +
                            '<span>' + _.escape(ea_settings['trans.feedback-thank-you'] || 'Thank you for your feedback!') + '</span>' +
                        '</div>'
                    );
                }, 'json').fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : (ea_settings['trans.internal-error'] || 'Internal error. Please try again later.');
                    $box.find('.ea-feedback-error').text(msg).show();
                    $btn.prop('disabled', false).text(ea_settings['trans.feedback-submit'] || 'Submit Feedback');
                });
            });
        },

        vacation: function(workerId, day, serviceId) {
            serviceId = serviceId || null;
            var response = [true, day, ''];
            var serviceIds = serviceId ? String(serviceId).split(',').map(function (s) { return s.trim(); }).filter(Boolean) : [];

            if (typeof ea_service_start_data !== 'undefined') {
                jQuery.each(ea_service_start_data, function(index, service_start_data) {
                    var matchesService = serviceIds.length > 0
                        ? (serviceIds.indexOf(String(service_start_data.id)) !== -1)
                        : (serviceId == service_start_data.id);
                    if (matchesService && jQuery.inArray(day, service_start_data.booking_date_skip) !== -1) {
                        response = [false, 'blocked vacation', (ea_settings['trans.not-available'] || 'Not Available')];
                    }
                });
            }

            // block days from shortcode
            if (Array.isArray(ea_settings.block_days) && ea_settings.block_days.includes(day)) {
                return [
                    false,
                    'blocked',
                    ea_settings.block_days_tooltip
                ];
            }

            if (!Array.isArray(ea_vacations) || ea_vacations.length === 0) {
                return response;
            }

            if (!window.ea_partial_vacations) window.ea_partial_vacations = [];
            window.ea_partial_vacations = window.ea_partial_vacations.filter(function(v) {
                return !(v.day === day && v.workerId == workerId);
            });

            jQuery.each(ea_vacations, function(index, vacation) {
                // Check events
                // Case we have workers selected
                if (vacation.workers && vacation.workers.length > 0) {
                    // extract worker ids
                    var workerIds = jQuery.map(vacation.workers, function(worker) {
                        return worker.id;
                    });
                    // selected worker is not in vacation list exit
                    if (jQuery.inArray(String(workerId), jQuery.map(workerIds, String)) === -1) {
                        return true;
                    }

                }

                if (jQuery.inArray(day, vacation.days) === -1) {
                    return true;
                }

                // Check if it's a partial vacation
                var isPartial = false;
                var rawStart = null;
                var rawEnd = null;

                if (vacation.time) {
                    if (typeof vacation.time === 'object') {
                        if (vacation.time.fullDay === false || vacation.time.fullDay === '0' || vacation.time.fullDay === 0) {
                            isPartial = true;
                            rawStart = vacation.time.startTime || vacation.time.start || vacation.time.from || vacation.time.time_from;
                            rawEnd = vacation.time.endTime || vacation.time.end || vacation.time.to || vacation.time.time_to;
                        }
                    }
                } else if (vacation.fullDay === false || vacation.fullDay === 0 || vacation.fullDay === '0') {
                    isPartial = true;
                    rawStart = vacation.startTime || vacation.start || vacation.from || vacation.time_from;
                    rawEnd = vacation.endTime || vacation.end || vacation.to || vacation.time_to;
                } else if (vacation.time_from && vacation.time_to) {
                    isPartial = true;
                    rawStart = vacation.time_from;
                    rawEnd = vacation.time_to;
                }

                if (isPartial && rawStart && rawEnd) {
                    var startTime = moment(rawStart, ['HH:mm', 'H:mm', 'HH:mm:ss'], true);
                    if (!startTime.isValid()) {
                        startTime = moment(rawStart);
                    }
                    var endTime = moment(rawEnd, ['HH:mm', 'H:mm', 'HH:mm:ss'], true);
                    if (!endTime.isValid()) {
                        endTime = moment(rawEnd);
                    }

                    if (startTime.isValid() && endTime.isValid()) {
                        window.ea_partial_vacations.push({
                            day: day,
                            start: startTime.format('HH:mm'),
                            end: endTime.format('HH:mm'),
                            workerId: workerId,
                            tooltip: vacation.tooltip || ''
                        });
                        return true; // don't block the whole day
                    }
                }

                response = [false, 'blocked vacation', vacation.tooltip];

                return false;
            });

            return response;
        },
        /**
         * Plugin init
         */
        init: function () {
            var plugin = this;

            // Sanitize template HTML: backticks break _.template()'s new Function()
            function safeTemplate(selector) {
                var html = jQuery(selector).html();
                if (!html) {
                    return function(data) {
                        var dynamicHtml = jQuery(selector).html();
                        if (dynamicHtml) {
                            dynamicHtml = dynamicHtml.replace(/`/g, '&#96;');
                            try {
                                return _.template(dynamicHtml)(data);
                            } catch (e) {
                                console.error('EA: Template compilation error for ' + selector + ':', e.message);
                            }
                        }
                        return '<div></div>';
                    };
                }
                html = html.replace(/`/g, '&#96;');
                try {
                    return _.template(html);
                } catch (e) {
                    console.error('EA: Template compilation error for ' + selector + ':', e.message);
                    return _.template('<div></div>');
                }
            }

            this.settings.overview_template = safeTemplate(this.settings.overview_selector);

            // close plugin if something is missing
            if (!this.settingsOk()) {
                return;
            }

            if (this.isMultiServiceEnabled()) {
                this.initStandardMultiServiceBox();
            }

            this.$element.find('.ea-phone-number-part, .ea-phone-country-code-part').change(function() {
                plugin.parsePhoneField($(this));
            });

            // handle form validation with scroll to field with error
            this.$element.find('form').validate({
                focusInvalid: false,
                invalidHandler: function(form, validator) {
                    if (!validator.numberOfInvalids())
                        return;
                    $('html, body').animate({
                        scrollTop: ($(validator.errorList[0].element).offset().top - 30)
                    }, 1000);
                }
            });

            // select change event
            this.$element.find('select').change(jQuery.proxy( this.getNextOptions, this ));

            jQuery.datepicker.setDefaults( jQuery.datepicker.regional[ea_settings.datepicker] );

            var firstDay = ea_settings.start_of_week;
            var minDate = (ea_settings.min_date === null) ? 0 : ea_settings.min_date;

            // datePicker
            this.$element.find('.date').datepicker({
                onSelect: jQuery.proxy(plugin.dateChange, plugin),
                dateFormat: 'yy-mm-dd',
                minDate: minDate,
                maxDate: ea_settings.max_date,
                firstDay: firstDay,
                defaultDate: ea_settings.default_date,
                showWeek: ea_settings.show_week === '1',
                // add class to every field, so we can later find it
                beforeShowDay: function(date) {
                    var month = date.getMonth() + 1;
                    var days = date.getDate();

                    if(month < 10) {
                        month = '0' + month;
                    }

                    if(days < 10) {
                        days = '0' + days;
                    }

                    var dateString = date.getFullYear() + '-' + month + '-' + days;
                    var locationId = plugin.$element.find('[name="location"]').val();
                    var serviceId = plugin.getSelectedServiceCsv();
                    var workerId = plugin.$element.find('[name="worker"]').val();

                    // Filter connection working days
                    if (typeof ea_connections !== 'undefined' && Array.isArray(ea_connections) && ea_connections.length > 0) {
                        if (locationId && serviceId && workerId) {
                            var dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                            var dayName = dayNames[date.getDay()];
                            var serviceIdList = plugin.isMultiServiceEnabled() ? plugin.getSelectedServiceIds() : [String(serviceId)];
                            var allServicesWorking = true;
                            var anyTomorrowOnlyMismatch = false;

                            // Calculate tomorrow's date string
                            var now = new Date();
                            var tomorrow = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1);
                            var tomorrowStr = tomorrow.getFullYear() + '-' +
                                (tomorrow.getMonth() + 1 < 10 ? '0' : '') + (tomorrow.getMonth() + 1) + '-' +
                                (tomorrow.getDate() < 10 ? '0' : '') + tomorrow.getDate();

                            jQuery.each(serviceIdList, function(idx, reqServiceId) {
                                var isWorkingDay = false;
                                var hasTomorrowOnly = false;

                                jQuery.each(ea_connections, function(i, conn) {
                                    if (conn.location == locationId && conn.service == reqServiceId && conn.worker == workerId) {
                                        if (conn.day_from && conn.day_from !== '0000-00-00' && dateString < conn.day_from) return true;
                                        if (conn.day_to && conn.day_to !== '0000-00-00' && dateString > conn.day_to) return true;

                                        // "Tomorrow Only" connection: only allow tomorrow's date
                                        if (parseInt(conn.repeat_week, 10) === -1) {
                                            hasTomorrowOnly = true;
                                            if (dateString === tomorrowStr) {
                                                isWorkingDay = true;
                                            }
                                            return false;
                                        }

                                        if (conn.day_of_week) {
                                            var daysArr = conn.day_of_week.split(',').map(function(s) { return s.trim(); });
                                            if (jQuery.inArray(dayName, daysArr) !== -1) {
                                                isWorkingDay = true;
                                                return false;
                                            }
                                        }
                                    }
                                });

                                if (hasTomorrowOnly && !isWorkingDay) {
                                    anyTomorrowOnlyMismatch = true;
                                }
                                if (!isWorkingDay) {
                                    allServicesWorking = false;
                                    return false;
                                }
                            });

                            if (anyTomorrowOnlyMismatch) {
                                return [false, 'tomorrow-only', (ea_settings['trans.tomorrow-only'] || 'Only tomorrow is available for booking')];
                            }

                            if (!allServicesWorking) {
                                return [false, 'not-working', (ea_settings['trans.not-working'] || 'Not Working')];
                            }
                        }
                    }

                    return plugin.vacation(workerId, dateString, serviceId);
                }
            });

            // hide options with one choiche
            this.hideDefault();
            this.applyConnectionDateBounds();

            // time is selected
            this.$element.find('.time').on('click', '.time-value', function (event) {
                event.preventDefault();

                var result = plugin.selectTimes(jQuery(this));

                plugin.triggerSlotSelectEvent();

                // check if we can select that field
                if (!result) {
                    if (ea_settings['trans.slot-not-selectable'] !== undefined) {
                        alert(ea_settings['trans.slot-not-selectable']);                        
                    }else{
                        alert((ea_settings['trans.slot-not-selectable'] || 'Not enough time please choose an earlier slot'));
                    }
                    return;
                }

                if (ea_settings['pre.reservation'] === '1') {
                    plugin.appSelected.apply(plugin);
                } else {
                    // for booking overview
                    var booking_data = {};

                    booking_data.location = plugin.$element.find('[name="location"] > option:selected').text();
                    booking_data.worker = plugin.$element.find('[name="worker"] > option:selected').text();
                    booking_data.date = plugin.$element.find('.date').datepicker().val();
                    booking_data.time = plugin.$element.find('.selected-time').data('val');
                    if (plugin.isMultiServiceEnabled()) {
                        var meta = plugin.getSelectedServicesMeta();
                        booking_data.service = meta.namesText;
                        booking_data.price = meta.price;
                        booking_data.service_description = meta.descriptions;
                    } else {
                        booking_data.service = plugin.$element.find('[name="service"] > option:selected').text();
                        booking_data.price = plugin.$element.find('[name="service"] > option:selected').data('price');
                        booking_data.service_description = plugin.$element.find('[name="service"] > option:selected').data('description') || '';
                    }

                    var format = ea_settings['date_format'] + ' ' + ea_settings['time_format'];
                    booking_data.date_time = moment(booking_data.date + ' ' + booking_data.time, ea_settings['default_datetime_format']).format(format);

                    // set overview cancel_appointment
                    var overview_content = '';

                    overview_content = plugin.settings.overview_template({data: booking_data, settings: ea_settings});

                    plugin.$element.find('#booking-overview').html(overview_content);

                    plugin.$element.find('#ea-total-amount').on('checkout:done', function( event, checkoutId ) {
                        var paypal_input = plugin.$element.find('#paypal_transaction_id');

                        if (paypal_input.length == 0) {
                            paypal_input = jQuery('<input id="paypal_transaction_id" class="custom-field" name="paypal_transaction_id" type="hidden"/>');
                            plugin.$element.find('.final').append(paypal_input);
                        }

                        paypal_input.val(checkoutId);

                        // make final conformation
                        plugin.singleConformation(event);
                    });

                    // plugin.$element.find('.step').addClass('disabled');
                    plugin.$element.find('.final').removeClass('disabled');
                    plugin.scrollToElement(plugin.$element.find('.final'));
                    plugin.$element.find('#ea-payment-select').show();

                    // trigger global event when time slot is selected
                    jQuery(document).trigger('ea-timeslot:selected');
                }
            });

            // init blur next steps
            this.blurNextSteps(this.$element.find('.step:visible:first'), true);

            if (ea_settings['pre.reservation'] === '1') {
                this.$element.find('.ea-submit').on('click', jQuery.proxy(plugin.finalComformation, plugin));
            } else {
                this.$element.find('.ea-submit').on('click', jQuery.proxy(plugin.singleConformation, plugin));
            }

            this.$element.find('.ea-cancel').on('click', jQuery.proxy(plugin.cancelApp, plugin));

            setTimeout(function() {
                jQuery(document).trigger('ea-init:completed');
            }, 1000);
        },

        selectTimes: function ($element) {
            var plugin = this;

            if (ea_settings['is_multiple_booking_allowed'] == '1') {
                if ($element.hasClass('time-disabled')) {
                    return false;
                }
                $element.toggleClass('selected-time');
                return true;
            }

            if (plugin.isMultiServiceEnabled()) {
                if ($element.hasClass('time-disabled')) {
                    return false;
                }
                $element.parent().children().removeClass('selected-time');
                $element.addClass('selected-time');
                return true;
            }

            var serviceData = plugin.$element.find('[name="service"] > option:selected').data();
            var duration = serviceData.duration;
            var slot_step = serviceData.slot_step;

            var takeSlots = parseInt(duration) / parseInt(slot_step);
            var $nextSlots = $element.nextAll();

            var forSelection = [];
            forSelection.push($element);

            if (($nextSlots.length + 1) < takeSlots) {
                return false;
            }

            $element.parent().children().removeClass('selected-time');

            jQuery.each($nextSlots, function (index, elem) {
                var $elem = jQuery(elem);

                var startTime = moment($element.data('val'), 'HH:mm');
                var calculatedTime = (index + 1) * slot_step;
                var expectedTime = startTime.add(calculatedTime, 'minutes').format('HH:mm');

                if ($elem.data('val') !== expectedTime) {
                    return false;
                }

                if (index + 2 > takeSlots) {
                    return false;
                }

                if ($elem.hasClass('time-disabled')) {
                    return false;
                }

                forSelection.push($elem);
            });

            if (forSelection.length < takeSlots) {
                return false;
            }

            jQuery.each(forSelection, function (index, elem) {
                elem.addClass('selected-time');
            });

            return true;
        },

        settingsOk: function () {
            var plugin = this;
            var selectOptions = this.$element.find('select').not('.custom-field');
            var missingItems = [];
            var valid = true;

            selectOptions.each(function(index, element) {
                var $el = jQuery(element);
                var options = $el.children('option');

                if (options.length === 1 && options.attr('value') == '') {
                    var fieldName = $el.attr('name') || 'field';
                    var capitalized = fieldName.charAt(0).toUpperCase() + fieldName.slice(1);
                    if (missingItems.indexOf(capitalized) === -1) {
                        missingItems.push(capitalized);
                    }
                    valid = false;
                }
            });

            if (!valid) {
                var isNoConnections = (typeof ea_settings !== 'undefined' && ea_settings.connection_status === 'none');
                var isExpired = !isNoConnections;

                var cardTitle = (ea_settings['trans.setup-required-title'] || 'Easy Appointments - Setup Required');
                var cardDesc = (ea_settings['trans.setup-required-desc'] || 'Online booking is currently unavailable because active connections or required settings are missing or expired.');

                if (isExpired) {
                    cardTitle = (ea_settings['trans.connections-expired-title'] || 'Oops! All Connections Have Expired');
                    cardDesc = (ea_settings['trans.connections-expired-desc'] || 'Online booking is currently unavailable because connection end dates have passed.');
                } else if (isNoConnections) {
                    cardTitle = (ea_settings['trans.booking-unavailable-title'] || 'Online Booking Unavailable');
                    cardDesc = (ea_settings['trans.booking-unavailable-desc'] || 'Online booking is currently unavailable at this time.');
                }

                var missingListHtml = '';
                if (!isExpired && !isNoConnections) {
                    missingListHtml = missingItems.map(function(item) {
                        return '<li style="margin-bottom: 6px; display: flex; align-items: center; gap: 8px;">' +
                               '<span style="color: #ef4444; font-weight: 700;">•</span> ' +
                               '<span>' + (ea_settings['trans.define-active'] || 'Define at least one active ') + '<strong>' + item + '</strong>' + (ea_settings['trans.and-connection'] || ' and connection') + '</span>' +
                               '</li>';
                    }).join('');
                }

                var listContainerHtml = missingListHtml ? 
                    '<ul style="margin: 0 0 18px 0; padding: 0; list-style: none; font-size: 13.5px; color: #334155;">' +
                        missingListHtml +
                    '</ul>' : '';

                var cardHtml = 
                    '<div class="ea-booking-alert-card" style="' +
                        'background: #ffffff; ' +
                        'border: 1px solid #fee2e2; ' +
                        'border-left: 5px solid #ef4444; ' +
                        'border-radius: 12px; ' +
                        'padding: 24px 28px; ' +
                        'margin: 20px 0; ' +
                        'box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02); ' +
                        'font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif;' +
                    '">' +
                        '<div style="display: flex; align-items: flex-start; gap: 16px;">' +
                            '<div style="' +
                                'background: #fef2f2; ' +
                                'color: #ef4444; ' +
                                'width: 44px; ' +
                                'height: 44px; ' +
                                'border-radius: 10px; ' +
                                'display: flex; ' +
                                'align-items: center; ' +
                                'justify-content: center; ' +
                                'flex-shrink: 0;' +
                            '">' +
                                '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                    '<circle cx="12" cy="12" r="10"></circle>' +
                                    '<line x1="12" y1="8" x2="12" y2="12"></line>' +
                                    '<line x1="12" y1="16" x2="12.01" y2="16"></line>' +
                                '</svg>' +
                            '</div>' +
                            '<div style="flex: 1;">' +
                                '<h3 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 700; color: #0f172a; letter-spacing: -0.01em;">' +
                                    cardTitle +
                                '</h3>' +
                                '<p style="margin: 0 0 14px 0; font-size: 14px; color: #475569; line-height: 1.5;">' +
                                    cardDesc +
                                '</p>' +
                                listContainerHtml +
                                '<div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">' +
                                    '<button type="button" class="ea-notify-admin-btn" style="' +
                                        'background: #2563eb; ' +
                                        'color: #ffffff; ' +
                                        'border: none; ' +
                                        'border-radius: 8px; ' +
                                        'padding: 10px 18px; ' +
                                        'font-size: 13.5px; ' +
                                        'font-weight: 600; ' +
                                        'cursor: pointer; ' +
                                        'display: inline-flex; ' +
                                        'align-items: center; ' +
                                        'gap: 8px; ' +
                                        'transition: all 0.2s ease; ' +
                                        'box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);' +
                                    '">' +
                                        (ea_settings['trans.notify-administrator'] || 'Notify Administrator') +
                                    '</button>' +
                                    '<span class="ea-notify-status" style="font-size: 13px; font-weight: 500; display: none;"></span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>';

                this.$element.html(cardHtml);

                this.$element.find('.ea-notify-admin-btn').on('click', function(e) {
                    e.preventDefault();
                    var $btn = jQuery(this);
                    var $status = plugin.$element.find('.ea-notify-status');

                    $btn.prop('disabled', true).css('opacity', '0.7').html(
                        '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation: spin 1s linear infinite;"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10"></path></svg> ' + (ea_settings['trans.sending-notification'] || 'Sending Notification...')
                    );

                    jQuery.post(ea_ajaxurl, {
                        action: 'ea_notify_admin_booking_issue',
                        _wpnonce: ea_settings['check']
                    }, function(res) {
                        if (res && res.success) {
                            $btn.hide();
                            $status.css({'color': '#16a34a', 'display': 'inline-block'}).html(
                                '<span style="display: inline-flex; align-items: center; gap: 6px;"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg> ' + (ea_settings['trans.notification-sent'] || 'Notification Sent! Administrator has been emailed.') + '</span>'
                            );
                        } else {
                            $btn.prop('disabled', false).css('opacity', '1').text((ea_settings['trans.notify-administrator'] || 'Notify Administrator'));
                            $status.css({'color': '#dc2626', 'display': 'inline-block'}).text(
                                (res && res.data && res.data.message) ? res.data.message : (ea_settings['trans.error-sending-email'] || 'Error sending email. Please try again.')
                            );
                        }
                    }).fail(function() {
                        $btn.prop('disabled', false).css('opacity', '1').text((ea_settings['trans.notify-administrator'] || 'Notify Administrator'));
                        $status.css({'color': '#dc2626', 'display': 'inline-block'}).text((ea_settings['trans.server-error'] || 'Server error. Please try again later.'));
                    });
                });
            }

            return valid;
        },
        hideDefault: function () {
            var steps = this.$element.find('.step');
            var count = 0;

            steps.each(function (index, element) {
                var select = jQuery(element).find('select');

                if (select.length < 1) {
                    return;
                }

                var options = select.children('option');

                if (options.length !== 1) {
                    return;
                }

                if (options.value !== '') {
                    jQuery(element).hide();
                    count++;
                }
            });

            if (count === 3) {
                this.settings.initScrollOff = true;
            }
        },
        // get All previus step options
        getPrevousOptions: function (element) {
            var plugin = this;
            var step = element.parents('.step');

            var options = {};

            var data_prev = step.prevAll('.step');

            data_prev.each(function (index, elem) {
                var option = jQuery(elem).find('select,input').first();
                var key = jQuery(option).data('c');
                if (key) {
                    options[key] = (key === 'service' && plugin.isMultiServiceEnabled()) ? plugin.getSelectedServiceCsv() : option.val();
                }
            });

            return options;
        },
        /**
         * Get next select option
         */
        getNextOptions: function (event) {
            var plugin = this;
            var current = jQuery(event.target);
            var currentCategory = current.data('c');
            var isLocationOrService = (currentCategory === 'location' || currentCategory === 'service');
            var currentValue = (currentCategory === 'service' && this.isMultiServiceEnabled())
                ? this.getSelectedServiceCsv()
                : current.val();

            var step = current.parent('.step');

            var $date = this.$element.find('.date');
            if ($date.hasClass('hasDatepicker')) {
                this.applyConnectionDateBounds();
                $date.datepicker('refresh');
            }

            if (this._dateReq && this._dateReq.readyState !== 4) {
                this._dateReq.abort();
            }
            this._dateReqToken = (this._dateReqToken || 0) + 1;
            this.$element.find('.time').empty();

            // blur next options
            this.blurNextSteps(step, isLocationOrService);

            // nothing selected
            if (!currentValue || currentValue === '') {
                return;
            }

            var options = {};

            options[currentCategory] = currentValue;

            var data_prev = step.prevAll('.step');

            data_prev.each(function (index, elem) {
                var input_field = jQuery(elem).find('.filter').filter('input, select');
                var key = jQuery(input_field).data('c');
                if (key) {
                    options[key] = (key === 'service' && plugin.isMultiServiceEnabled()) ? plugin.getSelectedServiceCsv() : input_field.val();
                }
            });

            // hidden
            this.$element.find('.step:hidden').each(function (index, elem) {
                var option = jQuery(elem).find('select,input').first();
                var key = jQuery(option).data('c');
                if (key) {
                    options[key] = (key === 'service' && plugin.isMultiServiceEnabled()) ? plugin.getSelectedServiceCsv() : option.val();
                }
            });

            //only visible step
            var nextStep = step.nextAll('.step:visible:first');

            var next = jQuery(nextStep).find('select,input');

            if (next.length === 0) {
                this.blurNextSteps(nextStep, isLocationOrService);
                if (currentCategory === 'worker') {
                    this.scrollToElement(this.$element.find('.date'));
                }
                return;
            }

            options.next = next.data('c');

            this.callServer(options, next);
        },
        /**
         * Standard call for select options (location, service, worker)
         */
        callServer: function (options, next_element) {
            var plugin = this;

            options.action = 'ea_next_step';
            options.check  = ea_settings['check'];
            options._cb    = Math.floor(Math.random() * 1000000);

            this.placeLoader(next_element.parent());

            jQuery.get(ea_ajaxurl, options, function (response) {
                next_element.empty();
                var default_option_value = '-';
                if (options.next == 'service') {
                    default_option_value = ea_settings['trans.service_option'];
                }
                if (options.next == 'location') {
                    default_option_value = ea_settings['trans.location_option'];
                }
                if (options.next == 'worker') {
                    default_option_value = ea_settings['trans.worker_option'];
                }
                // default
                next_element.append('<option value="">'+default_option_value+'</option>');

                // options
                jQuery.each(response, function (index, element) {
                    var name = element.name;
                    var $option = jQuery('<option value="' + element.id + '">' + name + '</option>');
                    $option.data('raw-name', element.name);

                    if ('price' in element && ea_settings['price.hide'] !== '1') {
                        if (ea_settings['hide.decimal_in_price'] == '1' && !isNaN(element.price)) {
                            element.price = Math.round(element.price);
                        }

                        if (ea_settings['currency.before'] == '1') {
                            $option.text(element.name + ' - ' + next_element.data('currency') + element.price);
                        } else {
                            $option.text(element.name + ' - ' + element.price + next_element.data('currency'));
                        }

                        $option.data('price', element.price);
                    }

                    if ('slot_step' in element) {
                        $option.data('slot_step', element.slot_step);
                        $option.data('duration', element.duration);
                    }

                    next_element.append($option);
                });

                // enabled
                next_element.parent().removeClass('disabled');

                plugin.removeLoader();

                // Only auto-scroll when moving past worker step to calendar
                if (options.next !== 'service' && options.next !== 'worker') {
                    plugin.scrollToElement(next_element.parent());
                }

                var $date = plugin.$element.find('.date');
                if ($date.hasClass('hasDatepicker')) {
                    plugin.applyConnectionDateBounds();
                    $date.datepicker('refresh');
                }
            }, 'json')
            .error(function(xhr, status) {

                if (xhr.status === 403) {
                    alert(ea_settings['trans.nonce-expired']);
                }

                if (xhr.status === 500) {
                    alert(ea_settings['trans.internal-error']);
                }

                plugin.removeLoader();
            });
        },
        placeLoader: function ($element) {
            if (!$element || !$element.length || $element.is(':hidden')) {
                var fieldName = ($element && $element.length) ? $element.find('select, input').data('c') : '';
                var $visibleGrp = fieldName ? this.$element.find('.ea-new-ui-field-group[data-field="' + fieldName + '"]') : jQuery();
                if ($visibleGrp.length) {
                    $element = $visibleGrp;
                } else {
                    $element = this.$element.find('.time').length ? this.$element.find('.time') : this.$element.find('.date');
                }
            }
            if ($element && $element.length) {
                $element.css('position', 'relative');
            }
            var $loader = jQuery('#ea-loader');
            if (!$loader.length) {
                $loader = jQuery('<div id="ea-loader"></div>').appendTo(this.$element);
            }
            if ($element && $element.length) {
                $loader.appendTo($element);
            }
            $loader.css({
                'position': 'absolute',
                'top': 0,
                'left': 0,
                'width': '100%',
                'height': '100%',
                'min-height': '35px',
                'z-index': 100,
                'display': 'flex',
                'align-items': 'center',
                'justify-content': 'center',
                'background': 'rgba(255, 255, 255, 0.7)',
                'border-radius': '8px'
            }).show();
        },
        removeLoader: function () {
            jQuery('#ea-loader').hide();
        },
        getCurrentStatus: function () {
            var options = jQuery(this.element).find('select');
        },
        blurNextSteps: function (current, dontScroll) {
            // check if there is scroll param
            dontScroll = dontScroll || false;

            current.removeClass('disabled');

            var nextSteps = current.nextAll('.step:visible');

            nextSteps.each(function (index, element) {
                jQuery(element).addClass('disabled');
            });

            // if next step is calendar
            if (current.hasClass('calendar')) {

                var calendar = this.$element.find('.date');
                this.applyConnectionDateBounds();

                this.$element.find('.ui-datepicker-current-day').click();

                if (!dontScroll) {
                    this.scrollToElement(calendar);
                }
            }
        },
        /**
         * Change of date - datepicker
         */
        dateChange: function (dateString, calendar) {
            var plugin = this;

            calendar = jQuery(calendar.dpDiv).parents('.date');

            if (plugin._dateReq && plugin._dateReq.readyState !== 4) {
                plugin._dateReq.abort();
            }
            plugin._dateReqToken = (plugin._dateReqToken || 0) + 1;
            var reqToken = plugin._dateReqToken;

            calendar.parent().next().addClass('disabled');

            var options = this.getPrevousOptions(calendar);

            options.action = 'ea_date_selected';
            options.date   = dateString;
            options.check  = ea_settings['check'];
            options._cb    = Math.floor(Math.random() * 1000000);

            this.placeLoader(calendar);

            plugin._dateReq = jQuery.get(ea_ajaxurl, options, function (response_m) {
                if (reqToken !== plugin._dateReqToken) {
                    return;
                }
                var response = response_m.calendar_slots;

                var next_element = jQuery(calendar).parent().next('.step').children('.time');
                next_element.empty();

                var fromTo = ea_settings["label.from_to"] == "1";

                jQuery.each(response, function (index, element) {
                    var classAMPM = (ea_settings["time_format"] == "am-pm") ? ' am-pm' : '';
                    var displayTime = fromTo ? element.show + ' - ' + element.ends : element.show;

                    var isDisabled = false;
                    var tooltip_title = "";
                    if (window.ea_partial_vacations && window.ea_partial_vacations.length > 0) {
                        var selectedWorker = plugin.$element.find('[name="worker"] option:selected, .ea-filters-grid select[data-c="worker"] option:selected').filter(':selected').val() || plugin.$element.find('[name="worker"]').val();
                        var $selectedService = plugin.$element.find('[name="service"] option:selected, .ea-filters-grid select[data-c="service"] option:selected').filter(':selected');
                        var serviceDuration = plugin.isMultiServiceEnabled()
                            ? plugin.getSelectedServicesMeta().duration
                            : (parseInt($selectedService.data('duration')) || parseInt(plugin.$element.find('[name="service"]').find('option:selected').data('duration')) || 0);

                        window.ea_partial_vacations.forEach(function(vac) {
                            if (vac.day === dateString && vac.workerId == selectedWorker) {
                                var appointmentStart = moment(element.value, 'HH:mm');
                                var appointmentEnd = appointmentStart.clone().add(serviceDuration, 'minutes');
                                var start = moment(vac.start, 'HH:mm');
                                var end = moment(vac.end, 'HH:mm');

                                if (appointmentStart.isBefore(end) && appointmentEnd.isAfter(start)) {
                                    tooltip_title = vac.tooltip || '';
                                    isDisabled = true;
                                }
                            }
                        });
                    }

                    if (!tooltip_title && typeof ea_vacations !== 'undefined' && Array.isArray(ea_vacations)) {
                        var selWorker = plugin.$element.find('[name="worker"]').val();
                        jQuery.each(ea_vacations, function(idx, v) {
                            if (v.days && jQuery.inArray(dateString, v.days) !== -1) {
                                if (v.workers && v.workers.length > 0) {
                                    var wIds = jQuery.map(v.workers, function(w) { return w.id; });
                                    if (jQuery.inArray(String(selWorker), jQuery.map(wIds, String)) !== -1) {
                                        tooltip_title = v.tooltip || '';
                                        return false;
                                    }
                                }
                            }
                        });
                    }

                    if (element.count > 0 && !isDisabled) {
                        // show remaining slots or not
                        if (ea_settings['show_remaining_slots'] === '1') {
                            next_element.append('<a href="#" class="time-value slots' + classAMPM + '" data-val="' + element.value + '">' + displayTime + ' (' + element.count + ')</a>');
                        } else {
                            next_element.append('<a href="#" class="time-value' + classAMPM + '" data-val="' + element.value + '">' + displayTime + '</a>');
                        }
                    } else {
                        if (ea_settings['show_remaining_slots'] === '1') {
                            next_element.append('<a class="time-disabled slots' + classAMPM + '" title="' + tooltip_title + '">' + displayTime + ' (0)</a>');
                        } else {
                            next_element.append('<a class="time-disabled' + classAMPM + '" title="' + tooltip_title + '">' + displayTime + '</a>');
                        }
                    }

                });

                if (response.length === 0) {
                    next_element.html('<p class="time-message">' + ea_settings['trans.please-select-new-date'] + '</p>');
                }

                // enabled
                next_element.parent().removeClass('disabled');

                if (!plugin.settings.initScrollOff) {
                    next_element.find('.time-value:first').focus();
                } else {
                    plugin.settings.initScrollOff = false;
                }

            }, 'json')
                .always(function () {
                    if (reqToken !== plugin._dateReqToken) {
                        return;
                    }
                    plugin.removeLoader();
                });
        },
        /**
         * Appintment information - before user add personal
         * information
         */
        appSelected: function (element) {
            var plugin = this;

            this.placeLoader(this.$element.find('.selected-time'));

            // make pre reservation
            var options = {
                location: this.$element.find('[name="location"]').val(),
                service: this.getSelectedServiceCsv(),
                worker: this.$element.find('[name="worker"]').val(),
                date: this.$element.find('.date').datepicker().val(),
                end_date: this.$element.find('.date').datepicker().val(),
                start: this.$element.find('.selected-time').data('val'),
                check: ea_settings['check'],
                action: 'ea_res_appointment',
                _cb: Math.floor(Math.random() * 1000000)
            };

            // for booking overview
            var booking_data = {};
            booking_data.location = this.$element.find('[name="location"] > option:selected').text();
            booking_data.worker = this.$element.find('[name="worker"] > option:selected').text();
            booking_data.date = this.$element.find('.date').datepicker().val();
            booking_data.time = this.$element.find('.selected-time').data('val');
            if (plugin.isMultiServiceEnabled()) {
                var meta = plugin.getSelectedServicesMeta();
                booking_data.service = meta.namesText;
                booking_data.price = meta.price;
                booking_data.service_description = meta.descriptions;
            } else {
                booking_data.service = this.$element.find('[name="service"] > option:selected').text();
                booking_data.price = this.$element.find('[name="service"] > option:selected').data('price');
                booking_data.service_description = this.$element.find('[name="service"] > option:selected').data('description') || '';
            }

            var format = ea_settings['date_format'] + ' ' + ea_settings['time_format'];
            booking_data.date_time = moment(booking_data.date + 'T' + booking_data.time, ea_settings['default_datetime_format']).format(format);

            jQuery.get(ea_ajaxurl, options, function (response) {
                if (!response || !response.id) {
                    plugin.res_app = null;
                    plugin.removeLoader();
                    if (response && response.message) {
                        alert(response.message);
                    }
                    return;
                }

                plugin.res_app = response.id;

                plugin.$element.find('.ea-cancel').data('_hash', response._hash);

                plugin.$element.find('.step').addClass('disabled');
                plugin.$element.find('.final').removeClass('disabled');

                plugin.$element.find('.final').find('select,input').first().focus();

                plugin.scrollToElement(plugin.$element.find('.final'));
                // set overview cancel_appointment
                var overview_content = '';

                overview_content = plugin.settings.overview_template({data: booking_data, settings: ea_settings});

                jQuery('#booking-overview').html(overview_content);

                plugin.$element.find('#ea-total-amount').on('checkout:done', function( event, checkoutId ) {
                    var paypal_input = plugin.$element.find('#paypal_transaction_id');

                    if (paypal_input.length == 0) {
                        paypal_input = jQuery('<input id="paypal_transaction_id" class="custom-field" name="paypal_transaction_id" type="hidden"/>');
                        plugin.$element.find('.final').append(paypal_input);
                    }

                    paypal_input.val(checkoutId);

                    // make final conformation
                    plugin.finalComformation(event);
                });

            }, 'json')
                .fail(function (response) {
                    plugin.res_app = null;
                    if (response && response.responseJSON && response.responseJSON.message) {
                        alert(response.responseJSON.message);
                    }
                })
                .always(jQuery.proxy(function () {
                    this.removeLoader();
                }, plugin));
        },
        setSubmittingState: function (isLoading) {
            var $submitBtn = this.$element.find('.ea-submit, .booking-button');
            var $cancelBtn = this.$element.find('.ea-cancel');

            if (isLoading) {
                this.isSubmitting = true;
                if (!$submitBtn.hasClass('ea-loading')) {
                    $submitBtn.data('eaOrigHtml', $submitBtn.html());
                }
                $submitBtn
                    .prop('disabled', true)
                    .addClass('ea-loading')
                    .html('<span class="ea-btn-spinner" aria-hidden="true"></span><span>' + _.escape(ea_settings['trans.booking-in-progress'] || 'Booking...') + '</span>');
                $cancelBtn.prop('disabled', true).addClass('is-disabled');
            } else {
                this.isSubmitting = false;
                var origHtml = $submitBtn.data('eaOrigHtml') || _.escape(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
                $submitBtn.prop('disabled', false).removeClass('ea-loading').html(origHtml);
                $cancelBtn.prop('disabled', false).removeClass('is-disabled');
            }
        },
        /**
         * Comform appointment
         */
        finalComformation: function (event) {
            if (typeof event !== 'undefined') {
                event.preventDefault();
            }

            var plugin = this;

            if (plugin.isSubmitting) {
                return;
            }

            var form = this.$element.find('form');

            if (this.$element.find('.ea-file-upload-wrap.is-uploading').length > 0) {
                alert(ea_settings['trans.file-wait-upload'] || 'Please wait for file upload to finish.');
                return;
            }

            if (!form.valid()) {
                return;
            }

            if (!this.res_app) {
                plugin.singleConformation(event);
                return;
            }

            plugin.setSubmittingState(true);

            // make pre reservation
            var options = {
                id: this.res_app,
                check: ea_settings['check']
            };

            this.$element.find('.custom-field').not('.dummy').each(function (index, element) {
                var name = jQuery(element).attr('name');
                options[name] = jQuery(element).val();
            });

            options.action = 'ea_final_appointment';
            options._cb    = Math.floor(Math.random() * 1000000);

            jQuery.get(ea_ajaxurl, options, function (response) {
                plugin._isRetrying = false;
                plugin.isSubmitting = false;

                // Remove loader spinner, update button text to Booked, and hide cancel button
                plugin.$element.find('.ea-submit, .booking-button')
                    .removeClass('ea-loading')
                    .prop('disabled', true)
                    .html('<span>' + _.escape(ea_settings['trans.booked'] || 'Booked') + '</span>');
                jQuery('.ea-cancel, #ea-service-description, .ea-service-description, .ea-service-description-wrap').hide();
                plugin.$element.find('.ea-cancel').hide();
                plugin.$element.find('#ea-service-description, .ea-service-description, .ea-service-description-wrap').empty().hide();
                plugin.$element.find('#paypal-button').hide();

                if (ea_settings['show.display_thankyou_note'] == 1) {                    
                    plugin.$element.find('.step').hide();
                    plugin.$element.find('#ea-service-description, .ea-service-description, .ea-service-description-wrap').hide();
                    var table_html = plugin.$element.find('#booking-overview').find('table').html();
                    plugin.$element.find('#booking-overview').show();
                    plugin.$element.find('#booking-overview').find('table').hide();
                    plugin.$element.find('.final').show();
                    plugin.$element.find('.ea_hide_show').hide();
                    plugin.$element.find('.ea-confirmation-subtext').hide();
                    plugin.$element.find('#booking-overview-header').hide();
                    plugin.$element.find('#ea-overview-message').hide();
                    plugin.$element.find('#ea-success-box').show();
                    plugin.$element.find('#ea-success-box .ea-confirmation-title, #ea-success-box .ea-status-note').show().css({'display':'block','visibility':'visible'});
                    plugin.$element.find('#ea-overview-details').html('<table class="ea-overview-table" style="width:100% !important; table-layout:fixed !important; border-collapse:collapse !important;">' + table_html + '</table>');
    
                    const meta = document.getElementById('ea-meta-data');
                    if (meta) {
                        const rawDateTime = meta.dataset.dateTime || '';
                        const service = meta.dataset.service || '';
                        const worker = meta.dataset.worker || '';
                        const location = meta.dataset.location || '';
                        const priceElem = document.getElementById('ea-total-amount');
                        const price = priceElem ? (priceElem.dataset.price || '') : '';
                        const currency = meta.dataset.currency || '';
                        const title = `${service} with ${worker}`;
                        const description = `Service: ${service}\nWorker: ${worker}\nPrice: ${price}${currency}`;
                        const startDateObj = new Date(rawDateTime);
                        if (!isNaN(startDateObj.getTime())) {
                            const endDateObj = new Date(startDateObj.getTime() + 60 * 60 * 1000); // +1 hour
        
                            const formatDateForGoogle = (dateObj) =>
                                dateObj.toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z';
        
                            const start = formatDateForGoogle(startDateObj);
                            const end = formatDateForGoogle(endDateObj);
        
                            const calendarUrl = new URL("https://calendar.google.com/calendar/render");
                            calendarUrl.searchParams.set("action", "TEMPLATE");
                            calendarUrl.searchParams.set("text", title);
                            calendarUrl.searchParams.set("dates", `${start}/${end}`);
                            calendarUrl.searchParams.set("details", description);
                            calendarUrl.searchParams.set("location", location);
                            calendarUrl.searchParams.set("trp", "false");
        
                            const calBtn = document.getElementById("ea-add-to-calendar");
                            if (calBtn) {
                                calBtn.href = calendarUrl.toString();
                            }
                        }
                    }
                    
                    plugin.$element.find('.ea-status-note').text(ea_settings['default_status_message']);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }else{
                    plugin.$element.find('.final').append('<h3 class="ea-done-message">' + _.escape(ea_settings['trans.done_message']) + '</h3>');
                }


                plugin.$element.find('form').find('input').prop('disabled', true);
                plugin.$element.find('.g-recaptcha').remove();

                // send an event
                plugin.triggerEvent();
                plugin.renderCustomerFeedbackBox(response);

                if (ea_settings['submit.redirect'] !== '') {
                    setTimeout(function () {
                        window.location.href = ea_settings['submit.redirect'];
                    }, 2000);
                }
            }, 'json')
                .fail(jQuery.proxy(function (response, status, error) {
                    plugin.res_app = null;
                    plugin.isSubmitting = false;

                    // If appointment was not found (e.g. reservation expired/purged), automatically retry once via singleConformation
                    if (response && response.responseJSON && response.responseJSON.message === 'Appointment not found' && !plugin._isRetrying) {
                        plugin._isRetrying = true;
                        plugin.singleConformation(event);
                        return;
                    }
                    plugin._isRetrying = false;

                    if (response && response.responseJSON && response.responseJSON.message) {
                        alert(response.responseJSON.message);
                    }
                    plugin.setSubmittingState(false);
                }, plugin));
        },
        singleConformation: function (event) {
            if (typeof event !== 'undefined') {
                event.preventDefault();
            }
            var plugin = this;

            if (plugin.isSubmitting) {
                return;
            }

            var form = this.$element.find('form');

            if (this.$element.find('.ea-file-upload-wrap.is-uploading').length > 0) {
                alert(ea_settings['trans.file-wait-upload'] || 'Please wait for file upload to finish.');
                return;
            }

            if (!form.valid()) {
                return;
            }

            plugin.setSubmittingState(true);

            // make pre reservation
            var options = {
                location: this.$element.find('[name="location"]').val(),
                service: this.getSelectedServiceCsv(),
                worker: this.$element.find('[name="worker"]').val(),
                date: this.$element.find('.date').datepicker().val(),
                end_date: this.$element.find('.date').datepicker().val(),
                start: this.$element.find('.selected-time').data('val'),
                check: ea_settings['check'],
                action: 'ea_res_appointment'
            };

            if (this.$element.find('.g-recaptcha-response').length === 1) {
                options.captcha = this.$element.find('.g-recaptcha-response').val();
            }

            options._cb    = Math.floor(Math.random() * 1000000);

            jQuery.get(ea_ajaxurl, options, function (response) {
                if (!response || !response.id) {
                    plugin.res_app = null;
                    plugin._isRetrying = false;
                    if (response && response.message) {
                        alert(response.message);
                    }
                    plugin.setSubmittingState(false);
                    return;
                }
                plugin.res_app = response.id;
                plugin.isSubmitting = false;

                plugin.finalComformation(event);
            }, 'json')
                .fail(jQuery.proxy(function (response) {
                    plugin.res_app = null;
                    plugin._isRetrying = false;
                    if (response && response.responseJSON && response.responseJSON.message) {
                        alert(response.responseJSON.message);
                    }
                    plugin.setSubmittingState(false);
                }, plugin))
                .always(jQuery.proxy(function () {
                    this.removeLoader();
                }, plugin));
        },
        triggerEvent: function () {
            // Create the event.
            var event = document.createEvent('Event');

            // Define that the event name is 'easyappnewappointment'.
            event.initEvent('easyappnewappointment', true, true);

            // send event to document
            document.dispatchEvent(event);
        },
        /**
         * Event when customer select time slot
         */
        triggerSlotSelectEvent: function () {
            // Create the event.
            var event = new Event('easyappslotselect');

            // send event to document
            document.dispatchEvent(event);
        },
        /**
         * Cancel appointment
         */
        resetForm: function () {
            var plugin = this;

            var $form = plugin.$element.find('form');
            if ($form.length && $form[0] && $form[0].reset) {
                $form[0].reset();
            }

            plugin.selectedServiceIds = [];
            plugin.$element.find('.ea-multi-service-wrap input[type="checkbox"]').prop('checked', false);
            plugin.$element.find('.ea-multi-service-item').removeClass('is-selected');
            plugin.$element.find('.ea-multi-service-summary').hide().empty();
            plugin.$element.find('select.filter, select.custom-field, .ea-new-ui select').each(function() {
                var $select = jQuery(this);
                var firstVal = $select.find('option:first').val() || '';
                $select.val(firstVal);
            });

            plugin.$element.find('#ea-service-description').empty().hide();
            plugin.$element.find('.selected-time').removeClass('selected-time');
            plugin.$element.find('.time').empty();
            plugin.$element.find('.time-row').remove();

            var $date = plugin.$element.find('.date');
            if ($date.length && $date.datepicker) {
                try {
                    $date.datepicker('setDate', null);
                    $date.find('.ui-datepicker-current-day').removeClass('ui-datepicker-current-day');
                    plugin.applyConnectionDateBounds();
                } catch (e) {}
            }

            if ($form.length && $form.data('validator')) {
                $form.data('validator').resetForm();
            }

            plugin.$element.find('#booking-overview').empty();

            var $bar = plugin.$element.find('.ea-booking-summary-bar');
            if ($bar.length) {
                $bar.find('.ea-summary-text').text((ea_settings['trans.select-date-time'] || 'Select a date & time to continue')).addClass('empty');
                $bar.find('.ea-submit, .ea-cancel').hide();
            }

            plugin.res_app = null;
            plugin.blurNextSteps(plugin.$element.find('.step:visible:first'), true);
        },

        cancelApp: function (event) {
            if (event) event.preventDefault();
            var plugin = this;

            var currentResApp = plugin.res_app;
            var _hash = plugin.$element.find('.ea-cancel').data('_hash');

            plugin.resetForm();

            if (ea_settings['pre.reservation'] === '1' && currentResApp) {
                var options = {
                    id: currentResApp,
                    check: ea_settings['check'],
                    _hash: _hash,
                    action: 'ea_cancel_appointment',
                    _cb: Math.floor(Math.random() * 1000000)
                };

                jQuery.get(ea_ajaxurl, options, function (response) {}, 'json');
            }

            return false;
        },
        chooseStep: function () {
            var plugin = this;
            var $temp;

            switch (ea_settings['cancel.scroll']) {
                case 'calendar':
                    plugin.scrollToElement(plugin.$element.find('.date'));
                    break;
                case 'worker' :
                    $temp = plugin.$element.find('[name="worker"]');
                    $temp.val('');
                    $temp.change();
                    plugin.scrollToElement($temp);
                    break;
                case 'service' :
                    $temp = plugin.$element.find('[name="service"]');
                    $temp.val('');
                    $temp.change();
                    plugin.scrollToElement($temp);
                    break;
                case 'location' :
                    $temp = plugin.$element.find('[name="location"]');
                    $temp.val('');
                    $temp.change();
                    plugin.scrollToElement($temp);
                    break;
                case 'pagetop':
                    break;
            }
        },
        scrollToElement: function (element) {
            if (ea_settings.scroll_off === 'true') {
                return;
            }

            jQuery('html, body').animate({
                scrollTop: ( element.offset().top - 20 )
            }, 500);
        },

        parsePhoneField: function ($el) {
            var code = $el.parent().find('.ea-phone-country-code-part').val();
            var number = $el.parent().find('.ea-phone-number-part').val().replace(/^0+/, '');

            $el.parent().find('.full-value').val('+' + code + number);
        }
    });

    // A really lightweight plugin wrapper around the constructor,
    // preventing against multiple instantiations
    jQuery.fn[pluginName] = function (options) {
        this.each(function () {
            if (!jQuery.data(this, "plugin_" + pluginName)) {
                jQuery.data(this, "plugin_" + pluginName, new Plugin(this, options));
            }
        });
        // chain jQuery functions
        return this;
    };
})( jQuery, window, document );


jQuery(document).ready(function($){
    jQuery('.ea-standard').eaStandard();
});