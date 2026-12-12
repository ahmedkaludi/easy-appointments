;(function ( $, window, document, undefined ) {

    var pluginName = "eaBootstrap",

    defaults = {
        main_selector: '#ea-bootstrap-main',
        main_template: null,
        overview_selector: "#ea-appointments-overview",
        overview_template: null,
        store: {},
        ajaxCount: 0,
        initScrollOff: false
    };

    // The actual plugin constructor
    function Plugin ( element, options ) {
        this.element = element;
        this.$element = jQuery(element);
        this.settings = jQuery.extend( {}, defaults, options );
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
                var val = this.$element.find('select[name="service"], [name="service"]').first().val();
                return val ? [String(val)] : [];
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

        getSelectedServiceOptions: function () {
            var $select = this.$element.find('select[name="service"], [name="service"]').first();
            var ids = this.getSelectedServiceIds();
            var opts = [];

            ids.forEach(function (id) {
                var $match = $select.find('option').filter(function () {
                    return String(jQuery(this).val()) === String(id);
                }).first();
                if ($match.length) {
                    opts.push($match);
                }
            });

            return opts;
        },

        getSelectedServicesMeta: function () {
            var opts = this.getSelectedServiceOptions();
            var names = [];
            var rawNames = [];
            var descriptions = [];
            var totalPrice = 0;
            var totalDuration = 0;

            opts.forEach(function ($opt) {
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
                count: opts.length,
                namesText: names.join(', '),
                rawNamesText: rawNames.join(', '),
                price: Math.round(totalPrice * 100) / 100,
                duration: totalDuration,
                descriptions: descriptions.join('<br>')
            };
        },

        buildBookingOverviewData: function ($container) {
            var $scope = ($container && $container.length) ? $container : this.$element;
            var booking_data = {};
            booking_data.location = $scope.find('select[name="location"] > option:selected, [name="location"] > option:selected').first().text();
            booking_data.worker   = $scope.find('select[name="worker"] > option:selected, [name="worker"] > option:selected').first().text();
            booking_data.date     = $scope.find('.date').datepicker().val() || '';
            booking_data.time     = $scope.find('.selected-time').first().data('val') || '';

            if (this.isMultiServiceEnabled()) {
                var meta = this.getSelectedServicesMeta();
                booking_data.service = meta.namesText || '';
                booking_data.price = meta.price;
                booking_data.service_description = meta.descriptions || '';
            } else {
                var $svcOpt = $scope.find('select[name="service"] > option:selected, [name="service"] > option:selected').first();
                booking_data.service = $svcOpt.text();
                booking_data.price = $svcOpt.data('price');
                booking_data.service_description = $svcOpt.data('description') || '';
            }

            if (ea_settings['is_multiple_booking_allowed'] == '1') {
                var $selectedSlots = $scope.find('.selected-time');
                if ($selectedSlots.length > 0 && !this.isMultiServiceEnabled()) {
                    booking_data.price = $selectedSlots.length * booking_data.price;
                }
                if ($selectedSlots.length > 1) {
                    var timesArr = [];
                    $selectedSlots.each(function () {
                        timesArr.push(jQuery(this).data('val'));
                    });
                    booking_data.time = timesArr.join(', ');
                }
            }

            var firstTime = (booking_data.time || '').toString().split(',')[0].trim();
            if (firstTime && booking_data.date) {
                var formattedDate = moment(booking_data.date + 'T' + firstTime, ea_settings['default_datetime_format']).format(ea_settings['date_format'] || 'YYYY-MM-DD');
                booking_data.date_time = formattedDate + ' ' + booking_data.time;
            } else {
                booking_data.date_time = (booking_data.date ? booking_data.date + ' ' : '') + (booking_data.time || '');
            }

            return booking_data;
        },

        onMultiServiceChanged: function () {
            var $select = this.$element.find('select[name="service"], [name="service"]').first();
            var ids = this.getSelectedServiceIds();
            $select.val(ids.length ? ids[0] : '');
            this.getNextOptions({ target: $select[0] });
            if (this.checkStatus()) {
                this.selectChange();
            }
            if (ea_settings['ea_new_ui'] === '1') {
                this.updateNewUiSummaryBar();
            }
        },

        initClassicMultiServiceBox: function () {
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
                var $summary = $wrap.find('.ea-multi-service-summary');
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
                var classicObserver = new MutationObserver(function () {
                    renderBoxes();
                });
                classicObserver.observe($select[0], { childList: true });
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
            var overallConnMax = null; // null stays infinite unless at least one selected service is bounded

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

        vacation: function(workerId, day, serviceId=null) {
            var response = [true, day, ''];
            var serviceIds = serviceId ? String(serviceId).split(',').map(function (s) { return s.trim(); }).filter(Boolean) : [];
            jQuery.each(ea_service_start_data, function(index, service_start_data) {
                var matchesService = serviceIds.length > 0
                    ? (serviceIds.indexOf(String(service_start_data.id)) !== -1)
                    : (serviceId == service_start_data.id);
                if (matchesService && jQuery.inArray(day, service_start_data.booking_date_skip) !== -1) {
                    response = [false, 'blocked vacation', (ea_settings['trans.not-available'] || 'Not Available')];
                }
            });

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
                if (vacation.workers.length > 0) {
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

            if (ea_settings['datepicker'] && ea_settings['datepicker'].length > 1) {
                moment.locale(ea_settings['datepicker'].substr(0,2));
            }

            // Sanitize template HTML before passing to _.template / new Function().
            // Strips characters that silently break JS compilation even after backtick-escaping.
            function sanitizeTemplateHtml(html) {
                if (!html) return html;
                // 1. Escape backticks (template literals break new Function in modern engines)
                html = html.replace(/`/g, '&#96;');
                // 2. Decode HTML entities for ampersands that might break JavaScript operators (e.g. && becoming &#038;&#038;)
                html = html.replace(/&#038;/g, '&').replace(/&#38;/g, '&').replace(/&amp;/g, '&');
                // 3. Remove zero-width / non-printable Unicode chars that corrupt JS source
                //    (zero-width space U+200B, zero-width non-joiner U+200C, zero-width joiner U+200D,
                //     left-to-right mark U+200E, right-to-left mark U+200F, BOM U+FEFF, etc.)
                html = html.replace(/[\u200B-\u200F\uFEFF\u00AD]/g, '');
                return html;
            }

            function safeTemplate(selector) {
                var html = jQuery(selector).html();
                if (!html) {
                    return function(data) {
                        var dynamicHtml = sanitizeTemplateHtml(jQuery(selector).html());
                        if (dynamicHtml) {
                            try {
                                return _.template(dynamicHtml)(data);
                            } catch (e) {
                                console.error('EA: Template compilation error for ' + selector + ':', e.message);
                                if (e.source) console.error('EA: Generated source:\n', e.source);
                            }
                        }
                        return '<div></div>';
                    };
                }
                html = sanitizeTemplateHtml(html);
                try {
                    return _.template(html);
                } catch (e) {
                    console.error('EA: Template compilation error for ' + selector + ':', e.message);
                    if (e.source) {
                        console.error('EA: Generated source:\n', e.source);
                    }
                    return _.template('<div></div>');
                }
            }

            plugin.settings.main_template = safeTemplate(plugin.settings.main_selector);

            plugin.settings.overview_template = safeTemplate(plugin.settings.overview_selector);
            this.$element.html(plugin.settings.main_template({settings:ea_settings}));

            // ---- NEW UI ENHANCEMENTS ----
            if (ea_settings['ea_new_ui'] === '1') {
                plugin.$element.addClass('ea-new-ui ea-new-ui-container');
                plugin.$element.find('.ea-bootstrap').addClass('ea-new-ui ea-new-ui-container');

                var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
                if (ea_settings['width'] && ea_settings['width'] !== '400px') {
                    $bootstrap.css('max-width', ea_settings['width']);
                    plugin.$element.css('max-width', ea_settings['width']);
                }
                if (String(ea_settings['rtl']) === '1') {
                    $bootstrap.addClass('ea-rtl').attr('dir', 'rtl');
                    plugin.$element.addClass('ea-rtl').attr('dir', 'rtl');
                }
                if (String(ea_settings['layout_cols']) === '2' || plugin.$element.find('.step.final.col-md-6').length) {
                    $bootstrap.addClass('ea-layout-cols-2');
                    plugin.$element.addClass('ea-layout-cols-2');
                }
                if ($bootstrap.length && !$bootstrap.find('.ea-booking-title').length) {
                    $bootstrap.prepend('<h2 class="ea-booking-title">' + (ea_settings['trans.book-appointment'] || 'Book an appointment') + '</h2>');
                }

                plugin.newUiLayoutDropdowns();

                if (ea_settings['form.style'] === 'wizard') {
                    plugin.initWizardMode();
                } else if (ea_settings['form.style'] === 'sidebar') {
                    plugin.initSidebarMode();
                } else {
                    if (!$bootstrap.find('.ea-booking-summary-bar').length) {
                        $bootstrap.append(
                            '<div class="ea-booking-summary-bar">' +
                                '<span class="ea-summary-text empty">' + (ea_settings['trans.select-date-time'] || 'Select a date &amp; time to continue') + '</span>' +
                                '<div class="ea-new-ui-actions">' +
                                    '<button type="button" class="ea-btn ea-cancel" style="display:none;">' + (ea_settings['trans.cancel'] || 'Cancel') + '</button>' +
                                    '<button type="button" class="ea-btn ea-submit booking-button" style="display:none;">' + (ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment') + '</button>' +
                                '</div>' +
                            '</div>'
                        );
                    }
                }

            }
            // ---- END NEW UI ENHANCEMENTS ----

            if (plugin.isMultiServiceEnabled() && ea_settings['ea_new_ui'] !== '1') {
                plugin.initClassicMultiServiceBox();
            }

            // close plugin if something is missing
            if (!this.settingsOk()) {
                return;
            }

            this.$element.find('.ea-phone-number-part, .ea-phone-country-code-part').change(function() {
                plugin.parsePhoneField($(this));
            });

            // set default value for phone fields
            this.$element.find('.ea-phone-country-code-part').each(function(index, select) {
                $(select).val($(select).data('default'));
            });

            // handle form validation with scroll to field with error
            this.$element.find('form').validate({
                focusInvalid: false,
                invalidHandler: function(form, validator) {
                    if (!validator.numberOfInvalids())
                        return;
                    if ((ea_settings['form.style'] === 'wizard' && plugin.currentWizardStep) || (ea_settings['form.style'] === 'sidebar' && plugin.currentSidebarStep)) {
                        var $invalidElem = jQuery(validator.errorList[0].element);
                        var $pane = $invalidElem.closest('.ea-wizard-pane, .ea-sidebar-pane');
                        if ($pane.length) {
                            var paneStep = parseInt($pane.data('pane'), 10);
                            if (paneStep) {
                                if (ea_settings['form.style'] === 'wizard' && paneStep !== plugin.currentWizardStep) {
                                    plugin.goToWizardStep(paneStep);
                                } else if (ea_settings['form.style'] === 'sidebar' && paneStep !== plugin.currentSidebarStep) {
                                    plugin.goToSidebarStep(paneStep);
                                }
                            }
                        }
                    }
                    $('html, body').animate({
                        scrollTop: ($(validator.errorList[0].element).offset().top - 30)
                    }, 1000);
                }
            });

            // select change event
            this.$element.find('select').not('.custom-field').change(jQuery.proxy( this.getNextOptions, this ));

            jQuery.datepicker.setDefaults( jQuery.datepicker.regional[ea_settings.datepicker] );

            var firstDay = ea_settings.start_of_week;
            var minDate = (ea_settings.min_date === null) ? 0 : ea_settings.min_date;

            // datePicker
            this.$element.find('.date').datepicker({
                onSelect : jQuery.proxy( plugin.dateChange, plugin ),
                dateFormat : 'yy-mm-dd',
                minDate: minDate,
                firstDay: firstDay,
                maxDate: ea_settings.max_date,
                defaultDate: ea_settings.default_date,
                showWeek: ea_settings.show_week === '1',
                // on month change event
                onChangeMonthYear: function(year, month, widget) {
                    plugin.selectChange(month, year);
                },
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

            // hide options with one choice
            this.hideDefault();
            this.applyConnectionDateBounds();

            // time is selected
            this.$element.find('.ea-bootstrap').on('click', '.time-value', function(event) {

                event.preventDefault();
                var parentForm = jQuery(this).closest('form');

                var result = plugin.selectTimes(jQuery(this));

                // Save selected slots & date
                plugin.savedSelectedSlots = [];
                plugin.savedSelectedDate = plugin.settings.currentDate || plugin.$element.find('.date').datepicker().val();
                plugin.$element.find('.selected-time').each(function () {
                    plugin.savedSelectedSlots.push(jQuery(this).data('val'));
                });

                plugin.updateSubmitButtonState();

                plugin.triggerSlotSelectEvent();

                // check if we can select that field
                if (!result) {
                    if (ea_settings['trans.slot-not-selectable'] !== undefined) {
                        alert(ea_settings['trans.slot-not-selectable']);                        
                    }else{
                        alert(ea_settings['trans.slot-not-selectable'] || 'Not enough time please choose an earlier slot');
                    }
                    return;
                }

                if (ea_settings['pre.reservation'] === '1') {
                    plugin.appSelected.apply(plugin);
                } else {
                    // for booking overview
                    var booking_data = plugin.buildBookingOverviewData(parentForm);

                    // set overview cancel_appointment
                    var overview_content = '';

                    overview_content = plugin.settings.overview_template({data: booking_data, settings: ea_settings});

                    parentForm.find('#booking-overview').html(overview_content);

                    parentForm.find('#ea-total-amount').on('checkout:done', function( event, checkoutId ) {
                        var paypal_input = parentForm.find('#paypal_transaction_id');

                        if (paypal_input.length == 0) {
                            paypal_input = jQuery('<input id="paypal_transaction_id" class="custom-field" name="paypal_transaction_id" type="hidden"/>');
                            parentForm.find('.final').append(paypal_input);
                        }

                        paypal_input.val(checkoutId);

                        // make final conformation
                        plugin.singleConformation(event);
                    });

                    // parentForm.find('.step').addClass('disabled');
                    parentForm.find('.final').removeClass('disabled');
                    plugin.$element.find('#ea-payment-select').show();

                    // trigger global event when time slot is selected
                    jQuery(document).trigger('ea-timeslot:selected');

                    if (ea_settings['ea_new_ui'] === '1') {
                        plugin.updateNewUiSummaryBar();
                    }
                }

                // only load form if that option is not turned off
                if (plugin.isSaveFormContentEnabled()) {
                    // load custom fields from localStorage
                    plugin.loadPreviousFormData(plugin.$element.find('form'));
                }
            });

            // init blur next steps
            this.blurNextSteps(this.$element.find('.step:visible:first'), true, true);

            if (ea_settings['pre.reservation'] === '1') {
                this.$element.find('.ea-submit').on('click', jQuery.proxy( plugin.finalComformation, plugin ));
            } else {
                this.$element.find('.ea-submit').on('click', jQuery.proxy( plugin.singleConformation, plugin ));
            }

            this.$element.find('.ea-cancel').on('click', jQuery.proxy( plugin.cancelApp, plugin ));

            this.updateSubmitButtonState();

            setTimeout(function() {
                jQuery(document).trigger('ea-init:completed');
            }, 1000);
        },

        selectTimes: function ($element) {
            var plugin = this;
            if (ea_settings['is_multiple_booking_allowed'] != '1' && plugin.isMultiServiceEnabled()) {
                if ($element.hasClass('time-disabled')) {
                    return false;
                }
                $element.parent().children().removeClass('selected-time');
                $element.addClass('selected-time');
                return true;
            }
            if (ea_settings['is_multiple_booking_allowed'] != '1') {
                var serviceData = plugin.$element.find('[name="service"] > option:selected').data();
                var duration = serviceData.duration;
                var slot_step = serviceData.slot_step;
                 var takeSlots = 1;
                // FIX: calculate required slots based on service duration
                // var takeSlots = parseInt(duration) / parseInt(slot_step);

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

                plugin.savedSelectedSlots = [];
                plugin.savedSelectedDate = plugin.settings.currentDate || plugin.$element.find('.date').datepicker().val();
                plugin.$element.find('.selected-time').each(function () {
                    plugin.savedSelectedSlots.push(jQuery(this).data('val'));
                });

                return true;
            }

            // ==========================================
            // ARBITRARY INDIVIDUAL MULTI-SLOT SELECTION
            // ==========================================
            if ($element.hasClass('time-disabled')) {
                return false;
            }

            $element.toggleClass('selected-time');

            plugin.savedSelectedSlots = [];
            plugin.savedSelectedDate = plugin.settings.currentDate || plugin.$element.find('.date').datepicker().val();
            plugin.$element.find('.selected-time').each(function () {
                plugin.savedSelectedSlots.push(jQuery(this).data('val'));
            });

            return true;
        },


        /**
         * Check if settings are ok
         *
         * @returns {boolean}
         */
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
                            $btn.prop('disabled', false).css('opacity', '1').text(ea_settings['trans.notify-administrator'] || 'Notify Administrator');
                            $status.css({'color': '#dc2626', 'display': 'inline-block'}).text(
                                (res && res.data && res.data.message) ? res.data.message : (ea_settings['trans.error-sending-email'] || 'Error sending email. Please try again.')
                            );
                        }
                    }).fail(function() {
                        $btn.prop('disabled', false).css('opacity', '1').text(ea_settings['trans.notify-administrator'] || 'Notify Administrator');
                        $status.css({'color': '#dc2626', 'display': 'inline-block'}).text(ea_settings['trans.server-error'] || 'Server error. Please try again later.');
                    });
                });
            }

            return valid;
        },
        /**
         * If there is only one select option used don't need to choose
         */
        hideDefault: function () {
            var steps = this.$element.find('.step');
            var counter = 0;

            steps.each(function (index, element) {
                var select = jQuery(element).find('select').not('.custom-field');

                if (select.length < 1) {
                    return;
                }

                var options = select.children('option');

                if (options.length !== 1) {
                    return;
                }

                if (options.value !== '') {
                    jQuery(element).hide();
                    counter++;
                }
            });

            if (counter === 3) {
                this.settings.initScrollOff = true;
            }
        },
        /**
         * Find all previous options that are selected
         * @param element
         * @returns {{}}
         */
        getPrevousOptions: function (element) {
            var plugin = this;
            var options = {};

            // Collect filter values directly from the selects in form/container
            var locationVal = plugin.$element.find('select[name="location"], select[data-c="location"]').first().val();
            var serviceVal  = plugin.getSelectedServiceCsv();
            var workerVal   = plugin.$element.find('select[name="worker"], select[data-c="worker"]').first().val();

            if (locationVal) options.location = locationVal;
            if (serviceVal)  options.service  = serviceVal;
            if (workerVal)   options.worker   = workerVal;

            var step = element ? element.parents('.step') : jQuery();
            if (step.length) {
                var data_prev = step.prevAll('.step');
                data_prev.each(function (index, elem) {
                    var input_field = jQuery(elem).find('.filter').filter('input, select');
                    if (input_field.length && input_field.data('c')) {
                        var key = input_field.data('c');
                        var val = (key === 'service' && plugin.isMultiServiceEnabled()) ? plugin.getSelectedServiceCsv() : input_field.val();
                        if (val) {
                            options[key] = val;
                        }
                    }
                });
            }

            return options;
        },
        /**
         * Get next select option
         */
        getNextOptions: function (event) {
            var current = jQuery(event.target);
            var currentCategory = current.data('c');
            var isLocationOrService = (currentCategory === 'location' || currentCategory === 'service');
            var currentValue = (currentCategory === 'service' && this.isMultiServiceEnabled())
                ? this.getSelectedServiceCsv()
                : current.val();

            if (currentCategory === 'service') {
                var desc = this.isMultiServiceEnabled()
                    ? this.getSelectedServicesMeta().descriptions
                    : (current.find('option:selected').data('description') || '');
                if (desc) {
                    jQuery('#ea-service-description').html(desc).show();
                } else {
                    jQuery('#ea-service-description').hide();
                }
            }

            var step = current.closest('.step');

            var $date = this.$element.find('.date');
            if ($date.hasClass('hasDatepicker')) {
                this.applyConnectionDateBounds();
                $date.datepicker('refresh');
            }

            // clear active time-row & abort any stale slot fetch when upstream filter changes
            if (this._dateReq && this._dateReq.readyState !== 4) {
                this._dateReq.abort();
            }
            this._dateReqToken = (this._dateReqToken || 0) + 1;
            this.settings.currentDate = null;
            this.$element.find('.time-row').remove();

            // blur next options (dontScroll = true if location or service)
            this.blurNextSteps(step, isLocationOrService);

            // nothing selected
            if (!currentValue || currentValue === '') {
                return;
            }

            var options = {};

            options[currentCategory] = currentValue;

            var data_prev = step.prevAll('.step');

            var plugin = this;
            data_prev.each(function (index, elem) {
                var option = jQuery(elem).find('select,input').first();
                var key = jQuery(option).data('c');
                options[key] = (key === 'service' && plugin.isMultiServiceEnabled()) ? plugin.getSelectedServiceCsv() : option.val();
            });
            // hidden
            this.$element.find('.step:hidden').each(function (index, elem) {
                var option = jQuery(elem).find('select,input').first();
                var key = jQuery(option).data('c');
                options[key] = (key === 'service' && plugin.isMultiServiceEnabled()) ? plugin.getSelectedServiceCsv() : option.val();
            });

            //only visible step
            var nextStep = step.nextAll('.step:visible:first');

            var next = jQuery(nextStep).find('select,input');

            if (next.length === 0) {
                this.blurNextSteps(nextStep, isLocationOrService);
                if (ea_settings['form.style'] !== 'wizard' && ea_settings['form.style'] !== 'sidebar' && currentCategory === 'worker') {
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

            var req = jQuery.get(ea_ajaxurl, options, function (response) {
                next_element.empty();
                var default_option_value = '-';
                if (options.next == 'service') {
                    jQuery('#ea-service-description').hide();
                    default_option_value = ea_settings['trans.service_option'];
                }
                if (options.next == 'location') {
                    jQuery('#ea-service-description').hide();
                    default_option_value = ea_settings['trans.location_option'];
                }
                if (options.next == 'worker') {
                    jQuery('#ea-service-description').hide();
                    default_option_value = ea_settings['trans.worker_option'];
                    var desc = plugin.isMultiServiceEnabled()
                        ? plugin.getSelectedServicesMeta().descriptions
                        : (plugin.$element.find('[name="service"] option:selected').data('description') || '');
                    jQuery('#ea-service-description').html(desc).toggle(!!desc);
                }
                plugin.$element.find('[id="repeat_booking"]').parents('.form-group').hide();
                // default
                next_element.append('<option value="">'+default_option_value+'</option>');

                var option_count = 0;

                // options
                jQuery.each(response, function (index, element) {
                    var name = element.name;
                    var $option = jQuery('<option value="' + element.id + '">' + name + '</option>');
                    $option.data('raw-name', element.name);

                    if ('price' in element) {
                        // set price for service
                        $option.data('price', element.price);

                        if (ea_settings['price.hide'] !== '1' && ea_settings['price.hide.service'] !== '1') {
                            if (ea_settings['hide.decimal_in_price'] == '1' && !isNaN(element.price)) {
                                element.price = Math.round(element.price);
                            }
                            // see if currency is before price or now
                            if (ea_settings['currency.before'] === '1') {
                                $option.text(element.name + ' - ' + next_element.data('currency') + element.price);
                            } else {
                                $option.text(element.name + ' - ' + element.price + next_element.data('currency'));
                            }
                        }
                    }

                    if ('slot_step' in element) {
                        $option.data('slot_step', element.slot_step);
                        $option.data('duration', element.duration);
                        $option.data('description', element.description);
                    }

                    next_element.append($option);

                    option_count++;
                });

                // enabled
                next_element.closest('.step').removeClass('disabled');

                plugin.removeLoader();

                // Only auto-scroll when moving past worker step to calendar
                if (ea_settings['form.style'] !== 'wizard' && ea_settings['form.style'] !== 'sidebar' && options.next !== 'service' && options.next !== 'worker') {
                    plugin.scrollToElement(next_element.parent());
                }

                // if there is only one option auto select it
                if (ea_settings['auto_select_option'] === '1' && option_count === 1) {
                    next_element
                        .children()
                        .last()
                        .prop('selected', true)
                        .trigger('change');
                }

                var $date = plugin.$element.find('.date');
                if ($date.hasClass('hasDatepicker')) {
                    plugin.applyConnectionDateBounds();
                    $date.datepicker('refresh');
                }
            }, 'json');

            // in case of failed ajax request
            req.fail(function(xhr, status) {

                if (xhr.status === 403) {
                    alert(ea_settings['trans.nonce-expired']);
                }

                if (xhr.status === 404) {
                    alert(ea_settings['trans.ajax-call-not-available']);
                }

                if (xhr.status === 500) {
                    alert(ea_settings['trans.internal-error']);
                }

                plugin.removeLoader();
            });
        },
        placeLoader: function ($element) {
            this.settings.ajaxCount++;
            if (!$element || !$element.length || $element.is(':hidden') || $element.hasClass('ea-new-ui-step-hidden') || $element.parents('.ea-new-ui-step-hidden').length) {
                var fieldName = ($element && $element.length) ? $element.find('select, input').data('c') : '';
                var $visibleGrp = fieldName ? this.$element.find('.ea-new-ui-field-group[data-field="' + fieldName + '"]') : jQuery();
                if ($visibleGrp.length) {
                    $element = $visibleGrp;
                } else if (this.$element.find('.ea-filters-grid').length) {
                    $element = this.$element.find('.ea-filters-grid');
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
                'min-height': '40px',
                'z-index': 100,
                'display': 'flex',
                'align-items': 'center',
                'justify-content': 'center',
                'background': 'rgba(255, 255, 255, 0.7)',
                'border-radius': '8px'
            }).show();
        },
        removeLoader: function () {
            this.settings.ajaxCount = 0;
            jQuery('#ea-loader').css('display', 'none').hide();
        },
        getCurrentStatus: function () {
            var options = jQuery(this.element).find('select').not('.custom-field');
        },
        blurNextSteps: function (current, dontScroll, initialCall) {

            // check if there is scroll param
            dontScroll = dontScroll || false;

            initialCall = initialCall || false;

            current.removeClass('disabled');

            var nextSteps = current.nextAll('.step:visible');

            var nextParentSteps = current.parent().nextAll('.step:visible');

            jQuery.merge(nextSteps, nextParentSteps);
            // find all next steps in second column

            nextSteps.each(function (index, element) {
                jQuery(element).addClass('disabled');
            });

            // if next step is calendar
            if (current.hasClass('calendar')) {

                var calendar = this.$element.find('.date');

                // enforce connection date bounds and refresh calendar
                this.applyConnectionDateBounds();
                calendar.datepicker("refresh");

                // skip auto select date if
                if (!initialCall || ea_settings.cal_auto_select !== '0') {
                    this.selectChange();
                }

                if (ea_settings['form.style'] !== 'wizard' && ea_settings['form.style'] !== 'sidebar' && !dontScroll) {
                    this.scrollToElement(calendar);
                }
            }
        },
        /**
         * Change of date - datepicker
         */
        dateChange: function (dateString, calendar) {
            var plugin = this, next_element, calendarEl;

            calendarEl = jQuery(calendar.dpDiv).parents('.date');

            if (plugin.settings.currentDate === dateString && calendarEl.find('.time-row').length > 0) {
                calendarEl.find('.time-row').remove();
                return;
            }

            // Abort any previous in-flight slot request so rapid clicks/worker switches never duplicate .time-row
            if (plugin._dateReq && plugin._dateReq.readyState !== 4) {
                plugin._dateReq.abort();
            }
            plugin._dateReqToken = (plugin._dateReqToken || 0) + 1;
            var reqToken = plugin._dateReqToken;

            plugin.settings.currentDate = dateString;

            calendarEl.find('.time-row').remove();
            calendarEl.parent().next().addClass('disabled');

            var options = this.getPrevousOptions(calendarEl);

            options.action = 'ea_date_selected';
            options.date   = dateString;
            options.check  = ea_settings['check'];

            this.placeLoader(calendarEl);
            

            // var req = jQuery.get(ea_ajaxurl, options, function (response) {
            var req = plugin._dateReq = jQuery.get(ea_ajaxurl, options, function (response_m) {
                if (reqToken !== plugin._dateReqToken) {
                    return;
                }
                var response = response_m.calendar_slots;
                if (response_m.connection_details && response_m.connection_details.repeat_booking == 1) {
                    plugin.$element.find('[id="repeat_booking"]').parents('.form-group').show();
                }else{
                    plugin.$element.find('[id="repeat_booking"]').parents('.form-group').hide();
                }

                next_element = jQuery(document.createElement('div'))
                    .addClass('time well well-lg');

                var fromTo = ea_settings["label.from_to"] == "1";
                var classAMPM = (ea_settings["time_format"] == "am-pm") ? ' am-pm' : '';

                if (fromTo && ea_settings["ea_new_ui"] !== "1") {
                    next_element.addClass('time well well-lg col-50');
                } else {
                    next_element.addClass('time well well-lg');
                }

                // sort response by value 11:00, 12:00, 13:00...
                response.sort(function (a, b) {
                    var a1 = a.value, b1 = b.value;

                    if (a1 == b1) {
                        return 0;
                    }

                    return a1 > b1 ? 1 : -1;
                });

                


                // TR > TD WITH TIME SLOTS
                jQuery.each(response, function (index, element) {
                    var selectLabel = fromTo ? element.show + ' - ' + element.ends : element.show;
                    var isDisabled = false;
                    var tooltip_title = "";
                    if (window.ea_partial_vacations && window.ea_partial_vacations.length > 0) {
                        var selectedWorker = plugin.$element.find('[name="worker"] option:selected, .ea-filters-grid select[data-c="worker"] option:selected').filter(':selected').val() || plugin.$element.find('[name="worker"]').val();
                        var $selectedService = plugin.$element.find('[name="service"] option:selected, .ea-filters-grid select[data-c="service"] option:selected').filter(':selected');
                        var serviceDuration = plugin.isMultiServiceEnabled()
                            ? plugin.getSelectedServicesMeta().duration
                            : (parseInt($selectedService.data('duration')) || parseInt(plugin.$element.find('[name="service"]').find('option:selected').data('duration')) || 0);

                        window.ea_partial_vacations.forEach(function(vac) {
                            if (vac.day === plugin.settings.currentDate && vac.workerId == selectedWorker) {
                                var start = moment(vac.start, 'HH:mm');
                                var end = moment(vac.end, 'HH:mm');

                                // appointment start
                                var appointmentStart = moment(element.value, 'HH:mm');

                                // appointment end
                                var appointmentEnd = appointmentStart.clone().add(serviceDuration, 'minutes');

                                // overlap check: appointment overlaps if appointmentStart < vac.end AND appointmentEnd > vac.start
                                if (
                                    appointmentStart.isBefore(end) &&
                                    appointmentEnd.isAfter(start)
                                ) {
                                    tooltip_title = vac.tooltip;
                                    isDisabled = true;
                                }
                            }
                        });
                    }

                    if (!tooltip_title && typeof ea_vacations !== 'undefined' && Array.isArray(ea_vacations)) {
                        var selWorker = plugin.$element.find('[name="worker"]').val();
                        var curDateVal = dateString || plugin.settings.currentDate;
                        jQuery.each(ea_vacations, function(idx, v) {
                            if (v.days && jQuery.inArray(curDateVal, v.days) !== -1) {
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

                    var displayTime = selectLabel;

                    if (element.count > 0 && !isDisabled) {
                        if (ea_settings['show_remaining_slots'] === '1') {
                            next_element.append(
                                '<a href="#" class="time-value slots' + classAMPM + '" data-val="' + element.value + '">' 
                                + displayTime + ' (' + element.count + ')</a>'
                            );
                        } else {
                            next_element.append(
                                '<a href="#" class="time-value' + classAMPM + '" data-val="' + element.value + '">' 
                                + displayTime + '</a>'
                            );
                        }
                    } else {
                        if (ea_settings['show_remaining_slots'] === '1') {
                            next_element.append(
                                '<a class="time-disabled slots' + classAMPM + '" title="' + tooltip_title + '">' 
                                + displayTime + ' (0)</a>'
                            );
                        } else {
                            next_element.append(
                                '<a class="time-disabled' + classAMPM + '" title="' + tooltip_title + '">' 
                                + displayTime + '</a>'
                            );
                        }
                    }
                });


                if (response.length === 0) {
                    next_element.html('<p class="time-message">' + ea_settings['trans.please-select-new-date'] + '</p>');
                }

                // if we have column that shows week number then it is 8
                var colSpan = ea_settings.show_week === '1' ? 8 : 7;

                var newRow = jQuery(document.createElement('tr'))
                    .addClass('time-row')
                    .append('<td colspan="' + colSpan +'" />');

                if (ea_settings['ea_new_ui'] === '1') {
                    var calDateLabel = plugin.formatDateLabel(dateString);
                    newRow.find('td').append('<p class="ea-times-header">' + (ea_settings['trans.available-times'] || 'Available times') + ' \u2014 ' + calDateLabel + '</p>');
                }

                newRow.find('td').append(next_element);

                jQuery(calendar.dpDiv).find('.time-row').remove();
                plugin.$element.find('.time-row').remove();
                jQuery(calendar.dpDiv).find('.ui-datepicker-current-day').closest('tr').after(newRow);

                // enabled
                next_element.parent().removeClass('disabled');

                if (!plugin.settings.initScrollOff) {
                    next_element.find('.time-value:first').focus();
                } else {
                    plugin.settings.initScrollOff = false;
                }

                // Restore previously selected time slot(s) for this date
                if (plugin.savedSelectedDate === dateString && plugin.savedSelectedSlots && plugin.savedSelectedSlots.length > 0) {
                    var restoredCount = 0;
                    next_element.find('.time-value').each(function () {
                        var val = jQuery(this).data('val');
                        if (plugin.savedSelectedSlots.indexOf(val) !== -1) {
                            jQuery(this).addClass('selected-time');
                            restoredCount++;
                        }
                    });
                    if (restoredCount > 0) {
                        plugin.updateSidebarButtons();
                        plugin.updateWizardButtons();
                        plugin.updateSubmitButtonState();
                        if (ea_settings['ea_new_ui'] === '1') {
                            plugin.updateNewUiSummaryBar();
                        }
                    }
                } else if (ea_settings.auto_select_slot === '1') {
                    // auto select time slot if there is only one available
                    if (next_element.find('.time-value').not('.time-disabled').length === 1) {
                        next_element.find('.time-value').not('.time-disabled').click();
                    }
                }

            }, 'json');

            req.always(function () {
                if (reqToken !== plugin._dateReqToken) {
                    return;
                }
                plugin.refreshData(plugin.settings.store);
                plugin.removeLoader();
            });

            // in case of failed ajax request
            req.fail(function(xhr, status) {
                if (status === 'abort') {
                    return;
                }

                if (xhr.status === 403) {
                    alert(ea_settings['trans.nonce-expired']);
                }

                if (xhr.status === 404) {
                    alert(ea_settings['trans.ajax-call-not-available']);
                }

                if (xhr.status === 500) {
                    alert(ea_settings['trans.internal-error']);
                }

                plugin.removeLoader();
            });
        },
        /**
         * Change month in calendar
         *
         * @param month
         * @param year
         */
        selectChange: function (month, year) {
            var self = this;
            self.placeLoader(self.$element.find('.calendar'));

            var simulateClick = false;

            if (typeof month === 'undefined' || typeof year === 'undefined') {

                var $firstDay = this.$element.find('[data-handler="selectDay"]:first');
                month = parseInt($firstDay.data('month')) + 1;
                year = $firstDay.data('year');
            }

            simulateClick = true;

            // check is all filled
            if (this.checkStatus()) {
                var selects = this.$element.find('select, input.filter, input[type="hidden"]').filter('[name="location"], [name="service"], [name="worker"], [data-c="location"], [data-c="service"], [data-c="worker"]').not('.custom-field');
                if (!selects.length) {
                    selects = this.$element.find('select').not('.custom-field');
                }

                var fields = selects.serializeArray();
                var fieldsMap = {};
                jQuery.each(fields, function (i, f) {
                    fieldsMap[f.name] = f.value;
                });

                ['location', 'service', 'worker'].forEach(function (key) {
                    if (key === 'service' && self.isMultiServiceEnabled()) {
                        var svcCsv = self.getSelectedServiceCsv();
                        fieldsMap['service'] = svcCsv;
                        fields = jQuery.grep(fields, function (f) { return f.name !== 'service'; });
                        if (svcCsv) {
                            fields.push({'name': 'service', 'value': svcCsv});
                        }
                        return;
                    }
                    if (!fieldsMap[key]) {
                        var val = self.$element.find('[name="' + key + '"], [data-c="' + key + '"]').first().val();
                        if (val) {
                            fields.push({'name': key, 'value': val});
                            fieldsMap[key] = val;
                        }
                    }
                });

                fields.push({'name': 'action', 'value': 'ea_month_status'});
                fields.push({'name': 'month', 'value': month});
                fields.push({'name': 'year', 'value': year});

                fields.push({'name': 'check', 'value': ea_settings['check']});

                fields.push({'name': '_cb', 'value': Math.floor(Math.random() * 1000000)});

                if (self._monthReq && self._monthReq.readyState !== 4) {
                    self._monthReq.abort();
                }
                self._monthReqToken = (self._monthReqToken || 0) + 1;
                var monthToken = self._monthReqToken;

                var req = self._monthReq = jQuery.get(ea_ajaxurl, fields, function (result) {
                    if (monthToken !== self._monthReqToken) {
                        return;
                    }
                    self.settings.store = result;
                    self.refreshData(result);

                    // simulate click for current date if there is one on calendar
                    if (simulateClick) {
                        // current day TD
                        var $cDay = self.$element.find('.ui-datepicker-current-day');

                        // it's free day after refresh
                        if ($cDay.hasClass('free')) {
                            // but only if auto select is off
                            if (ea_settings.cal_auto_select !== '0') {
                                $cDay.click();
                            }
                        } else {
                            // remove time slots row
                            self.$element.find('.time-row').remove();
                        }
                    }
                }, 'json');

                req.fail(function (xhr, status) {
                    if (status === 'abort') {
                        return;
                    }
                    if (xhr.status === 403) {
                        alert(ea_settings['trans.nonce-expired']);
                    }

                    if (xhr.status === 404) {
                        alert(ea_settings['trans.ajax-call-not-available']);
                    }

                    if (xhr.status === 500) {
                        alert(ea_settings['trans.internal-error']);
                    }

                    self.removeLoader();
                });
            }
        },
        /**
         * Refresh table cells
         * @param data
         */
        refreshData: function (data) {
            var datepicker = this.$element.find('.date');
            if (!data || !datepicker.length) {
                this.removeLoader();
                return;
            }

            var isNewUi = (
                ea_settings['ea_new_ui'] === '1' ||
                ea_settings['ea_new_ui'] === 1 ||
                this.$element.hasClass('ea-new-ui') ||
                this.$element.parents('.ea-new-ui').length > 0
            );

            var isFillEnabled = isNewUi && (
                ea_settings['calendar_slot_fill'] === '1' ||
                ea_settings['style.calendar_slot_fill'] === '1'
            );

            var fillColor = ea_settings['slot_fill_color'] || ea_settings['style.slot_fill_color'] || '#ef4444';

            function getRgb(hex) {
                hex = (hex || '#ef4444').toString().replace('#', '').trim();
                if (hex.length === 3) {
                    hex = hex.split('').map(function (c) { return c + c; }).join('');
                }
                var num = parseInt(hex, 16);
                if (isNaN(num)) return '239, 68, 68';
                return ((num >> 16) & 255) + ', ' + ((num >> 8) & 255) + ', ' + (num & 255);
            }
            var fillRgb = getRgb(fillColor);

            jQuery.each(data, function (key, val) {
                var $td = datepicker.find('.' + key);
                if (!$td.length) return;

                // remove all status and fill classes
                $td.removeClass('free busy no-slots ea-slot-fill-day ea-slot-fill-0 ea-slot-fill-25 ea-slot-fill-50 ea-slot-fill-75 ea-slot-fill-100');
                var $link = $td.find('a, span');
                $link.css({
                    'background': '',
                    'background-color': '',
                    'color': ''
                });

                var status = (typeof val === 'object' && val !== null) ? val.status : val;
                var percent = (typeof val === 'object' && val !== null && typeof val.percent_booked !== 'undefined') ? parseInt(val.percent_booked, 10) : (status === 'busy' ? 100 : 0);

                $td.addClass(status);

                if (isFillEnabled && status !== 'no-slots') {
                    $td.addClass('ea-slot-fill-day');
                    $td.attr('data-booked-percent', percent);

                    if (percent >= 100 || status === 'busy') {
                        $td.addClass('ea-slot-fill-100');
                        $link.css({
                            'background': fillColor,
                            'background-color': fillColor,
                            'color': '#ffffff'
                        });
                    } else if (percent > 0) {
                        var alpha = 0.38;
                        var fillHeight = percent;

                        if (percent <= 25) {
                            $td.addClass('ea-slot-fill-25');
                            alpha = 0.38;
                            fillHeight = 28;
                        } else if (percent <= 50) {
                            $td.addClass('ea-slot-fill-50');
                            alpha = 0.60;
                            fillHeight = 50;
                        } else if (percent <= 75) {
                            $td.addClass('ea-slot-fill-75');
                            alpha = 0.80;
                            fillHeight = 75;
                        } else {
                            $td.addClass('ea-slot-fill-75');
                            alpha = 0.90;
                            fillHeight = percent;
                        }

                        var gradBg = 'linear-gradient(to top, rgba(' + fillRgb + ', ' + alpha + ') 0%, rgba(' + fillRgb + ', ' + alpha + ') ' + fillHeight + '%, transparent ' + fillHeight + '%, transparent 100%)';
                        $link.css({
                            'background': gradBg
                        });
                    } else {
                        $td.addClass('ea-slot-fill-0');
                    }
                }
            });

            this.removeLoader();
        },
        /**
         * Is everything selected
         * @return {boolean} Is ready for sending data
         */
        checkStatus: function () {
            var selects = this.$element.find('select, input.filter, input[type="hidden"]').filter('[name="location"], [name="service"], [name="worker"], [data-c="location"], [data-c="service"], [data-c="worker"]').not('.custom-field');
            if (!selects.length) {
                selects = this.$element.find('select').not('.custom-field');
            }

            var isComplete = true;
            var plugin = this;

            selects.each(function (index, element) {
                var $el = jQuery(element);
                if (($el.attr('name') === 'service' || $el.data('c') === 'service') && plugin.isMultiServiceEnabled()) {
                    isComplete = isComplete && plugin.getSelectedServiceCsv() !== '';
                } else {
                    isComplete = isComplete && $el.val() !== '';
                }
            });

            return isComplete;
        },
        /**
         * Appointment information - before user add personal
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
                repeat_booking: this.$element.find('[name="repeat_booking"]').val(),
                repeat_start_date: this.$element.find('[name="repeat_start_date"]').val(),
                repeat_end_date: this.$element.find('[name="repeat_end_date"]').val(),
                date: this.$element.find('.date').datepicker().val(),
                end_date: this.$element.find('.date').datepicker().val(),
                check: ea_settings['check'],
                action: 'ea_res_appointment'
            };
            if (ea_settings['is_multiple_booking_allowed'] == '1') {
                var selectedTimes = [];
                plugin.$element.find('.selected-time').each(function () {
                    selectedTimes.push(jQuery(this).data('val'));
                });
                if (selectedTimes.length > 0) {
                    options.start = selectedTimes.join(',');
                } else {
                    options.start = this.$element.find('.selected-time').first().data('val');
                }
            } else {
                options.start = this.$element.find('.selected-time').data('val');
            }

            options._cb = Math.floor(Math.random() * 1000000);

            // for booking overview
            var booking_data = plugin.buildBookingOverviewData(this.$element);

            var req = jQuery.get(ea_ajaxurl, options, function (response) {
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

                plugin.scrollToElement(plugin.$element.find('.final'));

                // set overview cancel_appointment
                var overview_content = '';

                overview_content = plugin.settings.overview_template({data: booking_data, settings: ea_settings});

                plugin.$element.find('#booking-overview').html(overview_content);

                plugin.$element.find('#ea-payment-select').show();

                jQuery(document).trigger('ea-timeslot:selected');

                if (ea_settings['ea_new_ui'] === '1') {
                    plugin.updateNewUiSummaryBar();
                } else {
                    plugin.updateSubmitButtonState();
                }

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

            }, 'json');

            req.fail(function (xhr, status) {
                plugin.res_app = null;
                if (xhr.status === 403) {
                    alert(ea_settings['trans.nonce-expired']);
                }

                if (xhr.status === 404) {
                    alert(ea_settings['trans.ajax-call-not-available']);
                }

                if (xhr.status === 500) {
                    alert(ea_settings['trans.internal-error']);
                }

                plugin.removeLoader();
            });

            req.always(jQuery.proxy(function () {
                plugin.removeLoader();
            }));
        },
        /**
         * Check whether save_form_content shortcode option is enabled.
         */
        isSaveFormContentEnabled: function () {
            if (typeof ea_settings === 'undefined') {
                return true;
            }
            var val = ea_settings['save_form_content'];
            return val !== '0' && val !== 0 && val !== false && val !== 'false';
        },

        /**
         * Return user-scoped localStorage key so form data never leaks across logged-in users.
         */
        getFormStorageKey: function () {
            return (typeof ea_settings !== 'undefined' && ea_settings['form_storage_key'])
                ? ea_settings['form_storage_key']
                : 'ea-form-options-guest';
        },

        /**
         *
         * @param $form
         */
        loadPreviousFormData: function ($form) {

            if (typeof localStorage === 'undefined') {
                return;
            }

            // Remove legacy global key that could contain another user's data on shared browsers.
            try {
                localStorage.removeItem('ea-form-options');
            } catch (e) {}

            var options = {};
            try {
                var raw = localStorage.getItem(this.getFormStorageKey());
                var parsed = raw ? JSON.parse(raw) : null;
                if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                    options = parsed;
                }
            } catch (e) {
                options = {};
            }

            var params = this.getJsonFromUrl() || {};
            var reservedKeys = { id: true, check: true, action: true, _cb: true, paypal_transaction_id: true };

            var findFieldsByName = function (key) {
                return $form.find('input, select, textarea').filter(function () {
                    return jQuery(this).attr('name') === key;
                }).not('[type="file"], .ea-file-value');
            };

            // Restore only empty fields so server-mapped user profile values (EasyEAUserFieldMapper) are preserved.
            Object.keys(options).forEach(function (key) {
                if (!key || reservedKeys[key]) {
                    return;
                }
                findFieldsByName(key).each(function () {
                    var $field = jQuery(this);
                    if (jQuery.trim(String($field.val() || '')) === '') {
                        $field.val(options[key]);
                    }
                });
            });

            // Explicit URL query params still populate matching fields.
            Object.keys(params).forEach(function (key) {
                if (!key || reservedKeys[key]) {
                    return;
                }
                findFieldsByName(key).val(params[key]);
            });
        },

        /**
         *
         * @param options
         */
        storeFormData: function (options) {
            if (!this.isSaveFormContentEnabled()) {
                return;
            }

            if (typeof localStorage !== 'undefined' && options && typeof options === 'object') {
                try {
                    localStorage.removeItem('ea-form-options');
                    localStorage.setItem(this.getFormStorageKey(), JSON.stringify(options));
                } catch (e) {}
            }
        },

        formatRedirect: function (urlString, data) {
            var parsedUrl = urlString;

            jQuery.each(data, function (key, value) {
                parsedUrl = parsedUrl.replaceAll('{{' + key + '}}', encodeURIComponent(value));
            });

            return parsedUrl;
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

            plugin.isSubmitting = true;

            var $submitBtn = this.$element.find('.ea-submit, .booking-button');
            $submitBtn.prop('disabled', true).addClass('ea-loading').html('<span class="ea-btn-spinner"></span><span>' + (ea_settings['trans.booking-in-progress'] || 'Booking...') + '</span>');

            var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
            $navControls.prop('disabled', true).addClass('is-disabled').css('pointer-events', 'none');

            // make pre reservation
            var options = {
                id: this.res_app,
                check: ea_settings['check']
            };
            var formSnapshot = {};

            this.$element.find('.custom-field').not('.dummy').each(function (index, element) {
                var $el = jQuery(element);
                var name = $el.attr('name');
                var value = $el.val();
                options[name] = value;
                if (name && name !== 'paypal_transaction_id' && !$el.is('[type="file"], .ea-file-value')) {
                    formSnapshot[name] = value;
                }
            });

            options.action = 'ea_final_appointment';
            options._cb    = Math.floor(Math.random() * 1000000);

            var req = jQuery.get(ea_ajaxurl, options, function (response) {
                plugin._isRetrying = false;
                // store user-entered form fields scoped to the current user
                plugin.storeFormData(formSnapshot);
                plugin.isSubmitting = false;

                // Remove loader spinner, update button text to Booked, and hide cancel & wizard / sidebar nav buttons
                jQuery('.ea-submit, .booking-button')
                    .removeClass('ea-loading')
                    .prop('disabled', true)
                    .html('<span>' + (ea_settings['trans.booked'] || 'Booked') + '</span>');
                jQuery('.ea-cancel, .ea-wizard-btn-back, .ea-wizard-btn-next, .ea-wizard-nav, .ea-sidebar-btn-back, .ea-sidebar-btn-next, .ea-sidebar-nav, .ea-sidebar-nav-wrap, .ea-sidebar-header, #ea-service-description, .ea-service-description, .ea-service-description-wrap').hide();
                plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-wizard-btn-next, .ea-wizard-nav, .ea-sidebar-btn-back, .ea-sidebar-btn-next, .ea-sidebar-nav, .ea-sidebar-nav-wrap, .ea-sidebar-header').hide();
                plugin.$element.find('#ea-service-description, .ea-service-description, .ea-service-description-wrap').empty().hide();
                plugin.$element.find('#paypal-button').hide();

                if (ea_settings['show.display_thankyou_note'] == 1) {
                    plugin.$element.addClass('ea-booking-complete');
                    var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
                    $bootstrap.addClass('ea-booking-complete');
                    plugin.$element.find('.ea-filters-grid, .ea-filters-grid-full, .ea-booking-title, .ea-booking-summary-bar, .ea-new-ui-final-actions, .booking-button, .ea-submit, .ea-wizard-stepper-container, .ea-wizard-nav, .ea-wizard-btn-back, .ea-wizard-btn-next, .ea-sidebar-nav-wrap, .ea-sidebar-header, .ea-sidebar-nav, #ea-service-description, .ea-service-description, .ea-service-description-wrap').hide();
                    $bootstrap.find('.ea-wizard-stepper-container, .ea-wizard-nav, .ea-wizard-btn-back, .ea-wizard-btn-next, .ea-sidebar-nav-wrap, .ea-sidebar-header, .ea-sidebar-nav, #ea-service-description, .ea-service-description, .ea-service-description-wrap').hide();
                    plugin.$element.find('.step').not('.final').hide();
                    plugin.$element.find('.ea-sidebar-pane').not('.ea-sidebar-pane-3').hide();
                    plugin.$element.find('.ea-sidebar-pane-3').addClass('is-active').show();
                    plugin.$element.find('.step.final').find('small, label, .ea_hide_show, .form-group, #booking-overview-header, #ea-overview-message, .ea-confirmation-subtext').hide();
                    plugin.$element.find('small, #booking-overview-header, #ea-overview-message, .ea-confirmation-subtext').not('.ea-confirmation-title').not('.ea-status-note').hide();
                    plugin.$element.find('.step.final').children().not('#booking-overview').not('#ea-success-box').hide();
                    var table_html = plugin.$element.find('#booking-overview').find('table').html();
                    plugin.$element.find('#booking-overview').show();
                    plugin.$element.find('#booking-overview').find('table').hide();
                    plugin.$element.find('.final').show();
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
                            var calDur = plugin.isMultiServiceEnabled() ? (plugin.getSelectedServicesMeta().duration || 60) : 60;
                            const endDateObj = new Date(startDateObj.getTime() + calDur * 60 * 1000);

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
                    plugin.$element.addClass('ea-booking-complete');
                    var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
                    $bootstrap.addClass('ea-booking-complete');
                    plugin.$element.find('.ea-wizard-stepper-container, .ea-wizard-nav, .ea-wizard-btn-back, .ea-wizard-btn-next, .ea-sidebar-nav-wrap, .ea-sidebar-header, .ea-sidebar-nav').hide();
                    $bootstrap.find('.ea-wizard-stepper-container, .ea-wizard-nav, .ea-wizard-btn-back, .ea-wizard-btn-next, .ea-sidebar-nav-wrap, .ea-sidebar-header, .ea-sidebar-nav').hide();
                    plugin.$element.find('.ea-sidebar-pane').not('.ea-sidebar-pane-3').hide();
                    plugin.$element.find('.ea-sidebar-pane-3').addClass('is-active').show();
                    plugin.$element.find('.final').show().append('<h3 class="ea-done-message">' + _.escape(ea_settings['trans.done_message']) + '</h3>');
                }


                plugin.$element.find('form').find('input,select,textarea').prop('disabled', true);
                plugin.$element.find('.calendar').addClass('disabled');
                plugin.$element.find('.g-recaptcha').remove();

                plugin.triggerEvent();
                plugin.renderCustomerFeedbackBox(response);

                var redirected = false;
                options.worker_name = plugin.$element.find('select[name="worker"] option:selected, [name="worker"] option:selected').first().text();
                options.service_name = plugin.isMultiServiceEnabled()
                    ? plugin.getSelectedServicesMeta().namesText
                    : plugin.$element.find('select[name="service"] option:selected, [name="service"] option:selected').first().text();
                options.location_name = plugin.$element.find('select[name="location"] option:selected, [name="location"] option:selected').first().text();

                // time + datetime
                options.start_time = plugin.$element.find('.selected-time').data('val');
                options.date_time = plugin.$element.find('.date').val() + ' ' + options.start_time;

                // if there is redirect do that
                if (ea_settings['advance.redirect'] !== '') {
                    var data = JSON.parse(ea_settings['advance.redirect'].replaceAll('&quot;', '"'));
                    var service = plugin.getSelectedServiceCsv();
                    var serviceFirst = plugin.getSelectedServiceIds()[0] || '';

                    var redirect = data.find(function(el) {
                        return el.service === service || el.service === serviceFirst;
                    });

                    if (redirect) {
                        redirected = true;
                        setTimeout(function () {
                            window.location.href = plugin.formatRedirect(redirect.url, options);
                        }, 2000);
                    }
                }

                // if there is redirect do that
                if (ea_settings['submit.redirect'] !== '' && redirected === false) {
                    setTimeout(function () {
                        window.location.href = plugin.formatRedirect(ea_settings['submit.redirect'], options);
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

                var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                if (response && response.responseJSON && response.responseJSON.message) {
                    alert(response.responseJSON.message);                    
                }
                this.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
            }, plugin));
        },

        /**
         * Checkout process
         * @param event
         */
        singleConformation: function (event) {
            if (typeof event !== 'undefined') {
                event.preventDefault();
            }

            var plugin = this;

            if (plugin.isSubmitting) {
                return;
            }

            var form = this.$element.find('form');

            // If user clicked from summary bar and form is invalid, scroll to first invalid field or .final
            if (!form.valid()) {
                var $final = plugin.$element.find('.step.final');
                if ($final.length) {
                    plugin.scrollToElement($final);
                }
                return;
            }

            plugin.isSubmitting = true;

            var $submitBtn = this.$element.find('.ea-submit, .booking-button');
            $submitBtn.prop('disabled', true).addClass('ea-loading').html('<span class="ea-btn-spinner"></span><span>' + (ea_settings['trans.booking-in-progress'] || 'Booking...') + '</span>');

            var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
            $navControls.prop('disabled', true).addClass('is-disabled').css('pointer-events', 'none');

            // make pre reservation
            var options = {
                location: this.$element.find('[name="location"]').val(),
                service: this.getSelectedServiceCsv(),
                worker: this.$element.find('[name="worker"]').val(),
                repeat_booking: this.$element.find('[name="repeat_booking"]').val(),
                repeat_start_date: this.$element.find('[name="repeat_start_date"]').val(),
                repeat_end_date: this.$element.find('[name="repeat_end_date"]').val(),
                date: this.$element.find('.date').datepicker().val(),
                end_date: this.$element.find('.date').datepicker().val(),
                check: ea_settings['check'],
                action: 'ea_res_appointment'
            };
            if (ea_settings['is_multiple_booking_allowed'] == '1') {
                var selectedTimes = [];
                plugin.$element.find('.selected-time').each(function () {
                    selectedTimes.push(jQuery(this).data('val'));
                });
                if (selectedTimes.length > 0) {
                    options.start = selectedTimes.join(',');
                } else {
                    options.start = this.$element.find('.selected-time').first().data('val');
                }
            } else {
                options.start = this.$element.find('.selected-time').data('val');
            }

            if (this.$element.find('.g-recaptcha-response').length === 1) {
                options.captcha = this.$element.find('.g-recaptcha-response').val();
            }

            // recaptcha v3
            if (ea_settings['captcha3.site-key'] && grecaptcha) {
                grecaptcha.ready(function() {
                    grecaptcha.execute(ea_settings['captcha3.site-key'], { action: 'submit' }).then(function(token) {
                        options.captcha = token;
                        options._cb    = Math.floor(Math.random() * 1000000);

                        jQuery.get(ea_ajaxurl, options, function (response) {
                            if (!response || !response.id) {
                                plugin.res_app = null;
                                plugin.isSubmitting = false;
                                plugin._isRetrying = false;
                                var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                                $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                                if (response && response.message) {
                                    alert(response.message);
                                }
                                plugin.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
                                return;
                            }
                            plugin.res_app = response.id;
                            plugin.isSubmitting = false;
                            plugin.finalComformation(event);
                        }, 'json')
                            .fail(jQuery.proxy(function (response) {
                                plugin.res_app = null;
                                plugin.isSubmitting = false;
                                plugin._isRetrying = false;
                                var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                                $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                                if (response.responseJSON && response.responseJSON.message) {
                                    alert(response.responseJSON.message);
                                }
                                this.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
                            }, plugin))
                            .always(jQuery.proxy(function () {
                                plugin.removeLoader();
                            }, plugin));
                    }).catch(function (error) {
                        console.warn('reCAPTCHA error or timeout:', error);
                        // Fallback: If reCAPTCHA times out on mobile, proceed with reservation attempt
                        options._cb = Math.floor(Math.random() * 1000000);
                        jQuery.get(ea_ajaxurl, options, function (response) {
                            if (!response || !response.id) {
                                plugin.res_app = null;
                                plugin.isSubmitting = false;
                                plugin._isRetrying = false;
                                var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                                $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                                if (response && response.message) {
                                    alert(response.message);
                                }
                                plugin.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
                                return;
                            }
                            plugin.res_app = response.id;
                            plugin.isSubmitting = false;
                            plugin.finalComformation(event);
                        }, 'json')
                        .fail(jQuery.proxy(function (response) {
                            plugin.res_app = null;
                            plugin.isSubmitting = false;
                            plugin._isRetrying = false;
                            var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                            $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                            if (response.responseJSON && response.responseJSON.message) {
                                alert(response.responseJSON.message);
                            }
                            this.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
                        }, plugin))
                        .always(jQuery.proxy(function () {
                            plugin.removeLoader();
                        }, plugin));
                    });
                });

                return;
            }

            options._cb    = Math.floor(Math.random() * 1000000);

            // simple call
            jQuery.get(ea_ajaxurl, options, function (response) {
                if (!response || !response.id) {
                    plugin.res_app = null;
                    plugin.isSubmitting = false;
                    plugin._isRetrying = false;
                    var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                    $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                    if (response && response.message) {
                        alert(response.message);
                    }
                    plugin.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
                    return;
                }
                plugin.res_app = response.id;
                plugin.isSubmitting = false;
                plugin.finalComformation(event);
            }, 'json')
            .fail(jQuery.proxy(function (response) {
                plugin.res_app = null;
                plugin.isSubmitting = false;
                plugin._isRetrying = false;
                var $navControls = plugin.$element.find('.ea-cancel, .ea-wizard-btn-back, .ea-sidebar-btn-back, .ea-wizard-btn-next, .ea-sidebar-btn-next, .ea-wizard-step-item, .ea-sidebar-tab-item');
                $navControls.prop('disabled', false).removeClass('is-disabled').css('pointer-events', 'auto');
                if (response.responseJSON && response.responseJSON.message) {
                    alert(response.responseJSON.message);
                }
                this.$element.find('.ea-submit, .booking-button').prop('disabled', false).removeClass('ea-loading').html(ea_settings['trans.submit_button_text'] || ea_settings['trans.submit'] || ea_settings['trans.book-appointment'] || 'Book appointment');
            }, plugin))
            .always(jQuery.proxy(function () {
                plugin.removeLoader();
            }, plugin));
        },
        /**
         * Event when new appointment is booked
         */
        triggerEvent: function () {
            var plugin = this;
            var booking_data = {};
            booking_data.location = plugin.$element.find('select[name="location"] > option:selected, [name="location"] > option:selected').first().text();
            if (plugin.isMultiServiceEnabled()) {
                var meta = plugin.getSelectedServicesMeta();
                booking_data.service = meta.namesText;
                booking_data.price = meta.price;
            } else {
                booking_data.service = plugin.$element.find('select[name="service"] > option:selected, [name="service"] > option:selected').first().text();
                booking_data.price = plugin.$element.find('select[name="service"] > option:selected, [name="service"] > option:selected').first().data('price');
            }
            booking_data.worker = plugin.$element.find('select[name="worker"] > option:selected, [name="worker"] > option:selected').first().text();
            booking_data.date = plugin.$element.find('.date').datepicker().val();
            booking_data.time = plugin.$element.find('.selected-time').first().data('val');

            // Create the event.
            var event = new CustomEvent('easyappnewappointment', { detail: booking_data });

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

            // 1. Reset standard form fields
            var $form = plugin.$element.find('form');
            if ($form.length && $form[0] && $form[0].reset) {
                $form[0].reset();
            }

            // 2. Reset select filters (Location, Service, Worker)
            plugin.selectedServiceIds = [];
            plugin.$element.find('.ea-multi-service-wrap input[type="checkbox"]').prop('checked', false);
            plugin.$element.find('.ea-multi-service-item').removeClass('is-selected');
            plugin.$element.find('.ea-multi-service-summary').hide().empty();
            plugin.$element.find('.ea-multi-service-tags').removeClass('has-items').empty();
            plugin.$element.find('select.filter, select.custom-field, .ea-new-ui select').each(function() {
                var $select = jQuery(this);
                var firstVal = $select.find('option:first').val() || '';
                $select.val(firstVal);
            });

            // 3. Clear service description
            plugin.$element.find('#ea-service-description').empty().hide();

            // 4. Clear selected time slots and empty time container
            plugin.$element.find('.selected-time').removeClass('selected-time');
            plugin.$element.find('.time').empty();
            plugin.$element.find('.time-row').remove();

            // 5. Reset datepicker
            var $date = plugin.$element.find('.date');
            if ($date.length && $date.datepicker) {
                try {
                    $date.datepicker('setDate', null);
                    $date.find('.ui-datepicker-current-day').removeClass('ui-datepicker-current-day');
                    plugin.applyConnectionDateBounds();
                } catch (e) {}
            }

            // 6. Reset form validation errors
            if ($form.length && $form.data('validator')) {
                $form.data('validator').resetForm();
            }

            // 7. Clear overview box
            plugin.$element.find('#booking-overview').empty();

            // 8. Reset summary bar
            var $bar = plugin.$element.find('.ea-booking-summary-bar');
            if ($bar.length) {
                $bar.find('.ea-summary-text').text(ea_settings['trans.select-date-time'] || 'Select a date & time to continue').addClass('empty');
                $bar.find('.ea-submit, .ea-cancel').hide();
            }

            // 9. Reset plugin state
            plugin.res_app = null;
            plugin.updateSubmitButtonState();

            // 10. Re-init step visibility/blur
            plugin.blurNextSteps(plugin.$element.find('.step:visible:first'), true, true);

            // 11. Reset wizard / sidebar mode state if active
            if (ea_settings['form.style'] === 'wizard') {
                plugin.maxReachedWizardStep = 1;
                plugin.goToWizardStep(1);
                plugin.$element.find('.ea-wizard-nav, .ea-wizard-stepper-container').show();
                plugin.$element.find('.ea-wizard-btn-back, .ea-wizard-btn-next').show();
                plugin.updateWizardButtons();
            } else if (ea_settings['form.style'] === 'sidebar') {
                plugin.maxReachedSidebarStep = 1;
                plugin.goToSidebarStep(1);
                plugin.$element.find('.ea-sidebar-layout').show();
                plugin.$element.find('.ea-sidebar-btn-back, .ea-sidebar-btn-next').show();
                plugin.updateSidebarButtons();
            }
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

            // if there i advance redirect do that
            if (ea_settings['advance_cancel.redirect'] !== '') {
                var data = JSON.parse(ea_settings['advance_cancel.redirect']);
                var service = plugin.$element.find('[name="service"]').val();

                var redirect = data.find(function(el) {
                    return el.service === service;
                });

                if (redirect) {
                    setTimeout(function () {
                        window.location.href = redirect.url;
                    }, 2000);
                }
                return;
            }

            switch (ea_settings['cancel.scroll']) {
                case 'calendar':
                    plugin.scrollToElement(plugin.$element.find('.date'));
                    break;
                case 'worker' :
                    $temp = plugin.$element.find('[name="worker"]');
                    $temp.val('');
                    $temp.change();
                    $temp.closest('.step').nextAll('.step').find('select').val('');
                    this.$element.find('.time-row').remove();
                    plugin.scrollToElement($temp);
                    break;
                case 'service' :
                    $temp = plugin.$element.find('[name="service"]');
                    $temp.val('');
                    $temp.change();
                    $temp.closest('.step').nextAll('.step').find('select').val('');
                    this.$element.find('.time-row').remove();
                    plugin.scrollToElement($temp);
                    break;
                case 'location' :
                    $temp = plugin.$element.find('[name="location"]');
                    $temp.val('');
                    $temp.change();
                    $temp.closest('.step').nextAll('.step').find('select').val('');
                    this.$element.find('.time-row').remove();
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

        getJsonFromUrl: function() {
            var query = location.search.substr(1);
            var result = {};

            if (!query) {
                return result;
            }

            query.split("&").forEach(function(part) {
                if (!part) {
                    return;
                }
                var eqIdx = part.indexOf("=");
                if (eqIdx === -1) {
                    return;
                }
                var key = decodeURIComponent(part.slice(0, eqIdx).replace(/\+/g, " "));
                var val = decodeURIComponent(part.slice(eqIdx + 1).replace(/\+/g, " "));
                if (key) {
                    result[key] = val;
                }
            });

            return result;
        },

        parsePhoneField: function ($el) {
            var code = $el.parent().find('.ea-phone-country-code-part').val();
            var number = $el.parent().find('.ea-phone-number-part').val().replace(/^0+/, '');

            $el.parent().find('.full-value').val('+' + code + number);
        },

        newUiLayoutDropdowns: function () {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap');

            function closeAllCustomSelects() {
                jQuery('.ea-custom-select').removeClass('is-open is-dropup');
            }

            if (!plugin._customSelectGlobalBound) {
                jQuery(document).off('click.eaCustomSelect').on('click.eaCustomSelect', function (e) {
                    if (!jQuery(e.target).closest('.ea-custom-select').length) {
                        closeAllCustomSelects();
                    }
                });
                jQuery(document).off('keydown.eaCustomSelect').on('keydown.eaCustomSelect', function (e) {
                    if (e.key === 'Escape' || e.keyCode === 27) {
                        closeAllCustomSelects();
                    }
                });
                plugin._customSelectGlobalBound = true;
            }

            var $locationStep = $bootstrap.find('[name="location"]').closest('.step');
            var $serviceStep  = $bootstrap.find('[name="service"]').closest('.step');
            var $workerStep   = $bootstrap.find('[name="worker"]').closest('.step');

            function buildFieldGroup($step, labelText) {
                var $select = $step.find('select');
                var $label  = $step.find('.ea-label');
                var lText   = labelText || ($label.length ? $label.text().trim() : '');
                $step.addClass('ea-new-ui-step-hidden').css({ position:'absolute', visibility:'hidden', width:0, height:0, overflow:'hidden', padding:0, margin:0 });
                var $grp = jQuery('<div class="ea-field-group"></div>');
                if (lText) {
                    $grp.append('<label>' + lText + '</label>');
                }
                var origName = $select.attr('name') || '';
                var isMultiService = (origName === 'service' && plugin.isMultiServiceEnabled());

                var $customSelect = jQuery(
                    '<div class="ea-custom-select' + (isMultiService ? ' is-multi' : '') + '" data-field="' + origName + '">' +
                        '<div class="ea-custom-select-trigger" tabindex="0">' +
                            '<span class="ea-custom-select-label"></span>' +
                            '<span class="ea-custom-select-arrow">' +
                                '<svg width="12" height="8" viewBox="0 0 12 8" fill="none"><path d="M1 1.5L6 6.5L11 1.5" stroke="#4b5563" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
                            '</span>' +
                        '</div>' +
                        '<div class="ea-custom-select-dropdown">' +
                            '<ul class="ea-custom-select-options"></ul>' +
                        '</div>' +
                    '</div>'
                );
                $grp.append($customSelect);

                var $multiTagsBar = null;
                if (isMultiService) {
                    $multiTagsBar = jQuery('<div class="ea-multi-service-tags"></div>');
                    $grp.append($multiTagsBar);
                }

                function renderMultiTagsBar() {
                    if (!$multiTagsBar) return;
                    $multiTagsBar.empty();
                    var ids = plugin.getSelectedServiceIds();
                    if (!ids.length) {
                        $multiTagsBar.removeClass('has-items');
                        return;
                    }
                    ids.forEach(function (sid) {
                        var $opt = $select.find('option').filter(function () {
                            return String(jQuery(this).val()) === String(sid);
                        }).first();
                        if (!$opt.length) return;
                        var name = $opt.data('raw-name') || $opt.text().trim();
                        var $tag = jQuery(
                            '<span class="ea-multi-service-tag" data-value="' + _.escape(sid) + '">' +
                                '<span>' + _.escape(name) + '</span>' +
                                '<button type="button" class="ea-multi-service-tag-remove" aria-label="Remove">&times;</button>' +
                            '</span>'
                        );
                        $tag.find('.ea-multi-service-tag-remove').on('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var idx = plugin.selectedServiceIds.indexOf(String(sid));
                            if (idx !== -1) {
                                plugin.selectedServiceIds.splice(idx, 1);
                            }
                            renderCustomOptions();
                            plugin.onMultiServiceChanged();
                        });
                        $multiTagsBar.append($tag);
                    });

                    var meta = plugin.getSelectedServicesMeta();
                    var currency = ea_settings['trans.currency'] || '';
                    var dispPrice = (ea_settings['hide.decimal_in_price'] == '1') ? Math.round(meta.price) : meta.price;
                    var totalParts = [];
                    if (meta.duration > 0) {
                        totalParts.push(meta.duration + ' ' + (ea_settings['trans.min'] || 'min'));
                    }
                    if (ea_settings['price.hide'] !== '1' && ea_settings['price.hide.service'] !== '1') {
                        totalParts.push(ea_settings['currency.before'] === '1' ? (currency + dispPrice) : (dispPrice + currency));
                    }
                    if (totalParts.length) {
                        $multiTagsBar.append('<span class="ea-multi-service-total-pill">' + _.escape(totalParts.join(' · ')) + '</span>');
                    }
                    $multiTagsBar.addClass('has-items');
                }

                function renderCustomOptions() {
                    var $list = $customSelect.find('.ea-custom-select-options');
                    $list.empty();
                    var selectedVal = $select.val();
                    var selectedLabel = '';

                    if (isMultiService) {
                        var validVals = [];
                        $select.find('option').each(function () {
                            var v = String(jQuery(this).attr('value') !== undefined ? jQuery(this).attr('value') : jQuery(this).val() || '');
                            if (v !== '') validVals.push(v);
                        });
                        if (!Array.isArray(plugin.selectedServiceIds)) {
                            plugin.selectedServiceIds = (selectedVal && validVals.indexOf(String(selectedVal)) !== -1) ? [String(selectedVal)] : [];
                        } else {
                            plugin.selectedServiceIds = plugin.selectedServiceIds.filter(function (id) {
                                return validVals.indexOf(String(id)) !== -1;
                            });
                        }
                    }

                    $select.find('option').each(function () {
                        var $opt = jQuery(this);
                        var val = $opt.attr('value') !== undefined ? $opt.attr('value') : $opt.val();
                        var text = $opt.text().trim();

                        if (val === '' && text === '') {
                            return;
                        }

                        if (isMultiService && val === '') {
                            return;
                        }

                        var isSelected = isMultiService
                            ? (plugin.selectedServiceIds.indexOf(String(val)) !== -1)
                            : ((val === selectedVal) || ($opt.is(':selected') && !selectedLabel));

                        if (!isMultiService && isSelected && (val !== '' || !selectedLabel)) {
                            selectedLabel = text;
                        }

                        var match = text.match(/^(.*?)(?:\s*-\s*([0-9]+(?:\.[0-9]+)?\s*[^\d\s]+|[^\d\s]+\s*[0-9]+(?:\.[0-9]+)?))$/);
                        var optionHtml = '';
                        if (match && match[1] && match[2] && val !== '') {
                            var namePart = match[1].trim();
                            var pricePart = match[2].trim();
                            if (isMultiService) {
                                optionHtml = '<span class="ea-custom-opt-main">' +
                                                '<span class="ea-multi-checkbox"></span>' +
                                                '<span class="ea-custom-opt-name">' + namePart + '</span>' +
                                             '</span>' +
                                             '<span class="ea-custom-opt-price">' + pricePart + '</span>';
                            } else {
                                optionHtml = '<span class="ea-custom-opt-name">' + namePart + '</span>' +
                                             '<span class="ea-custom-opt-price">' + pricePart + '</span>';
                            }
                        } else {
                            if (isMultiService) {
                                optionHtml = '<span class="ea-custom-opt-main">' +
                                                '<span class="ea-multi-checkbox"></span>' +
                                                '<span class="ea-custom-opt-name">' + text + '</span>' +
                                             '</span>';
                            } else {
                                optionHtml = '<span class="ea-custom-opt-name">' + text + '</span>';
                            }
                        }

                        var $li = jQuery(
                            '<li class="ea-custom-option' + (isSelected ? ' is-selected' : '') + '" data-value="' + val + '" title="' + text + '">' +
                                optionHtml +
                            '</li>'
                        );

                        $li.on('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var newVal = String(jQuery(this).attr('data-value'));
                            if (isMultiService) {
                                var idx = plugin.selectedServiceIds.indexOf(newVal);
                                if (idx === -1) {
                                    plugin.selectedServiceIds.push(newVal);
                                } else {
                                    plugin.selectedServiceIds.splice(idx, 1);
                                }
                                renderCustomOptions();
                                plugin.onMultiServiceChanged();
                                return;
                            }
                            $select.val(newVal).trigger('change');
                            $customSelect.find('.ea-custom-option').removeClass('is-selected');
                            jQuery(this).addClass('is-selected');
                            $customSelect.find('.ea-custom-select-label').text(text).attr('title', text);
                            closeAllCustomSelects();
                        });

                        $list.append($li);
                    });

                    if (isMultiService) {
                        var meta = plugin.getSelectedServicesMeta();
                        if (meta.count > 0) {
                            selectedLabel = meta.rawNamesText + (meta.count > 1 ? ' (' + meta.count + ')' : '');
                        } else {
                            selectedLabel = $select.find('option:first').text() || ea_settings['trans.select-services'] || 'Select Services';
                        }
                        renderMultiTagsBar();
                    } else if (!selectedLabel) {
                        selectedLabel = $select.find('option:first').text() || 'Select...';
                    }
                    $customSelect.find('.ea-custom-select-label').text(selectedLabel).attr('title', selectedLabel);
                }

                function syncDisabled() {
                    var isDisabled = $step.hasClass('disabled') || $select.is(':disabled');
                    if (isDisabled) {
                        $grp.addClass('disabled');
                        $customSelect.addClass('is-disabled').attr('tabindex', '-1');
                        $customSelect.removeClass('is-open is-dropup');
                    } else {
                        $grp.removeClass('disabled');
                        $customSelect.removeClass('is-disabled').attr('tabindex', '0');
                    }
                }

                $customSelect.find('.ea-custom-select-trigger').on('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if ($customSelect.hasClass('is-disabled')) return;
                    var wasOpen = $customSelect.hasClass('is-open');
                    closeAllCustomSelects();
                    if (!wasOpen) {
                        $customSelect.addClass('is-open');
                        var rect = $customSelect[0].getBoundingClientRect();
                        var spaceBelow = window.innerHeight - rect.bottom;
                        if (spaceBelow < 240 && rect.top > 240) {
                            $customSelect.addClass('is-dropup');
                        } else {
                            $customSelect.removeClass('is-dropup');
                        }
                    }
                });

                $customSelect.on('keydown', function (e) {
                    if ($customSelect.hasClass('is-disabled')) return;
                    var $items = $customSelect.find('.ea-custom-option');
                    if (!$items.length) return;
                    var $focused = $customSelect.find('.ea-custom-option.is-focused');
                    var currIndex = $focused.length ? $items.index($focused) : $items.index($customSelect.find('.ea-custom-option.is-selected'));

                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        if (!$customSelect.hasClass('is-open')) {
                            $customSelect.find('.ea-custom-select-trigger').click();
                        } else if ($focused.length) {
                            $focused.click();
                        } else if (currIndex >= 0) {
                            $items.eq(currIndex).click();
                        }
                    } else if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (!$customSelect.hasClass('is-open')) {
                            $customSelect.find('.ea-custom-select-trigger').click();
                        } else {
                            var nextIdx = currIndex + 1 < $items.length ? currIndex + 1 : 0;
                            $items.removeClass('is-focused');
                            var $nextItem = $items.eq(nextIdx).addClass('is-focused');
                            if ($nextItem.length && $nextItem[0].scrollIntoView) {
                                $nextItem[0].scrollIntoView({ block: 'nearest' });
                            }
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (!$customSelect.hasClass('is-open')) {
                            $customSelect.find('.ea-custom-select-trigger').click();
                        } else {
                            var prevIdx = currIndex - 1 >= 0 ? currIndex - 1 : $items.length - 1;
                            $items.removeClass('is-focused');
                            var $prevItem = $items.eq(prevIdx).addClass('is-focused');
                            if ($prevItem.length && $prevItem[0].scrollIntoView) {
                                $prevItem[0].scrollIntoView({ block: 'nearest' });
                            }
                        }
                    }
                });

                $select.on('change', function() {
                    renderCustomOptions();
                    syncDisabled();
                });

                if (window.MutationObserver && $select[0]) {
                    var observer = new MutationObserver(function() {
                        renderCustomOptions();
                        syncDisabled();
                    });
                    observer.observe($select[0], { childList: true, attributes: true, attributeFilter: ['disabled', 'class'] });
                    if ($step[0]) {
                        var stepObserver = new MutationObserver(function() {
                            syncDisabled();
                        });
                        stepObserver.observe($step[0], { attributes: true, attributeFilter: ['class'] });
                    }
                }

                renderCustomOptions();
                syncDisabled();
                return $grp;
            }

            if ($bootstrap.find('.ea-filters-grid').length) {
                return;
            }

            var hasLocation = $locationStep.length && $locationStep.find('select').children('option').length > 1;
            var hasService  = $serviceStep.length;
            var hasWorker   = $workerStep.length;

            var $grid = null;

            if (hasLocation && hasService) {
                $grid = jQuery('<div class="ea-filters-grid"></div>');
                $grid.append(buildFieldGroup($locationStep, null));
                $grid.append(buildFieldGroup($serviceStep, null));
            } else if (hasService) {
                $grid = jQuery('<div class="ea-filters-grid-full"></div>');
                $grid.append(buildFieldGroup($serviceStep, null));
            }

            if (hasWorker) {
                var $workerGrid = jQuery('<div class="ea-filters-grid-full"></div>');
                $workerGrid.append(buildFieldGroup($workerStep, null));
                var $title = $bootstrap.find('.ea-booking-title');
                if ($grid) {
                    if ($title.length) {
                        $title.after($workerGrid).after($grid);
                    } else {
                        $bootstrap.prepend($workerGrid).prepend($grid);
                    }
                } else {
                    if ($title.length) {
                        $title.after($workerGrid);
                    } else {
                        $bootstrap.prepend($workerGrid);
                    }
                }
            } else if ($grid) {
                var $title3 = $bootstrap.find('.ea-booking-title');
                if ($title3.length) {
                    $title3.after($grid);
                } else {
                    $bootstrap.prepend($grid);
                }
            }

            var $descBox = plugin.$element.find('#ea-service-description');
            if ($descBox.length) {
                if ($workerGrid && $workerGrid.length) {
                    $workerGrid.after($descBox);
                } else if ($grid && $grid.length) {
                    $grid.after($descBox);
                }
            }
        },

        updateNewUiSummaryBar: function () {
            var plugin = this;
            var $bar = plugin.$element.find('.ea-booking-summary-bar');
            if (!$bar.length) return;

            var $selected = plugin.$element.find('.selected-time');
            var $summaryText = $bar.find('.ea-summary-text');

            if (!$selected.length) {
                $summaryText.text(ea_settings['trans.select-date-time'] || 'Select a date & time to continue').addClass('empty');
                $bar.find('.ea-submit, .ea-cancel').hide();
                return;
            }

            var dateVal = plugin.$element.find('.date').datepicker().val() || plugin.settings.currentDate || '';
            var summaryParts = [];

            if (dateVal) {
                summaryParts.push(moment(dateVal, 'YYYY-MM-DD').format('ddd D MMM'));
            }

            if (ea_settings['is_multiple_booking_allowed'] == '1' && $selected.length > 1) {
                var timesArr = [];
                $selected.each(function () {
                    timesArr.push(jQuery(this).data('val'));
                });
                summaryParts.push(timesArr.join(', '));
            } else {
                var timeVal = $selected.first().data('val') || '';
                var duration = plugin.isMultiServiceEnabled()
                    ? plugin.getSelectedServicesMeta().duration
                    : (parseInt(plugin.$element.find('select[name="service"] > option:selected, [name="service"] > option:selected').first().data('duration')) || 0);

                if (timeVal) {
                    if (ea_settings['label.from_to'] === '1' && duration > 0) {
                        var endTime = moment(timeVal, 'HH:mm').add(duration, 'minutes').format('HH:mm');
                        summaryParts.push(timeVal + ' - ' + endTime);
                    } else {
                        var slotText = timeVal;
                        if (duration > 0) {
                            slotText += ' \u00b7 ' + duration + ' ' + (ea_settings['trans.min'] || 'min');
                        }
                        summaryParts.push(slotText);
                    }
                }
            }

            if (summaryParts.length) {
                $summaryText.text(summaryParts.join(', ')).removeClass('empty');
            } else {
                $summaryText.text(ea_settings['trans.select-date-time'] || 'Select a date & time to continue').addClass('empty');
            }

            $bar.find('.ea-submit, .ea-cancel').show();
            plugin.updateSubmitButtonState();
        },

        formatDateLabel: function (dateString) {
            if (!dateString) return '';
            return moment(dateString, 'YYYY-MM-DD').format('ddd D MMMM');
        },

        updateSubmitButtonState: function () {
            var plugin = this;
            var hasSelected = plugin.$element.find('.selected-time').length > 0;
            var $submitBtns = plugin.$element.find('.ea-submit, .booking-button');
            if (hasSelected) {
                $submitBtns.prop('disabled', false).removeClass('is-disabled');
            } else {
                $submitBtns.prop('disabled', true).addClass('is-disabled');
            }
            if (ea_settings['form.style'] === 'wizard') {
                plugin.updateWizardButtons();
            } else if (ea_settings['form.style'] === 'sidebar') {
                plugin.updateSidebarButtons();
            }
        },

        initWizardMode: function () {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
            var $form = $bootstrap.find('form');

            if ($bootstrap.hasClass('ea-wizard-mode')) {
                return;
            }

            $bootstrap.addClass('ea-wizard-mode ea-wizard-step-1');
            plugin.$element.addClass('ea-wizard-mode ea-wizard-step-1');

            // Wizard should always use full width single-flow layout
            $bootstrap.removeClass('ea-layout-cols-2');
            plugin.$element.removeClass('ea-layout-cols-2');
            $form.find('div.col-md-6').removeClass('col-md-6');
            $form.find('.step.final.col-md-6').removeClass('col-md-6');

            plugin.currentWizardStep = 1;
            plugin.maxReachedWizardStep = 1;

            // Stepper header
            var step1Label = ea_settings['trans.wizard_step_service'] || ea_settings['trans.service'] || 'Service';
            var step2Label = ea_settings['trans.wizard_step_datetime'] || ea_settings['trans.date-time'] || 'Date & Time';
            var step3Label = ea_settings['trans.wizard_step_details'] || ea_settings['trans.personal-informations'] || 'Details';

            var stepperHtml =
                '<div class="ea-wizard-stepper-container">' +
                    '<div class="ea-wizard-stepper">' +
                        '<div class="ea-wizard-step-item is-current" data-step="1">' +
                            '<div class="ea-wizard-step-bubble">' +
                                '<span class="ea-wizard-step-num">1</span>' +
                                '<span class="ea-wizard-step-check">&#10003;</span>' +
                            '</div>' +
                            '<span class="ea-wizard-step-label">' + step1Label + '</span>' +
                        '</div>' +
                        '<div class="ea-wizard-step-line" data-line="1"><div class="ea-wizard-step-line-fill"></div></div>' +
                        '<div class="ea-wizard-step-item" data-step="2">' +
                            '<div class="ea-wizard-step-bubble">' +
                                '<span class="ea-wizard-step-num">2</span>' +
                                '<span class="ea-wizard-step-check">&#10003;</span>' +
                            '</div>' +
                            '<span class="ea-wizard-step-label">' + step2Label + '</span>' +
                        '</div>' +
                        '<div class="ea-wizard-step-line" data-line="2"><div class="ea-wizard-step-line-fill"></div></div>' +
                        '<div class="ea-wizard-step-item" data-step="3">' +
                            '<div class="ea-wizard-step-bubble">' +
                                '<span class="ea-wizard-step-num">3</span>' +
                                '<span class="ea-wizard-step-check">&#10003;</span>' +
                            '</div>' +
                            '<span class="ea-wizard-step-label">' + step3Label + '</span>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            var $title = $bootstrap.find('.ea-booking-title');
            if ($title.length) {
                $title.after(stepperHtml);
            } else {
                $bootstrap.prepend(stepperHtml);
            }

            // Wrap elements into 3 Panes
            var $pane1 = jQuery('<div class="ea-wizard-pane ea-wizard-pane-1 is-active" data-pane="1"></div>');
            var $pane2 = jQuery('<div class="ea-wizard-pane ea-wizard-pane-2" data-pane="2"></div>');
            var $pane3 = jQuery('<div class="ea-wizard-pane ea-wizard-pane-3" data-pane="3"></div>');

            // Step 1 content - query on $bootstrap so grids created by newUiLayoutDropdowns are included
            var $grid = $bootstrap.find('.ea-filters-grid, .ea-filters-grid-full');
            var $hiddenSteps = $bootstrap.find('.ea-new-ui-step-hidden');
            var $descBox = $bootstrap.find('#ea-service-description');
            var $stepLocation = $bootstrap.find('[name="location"]').closest('.step');
            var $stepService = $bootstrap.find('[name="service"]').closest('.step');
            var $stepWorker = $bootstrap.find('[name="worker"]').closest('.step');

            $pane1.append('<div class="ea-wizard-pane-body"></div>');
            var $pane1Body = $pane1.find('.ea-wizard-pane-body');

            if ($grid.length) {
                $pane1Body.append($grid);
            } else {
                if ($stepLocation.length) $pane1Body.append($stepLocation);
                if ($stepService.length) $pane1Body.append($stepService);
                if ($stepWorker.length) $pane1Body.append($stepWorker);
            }
            if ($hiddenSteps.length) {
                $pane1Body.append($hiddenSteps);
            }
            if ($descBox.length) {
                $pane1Body.append($descBox);
            }

            var nextText = ea_settings['trans.wizard_next'] || 'Next';
            var backText = ea_settings['trans.wizard_back'] || 'Back';

            $pane1.append(
                '<div class="ea-wizard-nav ea-wizard-nav-1">' +
                    '<button type="button" class="ea-btn ea-wizard-btn-next ea-wizard-next-1 btn btn-primary">' +
                        nextText + ' <span class="ea-wizard-arrow">&rarr;</span>' +
                    '</button>' +
                '</div>'
            );

            // Step 2 content
            var $calStep = $bootstrap.find('.step.calendar');
            var $timeStep = $bootstrap.find('.step').not('.calendar, .final, .ea-new-ui-step-hidden, .form-group');
            if (!$timeStep.length) {
                $timeStep = $bootstrap.find('.date').closest('.step').next('.step');
            }

            $pane2.append('<div class="ea-wizard-pane-body"></div>');
            var $pane2Body = $pane2.find('.ea-wizard-pane-body');
            $pane2Body.append($calStep).append($timeStep);

            $pane2.append(
                '<div class="ea-wizard-nav ea-wizard-nav-2">' +
                    '<button type="button" class="ea-btn ea-wizard-btn-back ea-wizard-back-2 btn btn-default">' +
                        '<span class="ea-wizard-arrow">&larr;</span> ' + backText +
                    '</button>' +
                    '<button type="button" class="ea-btn ea-wizard-btn-next ea-wizard-next-2 btn btn-primary is-disabled" disabled>' +
                        nextText + ' <span class="ea-wizard-arrow">&rarr;</span>' +
                    '</button>' +
                '</div>'
            );

            // Step 3 content
            var $finalStep = $bootstrap.find('.step.final');
            $pane3.append('<div class="ea-wizard-pane-body"></div>');
            var $pane3Body = $pane3.find('.ea-wizard-pane-body');
            $pane3Body.append($finalStep);

            $pane3.append(
                '<div class="ea-wizard-nav ea-wizard-nav-3">' +
                    '<button type="button" class="ea-btn ea-wizard-btn-back ea-wizard-back-3 btn btn-default">' +
                        '<span class="ea-wizard-arrow">&larr;</span> ' + backText +
                    '</button>' +
                '</div>'
            );

            // Append panes to form
            $form.append($pane1).append($pane2).append($pane3);

            // Move Submit & Cancel buttons inside Step 3 action group or nav
            var $submitBtn = $finalStep.find('.ea-submit, .booking-button');
            var $cancelBtn = $finalStep.find('.ea-cancel');
            var $nav3 = $pane3.find('.ea-wizard-nav-3');
            if ($submitBtn.length && !$nav3.find('.ea-submit').length) {
                $nav3.append($submitBtn);
            }
            if ($cancelBtn.length && !$nav3.find('.ea-cancel').length) {
                $nav3.append($cancelBtn);
            }

            // Step Navigation Event Bindings
            $bootstrap.on('click', '.ea-wizard-next-1', function (e) {
                e.preventDefault();
                plugin.goToWizardStep(2);
            });

            $bootstrap.on('click', '.ea-wizard-back-2', function (e) {
                e.preventDefault();
                plugin.goToWizardStep(1);
            });

            $bootstrap.on('click', '.ea-wizard-next-2', function (e) {
                e.preventDefault();
                plugin.goToWizardStep(3);
            });

            $bootstrap.on('click', '.ea-wizard-back-3', function (e) {
                e.preventDefault();
                plugin.goToWizardStep(2);
            });

            // Stepper indicator direct clicks
            $bootstrap.on('click', '.ea-wizard-step-item', function (e) {
                e.preventDefault();
                var targetStep = parseInt(jQuery(this).data('step'), 10);
                if (targetStep && targetStep <= plugin.maxReachedWizardStep) {
                    plugin.goToWizardStep(targetStep);
                }
            });

            // Sync button state on time slot change
            $bootstrap.on('click', '.time-value', function () {
                setTimeout(function () {
                    plugin.updateWizardButtons();
                }, 50);
            });
        },

        updateWizardButtons: function () {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
            var hasSelectedTime = $bootstrap.find('.selected-time').length > 0;
            var $next2 = $bootstrap.find('.ea-wizard-next-2');

            if (hasSelectedTime) {
                $next2.prop('disabled', false).removeClass('is-disabled');
                if (plugin.maxReachedWizardStep < 2) {
                    plugin.maxReachedWizardStep = 2;
                }
            } else {
                $next2.prop('disabled', true).addClass('is-disabled');
            }
        },

        goToWizardStep: function (targetStep) {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;

            targetStep = parseInt(targetStep, 10);
            if (isNaN(targetStep) || targetStep < 1 || targetStep > 3) return;

            // Validate moving from Step 1 -> 2
            if (targetStep > 1 && plugin.currentWizardStep === 1) {
                var serviceVal = plugin.getSelectedServiceCsv();
                if (!serviceVal || serviceVal === '' || serviceVal === '-') {
                    var $svcField = $bootstrap.find('[name="service"], .ea-field-group:has([name="service"])').first();
                    $svcField.addClass('ea-shake');
                    setTimeout(function () { $svcField.removeClass('ea-shake'); }, 600);
                    return;
                }
            }

            // Validate moving from Step 2 -> 3
            if (targetStep === 3) {
                var hasTime = $bootstrap.find('.selected-time').length > 0;
                if (!hasTime) {
                    var $timeBox = $bootstrap.find('.time, .ea-times-wrap, .date').first();
                    $timeBox.addClass('ea-shake');
                    setTimeout(function () { $timeBox.removeClass('ea-shake'); }, 600);
                    return;
                }

                // Trigger booking overview update before showing Step 3
                var $firstSlot = $bootstrap.find('.selected-time').first();
                if ($firstSlot.length) {
                    plugin.updateBookingOverviewFromSlot($firstSlot);
                }
            }

            // Update Panes visibility
            $bootstrap.find('.ea-wizard-pane').removeClass('is-active');
            var $activePane = $bootstrap.find('.ea-wizard-pane-' + targetStep).addClass('is-active');
            if (!$bootstrap.hasClass('ea-booking-complete')) {
                $activePane.find('.ea-wizard-btn-back').each(function () {
                    this.style.removeProperty('display');
                });
            }

            // Update Stepper UI
            var $steps = $bootstrap.find('.ea-wizard-step-item');
            $steps.each(function () {
                var s = parseInt(jQuery(this).data('step'), 10);
                jQuery(this).removeClass('is-current is-completed is-disabled');
                if (s < targetStep) {
                    jQuery(this).addClass('is-completed');
                } else if (s === targetStep) {
                    jQuery(this).addClass('is-current');
                } else {
                    if (s > plugin.maxReachedWizardStep) {
                        jQuery(this).addClass('is-disabled');
                    }
                }
            });

            // Update divider connector lines
            $bootstrap.find('.ea-wizard-step-line[data-line="1"]').toggleClass('is-completed', targetStep >= 2);
            $bootstrap.find('.ea-wizard-step-line[data-line="2"]').toggleClass('is-completed', targetStep >= 3);

            // Update container classes
            $bootstrap.removeClass('ea-wizard-step-1 ea-wizard-step-2 ea-wizard-step-3').addClass('ea-wizard-step-' + targetStep);
            plugin.$element.removeClass('ea-wizard-step-1 ea-wizard-step-2 ea-wizard-step-3').addClass('ea-wizard-step-' + targetStep);

            plugin.currentWizardStep = targetStep;
            if (targetStep > plugin.maxReachedWizardStep) {
                plugin.maxReachedWizardStep = targetStep;
            }

            // When entering Step 2, ensure datepicker bounds & slots are updated
            if (targetStep === 2) {
                var $date = $bootstrap.find('.date');
                if ($date.hasClass('hasDatepicker')) {
                    plugin.applyConnectionDateBounds();
                    $date.datepicker('refresh');
                }
                if ($bootstrap.find('.time-row .time-value').length === 0) {
                    plugin.selectChange();
                } else {
                    if (plugin.savedSelectedSlots && plugin.savedSelectedSlots.length > 0) {
                        $bootstrap.find('.time-value').each(function () {
                            var val = jQuery(this).data('val');
                            if (plugin.savedSelectedSlots.indexOf(val) !== -1) {
                                jQuery(this).addClass('selected-time');
                            }
                        });
                    }
                }
                plugin.updateWizardButtons();
            }

            // Smooth scroll to top of booking widget if scrolled past it
            var offsetTop = $bootstrap.offset().top - 30;
            if (jQuery(window).scrollTop() > offsetTop) {
                jQuery('html, body').animate({ scrollTop: offsetTop }, 250);
            }
        },

        updateBookingOverviewFromSlot: function ($slot) {
            var plugin = this;
            var parentForm = $slot.closest('form');
            if (!parentForm.length) parentForm = plugin.$element.find('form');

            var booking_data = plugin.buildBookingOverviewData(parentForm);

            var overview_content = plugin.settings.overview_template({data: booking_data, settings: ea_settings});
            parentForm.find('#booking-overview').html(overview_content);
            parentForm.find('.final').removeClass('disabled');
        },

        initSidebarMode: function () {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
            var $form = $bootstrap.find('form');

            if ($bootstrap.hasClass('ea-sidebar-mode')) {
                return;
            }

            $bootstrap.addClass('ea-sidebar-mode ea-sidebar-step-1');
            plugin.$element.addClass('ea-sidebar-mode ea-sidebar-step-1');

            $bootstrap.removeClass('ea-layout-cols-2');
            plugin.$element.removeClass('ea-layout-cols-2');
            $form.find('div.col-md-6').removeClass('col-md-6');
            $form.find('.step.final.col-md-6').removeClass('col-md-6');

            plugin.currentSidebarStep = 1;
            plugin.maxReachedSidebarStep = 1;

            var step1Label = ea_settings['trans.sidebar_step_service'] || ea_settings['trans.sidebar_step_package'] || 'Select Service';
            var step2Label = ea_settings['trans.sidebar_step_datetime'] || 'Date & Time';
            var step3Label = ea_settings['trans.sidebar_step_info'] || 'Your Information';
            var collapseLabel = ea_settings['trans.sidebar_collapse'] || 'Collapse menu';
            var stepWord = ea_settings['trans.step'] || 'Step';
            var stepWordUpper = stepWord.toUpperCase();
            var ofWord = ea_settings['trans.of'] || 'of';
            var continueText = ea_settings['trans.continue'] || 'Continue';
            var backText = ea_settings['trans.wizard_back'] || 'Back';

            // Sidebar SVG icons
            var iconPackage = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>';
            var iconCalendar = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>';
            var iconUser = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';

            var sidebarNavHtml =
                '<div class="ea-sidebar-layout">' +
                    '<div class="ea-sidebar-nav-wrap">' +
                        '<div class="ea-sidebar-nav-header">' +
                            '<div class="ea-sidebar-nav-title">' + (ea_settings['trans.book-appointment'] || 'Appointment Booking') + '</div>' +
                        '</div>' +
                        '<div class="ea-sidebar-tabs">' +
                            '<div class="ea-sidebar-tab-item is-current" data-step="1">' +
                                '<div class="ea-sidebar-tab-icon">' + iconPackage + '</div>' +
                                '<div class="ea-sidebar-tab-info">' +
                                    '<span class="ea-sidebar-tab-num">' + stepWordUpper + ' 1</span>' +
                                    '<span class="ea-sidebar-tab-title">' + step1Label + '</span>' +
                                '</div>' +
                                '<div class="ea-sidebar-tab-status">' +
                                    '<span class="ea-sidebar-tab-dot"></span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="ea-sidebar-tab-item" data-step="2">' +
                                '<div class="ea-sidebar-tab-icon">' + iconCalendar + '</div>' +
                                '<div class="ea-sidebar-tab-info">' +
                                    '<span class="ea-sidebar-tab-num">' + stepWordUpper + ' 2</span>' +
                                    '<span class="ea-sidebar-tab-title">' + step2Label + '</span>' +
                                '</div>' +
                                '<div class="ea-sidebar-tab-status">' +
                                    '<span class="ea-sidebar-tab-dot"></span>' +
                                '</div>' +
                            '</div>' +
                            '<div class="ea-sidebar-tab-item" data-step="3">' +
                                '<div class="ea-sidebar-tab-icon">' + iconUser + '</div>' +
                                '<div class="ea-sidebar-tab-info">' +
                                    '<span class="ea-sidebar-tab-num">' + stepWordUpper + ' 3</span>' +
                                    '<span class="ea-sidebar-tab-title">' + step3Label + '</span>' +
                                '</div>' +
                                '<div class="ea-sidebar-tab-status">' +
                                    '<span class="ea-sidebar-tab-dot"></span>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                        '<div class="ea-sidebar-collapse-wrap">' +
                            '<button type="button" class="ea-sidebar-collapse-btn">' +
                                '<span class="ea-sidebar-collapse-icon">&#8592;</span>' +
                                '<span class="ea-sidebar-collapse-text">' + collapseLabel + '</span>' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ea-sidebar-main-wrap">' +
                        '<div class="ea-sidebar-header">' +
                            '<div class="ea-sidebar-header-left">' +
                                '<h3 class="ea-sidebar-header-title">' + step1Label + '</h3>' +
                                '<span class="ea-sidebar-header-subtitle">' + stepWord + ' 1 ' + ofWord + ' 3</span>' +
                            '</div>' +
                        '</div>' +
                        '<div class="ea-sidebar-panes"></div>' +
                    '</div>' +
                '</div>';

            var $title = $bootstrap.find('.ea-booking-title');
            if ($title.length) {
                $title.hide();
            }

            // Create panes inside the sidebar container
            var $panesContainer = jQuery(sidebarNavHtml).appendTo($form).find('.ea-sidebar-panes');

            // Build Panes
            var $pane1 = jQuery('<div class="ea-sidebar-pane ea-sidebar-pane-1 is-active" data-pane="1"></div>');
            var $pane2 = jQuery('<div class="ea-sidebar-pane ea-sidebar-pane-2" data-pane="2"></div>');
            var $pane3 = jQuery('<div class="ea-sidebar-pane ea-sidebar-pane-3" data-pane="3"></div>');

            // Step 1: Dropdown filters (Location, Service, Worker)
            var $grid = $bootstrap.find('.ea-filters-grid, .ea-filters-grid-full');
            var $hiddenSteps = $bootstrap.find('.ea-new-ui-step-hidden');
            var $descBox = $bootstrap.find('#ea-service-description');
            var $stepLocation = $bootstrap.find('[name="location"]').closest('.step');
            var $stepService = $bootstrap.find('[name="service"]').closest('.step');
            var $stepWorker = $bootstrap.find('[name="worker"]').closest('.step');

            $pane1.append('<div class="ea-sidebar-pane-body"></div>');
            var $pane1Body = $pane1.find('.ea-sidebar-pane-body');

            if ($grid.length) {
                $pane1Body.append($grid);
            } else {
                if ($stepLocation.length) $pane1Body.append($stepLocation);
                if ($stepService.length) $pane1Body.append($stepService);
                if ($stepWorker.length) $pane1Body.append($stepWorker);
            }
            if ($hiddenSteps.length) {
                $pane1Body.append($hiddenSteps);
            }
            if ($descBox.length) {
                $pane1Body.append($descBox);
            }

            $pane1.append(
                '<div class="ea-sidebar-nav ea-sidebar-nav-1">' +
                    '<button type="button" class="ea-btn ea-sidebar-btn-next ea-sidebar-next-1 btn btn-primary">' +
                        continueText + ' <span class="ea-sidebar-arrow">&rarr;</span>' +
                    '</button>' +
                '</div>'
            );

            // Step 2: Date & Time
            var $calStep = $bootstrap.find('.step.calendar');
            var $timeStep = $bootstrap.find('.step').not('.calendar, .final, .ea-new-ui-step-hidden, .form-group');
            if (!$timeStep.length) {
                $timeStep = $bootstrap.find('.date').closest('.step').next('.step');
            }

            $pane2.append('<div class="ea-sidebar-pane-body"></div>');
            var $pane2Body = $pane2.find('.ea-sidebar-pane-body');
            $pane2Body.append($calStep).append($timeStep);

            $pane2.append(
                '<div class="ea-sidebar-nav ea-sidebar-nav-2">' +
                    '<button type="button" class="ea-btn ea-sidebar-btn-back ea-sidebar-back-2 btn btn-default">' +
                        '<span class="ea-sidebar-arrow">&larr;</span> ' + backText +
                    '</button>' +
                    '<button type="button" class="ea-btn ea-sidebar-btn-next ea-sidebar-next-2 btn btn-primary is-disabled" disabled>' +
                        continueText + ' <span class="ea-sidebar-arrow">&rarr;</span>' +
                    '</button>' +
                '</div>'
            );

            // Step 3: Customer Details & Confirmation
            var $finalStep = $bootstrap.find('.step.final');
            $pane3.append('<div class="ea-sidebar-pane-body"></div>');
            var $pane3Body = $pane3.find('.ea-sidebar-pane-body');
            $pane3Body.append($finalStep);

            $pane3.append(
                '<div class="ea-sidebar-nav ea-sidebar-nav-3">' +
                    '<button type="button" class="ea-btn ea-sidebar-btn-back ea-sidebar-back-3 btn btn-default">' +
                        '<span class="ea-sidebar-arrow">&larr;</span> ' + backText +
                    '</button>' +
                '</div>'
            );

            $panesContainer.append($pane1).append($pane2).append($pane3);

            // Move Submit & Cancel buttons to Step 3 nav
            var $submitBtn = $finalStep.find('.ea-submit, .booking-button');
            var $cancelBtn = $finalStep.find('.ea-cancel');
            var $nav3 = $pane3.find('.ea-sidebar-nav-3');
            if ($submitBtn.length && !$nav3.find('.ea-submit').length) {
                $nav3.append($submitBtn);
            }
            if ($cancelBtn.length && !$nav3.find('.ea-cancel').length) {
                $nav3.append($cancelBtn);
            }

            // Toggle Sidebar Collapse
            $bootstrap.on('click', '.ea-sidebar-collapse-btn', function (e) {
                e.preventDefault();
                var $navWrap = $bootstrap.find('.ea-sidebar-nav-wrap');
                $navWrap.toggleClass('is-collapsed');
                var isCollapsed = $navWrap.hasClass('is-collapsed');
                $bootstrap.find('.ea-sidebar-collapse-icon').html(isCollapsed ? '&#8594;' : '&#8592;');
                $bootstrap.find('.ea-sidebar-collapse-btn').attr('title', isCollapsed ? (ea_settings['trans.sidebar_expand'] || 'Expand menu') : collapseLabel);
            });

            // Step Navigation Click Handlers
            $bootstrap.on('click', '.ea-sidebar-next-1', function (e) {
                e.preventDefault();
                plugin.goToSidebarStep(2);
            });

            $bootstrap.on('click', '.ea-sidebar-back-2', function (e) {
                e.preventDefault();
                plugin.goToSidebarStep(1);
            });

            $bootstrap.on('click', '.ea-sidebar-next-2', function (e) {
                e.preventDefault();
                plugin.goToSidebarStep(3);
            });

            $bootstrap.on('click', '.ea-sidebar-back-3', function (e) {
                e.preventDefault();
                plugin.goToSidebarStep(2);
            });

            // Tab Indicator Clicks
            $bootstrap.on('click', '.ea-sidebar-tab-item', function (e) {
                e.preventDefault();
                var targetStep = parseInt(jQuery(this).data('step'), 10);
                if (targetStep && targetStep <= plugin.maxReachedSidebarStep) {
                    plugin.goToSidebarStep(targetStep);
                }
            });

            // Sync button state on time slot change
            $bootstrap.on('click', '.time-value', function () {
                setTimeout(function () {
                    plugin.updateSidebarButtons();
                }, 50);
            });
        },

        updateSidebarButtons: function () {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;
            var hasSelectedTime = $bootstrap.find('.selected-time').length > 0;
            var $next2 = $bootstrap.find('.ea-sidebar-next-2');

            if (hasSelectedTime) {
                $next2.prop('disabled', false).removeClass('is-disabled');
                if (plugin.maxReachedSidebarStep < 2) {
                    plugin.maxReachedSidebarStep = 2;
                }
            } else {
                $next2.prop('disabled', true).addClass('is-disabled');
            }
        },

        goToSidebarStep: function (targetStep) {
            var plugin = this;
            var $bootstrap = plugin.$element.find('.ea-bootstrap').length ? plugin.$element.find('.ea-bootstrap') : plugin.$element;

            targetStep = parseInt(targetStep, 10);
            if (isNaN(targetStep) || targetStep < 1 || targetStep > 3) return;

            // Validate Step 1 -> 2
            if (targetStep > 1 && plugin.currentSidebarStep === 1) {
                var serviceVal = plugin.getSelectedServiceCsv();
                if (!serviceVal || serviceVal === '' || serviceVal === '-') {
                    var $svcField = $bootstrap.find('[name="service"], .ea-field-group:has([name="service"])').first();
                    $svcField.addClass('ea-shake');
                    setTimeout(function () { $svcField.removeClass('ea-shake'); }, 600);
                    return;
                }
            }

            // Validate Step 2 -> 3
            if (targetStep === 3) {
                var hasTime = $bootstrap.find('.selected-time').length > 0;
                if (!hasTime) {
                    var $timeBox = $bootstrap.find('.time, .ea-times-wrap, .date').first();
                    $timeBox.addClass('ea-shake');
                    setTimeout(function () { $timeBox.removeClass('ea-shake'); }, 600);
                    return;
                }

                var $firstSlot = $bootstrap.find('.selected-time').first();
                if ($firstSlot.length) {
                    plugin.updateBookingOverviewFromSlot($firstSlot);
                }
            }

            // Update Panes visibility
            $bootstrap.find('.ea-sidebar-pane').removeClass('is-active');
            $bootstrap.find('.ea-sidebar-pane-' + targetStep).addClass('is-active');

            // Update Step Header
            var step1Label = ea_settings['trans.sidebar_step_service'] || ea_settings['trans.sidebar_step_package'] || 'Select Service';
            var step2Label = ea_settings['trans.sidebar_step_datetime'] || 'Date & Time';
            var step3Label = ea_settings['trans.sidebar_step_info'] || 'Your Information';

            var headerTitles = {
                1: step1Label,
                2: step2Label,
                3: step3Label
            };

            $bootstrap.find('.ea-sidebar-header-title').text(headerTitles[targetStep] || '');
            $bootstrap.find('.ea-sidebar-header-subtitle').text((ea_settings['trans.step'] || 'Step') + ' ' + targetStep + ' ' + (ea_settings['trans.of'] || 'of') + ' 3');

            // Update Sidebar Tabs
            var $tabs = $bootstrap.find('.ea-sidebar-tab-item');
            $tabs.each(function () {
                var s = parseInt(jQuery(this).data('step'), 10);
                jQuery(this).removeClass('is-current is-completed is-disabled');
                if (s < targetStep) {
                    jQuery(this).addClass('is-completed');
                } else if (s === targetStep) {
                    jQuery(this).addClass('is-current');
                } else {
                    if (s > plugin.maxReachedSidebarStep) {
                        jQuery(this).addClass('is-disabled');
                    }
                }
            });

            // Update container classes
            $bootstrap.removeClass('ea-sidebar-step-1 ea-sidebar-step-2 ea-sidebar-step-3').addClass('ea-sidebar-step-' + targetStep);
            plugin.$element.removeClass('ea-sidebar-step-1 ea-sidebar-step-2 ea-sidebar-step-3').addClass('ea-sidebar-step-' + targetStep);

            plugin.currentSidebarStep = targetStep;
            if (targetStep > plugin.maxReachedSidebarStep) {
                plugin.maxReachedSidebarStep = targetStep;
            }

            // When entering Step 2, ensure datepicker bounds are updated
            if (targetStep === 2) {
                var $date = $bootstrap.find('.date');
                if ($date.hasClass('hasDatepicker')) {
                    plugin.applyConnectionDateBounds();
                    $date.datepicker('refresh');
                }
                if ($bootstrap.find('.time-row .time-value').length === 0) {
                    plugin.selectChange();
                } else {
                    if (plugin.savedSelectedSlots && plugin.savedSelectedSlots.length > 0) {
                        $bootstrap.find('.time-value').each(function () {
                            var val = jQuery(this).data('val');
                            if (plugin.savedSelectedSlots.indexOf(val) !== -1) {
                                jQuery(this).addClass('selected-time');
                            }
                        });
                    }
                }
                plugin.updateSidebarButtons();
            }

            // Smooth scroll to top of booking widget if scrolled past
            var offsetTop = $bootstrap.offset().top - 30;
            if (jQuery(window).scrollTop() > offsetTop) {
                jQuery('html, body').animate({ scrollTop: offsetTop }, 250);
            }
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
})(jQuery, window, document);


jQuery(document).ready(function ($) {
    jQuery('.ea-bootstrap').eaBootstrap();
});
jQuery(document).ready(function () {
    if (ea_settings['allow_customer_search'] == 1) {
        jQuery('#ea_customer_search').select2({
            placeholder: ea_settings['trans.customer_search_label'],
            minimumInputLength: 2,
            ajax: {
                url: ea_ajaxurl,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        action: 'ea_search_customers',
                        q: params.term,
                        nonce: ea_settings['check']
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.map(function (c) {
                            return { id: c.id, text: c.name + ' (' + c.email + ')' };
                        })
                    };
                }
            }
        });

        jQuery(document).on('select2:select', '#ea_customer_search', function (e) {
            var customerId = e.params && e.params.data ? e.params.data.id : jQuery(this).val();
            if (!customerId) return;

            var $container = jQuery(this).closest('.ea-bootstrap, .ea-new-ui-container, form');
            if (!$container.length) {
                $container = jQuery('.ea-bootstrap, .ea-new-ui-container, form').first();
            }

            jQuery.ajax({
                url: ea_ajaxurl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'ea_get_customer_detail',
                    id: customerId,
                    check: ea_settings['check'],
                    nonce: ea_settings['check']
                },
                success: function (c) {
                    if (typeof c === 'string') {
                        try { c = JSON.parse(c); } catch (err) {}
                    }
                    if (!c || typeof c !== 'object') return;

                    var setFieldVal = function(selectors, val) {
                        if (val === undefined || val === null) return;
                        selectors.forEach(function(sel) {
                            var $field = $container.find(sel);
                            if ($field.length) {
                                $field.val(val).trigger('change').trigger('input');
                            }
                        });
                    };

                    setFieldVal(['#name', '[name="name"]', '#customer_name', '[name="customer_name"]'], c.name);
                    setFieldVal(['#email', '[name="email"]', '#customer_email', '[name="customer_email"]'], c.email);
                    setFieldVal(['#phone', '[name="phone"]', '#mobile', '[name="mobile"]', '#phone_number'], c.mobile || c.phone);
                    setFieldVal(['#address', '[name="address"]'], c.address);
                }
            });
        });
    }

    
});


jQuery(document).ready(function() {
    jQuery('select#repeat_booking').on('change', function() {
        if (jQuery(this).val() === '2') {
            jQuery('#custom-recurrence-modal').show();
            jQuery('#custom-recurrence-overlay').show();
        }
        if (jQuery(this).val() === '1') {
            jQuery('input[name="repeat_booking"]').val(1);
            jQuery('input[name="repeat_start_date"]').val(0);
            jQuery('input[name="repeat_end_date"]').val(0);
            jQuery('#recurrence-summary').hide();
        }
        if (jQuery(this).val() === '0') {
            jQuery('input[name="repeat_booking"]').val(0);
            jQuery('input[name="repeat_start_date"]').val(0);
            jQuery('input[name="repeat_end_date"]').val(0);
            jQuery('#recurrence-summary').hide();
        }
    });

  jQuery('#modal-end-never').on('change', function() {
    jQuery('#modal-end-date').prop('disabled', true);
  });

  jQuery('#modal-end-on').on('change', function() {
    jQuery('#modal-end-date').prop('disabled', false);
  });

  jQuery('#modal-cancel-btn').on('click', function() {
    jQuery('#custom-recurrence-modal').hide();
    jQuery('#custom-recurrence-overlay').hide();
    jQuery('select#repeat_booking').val('0'); // Reset to 'Does Not Repeat'
  });

  jQuery('#modal-save-btn').on('click', function() {
    var repeatWeek = jQuery('#modal-repeat-week').val();
    var startDate = jQuery('#modal-start-date').val();
    var endType = jQuery('input[name="modal-end-type"]:checked').val();
    var endDate = (endType == 'date') ? jQuery('#modal-end-date').val() : 'never';

    if (endType === 'date' && endDate !== '' && startDate !== '') {
        if (new Date(endDate) < new Date(startDate)) {
            alert(ea_settings['trans.end-date-error'] || 'End date cannot be earlier than start date.');
            return;
        }
    }

    // Save to hidden inputs
    jQuery('input[name="repeat_booking"]').val(repeatWeek);
    jQuery('input[name="repeat_start_date"]').val(startDate);
    jQuery('input[name="repeat_end_date"]').val(endDate);

    jQuery('#summary-repeat-week').text(repeatWeek + ' ' + (ea_settings['trans.weeks'] || 'week(s)'));
    jQuery('#summary-start-date').text(startDate);
    jQuery('#summary-end-date').text(endType == 'date' ? endDate : (ea_settings['trans.never'] || 'Never'));
    jQuery('#recurrence-summary').show();

    // Hide modal
    jQuery('#custom-recurrence-modal').hide();
    jQuery('#custom-recurrence-overlay').hide();
  });
    jQuery(document).on('ea-timeslot:selected', function () {

        setTimeout(function () {
            jQuery('#ea-payment-select input[type="radio"]:checked').trigger('click');
        }, 50);

    });
});