<?php

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Home of the front end short codes
 */
class Easy_EA_Frontend
{

    /**
     * @var boolean
     */
    protected $generate_next_option = true;

    /**
     * @var EAOptions
     */
    protected $options;

    /**
     * @var EADBModels
     */
    protected $models;

    /**
     * @var EADateTime
     */
    protected $datetime;

    /**
     * @var EAUtils
     */
    protected $utils;

    /**
     * @param EADBModels $models
     * @param EAOptions $options
     * @param $datetime
     * @param EAUtils $utils
     */
    function __construct($models, $options, $datetime, $utils)
    {
        $this->options  = $options;
        $this->models   = $models;
        $this->datetime = $datetime;
        $this->utils    = $utils;
    }

    public function init()
    {
        // register JS
        add_action('wp_enqueue_scripts', array($this, 'init_scripts'));
        // add_action( 'admin_enqueue_scripts', array( $this, 'init' ) );

        // add shortcode standard
        add_shortcode('ea_standard', array($this, 'standard_app'));

        // bootstrap form
        add_shortcode('ea_bootstrap', array($this, 'ea_bootstrap'));
    }

    /**
     * Front end init
     */
    public function init_scripts()
    {       

        
        wp_register_script(
            'ea-validator',
            EA_PLUGIN_URL . 'js/libs/jquery.validate.min.js',
            array('jquery'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        wp_register_script(
            'ea-masked',
            EA_PLUGIN_URL . 'js/libs/jquery.inputmask.min.js',
            array('jquery'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        wp_register_script(
            'ea-datepicker-localization',
            EA_PLUGIN_URL . 'js/libs/jquery-ui-i18n.min.js',
            array('jquery', 'jquery-ui-datepicker'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // custom file upload script
        $file_upload_version = file_exists(EA_PLUGIN_DIR . 'js/ea-file-upload.js')
            ? filemtime(EA_PLUGIN_DIR . 'js/ea-file-upload.js')
            : EASY_APPOINTMENTS_VERSION;
        wp_register_script(
            'ea-file-upload',
            EA_PLUGIN_URL . 'js/ea-file-upload.js',
            array('jquery'),
            $file_upload_version,
            true
        );

        // frontend standard script
        $front_end_version = file_exists(EA_PLUGIN_DIR . 'js/frontend.js')
            ? filemtime(EA_PLUGIN_DIR . 'js/frontend.js')
            : EASY_APPOINTMENTS_VERSION;
        wp_register_script(
            'ea-front-end',
            EA_PLUGIN_URL . 'js/frontend.js',
            array('jquery', 'jquery-ui-datepicker', 'ea-datepicker-localization', 'moment', 'ea-masked', 'ea-file-upload'),
            $front_end_version,
            true
        );

        // bootstrap script
        $bootstrap_js_version = file_exists(EA_PLUGIN_DIR . 'components/bootstrap/js/bootstrap.js')
            ? filemtime(EA_PLUGIN_DIR . 'components/bootstrap/js/bootstrap.js')
            : EASY_APPOINTMENTS_VERSION;
        wp_register_script(
            'ea-bootstrap',
            EA_PLUGIN_URL . 'components/bootstrap/js/bootstrap.js',
            array('jquery'),
            $bootstrap_js_version,
            true
        );

        // frontend bootstrap script
        $front_bootstrap_version = file_exists(EA_PLUGIN_DIR . 'js/frontend-bootstrap.js')
            ? filemtime(EA_PLUGIN_DIR . 'js/frontend-bootstrap.js')
            : EASY_APPOINTMENTS_VERSION;
        wp_register_script(
            'ea-front-bootstrap',
            EA_PLUGIN_URL . 'js/frontend-bootstrap.js',
            array('jquery', 'jquery-ui-datepicker', 'ea-datepicker-localization', 'moment', 'ea-masked', 'ea-file-upload'),
            $front_bootstrap_version,
            true
        );



        // frontend standard script
        wp_register_script(
            'ea-google-recaptcha',
            'https://www.google.com/recaptcha/api.js',
            array(),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // init for masked input field
        wp_add_inline_script('ea-front-end', "jQuery(document).on('ea-init:completed', function () { jQuery('.masked-field').inputmask(); });", 'after');
        wp_add_inline_script('ea-front-bootstrap', "jQuery(document).on('ea-init:completed', function () { jQuery('.masked-field').inputmask(); });", 'after');
        wp_add_inline_script('ea-front-bootstrap-new-ui', "jQuery(document).on('ea-init:completed', function () { jQuery('.masked-field').inputmask(); });", 'after');

        wp_register_style(
            'ea-jqueryui-style',
            EA_PLUGIN_URL . 'css/jquery-ui.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        wp_register_style(
            'ea-bootstrap',
            EA_PLUGIN_URL . 'components/bootstrap/ea-css/bootstrap.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        wp_register_style(
            'ea-bootstrap-select',
            EA_PLUGIN_URL . 'components/bootstrap-select/css/bootstrap-select.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        $front_css_version = file_exists(EA_PLUGIN_DIR . 'css/eafront.css')
            ? filemtime(EA_PLUGIN_DIR . 'css/eafront.css')
            : EASY_APPOINTMENTS_VERSION;
        wp_register_style(
            'ea-frontend-style',
            EA_PLUGIN_URL . 'css/eafront.css',
            array(),
            $front_css_version
        );

        $bootstrap_css_version = file_exists(EA_PLUGIN_DIR . 'css/eafront-bootstrap.css')
            ? filemtime(EA_PLUGIN_DIR . 'css/eafront-bootstrap.css')
            : EASY_APPOINTMENTS_VERSION;
        wp_register_style(
            'ea-frontend-bootstrap',
            EA_PLUGIN_URL . 'css/eafront-bootstrap.css',
            array(),
            $bootstrap_css_version
        );

        $new_ui_version = file_exists(EA_PLUGIN_DIR . 'css/eafront-bootstrap-new-ui.css')
            ? filemtime(EA_PLUGIN_DIR . 'css/eafront-bootstrap-new-ui.css')
            : EASY_APPOINTMENTS_VERSION;

        // frontend new UI dedicated style
        wp_register_style(
            'ea-frontend-bootstrap-new-ui',
            EA_PLUGIN_URL . 'css/eafront-bootstrap-new-ui.css',
            array('ea-bootstrap'),
            $new_ui_version
        );

        // admin style
        wp_register_style(
            'ea-admin-awesome-css',
            EA_PLUGIN_URL . 'css/font-awesome.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        // custom fonts
        wp_register_style(
            'ea-admin-fonts-css',
            EA_PLUGIN_URL . 'css/fonts.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );
    }

    /**
     * SHORTCODE
     *
     * Standard widget
     */
    public function standard_app($atts)
    {
        // start session
        if (!headers_sent() && !session_id()) {
            session_start();
        }
        $code_params = shortcode_atts(array(
            'scroll_off'           => false,
            'save_form_content'    => true,
            'start_of_week'        => get_option('start_of_week', 0),
            'default_date'         => current_time('Y-m-d'),
            'min_date'             => null,
            'max_date'             => null,
            'show_remaining_slots' => '0',
            'show_week'            => '0',
        ), $atts);

        // all those values are used inside JS code part, escape all values to be JS strings
        foreach ($code_params as $key => $value) {
            if ($value === null || $value === '0' || $value === '1' || strlen($value) < 4) {
                continue;
            }

            // also remove '{', '}' brackets because no settings needs that
            $code_params[$key] = esc_js(str_replace(array('{','}',';'), array('','',''), $value));
        }

        $settings = $this->options->get_options();

        // unset secret
        unset($settings['captcha.secret-key']);

        $settings['check'] = wp_create_nonce('ea-bootstrap-form');

        $is_new_ui = class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui();
        $is_fill_enabled = $is_new_ui && !empty($settings['style.calendar_slot_fill']) && ($settings['style.calendar_slot_fill'] === '1' || $settings['style.calendar_slot_fill'] === 'true');

        $settings['scroll_off']           = $code_params['scroll_off'];
        $settings['start_of_week']        = $code_params['start_of_week'];
        $settings['default_date']         = $code_params['default_date'];
        $settings['min_date']             = $code_params['min_date'];
        $settings['max_date']             = $code_params['max_date'];
        $settings['show_remaining_slots'] = $code_params['show_remaining_slots'];
        $settings['calendar_slot_fill']   = $is_fill_enabled ? '1' : '0';
        $settings['slot_fill_color']      = !empty($settings['style.slot_fill_color']) ? $settings['style.slot_fill_color'] : '#ef4444';
        $settings['save_form_content']    = $code_params['save_form_content'];
        $settings['show_week']            = $code_params['show_week'];

        $settings['trans.please-select-new-date'] = __('Please select another day', 'easy-appointments');
        $settings['trans.date-time'] = __('Date & time', 'easy-appointments');
        $settings['trans.price'] = __('Price', 'easy-appointments');
        $settings['trans.submit'] = __('Submit', 'easy-appointments');
        $settings['trans.submit_button_text'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.submit_button_text', __('Submit', 'easy-appointments')));

        // datetime format
        $settings['time_format'] = $this->datetime->convert_to_moment_format(get_option('time_format', 'H:i'));
        $settings['date_format'] = $this->datetime->convert_to_moment_format(get_option('date_format', 'F j, Y'));
        $settings['default_datetime_format'] = $this->datetime->convert_to_moment_format($this->datetime->default_format());
        $settings['connection_status'] = $this->get_connection_status();

        $settings['trans.nonce-expired'] = __('Form validation code expired. Please refresh page in order to continue.', 'easy-appointments');
        $settings['trans.internal-error'] = __('Internal error. Please try again later.', 'easy-appointments');
        $settings['trans.ajax-call-not-available'] = __('Unable to make ajax request. Please try again later.', 'easy-appointments');

        // New UI translatable strings
        $settings['trans.book-an-appointment'] = __('Book an appointment', 'easy-appointments');
        $settings['trans.select-date-time'] = __('Select a date & time to continue', 'easy-appointments');
        $settings['trans.book-appointment'] = __('Book appointment', 'easy-appointments');
        $settings['trans.booking-in-progress'] = __('Booking...', 'easy-appointments');
        $settings['trans.booked'] = __('Booked', 'easy-appointments');
        $settings['trans.available-times'] = __('Available times', 'easy-appointments');
        $settings['trans.not-available'] = __('Not Available', 'easy-appointments');
        $settings['trans.not-working'] = __('Not Working', 'easy-appointments');
        $settings['trans.tomorrow-only'] = __('Only tomorrow is available for booking', 'easy-appointments');
        $settings['trans.setup-required-title'] = __('Easy Appointments - Setup Required', 'easy-appointments');
        $settings['trans.setup-required-desc'] = __('Online booking is currently unavailable because active connections or required settings are missing or expired.', 'easy-appointments');
        $settings['trans.connections-expired-title'] = __('Oops! All Connections Have Expired', 'easy-appointments');
        $settings['trans.connections-expired-desc'] = __('Online booking is currently unavailable because connection end dates have passed.', 'easy-appointments');
        $settings['trans.booking-unavailable-title'] = __('Online Booking Unavailable', 'easy-appointments');
        $settings['trans.booking-unavailable-desc'] = __('Online booking is currently unavailable at this time.', 'easy-appointments');
        $settings['trans.define-active'] = __('Define at least one active', 'easy-appointments');
        $settings['trans.and-connection'] = __('and connection', 'easy-appointments');
        $settings['trans.notify-administrator'] = __('Notify Administrator', 'easy-appointments');
        $settings['trans.sending-notification'] = __('Sending Notification...', 'easy-appointments');
        $settings['trans.notification-sent'] = __('Notification Sent! Administrator has been emailed.', 'easy-appointments');
        $settings['trans.error-sending-email'] = __('Error sending email. Please try again.', 'easy-appointments');
        $settings['trans.server-error'] = __('Server error. Please try again later.', 'easy-appointments');
        $settings['trans.end-date-error'] = __('End date cannot be earlier than start date.', 'easy-appointments');
        $settings['trans.weeks'] = __('week(s)', 'easy-appointments');
        $settings['trans.never'] = __('Never', 'easy-appointments');
        $settings['trans.min'] = __('min', 'easy-appointments');
        $settings['trans.select-services'] = __('Select Services', 'easy-appointments');
        $settings['trans.selected'] = __('selected', 'easy-appointments');
        $settings['trans.total-duration'] = __('Total duration', 'easy-appointments');
        $settings['trans.total-price'] = __('Total price', 'easy-appointments');
        $settings['trans.feedback-title'] = __('How was your booking experience?', 'easy-appointments');
        $settings['trans.feedback-subtitle'] = __('We would love your quick rating and feedback.', 'easy-appointments');
        $settings['trans.feedback-comment-placeholder'] = __('Share your thoughts or suggestions (optional)...', 'easy-appointments');
        $settings['trans.feedback-submit'] = __('Submit Feedback', 'easy-appointments');
        $settings['trans.feedback-submitting'] = __('Submitting...', 'easy-appointments');
        $settings['trans.feedback-skip'] = __('No thanks', 'easy-appointments');
        $settings['trans.feedback-rating-required'] = __('Please select a star rating before submitting.', 'easy-appointments');
        $settings['trans.feedback-thank-you'] = __('Thank you for your feedback!', 'easy-appointments');
        $settings['trans.wizard_step_service'] = __('Service', 'easy-appointments');
        $settings['trans.wizard_step_datetime'] = __('Date & Time', 'easy-appointments');
        $settings['trans.wizard_step_details'] = __('Details', 'easy-appointments');
        $settings['trans.wizard_next'] = __('Next', 'easy-appointments');
        $settings['trans.wizard_back'] = __('Back', 'easy-appointments');
        $settings['trans.wizard_step_1_title'] = __('Select Service', 'easy-appointments');
        $settings['trans.wizard_step_2_title'] = __('Select Date & Time', 'easy-appointments');
        $settings['trans.sidebar_step_service'] = __('Select Service', 'easy-appointments');
        $settings['trans.sidebar_step_package'] = __('Select Service', 'easy-appointments');
        $settings['trans.sidebar_step_datetime'] = __('Date & Time', 'easy-appointments');
        $settings['trans.sidebar_step_info'] = __('Your Information', 'easy-appointments');
        $settings['trans.sidebar_collapse'] = __('Collapse menu', 'easy-appointments');
        $settings['trans.sidebar_expand'] = __('Expand menu', 'easy-appointments');
        $settings['trans.step'] = __('Step', 'easy-appointments');
        $settings['trans.of'] = __('of', 'easy-appointments');
        $settings['trans.continue'] = __('Continue', 'easy-appointments');
        $settings['trans.book-again'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.book-again', __('Book New Appointment', 'easy-appointments')));
        $settings['trans.add-to-calendar'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.add-to-calendar', __('Add to Google Calendar', 'easy-appointments')));
        $settings['trans.description'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.description', __('Description', 'easy-appointments')));
        $settings['trans.confirmation-title'] = $this->resolve_confirmation_title($settings);
        $this->add_file_upload_translations($settings);

        $customCss = $settings['custom.css'];
        $customCss = wp_strip_all_tags($customCss);
        $customCss = str_replace(array('<?php', '?>', "\t"), array('', '', ''), $customCss);

        $meta = $this->models->get_all_rows("ea_meta_fields", array(), array('position' => 'ASC'));

        wp_enqueue_script('underscore');
        wp_enqueue_script('ea-validator');
        wp_enqueue_script('ea-front-end');

        if (empty($settings['css.off'])) {
            wp_enqueue_style('ea-jqueryui-style');
            wp_enqueue_style('ea-frontend-style');
            wp_enqueue_style('ea-admin-awesome-css');
        }

        if (!empty($settings['captcha.site-key'])) {
            wp_enqueue_script('ea-google-recaptcha');
        }

        $custom_form = $this->generate_custom_fields($meta);

        // add custom CSS

        ob_start();

        $this->output_inline_ea_settings($settings, $customCss);

        // GET TEMPLATE
        require $this->utils->get_template_path('booking.overview.tpl.php');

        ?>
        <script type="text/javascript">
            var ea_ajaxurl = "<?php echo esc_url( admin_url('admin-ajax.php') ); ?>";
        </script>
        <div class="ea-standard">
            <form>
                <div class="step">
                    <div class="block"></div>
                    <label class="ea-label"><?php echo esc_html(($this->options->get_option_value("trans.location"))) ?></label><select
                        name="location" data-c="location"
                        class="filter"><?php $this->get_options("locations") ?></select>
                </div>
                <div class="step">
                    <div class="block"></div>
                    <label class="ea-label"><?php echo esc_html(($this->options->get_option_value("trans.service"))) ?></label><select
                        name="service" data-c="service" class="filter"
                        data-currency="<?php echo esc_attr( $this->options->get_option_value("trans.currency") ) ?>"><?php $this->get_options("services") ?></select>
                </div>
                <div class="step">
                    <div class="block"></div>
                    <label class="ea-label"><?php echo esc_html(($this->options->get_option_value("trans.worker"))) ?></label><select
                        name="worker" data-c="worker" class="filter"><?php $this->get_options("staff") ?></select>
                </div>
                <div class="step calendar" class="filter">
                    <div class="block"></div>
                    <div class="date"></div>
                </div>
                <div class="step" class="filter">
                    <div class="block"></div>
                    <div class="time"></div>
                </div>
                <div class="step final">
                <div class="ea_hide_show">
                    <div class="block"></div>
                    <p class="section"><?php esc_html_e('Personal information', 'easy-appointments'); ?></p>
                    <small><?php esc_html_e('Fields with * are required', 'easy-appointments'); ?></small>
                    <br>
                    <?php 
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $custom_form; ?>
                    
                    <br>
                    <p class="section"><?php esc_html_e('Booking overview', 'easy-appointments'); ?></p>
                    </div>
                    <div id="booking-overview"></div>
                    <div class="ea_hide_show">
                        <?php if (!empty($settings['show.iagree'])) : ?>
                            <p>
                                <label
                                    style="font-size: 65%; width: 80%;" class="i-agree"><?php esc_html_e('I agree with terms and conditions', 'easy-appointments'); ?>
                                    * : </label><input style="width: 15%;" type="checkbox" name="iagree"
                                                    data-rule-required="true"
                                                    data-msg-required="<?php esc_attr_e('You must agree with terms and conditions', 'easy-appointments'); ?>">
                            </p>
                            <br>
                        <?php endif; ?>
                        <?php if (!empty($settings['gdpr.on'])) : ?>
                            <p>
                                <label
                                        style="font-size: 65%; width: 80%;" class="gdpr"><?php echo esc_html($settings['gdpr.label']);?>
                                    * : </label><input style="width: 15%;" type="checkbox" name="iagree"
                                                    data-rule-required="true"
                                                    data-msg-required="<?php echo esc_attr($settings['gdpr.message']);?>">
                            </p>
                            <br>
                        <?php endif; ?>

                        <?php if (!empty($settings['captcha.site-key'])) : ?>
                            <div style="width: 100%" class="g-recaptcha" data-sitekey="<?php echo esc_attr($settings['captcha.site-key']);?>"></div><br>
                        <?php endif; ?>

                        <div style="display: inline-flex;">
                            <?php 
                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                echo apply_filters(
                                    'easy_ea_checkout_button',
                                    '<button class="ea-btn ea-submit"
                                        style="
                                            display:inline-flex;
                                            align-items:center;
                                            justify-content:center;
                                        ">'
                                        . esc_attr($settings['trans.submit_button_text']) .
                                    '</button>'
                                );
                            ?>
                            <button class="ea-btn ea-cancel"><?php esc_html_e('Cancel', 'easy-appointments'); ?></button>
                        </div>
                    </div>
                </div>
            </form>
            <div id="ea-loader"></div>
        </div>
        <?php

        apply_filters('easy_ea_checkout_script', '');

        $content = ob_get_clean();
        // compress output
        if ($this->options->get_option_value('shortcode.compress', '1') === '1') {
            $content = preg_replace('/\s+/', ' ', $content);
        }

        return $content;
    }

    /**
     * Generate custom fields inside standard form
     *
     * @param $meta
     * @return string
     */
    public function generate_custom_fields($meta)
    {
        $html = '';

        // TODO add phone field

        foreach ($meta as $item) {

            if (empty($item->visible)) {
                continue;
            }

            if ($item->visible === "2") {
                $html .= '<input class="custom-field" type="hidden" name="' . esc_attr($item->slug) . '" value="" />';
                continue;
            }

            $r = !empty($item->required);

            $star = ($r) ? ' * ' : ' ';
            $html .= '<p>';
            $html .= '<label>' . esc_html($item->label,'easy-appointments') . $star . ': </label>';

            if ($item->type == 'INPUT') {
                $msg = ($r) ? 'data-rule-required="true" data-msg-required="' . __('This field is required.', 'easy-appointments') . '"' : '';
                $email = ($item->validation == 'email') ? 'data-msg-email="' . __('Please enter a valid email address', 'easy-appointments') . '" data-rule-email="true"' : '';

                $html .= '<input class="custom-field" type="text" name="' . $item->slug . '" ' . $msg . ' ' . $email . ' />';
            } else if ($item->type == 'MASKED') {
                $html .= '<input class="custom-field masked-field" type="text" name="' . $item->slug . '" data-inputmask="\'mask\':\'' . $item->default_value . '\'" />';
            } else if ($item->type == 'EMAIL') {
                $msg = ($r) ? 'data-rule-required="true" data-msg-required="' . __('This field is required.', 'easy-appointments') . '"' : '';
                $email = 'data-msg-email="' . __('Please enter a valid email address', 'easy-appointments') . '" data-rule-email="true"';

                $html .= '<input class="custom-field" type="text" name="' . $item->slug . '" ' . $msg . ' ' . $email . ' />';
            } else if ($item->type == 'SELECT') {
                $msg = ($r) ? 'data-rule-required="true" data-msg-required="' . __('This field is required.', 'easy-appointments') . '"' : '';

                $html .= '<select class="form-control custom-field" name="' . $item->slug . '" ' . $msg . '>';
                $options = explode(',', $item->mixed);

                foreach ($options as $o) {
                    if ($o == '-') {
                        $html .= '<option value="">-</option>';
                    } else {
                        $html .= '<option value="' . esc_attr($o) . '" >' . esc_html($o) . '</option>';
                    }
                }

                $html .= '</select>';

            } else if ($item->type == 'TEXTAREA') {
                $msg = ($r) ? 'data-rule-required="true" data-msg-required="' . __('This field is required.', 'easy-appointments') . '"' : '';
                $html .= '<textarea class="form-control custom-field" rows="3" style="height: auto;" name="' . $item->slug . '" ' . $msg . '></textarea>';
            } else if ($item->type == 'FILE') {
                $msg = ($r) ? 'data-rule-required="true" data-msg-required="' . esc_attr__('This field is required.', 'easy-appointments') . '"' : '';
                $allowed_exts = !empty($item->mixed) && trim($item->mixed) !== '' ? trim($item->mixed) : 'pdf,jpg,jpeg,png,doc,docx';
                $accept_parts = array_filter(array_map(function ($ext) {
                    $clean = ltrim(trim($ext), '.');
                    return $clean !== '' ? '.' . $clean : '';
                }, explode(',', $allowed_exts)));
                $accept_attr = implode(',', $accept_parts);
                $max_mb = !empty($item->default_value) ? max(1, min(50, (int) $item->default_value)) : 5;

                $html .= '<div class="ea-file-upload-wrap" data-field-id="' . esc_attr($item->id) . '" data-allowed="' . esc_attr($allowed_exts) . '" data-max-mb="' . esc_attr($max_mb) . '">';
                $html .= '<input class="form-control custom-field dummy ea-file-input" type="file" name="' . esc_attr($item->slug) . '_file" accept="' . esc_attr($accept_attr) . '" ' . $msg . ' />';
                $html .= '<input type="hidden" class="custom-field ea-file-value" name="' . esc_attr($item->slug) . '" value="" />';
                $html .= '<div class="ea-file-hint">' . esc_html__('Allowed:', 'easy-appointments') . ' ' . esc_html($allowed_exts) . ' (' . esc_html__('Max size:', 'easy-appointments') . ' ' . esc_html($max_mb) . ' MB)</div>';
                $html .= '<div class="ea-file-status" style="display:none;"></div>';
                $html .= '</div>';
            }

            $html .= '</p>';
        }

        return $html;
    }

    /**
     * Populate translatable strings used by custom FILE upload fields.
     *
     * @param array $settings Settings array passed to frontend JS.
     */
    private function add_file_upload_translations(&$settings)
    {
        $settings['trans.file-uploading']    = __('Uploading file...', 'easy-appointments');
        $settings['trans.file-upload-error'] = __('File upload failed. Please try again.', 'easy-appointments');
        /* translators: %s: comma-separated list of allowed file extensions */
        $settings['trans.file-invalid-type'] = __('Invalid file type. Allowed: %s', 'easy-appointments');
        /* translators: %s: maximum allowed file size in megabytes */
        $settings['trans.file-too-large']    = __('File is too large. Maximum allowed size: %s MB', 'easy-appointments');
        $settings['trans.file-remove']       = __('Remove', 'easy-appointments');
        $settings['trans.file-wait-upload']  = __('Please wait for file upload to finish.', 'easy-appointments');
        $settings['trans.file-allowed-types'] = __('Allowed:', 'easy-appointments');
        $settings['trans.file-max-size']     = __('Max size:', 'easy-appointments');
    }

    private function output_inline_ea_settings($settings, $customCss)
    {
        $clean_settings = EATableColumns::clear_settings_data_frontend($settings);
        foreach ($settings as $k => $v) {
            if (strpos($k, 'trans.') === 0) {
                $clean_settings[$k] = $v;
            }
        }
        if ( isset($settings['default.status'])) {
            $clean_settings['default.status'] = $settings['default.status'];
        }
        switch ( $settings['default.status'] ) {
            case 'pending':
                $default_status_message = $settings['pending_message'];
                break;

            case 'confirmed':
                $default_status_message = $settings['confirmed_message'];
                break;

            case 'reservation':
                $default_status_message = $settings['reservation_message'];
                break;

            default:
                $default_status_message = $settings['trans.confirmation-title'];
                break;
        }

        $clean_settings['default_status_message'] = $default_status_message;
        $is_logged_in = is_user_logged_in();
        $clean_settings['is_user_logged_in'] = $is_logged_in ? 1 : 0;
        $current_user_id = $is_logged_in ? get_current_user_id() : 0;
        $clean_settings['form_storage_key'] = $current_user_id > 0
            ? 'ea-form-options-u-' . substr(wp_hash('ea_form_storage_' . $current_user_id), 0, 12)
            : 'ea-form-options-guest';
            
        $allow_customer_search = false;

        $show_front   = !empty($settings['show.customer_search_front']);
        $password_only = !empty($settings['customer_search_password_only']);
        
        $post = get_post();

        $page_has_password = (
            $post instanceof WP_Post &&
            !empty($post->post_password)
        );

        $page_is_locked = false;
        if ($page_has_password && function_exists('post_password_required')) {
            $page_is_locked = post_password_required($post);
        }   
        if ($show_front) {
            if ($is_logged_in) {

                if ($password_only && $page_has_password) {
                    $allow_customer_search = true;
                }

                $selected_roles = [];

                if (!empty($settings['customer_search_roles'])) {
                    $decoded = json_decode($settings['customer_search_roles'], true);
                    if (is_array($decoded)) {
                        $selected_roles = $decoded;
                    }
                }

                if (empty($selected_roles)) {
                    $allow_customer_search = true;
                } else {
                    $user = wp_get_current_user();
                    foreach ((array) $user->roles as $role) {
                        if (in_array($role, $selected_roles, true)) {
                            $allow_customer_search = true;
                            break;
                        }
                    }
                }
            }
        }       

        $clean_settings['allow_customer_search'] = $allow_customer_search ? 1 : 0;


        $data_vacation = $this->options->get_option_value('vacations', '[]');

        // make sure it is just array structure
        if (!is_array(json_decode($data_vacation))) {
            $data_vacation = '[]';
        }

        $service_start_data = [];
        global $wpdb;

        $cache_key   = 'ea_services_advance_booking_days';
        $cache_group = 'easy_appointments';

        $results = wp_cache_get( $cache_key, $cache_group );

        if ( false === $results ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $results = $wpdb->get_results(
                "SELECT id, advance_booking_days
                FROM {$wpdb->prefix}ea_services
                WHERE advance_booking_days IS NOT NULL"
            );

            wp_cache_set( $cache_key, $results, $cache_group );
        }



        foreach ($results as $service) {
            if ( !empty( $service->advance_booking_days ) ) {
                $current_date =  current_time('Y-m-d');
                $advance_booking_days = $service->advance_booking_days;
                $booking_date_skip = [];
                for ($i = 0; $i < $advance_booking_days; $i++) {
                    if ($i > 0) {
                        $booking_date_skip[] = gmdate('Y-m-d', strtotime($current_date . ' +'.$i.' days'));
                    }else{
                        $booking_date_skip[] = $current_date;
                    }
                }
                $service_start_data[] = array('id' => $service->id, 'booking_date_skip' => $booking_date_skip);
            }
        }
        // Use JSON_HEX_TAG to prevent </script> breakout XSS attacks.
        // JSON_HEX_AMP encodes & to prevent entity-based bypasses.
        $json_flags = JSON_HEX_TAG | JSON_HEX_AMP;

        $data_settings = wp_json_encode($clean_settings, $json_flags);

        $service_start_data = wp_json_encode($service_start_data, $json_flags);
        $data_connections = wp_json_encode($this->models->get_connections_combinations(), $json_flags);

        // Re-encode vacation data through safe encoder instead of trusting raw DB string.
        $vacation_decoded = json_decode($data_vacation, true);
        if (!is_array($vacation_decoded)) {
            $vacation_decoded = array();
        }
        $data_vacation = wp_json_encode($vacation_decoded, $json_flags);

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded with JSON_HEX_TAG and JSON_HEX_AMP for safe inline script embedding.
        echo "<script>var ea_settings = " . $data_settings . ";</script>";
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded with JSON_HEX_TAG and JSON_HEX_AMP for safe inline script embedding.
        echo "<script>var ea_vacations = " . $data_vacation . ";</script>";
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded with JSON_HEX_TAG and JSON_HEX_AMP for safe inline script embedding.
        echo "<script>var ea_connections = " . $data_connections . ";</script>";
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Encoded with JSON_HEX_TAG and JSON_HEX_AMP for safe inline script embedding.
        echo "<script>var ea_service_start_data = " . $service_start_data . ";</script>";

        // Generate custom form styling if configured
        $customStyles = $this->get_custom_form_styles($settings);
        if (!empty($customStyles)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamically generated validated CSS rules.
            echo "<style id=\"ea-form-custom-styling\">\n" . $customStyles . "\n</style>";
        }

        // Sanitize CSS: strip any HTML tags and </style> breakout attempts.
        $safeCss = wp_strip_all_tags($customCss);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_strip_all_tags.
        echo "<style>" . $safeCss . "</style>";
    }

    /**
     * Generate dynamic CSS styles based on custom colors and typography settings.
     *
     * @param array $settings
     * @return string
     */
    private function get_custom_form_styles($settings)
    {
        $font_family        = !empty($settings['style.font_family']) ? sanitize_text_field($settings['style.font_family']) : '';
        $primary_color      = !empty($settings['style.primary_color']) ? sanitize_hex_color($settings['style.primary_color']) : '';
        $button_text_color  = !empty($settings['style.button_text_color']) ? sanitize_hex_color($settings['style.button_text_color']) : '';
        $bg_color           = !empty($settings['style.bg_color']) ? sanitize_hex_color($settings['style.bg_color']) : '';
        $surface_color      = !empty($settings['style.surface_color']) ? sanitize_hex_color($settings['style.surface_color']) : '';
        $text_color         = !empty($settings['style.text_color']) ? sanitize_hex_color($settings['style.text_color']) : '';
        $border_color       = !empty($settings['style.border_color']) ? sanitize_hex_color($settings['style.border_color']) : '';
        $slot_bg_color      = !empty($settings['style.slot_bg_color']) ? sanitize_hex_color($settings['style.slot_bg_color']) : '';
        $slot_text_color    = !empty($settings['style.slot_text_color']) ? sanitize_hex_color($settings['style.slot_text_color']) : '';
        $slot_fill_color    = !empty($settings['style.slot_fill_color']) ? sanitize_hex_color($settings['style.slot_fill_color']) : '';

        // If no styling options set, return empty string
        if (empty($font_family) && empty($primary_color) && empty($button_text_color) && empty($bg_color)
            && empty($surface_color) && empty($text_color) && empty($border_color)
            && empty($slot_bg_color) && empty($slot_text_color) && empty($slot_fill_color)) {
            return '';
        }

        $css = '';

        // Google Fonts map
        $google_fonts = array(
            'Source Serif 4'   => 'https://fonts.googleapis.com/css2?family=Source+Serif+4:ital,opsz,wght@0,8..60,400;0,8..60,600;0,8..60,700&display=swap',
            'Inter'            => 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
            'Roboto'           => 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap',
            'Open Sans'        => 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&display=swap',
            'Lato'             => 'https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap',
            'Montserrat'       => 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap',
            'Poppins'          => 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap',
            'Playfair Display' => 'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&display=swap',
            'Merriweather'     => 'https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&display=swap',
        );

        if (!empty($font_family) && isset($google_fonts[$font_family])) {
            $css .= "@import url('" . esc_url($google_fonts[$font_family]) . "');\n";
        }

        $font_css = '';
        if ($font_family === 'system') {
            $font_css = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, sans-serif';
        } elseif (!empty($font_family)) {
            $serif_fonts = array('Source Serif 4', 'Playfair Display', 'Merriweather', 'Georgia');
            $fallback = in_array($font_family, $serif_fonts, true) ? 'serif' : 'sans-serif';
            $font_css = '"' . $font_family . '", ' . $fallback;
        }

        // CSS Variables Block
        $vars = array();
        if (!empty($primary_color)) {
            $vars[] = '--ea-accent: ' . $primary_color . ';';
            $vars[] = '--ea-accent-hover: ' . $primary_color . ';';
            $vars[] = '--ea-accent-ink: ' . $primary_color . ';';
            $vars[] = '--ea-accent-deep: ' . $primary_color . ';';
        }
        if (!empty($slot_fill_color)) {
            $vars[] = '--ea-slot-fill-color: ' . $slot_fill_color . ';';
            list($fr, $fg, $fb) = sscanf($slot_fill_color, "#%02x%02x%02x");
            if ($fr !== null && $fg !== null && $fb !== null) {
                $vars[] = '--ea-fill-rgb: ' . "$fr, $fg, $fb" . ';';
            }
        }
        if (!empty($bg_color)) {
            $vars[] = '--ea-paper: ' . $bg_color . ';';
        }
        if (!empty($surface_color)) {
            $vars[] = '--ea-surface: ' . $surface_color . ';';
        }
        if (!empty($text_color)) {
            $vars[] = '--ea-text: ' . $text_color . ';';
        }
        if (!empty($font_css)) {
            $vars[] = '--ea-serif: ' . $font_css . ';';
            $vars[] = '--ea-sans: ' . $font_css . ';';
            $vars[] = 'font-family: ' . $font_css . ' !important;';
        }

        if (!empty($vars)) {
            $css .= ".ea-new-ui, .ea-bootstrap.ea-new-ui, .ea-bootstrap, .ea-standard {\n    " . implode("\n    ", $vars) . "\n}\n";
        }

        // Font Family application
        if (!empty($font_css)) {
            $css .= ".ea-new-ui, .ea-new-ui *, .ea-bootstrap, .ea-bootstrap *, .ea-standard, .ea-standard * {\n    font-family: " . $font_css . ";\n}\n";
        }

        // Card / Container Background & Text
        if (!empty($bg_color)) {
            $css .= ".ea-bootstrap.ea-new-ui, .ea-bootstrap-wrapper.ea-new-ui, .ea-new-ui .step.final, .ea-bootstrap, .ea-standard {\n    background-color: " . $bg_color . " !important;\n}\n";
        }
        if (!empty($text_color)) {
            $css .= ".ea-new-ui, .ea-new-ui h1, .ea-new-ui h2, .ea-new-ui h3, .ea-new-ui label, .ea-new-ui .ea-label, .ea-new-ui #booking-overview .value, .ea-bootstrap label, .ea-standard label {\n    color: " . $text_color . " !important;\n}\n";
        }
        if (!empty($surface_color)) {
            $css .= ".ea-new-ui #booking-overview, .ea-new-ui .ea-times-header, .ea-new-ui .ui-datepicker-header {\n    background-color: " . $surface_color . " !important;\n}\n";
        }

        // Primary Buttons & Selected Items
        if (!empty($primary_color)) {
            $btn_text_rule = !empty($button_text_color) ? "color: {$button_text_color} !important;\n    " : "color: #ffffff !important;\n    ";
            $css .= ".ea-new-ui .ea-submit, .ea-new-ui .booking-button, .ea-bootstrap .btn-primary, button.ea-submit {\n    background-color: " . $primary_color . " !important;\n    border-color: " . $primary_color . " !important;\n    " . $btn_text_rule . "box-shadow: 0 4px 14px " . $primary_color . "44 !important;\n}\n";
            $css .= ".ea-new-ui .ea-submit:hover:not(:disabled), .ea-new-ui .booking-button:hover:not(:disabled), .ea-bootstrap .btn-primary:hover {\n    opacity: 0.92;\n}\n";
            $css .= ".ea-new-ui .ui-datepicker td.ui-datepicker-current-day a, .ea-new-ui .ui-datepicker .ui-datepicker-current-day a {\n    background-color: " . $primary_color . " !important;\n    " . $btn_text_rule . "}\n";
            $css .= ".ea-bootstrap .selected-time, .ea-new-ui .time-value.selected-time, .time-value.selected-time {\n    background-color: " . $primary_color . " !important;\n    border-color: " . $primary_color . " !important;\n    " . $btn_text_rule . "box-shadow: 0 4px 14px " . $primary_color . "44 !important;\n}\n";
            $css .= ".ea-new-ui .form-control:focus, .ea-new-ui select:focus, .ea-new-ui input:focus {\n    border-color: " . $primary_color . " !important;\n}\n";
        } elseif (!empty($button_text_color)) {
            $css .= ".ea-new-ui .ea-submit, .ea-new-ui .booking-button, .ea-bootstrap .btn-primary, .ea-new-ui .time-value.selected-time, .ea-new-ui .ui-datepicker td.ui-datepicker-current-day a {\n    color: " . $button_text_color . " !important;\n}\n";
        }

        // Borders
        if (!empty($border_color)) {
            $css .= ".ea-bootstrap.ea-new-ui, .ea-new-ui .form-control, .ea-new-ui .ea-field-group select, .ea-new-ui select, .ea-new-ui input, .ea-new-ui textarea, .ea-new-ui .ea-cancel, .ea-new-ui #booking-overview, .ea-bootstrap .form-control, .ea-standard select, .ea-standard input {\n    border-color: " . $border_color . " !important;\n}\n";
            $css .= ".ea-new-ui .time-value:not(.time-disabled):not(.selected-time) {\n    border-color: " . $border_color . " !important;\n}\n";
        }

        // Available Time Slots
        if (!empty($slot_bg_color) || !empty($slot_text_color)) {
            $slot_rules = array();
            if (!empty($slot_bg_color)) {
                $slot_rules[] = 'background-color: ' . $slot_bg_color . ' !important;';
                $slot_rules[] = 'background: ' . $slot_bg_color . ' !important;';
            }
            if (!empty($slot_text_color)) {
                $slot_rules[] = 'color: ' . $slot_text_color . ' !important;';
            }
            $css .= ".ea-bootstrap .time-value:not(.time-disabled):not(.selected-time), .ea-new-ui .time-value:not(.time-disabled):not(.selected-time), a.time-value:not(.time-disabled):not(.selected-time) {\n    " . implode("\n    ", $slot_rules) . "\n}\n";
        }

        return $css;
    }

    /**
     * SHORTCODE
     *
     * Bootstrap
     * @param array $atts
     * @return string
     */
    public function ea_bootstrap($atts)
    {
        // start session
        if (!headers_sent() && !session_id()) {
            session_start();
        }       

        $code_params = shortcode_atts(array(
            'location'             => null,
            'service'              => null,
            'worker'               => null,
            'width'                => '400px',
            'scroll_off'           => false,
            'save_form_content'    => true,
            'layout_cols'          => '1',
            'start_of_week'        => get_option('start_of_week', 0),
            'rtl'                  => '0',
            'default_date'         => current_time('Y-m-d'),
            'min_date'             => null,
            'max_date'             => null,
            'show_remaining_slots' => '0',
            'show_week'            => '0',
            'cal_auto_select'      => '1',
            'auto_select_slot'     => '0',
            'block_days'           => null,
            'block_days_tooltip'   => '',
            'select_placeholder'   => '-',
            'auto_select_option'   => '0',
            'order'                => 'service_first'
        ), $atts);

        $service_id = $code_params['service'];

        $service_ids = [];

        if (!empty($service_id)) {

            $service_ids = array_filter(
                array_unique(
                    array_map('intval', explode(',', $service_id))
                )
            );

            $service_id = implode(',', $service_ids);
        }

        $code_params['service'] = $service_id;

        // check params
        apply_filters('easy_ea_bootstrap_shortcode_params', $atts);

        // all those values are used inside JS code part, escape all values to be JS strings
        foreach ($code_params as $key => $value) {
            if ($value === null || $value === '0' || $value === '1' || strlen($value) < 4) {
                continue;
            }

            // also remove '{', '}' brackets because no settings needs that
            $code_params[$key] = esc_js(str_replace(array('{','}',';'), array('','',''), $value));
        }

        // used inside template ea_bootstrap.tpl.php
        $location_id = $code_params['location'];
        $service_id  = $code_params['service'];
        $worker_id   = $code_params['worker'];

        $settings = $this->options->get_options();

        // unset secret
        unset($settings['captcha.secret-key']);

        $settings['check'] = wp_create_nonce('ea-bootstrap-form');

        $is_new_ui = class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui();
        $settings['ea_new_ui'] = $is_new_ui ? '1' : '0';

        $is_fill_enabled = $is_new_ui && !empty($settings['style.calendar_slot_fill']) && ($settings['style.calendar_slot_fill'] === '1' || $settings['style.calendar_slot_fill'] === 'true');

        $settings['width']                  = $code_params['width'];
        $settings['scroll_off']             = $code_params['scroll_off'];
        $settings['layout_cols']            = $code_params['layout_cols'];
        $settings['start_of_week']          = $code_params['start_of_week'];
        $settings['rtl']                    = $code_params['rtl'];
        $settings['default_date']           = $code_params['default_date'];
        $settings['min_date']               = $code_params['min_date'];
        $settings['max_date']               = $code_params['max_date'];
        $settings['show_remaining_slots']   = $code_params['show_remaining_slots'];
        $settings['calendar_slot_fill']     = $is_fill_enabled ? '1' : '0';
        $settings['slot_fill_color']        = !empty($settings['style.slot_fill_color']) ? $settings['style.slot_fill_color'] : '#ef4444';
        $settings['show_week']              = $code_params['show_week'];
        $settings['save_form_content']      = $code_params['save_form_content'];
        $settings['cal_auto_select']        = $code_params['cal_auto_select'];
        $settings['auto_select_slot']       = $code_params['auto_select_slot'];
        $settings['auto_select_option']     = $code_params['auto_select_option'];
        $settings['block_days']             = $code_params['block_days'] !== null ? explode(',', $code_params['block_days']) : null;
        $settings['block_days_tooltip']     = $code_params['block_days_tooltip'];

            // LOCALIZATION
        $settings['trans.please-select-new-date'] = __('Please select another day', 'easy-appointments');
        $settings['trans.personal-informations'] = __('Personal information', 'easy-appointments');
        $settings['trans.field-required'] = __('This field is required.', 'easy-appointments');
        $settings['trans.error-email'] = __('Please enter a valid email address', 'easy-appointments');
        $settings['trans.error-name'] = __('Please enter at least 3 characters.', 'easy-appointments');
        $settings['trans.error-phone'] = __('Please enter at least 3 digits.', 'easy-appointments');
        $settings['trans.fields'] = __('Fields with * are required', 'easy-appointments');
        $settings['trans.email'] = __('Email', 'easy-appointments');
        $settings['trans.name'] = __('Name', 'easy-appointments');
        $settings['trans.phone'] = __('Phone', 'easy-appointments');
        $settings['trans.comment'] = __('Comment', 'easy-appointments');
        $settings['trans.overview-message'] = __('Please check your appointment details below and confirm:', 'easy-appointments');
        $settings['trans.booking-overview'] = __('Booking overview', 'easy-appointments');
        $settings['trans.date-time'] = __('Date & time', 'easy-appointments');
        $settings['trans.submit'] = __('Submit', 'easy-appointments');
        $settings['trans.submit_button_text'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.submit_button_text', __('Submit', 'easy-appointments')));
        $settings['trans.cancel'] = __('Cancel', 'easy-appointments');
        $settings['trans.price'] = __('Price', 'easy-appointments');
        $settings['trans.iagree'] = __('I agree with terms and conditions', 'easy-appointments');
        $settings['trans.field-iagree'] = __('You must agree with terms and conditions', 'easy-appointments');
        $settings['trans.slot-not-selectable'] = __('You can\'t select this time slot!\'', 'easy-appointments');

        $settings['trans.nonce-expired'] = __('Form validation code expired. Please refresh page in order to continue.', 'easy-appointments');
        $settings['trans.internal-error'] = __('Internal error. Please try again later.', 'easy-appointments');
        $settings['trans.ajax-call-not-available'] = __('Unable to make ajax request. Please try again later.', 'easy-appointments');

        // New UI translatable strings
        $settings['trans.book-an-appointment'] = __('Book an appointment', 'easy-appointments');
        $settings['trans.select-date-time'] = __('Select a date & time to continue', 'easy-appointments');
        $settings['trans.book-appointment'] = __('Book appointment', 'easy-appointments');
        $settings['trans.booking-in-progress'] = __('Booking...', 'easy-appointments');
        $settings['trans.booked'] = __('Booked', 'easy-appointments');
        $settings['trans.available-times'] = __('Available times', 'easy-appointments');
        $settings['trans.not-available'] = __('Not Available', 'easy-appointments');
        $settings['trans.not-working'] = __('Not Working', 'easy-appointments');
        $settings['trans.tomorrow-only'] = __('Only tomorrow is available for booking', 'easy-appointments');
        $settings['trans.setup-required-title'] = __('Easy Appointments - Setup Required', 'easy-appointments');
        $settings['trans.setup-required-desc'] = __('Online booking is currently unavailable because active connections or required settings are missing or expired.', 'easy-appointments');
        $settings['trans.connections-expired-title'] = __('Oops! All Connections Have Expired', 'easy-appointments');
        $settings['trans.connections-expired-desc'] = __('Online booking is currently unavailable because connection end dates have passed.', 'easy-appointments');
        $settings['trans.booking-unavailable-title'] = __('Online Booking Unavailable', 'easy-appointments');
        $settings['trans.booking-unavailable-desc'] = __('Online booking is currently unavailable at this time.', 'easy-appointments');
        $settings['trans.define-active'] = __('Define at least one active', 'easy-appointments');
        $settings['trans.and-connection'] = __('and connection', 'easy-appointments');
        $settings['trans.notify-administrator'] = __('Notify Administrator', 'easy-appointments');
        $settings['trans.sending-notification'] = __('Sending Notification...', 'easy-appointments');
        $settings['trans.notification-sent'] = __('Notification Sent! Administrator has been emailed.', 'easy-appointments');
        $settings['trans.error-sending-email'] = __('Error sending email. Please try again.', 'easy-appointments');
        $settings['trans.server-error'] = __('Server error. Please try again later.', 'easy-appointments');
        $settings['trans.end-date-error'] = __('End date cannot be earlier than start date.', 'easy-appointments');
        $settings['trans.weeks'] = __('week(s)', 'easy-appointments');
        $settings['trans.never'] = __('Never', 'easy-appointments');
        $settings['trans.min'] = __('min', 'easy-appointments');
        $settings['trans.select-services'] = __('Select Services', 'easy-appointments');
        $settings['trans.selected'] = __('selected', 'easy-appointments');
        $settings['trans.total-duration'] = __('Total duration', 'easy-appointments');
        $settings['trans.total-price'] = __('Total price', 'easy-appointments');
        $settings['trans.feedback-title'] = __('How was your booking experience?', 'easy-appointments');
        $settings['trans.feedback-subtitle'] = __('We would love your quick rating and feedback.', 'easy-appointments');
        $settings['trans.feedback-comment-placeholder'] = __('Share your thoughts or suggestions (optional)...', 'easy-appointments');
        $settings['trans.feedback-submit'] = __('Submit Feedback', 'easy-appointments');
        $settings['trans.feedback-submitting'] = __('Submitting...', 'easy-appointments');
        $settings['trans.feedback-skip'] = __('No thanks', 'easy-appointments');
        $settings['trans.feedback-rating-required'] = __('Please select a star rating before submitting.', 'easy-appointments');
        $settings['trans.feedback-thank-you'] = __('Thank you for your feedback!', 'easy-appointments');
        $settings['trans.wizard_step_service'] = __('Service', 'easy-appointments');
        $settings['trans.wizard_step_datetime'] = __('Date & Time', 'easy-appointments');
        $settings['trans.wizard_step_details'] = __('Details', 'easy-appointments');
        $settings['trans.wizard_next'] = __('Next', 'easy-appointments');
        $settings['trans.wizard_back'] = __('Back', 'easy-appointments');
        $settings['trans.wizard_step_1_title'] = __('Select Service', 'easy-appointments');
        $settings['trans.wizard_step_2_title'] = __('Select Date & Time', 'easy-appointments');
        $settings['trans.sidebar_step_service'] = __('Select Service', 'easy-appointments');
        $settings['trans.sidebar_step_package'] = __('Select Service', 'easy-appointments');
        $settings['trans.sidebar_step_datetime'] = __('Date & Time', 'easy-appointments');
        $settings['trans.sidebar_step_info'] = __('Your Information', 'easy-appointments');
        $settings['trans.sidebar_collapse'] = __('Collapse menu', 'easy-appointments');
        $settings['trans.sidebar_expand'] = __('Expand menu', 'easy-appointments');
        $settings['trans.step'] = __('Step', 'easy-appointments');
        $settings['trans.of'] = __('of', 'easy-appointments');
        $settings['trans.continue'] = __('Continue', 'easy-appointments');
        $settings['trans.book-again'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.book-again', __('Book New Appointment', 'easy-appointments')));
        $settings['trans.add-to-calendar'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.add-to-calendar', __('Add to Google Calendar', 'easy-appointments')));
        $settings['trans.description'] = easy_ea_helper_polylang_trans($this->options->get_option_value('trans.description', __('Description', 'easy-appointments')));
        $settings['trans.confirmation-title'] = $this->resolve_confirmation_title($settings);
        $this->add_file_upload_translations($settings);

        // datetime format
        $settings['time_format'] = $this->datetime->convert_to_moment_format(get_option('time_format', 'H:i'));
        $settings['date_format'] = $this->datetime->convert_to_moment_format(get_option('date_format', 'F j, Y'));
        $settings['default_datetime_format'] = $this->datetime->convert_to_moment_format($this->datetime->default_format());
        $settings['connection_status'] = $this->get_connection_status();
        $settings['field_order'] = $code_params['order'];

        // CUSTOM CSS
        $customCss = $settings['custom.css'];
        $customCss = wp_strip_all_tags($customCss);
        $customCss = str_replace(array('<?php', '?>', "\t"), array('', '', ''), $customCss);

        unset($settings['custom.css']);

        if ($settings['form.label.above'] === '1') {
            $settings['form_class'] = 'ea-form-v2';
        }

        $rows = $this->models->get_all_rows("ea_meta_fields", array(), array('position' => 'ASC'));

        $rows = apply_filters( 'easy_ea_form_rows', $rows);
        foreach ( $rows as $row ) {
            if ( ! empty( $row->label ) ) {
                $row->label = esc_html( $row->label, 'easy-appointments' );
            }
        }
        $settings['MetaFields'] = $rows;

        $is_new_ui = class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui();
        $settings['ea_new_ui'] = $is_new_ui ? '1' : '0';

        if ($is_new_ui && (!is_array($atts) || !array_key_exists('width', $atts))) {
            $settings['width'] = '800px';
        }

        wp_enqueue_script('underscore');
        wp_enqueue_script('ea-validator');
        
        wp_enqueue_script('ea-bootstrap');
        wp_enqueue_script('ea-front-bootstrap');

        if (empty($settings['css.off'])) {
            wp_enqueue_style('ea-bootstrap');
            wp_enqueue_style('ea-admin-awesome-css');
            if ($is_new_ui) {
                wp_enqueue_style('ea-frontend-bootstrap-new-ui');
            } else {
                wp_enqueue_style('ea-frontend-bootstrap');
            }
        }

        if (!empty($settings['captcha.site-key'])) {
            wp_enqueue_script('ea-google-recaptcha');
        }

        if (!empty($settings['captcha3.site-key'])) {
            wp_enqueue_script('ea-google-recaptcha-v3', "https://www.google.com/recaptcha/api.js?render={$settings['captcha3.site-key']}",array(),EASY_APPOINTMENTS_VERSION,true);
        }        
        
        if (isset($settings['show.customer_search_front']) && $settings['show.customer_search_front'] == 1) {
            wp_enqueue_script('select2-js', EA_PLUGIN_URL . 'js/select2.min.js',array('jquery'),
            EASY_APPOINTMENTS_VERSION,
            true);
            wp_enqueue_style('select2-css', EA_PLUGIN_URL . 'css/select2.min.css',array(),EASY_APPOINTMENTS_VERSION);
        }

        
        


        ob_start();
        $this->output_inline_ea_settings($settings, $customCss);

        // FORM TEMPLATE
        if (isset($settings['rtl']) && $settings['rtl'] == '1') {
            require EA_SRC_DIR . 'templates/ea_bootstrap_rtl.tpl.php';
        } else {
            require EA_SRC_DIR . 'templates/ea_bootstrap.tpl.php';
        }

        // OVERVIEW TEMPLATE
        require $this->utils->get_template_path('booking.overview.tpl.php');

        ?>
        <div class="ea-bootstrap bootstrap"></div><?php

        // load scripts if there are some
        apply_filters('easy_ea_checkout_script', '');

        $content = ob_get_clean();
        // compress output
        if ($this->options->get_option_value('shortcode.compress', '1') === '1') {
            $content = preg_replace('/\s+/', ' ', $content);
        }

        return $content;
    }

    /**
     * Get options for select fields
     *
     * @param $type
     * @param null $location_id
     * @param null $service_id
     * @param null $worker_id
     */
    private function get_options($type, $location_id = null, $service_id = null, $worker_id = null, $placeholder = '-')
    {
        if (!$this->generate_next_option) {
            return;
        }

        $hide_price = $this->options->get_option_value('price.hide', '0');
        $hide_price_service = $this->options->get_option_value('price.hide.service', '0');
        $hide_decimal_in_price_service = $this->options->get_option_value('hide.decimal_in_price', '0');

        $before = $this->options->get_option_value('currency.before', '0');
        $currency = esc_html($this->options->get_option_value('trans.currency', '$'));

//        $rows = $this->models->get_all_rows("ea_$type");
        $rows = $this->models->get_frontend_select_options("ea_$type", $location_id, $service_id, $worker_id);

        // If there is only one result, like one worker in whole system or one location etc
        if (count($rows) == 1) {
            $name = esc_html($rows[0]->name);

            $price_attr = !empty($rows[0]->price) ? " data-price='" . esc_attr($rows[0]->price) ."'" : '';

            if ($type === 'services') {
                $duration = (int) $rows[0]->duration;
                $slot_step = (int) $rows[0]->slot_step;

                echo sprintf(
                    '<option data-duration="%d" data-slot_step="%d" data-description="%s" value="%d" selected="selected"%s>%s</option>',
                    esc_attr( $duration ),
                    esc_attr( $slot_step ),
                    esc_attr( $rows[0]->description ),
                    esc_attr( $rows[0]->id ),
                    wp_kses_post( $price_attr ),
                    esc_html( $name )
                );
            } else {
                echo sprintf(
                    '<option value="%d" selected="selected"%s>%s</option>',
                    esc_attr( $rows[0]->id ),
                    wp_kses_post( $price_attr ),
                    esc_html( $name )
                );

            }
            return;
        }

        // if there is only one preselected option, like personal calendar for one worker
        if ($type === 'services' && $service_id !== null) {
            foreach ($rows as $row) {
                if ($row->id == $service_id) {

                    $duration = (int) $row->duration;
                    $slot_step = (int) $row->slot_step;
                    $name = esc_html($row->name);
                    $price_attr = '';
                    if ( ! empty( $row->price ) ) {
                        $price_attr = sprintf(
                            ' data-price="%s"',
                            esc_attr( $row->price )
                        );
                    }

                    printf(
                        '<option value="%s" 
                            data-duration="%s" 
                            data-slot_step="%s" 
                            data-description="%s"
                            %s>%s</option>',
                        esc_attr($row->id),
                        esc_attr($duration),
                        esc_attr($slot_step),
                        esc_attr($row->description),
                        ! empty( $row->price )
                            ? sprintf( ' data-price="%s"', esc_attr( $row->price ) )
                            : '',
                        esc_html($name)
                    );
                    return;
                }
            }
        }

        if ($type === 'locations' && $location_id !== null) {
            foreach ($rows as $row) {
                if ($row->id == $location_id) {
                    $name = esc_html($row->name);
                    $price_attr = !empty($row->price) ? " data-price='" . esc_attr($row->price) . "'" : '';
                    echo sprintf(
                        '<option value="%d" selected="selected"%s>%s</option>',
                        esc_attr( $row->id ),
                        wp_kses_post( $price_attr ),
                        esc_html( $name )
                    );
                    return;
                }
            }
        }

        if ($type === 'staff' && $worker_id !== null) {
            foreach ($rows as $row) {
                if ($row->id == $worker_id) {
                    $name = esc_html($row->name);
                    $price_attr = !empty($row->price) ? " data-price='" . esc_attr($row->price) . "'" : '';
                    echo sprintf(
                        '<option value="%d" selected="selected"%s>%s</option>',
                        esc_attr( $row->id ),
                        wp_kses_post( $price_attr ),
                        esc_html( $name )
                    );
                    return;
                }
            }
        }

        // option
        $default_value = esc_html($placeholder);
        if ($default_value == '-') {
            if ($type === 'services') {
                $default_value = easy_ea_helper_polylang_trans($this->options->get_option_value("trans.service_option"));                
            }
            if ($type === 'locations') {
                $default_value = easy_ea_helper_polylang_trans($this->options->get_option_value("trans.location_option"));
            }
            if ($type === 'staff') {
                $default_value = easy_ea_helper_polylang_trans($this->options->get_option_value("trans.worker_option"));
            }
        }

        $has_placeholder = (trim((string)$default_value) !== '' && $default_value !== '-');

        if ($has_placeholder) {
            printf(
                '<option value="" selected="selected">%s</option>',
                esc_html( $default_value )
            );
        }

        foreach ($rows as $index => $row) {
            $name = esc_html($row->name);
            $is_selected = (!$has_placeholder && $index === 0);

            // only in case of services
            if ($type === 'services') {
                $duration = (int)$row->duration;
                $slot_step = (int)$row->slot_step;
                $price_attr = !empty($row->price) ? " data-price='" . esc_attr($row->price) . "'" : '';
                $price = esc_html($row->price);
                if ($hide_decimal_in_price_service == '1') {
                    $price = number_format((float)$price, 0, '', '');
                }
            }

            // case when we are hiding price
            if ($hide_price == '1') {
                // for all other types
                if ( $type !== 'services' ) {

                    printf(
                        '<option value="%s"%s>%s</option>',
                        esc_attr( $row->id ),
                        selected( $is_selected, true, false ),
                        esc_html( $name )
                    );

                } else {

                    // for service
                    printf(
                        '<option value="%s" data-duration="%s" data-slot_step="%s" data-description="%s"%s>%s</option>',
                        esc_attr( $row->id ),
                        esc_attr( $duration ),
                        esc_attr( $slot_step ),
                        esc_attr($row->description),
                        selected( $is_selected, true, false ),
                        esc_html( $name )
                    );

                }


            } else if ($type === 'services') {
                $price = ($before == '1') ? $currency . $price : $price . $currency;
                $name_price = $name . ' ' . $price;

                // maybe we want to hide price in service option
                if ($hide_price_service) {
                    $name_price = $name;
                }

                printf(
                    '<option value="%s" 
                        data-duration="%s" 
                        data-slot_step="%s" 
                        data-description="%s"
                        %s%s>%s</option>',
                    esc_attr($row->id),
                    esc_attr($duration),
                    esc_attr($slot_step),
                    esc_attr($row->description),
                    !empty($row->price) ? " data-price='" . esc_attr($row->price) . "'" : '',
                    selected( $is_selected, true, false ),
                    esc_html($name_price)
                );

            } else {

                printf(
                    '<option value="%s"%s>%s</option>',
                    esc_attr( $row->id ),
                    selected( $is_selected, true, false ),
                    esc_html( $name )
                );

            }
        }
    }

    /**
     * Determine connection status for frontend warning messages
     * @return string 'none'|'expired'|'ok'
     */
    public function get_connection_status()
    {
        global $wpdb;
        $conn_table  = esc_sql($wpdb->prefix . 'ea_connections');
        $curr_date   = current_time('Y-m-d');
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $total_conns = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$conn_table}");
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $active_conns = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$conn_table} WHERE is_working=1 AND (day_to IS NULL OR CAST(day_to AS CHAR) = '' OR CAST(day_to AS CHAR) = '0000-00-00' OR day_to >= %s)",
                $curr_date
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        if ($total_conns === 0) {
            return 'none';
        } elseif ($active_conns === 0) {
            return 'expired';
        }
        return 'ok';
    }

    /**
     * Resolve the thank-you screen confirmation title from saved settings or translation fallback.
     *
     * @param array $settings
     * @return string
     */
    private function resolve_confirmation_title($settings)
    {
        $title = !empty($settings['trans.confirmation-title']) ? $settings['trans.confirmation-title'] : '';
        if ($title === '' && !empty($settings['heading'])) {
            $title = $settings['heading'];
        }
        if ($title === '' || $title === 'Thank You for Booking!') {
            return __('Thank You for Booking!', 'easy-appointments');
        }
        return function_exists('pll__') ? pll__($title) : $title;
    }
}

function easy_ea_helper_polylang_trans($string) {   

    if ( function_exists( 'pll__' ) ) {
        $string = esc_html( pll__( $string ) );
    } else {
        $string = esc_html( $string );
    }
    return $string;
}
