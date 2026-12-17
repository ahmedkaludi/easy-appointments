<?php

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Event handler for EMAIL notifications and actions
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
class EAMail
{
    // PHP 5.2
    // const CREATED_AT = 'created';
    /**
     * @var EADBModels
     */
    protected $models;

    /**
     * @var EALogic
     */
    protected $logic;

    /**
     * @var wpdb
     */
    protected $wpdb;

    /**
     * @var EAOptions
     */
    protected $options;

    /**
     * @var DateTimeZone
     */
    protected $time_zone;

    /**
     * @var EAUtils
     */
    protected $utils;

    /**
     * EAMail constructor.
     * @param wpdb $wpdb
     * @param EADBModels $models
     * @param EALogic $logic
     * @param EAOptions $options
     * @param EAUtils $utils
     */
    function __construct($wpdb, $models, $logic, $options, $utils)
    {
        $this->wpdb = $wpdb;
        $this->models = $models;
        $this->logic = $logic;
        $this->options = $options;
        $this->utils = $utils;
    }

    /**
     *
     */
    public function init()
    {
        // email notification
        add_action('easy_ea_user_email_notification', array($this, 'send_user_email_notification_action'), 10, 1);
        add_action('easy_ea_repeat_appointment_mail_notification', array($this, 'send_repeat_appointment_mail_notification'), 10, 2);
        add_action('easy_ea_admin_email_notification', array($this, 'send_admin_email_notification_action'), 10, 2);

        // we want to check if it is link from EA mail
        add_action('wp', array($this, 'parse_mail_link'));

        // we need to pars
        add_filter('ea_format_notification_params', array($this, 'format_data'), 100, 2);

        // wrap email template into html
        add_filter('easy_ea_admin_mail_template', array($this, 'wrap_email_with_html_tags'), 10, 1);
        add_filter('easy_ea_customer_mail_template', array($this, 'wrap_email_with_html_tags'), 10, 1);

        $this->time_zone = $this->get_wp_timezone();
    }


    /**
     * @param $template
     * @return mixed
     */
    public function wrap_email_with_html_tags($template)
    {

        if (strlen($template) < 1) {
            return $template;
        }

        if (strpos($template, '<html') !== false) {
            return $template;
        }

        $local = substr(get_locale(), 0, 2);

        $new_template = '<!DOCTYPE HTML><html lang="' . $local . '"><head><meta http-equiv="Content-Type" content="text/html;charset=UTF-8"></head><body>' . $template . '</body></html>';

        return $new_template;

    }

    /**
     * FILTER: ea_format_notification_params
     * ORDER: 100
     *
     * Add additional data for template :
     * 1. URL for Confirm ACTION - "#link_confirm#"
     * 2. URL for Cancel ACTION  - "#link_cancel#"
     *
     * @param array $params
     * @param array $appointment
     * @return array
     */
    public function format_data($params, $appointment)
    {
        $token_confirm = $this->generate_token($appointment, 'confirm');
        $token_cancel  = $this->generate_token($appointment, 'cancel');

        $link_confirm = $this->generate_link($appointment['id'], $token_confirm, 'confirm');
        $link_cancel  = $this->generate_link($appointment['id'], $token_cancel, 'cancel');

        $params['#link_confirm#'] = $link_confirm;
        $params['#link_cancel#'] = $link_cancel;

        $params['#url_cancel#'] = $this->generate_url($appointment, 'cancel');
        $params['#url_confirm#'] = $this->generate_url($appointment, 'confirm');

        return $params;
    }

    /**
     * Main action for parsing email link - cancel or confirm appointment
     */
    public function parse_mail_link()
    {
        // do nothing if those values are not set
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (empty($_GET['_ea-action']) || empty($_GET['_ea-app']) || empty($_GET['_ea-t'])) {
            return;
        }

        // simple user agent check
        if ($this->is_bot()) {
            wp_safe_redirect(get_home_url());
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = sanitize_text_field(wp_unslash($_GET['_ea-action']));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $provided_token = sanitize_text_field(wp_unslash($_GET['_ea-t']));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $app_id = absint($_GET['_ea-app']);

        if (empty($action) || empty($app_id) || empty($provided_token)) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $raw_return_url  = isset($_GET['_ea-return']) ? esc_url_raw(wp_unslash($_GET['_ea-return'])) : '';
        $safe_return_url = !empty($raw_return_url) ? wp_validate_redirect($raw_return_url, '') : '';
        $safe_return_url = !empty($safe_return_url) ? str_replace(array("\r", "\n"), '', $safe_return_url) : '';
        $fallback_url    = !empty($safe_return_url) ? $safe_return_url : get_home_url();

        // Rate limiting for token validation attempts
        $client_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : 'unknown';
        $rate_key  = 'ea_mail_link_fail_' . md5($client_ip . '_' . $app_id);
        $attempts  = (int) get_transient($rate_key);
        if ($attempts >= 5) {
            header('Refresh:3; url=' . $fallback_url);
            wp_die(esc_html__('Too many invalid attempts. Please try again later.', 'easy-appointments'), 429);
        }

        $data = $this->models->get_appintment_by_id($app_id);

        if (empty($data)) {
            header('Refresh:3; url=' . $fallback_url);
            wp_die(esc_html__('No appointment.', 'easy-appointments'));
        }

        // constant-time token comparison
        if (!$this->validate_token($data, $action, $provided_token)) {
            set_transient($rate_key, $attempts + 1, 15 * MINUTE_IN_SECONDS);
            header('Refresh:3; url=' . $fallback_url);
            wp_die(esc_html__('Invalid token.', 'easy-appointments'), 403);
        }

        delete_transient($rate_key);

        // check maybe it is a two step process
        $is_two_step = $this->options->get_option_value('mail.action.two_step');
        if (!empty($is_two_step)) {
            $request_method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
            $is_post        = ('POST' === strtoupper($request_method));
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $post_confirmed = isset($_POST['confirmed']) ? sanitize_text_field(wp_unslash($_POST['confirmed'])) : '';
            $is_confirmed   = $is_post && ('true' === $post_confirmed);

            // For cancellation, require confirmation checkbox to prevent automated headless browser scanners (e.g. Defender Safe Links) from auto-canceling
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $has_checkbox_flag = isset($_POST['has_confirm_checkbox']);
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $confirm_checkbox  = isset($_POST['confirm_checkbox']) ? sanitize_text_field(wp_unslash($_POST['confirm_checkbox'])) : '';
            $is_checkbox_valid = ('yes' === $confirm_checkbox);
            $is_valid_cancel   = $is_confirmed && (!$has_checkbox_flag || $is_checkbox_valid);
            $is_valid_action   = ('cancel' === $action) ? $is_valid_cancel : $is_confirmed;

            if (!$is_valid_action) {
                $this->link_action_additional_step($action, $data);
            }
        }

        $table = 'ea_appointments';
        $app_fields = array('id', 'location', 'service', 'worker', 'date', 'start', 'end', 'status', 'user', 'price');
        $app_data = array();

        foreach ($app_fields as $value) {
            if (array_key_exists($value, $data)) {
                $app_data[$value] = $data[$value];
            }
        }

        // confirm appointment
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($_GET['_ea-action'] == 'confirm') {

            $appointment_dt = new DateTime($app_data['date'] . ' ' . $app_data['start']);
            $current_dt     = new DateTime(current_time('Y-m-d H:i'));

            if ($appointment_dt < $current_dt) {
                header('Refresh:3; url=' . $fallback_url);
                wp_die(esc_html__('Appointment can’t be confirmed because it is in the past.', 'easy-appointments'));
            }

            if ($data['status'] === 'confirm') {
                header('Refresh:3; url=' . $fallback_url);
                wp_die(esc_html__('Appointment is already confirmed!', 'easy-appointments'));
            }

            // allow status change in case of pending and in some cases if reservation is in case
            // allow status change if status is reservation in case it is default state
            $default_status = $this->options->get_option_value('default.status');
            if ($data['status'] !== 'pending' && $default_status !== 'reservation' && $data['status'] !== 'reservation') {
                header('Refresh:3; url=' . $fallback_url);
                wp_die(esc_html__('Appointment already confirmed!', 'easy-appointments'));
            }

            $app_data['status'] = 'confirmed';
            $response = $this->models->replace($table, $app_data, true);

            // trigger new appointment
            do_action('easy_ea_new_app', $app_data['id'], $app_data);

            // for user
            do_action('easy_ea_user_email_notification', $app_data['id']);

            // for admin
            do_action('easy_ea_admin_email_notification', $app_data['id']);

            $url = !empty($safe_return_url) ? $safe_return_url : apply_filters( 'easy_ea_confirmed_redirect_url', get_home_url());

            header('Refresh:3; url=' . $url);
            wp_die(esc_html__('Appointment has been confirmed.', 'easy-appointments'));
        }

        // cancel appointment
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($_GET['_ea-action'] == 'cancel') {
            $app_data['status'] = 'canceled';

            if ($data['status'] === 'canceled') {
                if (!empty($safe_return_url)) {
                    header('Refresh:3; url=' . $safe_return_url);
                }
                wp_die(esc_html__('Appointment is already cancelled!', 'easy-appointments'));
            }

            // only pending and confirmed appointments can be canceled
            if ($data['status'] != 'pending' && $data['status'] != 'confirmed') {
                if (!empty($safe_return_url)) {
                    header('Refresh:3; url=' . $safe_return_url);
                }
                wp_die(esc_html__('Appointment can\'t be cancelled!', 'easy-appointments'));
            }

            $cancel_time = $this->get_appointment_cancel_time($app_data);
            $cancel_minutes = $this->parse_cancel_time_to_minutes($cancel_time);

            if ($cancel_minutes > 0) {
                // Convert appointment datetime
                $appointment_dt = new DateTime($app_data['date'] . ' ' . $app_data['start']);
                $current_dt     = new DateTime(current_time('Y-m-d H:i'));

                // Calculate difference in minutes
                $diff_seconds = $appointment_dt->getTimestamp() - $current_dt->getTimestamp();
                $diff_minutes = floor($diff_seconds / 60);

                if ($diff_minutes < $cancel_minutes) {
                    $url = !empty($safe_return_url) ? $safe_return_url : apply_filters('easy_ea_cant_be_canceled_redirect_url', get_home_url());
                    header('Refresh:3; url=' . $url);
                    wp_die(
                        esc_html__('Cancellation is not allowed within the specified time before the appointment.', 'easy-appointments')
                    );
                }
            }

            if (new DateTime(current_time('Y-m-d H:i')) > new DateTime($app_data['date'] . ' ' . $app_data['start'])) {
                $url = !empty($safe_return_url) ? $safe_return_url : apply_filters( 'easy_ea_cant_be_canceled_redirect_url', get_home_url());

                header('Refresh:3; url=' . $url);
                wp_die(esc_html__('Appointment can\'t be cancelled', 'easy-appointments'));
            }

            $response = $this->models->replace($table, $app_data, true);

            // for user
            do_action('easy_ea_user_email_notification', $app_data['id']);

            // for admin
            do_action('easy_ea_admin_email_notification', $app_data['id']);

            if (!empty($safe_return_url)) {
                $url = $safe_return_url;
            } else {
                $url = apply_filters( 'easy_ea_cancel_redirect_url', get_home_url());

                // Parse redirect options
                $redirect_mapping = json_decode($this->options->get_option_value('advance_cancel.redirect'));

                if (is_array($redirect_mapping)) {
                    $service_id = $app_data['service'];
                    foreach ($redirect_mapping as $item) {
                        if ($item->service == $service_id) {
                            $url = $item->url;
                            break;
                        }
                    }
                }
            }

            header('Refresh:3; url=' . $url);
            wp_die(esc_html__('Appointment has been cancelled', 'easy-appointments'));
        }
    }

    /**
     * @param $action
     */
    private function link_action_additional_step($action, $data)
    {
        $is_two_step = $this->options->get_option_value('mail.action.two_step');

        if (empty($is_two_step)) {
            return;
        }

        $title = __('Appointment link action', 'easy-appointments');

        switch ($action) {
            case 'confirm':
                $template_path = $this->utils->get_template_path('mail.confirm.tpl.php');
                break;
            case 'cancel':
                $template_path = $this->utils->get_template_path('mail.cancel.tpl.php');
                break;
            default:
                return;
        }

        // parse template
        ob_start();
        require $template_path;
        $content = ob_get_clean();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        wp_die($content, $title);
    }

    public function get_default_admin_template()
    {
        $template_path = $this->utils->get_template_path('mail.notification.tpl.convert.php');
        $meta_fields = $this->models->get_all_rows('ea_meta_fields');

        // render template
        ob_start();
        require $template_path;
        return ob_get_clean();
    }

    /**
     *
     * @param  int $app_id Application id
     */
    /**
     * Check if status notification is explicitly enabled (handles '1', 1, true, 'true').
     *
     * @param string $key Option key
     * @return bool
     */
    private function is_status_notification_enabled($key)
    {
        $val = $this->options->get_option_value($key, '0');
        return ($val === '1' || $val === 1 || $val === true || $val === 'true');
    }

    public function get_user_email_notification_active(){
        $enable_options = [];        
        if ($this->is_status_notification_enabled('send.user.pending_email')) {
           $enable_options[] = 'pending';
        }
        if ($this->is_status_notification_enabled('send.user.reservation_email')) {
           $enable_options[] = 'reservation';
        }
        if ($this->is_status_notification_enabled('send.user.cancelled_email')) {
           $enable_options[] = 'canceled';
           $enable_options[] = 'cancelled';
        }
        if ($this->is_status_notification_enabled('send.user.confirmed_email')) {
           $enable_options[] = 'confirmed';
        }
        if ($this->is_status_notification_enabled('send.user.abandoned_email')) {
           $enable_options[] = 'abandoned';
        }
        return $enable_options;
    }
    public function get_worker_email_notification_active(){
        $enable_options = [];        
        if ($this->is_status_notification_enabled('send.worker.pending_email')) {
           $enable_options[] = 'pending';
        }
        if ($this->is_status_notification_enabled('send.worker.reservation_email')) {
           $enable_options[] = 'reservation';
        }
        if ($this->is_status_notification_enabled('send.worker.cancelled_email')) {
           $enable_options[] = 'canceled';
           $enable_options[] = 'cancelled';
        }
        if ($this->is_status_notification_enabled('send.worker.confirmed_email')) {
           $enable_options[] = 'confirmed';
        }
        if ($this->is_status_notification_enabled('send.worker.abandoned_email')) {
           $enable_options[] = 'abandoned';
        }
        return $enable_options;
    }
    public function send_user_email_notification_action($app_id)
    {
        $send_user_mail = $this->options->get_option_value('send.user.email', false);

        if (!empty($send_user_mail)) {
            $table_name = 'ea_appointments';
            $app = $this->models->get_row($table_name, $app_id);
            $enable_actions = $this->get_user_email_notification_active();
            // $this->send_status_change_mail($app_id);
            if (!empty($enable_actions)) {
                if (in_array($app->status, $enable_actions)) {
                    $this->send_status_change_mail($app_id);
                }
            }else{
                $default_status = $this->options->get_option_value('default.status');
                if ($app->status == $default_status) {
                    $this->send_status_change_mail($app_id);
                }
            }
        }
    }
    /**
     *
     * @param  int $app_id Application id
     */
    public function send_repeat_appointment_mail_notification($app_id,$appointments)
    {
        $send_user_mail = $this->options->get_option_value('send.user.email', false);

        if (!empty($send_user_mail)) {
            $this->send_status_change_repeat_mail($app_id,$appointments);
        }
    }

    /**
     *
     * @param  int $app_id Application id
     * @param bool $worker_only
     */
    public function send_admin_email_notification_action($app_id, $worker_only = false)
    {
        $table_name = 'ea_appointments';
        $app = $this->models->get_row($table_name, $app_id);
        if (!$app) {
            return;
        }

        $this->send_notification(array('id' => $app_id), $worker_only);
    }

    /**
     * Token for link
     *
     * @param array $data
     * @param string $action Action type, options ["confirm", "cancel"]
     * @return string Token
     */
    public function generate_token($data, $action)
    {
        $app_id = isset($data['id']) ? (int)$data['id'] : 0;
        $token_secret = '';

        if (!empty($data['token'])) {
            $token_secret = $data['token'];
        } else if ($app_id > 0) {
            $row = $this->models->get_row('ea_appointments', $app_id, ARRAY_A);
            if (!empty($row['token'])) {
                $token_secret = $row['token'];
            } else {
                $new_token = wp_generate_password(32, false);
                $this->wpdb->update(
                    $this->wpdb->prefix . 'ea_appointments',
                    array('token' => $new_token),
                    array('id' => $app_id),
                    array('%s'),
                    array('%d')
                );
                $token_secret = $new_token;
            }
        }

        if (empty($token_secret)) {
            $created = isset($data['created']) ? $data['created'] : '';
            $token_secret = $app_id . '|' . $created;
        }

        $salt = function_exists('wp_salt') ? wp_salt('auth') : 'ea_default_auth_salt';

        return hash_hmac('sha256', $action . '|' . $app_id . '|' . $token_secret, $salt);
    }

    /**
     * Check whether legacy MD5 token validation is allowed for an appointment.
     *
     * Legacy validation is strictly confined to appointments created before the HMAC
     * token mechanism was introduced, preventing authorization bypass on newly created appointments.
     *
     * @param array  $data   Appointment data
     * @param string $action Action type ("confirm" or "cancel")
     * @return bool True if appointment is eligible for legacy token fallback
     */
    public function is_legacy_token_allowed($data, $action = '')
    {
        if (empty($data) || !is_array($data)) {
            return false;
        }

        if (empty($data['created']) || !is_string($data['created'])) {
            return false;
        }

        $app_created_time = strtotime($data['created']);
        if ($app_created_time === false || $app_created_time <= 0) {
            return false;
        }

        // Retrieve cutoff timestamp from wp_options
        $cutoff = get_option('easy_ea_token_migration_cutoff', '');

        // Allow developers to override cutoff via filter
        $cutoff = apply_filters('easy_ea_legacy_token_cutoff', $cutoff, $data, $action);

        $allowed = false;

        if (!empty($cutoff)) {
            $cutoff_time = is_numeric($cutoff) ? (int)$cutoff : strtotime($cutoff);
            if ($cutoff_time && $cutoff_time > 0) {
                $allowed = ($app_created_time <= $cutoff_time);
            }
        } else {
            // Fallback if no cutoff has been explicitly set or initialized:
            // Freeze migration boundary by saving the current time.
            $current_cutoff = current_time('mysql', 1);
            add_option('easy_ea_token_migration_cutoff', $current_cutoff);
            $cutoff_time = strtotime($current_cutoff);
            $allowed = ($app_created_time <= $cutoff_time);
        }

        return (bool) apply_filters('easy_ea_allow_legacy_token', $allowed, $data, $action);
    }

    /**
     * Validate action token with backward compatibility for legacy MD5 tokens (<= 4.0.2.1).
     *
     * @param array  $data Appointment data
     * @param string $action Action type ("confirm" or "cancel")
     * @param string $provided_token Token provided in the URL query parameter
     * @return bool True if token matches current HMAC or legacy MD5 format
     */
    public function validate_token($data, $action, $provided_token)
    {
        if (empty($provided_token) || !is_string($provided_token) || !is_string($action)) {
            return false;
        }

        $token_length = strlen($provided_token);

        // 1. Current HMAC token validation (64-character SHA-256 HMAC)
        if ($token_length === 64 && ctype_xdigit($provided_token)) {
            $expected_token = $this->generate_token($data, $action);
            if (is_string($expected_token) && hash_equals(strtolower($expected_token), strtolower($provided_token))) {
                return true;
            }
            return false;
        }

        // 2. Backward-compatible fallback for links issued in EA <= 4.0.2.1 (strictly 32-char MD5 format)
        // Strictly restricted to appointments created before the HMAC migration cutoff.
        if ($token_length === 32 && ctype_xdigit($provided_token)) {
            if ($this->is_legacy_token_allowed($data, $action)) {
                $legacy_salt  = 'CStK4zYJSuQPnjbJ1npM';
                $legacy_token = md5($legacy_salt . $data['created'] . $action);
                if (hash_equals($legacy_token, strtolower($provided_token))) {
                    // Upgrade appointment token in database if not already populated
                    $app_id = isset($data['id']) ? (int)$data['id'] : 0;
                    if ($app_id > 0 && empty($data['token']) && isset($this->wpdb) && isset($this->models)) {
                        $row = $this->models->get_row('ea_appointments', $app_id, ARRAY_A);
                        if (empty($row['token'])) {
                            $new_token = wp_generate_password(32, false);
                            $this->wpdb->update(
                                $this->wpdb->prefix . 'ea_appointments',
                                array('token' => $new_token),
                                array('id' => $app_id),
                                array('%s'),
                                array('%d')
                            );
                        }
                    }
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Parse cancel_time string into minutes.
     * Supports "HH:mm" (e.g. "02:00" -> 120, "01:30" -> 90),
     * decimal hours ("1.5" -> 90), or plain integer hours ("2" -> 120).
     *
     * @param string|int|null $cancel_time
     * @return int Minutes
     */
    public function parse_cancel_time_to_minutes($cancel_time)
    {
        if ($cancel_time === null || $cancel_time === '') {
            return 0;
        }

        $cancel_time = trim((string)$cancel_time);

        if ($cancel_time === '0' || $cancel_time === '00:00' || $cancel_time === '00:00:00') {
            return 0;
        }

        if (strpos($cancel_time, ':') !== false) {
            $parts = explode(':', $cancel_time);
            $hours = isset($parts[0]) ? intval($parts[0]) : 0;
            $mins  = isset($parts[1]) ? intval($parts[1]) : 0;
            return ($hours * 60) + $mins;
        }

        if (is_numeric($cancel_time)) {
            return (int) round(floatval($cancel_time) * 60);
        }

        return intval($cancel_time) * 60;
    }

    /**
     * Get cancellation deadline (cancel_time) for a given appointment.
     * Checks matching connection for connection-specific cancel_time first.
     * If the connection has a cancel_time defined (non-empty string / non-null), uses it.
     * Otherwise, falls back to the global cancel_time option.
     *
     * @param array $app_data
     * @return string
     */
    public function get_appointment_cancel_time($app_data)
    {
        global $wpdb;

        if (!empty($app_data['location']) && !empty($app_data['service']) && !empty($app_data['worker'])) {
            $location = absint($app_data['location']);
            $service  = absint($app_data['service']);
            $worker   = absint($app_data['worker']);
            $date     = !empty($app_data['date']) ? $app_data['date'] : '';
            $start    = !empty($app_data['start']) ? $app_data['start'] : '';

            $conn = null;

            if (!empty($date)) {
                $day_of_week = gmdate('l', strtotime($date));

                if (!empty($start)) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $conn = $wpdb->get_row($wpdb->prepare(
                        "SELECT cancel_time FROM {$wpdb->prefix}ea_connections
                         WHERE location = %d AND service = %d AND worker = %d
                           AND day_of_week LIKE %s
                           AND (day_from IS NULL OR day_from <= %s)
                           AND (day_to IS NULL OR day_to >= %s)
                           AND (time_from IS NULL OR time_from <= %s)
                           AND (time_to IS NULL OR time_to >= %s)
                         ORDER BY id DESC LIMIT 1",
                        $location, $service, $worker, "%{$day_of_week}%", $date, $date, $start, $start
                    ));
                }

                if (!$conn) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $conn = $wpdb->get_row($wpdb->prepare(
                        "SELECT cancel_time FROM {$wpdb->prefix}ea_connections
                         WHERE location = %d AND service = %d AND worker = %d
                           AND day_of_week LIKE %s
                           AND (day_from IS NULL OR day_from <= %s)
                           AND (day_to IS NULL OR day_to >= %s)
                         ORDER BY id DESC LIMIT 1",
                        $location, $service, $worker, "%{$day_of_week}%", $date, $date
                    ));
                }
            }

            if (!$conn) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $conn = $wpdb->get_row($wpdb->prepare(
                    "SELECT cancel_time FROM {$wpdb->prefix}ea_connections
                     WHERE location = %d AND service = %d AND worker = %d
                     ORDER BY id DESC LIMIT 1",
                    $location, $service, $worker
                ));
            }

            if ($conn && isset($conn->cancel_time) && $conn->cancel_time !== null && trim((string)$conn->cancel_time) !== '') {
                return trim((string)$conn->cancel_time);
            }
        }

        return $this->options->get_option_value('cancel_time');
    }

    /**
     * Generate link for cancel or confirm for email or calendar popup
     * @param int    $id
     * @param string $token
     * @param string $action
     * @param array  $extra_args Optional extra query parameters.
     * @return string
     */
    public function generate_link($id, $token, $action = 'cancel', $extra_args = array())
    {
        $params = array(
            '_ea-action' => $action,
            '_ea-app'    => $id,
            '_ea-t'      => $token
        );

        if (!empty($extra_args) && is_array($extra_args)) {
            $params = array_merge($params, $extra_args);
        }

        $home_url = get_home_url();
        $sep      = (strpos($home_url, '?') !== false) ? '&' : '?';

        return $home_url . $sep . http_build_query($params);
    }

    /**
     * Generate just URL for link
     *
     * @param array  $data
     * @param string $action
     * @param array  $extra_args Optional extra query parameters.
     * @return string
     */
    public function generate_url($data, $action, $extra_args = array())
    {
        $token = $this->generate_token($data, $action);

        return $this->generate_link($data['id'], $token, $action, $extra_args);
    }

    /**
     * Wrap url with <a> element
     *
     * @param array  $data
     * @param string $action
     * @param string $link_text
     * @param string $target     Link target attribute ('_blank', '_self', or '' to omit).
     * @param array  $extra_args Optional extra query parameters.
     * @return string HTML a element as string
     */
    public function generate_link_element($data, $action, $link_text = '', $target = '_blank', $extra_args = array())
    {
        $token = $this->generate_token($data, $action);
        $link  = $this->generate_link($data['id'], $token, $action, $extra_args);

        if ($link_text === '') {
            $link_text = ucfirst($action) . ' Appointment';
        }

        $target_attr = ($target !== '') ? " target='" . esc_attr($target) . "'" : '';

        return "<a href='" . esc_url($link) . "'" . $target_attr . ">" . esc_html($link_text) . "</a>";
    }

    /**
     * Send email notification for admin users
     *
     * @param $input_data
     * @param bool $worker_only
     */
    public function send_notification($input_data, $worker_only = false)
    {
        $emails = array();

        // get admin emails
        if (!$worker_only) {
            $pendingEmails = $this->options->get_option_value('pending.email', '');

            if (!empty($pendingEmails)) {
                $admin_emails = array_map('trim', explode(',', $pendingEmails));
                foreach ($admin_emails as $admin_email) {
                    if (is_email($admin_email)) {
                        $emails[] = $admin_email;
                    }
                }
            }
        }

        $app_id = isset($input_data['id']) ? (int)$input_data['id'] : 0;
        if (empty($app_id)) {
            return;
        }

        $raw_data = $this->models->get_appintment_by_id($app_id);
        if (empty($raw_data)) {
            return;
        }

        // If part of a multi-service sequential booking group (ms_*), aggregate service names, end time, and total price
        $multi_service_rows = $this->get_multi_service_group_appointments($app_id);
        if (count($multi_service_rows) > 1) {
            $svc_names = array();
            $total_price = 0.0;
            foreach ($multi_service_rows as $ms_row) {
                $svc_obj = $this->models->get_row('ea_services', $ms_row['service']);
                if ($svc_obj && !empty($svc_obj->name)) {
                    $svc_names[] = $svc_obj->name . ' (' . substr($ms_row['start'], 0, 5) . ' - ' . substr($ms_row['end'], 0, 5) . ')';
                }
                $total_price += floatval($ms_row['price']);
            }
            if (!empty($svc_names)) {
                $raw_data['service_name'] = implode(', ', $svc_names);
            }
            $last_ms = end($multi_service_rows);
            if (!empty($last_ms['end'])) {
                $raw_data['end'] = $last_ms['end'];
            }
            $raw_data['price'] = number_format($total_price, 2, '.', '');
        }

        $raw_data = $this->escape_data($raw_data);

        // worker email
        if ($this->options->get_option_value('send.worker.email', '0') == '1') {
            $worker_actions = $this->get_worker_email_notification_active();
            $should_send_worker = false;
            if (!empty($worker_actions)) {
                if (isset($raw_data['status']) && in_array($raw_data['status'], $worker_actions, true)) {
                    $should_send_worker = true;
                }
            } else {
                $default_status = $this->options->get_option_value('default.status', 'pending');
                if (isset($raw_data['status']) && $raw_data['status'] === $default_status) {
                    $should_send_worker = true;
                }
            }

            if ($should_send_worker && !empty($raw_data['worker_email'])) {
                $worker_email = trim($raw_data['worker_email']);
                if (is_email($worker_email)) {
                    $emails[] = $worker_email;
                }
            }
        }

        $emails = array_unique($emails);

        if (empty($emails)) {
            return;
        }

        $meta = $this->models->get_all_rows('ea_meta_fields', array(), array('position' => 'ASC'));

        $params = array();

        $time_format = get_option('time_format', 'H:i');
        $date_format = get_option('date_format', 'F j, Y');
        if (empty($time_format)) {
            $time_format = 'H:i';
        }

        // vars for template
        $data = array();

        foreach ($raw_data as $key => $value) {
            if ($key == 'start' || $key == 'end') {
                $start_date = $raw_data['date'] . ' ' . $raw_data[$key];
                $temp_date = DateTime::createFromFormat('Y-m-d H:i:s', $start_date, $this->get_wp_timezone());
                if ($temp_date === false) {
                    $temp_date = DateTime::createFromFormat('Y-m-d H:i', $start_date, $this->get_wp_timezone());
                }
                if ($temp_date !== false) {
                    $value = $temp_date->format($time_format);
                }
            }

            if ($key == 'date') {
                $value = date_i18n($date_format, strtotime("$value {$raw_data['start']}"));
            }

            if ($key == 'created' && !empty($value)) {
                $value = get_date_from_gmt($value, $date_format . ' ' . $time_format);
            }

            // translate status
            if ($key == 'status') {
                $value = $this->logic->get_status_translation($value);
            }

            $params["#$key#"] = $value;
            if (strpos($key, '-') !== false) {
                $params['#' . str_replace('-', '_', $key) . '#'] = $value;
            } elseif (strpos($key, '_') !== false) {
                $params['#' . str_replace('_', '-', $key) . '#'] = $value;
            }
            $data[$key] = $value;
        }

        // create links for cancel and confirm email
        $links = array();

        if (isset($raw_data['status']) && $raw_data['status'] === 'abandoned') {
            $links['#link_cancel#'] = '';
            $links['#link_confirm#'] = '';
            $links['#url_cancel#'] = '';
            $links['#url_confirm#'] = '';
        } else {
            $links['#link_cancel#'] = $this->generate_link_element($raw_data, 'cancel', __('Cancel appointment', 'easy-appointments'));
            $links['#link_confirm#'] = $this->generate_link_element($raw_data, 'confirm', __('Confirm appointment', 'easy-appointments'));

            $links['#url_cancel#'] = $this->generate_url($raw_data, 'cancel');
            $links['#url_confirm#'] = $this->generate_url($raw_data, 'confirm');
        }

        $subject_template = $this->options->get_option_value('pending.subject.email', 'Notification : #id#');
        $enable_status_subjects = $this->options->get_option_value('enable_status_subjects', '0');
        if ($enable_status_subjects == '1') {
            if ($raw_data['status'] == 'pending') {
                $subject_template = $this->options->get_option_value('pending_subject_admin', $subject_template);
            } elseif ($raw_data['status'] == 'confirmed') {
                $subject_template = $this->options->get_option_value('confirmed_subject_admin', $subject_template);
            } elseif ($raw_data['status'] == 'canceled') {
                $subject_template = $this->options->get_option_value('cancelled_subject_admin', $subject_template);
            } elseif ($raw_data['status'] == 'reservation') {
                $subject_template = $this->options->get_option_value('reservation_subject_admin', $subject_template);
            } elseif ($raw_data['status'] == 'abandoned') {
                $subject_template = $this->options->get_option_value('abandoned_subject_admin', $subject_template);
            }
        }
        $send_from = $this->options->get_option_value('send.from.email', '');
        $admin_reply_to_address = $this->options->get_option_value('admin_reply_to_address', '');

        $subject = str_replace(array_keys($params), array_values($params), $subject_template);

        $emails = apply_filters('easy_ea_admin_mail_address_list', $emails, $raw_data);

        $body_template = $this->options->get_option_value('mail.admin', '');
        $pending_admin_tpl = $this->options->get_option_value('mail.admin.pending', $body_template);
        
        if ($raw_data['status'] == 'pending') {
            $body_template = $pending_admin_tpl;
        } elseif ($raw_data['status'] == 'confirmed') {
            $confirmed_admin = $this->options->get_option_value('mail.admin.confirmed', '');
            $body_template = !empty(trim($confirmed_admin)) ? $confirmed_admin : $pending_admin_tpl;
        } elseif ($raw_data['status'] == 'canceled') {
            $canceled_admin = $this->options->get_option_value('mail.admin.canceled', '');
            $body_template = !empty(trim($canceled_admin)) ? $canceled_admin : $pending_admin_tpl;
        } elseif ($raw_data['status'] == 'reservation') {
            $res_admin = $this->options->get_option_value('mail.admin.reservation', '');
            $body_template = !empty(trim($res_admin)) ? $res_admin : $pending_admin_tpl;
        } elseif ($raw_data['status'] == 'abandoned') {
            $abandoned_admin = $this->options->get_option_value('mail.admin.abandoned', '');
            $body_template = !empty(trim($abandoned_admin)) ? $abandoned_admin : $pending_admin_tpl;
        }
        $body_template = apply_filters('easy_ea_admin_mail_template', $body_template);


        if (!empty($body_template)) {
            // custom email
            $mail_content = $this->custom_admin_mail($body_template, $raw_data);
        } else {
            // default email
            ob_start();

            require EA_SRC_DIR . 'templates/mail.notification.tpl.php';
            $mail_content = ob_get_clean();
            if (isset($raw_data['status']) && $raw_data['status'] === 'abandoned') {
                $mail_content = str_replace(
                    array('<p style="font-weight: bold">- #link_confirm#</p>', '<p style="font-weight: bold">- #link_cancel#</p>'),
                    '',
                    $mail_content
                );
            }
            $mail_content = str_replace(array_keys($links), array_values($links), $mail_content);
        }

        $headers = array('Content-Type: text/html; charset=UTF-8');

        if (!empty($send_from)) {
            $headers[] = 'From: ' . $send_from;
        }
        if (!empty($admin_reply_to_address)) {
            $headers[] = 'Reply-To: ' . $admin_reply_to_address;
        }

        $files = array();

        $files = apply_filters('easy_ea_admin_mail_attachments', $files, $raw_data);

        if (empty($files)) {
            $files = array();
        }

        $this->send_email($emails, $subject, $mail_content, $headers, $files);
    }

    /**
     * Determine time zone from WordPress options and return as object.
     *
     * @return DateTimeZone
     */
    public function get_wp_timezone() {
        $timezone_string = get_option( 'timezone_string' );
        if ( ! empty( $timezone_string ) ) {
            return new DateTimeZone($timezone_string);
        }
        $offset  = get_option( 'gmt_offset' );
        $hours   = (int) $offset;
        $minutes = abs( ( $offset - (int) $offset ) * 60 );
        $offset  = sprintf( '%+03d:%02d', $hours, $minutes );
        return new DateTimeZone($offset);
    }

    private function custom_admin_mail($body_template, $app_array)
    {
        $time_format = get_option('time_format', 'H:i');
        $date_format = get_option('date_format', 'F j, Y');
        if (empty($time_format)) {
            $time_format = 'H:i';
        }

        $params = array();
        foreach ($app_array as $key => $value) {
            if ($key == 'start' || $key == 'end') {
                $start_date = $app_array['date'] . ' ' . $app_array[$key];
                $temp_date = DateTime::createFromFormat('Y-m-d H:i:s', $start_date, $this->get_wp_timezone());
                if ($temp_date === false) {
                    $temp_date = DateTime::createFromFormat('Y-m-d H:i', $start_date, $this->get_wp_timezone());
                }
                if ($temp_date !== false) {
                    $value = $temp_date->format($time_format);
                }
            }

            if ($key == 'date') {
                $value = date_i18n($date_format, strtotime("$value {$app_array['start']}"));
            }

            if ($key == 'created' && !empty($value)) {
                $value = get_date_from_gmt($value, $date_format . ' ' . $time_format);
            }

            if ($key == 'status') {
                $value = $this->logic->get_status_translation($value);
            }

            $params["#$key#"] = $value;
            if (strpos($key, '-') !== false) {
                $params['#' . str_replace('-', '_', $key) . '#'] = $value;
            } elseif (strpos($key, '_') !== false) {
                $params['#' . str_replace('_', '-', $key) . '#'] = $value;
            }
        }

        if (isset($app_array['status']) && $app_array['status'] === 'abandoned') {
            $params['#link_cancel#'] = '';
            $params['#link_confirm#'] = '';
            $params['#url_cancel#'] = '';
            $params['#url_confirm#'] = '';
        } else {
            $params['#link_cancel#'] = $this->generate_link_element($app_array, 'cancel');
            $params['#link_confirm#'] = $this->generate_link_element($app_array, 'confirm');

            $params['#url_cancel#'] = $this->generate_url($app_array, 'cancel');
            $params['#url_confirm#'] = $this->generate_url($app_array, 'confirm');
        }

        $mail_content = str_replace(array_keys($params), array_values($params), $body_template);

        return $mail_content;
    }

    /**
     * Sending mail with every status change to customer
     *
     * @param int $app_id
     */
    public function send_status_change_mail($app_id)
    {

        $table_name = 'ea_appointments';

        $app = $this->models->get_row($table_name, $app_id);

        $app_array = $this->models->get_appintment_by_id($app_id);

        // escape input data
        $app_array = $this->escape_data($app_array);
        $params = array();

        $time_format = get_option('time_format', 'H:i');
        $date_format = get_option('date_format', 'F j, Y');
        if (empty($time_format)) {
            $time_format = 'H:i';
        }

        foreach ($app_array as $key => $value) {
            if ($key == 'start' || $key == 'end') {
                $start_date = $app_array['date'] . ' ' . $app_array[$key];
                $temp_date = DateTime::createFromFormat('Y-m-d H:i:s', $start_date, $this->get_wp_timezone());
                // do that only if time is valid
                if ($temp_date !== false) {
                    $value = $temp_date->format($time_format);
                }
            }

            if ($key == 'date') {
                $value = date_i18n($date_format, strtotime("$value {$app_array['start']}"));
            }

            if ($key == 'created' && !empty($value)) {
                $value = get_date_from_gmt($value, $date_format . ' ' . $time_format);
            }

            if ($key == 'status') {
                $value = $this->logic->get_status_translation($value);
            }

            $params["#$key#"] = $value;
            if (strpos($key, '-') !== false) {
                $params['#' . str_replace('-', '_', $key) . '#'] = $value;
            } elseif (strpos($key, '_') !== false) {
                $params['#' . str_replace('_', '-', $key) . '#'] = $value;
            }
        }

        if (isset($app_array['status']) && $app_array['status'] === 'abandoned') {
            $params["#link_cancel#"] = '';
            $params["#link_confirm#"] = '';
            $params['#url_cancel#'] = '';
            $params['#url_confirm#'] = '';
        } else {
            $params["#link_cancel#"] = $this->generate_link_element($app_array, 'cancel');
            $params["#link_confirm#"] = $this->generate_link_element($app_array, 'confirm');

            $params['#url_cancel#'] = $this->generate_url($app_array, 'cancel');
            $params['#url_confirm#'] = $this->generate_url($app_array, 'confirm');
        }

        $subject_template = $this->options->get_option_value('pending.subject.visitor.email', 'Reservation : #id#');
        $enable_status_subjects = $this->options->get_option_value('enable_status_subjects', '0');

        if ($enable_status_subjects == '1') {
            if ($app_array['status'] == 'pending') {
                $subject_template = $this->options->get_option_value('pending_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'confirmed') {
                $subject_template = $this->options->get_option_value('confirmed_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'canceled') {
                $subject_template = $this->options->get_option_value('cancelled_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'reservation') {
                $subject_template = $this->options->get_option_value('reservation_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'abandoned') {
                $subject_template = $this->options->get_option_value('abandoned_subject_visitor', $subject_template);
            }
        }

        // Hook for customize subject of email template
        $subject_template = apply_filters( 'easy_ea_customer_mail_subject_template', $subject_template);

        if ($app->status === 'abandoned') {
            $abandoned_custom = $this->options->get_option_value('mail.abandoned', '');
            if (!empty(trim($abandoned_custom))) {
                $body_template = $abandoned_custom;
            } else {
                $default_template = $this->get_default_admin_template();
                $default_template = str_replace(
                    array(
                        '<p style="font-weight: bold">- #link_confirm#</p>',
                        '<p style="font-weight: bold">- #link_cancel#</p>',
                    ),
                    '',
                    $default_template
                );
                $body_template = $default_template;
            }
        } else {
            $body_template = $this->options->get_option_value('mail.' . $app->status, 'mail');
        }

        // Hook for customize body of email template
        $body_template = apply_filters( 'easy_ea_customer_mail_template', $body_template, $app_array, $params );

        $send_from = $this->options->get_option_value('send.from.email', '');

        $body = str_replace(array_keys($params), array_values($params), $body_template);
        $subject = str_replace(array_keys($params), array_values($params), $subject_template);

        $email_key = null;

        // check if there are field called email
        if (array_key_exists('email', $app_array)) {
            $email_key = 'email';
        }

        // check if there is field called e-mail
        if (array_key_exists('e-mail', $app_array)) {
            $email_key = 'e-mail';
        }

        // list of emails to send
        $email_to = array();

        // if there is key
        if ($email_key != null) {
            $email_to[] = $app_array[$email_key];
        }

        // merge old email field info and emails as custom fields. Remove duplicate
        $email_to = array_unique(array_merge($email_to, $this->models->get_email_values_for_app_id($app_id)));

        // send only email if there is at least one address
        if (count($email_to) > 0) {
            $headers = array('Content-Type: text/html; charset=UTF-8');

            $visitor_reply_to_address = $this->options->get_option_value('visitor_reply_to_address', '');

            if (!empty($visitor_reply_to_address)) {
                $headers[] = 'Reply-To: '. $visitor_reply_to_address;
            }

            if (!empty($send_from)) {
                $headers[] = 'From: ' . $send_from;
            }

            $files = array();

            $files = apply_filters('easy_ea_user_mail_attachments', $files, $app_array);

            if (empty($files)) {
                $files = array();
            }

            $this->send_email($email_to, $subject, $body, $headers, $files);
        }
    }

    public function send_status_change_repeat_mail($app_id,$appointments)
    {
        $table_name = 'ea_appointments';

        $app = $this->models->get_row($table_name, $app_id);

        $app_array = $this->models->get_appintment_by_id($app_id);

        // escape input data
        $app_array = $this->escape_data($app_array);

        $params = array();

        $time_format = get_option('time_format', 'H:i');
        $date_format = get_option('date_format', 'F j, Y');
        if (empty($time_format)) {
            $time_format = 'H:i';
        }

        foreach ($app_array as $key => $value) {
            if ($key == 'start' || $key == 'end') {
                $start_date = $app_array['date'] . ' ' . $app_array[$key];
                $temp_date = DateTime::createFromFormat('Y-m-d H:i:s', $start_date, $this->get_wp_timezone());
                // do that only if time is valid
                if ($temp_date !== false) {
                    $value = $temp_date->format($time_format);
                }
            }

            if ($key == 'date') {
                $value = date_i18n($date_format, strtotime("$value {$app_array['start']}"));
            }

            if ($key == 'created' && !empty($value)) {
                $value = get_date_from_gmt($value, $date_format . ' ' . $time_format);
            }

            if ($key == 'status') {
                $value = $this->logic->get_status_translation($value);
            }

            $params["#$key#"] = $value;
            if (strpos($key, '-') !== false) {
                $params['#' . str_replace('-', '_', $key) . '#'] = $value;
            } elseif (strpos($key, '_') !== false) {
                $params['#' . str_replace('_', '-', $key) . '#'] = $value;
            }
        }

        if (isset($app_array['status']) && $app_array['status'] === 'abandoned') {
            $params["#link_cancel#"] = '';
            $params["#link_confirm#"] = '';
            $params['#url_cancel#'] = '';
            $params['#url_confirm#'] = '';
        } else {
            $params["#link_cancel#"] = $this->generate_link_element($app_array, 'cancel');
            $params["#link_confirm#"] = $this->generate_link_element($app_array, 'confirm');

            $params['#url_cancel#'] = $this->generate_url($app_array, 'cancel');
            $params['#url_confirm#'] = $this->generate_url($app_array, 'confirm');
        }

        $subject_template = $this->options->get_option_value('pending.subject.visitor.email', 'Reservation : #id#');

        $enable_status_subjects = $this->options->get_option_value('enable_status_subjects', '0');

        if ($enable_status_subjects == '1') {
            if ($app_array['status'] == 'pending') {
                $subject_template = $this->options->get_option_value('pending_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'confirmed') {
                $subject_template = $this->options->get_option_value('confirmed_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'canceled') {
                $subject_template = $this->options->get_option_value('canceled_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'reservation') {
                $subject_template = $this->options->get_option_value('reservation_subject_visitor', $subject_template);
            } elseif ($app_array['status'] == 'abandoned') {
                $subject_template = $this->options->get_option_value('abandoned_subject_visitor', $subject_template);
            }
        }

        // Hook for customize subject of email template
        $subject_template = apply_filters( 'easy_ea_customer_mail_subject_template', $subject_template);

        if ($app->status === 'abandoned') {
            $abandoned_custom = $this->options->get_option_value('mail.abandoned', '');
            if (!empty(trim($abandoned_custom))) {
                $body_template = $abandoned_custom;
            } else {
                $default_template = $this->get_default_admin_template();
                $default_template = str_replace(
                    array(
                        '<p style="font-weight: bold">- #link_confirm#</p>',
                        '<p style="font-weight: bold">- #link_cancel#</p>',
                    ),
                    '',
                    $default_template
                );
                $body_template = $default_template;
            }
        } else {
            $body_template = $this->options->get_option_value('mail.' . $app->status, 'mail');
        }

        // Hook for customize body of email template
        if (!empty($app->recurrence_id) && strpos($app->recurrence_id, 'ms_') === 0) {
            $currency = $this->options->get_option_value('trans.currency', '');
            $svc_names = array();
            $total_price = 0.0;
            $email_body = '<p><strong>' . esc_html__('Booked Services:', 'easy-appointments') . '</strong></p><ul>';
            foreach ($appointments as $appointment) {
                $svc_obj = $this->models->get_row('ea_services', $appointment['service']);
                $svc_label = $svc_obj ? $svc_obj->name : ('#' . $appointment['service']);
                $svc_names[] = $svc_label;
                $total_price += floatval($appointment['price']);
                $t_start = gmdate('H:i', strtotime($appointment['start']));
                $t_end   = gmdate('H:i', strtotime($appointment['end']));
                $email_body .= '<li>' . esc_html($svc_label) . ' (' . esc_html($t_start . ' - ' . $t_end) . ') - ' . esc_html($appointment['price'] . $currency) . '</li>';
            }
            $email_body .= '</ul>';
            $email_body .= '<p><strong>' . esc_html__('Total Price:', 'easy-appointments') . '</strong> ' . esc_html(number_format($total_price, 2, '.', '') . $currency) . '</p>';

            if (!empty($svc_names)) {
                $params['#service_name#'] = esc_html(implode(', ', $svc_names));
                $params['#service-name#'] = $params['#service_name#'];
            }
            $last_app = end($appointments);
            if (!empty($last_app['end'])) {
                $temp_end = DateTime::createFromFormat('Y-m-d H:i:s', $last_app['date'] . ' ' . $last_app['end'], $this->get_wp_timezone());
                if ($temp_end === false) {
                    $temp_end = DateTime::createFromFormat('Y-m-d H:i', $last_app['date'] . ' ' . $last_app['end'], $this->get_wp_timezone());
                }
                if ($temp_end !== false) {
                    $params['#end#'] = $temp_end->format($time_format);
                }
            }
            $params['#price#'] = number_format($total_price, 2, '.', '');
        } else {
            $email_body = esc_html__('Here are your scheduled repeat appointments', 'easy-appointments');
            $email_body .= ":\n\n";
            foreach ($appointments as $appointment) {
                $email_body .= "Date: " . gmdate('F j, Y', strtotime($appointment['date'])) . "\n";
                $email_body .= "Time: " . gmdate('H:i', strtotime($appointment['start'])) . " - " . gmdate('H:i', strtotime($appointment['end'])) . "\n";
                $email_body .= "----------------------------------\n";
            }
            $email_body .= esc_html__('Thank you for using our service!', 'easy-appointments');
        }
        $body_template = $email_body. "\n\n" . $body_template;
        $body_template = apply_filters( 'easy_ea_customer_mail_template', $body_template, $app_array, $params );

        $send_from = $this->options->get_option_value('send.from.email', '');

        $body = str_replace(array_keys($params), array_values($params), $body_template);
        $subject = str_replace(array_keys($params), array_values($params), $subject_template);

        $email_key = null;

        // check if there are field called email
        if (array_key_exists('email', $app_array)) {
            $email_key = 'email';
        }

        // check if there is field called e-mail
        if (array_key_exists('e-mail', $app_array)) {
            $email_key = 'e-mail';
        }

        // list of emails to send
        $email_to = array();

        // if there is key
        if ($email_key != null) {
            $email_to[] = $app_array[$email_key];
        }

        // merge old email field info and emails as custom fields. Remove duplicate
        $email_to = array_unique(array_merge($email_to, $this->models->get_email_values_for_app_id($app_id)));

        // send only email if there is at least one address
        if (count($email_to) > 0) {
            $headers = array('Content-Type: text/html; charset=UTF-8');

            $visitor_reply_to_address = $this->options->get_option_value('visitor_reply_to_address', '');

            if (!empty($visitor_reply_to_address)) {
                $headers[] = 'Reply-To: '. $visitor_reply_to_address;
            }

            if (!empty($send_from)) {
                $headers[] = 'From: ' . $send_from;
            }

            $files = array();

            $files = apply_filters('easy_ea_user_mail_attachments', $files, $app_array);

            if (empty($files)) {
                $files = array();
            }

            $this->send_email($email_to, $subject, $body, $headers, $files);
        }
    }

    /**
     * Fetch all appointments in the same multi-service booking group (ms_* recurrence_id).
     *
     * @param int $app_id
     * @return array
     */
    private function get_multi_service_group_appointments($app_id)
    {
        $row = $this->models->get_row('ea_appointments', $app_id, ARRAY_A);
        if (empty($row) || empty($row['recurrence_id']) || strpos($row['recurrence_id'], 'ms_') !== 0) {
            return array();
        }

        $wpdb = $this->wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ea_appointments WHERE recurrence_id = %s ORDER BY start ASC, id ASC",
                $row['recurrence_id']
            ),
            ARRAY_A
        );

        return is_array($rows) ? $rows : array();
    }

    /**
     * @param string|array $email
     * @param string $subject
     * @param string $body
     * @param array $headers
     * @param array $files
     */
    protected function send_email($email, $subject, $body, $headers, $files = array())
    {
        add_action('wp_mail_failed', array($this, 'log_email_error'), 1);

        wp_mail($email, $subject, $body, $headers, $files);

        remove_action('wp_mail_failed', array($this, 'log_email_error'), 1);
    }

    /**
     * @param WP_Error $error_obj
     */
    public function log_email_error($error_obj)
    {
        $table_name = $this->wpdb->prefix . 'ea_error_logs';

        $errors = json_encode($error_obj->errors);
        $errors_data = json_encode($error_obj->error_data);

        $data = array(
            'error_type'  => 'MAIL',
            'errors'      => $errors,
            'errors_data' => $errors_data
        );

        $this->wpdb->insert($table_name, $data, array('%s', '%s', '%s'));
    }

    protected function oldescape_data($data)
    {
        $clean = array();

        foreach ($data as $key => $value) {
            $clean[$key] = htmlspecialchars((isset($value) ? $value : ''), ENT_QUOTES, 'UTF-8');
        }

        return $clean;
    }

    protected function escape_data($data)
    {
        $clean = array();

        // These come from admin WYSIWYG editors and are meant to contain markup.
        $html_fields = array('service_description', 'worker_description');

        foreach ($data as $key => $value) {
            $value = isset($value) ? $value : '';

            if (in_array($key, $html_fields, true)) {
                $clean[$key] = wp_kses_post($value); // keep safe HTML, strip anything dangerous
            } else {
                $clean[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        }

        return $clean;
    }

    /**
     * Check if it a bot
     *
     * @return bool
     */
    private function is_bot()
    {

        if (version_compare(PHP_VERSION, '5.3', '>=')) {
            $crawlerDetect = new Jaybizzle\CrawlerDetect\CrawlerDetect;

            return $crawlerDetect->isCrawler();
        }

        $bots = array(
            'googlebot',
            'adsbot-google',
            'feedfetcher-google',
            'yahoo',
            'lycos',
            'bloglines subscriber',
            'dumbot',
            'sosoimagespider',
            'qihoobot',
            'fast-webcrawler',
            'superdownloads spiderman',
            'linkwalker',
            'msnbot',
            'aspseek',
            'webalta crawler',
            'youdaobot',
            'scooter',
            'gigabot',
            'charlotte',
            'estyle',
            'aciorobot',
            'geonabot',
            'msnbot-media',
            'baidu',
            'cococrawler',
            'google',
            'charlotte t',
            'yahoo! slurp china',
            'sogou web spider',
            'yodaobot',
            'msrbot',
            'abachobot',
            'sogou head spider',
            'altavista',
            'idbot',
            'sosospider',
            'yahoo! slurp',
            'java vm',
            'dotbot',
            'litefinder',
            'yeti',
            'rambler',
            'scrubby',
            'baiduspider',
            'accoona'
        );

        foreach($bots as $bot) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotValidated
            if (strpos(strtolower($_SERVER['HTTP_USER_AGENT']), trim($bot)) !== false) {
                return true;
            }
        }
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        if (!empty($_SERVER['HTTP_USER_AGENT']) and preg_match('~(bot|crawl)~i', $_SERVER['HTTP_USER_AGENT'])){
            return true;
        }

        return false;
    }
}
