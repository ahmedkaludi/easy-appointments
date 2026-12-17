<?php


// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Class Options service
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
class EAOptions
{
    /**
     * @var wpdb
     */
    protected $wpdb;

    protected $current_options;

    /**
     * EAOptions constructor.
     * @param $wpdb
     */
    public function __construct($wpdb)
    {
        $this->wpdb = $wpdb;

        add_action('easy_ea_update_options', array($this, 'manage_gdpr_cron'));
        add_filter('easy-appointments-user-ajax-capabilities', array($this, 'manage_capabilities'), 2, 1000);
        add_filter('easy-appointments-user-menu-capabilities', array($this, 'manage_page_capabilities'), 2, 1000);
    }

    public function manage_capabilities($default_capability, $page) {
        $option_name = "user.access.{$page}";

        $options_value = $this->get_option_value($option_name, '');

        return !empty($options_value) ? $options_value : $default_capability;
    }

    public function manage_page_capabilities($default_capability, $slug) {
        // easy_app_
        $page = substr($slug, 9);

        if ($slug === 'easy_app_top_level') {
            $page = 'appointments';
        }

        if ($slug === 'easy_app_reports' || $slug === 'easy_app_new_reports') {
            $page = 'reports';
        }

        // Strip _new suffix from new UI slugs
        if (substr($page, -4) === '_new') {
            $page = substr($page, 0, -4);
        }

        // Map customers to customer
        if ($page === 'customers') {
            $page = 'customer';
        }

        // Map help_support to help_suppport
        if ($page === 'help_support') {
            $page = 'help_suppport';
        }

        $option_name = "user.access.{$page}";

        $options_value = $this->get_option_value($option_name, '');

        return !empty($options_value) ? $options_value : $default_capability;
    }

    public function manage_gdpr_cron($options) {
        $set_cron = false;

        foreach ($options as $option) {
            if ($option['ea_key'] === 'gdpr.auto_remove' && !empty($option['ea_value'])) {
                $set_cron = true;
                break;
            }
        }
        // remove cron
        wp_clear_scheduled_hook('ea_gdpr_auto_delete');

        if ($set_cron) {
            // set cron
            wp_schedule_event(time(), 'daily', 'ea_gdpr_auto_delete');
        }
    }

    public function get_default_options() {
        return array(
            'mail.pending'                  => 'pending',
            'mail.reservation'              => 'reservation',
            'mail.canceled'                 => 'canceled',
            'mail.confirmed'                => 'confirmed',
            'mail.abandoned'                => '',
            'mail.admin'                    => '',
            'mail.admin.pending'            => '',
            'mail.admin.confirmed'          => '',
            'mail.admin.canceled'           => '',
            'mail.admin.reservation'        => '',
            'mail.admin.abandoned'          => '',
            'mail.action.two_step'          => '0',
            'mail.send_email_notification'  => '1',
            'trans.service'                 => 'Service',
            'trans.location'                => 'Location',
            'trans.worker'                  => 'Worker',
            'trans.service_option'          => 'Select Service',
            'trans.location_option'         => 'Select Location',
            'trans.worker_option'           => 'Select Worker',
            'trans.customer_search_label'   => 'Search Customer',
            'trans.done_message'            => 'Done',
            'trans.submit_button_text'      => 'Submit',
            'trans.booking_message'         => 'Your appointment has been successfully submitted. You will receive an update shortly',
            'trans.done_message_front'         => 'Your appointment has been successfully submitted. You will receive an update shortly',
            'trans.create_new_booking'      => 'Create New Booking',
            'time_format'                   => '00-24',
            'trans.currency'                => '$',
            'pending.email'                 => '',
            'price.hide'                    => '0',
            'price.hide.service'            => '0',
            'hide.decimal_in_price'         => '0',
            'datepicker'                    => 'en-US',
            'send.user.email'               => '0',
            'send.user.pending_email'       => '0',
            'send.user.reservation_email'   => '0',
            'send.user.cancelled_email'     => '0',
            'send.user.confirmed_email'     => '0',
            'send.user.abandoned_email'     => '0',
            'custom.css'                    => '',
            'form.label.above'              => '0',
            'show.iagree'                   => '0',
            'show.display_thankyou_note'    => '0',
            'show.customer_search_front'    => '0',
            'customer_search_password_only' => '0',
            'delete_data_on_uninstall'      => '0',
            'customer_search_roles'         => '[]',
            'cancel.scroll'                 => 'calendar',
            'multiple.work'                 => '1',
            'compatibility.mode'            => '0',
            'pending.subject.email'         => 'New Reservation #id#',
            'send.from.email'               => '',
            'enable_status_subjects'        => '0',
            'pending_subject_admin'         => 'New Reservation #id#',
            'confirmed_subject_admin'       => 'New Reservation #id#',
            'cancelled_subject_admin'       => 'New Reservation #id#',
            'reservation_subject_admin'     => 'New Reservation #id#',
            'abandoned_subject_admin'       => 'New Reservation #id#',
            'pending_subject_visitor'       => 'Reservation #id#',
            'confirmed_subject_visitor'     => 'Reservation #id#',
            'cancelled_subject_visitor'     => 'Reservation #id#',
            'reservation_subject_visitor'   => 'Reservation #id#',
            'abandoned_subject_visitor'     => 'Reservation #id#',
            'css.off'                       => '0',
            'submit.redirect'               => '',
            'advance.redirect'              => '[]',
            'advance_cancel.redirect'       => '[]',
            'pending.subject.visitor.email' => 'Reservation #id#',
            'admin_reply_to_address'        => '',
            'visitor_reply_to_address'      => '',
            'block.time'                    => '0',
            'cancel_time'                    => '0',
            'max.appointments'              => '5',
            'pre.reservation'               => '0',
            'default.status'                => 'pending',
            'send.worker.email'             => '0',
            'send.worker.pending_email'     => '0',
            'send.worker.reservation_email' => '0',
            'send.worker.cancelled_email'   => '0',
            'send.worker.confirmed_email'   => '0',
            'send.worker.abandoned_email'   => '0',
            'currency.before'               => '0',
            'nonce.off'                     => '0',
            'gdpr.on'                       => '0',
            'gdpr.label'                    => 'By using this form you agree with the storage and handling of your data by this website.',
            'gdpr.link'                     => '',
            'gdpr.message'                  => 'You need to accept the privacy checkbox',
            'gdpr.auto_remove'              => '0',
            'sort.workers-by'               => 'id',
            'sort.services-by'              => 'id',
            'sort.locations-by'             => 'id',
            'order.workers-by'              => 'DESC',
            'order.services-by'             => 'DESC',
            'order.locations-by'            => 'DESC',
            'captcha.site-key'              => '',
            'captcha3.site-key'             => '',
            'captcha.secret-key'            => '',
            'captcha3.secret-key'           => '',
            'fullcalendar.public'           => '0',
            'fullcalendar.my_booking'       => '0',
            'fullcalendar.my_booking_full_calendar'       => '0',
            'fullcalendar.visible_roles'    => '[]',
            'fullcalendar.event.show'       => '0',
            'fullcalendar.event.title_fields'       => '',
            'fullcalendar.manage_appointment.show'       => '0',
            'fullcalendar.event.template'   => '',
            'fullcalendar.event.link_target' => 'new_tab',
            'fullcalendar.ui_style'         => 'default',
            'shortcode.compress'            => '1',
            'label.from_to'                 => '0',
            'user.access.appointments'      => '',
            'user.access.services'          => '',
            'user.access.workers'           => '',
            'user.access.locations'         => '',
            'user.access.connections'       => '',
            'user.access.reports'           => '',
            'user.access.vacation'          => '',
            'max.appointments_by_user'      => '0',
            'is_multiple_booking_allowed'   => '0',
            'services.allow_multiple'       => '0',
            'feedback.enabled'              => '0',
            'services.order_by_sequence'    => '0',
            'webhook.endpoints' => '[]',
            'pending_message'   => 'Your appointment has been submitted and is currently pending approval. You will be notified once it is confirmed.',
            'confirmed_message'   => 'Your appointment has been confirmed. Thank you!',
            'reservation_message'   => 'Your appointment has been reserved. You will be notified once it is confirmed.',
            'trans.confirmation-title'   => 'Thank You for Booking!',
            'style.font_family'          => '',
            'style.primary_color'        => '',
            'style.button_text_color'    => '',
            'style.bg_color'             => '',
            'style.surface_color'        => '',
            'style.text_color'           => '',
            'style.border_color'         => '',
            'style.slot_bg_color'        => '',
            'style.slot_text_color'      => '',
            'style.calendar_slot_fill'   => '0',
            'style.slot_fill_color'      => '#ef4444',
            'form.style'                 => 'default',
            'daily_schedule.enabled'     => '0',
            'connection_expire.mail_enabled' => function_exists('get_option') ? (string) get_option('ea_connection_expire_mail_enabled', '1') : '1',
            'connection_expire.days_before'  => function_exists('get_option') ? (string) get_option('ea_connection_expire_days_before', '7') : '7',
        );
    }

    /**
     * Get data that are going to be inserted to database
     *
     * @return array
     */
    public function get_insert_options()
    {
        $options = $this->get_default_options();
        $output = array();

        foreach ($options as $key => $value) {
            $output[] = array(
                'ea_key'   => $key,
                'ea_value' => $value,
                'type'     => 'default'
            );
        }

        return $output;
    }

    public function get_mixed_options()
    {
        $missing = array();

        $defaults = $this->get_insert_options();
        $current = $this->cache_options();

        foreach ($defaults as $default) {
            $is_missing = true;

            foreach ($current as $option) {
                if ($option['ea_key'] == $default['ea_key']) {
                    $is_missing = false;
                }
            }

            if ($is_missing) {
                $missing[] = $default;
            }
        }

        return array_merge($current, $missing);

    }

    /**
     * Options for cache inline usage on front-end
     *
     * @return array
     */
    public function cache_options()
    {
        $options = $this->get_options();

        $output = array();

        foreach ($options as $key => $value) {
            $output[] = array(
                'ea_key'   => $key,
                'ea_value' => $value,
                'type'     => 'default'
            );
        }

        return $output;
    }

    /**
     * Get option from database
     *
     * @param $key
     * @param null $default
     * @return null
     */
    public function get_option_value($key, $default = null)
    {
        // load options if there are not cached
        if (empty($this->current_options)) {
            $this->current_options = $this->get_options_from_db();
        }

        if (!array_key_exists($key, $this->current_options)) {
            return $default;
        }

        return $this->current_options[$key];
    }

    /**
     * Get all EA options [key => value]
     *
     * @return array
     */
    public function get_options()
    {
        // load options if there are not cached
        if (empty($this->current_options)) {
            $this->current_options = $this->get_options_from_db();
        }

        return $this->current_options;
    }

    /**
     * Get options, default options are overwritten by db ones
     *
     * @return array
     */
    protected function get_options_from_db()
    {
        $table_name = esc_sql( $this->wpdb->prefix . 'ea_options' );

        /* phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter */
        $query = "SELECT ea_key, ea_value FROM {$table_name} ORDER BY id DESC";
        
        /* phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared */
        $output = $this->wpdb->get_results($query, OBJECT_K);

        $db_options = array();

        foreach ($output as $key => $value) {
            $db_options[$key] = $value->ea_value;
        }

        $default = $this->get_default_options();

        // combine options from db and defaults
        return array_merge($default, $db_options);
    }
}
