<?php

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Admin panel
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
class EAAdminPanel
{
    protected $compatibility_mode;

    /**
     * @var EAOptions
     */
    protected $options;

    /**
     * @var EALogic
     */
    protected $logic;

    /**
     * @var EADBModels
     */
    protected $models;

    /**
     * @var EADateTime
     */
    protected $datetime;

    /**
     * @var array
     */
    protected $customers = [];

    /**
     * @var string
     */
    protected $search = '';

    /**
     * @var int
     */
    protected $paged = 1;

    /**
     * @var int
     */
    protected $total_pages = 1;

    /**
     * EAAdminPanel constructor.
     * @param EAOptions $options
     * @param EALogic $logic
     * @param EADBModels $models
     * @param EADateTime $datetime
     */
    function __construct($options, $logic, $models, $datetime)
    {
        $this->options = $options;
        $this->logic = $logic;
        $this->models = $models;
        $this->datetime = $datetime;
    }

    /**
     * Init action callbacks
     */
    public function init()
    {
        // Hook for adding admin menus
        add_action('admin_menu', array($this, 'add_menu_pages'));
        add_action('admin_menu', array($this, 'my_booking_menu'));

        // Init action
        add_action('admin_init', array($this, 'init_scripts'));
        add_action('admin_init', array($this, 'easy_ea_init_polylang_register_strings'));
        //add_action( 'admin_enqueue_scripts', array( $this, 'init' ) );
    }

    function easy_ea_register_option_strings() {
        if ( function_exists( 'pll_register_string' ) ) {
            $options =  array(
                'trans.service'                 => 'Service',
                'trans.location'                => 'Location',
                'trans.worker'                  => 'Worker',
                'trans.service_option'          => 'Select Service',
                'trans.location_option'         => 'Select Location',
                'trans.worker_option'           => 'Select Worker',
                'trans.done_message'            => 'Done',
                'trans.submit_button_text'      => 'Submit',
                'trans.create_new_booking'      => 'Create New Booking',
                'trans.book-again'              => 'Book New Appointment',
                'trans.add-to-calendar'         => 'Add to Google Calendar',
                'pending.subject.email'         => 'New Reservation #id#',
                'pending.subject.visitor.email' => 'Reservation #id#',
                'gdpr.label'                    => 'By using this form you agree with the storage and handling of your data by this website.',
                'gdpr.message'                  => 'You need to accept the privacy checkbox',
            );
    
            foreach ( $options as $key => $value ) {
                $my_string = $this->options->get_option_value($key, $value);
                if ( ! empty( $my_string ) ) {
                    $this->easy_ea_polylang_register_strings( $my_string );
                }
            }
        }

    }



    function easy_ea_polylang_register_strings( $my_string ) {
        if ( function_exists( 'pll_register_string' ) ) {
            pll_register_string(
                'ea_label_' . md5( $my_string ), // unique key
                $my_string,
                'Easy Appointments'
            );
        }
    }

    public function easy_ea_init_polylang_register_strings() {
        $this->easy_ea_register_option_strings();
        $rows = $this->models->get_all_rows("ea_meta_fields", array(), array('position' => 'ASC'));
        $rows = apply_filters( 'easy_ea_form_rows', $rows);
        foreach ( $rows as $row ) {
            if ( ! empty( $row->label ) ) {
                $this->easy_ea_polylang_register_strings( $row->label );
                if ( function_exists( 'pll__' ) ) {
                    $row->label = esc_html( pll__( $row->label ) );
                } else {
                    $row->label = esc_html( $row->label );
                }
            }
        }
    }
    public function my_booking_menu() {

        if (!is_user_logged_in()) {
            return;
        }
        if (current_user_can('manage_options')) {
            return;
        }

        if (!empty($this->options->get_option_value('fullcalendar.my_booking'))) {

            add_menu_page(
                esc_html__('My Bookings', 'easy-appointments'),
                esc_html__('My Bookings', 'easy-appointments'),
                'read',
                'my-bookings',
                array($this, 'render_my_bookings_page'),
                'dashicons-calendar-alt',
                30
            );
        }
    }

    public function render_my_bookings_page() {
        global $wpdb;

        $current_user = wp_get_current_user();

        if (!$current_user || !$current_user->ID) {
            echo '<div class="wrap"><p>' . esc_html__('User not found.', 'easy-appointments') . '</p></div>';
            return;
        }

        $user_id = (int) $current_user->ID;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only filter parameter.
        $filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : 'upcoming';

        if ( ! in_array( $filter, array( 'upcoming', 'past' ), true ) ) {
            $filter = 'upcoming';
        }

        $today = current_time('Y-m-d');

        // ===== PAGINATION =====
        $per_page = 10;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination parameter.
        $paged    = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
        $offset   = ( $paged - 1 ) * $per_page;

        $cache_key = 'ea_booking_total_' . md5( $user_id . '|' . $filter . '|' . $today );

        $total = wp_cache_get( $cache_key, 'easy_appointments' );

        if ( false === $total ) {
            if ( 'past' === $filter ) {
                $sql = $wpdb->prepare(
                    "SELECT COUNT(*)
                    FROM {$wpdb->prefix}ea_appointments a
                    WHERE a.user = %d
                    AND a.date < %s",
                    $user_id,
                    $today
                );
            } else {
                $sql = $wpdb->prepare(
                    "SELECT COUNT(*)
                    FROM {$wpdb->prefix}ea_appointments a
                    WHERE a.user = %d
                    AND a.date >= %s",
                    $user_id,
                    $today
                );
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Querying plugin custom table.
            $total = (int) $wpdb->get_var( $sql );

            wp_cache_set( $cache_key, $total, 'easy_appointments', HOUR_IN_SECONDS );
        }

        $total_pages = ceil($total / $per_page);

        // ===== FETCH DATA =====
        if ( 'past' === $filter ) {

            $sql = $wpdb->prepare(
                "SELECT
                    a.id,
                    a.date,
                    a.start,
                    a.end,
                    a.status,
                    s.name AS service_name,
                    l.name AS location_name,
                    st.name AS staff_name
                FROM {$wpdb->prefix}ea_appointments a
                LEFT JOIN {$wpdb->prefix}ea_services s ON s.id = a.service
                LEFT JOIN {$wpdb->prefix}ea_locations l ON l.id = a.location
                LEFT JOIN {$wpdb->prefix}ea_staff st ON st.id = a.worker
                WHERE a.user = %d
                AND a.date < %s
                ORDER BY a.date DESC
                LIMIT %d OFFSET %d",
                $user_id,
                $today,
                $per_page,
                $offset
            );

        } else {

            $sql = $wpdb->prepare(
                "SELECT
                    a.id,
                    a.date,
                    a.start,
                    a.end,
                    a.status,
                    s.name AS service_name,
                    l.name AS location_name,
                    st.name AS staff_name
                FROM {$wpdb->prefix}ea_appointments a
                LEFT JOIN {$wpdb->prefix}ea_services s ON s.id = a.service
                LEFT JOIN {$wpdb->prefix}ea_locations l ON l.id = a.location
                LEFT JOIN {$wpdb->prefix}ea_staff st ON st.id = a.worker
                WHERE a.user = %d
                AND a.date >= %s
                ORDER BY a.date ASC
                LIMIT %d OFFSET %d",
                $user_id,
                $today,
                $per_page,
                $offset
            );
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared -- Querying plugin custom table.
        $appointments = $wpdb->get_results( $sql );

        echo '<div class="wrap">';
        echo '<h1>' . esc_html__('My Bookings', 'easy-appointments') . '</h1>';

        // ===== FILTER BUTTONS =====
        echo '<div style="margin-bottom:15px;">';
        echo '<a class="button ' . ($filter === 'upcoming' ? 'button-primary' : '') . '" href="?page=my-bookings&filter=upcoming">' . esc_html__('Upcoming', 'easy-appointments') . '</a> ';
        echo '<a class="button ' . ($filter === 'past' ? 'button-primary' : '') . '" href="?page=my-bookings&filter=past">' . esc_html__('Past', 'easy-appointments') . '</a>';
        echo '</div>';

        

        echo '<table class="widefat striped">';
        echo '<thead>
                <tr>
                    <th>' . esc_html__('Date', 'easy-appointments') . '</th>
                    <th>' . esc_html__('Time', 'easy-appointments') . '</th>
                    <th>' . esc_html__('Service', 'easy-appointments') . '</th>
                    <th>' . esc_html__('Location', 'easy-appointments') . '</th>
                    <th>' . esc_html__('Employee', 'easy-appointments') . '</th>
                    <th>' . esc_html__('Status', 'easy-appointments') . '</th>
                </tr>
            </thead>
            <tbody>';

        if (empty($appointments)) {
            echo '<tr>
                    <td colspan="6">' . esc_html__('No bookings found.', 'easy-appointments') . '</td>';
            echo '</tr>';
            echo '</tbody></table>';
            return;
        }

        foreach ($appointments as $a) {
            echo '<tr>
                    <td>' . esc_html($a->date) . '</td>
                    <td>' . esc_html($a->start . ' - ' . $a->end) . '</td>
                    <td>' . esc_html($a->service_name ?: '-') . '</td>
                    <td>' . esc_html($a->location_name ?: '-') . '</td>
                    <td>' . esc_html($a->staff_name ?: '-') . '</td>
                    <td>' . esc_html(ucfirst($a->status)) . '</td>
                </tr>';
        }

        echo '</tbody></table>';
        if ($total_pages > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';

            for ($i = 1; $i <= $total_pages; $i++) {
                $class = ( $i == $paged ) ? 'button button-primary' : 'button';

                $url = add_query_arg(
                    array(
                        'page'   => 'my-bookings',
                        'filter' => $filter,
                        'paged'  => absint( $i ),
                    ),
                    admin_url( 'admin.php' )
                );

                echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $i ) . '</a> ';
            }

            echo '</div></div>';
        }

        echo '</div>';
    }




    public function handle_update_customer_ajax() {
        if ( ! current_user_can('manage_options') ) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }
        global $wpdb;
        check_ajax_referer('ea_customer_edit', 'ea_nonce');

        $table = $wpdb->prefix . 'ea_customers';
        if ( ! isset( $_POST['id'] ) ) {
            wp_send_json_error(
                array( 'message' => esc_html__( 'Missing ID.', 'easy-appointments' ) ),
                400
            );
        }

        $id = intval( wp_unslash( $_POST['id'] ) );
        $data = array(
            'name'    => isset( $_POST['name'] )
                ? sanitize_text_field( wp_unslash( $_POST['name'] ) )
                : '',

            'email'   => isset( $_POST['email'] )
                ? sanitize_email( wp_unslash( $_POST['email'] ) )
                : '',

            'mobile'  => isset( $_POST['mobile'] )
                ? sanitize_text_field( wp_unslash( $_POST['mobile'] ) )
                : '',

            'address' => isset( $_POST['address'] )
                ? sanitize_text_field( wp_unslash( $_POST['address'] ) )
                : '',
        );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $updated = $wpdb->update($table, $data, ['id' => $id]);
        if ($updated !== false) {
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    public function handle_insert_customer_ajax() {
        if ( ! current_user_can('manage_options') ) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }
        check_ajax_referer('ea_customer_edit', 'ea_nonce');

        $name    = isset($_POST['name'])    ? sanitize_text_field(wp_unslash($_POST['name']))    : '';
        $email   = isset($_POST['email'])   ? sanitize_email(wp_unslash($_POST['email']))        : '';
        $mobile  = isset($_POST['mobile'])  ? sanitize_text_field(wp_unslash($_POST['mobile']))  : '';
        $address = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';


        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $inserted = $wpdb->insert("{$wpdb->prefix}ea_customers", [
            'name'    => $name,
            'email'   => $email,
            'mobile'  => $mobile,
            'address' => $address,
        ]);

        if ($inserted) {
            wp_send_json_success();
        } else {
            wp_send_json_error();
        }
    }


    /**
     * Init of admin page
     */
    public function init_scripts()
    {
        // admin panel script
        wp_register_script(
            'ea-compatibility-mode',
            EA_PLUGIN_URL . 'js/backbone.sync.fix.js',
            array('backbone'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // admin panel script
        wp_register_script(
            'time-picker-i18n',
            EA_PLUGIN_URL . 'js/libs/jquery-ui-timepicker-addon-i18n.js',
            array('jquery', 'time-picker'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // admin panel script
        wp_register_script(
            'time-picker',
            EA_PLUGIN_URL . 'js/libs/jquery-ui-timepicker-addon.js',
            array('jquery', 'jquery-ui-datepicker'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // admin panel script
        wp_register_script(
            'jquery-chosen',
            EA_PLUGIN_URL . 'js/libs/chosen.jquery.min.js',
            array('jquery'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // vacation panel script
        wp_register_script(
            'ea-admin-bundle',
            EA_PLUGIN_URL . 'js/bundle.js',
            array('jquery', 'wp-api', 'wp-i18n'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // vacation style
        wp_register_style(
            'ea-admin-bundle-css',
            EA_PLUGIN_URL . 'css/theme/main.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        // admin panel script
        wp_register_script(
            'ea-settings',
            EA_PLUGIN_URL . 'js/admin.prod.js',
            array(
                'jquery',
                'moment',
                'jquery-ui-datepicker',
                'ea-datepicker-localization',
                'time-picker',
                'backbone',
                'underscore',
                'jquery-ui-sortable',
                'jquery-chosen',
                'wp-api',
                'thickbox'
            ),
            file_exists(EA_JS_DIR . 'admin.prod.js') ? filemtime(EA_JS_DIR . 'admin.prod.js') : EASY_APPOINTMENTS_VERSION,
            true
        );

        // appointments panel script
        wp_register_script(
            'ea-appointments',
            EA_PLUGIN_URL . 'js/settings.prod.js',
            array(
                'jquery',
                'moment',
                'jquery-ui-datepicker',
                'ea-datepicker-localization',
                'time-picker',
                'backbone',
                'wp-api',
                'underscore'
            ),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // report panel script
        wp_register_script(
            'ea-report',
            EA_PLUGIN_URL . 'js/report.prod.js',
            array('jquery', 'time-picker', 'ea-datepicker-localization', 'backbone', 'underscore', 'wp-api'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        wp_register_script(
            'ea-datepicker-localization',
            EA_PLUGIN_URL . 'js/libs/jquery-ui-i18n.min.js',
            array('jquery'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        wp_register_script(
            'ea-tinymce',
            EA_PLUGIN_URL . 'js/libs/mce.plugin.code.min.js',
            array('tinymce_js'),
            EASY_APPOINTMENTS_VERSION,
            true
        );

        // admin style
        wp_register_style(
            'ea-admin-css',
            EA_PLUGIN_URL . 'css/admin.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        // admin style
        wp_register_style(
            'jquery-chosen',
            EA_PLUGIN_URL . 'css/chosen.min.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );


        // report style
        wp_register_style(
            'ea-report-css',
            EA_PLUGIN_URL . 'css/report.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        // admin style
        wp_register_style(
            'ea-admin-awesome-css',
            EA_PLUGIN_URL . 'css/font-awesome.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        // admin style
        wp_register_style(
            'time-picker',
            EA_PLUGIN_URL . 'css/jquery-ui-timepicker-addon.css',
            array(),
            EASY_APPOINTMENTS_VERSION
        );

        wp_register_style(
            'jquery-style',
            EA_PLUGIN_URL . 'css/jquery-ui.css',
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

    public function user_capability_callback($default_capability, $menu_slug) {
        return apply_filters('easy-appointments-user-menu-capabilities', $default_capability, $menu_slug);
    }

    /**
     * Adds required JS
     */
    public function add_settings_js()
    {
        $this->compatibility_mode = $this->options->get_option_value('compatibility.mode', 0);

        if (!empty($this->compatibility_mode)) {
            wp_enqueue_script('ea-compatibility-mode');
        }

        // we need tinyMce for WYSIWYG editor
        wp_enqueue_script(
            'tinymce_js',
            includes_url( 'js/tinymce/' ) . 'wp-tinymce.php',
            array( 'jquery' ),
            EASY_APPOINTMENTS_VERSION,
            true
        );
        wp_enqueue_script('ea-tinymce');
        wp_enqueue_style('ea-editor-style', includes_url('/css/editor.min.css'),array(), EASY_APPOINTMENTS_VERSION, true);

//        wp_enqueue_script( 'time-picker-i18n' );
        wp_enqueue_script('ea-settings');

        wp_enqueue_style('ea-admin-css');
        wp_enqueue_style('jquery-style');
        wp_enqueue_style('time-picker');
        wp_enqueue_style('ea-admin-awesome-css');
        wp_enqueue_style('thickbox');
        wp_enqueue_style('jquery-chosen');
        wp_enqueue_style('ea-admin-fonts-css');

        $this->localize_ea_obj('ea-settings');
        // style editor
    }

    /**
     * Localize shared AJAX URL and security nonce onto an admin script handle.
     *
     * @param string $handle Script handle.
     */
    protected function localize_ea_obj($handle)
    {
        $object_name = array(
            'ajax_url'          => admin_url( 'admin-ajax.php' ),
            'ea_security_nonce' => wp_create_nonce('ea_ajax_check_nonce'),
        );
        $object_name = apply_filters('easy_ea_localize_filter', $object_name, 'ea_obj');

        wp_localize_script($handle, 'ea_obj', $object_name);
    }

    /**
     * Adds required JS
     */
    public function add_appointments_js()
    {
        $this->compatibility_mode = $this->options->get_option_value('compatibility.mode', 0);

        if (!empty($this->compatibility_mode)) {
            wp_enqueue_script('ea-compatibility-mode');
        }

        wp_enqueue_script('ea-appointments');
        $this->localize_ea_obj('ea-appointments');
        wp_enqueue_style('ea-admin-css');
        wp_enqueue_style('jquery-style');
        wp_enqueue_style('time-picker');
        wp_enqueue_style('ea-admin-awesome-css');
    }
    /**
     * Customer required JS
     */
    public function add_customer_js()
    {
        $this->compatibility_mode = $this->options->get_option_value('compatibility.mode', 0);

        if (!empty($this->compatibility_mode)) {
            wp_enqueue_script('ea-compatibility-mode');
        }

        wp_enqueue_script('ea-appointments');
        $this->localize_ea_obj('ea-appointments');
        wp_enqueue_style('ea-admin-css');
        wp_enqueue_style('jquery-style');
        wp_enqueue_style('time-picker');
        wp_enqueue_style('ea-admin-awesome-css');
    }

    /**
     * JS for report admin page
     */
    public function add_report_js()
    {
        if (!empty($this->compatibility_mode)) {
            wp_enqueue_script('ea-compatibility-mode');
        }

        wp_enqueue_script('ea-report');
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_style('ea-admin-awesome-css');
        wp_enqueue_style('ea-report-css');
        wp_enqueue_style('jquery-style');
        wp_enqueue_style('ea-admin-fonts-css');
    }

    /**
     * create menu structure
     */
    public function add_menu_pages()
    {
        // IMPORTANT: the new-ui/*.php classes (EA_Appointments_New_UI etc.)
        // all attach their own submenus to this same top-level slug via
        // add_submenu_page(self::PARENT_SLUG, ...), so the top-level menu
        // itself must always be registered, in both UI modes - only the
        // classic-only submenus below get skipped in "new" UI mode.
        $new_ui = class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui();

        // top_level_menu
        add_menu_page(
            'Appointments',
            'Appointments',
            $this->user_capability_callback('manage_options', 'easy_app_top_level'),
            'easy_app_top_level',
            array($this, 'top_level_appointments'),
            'dashicons-calendar-alt',
            '26'
        );

        // Rename first / landing page. Always routes through
        // top_level_appointments() - that method itself checks the UI
        // mode and delegates to EA_Appointments_New_UI::render_page()
        // when new UI mode is active, so this single entry point can't
        // get out of sync with the mode.
        $page_app_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Appointments', 'easy-appointments'),
            __('Appointments', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_top_level'),
            'easy_app_top_level',
            array($this, 'top_level_appointments')
        );

        if ($new_ui) {
            // Register Reports submenus at priority 20 so they load in the correct sequence.
            add_action('admin_menu', array($this, 'add_reports_menu_new_ui'), 20);
            return;
        }

        // locations page
        $page_location_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Locations', 'easy-appointments'),
            '1. ' . __('Locations', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_locations'),
            'easy_app_locations',
            array($this, 'locations_page')
        );

        // services
        $page_services_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Services', 'easy-appointments'),
            '2. ' . __('Services', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_services'),
            'easy_app_services',
            array($this, 'services_page')
        );

        // Workers
        $page_worker_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Employees', 'easy-appointments'),
            '3. ' . __('Employees', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_workers'),
            'easy_app_workers',
            array($this, 'workers_page')
        );

        // connections
        $page_connections_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Connections', 'easy-appointments'),
            '4. ' . __('Connections', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_connections'),
            'easy_app_connections',
            array($this, 'connections_page')
        );

        // Publish
        $page_connections_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Publish', 'easy-appointments'),
            '5. ' . __('Publish', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_publish'),
            'easy_app_publish',
            array($this, 'publish_page')
        );
        
        // customer
        $page_customer_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Customers', 'easy-appointments'),
            __('Customers', 'easy-appointments'),
            'manage_options', // Ensure admin access
            'easy_app_customer',
            array($this, 'customer_page')
        );
        

        // settings
        $page_settings_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Settings', 'easy-appointments'),
            __('Settings', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_settings'),
            'easy_app_settings',
            array($this, 'top_settings_menu')
        );

        // vacation page
        $page_vacation_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Tools', 'easy-appointments'),
            __('Tools', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_tools'),
            'easy_app_tools',
            array($this, 'tools_page')
        );

        // vacation page
        $page_vacation_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Vacation', 'easy-appointments'),
            __('Vacation', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_vacation'),
            'easy_app_vacation',
            array($this, 'vacation_page')
        );

        // Overview - report
        $page_new_report_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Reports', 'easy-appointments'),
            __('Reports', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_new_reports'),
            'easy_app_new_reports',
            array($this, 'new_reports_page')
        );

        // Customer Feedback
        $this->register_feedback_submenu();

        // Overview - report
        $page_report_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Reports (Legacy)', 'easy-appointments'),
            __('Reports (Legacy)', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_reports'),
            'easy_app_reports',
            array($this, 'reports_page')
        );

        // Overview - report
        $page_new_report_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Help & Support', 'easy-appointments'),
            __('Help & Support', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_help_suppport'),
            'easy_app_help_suppport',
            array($this, 'easy_app_help_support')
        );
         // Premium Extension
        if (! is_plugin_active( 'easy-appointments-connect/main.php' ) ) {
            $page_vacation_suffix = add_submenu_page(
                'easy_app_top_level',
                __('Premium Extensions', 'easy-appointments'),
                '<span id="ea-premium-extension-link">'.__('Premium Extensions', 'easy-appointments').'</span>',
                $this->user_capability_callback('manage_options', 'easy_app_vacation'),
                'https://easy-appointments.com#buyextension'
            );
        }

        add_action('load-' . $page_settings_suffix, array($this, 'add_settings_js'));
        add_action('load-' . $page_app_suffix, array($this, 'add_appointments_js'));
        add_action('load-' . $page_report_suffix, array($this, 'add_report_js'));
        add_action('load-' . $page_customer_suffix, array($this, 'add_customer_js'));
    }

    public function easy_app_help_support()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['rest_url_fullcalendar'] = EasyEAApiFullCalendar::get_url();
        $settings['export_tags_list'] = $this->models->get_all_tags_for_template();
        $settings['saved_tags_list'] = get_option('ea_excel_columns', '');

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

        // $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments');
        }

        require_once EA_SRC_DIR . 'templates/help-and-support.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of appointments admin page
     */
    public function top_level_appointments()
    {
        // This is the plugin's main-menu landing page. Delegate straight
        // to the New UI's Appointments screen when new UI mode is active,
        // so the landing page always matches the currently selected mode.
        if (
            class_exists('EA_UI_Switcher')
            && EA_UI_Switcher::is_new_ui()
            && class_exists('EA_Appointments_New_UI')
        ) {
            EA_Appointments_New_UI::render_page();
            return;
        }

        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        $settings = $this->options->get_options();
        $data_vacation = $this->options->get_option_value('vacations', '[]');

        $settings['date_format'] = $this->datetime->convert_to_moment_format(get_option('date_format', 'F j, Y'));

        $settings['trans.loading-table'] = __('Loading table...', 'easy-appointments');
        $settings['trans.error-refresh'] = __('Error, try refresh again.', 'easy-appointments');
        $settings['trans.confirm-appointment-title'] = __('Confirm Appointment', 'easy-appointments');
        /* translators: %s: Appointment ID */
        $settings['trans.confirm-appointment-msg'] = __('Are you sure you want to mark appointment #%s as confirmed?', 'easy-appointments');
        $settings['trans.confirm'] = __('Confirm', 'easy-appointments');
        $settings['trans.cancel-appointment-title'] = __('Cancel Appointment', 'easy-appointments');
        /* translators: %s: Appointment ID */
        $settings['trans.cancel-appointment-msg'] = __('Are you sure you want to cancel appointment #%s?', 'easy-appointments');
        $settings['trans.cancel-appointment'] = __('Cancel Appointment', 'easy-appointments');
        $settings['trans.cancel'] = __('Cancel', 'easy-appointments');
        $settings['trans.are-you-sure'] = __('Are you sure?', 'easy-appointments');

        wp_localize_script('ea-appointments', 'ea_settings', $settings);
        wp_localize_script('ea-appointments', 'ea_vacations', json_decode($data_vacation));
        // wp_localize_script('ea-appointments', 'ea_app_status', $this->logic->getStatus());
                // Provide status list for appointments page. If EA Client Portal plugin
        // is active and current user is Administrator or Employee, limit the
        // statuses to only Confirmed and Cancelled (simpler dropdown for portal).
        $statuses = $this->logic->getStatus();

        if ( ! function_exists( 'is_plugin_active' ) ) {
            if ( file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
                include_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
        }

        if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'ea-client-portal/ea-client-portal.php' ) ) {
            // Only limit statuses for EA Client Portal employee users.
            if ( function_exists( 'ea_is_employee' ) && ea_is_employee() ) {
                $statuses = array(
                    'canceled'  => __('cancelled', 'easy-appointments'),
                    'confirmed' => __('confirmed', 'easy-appointments'),
                );
            }
        }

        wp_localize_script('ea-appointments', 'ea_app_status', apply_filters('easy_ea_client_portal_appointment_statuses', $statuses));

        wp_localize_script('ea-appointments', 'ea_connections', $this->models->get_connections_combinations());

        $screen = get_current_screen();
        if ($screen) {
            $screen->add_help_tab(array(
                'id'    => 'easyapp_settings_help'
            , 'title'   => 'Appointments manager'
            , 'content' => '<p>Use filter for date to reduce output results for appointments. You can filter by <b>location</b>, <b>service</b>, <b>worker</b>, <b>status</b> and <b>date</b>.</p>'
            ));

            $screen->set_help_sidebar('<a href="https://easy-appointments.com/documentation/">More info!</a>');
        }

        require_once EA_SRC_DIR . 'templates/appointments.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.sorted.tpl.php';
    }

    /**
     * Register Reports submenus for the New UI to keep reports menu in both UIs
     */
    public function add_reports_menu_new_ui()
    {
        // new reports page
        add_submenu_page(
            'easy_app_top_level',
            __('Reports', 'easy-appointments'),
            __('Reports', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_new_reports'),
            'easy_app_new_reports',
            array($this, 'new_reports_page')
        );

        // reports page
        $page_report_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Reports (Legacy)', 'easy-appointments'),
            __('Reports (Legacy)', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_reports'),
            'easy_app_reports',
            array($this, 'reports_page')
        );

        $this->register_feedback_submenu();

        add_action('load-' . $page_report_suffix, array($this, 'add_report_js'));
    }

    /**
     * Register the Customer Feedback page route while keeping its menu item hidden when disabled.
     */
    protected function register_feedback_submenu()
    {
        $page_feedback_suffix = add_submenu_page(
            'easy_app_top_level',
            __('Customer Feedback', 'easy-appointments'),
            __('Customer Feedback', 'easy-appointments'),
            $this->user_capability_callback('manage_options', 'easy_app_feedback'),
            'easy_app_feedback',
            array($this, 'feedback_page')
        );

        if ((string) $this->options->get_option_value('feedback.enabled', '0') !== '1') {
            remove_submenu_page('easy_app_top_level', 'easy_app_feedback');
        }

        if ($page_feedback_suffix) {
            add_action('load-' . $page_feedback_suffix, array($this, 'add_feedback_js'));
        }
    }

    /**
     * Enqueue styles and scripts for the Customer Feedback admin page
     */
    public function add_feedback_js()
    {
        $base_dir = EA_PLUGIN_DIR . 'new-ui/assets/';
        $base_url = EA_PLUGIN_URL . 'new-ui/assets/';
        $is_old_ui = !class_exists('EA_UI_Switcher') || EA_UI_Switcher::is_old_ui();

        $feedback_js_file = $base_dir . 'js/feedback.js';
        $feedback_js_ver  = file_exists($feedback_js_file) ? filemtime($feedback_js_file) : EASY_APPOINTMENTS_VERSION;

        if ($is_old_ui) {
            wp_enqueue_style('ea-admin-awesome-css');
            wp_enqueue_style('ea-admin-css');

            wp_enqueue_script(
                'ea-new-feedback-ui',
                $base_url . 'js/feedback.js',
                array('jquery'),
                $feedback_js_ver,
                true
            );
        } else {
            $manage_css_file   = $base_dir . 'css/manage.css';
            $feedback_css_file = $base_dir . 'css/feedback.css';
            $common_js_file    = $base_dir . 'js/common.js';

            $manage_css_ver   = file_exists($manage_css_file) ? filemtime($manage_css_file) : EASY_APPOINTMENTS_VERSION;
            $feedback_css_ver = file_exists($feedback_css_file) ? filemtime($feedback_css_file) : EASY_APPOINTMENTS_VERSION;
            $common_js_ver    = file_exists($common_js_file) ? filemtime($common_js_file) : EASY_APPOINTMENTS_VERSION;

            wp_enqueue_style(
                'ea-new-manage-ui',
                $base_url . 'css/manage.css',
                array(),
                $manage_css_ver
            );

            wp_enqueue_style(
                'ea-new-feedback-ui',
                $base_url . 'css/feedback.css',
                array('ea-new-manage-ui'),
                $feedback_css_ver
            );

            wp_enqueue_script(
                'ea-new-common-ui',
                $base_url . 'js/common.js',
                array('jquery'),
                $common_js_ver,
                true
            );

            wp_enqueue_script(
                'ea-new-feedback-ui',
                $base_url . 'js/feedback.js',
                array('jquery', 'ea-new-common-ui'),
                $feedback_js_ver,
                true
            );
        }

        wp_localize_script('ea-new-feedback-ui', 'eaNewFeedbackUI', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('ea_feedback_admin'),
            'i18n'    => array(
                'delete'                => esc_html__('Delete', 'easy-appointments'),
                'cancel'                => esc_html__('Cancel', 'easy-appointments'),
                'deleteTitle'           => esc_html__('Delete Feedback', 'easy-appointments'),
                'deleteSelectedTitle'   => esc_html__('Delete Feedback', 'easy-appointments'),
                'confirmDelete'         => esc_html__('Are you sure you want to delete this feedback entry?', 'easy-appointments'),
                /* translators: %d: number of feedback entries */
                'confirmDeleteSelected' => esc_html__('Delete %d selected feedback entries?', 'easy-appointments'),
                'deletedSuccess'        => esc_html__('Feedback deleted successfully.', 'easy-appointments'),
                'genericError'          => esc_html__('Something went wrong. Please try again.', 'easy-appointments'),
                'noResults'             => esc_html__('No customer feedback found.', 'easy-appointments'),
                /* translators: 1: first item number, 2: last item number, 3: total feedback entries */
                'showingRange'          => esc_html__('Showing %1$d–%2$d of %3$d entries', 'easy-appointments'),
                /* translators: %d: total feedback entries */
                'showingSingle'         => esc_html__('Showing %d entry', 'easy-appointments'),
            ),
        ));
    }

    /**
     * Collect query data and summary stats for the Customer Feedback admin page.
     *
     * @return array
     */
    protected function get_feedback_page_data()
    {
        global $wpdb;
        $feedback_table  = $wpdb->prefix . 'ea_feedback';
        $charset_collate = $wpdb->get_charset_collate();

        // Ensure table exists before querying
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $feedback_table)) !== $feedback_table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
            $sql = "CREATE TABLE {$feedback_table} (
                id int(11) NOT NULL AUTO_INCREMENT,
                appointment_id int(11) DEFAULT NULL,
                user_id int(11) DEFAULT NULL,
                customer_email varchar(255) DEFAULT NULL,
                customer_name varchar(255) DEFAULT NULL,
                service_id int(11) DEFAULT NULL,
                worker_id int(11) DEFAULT NULL,
                location_id int(11) DEFAULT NULL,
                rating tinyint(1) NOT NULL,
                comment text DEFAULT NULL,
                created datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY feedback_user (user_id),
                KEY feedback_email (customer_email),
                KEY feedback_app (appointment_id)
            ) {$charset_collate};";

            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
            dbDelta($sql);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $rating_filter = isset($_GET['rating']) ? absint(wp_unslash($_GET['rating'])) : 0;
        if ($rating_filter < 1 || $rating_filter > 5) {
            $rating_filter = 0;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $sort_by = isset($_GET['sortBy']) ? sanitize_key(wp_unslash($_GET['sortBy'])) : 'id';
        $allowed_sort_columns = array(
            'id'      => 'f.id',
            'rating'  => 'f.rating',
            'created' => 'f.created',
        );
        if (!array_key_exists($sort_by, $allowed_sort_columns)) {
            $sort_by = 'id';
        }
        $order_column = $allowed_sort_columns[$sort_by];

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $sort_dir = (isset($_GET['sortDir']) && strtoupper(sanitize_text_field(wp_unslash($_GET['sortDir']))) === 'ASC') ? 'ASC' : 'DESC';

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged            = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
        $allowed_per_page = array(10, 25, 50, 100);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $per_page         = isset($_GET['per_page']) ? absint(wp_unslash($_GET['per_page'])) : 10;
        if (!in_array($per_page, $allowed_per_page, true)) {
            $per_page = 10;
        }
        $offset = ($paged - 1) * $per_page;

        // Stats summary
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $stats = $wpdb->get_row("SELECT COUNT(*) AS total_count, COALESCE(AVG(rating), 0) AS avg_rating FROM {$wpdb->prefix}ea_feedback");

        $where_clauses = array();
        $where_args    = array();

        if ($rating_filter > 0) {
            $where_clauses[] = 'f.rating = %d';
            $where_args[]    = $rating_filter;
        }

        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where_clauses[] = '(f.customer_name LIKE %s OR f.customer_email LIKE %s OR f.comment LIKE %s OR s.name LIKE %s OR w.name LIKE %s OR l.name LIKE %s OR CAST(f.appointment_id AS CHAR) LIKE %s OR CAST(f.id AS CHAR) LIKE %s)';
            $where_args      = array_merge($where_args, array($like, $like, $like, $like, $like, $like, $like, $like));
        }

        $where_sql = !empty($where_clauses) ? ' WHERE ' . implode(' AND ', $where_clauses) : '';

        $joins_sql = "LEFT JOIN {$wpdb->prefix}ea_services s ON s.id = f.service_id
            LEFT JOIN {$wpdb->prefix}ea_staff w ON w.id = f.worker_id
            LEFT JOIN {$wpdb->prefix}ea_locations l ON l.id = f.location_id";

        $count_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ea_feedback f {$joins_sql} {$where_sql}";
        if (!empty($where_args)) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $count_sql = $wpdb->prepare($count_sql, $where_args);
        }
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $filtered_total = (int) $wpdb->get_var($count_sql);
        $total_pages    = max(1, (int) ceil($filtered_total / $per_page));
        if ($paged > $total_pages) {
            $paged  = $total_pages;
            $offset = ($paged - 1) * $per_page;
        }

        $list_sql = "SELECT f.*, s.name AS service_name, w.name AS worker_name, l.name AS location_name
            FROM {$wpdb->prefix}ea_feedback f
            {$joins_sql}
            {$where_sql}
            ORDER BY {$order_column} {$sort_dir}
            LIMIT %d OFFSET %d";
        $query_args = array_merge($where_args, array($per_page, $offset));
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results($wpdb->prepare($list_sql, $query_args));

        $is_enabled    = ((string) $this->options->get_option_value('feedback.enabled', '0') === '1');
        $settings_slug = (class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui()) ? 'easy_app_settings_new' : 'easy_app_settings';

        return array(
            'rows'           => is_array($rows) ? $rows : array(),
            'rating_filter'  => $rating_filter,
            'search'         => $search,
            'sort_by'        => $sort_by,
            'sort_dir'       => $sort_dir,
            'paged'          => $paged,
            'per_page'       => $per_page,
            'total_pages'    => $total_pages,
            'filtered_total' => $filtered_total,
            'is_enabled'     => $is_enabled,
            'settings_url'   => admin_url('admin.php?page=' . $settings_slug),
            'total_count'    => (int) ($stats ? $stats->total_count : 0),
            'avg_rating'     => number_format((float) ($stats ? $stats->avg_rating : 0), 1),
            'base_args'      => array(
                'page'     => 'easy_app_feedback',
                'rating'   => $rating_filter,
                's'        => $search,
                'sortBy'   => $sort_by,
                'sortDir'  => $sort_dir,
                'per_page' => $per_page,
            ),
        );
    }

    /**
     * Render Customer Feedback admin page
     */
    public function feedback_page()
    {
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        $feedback_data = $this->get_feedback_page_data();

        if (!class_exists('EA_UI_Switcher') || EA_UI_Switcher::is_old_ui()) {
            require_once EA_SRC_DIR . 'templates/feedback.classic.tpl.php';
            return;
        }

        require_once EA_SRC_DIR . 'templates/feedback.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function reports_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        $settings = $this->options->get_options();
        $settings['trans.settings-saved'] = __('Settings saved', 'easy-appointments');
        wp_localize_script('ea-report', 'ea_settings', $settings);

        $screen = get_current_screen();
        $screen->add_help_tab(array(
            'id'    => 'easyapp_settings_help'
        , 'title'   => 'Time table'
        , 'content' => '<p>Time table report shows free slots for every location - service - worker connection on whole month</p>' .
                '<p>There can you see free times an how many slots are taken.</p>'
        ));

        $screen->set_help_sidebar('<a href="https://easy-appointments.com/documentation/">More info!</a>');

        require_once EA_SRC_DIR . 'templates/report.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function top_settings_menu()
    {
        if (class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui() && class_exists('EA_Settings_New_UI')) {
            EA_Settings_New_UI::render_page();
            return;
        }

        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['trans.settings-saved'] = __('Settings saved!', 'easy-appointments');
        $settings['trans.error-occurred'] = __('There has been some error. Please try later.', 'easy-appointments');
        $settings['trans.error-generic'] = __('There has been some error.', 'easy-appointments');
        $settings['trans.error-delete'] = __('Error on delete!', 'easy-appointments');
        $settings['trans.removed'] = __('REMOVED', 'easy-appointments');
        $settings['trans.are-you-sure'] = __('Are you sure?', 'easy-appointments');
        wp_localize_script('ea-settings', 'ea_settings', $settings);

        $screen = get_current_screen();
        $screen->add_help_tab(array(
            'id'    => 'easyapp_settings_help'
        , 'title'   => 'Settings'
        , 'content' => '<p>You need to define at least one location, worker and service! Without that widget won\'t work.</p>'
        ));

        $screen->set_help_sidebar('<a href="https://easy-appointments.com/documentation/">More info!</a>');

        require_once EA_SRC_DIR . 'templates/admin.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function vacation_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['rest_url_vacation'] = EasyEAVacationActions::get_url();

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        $screen = get_current_screen();
        $screen->add_help_tab(array(
            'id'    => 'easyapp_settings_help'
        , 'title'   => 'Settings'
        , 'content' => '<p>You need to define at least one location, worker and service! Without that widget won\'t work.</p>'
        ));

        $screen->set_help_sidebar('<a href="https://easy-appointments.com/documentation/">More info!</a>');

        require_once EA_SRC_DIR . 'templates/vacation.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function locations_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        require_once EA_SRC_DIR . 'templates/locations.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function workers_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        require_once EA_SRC_DIR . 'templates/workers.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function services_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');
        wp_enqueue_editor();

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        require_once EA_SRC_DIR . 'templates/services.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Publish page
     */
    public function publish_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['rest_url_clear_log'] = EasyEALogActions::clear_error_url();
       
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        require_once EA_SRC_DIR . 'templates/publish.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Content of top menu page
     */
    public function connections_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['time_format'] = $this->datetime->convert_to_moment_format(get_option('time_format', 'H:i'));
        $settings['date_format'] = $this->datetime->convert_to_moment_format(get_option('date_format', 'F j, Y'));

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        $settings['rest_url_extend_connections'] = EasyEALogActions::extend_connection_url();

        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        require_once EA_SRC_DIR . 'templates/connections.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }
    
    /**
     * Content of customer
     */
    public function customer_page() {
        global $wpdb;

        // ASP tag check
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // Table name
        $table = $wpdb->prefix . 'ea_customers';

        // Pagination
        $per_page = 10;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $offset = ($paged - 1) * $per_page;

        // Search
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
        $search_sql = '';
        $search_params = [];

        if (!empty($search)) {
            $search_sql = "WHERE name LIKE %s OR email LIKE %s OR mobile LIKE %s";
            $like = '%' . $wpdb->esc_like($search) . '%';
            $search_params = [$like, $like, $like];
        }

        // Total count
        $total_sql = "SELECT COUNT(*) FROM $table " . ($search_sql ? $search_sql : '');
        if (!empty($search_sql)) {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total_customers = $wpdb->get_var($wpdb->prepare($total_sql, ...$search_params));
        } else {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total_customers = $wpdb->get_var($total_sql);
        }

        // Fetch paginated data
        $query_sql = "SELECT * FROM $table " . ($search_sql ? $search_sql : '') . " ORDER BY id DESC LIMIT %d OFFSET %d";
        if (!empty($search_sql)) {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $customers = $wpdb->get_results($wpdb->prepare($query_sql, ...array_merge($search_params, [$per_page, $offset])));
        } else {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $customers = $wpdb->get_results($wpdb->prepare($query_sql, $per_page, $offset));
        }

        // Calculate total pages
        $total_pages = ceil($total_customers / $per_page);

        // Make available to template
        $this->customers = $customers;
        $this->search = $search;
        $this->paged = $paged;
        $this->total_pages = $total_pages;

        // Enqueue styles/scripts
        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');
        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['time_format'] = $this->datetime->convert_to_moment_format(get_option('time_format', 'H:i'));
        $settings['date_format'] = $this->datetime->convert_to_moment_format(get_option('date_format', 'F j, Y'));

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        $settings['rest_url_extend_connections'] = EasyEALogActions::extend_connection_url();

        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        // Load template
        require_once EA_SRC_DIR . 'templates/customers.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }




    /**
     * Tools page
     */
    public function tools_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        // load_plugin_textdomain('easy-appointments', false, EA_PLUGIN_DIR  . 'languages/');

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['rest_url_clear_log'] = EasyEALogActions::clear_error_url();

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments', EA_PLUGIN_DIR  . 'languages');
        }

        require_once EA_SRC_DIR . 'templates/tools.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * Tools page
     */
    public function new_reports_page()
    {
        // check if APS tags are on
        if ($this->is_asp_tags_are_on()) {
            require_once EA_SRC_DIR . 'templates/asp_tag_message.tpl.php';
            return;
        }

        wp_enqueue_style('ea-admin-bundle-css');
        wp_enqueue_script('ea-admin-bundle');

        $settings = $this->options->get_options();
        $settings['rest_url'] = get_rest_url();
        $settings['rest_url_fullcalendar'] = EasyEAApiFullCalendar::get_url();
        $settings['export_tags_list'] = $this->models->get_all_tags_for_template();
        $settings['saved_tags_list'] = get_option('ea_excel_columns', '');

        $wpurl = get_bloginfo('wpurl');
        $url   = get_bloginfo('url');

//        $settings['image_base'] = $wpurl === $url ? '' : $wpurl;
        $settings['image_base'] = str_replace("/wp-content", "", content_url());
        wp_localize_script('ea-admin-bundle', 'ea_settings', $settings);

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('ea-admin-bundle', 'easy-appointments');
        }

        require_once EA_SRC_DIR . 'templates/reports.tpl.php';
        require_once EA_SRC_DIR . 'templates/inlinedata.tpl.php';
    }

    /**
     * We need to check if asp tags are turned on
     */
    public function is_asp_tags_are_on()
    {
        $aps_tags = ini_get('asp_tags');

        if (!empty($aps_tags)) {
            // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
            if (ini_set('asp_tags', '0') === false) {
                return true;
            }
        }

        return false;
    }

    


}

function easy_ea_newsletter_form(){
	
        $hide_form = get_option('ea_hide_newsletter');

        // Newsletter marker. Set this to false once newsletter subscription is displayed.
            $ea_newsletter = true;

        if ( $ea_newsletter === true && $hide_form !== 'yes') { ?>
        <div class="ea-newsletter-wrapper">
            <div class="plugin-card plugin-card-ea-newsletter" style="margin :10px; background: #2271b1  url('<?php echo esc_url( plugin_dir_url( __DIR__ ) . 'img/email.png'); ?>') no-repeat right top;">
                            
                        <div class="plugin-card-top" style="min-height: 135px; color: white;">
                            <span class="dashicons dashicons-dismiss ea_newsletter_hide" style="float: right;cursor: pointer;"></span>
                            <span style="clear:both;"></span>
                            <div class="name column-name" style="margin: 0px 10px;">
                                <h3 style="color:white;"><?php esc_html_e( 'Easy Appointments Newsletter', 'easy-appointments' ); ?></h3>
                            </div>
                            <div class="desc column-description" style="margin: 0px 10px; color:white;">
                                <p style="margin-left:0px;"><?php esc_html_e( 'Learn more about easy appointments and get latest updates about plugin', 'easy-appointments' ); ?></p>
                            </div>
                            
                            <div class="ea-newsletter-form" style="margin: 18px 10px 0px;">
                            
                                <form method="post" action="https://ea.com/newsletter/" target="_blank" id="ea_newsletter">
                                    <fieldset>
                                        <input name="newsletter-email" value="<?php $user = wp_get_current_user(); echo esc_attr( $user->user_email ); ?>" placeholder="<?php esc_html_e( 'Enter your email', 'easy-appointments' ); ?>" style="width: 60%; margin-left: 0px;" type="email">		
                                        <input name="source" value="ea-plugin" type="hidden">
                                        <input type="submit" class="button" value="<?php esc_html_e( 'Subscribe', 'easy-appointments' ); ?>" style="background: linear-gradient(to right, #c6ccd1, #bdd0d3) !important !important; box-shadow: unset;">
                                        <span class="ea_newsletter_hide" style="box-shadow: unset;cursor: pointer;margin-left: 10px; color:white;">
                                        <?php esc_html_e( 'No thanks', 'easy-appointments' ); ?>
                                        </span>
                                        <small style="display:block; margin-top:8px; color:white;"><?php esc_html_e( 'we\'ll share our <code>root</code> password before we share your email with anyone else.', 'easy-appointments' ); ?></small>
                                        
                                    </fieldset>
                                </form>
                                
                            </div>
                            
                        </div>
                                    
                    </div>
            </div>
        <?php }
                // Set newsletter marker to false
                $ea_newsletter = false;
    }

    function easy_ea_newsletter_submit(){
	
        if (isset( $_REQUEST['ea_security_nonce'] ) && current_user_can('manage_options') && (wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['ea_security_nonce'] ) ), 'ea_ajax_check_nonce' ) )){
        global $current_user;
        $api_url = 'http://magazine3.company/wp-json/api/central/email/subscribe';
        $email = "";
        if ( isset($_POST['email']) ) {
            $email = sanitize_email( wp_unslash( $_POST['email'] ) );
        }
        $api_params = array(
            'name' => sanitize_text_field($current_user->display_name),
            'email'=> $email,
            'website'=> sanitize_url( get_site_url() ),
            'type'=> 'easyappointments'
        );
        $response = wp_remote_post( $api_url, array( 'timeout' => 15, 'sslverify' => false, 'body' => $api_params ) );
        if ( !is_wp_error( $response ) ) {
            $response = wp_remote_retrieve_body( $response );
            echo wp_json_encode(array('status'=>200, 'message'=>esc_html__('Submitted ','easy-appointments'), 'response'=> $response));
        }else{
            echo wp_json_encode(array('status'=>500, 'message'=>esc_html__('No response from API','easy-appointments')));	
        }
    }
    else{
        echo wp_json_encode(array('status'=>403, 'message'=>esc_html__('Unauthorized Request','easy-appointments')));
    }
        die;
    }
    add_action( 'wp_ajax_easy_ea_newsletter_submit', 'easy_ea_newsletter_submit' );

    function easy_ea_newsletter_hide_form(){   
        if (isset( $_REQUEST['ea_security_nonce'] ) && current_user_can( 'manage_options') && (wp_verify_nonce( sanitize_text_field( wp_unslash($_REQUEST['ea_security_nonce'] ) ), 'ea_ajax_check_nonce' ) )){
                $hide_newsletter  = get_option('ea_hide_newsletter');
                if($hide_newsletter == false){
                    add_option( 'ea_hide_newsletter', 'no');
                }
                update_option( 'ea_hide_newsletter', 'yes' , false);
                echo wp_json_encode(array('status'=>200, 'message'=>esc_html__('Submitted ','easy-appointments')));
        }else{
            echo wp_json_encode(array('status'=>403, 'message'=>esc_html__('Unauthorized Request','easy-appointments')));
        }
        die;
    }
    add_action( 'wp_ajax_easy_ea_newsletter_hide_form', 'easy_ea_newsletter_hide_form' );