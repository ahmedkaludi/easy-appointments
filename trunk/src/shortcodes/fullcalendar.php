<?php

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Class EasyEAFullCalendar
 */
class EasyEAFullCalendar
{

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
     * @var EALogic
     */
    protected $logic;

    /**
     * @param EADBModels $models
     * @param $logic
     * @param EAOptions $options
     * @param $datetime
     */
    function __construct($models, $logic, $options, $datetime)
    {
        $this->options  = $options;
        $this->models   = $models;
        $this->datetime = $datetime;
        $this->logic = $logic;
    }

    public function init()
    {
        // register JS
         add_action('wp_enqueue_scripts', array($this, 'init_scripts'));
        // add_action( 'admin_enqueue_scripts', array( $this, 'init' ) );

        // add shortcode standard
        add_shortcode('ea_full_calendar', array($this, 'ea_full_calendar'));

        // allow public access for FullCalendar
        $is_public = $this->options->get_option_value('fullcalendar.public', '0');

        if (!empty($is_public)) {
            add_filter('easy_ea_calendar_public_access', function() { return true; });
        }
    }

    public function init_scripts()
    {
        // bootstrap script
        wp_register_script(
            'ea-full-calendar',
            EA_PLUGIN_URL . 'js/libs/fullcalendar/fullcalendar.min.js',
            array('jquery', 'moment', 'wp-api', 'thickbox', 'underscore'),
            '2.0.0',
            true
        );

        wp_register_style(
            'ea-full-calendar-style',
            EA_PLUGIN_URL . 'js/libs/fullcalendar/fullcalendar.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        // admin style
        wp_register_style(
            'ea-full-calendar-custom-css',
            EA_PLUGIN_URL . 'css/full-calendar.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        wp_register_style(
            'ea-full-calendar-modern-css',
            EA_PLUGIN_URL . 'css/fullcalendar-modern.css',
            array('ea-full-calendar-style'),
            EASY_APPOINTMENTS_VERSION
        );

        wp_register_script(
            'ea-full-calendar-modern-js',
            EA_PLUGIN_URL . 'js/fullcalendar-modern.js',
            array('jquery', 'ea-full-calendar'),
            EASY_APPOINTMENTS_VERSION,
            true
        );
    }

    /**
     * Resolve configured FullCalendar UI design ('default' or 'modern_month').
     *
     * @return string
     */
    protected function get_ui_style()
    {
        $style = $this->options->get_option_value('fullcalendar.ui_style', 'default');
        return in_array($style, array('modern_month', 'modern_week'), true) ? 'modern_month' : 'default';
    }

    /**
     * Resolve current visitor's FullCalendar data visibility scope ('all', 'own', or 'none'),
     * mirroring EasyEAApiFullCalendar::get_items_permissions_check() and get_items().
     *
     * @return string
     */
    protected function get_calendar_data_scope()
    {
        if (current_user_can('manage_options')) {
            return 'all';
        }

        if (is_user_logged_in()) {
            $raw_roles = $this->options->get_option_value('fullcalendar.visible_roles', '[]');
            $allowed_roles = is_array($raw_roles) ? $raw_roles : json_decode((string) $raw_roles, true);
            $user = wp_get_current_user();

            if (is_array($allowed_roles) && !empty($allowed_roles) && $user && !empty(array_intersect((array) $user->roles, $allowed_roles))) {
                return 'all';
            }

            if (current_user_can('edit_posts') && !empty($this->options->get_option_value('fullcalendar.my_booking_full_calendar'))) {
                return 'all';
            }

            $is_public = (bool) apply_filters('easy_ea_calendar_public_access', !empty($this->options->get_option_value('fullcalendar.public', '0')));
            if (current_user_can('edit_posts') || $is_public) {
                return 'own';
            }

            return 'none';
        }

        $is_public = (bool) apply_filters('easy_ea_calendar_public_access', !empty($this->options->get_option_value('fullcalendar.public', '0')));
        return $is_public ? 'all' : 'none';
    }

    /**
     * Return id/name filter options permitted for the current visibility scope.
     *
     * @param string $scope 'all', 'own', or 'none'
     * @return array
     */
    protected function get_scoped_filter_options($scope)
    {
        if ($scope === 'none') {
            return array('locations' => array(), 'workers' => array(), 'services' => array());
        }

        $map_rows = function ($rows) {
            return array_map(function ($row) {
                return array('id' => (string) $row->id, 'name' => (string) $row->name);
            }, is_array($rows) ? $rows : array());
        };

        if ($scope === 'all') {
            return array(
                'locations' => $map_rows($this->models->get_all_rows('ea_locations', array(), array('name' => 'ASC'))),
                'workers'   => $map_rows($this->models->get_all_rows('ea_staff', array(), array('name' => 'ASC'))),
                'services'  => $map_rows($this->models->get_all_rows('ea_services', array(), array('name' => 'ASC'))),
            );
        }

        // 'own' scope: expose only locations/services/workers present in the current user's own appointments.
        global $wpdb;
        $uid = get_current_user_id();
        $app_table = $wpdb->prefix . 'ea_appointments';
        $queries = array(
            'locations' => $wpdb->prepare("SELECT DISTINCT t.id, t.name FROM {$wpdb->prefix}ea_locations t INNER JOIN {$app_table} a ON a.location = t.id WHERE a.user = %d ORDER BY t.name ASC", $uid), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'workers'   => $wpdb->prepare("SELECT DISTINCT t.id, t.name FROM {$wpdb->prefix}ea_staff t INNER JOIN {$app_table} a ON a.worker = t.id WHERE a.user = %d ORDER BY t.name ASC", $uid), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            'services'  => $wpdb->prepare("SELECT DISTINCT t.id, t.name FROM {$wpdb->prefix}ea_services t INNER JOIN {$app_table} a ON a.service = t.id WHERE a.user = %d ORDER BY t.name ASC", $uid), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        );

        $result = array();
        foreach ($queries as $key => $sql) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
            $result[$key] = $map_rows($wpdb->get_results($sql));
        }
        return $result;
    }

    function get_time_format_by_locale($format = '00-24') {
        if ($format === '00-24') {
            return 'H:mm'; // 24-hour format
        } elseif ($format === 'am-pm') {
            return 'h:mm a'; // 12-hour format
        }
        return 'H:mm';
    }

    /**
     * Build localized FullCalendar weekday, month, and button defaults from WordPress.
     *
     * @return array
     */
    protected function get_localized_defaults()
    {
        global $wp_locale;

        $day_names         = array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday');
        $day_names_short   = array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat');
        $month_names       = array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December');
        $month_names_short = array('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');

        if ($wp_locale instanceof WP_Locale) {
            $wp_days       = array();
            $wp_days_short = array();
            for ($i = 0; $i <= 6; $i++) {
                $day_name = (string) $wp_locale->get_weekday($i);
                $day_abbr = (string) $wp_locale->get_weekday_abbrev($day_name);
                $wp_days[]       = $day_name;
                $wp_days_short[] = $day_abbr !== '' ? $day_abbr : $day_name;
            }
            if (count($wp_days) === 7 && !in_array('', $wp_days, true)) {
                $day_names       = $wp_days;
                $day_names_short = $wp_days_short;
            }

            $wp_months       = array();
            $wp_months_short = array();
            for ($m = 1; $m <= 12; $m++) {
                $month_name = (string) $wp_locale->get_month($m);
                $month_abbr = (string) $wp_locale->get_month_abbrev($month_name);
                $wp_months[]       = $month_name;
                $wp_months_short[] = $month_abbr !== '' ? $month_abbr : $month_name;
            }
            if (count($wp_months) === 12 && !in_array('', $wp_months, true)) {
                $month_names       = $wp_months;
                $month_names_short = $wp_months_short;
            }
        }

        return array(
            'day_names'         => $day_names,
            'day_names_short'   => $day_names_short,
            'month_names'       => $month_names,
            'month_names_short' => $month_names_short,
            'button_labels'     => array(
                __('Today', 'easy-appointments'),
                __('Month', 'easy-appointments'),
                __('Week', 'easy-appointments'),
                __('Day', 'easy-appointments'),
                __('List', 'easy-appointments'),
            ),
        );
    }

    /**
     * Resolve a comma-separated shortcode attribute into an array, or return localized defaults.
     *
     * @param string|null $value
     * @param array       $default_array
     * @return array
     */
    protected function resolve_localized_list($value, $default_array)
    {
        if ($value !== null && trim((string) $value) !== '') {
            return array_map('trim', explode(',', (string) $value));
        }
        return $default_array;
    }


    /**
     * Shortcode def for Full Calendar
     *
     * @param $atts
     * @return string
     */
    public function ea_full_calendar($atts)
    {
        $ui_style = $this->get_ui_style();
        $has_explicit_default_view = is_array($atts) && isset($atts['default_view']);
        $has_explicit_views = is_array($atts) && isset($atts['views']);

        $code_params = shortcode_atts(array(
            'location'             => null,
            'service'              => null,
            'worker'               => null,
            'color'                => false,
            'start_of_week'        => (int) get_option('start_of_week', 0),
            'rtl'                  => is_rtl() ? '1' : '0',
            'default_date'         => current_time('Y-m-d'),
            'min_date'             => null,
            'max_date'             => null,
            'time_format'          => $this->get_time_format_by_locale($this->options->get_option_value('time_format')),
            'month_time_format'    => null,
            'week_time_format'     => null,
            'day_time_format'      => null,
            'list_time_format'     => null,
            'display_event_end'    => '0',
            'hide_cancelled'        => '0',
            'show_remaining_slots' => '0',
            'show_week'            => '0',
            'title_field'          => 'name',
            'default_view'         => 'month', // basicWeek, basicDay, agendaDay, agendaWeek
            'views'                => 'month,basicWeek,basicDay',
            'day_names_short'      => null,
            'day_names'            => null,
            'month_names_short'    => null,
            'month_names'          => null,
            'button_labels'        => null,
            'month_header_format'        => 'MMM YYYY',
            'week_header_format'         => 'MMM DD, YYYY',
            'day_header_format'          => 'MMM DD, YYYY',
            'list_header_format'         => null,
            'column_header_format'       => null,
            'month_column_header_format' => null,
            'week_column_header_format'  => null,
            'day_column_header_format'   => null,
            'slot_label_format'          => null,
            'list_day_format'            => null,
            'list_day_alt_format'        => null,
            'day_popover_format'         => null,
            'title_range_separator'      => null,
            'display_event_time'         => null,
        ), $atts);

        if ($ui_style !== 'default') {
            if (!$has_explicit_default_view) {
                $code_params['default_view'] = 'month';
            }
            if (!$has_explicit_views) {
                $code_params['views'] = 'month,agendaWeek,agendaDay,listMonth';
            }
        }

        $raw_params = $code_params;

        $format_keys = array(
            'time_format',
            'month_time_format',
            'week_time_format',
            'day_time_format',
            'list_time_format',
            'month_header_format',
            'week_header_format',
            'day_header_format',
            'list_header_format',
            'column_header_format',
            'month_column_header_format',
            'week_column_header_format',
            'day_column_header_format',
            'slot_label_format',
            'list_day_format',
            'list_day_alt_format',
            'day_popover_format',
            'title_range_separator',
        );

        // all those values are used inside JS code part, escape all values to be JS strings
        foreach ($code_params as $key => $value) {
            if ($value === null || $value === '0' || $value === '1') {
                continue;
            }

            if (in_array($key, $format_keys, true)) {
                $code_params[$key] = esc_js(str_replace(array('{', '}', ';'), '', (string) $value));
                continue;
            }

            if (strlen((string) $value) < 4) {
                continue;
            }

            // also remove '{', '}' brackets because no settings needs that
            $code_params[$key] = esc_js(str_replace(array('{','}',';', '(', ')'), array('','','','',''), $value));
        }

        // scripts that are going to be used
        wp_enqueue_script('underscore');
        wp_enqueue_script('ea-validator');
        wp_enqueue_script('ea-full-calendar');
        wp_enqueue_style('ea-full-calendar-style');

        $customCss = $this->options->get_option_value('custom.css', '');
        $id = uniqid();

        if ($ui_style !== 'default') {
            wp_enqueue_style('ea-full-calendar-modern-css');
            wp_enqueue_script('ea-full-calendar-modern-js');
            if (!empty($this->options->get_option_value('fullcalendar.manage_appointment.show'))) {
                wp_enqueue_style('dashicons');
            }
            return $this->render_modern_calendar($id, $ui_style, $raw_params, $customCss);
        }

        // add thickbox styles
        wp_enqueue_style('thickbox.css', includes_url('/js/thickbox/thickbox.css'), null, '1.0');
        wp_enqueue_style('ea-full-calendar-custom-css');

        $show_week_numbers = $code_params['show_week'] === '1' ? 'true' : 'false';
        $is_rtl = $code_params['rtl'] === '1' ? 'true' : 'false';

        /**
         * Convert string: 'Sun,Mon,Tue,Wed,Thu,Fri,Sat' to string
         * "['Sun','Mon','Tue','Wed','Thu','Fri','Sat']" etc
         */
        $localized_defaults = $this->get_localized_defaults();
        $resolved_day_names_short   = $this->resolve_localized_list($raw_params['day_names_short'], $localized_defaults['day_names_short']);
        $resolved_day_names         = $this->resolve_localized_list($raw_params['day_names'], $localized_defaults['day_names']);
        $resolved_month_names_short = $this->resolve_localized_list($raw_params['month_names_short'], $localized_defaults['month_names_short']);
        $resolved_month_names       = $this->resolve_localized_list($raw_params['month_names'], $localized_defaults['month_names']);

        $resolved_buttons = $localized_defaults['button_labels'];
        if ($raw_params['button_labels'] !== null && trim((string) $raw_params['button_labels']) !== '') {
            $custom_buttons = array_map('trim', explode(',', (string) $raw_params['button_labels']));
            foreach ($custom_buttons as $idx => $label) {
                if ($idx < 5 && $label !== '') {
                    $resolved_buttons[$idx] = $label;
                }
            }
        }

        $day_names_short_json   = wp_json_encode($resolved_day_names_short);
        $day_names_json         = wp_json_encode($resolved_day_names);
        $month_names_short_json = wp_json_encode($resolved_month_names_short);
        $month_names_json       = wp_json_encode($resolved_month_names);
        $button_text_json       = wp_json_encode(array(
            'today' => $resolved_buttons[0],
            'month' => $resolved_buttons[1],
            'week'  => $resolved_buttons[2],
            'day'   => $resolved_buttons[3],
            'list'  => $resolved_buttons[4],
        ));
        $all_day_text_json      = wp_json_encode(__('all-day', 'easy-appointments'));
        $event_limit_text_json  = wp_json_encode(__('more', 'easy-appointments'));
        $no_events_msg_json     = wp_json_encode(__('No events to display', 'easy-appointments'));

        // set it as optional
        $location_param = $code_params['location'] !== null ? "location: '{$code_params['location']}'," : '';
        $service_param = $code_params['service'] !== null ? "service: '{$code_params['service']}'," : '';
        $worker_param = $code_params['worker'] !== null ? "worker: '{$code_params['worker']}'," : '';
        $service_color = $code_params['color'] === 'service' ? "color: true," : '';

        $display_end_time = $code_params['display_event_end'] ? 'true' : 'false';

        $event_click_link = '';
        $current_user = get_current_user_id();

        // event link
        if (!empty($this->options->get_option_value('fullcalendar.event.show'))) {
            $event_click_link =
              "var url_sep = (wpApiSettings.root.indexOf('?') !== -1) ? '&' : '?';" .
              "element.addClass('thickbox');" .
              "element.addClass('ea-full-calendar-dialog-event');" .
              "element.attr('href', wpApiSettings.root + 'easy-appointments/v1/appointment/' + event.id + url_sep + 'hash=' + event.hash + '&eventpopup=yes&return_url=' + encodeURIComponent(window.location.href) + '&_wpnonce=' + wpApiSettings.nonce + '&width=100%&height=100%');" .
              "element.attr('title', '#' + event.id + ' - ' + _.escape(event.title));";
          if (!empty($this->options->get_option_value('fullcalendar.manage_appointment.show'))) {
            $event_click_link =
            "var current_user = \"" . esc_js($current_user) . "\";" .
            "var url_sep = (wpApiSettings.root.indexOf('?') !== -1) ? '&' : '?';" .
            "if (current_user && current_user > 0 && current_user === event.user) {" .
                "element.addClass('thickbox');" .
                "element.addClass('ea-full-calendar-dialog-event');" .
                "element.attr('href', wpApiSettings.root + 'easy-appointments/v1/appointment/' + event.id + url_sep + 'hash=' + event.hash + '&eventpopup=yes&edit=yes&return_url=' + encodeURIComponent(window.location.href) + '&_wpnonce=' + wpApiSettings.nonce + '&width=100%&height=100%');" .
                "element.attr('title', '#' + event.id + ' - ' + _.escape(event.title));" .
            "}";
            
          }
           
        }else{
          if (!empty($this->options->get_option_value('fullcalendar.manage_appointment.show'))) {
            $event_click_link =
            "var current_user = \"" . esc_js($current_user) . "\";" .
            "var url_sep = (wpApiSettings.root.indexOf('?') !== -1) ? '&' : '?';" .
            "if (current_user && current_user > 0 && current_user === event.user) {" .
                "element.addClass('thickbox');" .
                "element.addClass('ea-full-calendar-dialog-event');" .
                "element.attr('href', wpApiSettings.root + 'easy-appointments/v1/appointment/' + event.id + url_sep + 'hash=' + event.hash + '&edit=yes&return_url=' + encodeURIComponent(window.location.href) + '&_wpnonce=' + wpApiSettings.nonce + '&width=100%&height=100%');" .
                "element.attr('title', '#' + event.id + ' - ' + _.escape(event.title));" .
            "}";
            
          }

        }
        $event_click_ajax = "";
        if (!empty($this->options->get_option_value('fullcalendar.manage_appointment.show')) && $current_user) {
            $ajaxurl = admin_url('admin-ajax.php');
            $event_click_ajax =
            "jQuery(document).on('submit', '#ea-appointment-edit-form', function (e) {" .
                "e.preventDefault();" .
                "var ajax_url = \"" . esc_js($ajaxurl) . "\";" .
                "const formData = jQuery(this).serialize();" .
                "jQuery.post(ajax_url, formData + '&action=ea_update_customer_data', function (res) {" .
                    "if (res.success) {" .
                        "alert('Updated successfully.');" .
                    "} else {" .
                        "alert('Failed to update.');" .
                    "}" .
                "});" .
            "});";

    
        }        

        $views_config = array(
            'month' => array('titleFormat' => (string) $raw_params['month_header_format']),
            'week'  => array('titleFormat' => (string) $raw_params['week_header_format']),
            'day'   => array('titleFormat' => (string) $raw_params['day_header_format']),
        );
        if ($raw_params['month_column_header_format'] !== null) {
            $views_config['month']['columnHeaderFormat'] = (string) $raw_params['month_column_header_format'];
        }
        if ($raw_params['week_column_header_format'] !== null) {
            $views_config['week']['columnHeaderFormat'] = (string) $raw_params['week_column_header_format'];
        }
        if ($raw_params['day_column_header_format'] !== null) {
            $views_config['day']['columnHeaderFormat'] = (string) $raw_params['day_column_header_format'];
        }
        if ($raw_params['list_header_format'] !== null) {
            $views_config['list'] = array('titleFormat' => (string) $raw_params['list_header_format']);
        }
        if ($raw_params['month_time_format'] !== null) {
            $views_config['month']['timeFormat'] = (string) $raw_params['month_time_format'];
        }
        if ($raw_params['week_time_format'] !== null) {
            $views_config['week']['timeFormat'] = (string) $raw_params['week_time_format'];
        }
        if ($raw_params['day_time_format'] !== null) {
            $views_config['day']['timeFormat'] = (string) $raw_params['day_time_format'];
        }
        if ($raw_params['list_time_format'] !== null) {
            if (!isset($views_config['list'])) {
                $views_config['list'] = array();
            }
            $views_config['list']['timeFormat'] = (string) $raw_params['list_time_format'];
        }
        $views_json = wp_json_encode($views_config);

        $extra_fc_props = '';
        $optional_string_formats = array(
            'column_header_format'  => 'columnHeaderFormat',
            'slot_label_format'     => 'slotLabelFormat',
            'list_day_format'       => 'listDayFormat',
            'day_popover_format'    => 'dayPopoverFormat',
            'title_range_separator' => 'titleRangeSeparator',
        );
        foreach ($optional_string_formats as $param_key => $fc_opt) {
            if ($raw_params[$param_key] !== null) {
                $extra_fc_props .= $fc_opt . ': ' . wp_json_encode((string) $raw_params[$param_key]) . ',';
            }
        }
        if ($raw_params['list_day_alt_format'] !== null) {
            $alt_val = trim((string) $raw_params['list_day_alt_format']);
            $alt_opt = in_array(strtolower($alt_val), array('0', 'false', 'no'), true) ? false : $alt_val;
            $extra_fc_props .= 'listDayAltFormat: ' . wp_json_encode($alt_opt) . ',';
        }
        if ($raw_params['display_event_time'] !== null) {
            $det_val = !in_array(strtolower(trim((string) $raw_params['display_event_time'])), array('0', 'false', 'no'), true);
            $extra_fc_props .= 'displayEventTime: ' . wp_json_encode($det_val) . ',';
        }

    $script_section =    
    "<script>" .
      "jQuery(document).ready(function() {" .

        "jQuery(document).on('click', '.ea-edit-appointment-icon', function (e) {" .
            "jQuery('.ea-edit-appointment-wrapper').show();" .
            "jQuery('#ea_event_popup').hide();" .
            "jQuery('.ea-edit-appointment-icon').hide();" .
        "});" .

        "jQuery(document).on('click', '.ea-cancel-edit', function (e) {" .
            "jQuery('.ea-edit-appointment-wrapper').hide();" .
            "jQuery('#ea_event_popup').show();" .
            "jQuery('.ea-edit-appointment-icon').show();" .
        "});" .

        "jQuery('#ea-calendar-color-map-{$id}').find('.status').hover(" .
            "function(event) {" .
                "var el = jQuery(event.target);" .
                "var classSelector = '.' + el.data('class');" .
                "jQuery('#ea-full-calendar-{$id}').find('.fc-event:not(' + classSelector + ')').animate({ opacity: 1/2 }, 200);" .
            "}," .
            "function(event){" .
                "jQuery('#ea-full-calendar-{$id}').find('.fc-event').animate({ opacity: 1 }, 100);" .
            "}" .
        ");" .

        "jQuery('#ea-full-calendar-{$id}').fullCalendar({" .
            "header: {" .
                "left: 'prev,next today'," .
                "center: 'title'," .
                "right: '{$code_params['views']}'" .
            "}," .
            "dayNamesShort: {$day_names_short_json}," .
            "dayNames: {$day_names_json}," .
            "monthNamesShort: {$month_names_short_json}," .
            "monthNames: {$month_names_json}," .
            "buttonText: {$button_text_json}," .
            "allDayText: {$all_day_text_json}," .
            "eventLimitText: {$event_limit_text_json}," .
            "noEventsMessage: {$no_events_msg_json}," .
            "views: {$views_json}," .
            "isRTL: {$is_rtl}," .
            "defaultView: '{$code_params['default_view']}'," .
            "showNonCurrentDates: false," .
            "timeFormat: " . wp_json_encode((string) $raw_params['time_format']) . "," .
            "{$extra_fc_props}" .
            "displayEventEnd: {$display_end_time}," .
            "weekNumbers: {$show_week_numbers}," .
            "firstDay: {$code_params['start_of_week']}," .
            "defaultDate: '{$code_params['default_date']}'," .
            "navLinks: true," .
            "editable: false," .
            "eventLimit: true," .
            "events: {" .
                "url: wpApiSettings.root + 'easy-appointments/v1/appointments'," .
                "type: 'GET'," .
                "data: {" .
                    "_wpnonce: wpApiSettings.nonce," .
                    "hide_cancelled: '{$code_params['hide_cancelled']}'," .
                    "{$location_param}" .
                    "{$service_param}" .
                    "{$worker_param}" .
                    "{$service_color}" .
                    "title_field: '{$code_params['title_field']}'," .
                "}," .
                "error: function() { console.log('there was an error while fetching events!'); }," .
                "textColor: 'white'" .
            "}," .
            "eventClick: function(calEvent, jsEvent, view) {}," .
            "eventRender: function(event, element) {" .
                "var statusMapping = {" .
                    "canceled: 'graffit'," .
                    "confirmed: 'darkgreen'," .
                    "pending: 'grape'," .
                    "reserved: 'darkblue'" .
                "};" .
                "element.addClass(statusMapping[event.status]);" .
                "{$event_click_link}" .
            "}" .
        "});" .

        "{$event_click_ajax}" .

      "});" .
    "</script>";


        // wp_add_inline_script( 'ea-full-calendar', $script_section);

        $statuses = $this->logic->getStatus();
        $status_label = __('Status', 'easy-appointments');

        $status_html =        
        '<div class="fc">' .
            '<div id="ea-calendar-color-map-' . $id . '" class="ea-calendar-color-map fc-view-container">' .
                '<div>' . $status_label . '</div>' .
                '<div data-class="grape" class="fc-event status grape">' . $statuses['pending'] . '</div>' .
                '<div data-class="darkgreen" class="fc-event status darkgreen">' . $statuses['confirmed'] . '</div>' .
                '<div data-class="darkblue" class="fc-event status darkblue">' . $statuses['reservation'] . '</div>' .
                '<div data-class="graffit" class="fc-event status graffit">' . $statuses['canceled'] . '</div>' .
            '</div>' .
        '</div>';


        // html and status legend
        $html = '<div id="ea-full-calendar-' . $id . '"></div>';

        $html .= "<style>{$customCss}</style>";
        if (!$service_color) {
            $html .= $status_html;
        }
        
        $script_section_clean = str_replace(
            array('<script>', '</script>'),
            '',
            $script_section
        );

        if (wp_script_is('ea-full-calendar', 'enqueued')) {
            wp_add_inline_script('ea-full-calendar', $script_section_clean, 'after');
        } else {
            $html .= $script_section;
        }

        return $html;
    }

    /**
     * Render Modern 2026 FullCalendar markup and config.
     *
     * @param string $id
     * @param string $ui_style
     * @param array  $params
     * @param string $customCss
     * @return string
     */
    protected function render_modern_calendar($id, $ui_style, $params, $customCss)
    {
        $wrap_id = 'ea-fc-modern-' . $id;
        $cal_id  = 'ea-full-calendar-' . $id;
        $dir_attr = ($params['rtl'] === '1') ? ' dir="rtl"' : '';

        $localized_defaults = $this->get_localized_defaults();
        $resolved_day_names_short   = $this->resolve_localized_list($params['day_names_short'], $localized_defaults['day_names_short']);
        $resolved_day_names         = $this->resolve_localized_list($params['day_names'], $localized_defaults['day_names']);
        $resolved_month_names_short = $this->resolve_localized_list($params['month_names_short'], $localized_defaults['month_names_short']);
        $resolved_month_names       = $this->resolve_localized_list($params['month_names'], $localized_defaults['month_names']);

        $resolved_buttons = $localized_defaults['button_labels'];
        if ($params['button_labels'] !== null && trim((string) $params['button_labels']) !== '') {
            $custom_buttons = array_map('trim', explode(',', (string) $params['button_labels']));
            foreach ($custom_buttons as $idx => $label) {
                if ($idx < 5 && $label !== '') {
                    $resolved_buttons[$idx] = $label;
                }
            }
        }
        $statuses = $this->logic->getStatus();
        $service_color = ($params['color'] === 'service');
        $data_scope = $this->get_calendar_data_scope();
        $show_filters = ($data_scope !== 'none');
        $filter_options = $this->get_scoped_filter_options($data_scope);

        $config = array(
            'wrapId'             => $wrap_id,
            'calId'              => $cal_id,
            'uiStyle'            => $ui_style,
            'dataScope'          => $data_scope,
            'showFilters'        => $show_filters,
            'location'           => $params['location'] !== null ? (string) $params['location'] : '',
            'service'            => $params['service'] !== null ? (string) $params['service'] : '',
            'worker'             => $params['worker'] !== null ? (string) $params['worker'] : '',
            'serviceColor'       => $service_color,
            'hideCancelled'      => (string) $params['hide_cancelled'],
            'titleField'         => (string) $params['title_field'],
            'defaultView'        => (string) $params['default_view'],
            'views'              => (string) $params['views'],
            'isRTL'              => ($params['rtl'] === '1'),
            'timeFormat'         => (string) $params['time_format'],
            'monthTimeFormat'    => $params['month_time_format'],
            'weekTimeFormat'     => $params['week_time_format'],
            'dayTimeFormat'      => $params['day_time_format'],
            'listTimeFormat'     => $params['list_time_format'],
            'displayEventEnd'    => !empty($params['display_event_end']),
            'weekNumbers'        => ($params['show_week'] === '1'),
            'firstDay'           => (int) $params['start_of_week'],
            'defaultDate'        => (string) $params['default_date'],
            'minDate'            => $params['min_date'],
            'maxDate'            => $params['max_date'],
            'monthHeaderFormat'       => (string) $params['month_header_format'],
            'weekHeaderFormat'        => (string) $params['week_header_format'],
            'dayHeaderFormat'         => (string) $params['day_header_format'],
            'listHeaderFormat'        => $params['list_header_format'],
            'columnHeaderFormat'      => $params['column_header_format'],
            'monthColumnHeaderFormat' => $params['month_column_header_format'],
            'weekColumnHeaderFormat'  => $params['week_column_header_format'],
            'dayColumnHeaderFormat'   => $params['day_column_header_format'],
            'slotLabelFormat'         => $params['slot_label_format'],
            'listDayFormat'           => $params['list_day_format'],
            'listDayAltFormat'        => ($params['list_day_alt_format'] !== null && in_array(strtolower(trim((string) $params['list_day_alt_format'])), array('0', 'false', 'no'), true)) ? false : $params['list_day_alt_format'],
            'dayPopoverFormat'        => $params['day_popover_format'],
            'titleRangeSeparator'     => $params['title_range_separator'],
            'displayEventTime'        => $params['display_event_time'] !== null ? !in_array(strtolower(trim((string) $params['display_event_time'])), array('0', 'false', 'no'), true) : null,
            'dayNamesShort'      => $resolved_day_names_short,
            'dayNames'           => $resolved_day_names,
            'monthNamesShort'    => $resolved_month_names_short,
            'monthNames'         => $resolved_month_names,
            'buttonText'         => array(
                'today' => $resolved_buttons[0],
                'month' => $resolved_buttons[1],
                'week'  => $resolved_buttons[2],
                'day'   => $resolved_buttons[3],
                'list'  => $resolved_buttons[4],
            ),
            'allDayText'         => __('all-day', 'easy-appointments'),
            'eventLimitText'     => __('more', 'easy-appointments'),
            'noEventsMessage'    => __('No events to display', 'easy-appointments'),
            'eventShow'          => !empty($this->options->get_option_value('fullcalendar.event.show')),
            'manageShow'         => !empty($this->options->get_option_value('fullcalendar.manage_appointment.show')),
            'currentUser'        => get_current_user_id(),
            'canManageAll'       => current_user_can('manage_options'),
            'ajaxUrl'            => admin_url('admin-ajax.php'),
            'locations'          => $filter_options['locations'],
            'workers'            => $filter_options['workers'],
            'services'           => $filter_options['services'],
            'statusLabels'       => array(
                'confirmed' => ucfirst($statuses['confirmed']),
                'pending'   => ucfirst($statuses['pending']),
                'reserved'  => ucfirst($statuses['reservation']),
                'canceled'  => ucfirst($statuses['canceled']),
                'expired'   => __('Expired', 'easy-appointments'),
                'abandoned' => __('Abandoned', 'easy-appointments'),
            ),
            'i18n'               => array(
                'allLocations' => __('All Locations', 'easy-appointments'),
                'allStaff'     => __('All Staff', 'easy-appointments'),
                'allServices'  => __('All Services', 'easy-appointments'),
                'loading'      => __('Loading appointment details...', 'easy-appointments'),
                'loadFailed'   => __('Failed to load appointment details.', 'easy-appointments'),
                'updatedOk'    => __('Updated successfully.', 'easy-appointments'),
                'updatedErr'   => __('Failed to update.', 'easy-appointments'),
                'close'        => __('Close', 'easy-appointments'),
            ),
        );

        $status_pills = array(
            'confirmed' => ucfirst($statuses['confirmed']),
            'pending'   => ucfirst($statuses['pending']),
            'reserved'  => ucfirst($statuses['reservation']),
        );
        if ((string) $params['hide_cancelled'] !== '1') {
            $status_pills['canceled'] = ucfirst($statuses['canceled']);
        }

        ob_start();
        ?>
        <div id="<?php echo esc_attr($wrap_id); ?>" class="ea-fc-modern ea-fc-theme-month"<?php echo $dir_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <div class="ea-fc-modern-head">
                <div class="ea-fc-modern-brand">
                    <span class="ea-fc-brand-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </span>
                    <span><?php esc_html_e('Booking Calendar', 'easy-appointments'); ?></span>
                </div>
                <div class="ea-fc-view-switcher"></div>
            </div>
            <div class="ea-fc-modern-toolbar">
                <div class="ea-fc-modern-nav">
                    <button type="button" class="ea-fc-btn ea-fc-nav-today"><?php echo esc_html($config['buttonText']['today']); ?></button>
                    <div class="ea-fc-nav-arrows">
                        <button type="button" class="ea-fc-btn ea-fc-btn-icon ea-fc-nav-prev" aria-label="<?php esc_attr_e('Previous', 'easy-appointments'); ?>">&lsaquo;</button>
                        <button type="button" class="ea-fc-btn ea-fc-btn-icon ea-fc-nav-next" aria-label="<?php esc_attr_e('Next', 'easy-appointments'); ?>">&rsaquo;</button>
                    </div>
                    <h2 class="ea-fc-modern-title"></h2>
                </div>
                <?php if ($show_filters) : ?>
                <div class="ea-fc-modern-controls">
                    <select class="ea-fc-filter-select ea-fc-filter-location" data-filter="location" aria-label="<?php esc_attr_e('Filter by location', 'easy-appointments'); ?>"></select>
                    <select class="ea-fc-filter-select ea-fc-filter-service" data-filter="service" aria-label="<?php esc_attr_e('Filter by service', 'easy-appointments'); ?>"></select>
                    <select class="ea-fc-filter-select ea-fc-filter-worker" data-filter="worker" aria-label="<?php esc_attr_e('Filter by staff', 'easy-appointments'); ?>"></select>
                    <div class="ea-fc-search-wrap">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="search" class="ea-fc-search-input" placeholder="<?php esc_attr_e('Search bookings...', 'easy-appointments'); ?>" aria-label="<?php esc_attr_e('Search bookings', 'easy-appointments'); ?>">
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php if (!$service_color && $show_filters) : ?>
                <div class="ea-fc-modern-subbar">
                    <div class="ea-fc-status-pills">
                        <?php foreach ($status_pills as $status_key => $status_text) : ?>
                            <button type="button" class="ea-fc-status-pill" data-status="<?php echo esc_attr($status_key); ?>">
                                <span class="ea-fc-dot ea-fc-dot-<?php echo esc_attr($status_key); ?>"></span>
                                <span class="ea-fc-status-label"><?php echo esc_html($status_text); ?></span>
                                <span class="ea-fc-status-count">0</span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="ea-fc-clear-filters" style="display:none;"><?php esc_html_e('Reset filters', 'easy-appointments'); ?></button>
                </div>
            <?php endif; ?>
            <div id="<?php echo esc_attr($cal_id); ?>" class="ea-fc-modern-grid"></div>
        </div>
        <?php if (!empty($customCss)) : ?>
            <style><?php echo wp_strip_all_tags($customCss); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style>
        <?php endif; ?>
        <?php
        $html = ob_get_clean();

        $init_js = 'jQuery(document).ready(function(){ if (window.EAModernFullCalendar) { window.EAModernFullCalendar.init(' . wp_json_encode($config) . '); } });';
        if (wp_script_is('ea-full-calendar-modern-js', 'enqueued')) {
            wp_add_inline_script('ea-full-calendar-modern-js', $init_js, 'after');
        } else {
            $html .= '<script>' . $init_js . '</script>';
        }

        return $html;
    }

    /**
     * Formatting JS values for Calendar
     *
     * @param $arrayString
     * @return string
     */
    protected function convert_csv_to_js_array_of_strings($arrayString)
    {
        $raw_array = explode(',', $arrayString);

        $wrapped_array = array_map(function($element) {
            return "'{$element}'";
        }, $raw_array);

        return '[' . implode(',', $wrapped_array) . ']';
    }
}