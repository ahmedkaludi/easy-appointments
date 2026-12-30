<?php

// If this file is called directly, abort.

use GuzzleHttp\Promise\Is;

if (!defined('WPINC')) {
    die;
}


/**
 * Ajax communication
 *
 * TODO switch to rest API - one by one endpoint
 *
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
class EAAjax
{

    /**
     * DB utils
     *
     * @var EADBModels
     **/
    protected $models;

    /**
     * @var EAOptions
     */
    protected $options;

    /**
     * @var EAMail
     */
    protected $mail;

    /**
     * Type of data request
     *
     * @var string
     **/
    protected $type;

    /**
     * @var EALogic
     */
    protected $logic;

    /**
     * @var EAReport
     */
    protected $report;

    /**
     * @var
     */
    private $data;

    /**
     * @param EADBModels $models
     * @param EAOptions $options
     * @param EAMail $mail
     * @param EALogic $logic
     * @param EAReport $report
     */
    function __construct($models, $options, $mail, $logic, $report)
    {
        $this->models = $models;
        $this->options = $options;
        $this->mail = $mail;
        $this->logic = $logic;
        $this->report = $report;
    }

    /**
     * Register ajax points
     */
    public function init()
    {
        add_action('init', array($this, 'register_ajax_endpoints'));
    }

    public function register_ajax_endpoints()
    {
        // Frontend ajax calls
        add_action('wp_ajax_nopriv_ea_next_step', array($this, 'ajax_front_end'));
        add_action('wp_ajax_ea_next_step', array($this, 'ajax_front_end'));

        add_action('wp_ajax_nopriv_ea_date_selected', array($this, 'ajax_date_selected'));
        add_action('wp_ajax_ea_date_selected', array($this, 'ajax_date_selected'));

        add_action('wp_ajax_ea_res_appointment', array($this, 'ajax_res_appointment'));
        add_action('wp_ajax_nopriv_ea_res_appointment', array($this, 'ajax_res_appointment'));

        add_action('wp_ajax_ea_final_appointment', array($this, 'ajax_final_appointment'));
        add_action('wp_ajax_nopriv_ea_final_appointment', array($this, 'ajax_final_appointment'));

        add_action('wp_ajax_ea_cancel_appointment', array($this, 'ajax_cancel_appointment'));
        add_action('wp_ajax_nopriv_ea_cancel_appointment', array($this, 'ajax_cancel_appointment'));

        add_action('wp_ajax_ea_month_status', array($this, 'ajax_month_status'));
        add_action('wp_ajax_nopriv_ea_month_status', array($this, 'ajax_month_status'));
        add_action('wp_ajax_ea_search_customers', array($this, 'ajax_search_customers'));
        add_action('wp_ajax_ea_get_customer_detail', array($this, 'ajax_customer_detail'));
        add_action('wp_ajax_ea_update_customer_data', array($this, 'ea_update_customer_data'));

        add_action('wp_ajax_ea_notify_admin_booking_issue', array($this, 'ajax_notify_admin_booking_issue'));
        add_action('wp_ajax_nopriv_ea_notify_admin_booking_issue', array($this, 'ajax_notify_admin_booking_issue'));

        add_action('wp_ajax_ea_submit_feedback', array($this, 'ajax_submit_feedback'));
        add_action('wp_ajax_nopriv_ea_submit_feedback', array($this, 'ajax_submit_feedback'));

        add_action('wp_ajax_ea_upload_custom_file', array($this, 'ajax_upload_custom_file'));
        add_action('wp_ajax_nopriv_ea_upload_custom_file', array($this, 'ajax_upload_custom_file'));

        // end frontend
        add_action('easy_ea_new_app', array($this, 'add_customer_data'), 1000);

        // admin ajax section
        if (is_admin() && is_user_logged_in()) {

            // user must have at least edit posts capability in order to use those endpoints
            if (!current_user_can('edit_posts')) {
                return;
            }

            add_action('wp_ajax_ea_save_custom_columns', array($this, 'save_custom_columns'));

            add_action('wp_ajax_ea_errors', array($this, 'ajax_errors'));

            add_action('wp_ajax_ea_test_wp_mail', array($this, 'ajax_test_mail'));
            add_action('wp_ajax_ea_reset_plugin', array($this, 'ajax_reset_plugin'));

            // Appointments
            add_action('wp_ajax_ea_appointments', array($this, 'ajax_appointments'));

            // Appointment
            add_action('wp_ajax_ea_appointment', array($this, 'ajax_appointment'));
            add_action('wp_ajax_ea_change_appointment_status', array($this, 'ajax_change_appointment_status'));

            // Services
            add_action('wp_ajax_ea_services', array($this, 'ajax_services'));

            // Service
            add_action('wp_ajax_ea_service', array($this, 'ajax_service'));

            add_action('wp_ajax_ea_delete_multiple_services', [$this, 'ea_delete_multiple_services']);

            // Service
            add_action('wp_ajax_ea_update_order', array($this, 'ajax_update_order'));

            // Locations
            add_action('wp_ajax_ea_locations', array($this, 'ajax_locations'));

            // Location
            add_action('wp_ajax_ea_location', array($this, 'ajax_location'));

            // Worker
            add_action('wp_ajax_ea_worker', array($this, 'ajax_worker'));
            add_action('wp_ajax_ea_is_pro_exist', array($this, 'ajax_is_pro_exist'));
            
            

            // Workers
            add_action('wp_ajax_ea_workers', array($this, 'ajax_workers'));

            // Connection
            add_action('wp_ajax_ea_connection', array($this, 'ajax_connection'));

            // Connections
            add_action('wp_ajax_ea_connections', array($this, 'ajax_connections'));

            // Open times
            add_action('wp_ajax_ea_open_times', array($this, 'ajax_open_times'));

            // Daily schedule
            add_action('wp_ajax_ea_get_daily_schedule', array($this, 'ajax_get_daily_schedule'));
            add_action('wp_ajax_ea_block_daily_slot', array($this, 'ajax_block_daily_slot'));

            // Setting
            add_action('wp_ajax_ea_setting', array($this, 'ajax_setting'));

            // Settings
            add_action('wp_ajax_ea_settings', array($this, 'ajax_settings'));

            // Report
            add_action('wp_ajax_ea_report', array($this, 'ajax_report'));

            // Custom fields
            add_action('wp_ajax_ea_fields', array($this, 'ajax_fields'));
            add_action('wp_ajax_ea_field', array($this, 'ajax_field'));
            add_action('wp_ajax_ea_export', array($this, 'ajax_export'));
            add_action('wp_ajax_ea_default_template', array($this, 'ajax_default_template'));
            add_action('wp_ajax_ea_send_query_message', array( $this, 'ea_send_query_message'));
            add_action('wp_ajax_cancel_selected_appointments', array( $this, 'cancel_selected_appointments_callback'));
            add_action('wp_ajax_delete_selected_appointment', array($this, 'delete_selected_appointment'));

            add_action('wp_ajax_ea_get_customers_ajax', [$this, 'handle_customers_ajax']);
            add_action('wp_ajax_ea_update_customer_ajax', [$this, 'handle_update_customer_ajax']);
            add_action('wp_ajax_ea_insert_customer_ajax', [$this, 'handle_insert_customer_ajax']);
            add_action('wp_ajax_ea_get_customer_detail_ajax', [$this, 'handle_customer_detail_ajax']);
            add_action('wp_ajax_ea_delete_all_customers', [$this, 'ea_delete_all_customers']);
            add_action('wp_ajax_ea_delete_customer' , [$this, 'ea_handle_delete_customer']);
            add_action('wp_ajax_ea_delete_multiple_connections' , [$this, 'ea_delete_multiple_connections']);
            add_action('wp_ajax_ea_delete_multiple_locations', [$this, 'ea_delete_multiple_locations']);
            add_action('wp_ajax_ea_delete_multiple_workers', [$this, 'ea_delete_multiple_workers']);

            add_action('wp_ajax_ea_full_export', [$this, 'ea_ajax_full_export']);
            add_action('wp_ajax_ea_full_import', [$this, 'ea_ajax_full_import']);
            add_action('wp_ajax_ea_export_appointments_excel', [$this,'ea_export_appointments_excel']);
            add_action('wp_ajax_ea_delete_feedback', array($this, 'ajax_delete_feedback'));

            
        }
        
    }

    public function ea_export_appointments_excel() {
        if ( ! is_user_logged_in() ) {
            wp_die('Unauthorized');
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized', 'easy-appointments' ) );
        }

        $this->validate_access_rights( 'reports' );

        if (
            ! isset( $_GET['_wpnonce'] ) ||
            ! wp_verify_nonce(
                sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
                'ea_export_excel_nonce'
            )
        ) {
            wp_die( esc_html__( 'Invalid nonce', 'easy-appointments' ) );
        }

        global $wpdb;

        $table_fields = esc_sql( $wpdb->prefix . 'ea_fields' );
        $table_meta = esc_sql( $wpdb->prefix . 'ea_meta_fields' );

        
        $location = isset($_GET['location']) ? intval($_GET['location']) : '';
        $service  = isset($_GET['service']) ? intval($_GET['service']) : '';
        $worker   = isset($_GET['worker']) ? intval($_GET['worker']) : '';
        $status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
        $search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
        $from   = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
        $to     = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';

        // Fix date format
        $from = !empty($from) ? gmdate('Y-m-d', strtotime($from)) : '';
        $to   = !empty($to)   ? gmdate('Y-m-d', strtotime($to))   : '';

        // Employee restriction
        if ( function_exists('ea_is_employee') && ea_is_employee() ) {
            $staff_id = function_exists('ea_get_staff_id') ? ea_get_staff_id() : 0;
            $worker = !empty($staff_id) ? $staff_id : get_current_user_id();
        }

        $filters = [];

        if (!empty($location)) $filters['location'] = $location;
        if (!empty($service))  $filters['service']  = $service;
        if (!empty($worker))   $filters['worker']   = $worker;
        if (!empty($from))     $filters['from']     = $from;
        if (!empty($to))       $filters['to']       = $to;

        
        $models = new EADBModels($wpdb, new EATableColumns(), new EAOptions($wpdb));
        $appointments = $models->get_all_appointments($filters);

        
        if (!empty($appointments)) {
            $field_map = [];
            $ids = array_map( function( $app ) {
                return $app->id;
            }, $appointments );

            // Load all field values for filtering
            $ids = array_map( 'absint', $ids );

            if ( ! empty( $ids ) ) {

                $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared
                $sql = $wpdb->prepare( "SELECT app_id, value FROM {$table_fields} WHERE app_id IN (" . $placeholders . ")", ...$ids );

                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.NoCaching
                $rows = $wpdb->get_results( $sql );
                foreach ($rows as $r) {
                    $field_map[$r->app_id][] = strtolower($r->value);
                }
            }


            // Apply filters
            $appointments = array_filter($appointments, function($row) use ($status, $search, $field_map) {

                
                if (!empty($status) && $row->status !== $status) {
                    return false;
                }

                
                if (!empty($search)) {

                    $search = strtolower($search);

                    $found = false;

                    // Search in custom fields
                    if (isset($field_map[$row->id])) {
                        foreach ($field_map[$row->id] as $value) {
                            if (strpos($value, $search) !== false) {
                                $found = true;
                                break;
                            }
                        }
                    }

                    if (!$found) {
                        return false;
                    }
                }

                return true;
            });

            // Reindex array
            $appointments = array_values($appointments);

            // Respect sorting from Appointments screen if provided
            $sort = '';
            if (isset($_GET['sort'])) {
                $sort = sanitize_text_field(wp_unslash($_GET['sort']));
            } elseif (isset($_GET['ea-sort-by'])) {
                $sort = sanitize_text_field(wp_unslash($_GET['ea-sort-by']));
            }

            $order = '';
            if (isset($_GET['order'])) {
                $order = strtoupper(sanitize_text_field(wp_unslash($_GET['order'])));
            } elseif (isset($_GET['ea-order-by'])) {
                $order = strtoupper(sanitize_text_field(wp_unslash($_GET['ea-order-by'])));
            }

            if (!empty($sort)) {
                usort($appointments, function ($a, $b) use ($sort, $order) {
                    $dir = ($order === 'ASC') ? 1 : -1;

                    switch ($sort) {
                        case 'id':
                            $va = intval($a->id);
                            $vb = intval($b->id);
                            break;
                        case 'created':
                            $va = strtotime($a->created ?? '');
                            $vb = strtotime($b->created ?? '');
                            break;
                        case 'date':
                            // sort by date then start time to match UI ordering
                            $va = strtotime(($a->date ?? '') . ' ' . ($a->start ?? ''));
                            $vb = strtotime(($b->date ?? '') . ' ' . ($b->start ?? ''));
                            break;
                        default:
                            $va = property_exists($a, $sort) ? $a->{$sort} : null;
                            $vb = property_exists($b, $sort) ? $b->{$sort} : null;
                            // normalize
                            if (is_numeric($va) && is_numeric($vb)) {
                                $va = $va + 0;
                                $vb = $vb + 0;
                            } else {
                                $va = (string) $va;
                                $vb = (string) $vb;
                            }
                            break;
                    }

                    if ($va == $vb) return 0;
                    return ($va < $vb) ? -1 * $dir : 1 * $dir;
                });
            }
        }

        if (empty($appointments)) {
            wp_die('No data found');
        }
        $workersTmp   = $models->get_all_rows('ea_staff');
        $locationsTmp = $models->get_all_rows('ea_locations');
        $servicesTmp  = $models->get_all_rows('ea_services');

        $workers = [];
        $locations = [];
        $services = [];

        foreach ($workersTmp as $w) {
            $workers[$w->id] = $w->name;
        }

        foreach ($locationsTmp as $l) {
            $locations[$l->id] = $l->name;
        }

        foreach ($servicesTmp as $s) {
            $services[$s->id] = $s->name;
        }

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Plugin table.
        $meta_fields = $wpdb->get_results( "SELECT id, slug, label FROM {$table_meta} ORDER BY position ASC" );
        $meta_fields_by_slug = [];

        foreach ($meta_fields as $field) {
            $meta_fields_by_slug[$field->slug] = $field;
        }
        $appointment_ids = array_map(fn($a) => intval($a->id), $appointments);
        $ids_in = implode(',', $appointment_ids);

        $field_values = [];

        if (!empty($ids_in)) {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $rows = $wpdb->get_results( "SELECT app_id, field_id, value FROM {$table_fields} WHERE app_id IN ($ids_in)" );

            foreach ($rows as $r) {
                $field_values[$r->app_id][$r->field_id] = $r->value;
            }
        }

        $allowed_fields = get_option(
            'ea_export_fields',
            []
        );
        if (empty($allowed_fields)) {
            $allowed_fields = [
                'id',
                'location',
                'service',
                'worker',
                'date',
                'start',
                'end',
                'status',
                'created',
            ];

            foreach ($meta_fields as $field) {
                $allowed_fields[] = $field->slug;
            }
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=appointments-' . gmdate('Y-m-d') . '.csv');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo "\xEF\xBB\xBF";

        $output = fopen('php://output', 'w');
        if ($output === false) {
            wp_die('Unable to write CSV output');
        }

        $csv_headers = [];
        foreach ($allowed_fields as $column) {
            switch ($column) {
                case 'id':
                    $csv_headers[] = 'ID';
                    break;
                case 'location':
                    $csv_headers[] = 'Location';
                    break;
                case 'service':
                    $csv_headers[] = 'Service';
                    break;
                case 'worker':
                    $csv_headers[] = 'Worker';
                    break;
                case 'date':
                    $csv_headers[] = 'Date';
                    break;
                case 'start':
                    $csv_headers[] = 'Start';
                    break;
                case 'end':
                    $csv_headers[] = 'End';
                    break;
                case 'status':
                    $csv_headers[] = 'Status';
                    break;
                case 'created':
                case 'created_at':
                case 'created_date':
                case 'booking_date':
                case 'booking_created':
                    $csv_headers[] = 'Created At';
                    break;
                default:
                    if (isset($meta_fields_by_slug[$column])) {
                        $csv_headers[] = $meta_fields_by_slug[$column]->label;
                    }
                    break;
            }
        }

        fputcsv($output, $csv_headers, ',', '"', '\\');

        foreach ($appointments as $row) {
            $csv_row = [];

            foreach ($allowed_fields as $column) {
                switch ($column) {
                    case 'id':
                        $csv_row[] = $row->id;
                        break;
                    case 'location':
                        $csv_row[] = $locations[$row->location] ?? $row->location;
                        break;
                    case 'service':
                        $csv_row[] = $services[$row->service] ?? $row->service;
                        break;
                    case 'worker':
                        $csv_row[] = $workers[$row->worker] ?? $row->worker;
                        break;
                    case 'date':
                        $csv_row[] = $row->date ?? '';
                        break;
                    case 'start':
                        $csv_row[] = $row->start;
                        break;
                    case 'end':
                        $csv_row[] = $row->end;
                        break;
                    case 'status':
                        $csv_row[] = $row->status;
                        break;
                    case 'created':
                    case 'created_at':
                    case 'created_date':
                    case 'booking_date':
                    case 'booking_created':
                        $created_raw = $row->created ?? '';
                        $csv_row[] = !empty($created_raw) ? get_date_from_gmt($created_raw, 'Y-m-d H:i:s') : '';
                        break;
                    default:
                        if (isset($meta_fields_by_slug[$column])) {
                            $field = $meta_fields_by_slug[$column];
                            $value = $field_values[$row->id][$field->id] ?? '';
                            $csv_row[] = $value;
                        }
                        break;
                }
            }

            fputcsv($output, $csv_row, ',', '"', '\\');
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing php://output stream; WP_Filesystem does not support output streams.
        fclose( $output );
        exit;
    }

    private function get_ea_tables() {
        return [
            'ea_options',
            'ea_locations',
            'ea_services',
            'ea_staff',
            'ea_connections',
            'ea_meta_fields',
            'ea_appointments',
            'ea_fields',
            'ea_customers',
            'ea_error_logs',
        ];
    }

    public function ea_delete_all_customers() {

        check_ajax_referer('ea_customer_delete', 'ea_nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        global $wpdb;

        $customers_table = $wpdb->prefix . 'ea_customers';
        $appointments_table = $wpdb->prefix . 'ea_appointments';

        
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $deleted = $wpdb->query("DELETE FROM {$customers_table}");

        // Remove references from appointments
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query("UPDATE {$appointments_table} SET customer_id = NULL");

        if ($deleted !== false) {
            wp_send_json_success();
        }

        wp_send_json_error(['message' => 'Delete failed']);
    }


    public function ea_ajax_full_export() {
        if (isset( $_REQUEST['_wpnonce'] ) && current_user_can('manage_options') && (wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'ea_ajax_check_nonce' ) )){

            if (function_exists('wp_raise_memory_limit')) {
                wp_raise_memory_limit('admin');
            }
            // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Used for long-running export process.
            @set_time_limit(300);

            global $wpdb;

            $export = [
                'plugin'         => 'easy-appointments',
                'plugin_version' => EASY_APPOINTMENTS_VERSION,
                'db_version'     => get_option('easy_app_db_version'),
                'exported_at'    => current_time('mysql'),
                'tables'         => [],
            ];

            foreach ($this->get_ea_tables() as $table) {
                $full = $wpdb->prefix . $table;
                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $export['tables'][$table] = $wpdb->get_results( "SELECT * FROM {$full}", ARRAY_A );
            }

            while (ob_get_level()) {
                ob_end_clean();
            }

            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename=easy-appointments-backup-' . gmdate('Ymd-His') . '.json');
            header('Pragma: no-cache');
            header('Expires: 0');

            $encoded = wp_json_encode($export, JSON_UNESCAPED_UNICODE);
            if (false === $encoded) {
                $encoded = json_encode($export, JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_UNESCAPED_UNICODE);
            }

            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Direct JSON output for download.
            echo $encoded;
            exit;
        } else {
            wp_send_json_error('Unauthorized');
        }
    }

    public function ea_ajax_full_import() {

        if (! isset( $_REQUEST['_wpnonce'] ) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'ea_ajax_check_nonce' )) {
            wp_send_json_error( esc_html__( 'Security check failed (Invalid or expired nonce). Please refresh the page and try again.', 'easy-appointments' ) );
        }

        $this->validate_access_rights( 'tools' );

        if (function_exists('wp_raise_memory_limit')) {
            wp_raise_memory_limit('admin');
        }
        // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Used for long-running import process.
        @set_time_limit(300);
        // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Used for long-running import process.
        @ini_set('max_execution_time', '300');

        $content_length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
        if ( $content_length > 0 && empty( $_POST ) && empty( $_FILES ) ) {
            $post_max = ini_get( 'post_max_size' );
            /* translators: %s: post_max_size value */
            wp_send_json_error( sprintf( esc_html__( 'The uploaded file exceeds the server post_max_size directive (%s). Please increase post_max_size and upload_max_filesize in php.ini.', 'easy-appointments' ), $post_max ) );
        }

        if (
            ! isset( $_FILES['file'] ) ||
            ! isset( $_FILES['file']['error'], $_FILES['file']['tmp_name'] )
        ) {
            wp_send_json_error( esc_html__( 'No file was uploaded or received by the server.', 'easy-appointments' ) );
        }

        $file_error = absint( wp_unslash( $_FILES['file']['error'] ) );

        if ( UPLOAD_ERR_OK !== $file_error ) {
            $upload_errors = array(
                /* translators: %s: upload_max_filesize value */
                UPLOAD_ERR_INI_SIZE   => sprintf( esc_html__( 'The uploaded file exceeds the upload_max_filesize directive in php.ini (Current limit: %s).', 'easy-appointments' ), ini_get( 'upload_max_filesize' ) ),
                UPLOAD_ERR_FORM_SIZE  => esc_html__( 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.', 'easy-appointments' ),
                UPLOAD_ERR_PARTIAL    => esc_html__( 'The uploaded file was only partially uploaded. Please check your network connection and try again.', 'easy-appointments' ),
                UPLOAD_ERR_NO_FILE    => esc_html__( 'No file was uploaded.', 'easy-appointments' ),
                UPLOAD_ERR_NO_TMP_DIR => esc_html__( 'Missing a temporary folder on the server.', 'easy-appointments' ),
                UPLOAD_ERR_CANT_WRITE => esc_html__( 'Failed to write file to disk. Check server disk space or folder permissions.', 'easy-appointments' ),
                UPLOAD_ERR_EXTENSION  => esc_html__( 'A PHP extension stopped the file upload.', 'easy-appointments' ),
            );

            if ( isset( $upload_errors[ $file_error ] ) ) {
                $message = $upload_errors[ $file_error ];
            } else {
                /* translators: %d: Error code */
                $message = sprintf( esc_html__( 'Unknown file upload error (Code: %d).', 'easy-appointments' ), $file_error );
            }

            wp_send_json_error( $message );
        }

        $tmp_name = sanitize_text_field( wp_unslash( $_FILES['file']['tmp_name'] ) );

        if ( ! is_uploaded_file( $tmp_name ) ) {
            wp_send_json_error( esc_html__( 'Invalid uploaded file: File was not uploaded via HTTP POST.', 'easy-appointments' ) );
        }

        $json = file_get_contents( $tmp_name );
        if ( empty( $json ) ) {
            wp_send_json_error( esc_html__( 'Uploaded file is empty.', 'easy-appointments' ) );
        }

        // Strip UTF-8 BOM if present
        $json = preg_replace( '/^\xEF\xBB\xBF/', '', $json );

        $data = json_decode( $json, true );
        if ( null === $data && function_exists( 'mb_convert_encoding' ) ) {
            // Attempt conversion to UTF-8 if raw decode failed
            $json_clean = mb_convert_encoding( $json, 'UTF-8', 'UTF-8' );
            $data = json_decode( $json_clean, true );
        }

        if ( null === $data ) {
            $json_err = json_last_error_msg();
            /* translators: %s: JSON error message */
            wp_send_json_error( sprintf( esc_html__( 'Invalid backup file: JSON parse error (%s)', 'easy-appointments' ), $json_err ) );
        }

        if ( empty( $data['tables'] ) || ! is_array( $data['tables'] ) ) {
            wp_send_json_error( esc_html__( 'Invalid backup file: Missing or invalid tables structure.', 'easy-appointments' ) );
        }

        global $wpdb;

        // Ensure tables exist before importing
        if (isset($this->install) && method_exists($this->install, 'init_db')) {
            $this->install->init_db();
            if (method_exists($this->install, 'ea_create_customers_table')) {
                $this->install->ea_create_customers_table();
            }
        }

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query('SET FOREIGN_KEY_CHECKS=0');
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query('START TRANSACTION');

        try {

            foreach ($this->get_ea_tables() as $table) {

                if (!isset($data['tables'][$table]) || !is_array($data['tables'][$table])) {
                    continue;
                }

                $full = esc_sql($wpdb->prefix . $table);

                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $wpdb->query("TRUNCATE TABLE {$full}");

                $rows = $data['tables'][$table];
                if (empty($rows)) {
                    continue;
                }

                // Batch insert in chunks of 200 rows to prevent execution timeout on large datasets
                $chunks = array_chunk($rows, 200);

                foreach ($chunks as $chunk) {
                    $first_row    = reset($chunk);
                    $columns      = array_keys($first_row);
                    $escaped_cols = array_map(function ($col) {
                        return '`' . str_replace('`', '``', sanitize_key($col)) . '`';
                    }, $columns);
                    $col_list     = implode(', ', $escaped_cols);

                    $values_sql       = array();
                    $placeholders_all = array();

                    foreach ($chunk as $row) {
                        $row_placeholders = array();
                        foreach ($columns as $col) {
                            $val = isset($row[$col]) ? $row[$col] : null;
                            if ($val === null) {
                                $row_placeholders[] = 'NULL';
                            } else {
                                $values_sql[]       = $val;
                                $row_placeholders[] = '%s';
                            }
                        }
                        $placeholders_all[] = '(' . implode(', ', $row_placeholders) . ')';
                    }

                    $sql = "INSERT INTO {$full} ({$col_list}) VALUES " . implode(', ', $placeholders_all);

                    if (!empty($values_sql)) {
                        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
                        $prepared = $wpdb->prepare($sql, $values_sql);
                    } else {
                        $prepared = $sql;
                    }

                    // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
                    $result = $wpdb->query($prepared);
                    if ($result === false) {
                        /* translators: %s: database table name */
                        $fallback_err = sprintf( esc_html__( 'Failed to insert into %s', 'easy-appointments' ), $table );
                        throw new Exception( $wpdb->last_error ? $wpdb->last_error : $fallback_err );
                    }
                }
            }

            if (!empty($data['db_version'])) {
                update_option('easy_app_db_version', $data['db_version']);
            }
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching            
            $wpdb->query('COMMIT');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching            
            $wpdb->query('SET FOREIGN_KEY_CHECKS=1');

            wp_send_json_success(esc_html__('Import completed successfully.', 'easy-appointments'));

        } catch (Exception $e) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query('ROLLBACK');
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->query('SET FOREIGN_KEY_CHECKS=1');

            /* translators: %s: Error message reason */
            wp_send_json_error(sprintf(esc_html__('Import failed: %s', 'easy-appointments'), $e->getMessage()));
        }
    }

    public function ea_delete_multiple_locations() {

        $this->validate_admin_nonce();

        $this->validate_access_rights('locations');

        $body = file_get_contents('php://input');
        $data = json_decode($body, true);

        if (
            !isset($data['ids']) ||
            !is_array($data['ids']) ||
            empty($data['ids'])
        ) {
            wp_send_json_error(
                esc_html__(
                    'No valid IDs provided.',
                    'easy-appointments'
                )
            );
        }

        global $wpdb;

        $table = $wpdb->prefix . 'ea_locations';

        $ids = array_map('absint', $data['ids']);
        $ids = array_filter($ids);

        if (empty($ids)) {
            wp_send_json_error(
                esc_html__(
                    'Invalid IDs.',
                    'easy-appointments'
                )
            );
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($ids), '%d')
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $query = $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ($placeholders)", $ids );

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $deleted = $wpdb->query($query);

        if ($deleted === false) {
            wp_send_json_error(
                esc_html__(
                    'Delete failed.',
                    'easy-appointments'
                )
            );
        }

        wp_send_json_success([
            'deleted' => $deleted
        ]);
    }

    public function ea_delete_multiple_services() {

        $this->validate_admin_nonce();

        $this->validate_access_rights('services');

        $body = file_get_contents('php://input');
        $data = json_decode($body, true);

        if (
            !isset($data['ids']) ||
            !is_array($data['ids']) ||
            empty($data['ids'])
        ) {
            wp_send_json_error(
                esc_html__(
                    'No valid IDs provided.',
                    'easy-appointments'
                )
            );
        }

        global $wpdb;

        $table = $wpdb->prefix . 'ea_services';

        $ids = array_map('absint', $data['ids']);
        $ids = array_filter($ids);

        if (empty($ids)) {
            wp_send_json_error(
                esc_html__(
                    'Invalid IDs.',
                    'easy-appointments'
                )
            );
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($ids), '%d')
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $query = $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ($placeholders)", $ids );

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $deleted = $wpdb->query($query);

        if ($deleted === false) {
            wp_send_json_error(
                esc_html__(
                    'Delete failed.',
                    'easy-appointments'
                )
            );
        }

        wp_send_json_success([
            'deleted' => $deleted
        ]);
    }

    public function ea_delete_multiple_workers() {

        $this->validate_admin_nonce();

        $this->validate_access_rights('workers');

        $body = file_get_contents('php://input');
        $data = json_decode($body, true);

        if (
            !isset($data['ids']) ||
            !is_array($data['ids']) ||
            empty($data['ids'])
        ) {
            wp_send_json_error(
                esc_html__(
                    'No valid IDs provided.',
                    'easy-appointments'
                )
            );
        }

        global $wpdb;

        $table = $wpdb->prefix . 'ea_staff';

        $ids = array_map('absint', $data['ids']);
        $ids = array_filter($ids);

        if (empty($ids)) {
            wp_send_json_error(
                esc_html__(
                    'Invalid IDs.',
                    'easy-appointments'
                )
            );
        }

        $placeholders = implode(
            ',',
            array_fill(0, count($ids), '%d')
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $query = $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ($placeholders)", $ids );

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $deleted = $wpdb->query($query);

        if ($deleted === false) {
            wp_send_json_error(
                esc_html__(
                    'Delete failed.',
                    'easy-appointments'
                )
            );
        }

        wp_send_json_success([
            'deleted' => $deleted
        ]);
    }



    public function ea_delete_multiple_connections() {

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( esc_html__( 'Unauthorized', 'easy-appointments' ), 403 );
        }

        $this->validate_admin_nonce();

        $this->validate_access_rights( 'connections' );

        $body = file_get_contents( 'php://input' );
        $data = json_decode( $body, true );

        $ids = array();

        if ( ! empty( $data ) ) {
            array_walk_recursive( $data, function( $val ) use ( &$ids ) {
                $int_val = absint( $val );
                if ( $int_val > 0 ) {
                    $ids[] = $int_val;
                }
            } );
            $ids = array_values( array_unique( $ids ) );
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Nonce is verified in validate_admin_nonce() above.
        if ( empty( $ids ) && ! empty( $_REQUEST['ids'] ) ) {
            $raw_ids = wp_unslash( $_REQUEST['ids'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below via absint.
            $req_ids = is_array( $raw_ids ) ? $raw_ids : explode( ',', sanitize_text_field( $raw_ids ) );
            foreach ( $req_ids as $val ) {
                $int_val = absint( $val );
                if ( $int_val > 0 ) {
                    $ids[] = $int_val;
                }
            }
            $ids = array_values( array_unique( $ids ) );
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing

        if ( empty( $ids ) ) {
            wp_send_json_error(
                esc_html__(
                    'No valid IDs provided.',
                    'easy-appointments'
                )
            );
        }

        global $wpdb;

        $table = $wpdb->prefix . 'ea_connections';

        $placeholders = implode(
            ',',
            array_fill( 0, count( $ids ), '%d' )
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $query = $wpdb->prepare( "DELETE FROM {$table} WHERE id IN ($placeholders)", $ids );

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $deleted = $wpdb->query( $query );

        if ( false === $deleted ) {
            wp_send_json_error(
                esc_html__(
                    'Delete failed.',
                    'easy-appointments'
                )
            );
        }

        wp_send_json_success(
            array(
                'deleted' => $deleted,
            )
        );
    }


    public function cancel_selected_appointments_callback() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized', 'easy-appointments' ) ], 401 );
        }

        $nonce = isset( $_POST['appointments_nonce'] )
            ? sanitize_text_field( wp_unslash( $_POST['appointments_nonce'] ) )
            : '';

        if ( ! wp_verify_nonce( $nonce, 'appointments_nonce' ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Security check failed.', 'easy-appointments' ) ], 403 );
        }

        $this->validate_access_rights( 'appointments', 'manage_options' );

        $cancel_to = isset( $_POST['cancel_to'] )
            ? sanitize_text_field( wp_unslash( $_POST['cancel_to'] ) )
            : '';

        $appointments = isset( $_POST['appointments'] ) && is_array( $_POST['appointments'] )
            ? array_map( 'absint', wp_unslash( $_POST['appointments'] ) )
            : [];

        if ( 'all' === $cancel_to && empty( $appointments ) ) {
            $this->cancel_upcoming_all();
        }

        if ( empty( $appointments ) ) {
            wp_send_json_error( [ 'message' => esc_html__( 'No appointments selected.', 'easy-appointments' ) ] );
        }

        $table = 'ea_appointments';
        $response = false;

        foreach ( $appointments as $appointment_id ) {
            $appointment = $this->models->get_row( $table, $appointment_id, ARRAY_A );

            if ( $appointment ) {
                $old_status = isset( $appointment['status'] ) ? $appointment['status'] : '';
                if ( 'canceled' === $old_status ) {
                    $response = true;
                    continue;
                }

                $appointment['status'] = 'canceled';
                $updated = $this->models->replace( $table, $appointment, true );

                if ( false !== $updated ) {
                    $response = true;
                    do_action( 'easy_ea_edit_app', $appointment_id );
                    do_action( 'easy_ea_status_changed', $appointment_id, 'canceled', $old_status, $appointment );
                    do_action( 'easy_ea_cancel_app', $appointment_id, $appointment );
                }
            }
        }

        if ( false === $response ) {
            $this->send_err_json_result( '{"err":true}' );
        }

        $response_obj = new stdClass();
        $response_obj->data = true;

        $this->send_ok_json_result( $response_obj );
    }

    public function cancel_upcoming_all() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized', 'easy-appointments' ) ], 401 );
        }

        $this->validate_access_rights( 'appointments', 'manage_options' );
        global $wpdb;
        $current_time = current_time( 'H:i:s' );
        $current_date = current_time( 'Y-m-d' );
        $table_name = $wpdb->prefix . 'ea_appointments';
        $query = "
            SELECT * 
            FROM {$table_name}
            WHERE status != %s
            AND ((date > %s) 
            OR (date = %s AND start > %s))";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $appointments = $wpdb->get_results( $wpdb->prepare( $query, 'canceled', $current_date, $current_date, $current_time ), ARRAY_A );

        if ( empty( $appointments ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'No upcoming appointments found.', 'easy-appointments' ) ) );
        }

        $table = 'ea_appointments';
        foreach ( $appointments as $appointment ) {
            $appointment_id = $appointment['id'];
            $old_status = isset( $appointment['status'] ) ? $appointment['status'] : '';
            $appointment['status'] = 'canceled';
            $this->models->replace( $table, $appointment, true );

            do_action( 'easy_ea_edit_app', $appointment_id );
            do_action( 'easy_ea_status_changed', $appointment_id, 'canceled', $old_status, $appointment );
            do_action( 'easy_ea_cancel_app', $appointment_id, $appointment );
        }

        $response_obj = new stdClass();
        $response_obj->data = true;

        $this->send_ok_json_result( $response_obj );
    }

    public function ea_send_query_message(){   
		    
        if ( ! isset( $_POST['ezappoint_security_nonce'] ) ){
           return; 
        }
        if ( !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ezappoint_security_nonce'] ) ), 'ea_send_query_message' ) ){
           return;  
        }   
        if ( !current_user_can( 'manage_options' ) ) {
            return;  					
        }
        $message        = isset($_POST['message']) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
        $email          = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
                                
        if(function_exists('wp_get_current_user')){
            $user           = wp_get_current_user();
            $message = '<p>'.$message.'</p><br><br>'.'Query from Easy Appointment plugin support';
            
            $user_data  = $user->data;        
            $user_email = $user_data->user_email;     
            
            if($email){
                $user_email = $email;
            }            
            //php mailer variables        
            $sendto    = 'team@magazine3.in';
            $subject   = "Easy Appointement Query";
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
            $headers[] = 'From: '. esc_attr($user_email);            
            $headers[] = 'Reply-To: ' . esc_attr($user_email);
            // Load WP components, no themes.   
            $sent = wp_mail($sendto, $subject, $message, $headers); 
            if($sent){

                 echo wp_json_encode(array('status'=>'t'));  

            }else{
                echo wp_json_encode(array('status'=>'f'));            

            }
            
        }
                        
        wp_die();           
    }

    public function ajax_front_end()
    {
        $this->validate_nonce();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $data = $_GET;

        $white_list = array('location', 'service', 'worker', 'next');

        foreach ($data as $key => $value) {
            if (!in_array($key, $white_list)) {
                unset($data[$key]);
            }
        }

        $mapping = array(
            'location' => 'ea_locations',
            'service'  => 'ea_services',
            'worker'   => 'ea_workers'
        );

        $orderPart = $this->models->get_order_by_part($mapping[$data['next']], true);

        $result = $this->models->get_next($data, $orderPart);

        $this->send_ok_json_result($result);
    }

    public function ajax_date_selected()
    {
        $this->validate_nonce();

        unset($_GET['action']);

        $block_time = (int)$this->options->get_option_value('block.time', 0);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $location = isset($_GET['location']) ? sanitize_text_field( wp_unslash( $_GET['location'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $service  = isset($_GET['service'])  ? sanitize_text_field( wp_unslash( $_GET['service'] ) )  : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $worker   = isset($_GET['worker'])   ? sanitize_text_field( wp_unslash( $_GET['worker'] ) )   : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $date     = isset($_GET['date'])     ? sanitize_text_field( wp_unslash( $_GET['date'] ) )     : '';


        $slots = $this->logic->get_open_slots($location, $service, $worker, $date, null, true, $block_time);

        // Filter slots against vacation data
        $slots = $this->filter_slots_by_vacation($slots, $worker, $date, $service);

        global $wpdb;
        $day_of_week = gmdate('l', strtotime($date . ' UTC'));
        $time_now = current_time('timestamp', false);
        $block_time = $time_now + intval($block_time) * 60;
        $conn_service_id = $service;
        $is_multi_service = false;
        if ($this->logic->is_multiple_services_enabled()) {
            $parsed_sids = $this->logic->parse_service_ids($service);
            if (!empty($parsed_sids)) {
                $conn_service_id = $parsed_sids[0];
                $is_multi_service = count($parsed_sids) > 1;
            }
        }
        $query1 = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}ea_connections WHERE 
                location = %d AND 
                service = %d AND 
                worker = %d AND
                is_working = 1 AND 
                (day_from IS NULL OR day_from <= %s)
                ORDER BY day_to DESC
                LIMIT 1",
                $location, $conn_service_id, $worker, $date);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $connection_details = $wpdb->get_row($query1);
        if ($is_multi_service && is_object($connection_details)) {
            // Repeat booking and multi-service both share recurrence_id; disable repeat when multiple services selected
            $connection_details->repeat_booking = 0;
        }
        $result =  array('calendar_slots' =>$slots, 'connection_details' => $connection_details);
       

        $this->send_ok_json_result($result);
    }

    public function ajax_notify_admin_booking_issue()
    {
        $this->validate_nonce();

        $admin_email = get_option('admin_email');
        if (empty($admin_email) || !is_email($admin_email)) {
            $this->send_error_json_result(array('message' => __('Administrator email is not properly configured.', 'easy-appointments')));
            return;
        }

        $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $site_url  = home_url();
        $subject   = sprintf(
            /* translators: %s: Site name */
            __('[%s] Alert: Booking Form Setup Required', 'easy-appointments'),
            $site_name
        );

        $message  = sprintf(__("Hello Administrator,\n\n", 'easy-appointments'));
        $message .= sprintf(
            /* translators: %s: Site URL */
            __("A visitor tried to access the online booking form on your website (%s), but the booking form cannot display because active connections or required settings are missing or expired.\n\n", 'easy-appointments'),
            $site_url
        );
        $message .= sprintf(__("Please log in to your WordPress dashboard and check your Easy Appointments Locations, Services, Staff, and Connections settings to ensure active connections exist.\n\n", 'easy-appointments'));
        $message .= sprintf(
            /* translators: 1: Site URL, 2: Current timestamp */
            __("Website: %1\$s\nTime: %2\$s\n\n---\nEasy Appointments", 'easy-appointments'),
            $site_url,
            current_time('Y-m-d H:i:s')
        );

        $headers = array('Content-Type: text/plain; charset=UTF-8');

        // Allow filters on subject and message per WP guidelines
        $subject = apply_filters('easy_ea_notify_admin_booking_issue_subject', $subject, $site_name);
        $message = apply_filters('easy_ea_notify_admin_booking_issue_message', $message, $site_url);

        $sent = wp_mail($admin_email, $subject, $message, $headers);

        if ($sent) {
            do_action('easy_ea_admin_notified_booking_issue', $admin_email, $site_url);
            $this->send_ok_json_result(array('message' => __('Administrator notified successfully.', 'easy-appointments')));
        } else {
            $this->send_error_json_result(array('message' => __('Failed to send email notification to administrator.', 'easy-appointments')));
        }
    }

    /**
     * Parse a vacation raw time value into H:i format (handling plain HH:mm and UTC ISO strings).
     *
     * @param mixed $raw_time
     * @return string H:i format or empty string
     */
    private function parse_vacation_time_to_hi($raw_time)
    {
        if (empty($raw_time)) {
            return '';
        }

        $raw_time = trim(strval($raw_time));

        // If simple time format without 'T' e.g. "07:00" or "07:00:00"
        if (strpos($raw_time, 'T') === false) {
            if (preg_match('/^(\d{1,2}):(\d{2})/', $raw_time, $m)) {
                return sprintf('%02d:%02d', intval($m[1]), intval($m[2]));
            }
            return gmdate('H:i', strtotime($raw_time));
        }

        // If local ISO format without timezone offset (e.g. "2020-01-01T07:00:00")
        if (preg_match('/T(\d{2}:\d{2})/', $raw_time, $m) && !preg_match('/[Z\+\-]\d*$/i', $raw_time) && strpos($raw_time, 'Z') === false) {
            return $m[1];
        }

        // If ISO string with UTC 'Z' or offset (e.g. "2020-01-01T01:30:00.000Z")
        $ts = strtotime($raw_time);
        if ($ts === false) {
            if (preg_match('/T(\d{2}:\d{2})/', $raw_time, $m)) {
                return $m[1];
            }
            return '';
        }

        // Convert UTC ISO timestamp back to site timezone (WP 5.0+ compatible)
        $tz_string = get_option('timezone_string');
        if (empty($tz_string)) {
            $offset = (float) get_option('gmt_offset', 0);
            $hours = (int) $offset;
            $minutes = (int) round(abs($offset - $hours) * 60);
            $sign = $offset >= 0 ? '+' : '-';
            $tz_string = sprintf('%s%02d:%02d', $sign, abs($hours), $minutes);
        }

        try {
            $dt = new DateTime('@' . $ts);
            $dt->setTimezone(new DateTimeZone($tz_string));
            return $dt->format('H:i');
        } catch (Exception $e) {
            $gmt_offset = (float) get_option('gmt_offset', 0);
            return gmdate('H:i', $ts + (int) ($gmt_offset * 3600));
        }
    }

    /**
     * Check if a given time slot overlaps with any vacation for the specified worker on the given date.
     *
     * @param string $worker_id  The worker ID.
     * @param string $date       The date in Y-m-d format.
     * @param string $slot_start The slot start time in H:i format.
     * @param string $slot_end   The slot end time in H:i format.
     * @return bool True if the slot is blocked by a vacation.
     */
    private function is_slot_in_vacation($worker_id, $date, $slot_start, $slot_end)
    {
        $vacations_json = $this->options->get_option_value('vacations', '[]');
        $vacations = json_decode($vacations_json, true);

        if (!is_array($vacations) || empty($vacations)) {
            return false;
        }

        foreach ($vacations as $vacation) {
            // Check if worker is targeted by this vacation
            if (!empty($vacation['workers']) && is_array($vacation['workers'])) {
                $worker_found = false;
                foreach ($vacation['workers'] as $w) {
                    if (strval($w['id']) === strval($worker_id)) {
                        $worker_found = true;
                        break;
                    }
                }
                if (!$worker_found) {
                    continue;
                }
            }

            // Check if date is in vacation days
            if (empty($vacation['days']) || !in_array($date, $vacation['days'], true)) {
                continue;
            }

            // Determine if full day or partial vacation
            $is_full_day = true;
            $vac_start = null;
            $vac_end = null;

            if (!empty($vacation['time']) && is_array($vacation['time'])) {
                $time = $vacation['time'];
                if (isset($time['fullDay'])) {
                    $is_full_day = ($time['fullDay'] === true || $time['fullDay'] === '1' || $time['fullDay'] === 1 || $time['fullDay'] === 'true');
                }
                if (!$is_full_day) {
                    $raw_start = isset($time['startTime']) ? $time['startTime'] : (isset($time['from']) ? $time['from'] : '');
                    $raw_end = isset($time['endTime']) ? $time['endTime'] : (isset($time['to']) ? $time['to'] : '');
                    if ($raw_start && $raw_end) {
                        $vac_start = $this->parse_vacation_time_to_hi($raw_start);
                        $vac_end   = $this->parse_vacation_time_to_hi($raw_end);
                    }
                }
            } elseif (isset($vacation['fullDay'])) {
                $is_full_day = ($vacation['fullDay'] === true || $vacation['fullDay'] === '1' || $vacation['fullDay'] === 1 || $vacation['fullDay'] === 'true');
                if (!$is_full_day) {
                    $raw_start = isset($vacation['time_from']) ? $vacation['time_from'] : (isset($vacation['from']) ? $vacation['from'] : '');
                    $raw_end = isset($vacation['time_to']) ? $vacation['time_to'] : (isset($vacation['to']) ? $vacation['to'] : '');
                    if ($raw_start && $raw_end) {
                        $vac_start = $this->parse_vacation_time_to_hi($raw_start);
                        $vac_end   = $this->parse_vacation_time_to_hi($raw_end);
                    }
                }
            }

            if ($is_full_day) {
                // Full day vacation blocks all slots
                return true;
            }

            // Partial vacation: check time overlap
            if ($vac_start !== null && $vac_end !== null) {
                // Slot overlaps vacation if slot_start < vac_end AND slot_end > vac_start
                if ($slot_start < $vac_end && $slot_end > $vac_start) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Filter time slots against vacation data. Zeroes out the count for slots
     * that fall within a worker's vacation period so frontend shows them as unavailable.
     *
     * @param array  $slots   Array of slot arrays with 'value', 'count', etc.
     * @param string $worker  The worker ID.
     * @param string $date    The date in Y-m-d format.
     * @param string $service The service ID (used for duration lookup).
     * @return array Filtered slots.
     */
    private function filter_slots_by_vacation($slots, $worker, $date, $service)
    {
        if (empty($slots) || empty($worker) || empty($date)) {
            return $slots;
        }

        if ($this->logic->is_multiple_services_enabled()) {
            $service_ids = $this->logic->parse_service_ids($service);
            $duration = 0;
            foreach ($service_ids as $sid) {
                $svc_row = $this->models->get_row('ea_services', $sid);
                $duration += $svc_row ? intval($svc_row->duration) : 0;
            }
        } else {
            $service_row = $this->models->get_row('ea_services', $service);
            $duration = $service_row ? intval($service_row->duration) : 0;
        }

        $filtered = array();
        foreach ($slots as $slot) {
            $slot_start = $slot['value']; // e.g. '10:00'
            if ($duration > 0) {
                $slot_end = $this->compute_appointment_end_time($date, $slot_start, $duration);
            } else {
                $slot_end = $slot_start;
            }

            if ($this->is_slot_in_vacation($worker, $date, $slot_start, $slot_end)) {
                $slot['count'] = 0;
            }

            $filtered[] = $slot;
        }

        return $filtered;
    }

    public function ajax_res_appointment()
    {
        $this->validate_nonce();
        $this->validate_captcha();

        // Server-side vacation check: block booking during vacation
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $res_worker  = isset($_GET['worker'])  ? sanitize_text_field(wp_unslash($_GET['worker']))  : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $res_date    = isset($_GET['date'])    ? sanitize_text_field(wp_unslash($_GET['date']))    : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $res_start   = isset($_GET['start'])   ? sanitize_text_field(wp_unslash($_GET['start']))   : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $res_service = isset($_GET['service']) ? sanitize_text_field(wp_unslash($_GET['service'])) : '';

        if ($res_worker && $res_date && $res_start && $res_service) {
            if ($this->logic->is_multiple_services_enabled()) {
                $res_sids = $this->logic->parse_service_ids($res_service);
                $dur = 0;
                foreach ($res_sids as $sid) {
                    $svc_row = $this->models->get_row('ea_services', $sid);
                    $dur += $svc_row ? intval($svc_row->duration) : 0;
                }
            } else {
                $svc_row = $this->models->get_row('ea_services', $res_service);
                $dur = $svc_row ? intval($svc_row->duration) : 0;
            }
            $s_end = $dur > 0
                ? $this->compute_appointment_end_time($res_date, $res_start, $dur)
                : $res_start;

            if ($this->is_slot_in_vacation($res_worker, $res_date, $res_start, $s_end)) {
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('This time slot is not available because the employee is on vacation.', 'easy-appointments'))));
            }
        }

        $table = 'ea_appointments';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $data = $_GET;

        // Multi-service sequential booking (Option A: consecutive slots for one worker)
        if ($this->logic->is_multiple_services_enabled()) {
            $multi_sids = $this->logic->parse_service_ids(isset($data['service']) ? $data['service'] : '');
            if (count($multi_sids) > 1) {
                $this->create_multi_service_reservation($data, $multi_sids);
                return;
            }
            if (count($multi_sids) === 1) {
                $data['service'] = $multi_sids[0];
            }
        }

        $multiple_allowed = intval($this->options->get_option_value('is_multiple_booking_allowed', 0));
        $has_range = (!empty($data['end']) && $multiple_allowed === 1);

        // sanitize input keys (exclude server-owned fields like user, created, status, price, ip, session, end_date)
        $dont_remove = array(
            'location','service','worker','name','email','phone',
            'date','start','end','description'
        );

        foreach ($data as $key => $rem) {
            if (!in_array($key, $dont_remove, true)) unset($data[$key]);
        }

        // Unauthenticated pre-reservations must always create a new row
        unset($data['id']);
        $data['id'] = null;
        unset($data['action']);
        $data['user'] = is_user_logged_in() ? get_current_user_id() : null;

        $block_time = (int)$this->options->get_option_value('block.time', 0);

        // Load open slots
        $open_slots = $this->logic->get_open_slots(
            $data['location'], $data['service'], $data['worker'],
            $data['date'], null, true, $block_time
        );

        $slots_list = array();
        if ($multiple_allowed === 1) {
            if (!empty($data['start']) && strpos($data['start'], ',') !== false) {
                $slots_list = array_filter(array_map('trim', explode(',', $data['start'])));
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
            } else if (!empty($_GET['slots']) && is_array($_GET['slots'])) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
                $slots_list = array_filter(array_map('sanitize_text_field', wp_unslash($_GET['slots'])));
            }
        }

        // ==========================================
        // ARBITRARY MULTI-SLOT BOOKING
        // ==========================================
        if ($multiple_allowed === 1 && count($slots_list) > 1) {
            $service   = $this->models->get_row('ea_services', $data['service']);
            $duration  = intval($service->duration);
            $recurrence_id = 'rec_' . uniqid();

            $open_map = array();
            foreach ($open_slots as $slot) {
                $open_map[$slot['value']] = $slot['count'];
            }

            $success_ids = array();
            $first_response = null;

            foreach ($slots_list as $slot_start) {
                if (!isset($open_map[$slot_start]) || $open_map[$slot_start] <= 0) {
                    continue;
                }

                $slot_meta = $this->compute_appointment_end_datetime($data['date'], $slot_start, $duration);

                $single_data = $data;
                $single_data['start'] = $slot_start;
                $single_data['end']   = $slot_meta['end'];
                $single_data['end_date'] = $slot_meta['end_date'];
                $single_data['price'] = $service->price;
                $single_data['recurrence_id'] = $recurrence_id;
                $single_data['status'] = 'reservation';
                $single_data['ip'] = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
                $single_data['session'] = session_id();
                $single_data['user'] = is_user_logged_in() ? get_current_user_id() : null;

                $resp = $this->models->replace($table, $single_data, true);
                if ($resp && isset($resp->id)) {
                    if (!$first_response) {
                        $first_response = $resp;
                    }
                    $success_ids[] = $resp->id;
                }
            }

            if (empty($success_ids) || !$first_response) {
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Selected slots are no longer available', 'easy-appointments'))));
            }

            $first_response->_hash = wp_hash($first_response->id);
            $first_response->all_ids = $success_ids;
            $this->send_ok_json_result($first_response);
        } else if ($has_range) {
            // ===========================
            // MULTI-SLOT RANGE BOOKING
            // ===========================

            $service     = $this->models->get_row('ea_services', $data['service']);
            $slot_step   = isset($service->slot_step) ? intval($service->slot_step) : 30;

            $start_ts = strtotime($data['date'] . ' ' . $data['start'] . ' UTC');
            $end_ts   = strtotime($data['date'] . ' ' . $data['end'] . ' UTC');
            $day_midnight_ts = strtotime($data['date'] . ' 00:00:00 UTC');

            if ($start_ts === false || $end_ts === false || $day_midnight_ts === false || $end_ts === $start_ts) {
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Invalid range', 'easy-appointments'))));
            }

            if ($end_ts < $start_ts) {
                $end_ts += 86400;
            }

            if ($end_ts <= $start_ts) {
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Invalid range', 'easy-appointments'))));
            }

            if ($end_ts === ($day_midnight_ts + 86400)) {
                $data['end']      = '23:59:59';
                $data['end_date'] = $data['date'];
            } else {
                $data['end']      = gmdate('H:i', $end_ts);
                $data['end_date'] = gmdate('Y-m-d', $end_ts);
            }

            // create map
            $open_map = array();
            foreach ($open_slots as $slot) {
                $open_map[$slot['value']] = $slot['count'];
            }

            // check ALL slots in range
            for ($ts = $start_ts; $ts < $end_ts; $ts += $slot_step * 60) {
                $t = gmdate('H:i', $ts);
                if (!isset($open_map[$t]) || $open_map[$t] <= 0) {
                    $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Selected range not available', 'easy-appointments'))));
                }
            }

            // price calculation by duration
            $duration_minutes = ($end_ts - $start_ts) / 60;
            $unit_duration    = intval($service->duration);
            if ($unit_duration > 0) {
                $price = ($service->price / $unit_duration) * $duration_minutes;
            } else {
                $price = $service->price;
            }

            $data['price'] = round($price, 2);
        } else {
            // ===========================
            // ORIGINAL SINGLE SLOT FALLBACK
            // ===========================

            $is_free = false;

            foreach ($open_slots as $slot) {
                if ($slot['value'] === $data['start'] && $slot['count'] > 0) {
                    $is_free = true;
                    break;
                }
            }

            if (!$is_free) {
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Slot is taken', 'easy-appointments'))));
            }

            $service = $this->models->get_row('ea_services', $data['service']);
            $data['price'] = $service->price;

            $end_meta = $this->compute_appointment_end_datetime($data['date'], $data['start'], $service->duration);
            $data['end']      = $end_meta['end'];
            $data['end_date'] = $end_meta['end_date'];
        }

        // store metadata
        $data['status'] = 'reservation';
        $data['ip'] = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $data['session'] = session_id();

        $data['user'] = is_user_logged_in() ? get_current_user_id() : null;

        // EA validation
        $check = $this->logic->can_make_reservation($data);
        if (!$check['status']) {
            $this->send_err_json_result(json_encode(['err'=>true,'message'=>$check['message']]));
        }

        $response = $this->models->replace($table, $data, true);

        if ($response === false) {
            $this->send_err_json_result('{"err":true,"message":"DB error"}');
        }

        $response->_hash = wp_hash($response->id);
        $this->send_ok_json_result($response);
    }

    /**
     * Create consecutive reservation rows in ea_appointments for a multi-service booking.
     *
     * @param array $raw_input
     * @param array $service_ids
     */
    private function create_multi_service_reservation($raw_input, $service_ids)
    {
        $table = 'ea_appointments';
        $allowed = array(
            'location', 'worker', 'name', 'email', 'phone',
            'date', 'start', 'description'
        );

        $base = array();
        foreach ($allowed as $key) {
            if (isset($raw_input[$key])) {
                $base[$key] = sanitize_text_field(wp_unslash($raw_input[$key]));
            }
        }

        if (!empty($base['date'])) {
            $base['end_date'] = $base['date'];
        }

        $start_time = isset($base['start']) ? trim($base['start']) : '';
        if (strpos($start_time, ',') !== false) {
            $parts = array_filter(array_map('trim', explode(',', $start_time)));
            $start_time = !empty($parts) ? reset($parts) : '';
        }
        $base['start'] = $start_time;

        $block_time = (int) $this->options->get_option_value('block.time', 0);
        $open_slots = $this->logic->get_open_slots(
            $base['location'],
            $service_ids,
            $base['worker'],
            $base['date'],
            null,
            true,
            $block_time
        );

        $is_free = false;
        foreach ($open_slots as $slot) {
            if (isset($slot['value']) && $slot['value'] === $start_time && (int) $slot['count'] > 0) {
                $is_free = true;
                break;
            }
        }

        if (!$is_free) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Slot is taken', 'easy-appointments'))));
        }

        $base['status']  = 'reservation';
        $base['ip']      = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        $base['session'] = session_id();
        $base['user']    = is_user_logged_in() ? get_current_user_id() : null;

        $check_data = $base;
        $check_data['service'] = $service_ids[0];
        $check = $this->logic->can_make_reservation($check_data);
        if (!$check['status']) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => $check['message'])));
        }

        $group_id     = 'ms_' . uniqid();
        $cursor_ts    = strtotime($base['date'] . ' ' . $start_time . ' UTC');
        $created_rows = array();

        foreach ($service_ids as $sid) {
            $svc = $this->models->get_row('ea_services', $sid);
            if (!$svc || (int) $svc->duration <= 0 || (isset($svc->is_active) && (int) $svc->is_active === 0)) {
                $this->rollback_reservations($created_rows);
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Invalid service', 'easy-appointments'))));
            }

            $seg_date   = gmdate('Y-m-d', $cursor_ts);
            $seg_start  = gmdate('H:i', $cursor_ts);
            $seg_meta   = $this->compute_appointment_end_datetime($seg_date, $seg_start, (int) $svc->duration);
            $cursor_ts += ((int) $svc->duration * 60);

            $seg_data = $base;
            $seg_data['id']            = null;
            $seg_data['service']       = $sid;
            $seg_data['date']          = $seg_date;
            $seg_data['start']         = $seg_start;
            $seg_data['end']           = $seg_meta['end'];
            $seg_data['end_date']      = $seg_meta['end_date'];
            $seg_data['price']         = $svc->price;
            $seg_data['recurrence_id'] = $group_id;

            $res = $this->models->replace($table, $seg_data, true);
            if ($res === false || empty($res->id)) {
                $this->rollback_reservations($created_rows);
                $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('DB error', 'easy-appointments'))));
            }

            $created_rows[] = $res;
        }

        $first_row = $created_rows[0];
        $first_row->_hash = wp_hash($first_row->id);
        $first_row->recurrence_id = $group_id;
        $first_row->multi_service_ids = wp_list_pluck($created_rows, 'id');
        $this->send_ok_json_result($first_row);
    }

    /**
     * Abandon partially created reservations on multi-service failure.
     *
     * @param array $rows
     */
    private function rollback_reservations($rows)
    {
        foreach ($rows as $row) {
            if (!empty($row->id)) {
                $existing = $this->models->get_row('ea_appointments', $row->id, ARRAY_A);
                if (!empty($existing)) {
                    $existing['status'] = 'abandoned';
                    $this->models->replace('ea_appointments', $existing, true);
                }
            }
        }
    }



    public function repeatbooking_hide_ajax_res_appointment()
    {
        $this->validate_nonce();
        $this->validate_captcha();

        global $wpdb;

        $table = 'ea_appointments';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $data = $_GET;

        $allowed_keys = array(
            'location', 'service', 'worker', 'name', 'email', 'phone', 'date', 'start', 'end',
            'description', 'repeat_booking', 'recurrence_id', 'repeat_start_date', 'repeat_end_date'
        );

        foreach ($data as $key => $value) {
            if (!in_array($key, $allowed_keys, true)) {
                unset($data[$key]);
            }
        }

        unset($data['id']);
        $data['id'] = null;
        unset($data['action']);
        $data['user'] = is_user_logged_in() ? get_current_user_id() : null;

        $block_time = (int)$this->options->get_option_value('block.time', 0);

        // Validate first slot
        $open_slots = $this->logic->get_open_slots($data['location'], $data['service'], $data['worker'], $data['date'], null, true, $block_time);
        $is_free    = false;

        foreach ($open_slots as $value) {
            if ($value['value'] === $data['start'] && $value['count'] > 0) {
                $is_free = true;
                break;
            }
        }

        if (!$is_free) {
            $this->send_err_json_result(json_encode([
                'err' => true,
                'message' => __('Slot is taken', 'easy-appointments')
            ]));
        }

        // Default setup
        $data['status'] = 'reservation';
        $data['ip'] = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field( wp_unslash($_SERVER['REMOTE_ADDR'] ) ) : '';
        $data['session'] = session_id();

        $data['user'] = is_user_logged_in() ? get_current_user_id() : null;

        $service = $this->models->get_row('ea_services', $data['service']);
        $data['price'] = $service->price;

        $repeat_booking = isset($data['repeat_booking']) ? intval($data['repeat_booking']) : 0;
        $repeat_start_date = !empty($data['repeat_start_date']) && $data['repeat_start_date'] !== '0' ? $data['repeat_start_date'] : null;
        $repeat_end_date   = (!empty($data['repeat_end_date']) && strtolower($data['repeat_end_date']) !== 'never' && $data['repeat_end_date'] !== '0') 
            ? $data['repeat_end_date'] 
            : null;

        $recurrence_id = $repeat_booking > 0 ? 'rec_' . uniqid() : null;

        $initial_date = $data['date'];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $connection = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ea_connections WHERE 
            location = %d AND service = %d AND worker = %d AND is_working = 1
            AND (day_from IS NULL OR day_from <= %s)
            ORDER BY day_to DESC LIMIT 1",
            $data['location'], $data['service'], $data['worker'], $initial_date
        ));

        $connection_end_date = isset($connection->day_to) ? strtotime($connection->day_to . ' UTC') : null;

        // If custom repeat range provided, use that
        if ($repeat_booking > 0 && $repeat_start_date) {
            $initial_date = $repeat_start_date;
        } else {
            // Fallback to standard
            $initial_date = $data['date'];
        }

        if ($repeat_end_date && $connection_end_date) {
            // Pick the earlier of the two
            $repeat_end_ts = strtotime($repeat_end_date . ' UTC');
            if ($repeat_end_ts < $connection_end_date) {
                $connection_end_date = $repeat_end_ts;
            }
        }


        $success_ids = [];
        $max_occurrences = 52;
        $i = 0;
        while ($i < $max_occurrences) {
            $offset_weeks = $i * max(1, $repeat_booking);
            $current_date_ts = strtotime("+{$offset_weeks} weeks", strtotime($initial_date . ' UTC'));

            if ($repeat_booking > 0 && $i > 0 && $connection_end_date && $current_date_ts > $connection_end_date) {
                break;
            }

            $current_date = gmdate('Y-m-d', $current_date_ts);
            $end_meta = $this->compute_appointment_end_datetime($current_date, $data['start'], $service->duration);

            $current_data = $data;
            $current_data['date'] = $current_date;
            $current_data['end_date'] = $end_meta['end_date'];

            if ($recurrence_id) {
                $current_data['recurrence_id'] = $recurrence_id;
            }

            // Recalculate end time
            $current_data['end'] = $end_meta['end'];

            // Check if the slot is still available
            $open_slots = $this->logic->get_open_slots($data['location'], $data['service'], $data['worker'], $current_date, null, true, $block_time);
            $slot_free = false;
            foreach ($open_slots as $slot) {
                if ($slot['value'] === $data['start'] && $slot['count'] > 0) {
                    $slot_free = true;
                    break;
                }
            }

            if (!$slot_free) {
                $i++;
                continue;
            }

            // Can make reservation logic
            $check = $this->logic->can_make_reservation($current_data);
            if (!$check['status']) {
                $i++;
                continue;
            }

            // Insert appointment
            $response = $this->models->replace($table, $current_data, true);
            if ($response && isset($response->id)) {
                $success_ids[] = $response->id;
            }

            if ($repeat_booking === 0) {
                break;
            }

            $i++;
        }

        if (empty($success_ids)) {
            $this->send_err_json_result(json_encode([
                'err' => true,
                'message' => esc_html__('Could not create any appointments.', 'easy-appointments')
            ]));
        }

        if ($response->id) {
            $response->_hash = wp_hash($response->id);
        }

        $this->send_ok_json_result($response);
    }





    /**
     * Final Appointment creation from frontend part
     */
    public function ajax_final_appointment()
    {
        $this->validate_nonce();

        $table = 'ea_appointments';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $data = $_GET;

        unset($data['action']);

        $data['status'] = $this->options->get_option_value('default.status', 'pending');

        $app_id = !empty($data['id']) ? absint($data['id']) : 0;
        if (empty($app_id)) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Invalid appointment ID', 'easy-appointments'))));
        }

        $appointment = $this->models->get_row('ea_appointments', $app_id, ARRAY_A);

        if (empty($appointment) || empty($appointment['id'])) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Appointment not found', 'easy-appointments'))));
        }

        if (isset($appointment['status']) && $appointment['status'] !== 'reservation') {
            if (isset($appointment['status']) && in_array($appointment['status'], array('confirmed', 'pending'))) {
                $response = new stdClass();
                $response->message = 'Ok';
                $this->send_ok_json_result($response);
            }
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Invalid appointment status', 'easy-appointments'))));
        }

        // check IP
        $remote_ip = isset( $_SERVER['REMOTE_ADDR'] )
            ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
            : '';

        if ( !empty($appointment['ip']) && $appointment['ip'] !== $remote_ip ) {
            $this->send_err_json_result( '{"err":true}' );
        }

        if (empty($appointment['token'])) {
            $appointment['token'] = wp_generate_password(32, false);
        }


        if (isset($appointment['recurrence_id']) && !empty($appointment['recurrence_id'])) {
            global $wpdb;

            $recurrence_id = $appointment['recurrence_id'];
            $table_a = $wpdb->prefix . 'ea_appointments';
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $appointments = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_a} WHERE recurrence_id = %s ORDER BY start ASC, id ASC", $recurrence_id ), ARRAY_A );

            $updated_appointments = array();
            foreach ($appointments as $appointment) {
                $data['id'] = $appointment['id'];
                $appointment = $this->models->get_row('ea_appointments', $data['id'], ARRAY_A);
                $check = $this->logic->can_update_reservation($appointment, $data);
                if (!$check['status']) {
                    $resp = array(
                        'err'     => true,
                        'message' => $check['message']
                    );

                    $this->send_err_json_result(json_encode($resp));
                }

                $appointment['status'] = $this->options->get_option_value('default.status', 'pending');

                $response = $this->models->replace($table, $appointment, true);

                $meta = $this->models->get_all_rows('ea_meta_fields');
                $response = $this->save_appointment_meta_fields($appointment['id'], $data, $meta, $response);
                $updated_appointments[] = $appointment;
                // trigger new appointment
                do_action('easy_ea_new_app', $appointment['id'], $appointment, true);

                // trigger new appointment from customer
            }
            $primary_app = !empty($updated_appointments) ? $updated_appointments[0] : $appointment;
            do_action('easy_ea_new_app_from_customer', $primary_app['id'], $primary_app, true);
            do_action('easy_ea_repeat_appointment_mail_notification', $primary_app['id'], $updated_appointments);
            $this->mail->send_notification(array('id' => $primary_app['id']));
        }else {
            $check = $this->logic->can_update_reservation($appointment, $data);
            if (!$check['status']) {
                $resp = array(
                    'err'     => true,
                    'message' => $check['message']
                );

                $this->send_err_json_result(json_encode($resp));
            }

            $appointment['status'] = $this->options->get_option_value('default.status', 'pending');

            $response = $this->models->replace($table, $appointment, true);

            $meta = $this->models->get_all_rows('ea_meta_fields');
            $response = $this->save_appointment_meta_fields($appointment['id'], $data, $meta, $response);

            if ($response == false) {
                $this->send_err_json_result('{"err":true}');
            } else {
                $this->mail->send_notification(array('id' => $appointment['id']));

                // trigger send user email notification appointment
                do_action('easy_ea_user_email_notification', $appointment['id']);

                // trigger new appointment
                do_action('easy_ea_new_app', $appointment['id'], $appointment, true);

                // trigger new appointment from customer
                do_action('easy_ea_new_app_from_customer', $appointment['id'], $appointment, true);
            }
        }

        $feedback_app = !empty($primary_app) ? $primary_app : $appointment;
        $primary_app_id = isset($feedback_app['id']) ? (int) $feedback_app['id'] : 0;

        $response = new stdClass();
        $response->message = 'Ok';
        $response->appointment_id = $primary_app_id;
        $response->ask_feedback = false;

        if ($primary_app_id > 0 && $this->options->get_option_value('feedback.enabled', '0') === '1') {
            $cust_info = $this->extract_appointment_customer_info($primary_app_id, $data);
            $user_id = is_user_logged_in() ? get_current_user_id() : 0;
            if (!$this->has_user_submitted_feedback($user_id, $cust_info['email'])) {
                $response->ask_feedback = true;
                $response->feedback_email = $cust_info['email'];
                $response->feedback_name  = $cust_info['name'];
                $response->feedback_token = wp_hash('ea_feedback_' . $primary_app_id . '|' . $cust_info['email'] . '|' . $cust_info['name']);
            }
        }

        $this->send_ok_json_result($response);
    }

    /**
     * Lazily ensure the wp_ea_feedback table exists on existing installs without re-activation.
     */
    private function ensure_feedback_table_exists()
    {
        if (get_option('ea_feedback_table_ready') === '1') {
            return;
        }

        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$wpdb->prefix}ea_feedback (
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

        update_option('ea_feedback_table_ready', '1');
    }

    /**
     * Check whether this customer (by WP user_id or normalized email) has already submitted feedback.
     *
     * @param int    $user_id
     * @param string $email
     * @return bool
     */
    private function has_user_submitted_feedback($user_id, $email = '')
    {
        $this->ensure_feedback_table_exists();

        global $wpdb;
        $uid = (int) $user_id;
        $norm_email = strtolower(trim((string) $email));

        if ($uid > 0 && $norm_email !== '') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$wpdb->prefix}ea_feedback WHERE user_id = %d OR LOWER(customer_email) = %s",
                    $uid,
                    $norm_email
                )
            );
            return $count > 0;
        }

        if ($uid > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = (int) $wpdb->get_var(
                $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ea_feedback WHERE user_id = %d", $uid)
            );
            return $count > 0;
        }

        if ($norm_email !== '') {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $count = (int) $wpdb->get_var(
                $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ea_feedback WHERE LOWER(customer_email) = %s", $norm_email)
            );
            return $count > 0;
        }

        return false;
    }

    /**
     * Extract normalized customer email and name for an appointment from request payload or DB fields.
     *
     * @param int   $app_id
     * @param array $request_data
     * @return array{email:string,name:string}
     */
    private function extract_appointment_customer_info($app_id, $request_data = array())
    {
        $email = '';
        $name  = '';

        foreach (array('email', 'e-mail', 'e_mail') as $ekey) {
            if (!empty($request_data[$ekey])) {
                $candidate = sanitize_email(wp_unslash($request_data[$ekey]));
                if (is_email($candidate)) {
                    $email = strtolower(trim($candidate));
                    break;
                }
            }
        }

        foreach (array('name', 'customer_name', 'first_name') as $nkey) {
            if (!empty($request_data[$nkey])) {
                $name = sanitize_text_field(wp_unslash($request_data[$nkey]));
                break;
            }
        }

        if (($email === '' || $name === '') && $app_id > 0) {
            $app_full = $this->models->get_appintment_by_id($app_id);
            if (is_array($app_full)) {
                if ($email === '') {
                    foreach (array('email', 'e-mail', 'e_mail') as $ekey) {
                        if (!empty($app_full[$ekey]) && is_email($app_full[$ekey])) {
                            $email = strtolower(trim($app_full[$ekey]));
                            break;
                        }
                    }
                    // Also check custom EMAIL meta fields if standard slug wasn't matched
                    if ($email === '') {
                        $email_vals = $this->models->get_email_values_for_app_id($app_id);
                        if (!empty($email_vals) && is_email($email_vals[0])) {
                            $email = strtolower(trim($email_vals[0]));
                        }
                    }
                }
                if ($name === '') {
                    foreach (array('name', 'customer_name', 'first_name') as $nkey) {
                        if (!empty($app_full[$nkey])) {
                            $name = sanitize_text_field($app_full[$nkey]);
                            break;
                        }
                    }
                }
            }
        }

        return array(
            'email' => $email,
            'name'  => $name,
        );
    }

    /**
     * Submit post-booking customer feedback (enforced once per user/email).
     */
    public function ajax_submit_feedback()
    {
        $this->validate_nonce();

        if ($this->options->get_option_value('feedback.enabled', '0') !== '1') {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Customer feedback is disabled', 'easy-appointments'))));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended -- nonce already validated above
        $app_id   = isset($_POST['appointment_id']) ? absint(wp_unslash($_POST['appointment_id'])) : (isset($_GET['appointment_id']) ? absint(wp_unslash($_GET['appointment_id'])) : 0);
        $token    = isset($_POST['feedback_token']) ? sanitize_text_field(wp_unslash($_POST['feedback_token'])) : (isset($_GET['feedback_token']) ? sanitize_text_field(wp_unslash($_GET['feedback_token'])) : '');
        $fb_email = isset($_POST['feedback_email']) ? strtolower(trim(sanitize_email(wp_unslash($_POST['feedback_email'])))) : (isset($_GET['feedback_email']) ? strtolower(trim(sanitize_email(wp_unslash($_GET['feedback_email'])))) : '');
        $fb_name  = isset($_POST['feedback_name']) ? sanitize_text_field(wp_unslash($_POST['feedback_name'])) : (isset($_GET['feedback_name']) ? sanitize_text_field(wp_unslash($_GET['feedback_name'])) : '');
        $rating   = isset($_POST['rating']) ? intval(wp_unslash($_POST['rating'])) : (isset($_GET['rating']) ? intval(wp_unslash($_GET['rating'])) : 0);
        $comment  = isset($_POST['comment']) ? sanitize_textarea_field(wp_unslash($_POST['comment'])) : (isset($_GET['comment']) ? sanitize_textarea_field(wp_unslash($_GET['comment'])) : '');
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended

        $expected_token = wp_hash('ea_feedback_' . $app_id . '|' . $fb_email . '|' . $fb_name);
        if ($app_id <= 0 || empty($token) || !hash_equals($expected_token, $token)) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Invalid feedback token', 'easy-appointments'))));
        }

        if ($rating < 1 || $rating > 5) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Rating must be between 1 and 5', 'easy-appointments'))));
        }

        $appointment = $this->models->get_row('ea_appointments', $app_id, ARRAY_A);
        if (empty($appointment) || in_array($appointment['status'], array('reservation', 'abandoned'), true)) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Appointment not eligible for feedback', 'easy-appointments'))));
        }

        $cust_info = $this->extract_appointment_customer_info($app_id, array('email' => $fb_email, 'name' => $fb_name));
        $user_id   = is_user_logged_in() ? get_current_user_id() : (!empty($appointment['user']) ? (int) $appointment['user'] : 0);

        if ($this->has_user_submitted_feedback($user_id, $cust_info['email'])) {
            $resp = new stdClass();
            $resp->saved = false;
            $resp->already_submitted = true;
            $this->send_ok_json_result($resp);
        }

        $this->ensure_feedback_table_exists();

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $inserted = $wpdb->insert(
            $wpdb->prefix . 'ea_feedback',
            array(
                'appointment_id' => $app_id,
                'user_id'        => $user_id > 0 ? $user_id : null,
                'customer_email' => $cust_info['email'] !== '' ? $cust_info['email'] : null,
                'customer_name'  => $cust_info['name'] !== '' ? $cust_info['name'] : null,
                'service_id'     => !empty($appointment['service']) ? (int) $appointment['service'] : null,
                'worker_id'      => !empty($appointment['worker']) ? (int) $appointment['worker'] : null,
                'location_id'    => !empty($appointment['location']) ? (int) $appointment['location'] : null,
                'rating'         => $rating,
                'comment'        => $comment,
                'created'        => current_time('mysql'),
            ),
            array('%d', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s')
        );

        if ($inserted === false) {
            $this->send_err_json_result(wp_json_encode(array('err' => true, 'message' => esc_html__('Failed to save feedback', 'easy-appointments'))));
        }

        $resp = new stdClass();
        $resp->saved = true;
        $resp->id = (int) $wpdb->insert_id;
        $this->send_ok_json_result($resp);
    }

    /**
     * Delete one or more customer feedback entries from the admin page.
     */
    public function ajax_delete_feedback()
    {
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => esc_html__('Unauthorized', 'easy-appointments')), 401);
        }

        $this->validate_access_rights('settings', 'manage_options');
        check_ajax_referer('ea_feedback_admin', 'nonce');

        $ids = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if (isset($_POST['ids']) && is_array($_POST['ids'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $ids = array_filter(array_map('absint', wp_unslash($_POST['ids'])));
        } elseif (isset($_POST['id'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $single_id = absint(wp_unslash($_POST['id']));
            if ($single_id > 0) {
                $ids[] = $single_id;
            }
        }

        $ids = array_values(array_unique($ids));
        if (empty($ids)) {
            wp_send_json_error(array('message' => esc_html__('Invalid feedback ID', 'easy-appointments')), 400);
        }

        $this->ensure_feedback_table_exists();
        global $wpdb;
        $placeholders = implode(',', array_fill(0, count($ids), '%d'));

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared
        $deleted = $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}ea_feedback WHERE id IN ({$placeholders})", ...$ids));
        if ($deleted === false) {
            wp_send_json_error(array('message' => esc_html__('Failed to delete feedback', 'easy-appointments')), 500);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $stats = $wpdb->get_row("SELECT COUNT(*) AS total_count, COALESCE(AVG(rating), 0) AS avg_rating FROM {$wpdb->prefix}ea_feedback");

        wp_send_json_success(array(
            'deleted'     => true,
            'total_count' => (int) ($stats ? $stats->total_count : 0),
            'avg_rating'  => number_format((float) ($stats ? $stats->avg_rating : 0), 1),
        ));
    }

    public function ajax_cancel_appointment()
    {
        $this->validate_nonce();

        $table = 'ea_appointments';
        // Only read id and _hash so callers cannot overwrite arbitrary appointment columns (e.g. user, customer_id, price)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $app_id = isset($_GET['id']) ? absint(wp_unslash($_GET['id'])) : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce already validated
        $provided_hash = isset($_GET['_hash']) ? sanitize_text_field(wp_unslash($_GET['_hash'])) : '';

        if ($app_id <= 0 || $provided_hash === '' || !hash_equals(wp_hash($app_id), $provided_hash)) {
            $this->send_err_json_result('{"err":"Invalid hash"}');
        }

        $appointment = $this->models->get_row($table, $app_id, ARRAY_A);

        if (empty($appointment) || !isset($appointment['status']) || $appointment['status'] !== 'reservation') {
            $this->send_err_json_result('{"err":true}');
        }

        $remote_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
        if (!empty($appointment['ip']) && $appointment['ip'] !== $remote_ip) {
            $this->send_err_json_result('{"err":true}');
        }

        $appointment['status'] = 'abandoned';

        $response = $this->models->replace($table, $appointment, true);

        if ($response == false) {
            $this->send_err_json_result('{"err":true}');
        }

        // Abandon any sibling multi-service reservations in the same group
        if (!empty($appointment['recurrence_id']) && strpos($appointment['recurrence_id'], 'ms_') === 0) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $siblings = $wpdb->get_results(
                $wpdb->prepare("SELECT * FROM {$wpdb->prefix}ea_appointments WHERE recurrence_id = %s AND id <> %d", $appointment['recurrence_id'], $appointment['id']),
                ARRAY_A
            );
            foreach ($siblings as $sibling) {
                if (isset($sibling['status']) && $sibling['status'] === 'reservation') {
                    $sibling['status'] = 'abandoned';
                    $this->models->replace($table, $sibling, true);
                }
            }
        }

        $response = new stdClass;
        $response->data = true;

        $this->send_ok_json_result($response);
    }

    public function ajax_setting()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('settings');
        $data = $this->parse_input_data();

        $dont_remove = array(
            'id',
            'ea_key',
            'ea_value',
            'type'
        );

        foreach ($data as $key => $rem) {
            if (!in_array($key, $dont_remove)) {
                unset($data[$key]);
            }
        }

        $options = array_keys($this->options->get_options());

        if (!in_array($data['ea_key'], $options)) {
            $this->send_err_json_result('Invalid value');
        }

        $data['ea_value'] = sanitize_text_field($data['ea_value']);

        $result = $this->models->update_option($data);

        $this->send_ok_json_result($result);
    }

    public function ajax_settings()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('settings');

        $data = $this->parse_input_data();

        $response = array();

        if ($this->type === 'GET') {

            $response = $this->options->get_mixed_options();

            $this->send_ok_json_result($response);
        }

        $this->models->clear_options();

        // case of update
        if (array_key_exists('options', $data)) {

            do_action('easy_ea_update_options', $data['options']);

            foreach ($data['options'] as $option) {
                if (isset($option['ea_key']) && $option['ea_key'] === 'vacations') {
                    continue;
                }
                // update single option
                $response['options'][] = $this->models->replace('ea_options', $option);
            }
        }

        if (array_key_exists('fields', $data)) {
            foreach ($data['fields'] as $option) {
                // update single option
                $option['slug'] = EasyEAMetaFields::parse_field_slug_name($option, $this->models->get_next_meta_field_id());
                $response['fields'][] = $this->models->replace('ea_meta_fields', $option);
            }
        }

        $this->send_ok_json_result($response);
    }

    /**
     * Update all settings ajax call
     */
    public function ajax_settings_upd()
    {
        $this->validate_access_rights('settings');

        $this->parse_input_data();

        $response = array();

        if ($this->type === 'GET') {
            $response = $this->models->get_all_rows('ea_options');
        }

        $this->send_ok_json_result($response);
    }

    /**
     * Get all open time slots
     */
    public function ajax_open_times()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights( 'appointments', 'manage_options' );

        $data = $this->parse_input_data();

        if (!array_key_exists('app_id', $data)) {
            $data['app_id'] = null;
        }

        $block_time = (int)$this->options->get_option_value('block.time', 0);

        $slots = $this->logic->get_open_slots($data['location'], $data['service'], $data['worker'], $data['date'], $data['app_id'], true, $block_time);

        die(json_encode($slots));
    }

    public function ajax_appointments()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights( 'appointments', 'manage_options' );

        $data = $this->parse_input_data();

        $response = array();

        if ($this->type === 'GET') {
            $response = $this->models->get_all_appointments($data);
        }

        die(json_encode($response));
    }

    public function ajax_appointment()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights( 'appointments', 'manage_options' );

        $response = $this->parse_appointment(false);

        if ($response == false) {
            $this->send_err_json_result('err');
        }

        if ($this->type != 'NEW' && $this->type != 'UPDATE') {
            $this->send_ok_json_result($response);
        }

        $app_id = isset($response->id) ? (int)$response->id : 0;
        $status_is_notifiable = isset($this->data['status']) && in_array($this->data['status'], array('canceled', 'abandoned'), true);

        if (isset($this->data['_mail']) || $status_is_notifiable) {
            $this->mail->send_user_email_notification_action($app_id);
            $this->mail->send_admin_email_notification_action($app_id);
        }

        $this->send_ok_json_result($response);
    }

    public function ajax_change_appointment_status()
    {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized', 'easy-appointments' ) ), 401 );
        }

        if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce(
            sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ),
            'ea_ajax_check_nonce'
        ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Security check failed.', 'easy-appointments' ) ), 403 );
        }

        $this->validate_access_rights( 'appointments', 'manage_options' );

        $app_id = isset( $_REQUEST['id'] ) ? intval( $_REQUEST['id'] ) : 0;
        $new_status = isset( $_REQUEST['status'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['status'] ) ) : '';

        if ( $app_id <= 0 || empty( $new_status ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid appointment or status.', 'easy-appointments' ) ), 400 );
        }

        $allowed_statuses = array( 'pending', 'confirmed', 'canceled', 'reservation', 'abandoned' );
        if ( ! in_array( $new_status, $allowed_statuses, true ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid status value.', 'easy-appointments' ) ), 400 );
        }

        $appointment = $this->models->get_row( 'ea_appointments', $app_id, ARRAY_A );

        if ( ! $appointment ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Appointment not found.', 'easy-appointments' ) ), 404 );
        }

        $old_status = isset( $appointment['status'] ) ? $appointment['status'] : '';

        if ( $old_status === $new_status ) {
            wp_send_json_success( array(
                /* translators: 1: Appointment ID, 2: Appointment status */
                'message'     => sprintf( esc_html__( 'Appointment #%1$d is already %2$s.', 'easy-appointments' ), $app_id, $new_status ),
                'appointment' => $appointment,
            ) );
        }

        // Update appointment status
        $appointment['status'] = $new_status;

        $table = 'ea_appointments';
        $response = $this->models->replace( $table, $appointment, true );

        if ( false === $response ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Failed to update appointment status.', 'easy-appointments' ) ), 500 );
        }

        // Trigger existing events/hooks
        do_action( 'easy_ea_edit_app', $app_id );
        do_action( 'easy_ea_status_changed', $app_id, $new_status, $old_status, $appointment );

        if ( 'canceled' === $new_status ) {
            do_action( 'easy_ea_cancel_app', $app_id, $appointment );
        }

        // Send email notifications to user and admin/staff
        $this->mail->send_user_email_notification_action( $app_id );
        $this->mail->send_admin_email_notification_action( $app_id );

        $updated_row = $this->models->get_row( 'ea_appointments', $app_id, ARRAY_A );

        wp_send_json_success( array(
            /* translators: 1: Appointment ID, 2: Appointment status */
            'message'     => sprintf( esc_html__( 'Appointment #%1$d status updated to %2$s.', 'easy-appointments' ), $app_id, $new_status ),
            'appointment' => $updated_row,
        ) );
    }

    /**
     * Ensure Daily Schedule is enabled before handling schedule AJAX requests.
     */
    private function ensure_daily_schedule_enabled()
    {
        if ((string) $this->options->get_option_value('daily_schedule.enabled', '0') !== '1') {
            wp_send_json_error(array('message' => esc_html__('Daily Schedule is disabled.', 'easy-appointments')), 403);
        }
    }

    /**
     * Get full daily schedule including all time slots, statuses, details, and summary
     */
    public function ajax_get_daily_schedule()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights('appointments', 'manage_options');
        $this->ensure_daily_schedule_enabled();

        $data = $this->parse_input_data();

        $date     = !empty($data['date']) ? sanitize_text_field($data['date']) : current_time('Y-m-d');
        $location = isset($data['location']) ? (int)$data['location'] : 0;
        $service  = isset($data['service']) ? (int)$data['service'] : 0;
        $worker   = isset($data['worker']) ? (int)$data['worker'] : 0;

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = current_time('Y-m-d');
        }

        $time_format = $this->options->get_option_value('time_format', 'am-pm');

        $date_ts        = strtotime($date . ' UTC');
        $day_of_week    = gmdate('l', $date_ts);
        $date_formatted = date_i18n('F j, Y (l)', $date_ts, true);

        // Fetch services
        $services = $this->models->get_all_rows('ea_services', array(), $this->models->get_order_by_part('ea_services'));
        $service_map = array();
        foreach ($services as $s) {
            $service_map[$s->id] = $s;
        }

        $selected_service_name = '';
        if ($service > 0 && isset($service_map[$service])) {
            $selected_service_name = $service_map[$service]->name;
        } else {
            $selected_service_name = __('Daily Booking Schedule', 'easy-appointments');
        }

        // Fetch appointments for this date
        $app_filters = array('from' => $date, 'to' => $date);
        if ($location > 0) { $app_filters['location'] = $location; }
        if ($service > 0)  { $app_filters['service']  = $service; }
        if ($worker > 0)   { $app_filters['worker']   = $worker; }

        if (function_exists('ea_is_employee') && ea_is_employee()) {
            $staff_id = function_exists('ea_get_staff_id') ? ea_get_staff_id() : 0;
            if ($staff_id) {
                $app_filters['worker'] = $staff_id;
            }
        }

        $appointments = $this->models->get_all_appointments($app_filters);

        // Reference demo data fallback for May 25, 2024 if no appointments exist yet in DB for that date
        if ($date === '2024-05-25' && empty($appointments)) {
            $mock_slots = array(
                array(
                    'time'              => $this->format_daily_time('12:00', $time_format),
                    'raw_time'          => '12:00',
                    'end_time'          => $this->format_daily_time('12:30', $time_format),
                    'status'            => 'pending',
                    'customer'          => '(Blocked) Start Buffer',
                    'customer_subtitle' => 'Internal Hold',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => 'Buffer time – will delete later',
                    'appointment_id'    => 1001,
                    'is_blocked'        => true,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('12:30', $time_format),
                    'raw_time'          => '12:30',
                    'end_time'          => $this->format_daily_time('13:00', $time_format),
                    'status'            => 'confirmed',
                    'customer'          => 'Alice Johnson',
                    'customer_subtitle' => '',
                    'phone'             => '555-123-4567',
                    'email'             => 'alice@example.com',
                    'description'       => __('Initial Consultation', 'easy-appointments'),
                    'appointment_id'    => 1002,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('13:00', $time_format),
                    'raw_time'          => '13:00',
                    'end_time'          => $this->format_daily_time('13:30', $time_format),
                    'status'            => 'available',
                    'customer'          => '—',
                    'customer_subtitle' => '',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => __('Available Slot', 'easy-appointments'),
                    'appointment_id'    => null,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('13:30', $time_format),
                    'raw_time'          => '13:30',
                    'end_time'          => $this->format_daily_time('14:00', $time_format),
                    'status'            => 'confirmed',
                    'customer'          => 'Michael Brown',
                    'customer_subtitle' => '',
                    'phone'             => '555-987-6543',
                    'email'             => 'michael@example.com',
                    'description'       => __('Follow-up Session', 'easy-appointments'),
                    'appointment_id'    => 1003,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('14:00', $time_format),
                    'raw_time'          => '14:00',
                    'end_time'          => $this->format_daily_time('14:30', $time_format),
                    'status'            => 'pending',
                    'customer'          => '(Blocked) Break',
                    'customer_subtitle' => 'Lunch / Break - will delete later',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => 'Lunch / Break – will delete later',
                    'appointment_id'    => 1004,
                    'is_blocked'        => true,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('14:30', $time_format),
                    'raw_time'          => '14:30',
                    'end_time'          => $this->format_daily_time('15:00', $time_format),
                    'status'            => 'available',
                    'customer'          => '—',
                    'customer_subtitle' => '',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => __('Available Slot', 'easy-appointments'),
                    'appointment_id'    => null,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('15:00', $time_format),
                    'raw_time'          => '15:00',
                    'end_time'          => $this->format_daily_time('15:30', $time_format),
                    'status'            => 'confirmed',
                    'customer'          => 'Sophia Davis',
                    'customer_subtitle' => '',
                    'phone'             => '555-456-7890',
                    'email'             => 'sophia@example.com',
                    'description'       => __('Consultation & Review', 'easy-appointments'),
                    'appointment_id'    => 1005,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('15:30', $time_format),
                    'raw_time'          => '15:30',
                    'end_time'          => $this->format_daily_time('16:00', $time_format),
                    'status'            => 'available',
                    'customer'          => '—',
                    'customer_subtitle' => '',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => __('Available Slot', 'easy-appointments'),
                    'appointment_id'    => null,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('16:00', $time_format),
                    'raw_time'          => '16:00',
                    'end_time'          => $this->format_daily_time('16:30', $time_format),
                    'status'            => 'confirmed',
                    'customer'          => 'Daniel Wilson',
                    'customer_subtitle' => '',
                    'phone'             => '555-321-0987',
                    'email'             => 'daniel@example.com',
                    'description'       => __('Client Appointment', 'easy-appointments'),
                    'appointment_id'    => 1006,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('16:30', $time_format),
                    'raw_time'          => '16:30',
                    'end_time'          => $this->format_daily_time('17:00', $time_format),
                    'status'            => 'available',
                    'customer'          => '—',
                    'customer_subtitle' => '',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => __('Available Slot', 'easy-appointments'),
                    'appointment_id'    => null,
                    'is_blocked'        => false,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
                array(
                    'time'              => $this->format_daily_time('17:00', $time_format),
                    'raw_time'          => '17:00',
                    'end_time'          => $this->format_daily_time('17:30', $time_format),
                    'status'            => 'pending',
                    'customer'          => '(Blocked) End Buffer',
                    'customer_subtitle' => '',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => 'Buffer time – will delete later',
                    'appointment_id'    => 1007,
                    'is_blocked'        => true,
                    'service'           => $service ?: 1,
                    'location'          => $location ?: 1,
                    'worker'            => $worker ?: 1,
                    'price'             => null,
                ),
            );

            wp_send_json(array(
                'success' => true,
                'data'    => array(
                    'date'           => $date,
                    'date_formatted' => $date_formatted,
                    'service_name'   => __('Daily Booking Schedule', 'easy-appointments'),
                    'slots'          => $mock_slots,
                    'summary'        => array(
                        'confirmed' => 4,
                        'pending'   => 3,
                        'available' => 4,
                        'total'     => 11,
                    ),
                ),
            ));
        }

        // Index appointments by start time (H:i)
        $apps_by_time = array();
        foreach ($appointments as $app) {
            if ($app->status === 'canceled') {
                continue;
            }
            $t = substr($app->start, 0, 5);
            if (!isset($apps_by_time[$t])) {
                $apps_by_time[$t] = array();
            }
            $apps_by_time[$t][] = $app;
        }

        // Fetch connections for working hours on this day
        global $wpdb;

        $loc_filter = ($location > 0) ? $location : 0;
        $srv_filter = ($service > 0) ? $service : 0;
        $wrk_filter = ($worker > 0) ? $worker : 0;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Querying live custom connections table for daily schedule.
        $connections = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ea_connections
                WHERE is_working = 1
                  AND (day_from IS NULL OR day_from <= %s)
                  AND (day_to IS NULL OR day_to >= %s)
                  AND (%d = 0 OR location = %d)
                  AND (%d = 0 OR service = %d)
                  AND (%d = 0 OR worker = %d)
                ORDER BY time_from ASC",
                $date,
                $date,
                $loc_filter,
                $loc_filter,
                $srv_filter,
                $srv_filter,
                $wrk_filter,
                $wrk_filter
            )
        );

        // If no date-bounded connections found, check general active connections
        if (empty($connections)) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Querying live custom connections table for fallback daily schedule.
            $connections = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$wpdb->prefix}ea_connections
                    WHERE is_working = 1
                      AND (%d = 0 OR location = %d)
                      AND (%d = 0 OR service = %d)
                      AND (%d = 0 OR worker = %d)
                    ORDER BY time_from ASC",
                    $loc_filter,
                    $loc_filter,
                    $srv_filter,
                    $srv_filter,
                    $wrk_filter,
                    $wrk_filter
                )
            );
        }

        // Determine working time intervals and slot steps
        $working_slots = array();
        foreach ($connections as $conn) {
            $allowed_days = array_map('trim', explode(',', $conn->day_of_week));
            if (!in_array($day_of_week, $allowed_days, true)) {
                continue;
            }

            $svc = isset($service_map[$conn->service]) ? $service_map[$conn->service] : null;
            $duration  = ($svc && !empty($svc->duration)) ? (int)$svc->duration : 30;
            $slot_step = ($svc && !empty($svc->slot_step)) ? (int)$svc->slot_step : $duration;

            $start_sec = $this->logic->parse_wall_time($conn->time_from);
            $end_sec   = $this->logic->get_connection_upper_time($conn->time_to);

            $step_sec = $slot_step * 60;
            if ($step_sec <= 0) {
                $step_sec = 1800;
            }

            $cur_sec = $start_sec;
            while (($cur_sec + ($duration * 60)) <= $end_sec) {
                $t_key = gmdate('H:i', $cur_sec);
                if (!isset($working_slots[$t_key])) {
                    $working_slots[$t_key] = array(
                        'time'       => $t_key,
                        'duration'   => $duration,
                        'service'    => $conn->service,
                        'location'   => $conn->location,
                        'worker'     => $conn->worker,
                        'slot_count' => (int)($conn->slot_count ?: 1),
                    );
                }
                $cur_sec += $step_sec;
            }
        }

        // If working slots are empty and no appointments exist, provide business hours (09:00 - 17:00)
        if (empty($working_slots) && empty($apps_by_time)) {
            $fallback_dur = (!empty($services) && !empty($services[0]->duration)) ? (int)$services[0]->duration : 30;
            $cur = $this->logic->parse_wall_time('09:00');
            $end = $this->logic->parse_wall_time('17:00');
            while ($cur < $end) {
                $t_key = gmdate('H:i', $cur);
                $working_slots[$t_key] = array(
                    'time'       => $t_key,
                    'duration'   => $fallback_dur,
                    'service'    => $service ?: (!empty($services) ? $services[0]->id : 1),
                    'location'   => $location ?: 1,
                    'worker'     => $worker ?: 1,
                    'slot_count' => 1,
                );
                $cur += ($fallback_dur * 60);
            }
        }

        $all_times = array_unique(array_merge(array_keys($working_slots), array_keys($apps_by_time)));
        sort($all_times);

        $slots = array();
        $confirmed_count = 0;
        $pending_count   = 0;
        $available_count = 0;

        foreach ($all_times as $t) {
            $has_apps = isset($apps_by_time[$t]) && !empty($apps_by_time[$t]);

            if ($has_apps) {
                foreach ($apps_by_time[$t] as $app) {
                    $status = strtolower($app->status ?: 'pending');
                    if ($status === 'confirmed') {
                        $confirmed_count++;
                    } else {
                        $pending_count++;
                    }

                    $is_blocked = false;
                    $customer_subtitle = '';
                    $name = trim($app->name ?: '');
                    $desc = trim($app->description ?: '');

                    if (stripos($name, '(Blocked)') !== false || stripos($name, 'Blocked') === 0) {
                        $is_blocked = true;
                        if (strpos($name, "\n") !== false) {
                            $parts = explode("\n", $name, 2);
                            $name = trim($parts[0]);
                            $customer_subtitle = trim($parts[1]);
                        } elseif (stripos($name, 'Start Buffer') !== false) {
                            $customer_subtitle = __('Internal Hold', 'easy-appointments');
                        } elseif (stripos($name, 'Break') !== false) {
                            $customer_subtitle = __('Lunch / Break - will delete later', 'easy-appointments');
                        }
                    }

                    $slots[] = array(
                        'time'              => $this->format_daily_time($t, $time_format),
                        'raw_time'          => $t,
                        'end_time'          => $this->format_daily_time(substr($app->end, 0, 5), $time_format),
                        'status'            => $status,
                        'customer'          => $name ?: '—',
                        'customer_subtitle' => $customer_subtitle,
                        'phone'             => !empty($app->phone) ? $app->phone : '—',
                        'email'             => !empty($app->email) ? $app->email : '—',
                        'description'       => !empty($desc) ? $desc : '—',
                        'appointment_id'    => (int)$app->id,
                        'is_blocked'        => $is_blocked,
                        'service'           => (int)$app->service,
                        'location'          => (int)$app->location,
                        'worker'            => (int)$app->worker,
                        'price'             => $app->price,
                    );
                }
            } else {
                $available_count++;
                $w_info = isset($working_slots[$t]) ? $working_slots[$t] : array();
                $dur = isset($w_info['duration']) ? $w_info['duration'] : 30;
                $end_ts = $this->logic->parse_wall_time($t) + ($dur * 60);
                $end_t = gmdate('H:i', $end_ts);

                $slots[] = array(
                    'time'              => $this->format_daily_time($t, $time_format),
                    'raw_time'          => $t,
                    'end_time'          => $this->format_daily_time($end_t, $time_format),
                    'status'            => 'available',
                    'customer'          => '—',
                    'customer_subtitle' => '',
                    'phone'             => '—',
                    'email'             => '—',
                    'description'       => __('Available Slot', 'easy-appointments'),
                    'appointment_id'    => null,
                    'is_blocked'        => false,
                    'service'           => isset($w_info['service']) ? (int)$w_info['service'] : $service,
                    'location'          => isset($w_info['location']) ? (int)$w_info['location'] : $location,
                    'worker'            => isset($w_info['worker']) ? (int)$w_info['worker'] : $worker,
                    'price'             => null,
                );
            }
        }

        wp_send_json(array(
            'success' => true,
            'data'    => array(
                'date'           => $date,
                'date_formatted' => $date_formatted,
                'service_name'   => $selected_service_name,
                'slots'          => $slots,
                'summary'        => array(
                    'confirmed' => $confirmed_count,
                    'pending'   => $pending_count,
                    'available' => $available_count,
                    'total'     => count($slots),
                ),
            ),
        ));
    }

    /**
     * Quick block a daily schedule slot (creates a pending blocked appointment)
     */
    public function ajax_block_daily_slot()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights('appointments', 'manage_options');
        $this->ensure_daily_schedule_enabled();

        $data = $this->parse_input_data();

        $date        = !empty($data['date']) ? sanitize_text_field($data['date']) : current_time('Y-m-d');
        $time        = !empty($data['time']) ? sanitize_text_field($data['time']) : '';
        $title       = !empty($data['title']) ? sanitize_text_field($data['title']) : '(Blocked) Hold';
        $subtitle    = !empty($data['subtitle']) ? sanitize_text_field($data['subtitle']) : '';
        $notes       = !empty($data['description']) ? sanitize_textarea_field($data['description']) : '';
        $service_id  = !empty($data['service']) ? (int)$data['service'] : 0;
        $location_id = !empty($data['location']) ? (int)$data['location'] : 0;
        $worker_id   = !empty($data['worker']) ? (int)$data['worker'] : 0;

        if (empty($time)) {
            wp_send_json_error(array('message' => esc_html__('Time is required.', 'easy-appointments')), 400);
        }

        if ($service_id <= 0) {
            $services = $this->models->get_all_rows('ea_services');
            $service_id = !empty($services) ? (int)$services[0]->id : 1;
        }
        if ($location_id <= 0) {
            $locations = $this->models->get_all_rows('ea_locations');
            $location_id = !empty($locations) ? (int)$locations[0]->id : 1;
        }
        if ($worker_id <= 0) {
            $workers = $this->models->get_all_rows('ea_staff');
            $worker_id = !empty($workers) ? (int)$workers[0]->id : 1;
        }

        $service_row = $this->models->get_row('ea_services', $service_id);
        $duration    = ($service_row && !empty($service_row->duration)) ? (int)$service_row->duration : 30;

        $end_time = $this->compute_appointment_end_time($date, $time, $duration);
        if ($end_time === '') {
            $end_time = gmdate('H:i', strtotime('2000-01-01 ' . $time . ' UTC') + ($duration * 60));
        }

        $customer_name = $title;
        if (!empty($subtitle)) {
            $customer_name .= "\n" . $subtitle;
        }

        $app_data = array(
            'location'    => $location_id,
            'service'     => $service_id,
            'worker'      => $worker_id,
            'name'        => $customer_name,
            'email'       => '',
            'phone'       => '',
            'date'        => $date,
            'start'       => $time . ':00',
            'end'         => (strlen($end_time) === 5) ? ($end_time . ':00') : $end_time,
            'end_date'    => $date,
            'description' => $notes,
            'status'      => 'pending',
            'price'       => 0.00,
        );

        $inserted = $this->models->replace('ea_appointments', $app_data);

        if (!$inserted) {
            wp_send_json_error(array('message' => esc_html__('Failed to block slot.', 'easy-appointments')), 500);
        }

        global $wpdb;
        $app_id = $inserted ? (int)$inserted : (int)$wpdb->insert_id;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Querying custom meta fields table.
        $name_field = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}ea_meta_fields WHERE slug = 'name'");
        if ($name_field) {
            $this->models->replace('ea_fields', array(
                'app_id'   => $app_id,
                'field_id' => $name_field->id,
                'value'    => $customer_name,
            ));
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Querying custom meta fields table.
        $desc_field = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}ea_meta_fields WHERE slug = 'description' OR slug = 'comment'");
        if ($desc_field && !empty($notes)) {
            $this->models->replace('ea_fields', array(
                'app_id'   => $app_id,
                'field_id' => $desc_field->id,
                'value'    => $notes,
            ));
        }

        wp_send_json_success(array(
            'message'        => esc_html__('Slot blocked successfully.', 'easy-appointments'),
            'appointment_id' => $app_id,
        ));
    }

    private function format_daily_time($time_hi, $format)
    {
        if (empty($time_hi)) {
            return '';
        }
        $ts = strtotime('2000-01-01 ' . $time_hi . ' UTC');
        if ($format === 'am-pm') {
            return gmdate('g:i A', $ts);
        }
        return gmdate('H:i', $ts);
    }

    public function delete_selected_appointment()
    {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error(array('message' => esc_html__('Unauthorized', 'easy-appointments')), 401);
        }

        if (!isset($_POST['appointments_nonce']) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['appointments_nonce'] ) ), 'appointments_nonce')) {
            wp_send_json_error(array('message' => esc_html__('Security check failed.', 'easy-appointments')));
        }

        $this->validate_access_rights( 'appointments', 'manage_options' );
        
        if (!isset($_POST['appointments']) || !is_array($_POST['appointments'])) {
            wp_send_json_error(array('message' => esc_html__('No appointments selected.', 'easy-appointments') ));
        }

        $response = $this->delete_parse_appointment(false);

        if ($response == false) {
            $this->send_err_json_result('err');
        }

        $this->send_ok_json_result($response);
    }

    /**
     * Service model
     */
    public function ajax_service()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('services');

        $this->parse_single_model('ea_services');
    }
    /**
     * Persist service sequence order.
     */
    public function ajax_update_order()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights('services', 'manage_options');

        $raw_data = file_get_contents('php://input');
        $data     = json_decode($raw_data, true);

        if (!is_array($data) || empty($data['sequence_data']) || !is_array($data['sequence_data'])) {
            wp_send_json(array('status' => false), 400);
        }

        $saved = $this->update_multiple_service_sequences($data['sequence_data']);
        if (!$saved) {
            wp_send_json(array('status' => false), 400);
        }

        wp_send_json(array('status' => true));
    }

    /**
     * Update sequence column for multiple services.
     *
     * @param array $data List of ['id' => int, 'sequence' => int] entries.
     * @return bool True if at least one valid row was processed without DB error.
     */
    public function update_multiple_service_sequences($data)
    {
        if (!is_array($data) || empty($data)) {
            return false;
        }

        global $wpdb;
        $table_name      = $wpdb->prefix . 'ea_services';
        $processed_count = 0;

        foreach ($data as $row) {
            if (!is_array($row) || !isset($row['id']) || !isset($row['sequence'])) {
                continue;
            }

            if (!is_numeric($row['id']) || !is_numeric($row['sequence'])) {
                continue;
            }

            $id       = absint($row['id']);
            $sequence = intval($row['sequence']);

            if ($id <= 0 || $sequence < 0) {
                continue;
            }

            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $updated = $wpdb->update(
                $table_name,
                array('sequence' => $sequence),
                array('id' => $id),
                array('%d'),
                array('%d')
            );

            if ($updated === false) {
                return false;
            }

            $processed_count++;
        }

        if ($processed_count > 0) {
            // Ensure any unsequenced services (sequence <= 0) do not sort ahead of
            // explicitly ordered rows when ordered by sequence ASC.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom services table.
            $unsequenced_ids = $wpdb->get_col("SELECT id FROM {$table_name} WHERE sequence <= 0 ORDER BY id ASC");
            if (!empty($unsequenced_ids)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom services table.
                $next_sequence = (int) $wpdb->get_var("SELECT COALESCE(MAX(sequence), 0) FROM {$table_name}") + 1;
                foreach ($unsequenced_ids as $unsequenced_id) {
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $wpdb->update(
                        $table_name,
                        array('sequence' => $next_sequence),
                        array('id' => absint($unsequenced_id)),
                        array('%d'),
                        array('%d')
                    );
                    $next_sequence++;
                }
            }
        }

        return $processed_count > 0;
    }
    

    /**
     * Services collection
     */
    public function ajax_services()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.DB.PreparedSQL.NotPrepared

        $this->validate_admin_nonce();

        $this->validate_access_rights('services');

        $this->parse_input_data();

        global $wpdb;
        $table = $wpdb->prefix . 'ea_services';

        $is_paginated = isset($_GET['paged']) || isset($_POST['paged']);

        if ($is_paginated) {
            $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
            if (isset($_POST['paged'])) {
                $paged = max(1, absint($_POST['paged']));
            }
            $per_page = $this->get_validated_per_page(10);
            $offset = ($paged - 1) * $per_page;

            $search = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
            if (isset($_POST['search'])) {
                $search = sanitize_text_field(wp_unslash($_POST['search']));
            }

            $search_sql = '';
            $params = array();

            if (!empty($search)) {
                $search_sql = "WHERE name LIKE %s OR description LIKE %s";
                $like = '%' . $wpdb->esc_like($search) . '%';
                $params = array($like, $like);
            }

            $total_sql = "SELECT COUNT(*) FROM $table " . ($search_sql ? $search_sql : '');
            if (!empty($params)) {
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom table with secure prepared parameters.
                $total_records = $wpdb->get_var($wpdb->prepare($total_sql, ...$params));
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom table with static safe query.
                $total_records = $wpdb->get_var($total_sql);
            }

            $sortBy = isset($_GET['sortBy']) ? sanitize_text_field($_GET['sortBy']) : 'id';
            if (isset($_POST['sortBy'])) {
                $sortBy = sanitize_text_field($_POST['sortBy']);
            }
            $sortDir = isset($_GET['sortDir']) && strtoupper($_GET['sortDir']) === 'ASC' ? 'ASC' : 'DESC';
            if (isset($_POST['sortDir'])) {
                $sortDir = strtoupper($_POST['sortDir']) === 'ASC' ? 'ASC' : 'DESC';
            }

            $allowed_columns = array('id', 'name', 'duration', 'slot_step', 'block_before', 'block_after', 'daily_limit', 'price', 'advance_booking_days', 'description', 'sequence', 'is_active');
            if (!in_array($sortBy, $allowed_columns, true)) {
                $sortBy = 'id';
            }

            $order_by_clause = ($sortBy === 'sequence') ? "sequence $sortDir, id ASC" : "$sortBy $sortDir";
            $query_sql = "SELECT * FROM $table " . ($search_sql ? $search_sql : '') . " ORDER BY $order_by_clause LIMIT %d OFFSET %d";
            $query_params = array_merge($params, array($per_page, $offset));

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fetching paginated results from custom table.
            $data = $wpdb->get_results($wpdb->prepare($query_sql, ...$query_params));

            $this->attach_connections_count($data, 'service');

            $response = array(
                'data' => $data,
                'total_pages' => ceil($total_records / $per_page),
                'paged' => $paged,
                'total_records' => intval($total_records)
            );
        } else {
            $response = array();
            $sortByParam = isset($_REQUEST['sortBy']) ? sanitize_text_field(wp_unslash($_REQUEST['sortBy'])) : '';
            if ($sortByParam === 'sequence') {
                $rawSortDir = isset($_REQUEST['sortDir']) ? sanitize_text_field(wp_unslash($_REQUEST['sortDir'])) : 'ASC';
                $sortDirParam = strtoupper($rawSortDir) === 'DESC' ? 'DESC' : 'ASC';
                $orderPart = array('sequence' => $sortDirParam, 'id' => 'ASC');
            } else {
                $orderPart = $this->models->get_order_by_part('ea_services');
            }
            if ($this->type === 'GET') {
                $response = $this->models->get_all_rows('ea_services', array(), $orderPart);
            }
        }

        header("Content-Type: application/json");
        die(json_encode($response));

        // phpcs:enable
    }

    /**
     * Locations collection
     */
    public function ajax_locations()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.DB.PreparedSQL.NotPrepared

        $this->validate_admin_nonce();

        $this->validate_access_rights('locations');

        $this->parse_input_data();

        global $wpdb;
        $table = $wpdb->prefix . 'ea_locations';

        $is_paginated = isset($_GET['paged']) || isset($_POST['paged']);

        if ($is_paginated) {
            $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
            if (isset($_POST['paged'])) {
                $paged = max(1, absint($_POST['paged']));
            }
            $per_page = $this->get_validated_per_page(10);
            $offset = ($paged - 1) * $per_page;

            $search = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
            if (isset($_POST['search'])) {
                $search = sanitize_text_field(wp_unslash($_POST['search']));
            }

            $search_sql = '';
            $params = array();

            if (!empty($search)) {
                $search_sql = "WHERE name LIKE %s OR address LIKE %s OR location LIKE %s";
                $like = '%' . $wpdb->esc_like($search) . '%';
                $params = array($like, $like, $like);
            }

            $total_sql = "SELECT COUNT(*) FROM $table " . ($search_sql ? $search_sql : '');
            if (!empty($params)) {
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom table with secure prepared parameters.
                $total_records = $wpdb->get_var($wpdb->prepare($total_sql, ...$params));
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom table with static safe query.
                $total_records = $wpdb->get_var($total_sql);
            }

            $sortBy = isset($_GET['sortBy']) ? sanitize_text_field($_GET['sortBy']) : 'id';
            if (isset($_POST['sortBy'])) {
                $sortBy = sanitize_text_field($_POST['sortBy']);
            }
            $sortDir = isset($_GET['sortDir']) && strtoupper($_GET['sortDir']) === 'ASC' ? 'ASC' : 'DESC';
            if (isset($_POST['sortDir'])) {
                $sortDir = strtoupper($_POST['sortDir']) === 'ASC' ? 'ASC' : 'DESC';
            }

            $allowed_columns = array('id', 'name', 'address', 'location', 'description');
            if (!in_array($sortBy, $allowed_columns)) {
                $sortBy = 'id';
            }

            $query_sql = "SELECT * FROM $table " . ($search_sql ? $search_sql : '') . " ORDER BY $sortBy $sortDir LIMIT %d OFFSET %d";
            $query_params = array_merge($params, array($per_page, $offset));

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fetching paginated results from custom table.
            $data = $wpdb->get_results($wpdb->prepare($query_sql, ...$query_params));

            $this->attach_connections_count($data, 'location');

            $response = array(
                'data' => $data,
                'total_pages' => ceil($total_records / $per_page),
                'paged' => $paged,
                'total_records' => intval($total_records)
            );
        } else {
            $response = array();
            $orderPart = $this->models->get_order_by_part('ea_locations');
            if ($this->type === 'GET') {
                $response = $this->models->get_all_rows('ea_locations', array(), $orderPart);
            }
        }

        header("Content-Type: application/json");
        die(json_encode($response));

        // phpcs:enable
    }

    /**
     * Single location
     */
    public function ajax_location()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('locations');

        $this->parse_single_model('ea_locations');
    }

    /**
     * Workers collection
     */
    public function ajax_workers()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.DB.PreparedSQL.NotPrepared

        $this->validate_admin_nonce();

        $this->validate_access_rights('workers');

        $this->parse_input_data();

        global $wpdb;
        $table = $wpdb->prefix . 'ea_staff';

        $is_paginated = isset($_GET['paged']) || isset($_POST['paged']);

        if ($is_paginated) {
            $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
            if (isset($_POST['paged'])) {
                $paged = max(1, absint($_POST['paged']));
            }
            $per_page = $this->get_validated_per_page(10);
            $offset = ($paged - 1) * $per_page;

            $search = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
            if (isset($_POST['search'])) {
                $search = sanitize_text_field(wp_unslash($_POST['search']));
            }

            $search_sql = '';
            $params = array();

            if (!empty($search)) {
                $search_sql = "WHERE name LIKE %s OR email LIKE %s OR phone LIKE %s OR description LIKE %s";
                $like = '%' . $wpdb->esc_like($search) . '%';
                $params = array($like, $like, $like, $like);
            }

            $total_sql = "SELECT COUNT(*) FROM $table " . ($search_sql ? $search_sql : '');
            if (!empty($params)) {
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom table with secure prepared parameters.
                $total_records = $wpdb->get_var($wpdb->prepare($total_sql, ...$params));
            } else {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Querying custom table with static safe query.
                $total_records = $wpdb->get_var($total_sql);
            }

            $sortBy = isset($_GET['sortBy']) ? sanitize_text_field($_GET['sortBy']) : 'id';
            if (isset($_POST['sortBy'])) {
                $sortBy = sanitize_text_field($_POST['sortBy']);
            }
            $sortDir = isset($_GET['sortDir']) && strtoupper($_GET['sortDir']) === 'ASC' ? 'ASC' : 'DESC';
            if (isset($_POST['sortDir'])) {
                $sortDir = strtoupper($_POST['sortDir']) === 'ASC' ? 'ASC' : 'DESC';
            }

            $allowed_columns = array('id', 'name', 'email', 'phone', 'description');
            if (!in_array($sortBy, $allowed_columns)) {
                $sortBy = 'id';
            }

            $query_sql = "SELECT * FROM $table " . ($search_sql ? $search_sql : '') . " ORDER BY $sortBy $sortDir LIMIT %d OFFSET %d";
            $query_params = array_merge($params, array($per_page, $offset));

            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Fetching paginated results from custom table.
            $data = $wpdb->get_results($wpdb->prepare($query_sql, ...$query_params));

            $this->attach_connections_count($data, 'worker');

            $response = array(
                'data' => $data,
                'total_pages' => ceil($total_records / $per_page),
                'paged' => $paged,
                'total_records' => intval($total_records)
            );
        } else {
            $response = array();
            $orderPart = $this->models->get_order_by_part('ea_workers');
            if ($this->type === 'GET') {
                $response = $this->models->get_all_rows('ea_staff', array(), $orderPart);
            }
        }

        header("Content-Type: application/json");

        die(json_encode($response));

        // phpcs:enable
    }

    public function ajax_is_pro_exist()
    {
        $this->validate_admin_nonce();
        $response = false;
        if (
            is_plugin_active( 'easy-appointments-connect/main.php' ) ||
            is_plugin_active( 'ea-google-calendar/ea-google-calendar.php' ) ||
            is_plugin_active( 'ea-outlook/ea-outlook.php' ) ||
            defined( 'EAGC_VERSION' ) ||
            defined( 'EAOL_VERSION' ) ||
            class_exists( 'EAGC_Plugin' ) ||
            class_exists( 'EAOL_Plugin' )
        ) {
            $response = true;
        }
        header("Content-Type: application/json");

        die(json_encode($response));
    }

    /**
     * Single worker
     */
    public function ajax_worker()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('workers');

        $this->parse_single_model('ea_staff');
    }

    /**
     * Attach linked connection counts onto paginated rows for a given foreign-key column.
     *
     * @param array  $data   Result rows containing an `id` property.
     * @param string $column Column name in `ea_connections` ('service', 'location', or 'worker').
     */
    private function attach_connections_count($data, $column)
    {
        if (empty($data) || !in_array($column, array('service', 'location', 'worker'), true)) {
            return;
        }

        $ids = array_values(array_filter(array_map(function ($item) {
            return isset($item->id) ? absint($item->id) : 0;
        }, $data)));

        $conn_counts = array();
        if (!empty($ids)) {
            global $wpdb;
            $conn_table   = $wpdb->prefix . 'ea_connections';
            $placeholders = implode(',', array_fill(0, count($ids), '%d'));
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            $conn_query   = $wpdb->prepare("SELECT {$column} AS item_id, COUNT(*) AS cnt FROM {$conn_table} WHERE {$column} IN ({$placeholders}) GROUP BY {$column}", $ids);
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Aggregating connection counts for displayed items.
            $conn_rows    = $wpdb->get_results($conn_query);
            if (is_array($conn_rows)) {
                foreach ($conn_rows as $conn_row) {
                    $conn_counts[absint($conn_row->item_id)] = intval($conn_row->cnt);
                }
            }
        }

        foreach ($data as $item) {
            $item_id = isset($item->id) ? absint($item->id) : 0;
            $item->connections_count = isset($conn_counts[$item_id]) ? $conn_counts[$item_id] : 0;
        }
    }

    /**
     * Workers collection
     */
    public function ajax_connections()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('connections');

        $this->parse_input_data();

        $response = array();

        if ($this->type === 'GET') {
            $response = $this->models->get_all_rows('ea_connections');
        }

        header("Content-Type: application/json");

        die(json_encode($response));
    }

    /**
     * Single connection
     */
    public function ajax_connection()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('connections');

        $this->parse_single_model('ea_connections');
    }

    /**
     * Get list of free days inside month
     */
    public function ajax_month_status()
    {
        $this->validate_nonce('reports');

        $data = $this->parse_input_data();

        $response = $this->report->get_available_dates($data['location'], $data['service'], $data['worker'], $data['month'], $data['year']);

        $this->send_ok_json_result($response);
    }

    public function ajax_field()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('settings');

        // we need to add slug
        $data = $this->parse_input_data();

        $table = 'ea_meta_fields';

        // we need to parse new and update case
        if ($this->type == 'NEW' || $this->type == 'UPDATE') {

            $data['slug'] = EasyEAMetaFields::parse_field_slug_name($data, $this->models->get_next_meta_field_id());

            $response = $this->models->replace($table, $data, true);

            if ($response == false) {
                $this->send_err_json_result('{"err":true}');
            }

            $this->send_ok_json_result($response);
        }

        $this->parse_single_model($table);
    }

    public function ajax_fields()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('settings');

        $data = $this->parse_input_data();

        $response = array();

        if ($this->type === 'GET') {
//            $response = $this->models->get_all_rows('ea_meta_fields', $data);
            $response = $this->models->get_all_rows('ea_meta_fields');
        }

        die(json_encode($response));
    }

    public function ajax_default_template()
    {
        $this->validate_admin_nonce();
        $this->validate_access_rights('settings');

        $content = $this->mail->get_default_admin_template();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        wp_die($content);
    }

    /**
     * Errors for tools page
     */
    public function ajax_errors()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('tools');

        $this->parse_input_data();

        $response = array();
        
        if ($this->type === 'GET') {
            $response = $this->models->get_all_rows('ea_error_logs');
        }

        die(json_encode($response));
    }

    public function ajax_test_mail()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('tools');
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $address = isset($_POST['address']) ? sanitize_textarea_field( wp_unslash($_POST['address'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $native = isset($_POST['native']) ? sanitize_text_field( wp_unslash($_POST['native'])) : '';

        if (!filter_var($address, FILTER_VALIDATE_EMAIL)) {
            die(esc_html__('Invalid email address!', 'easy-appointments'));
        }

        if (!current_user_can('install_plugins')) {
            die(esc_html__('Only admin user can test mail!', 'easy-appointments'));
        }

        $headers = array('Content-Type: text/html; charset=UTF-8');

        $send_from = $this->options->get_option_value('send.from.email', '');

        if (!empty($send_from)) {
            $headers[] = 'From: ' . $send_from;
        }

        $files = array();

        $subject = 'Test mail';

        $body = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.';

        if ($native) {
            mail($address, $subject, $body, implode("\n", $headers));
        } else {
            wp_mail($address, $subject, $body, $headers, $files);
        }

        die(esc_html__('Request completed, please check email.', 'easy-appointments'));
    }
    public function ajax_reset_plugin()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('tools');

        if (!current_user_can('install_plugins')) {
            die(esc_html__('Only admin user can test mail!', 'easy-appointments'));
        }

        global $wpdb;
        $tables = [
            'ea_fields',
            'ea_appointments',
            'ea_connections',
            'ea_locations',
            'ea_services',
            'ea_staff',
            'ea_options',
            'ea_meta_fields',
            'ea_log_errors',
        ];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query("SET FOREIGN_KEY_CHECKS=0;");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query("SET AUTOCOMMIT = 0;");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query("START TRANSACTION;");

        foreach ($tables as $table) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->query("TRUNCATE TABLE {$wpdb->prefix}{$table}");
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query("SET FOREIGN_KEY_CHECKS=1;");
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query("COMMIT;");

        $option_name = 'easy_app_db_version';

        delete_option($option_name);
        delete_option('ea_default_fields_seeded');
        die(esc_html__('Plugin data reset successfully.', 'easy-appointments'));
    }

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

    public function get_default_options() {
        return array(
            'mail.pending'                  => 'pending',
            'mail.reservation'              => 'reservation',
            'mail.canceled'                 => 'canceled',
            'mail.confirmed'                => 'confirmed',
            'mail.abandoned'                => '',
            'mail.admin'                    => '',
            'mail.admin.all'                    => '',
            'mail.admin.pending'                    => '',
            'mail.admin.confirmed'                    => '',
            'mail.admin.canceled'                    => '',
            'mail.admin.reservation'                    => '',
            'mail.admin.abandoned'                  => '',
            'mail.action.two_step'          => '0',
            'mail.send_email_notification'          => '1',
            'trans.service'                 => 'Service',
            'trans.location'                => 'Location',
            'trans.worker'                  => 'Worker',
            'trans.service_option'          => 'Select Service',
            'trans.location_option'         => 'Select Location',
            'trans.worker_option'           => 'Select Worker',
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
            'datepicker'                    => 'en-US',
            'send.user.email'               => '0',
            'custom.css'                    => '',
            'form.label.above'              => '0',
            'show.iagree'                   => '0',
            'show.display_thankyou_note'    => '0',
            'show.customer_search_front'    => '0',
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
            'block.time'                    => '0',
            'cancel_time'                    => '0',
            'max.appointments'              => '5',
            'pre.reservation'               => '0',
            'default.status'                => 'pending',
            'send.worker.email'             => '0',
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
            'webhook.endpoints'             => '[]',
        );
    }

    public function migrateFormFields()
    {
        $email = esc_html__('EMail', 'easy-appointments');
        $name = esc_html__('Name', 'easy-appointments');
        $phone = esc_html__('Phone', 'easy-appointments');
        $comment = esc_html__('Description', 'easy-appointments');

        $data = array();

        // email
        $data[] = array(
            'type'          => 'EMAIL',
            'slug'          => str_replace('-', '_', sanitize_title('email')),
            'label'         => $email,
            'default_value' => '',
            'validation'    => 'email',
            'mixed'         => '',
            'visible'       => 1,
            'required'      => 1,
            'position'      => 1
        );

        $data[] = array(
            'type'          => 'INPUT',
            'slug'          => str_replace('-', '_', sanitize_title('name')),
            'label'         => $name,
            'default_value' => '',
            'validation'    => 'minlength-3',
            'mixed'         => '',
            'visible'       => 1,
            'required'      => 1,
            'position'      => 2
        );

        $data[] = array(
            'type'          => 'INPUT',
            'slug'          => str_replace('-', '_', sanitize_title('phone')),
            'label'         => $phone,
            'default_value' => '',
            'validation'    => 'minlength-3',
            'mixed'         => '',
            'visible'       => 1,
            'required'      => 1,
            'position'      => 3
        );

        $data[] = array(
            'type'          => 'TEXTAREA',
            'slug'          => str_replace('-', '_', sanitize_title('description')),
            'label'         => $comment,
            'default_value' => '',
            'validation'    => NULL,
            'mixed'         => '',
            'visible'       => 1,
            'required'      => 0,
            'position'      => 4
        );

        return $data;
    }

    public function init_reset_data()
    {
        global $wpdb;
        $count_query = "SELECT count(*) FROM {$wpdb->prefix}ea_meta_fields";
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
        $num = (int) $wpdb->get_var($count_query);
        if ($num > 0) {
            return;
        }

        // options table
        $table_name = $wpdb->prefix . 'ea_options';

        // rows data
        $wp_ea_options = $this->get_insert_options();

        // insert options
        foreach ($wp_ea_options as $row) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->insert(
                $table_name,
                $row
            );
        }

        // create custom form fields
        $default_fields = $this->migrateFormFields();

        $table_name = $wpdb->prefix . 'ea_meta_fields';

        foreach ($default_fields as $row) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $wpdb->insert(
                $table_name,
                $row
            );
        }
    }

    public function ajax_upload_custom_file()
    {
        $this->validate_nonce();

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- validated by validate_nonce()
        $field_id = isset($_POST['field_id']) ? absint(wp_unslash($_POST['field_id'])) : 0;
        if (empty($field_id)) {
            wp_send_json_error(array('message' => esc_html__('Invalid file field.', 'easy-appointments')), 400);
        }

        $field = $this->models->get_row('ea_meta_fields', $field_id);
        if (empty($field) || empty($field->type) || $field->type !== 'FILE' || (string) $field->visible === '0') {
            wp_send_json_error(array('message' => esc_html__('File field not found or disabled.', 'easy-appointments')), 400);
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- validated by validate_nonce()
        if (empty($_FILES['file']) || !is_array($_FILES['file']) || !isset($_FILES['file']['error'])) {
            wp_send_json_error(array('message' => esc_html__('No file was uploaded.', 'easy-appointments')), 400);
        }

        $file = array(
            'name'     => isset($_FILES['file']['name']) ? sanitize_file_name(wp_unslash($_FILES['file']['name'])) : '',
            'type'     => isset($_FILES['file']['type']) ? sanitize_mime_type(wp_unslash($_FILES['file']['type'])) : '',
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- server-generated tmp path validated via is_uploaded_file()
            'tmp_name' => isset($_FILES['file']['tmp_name']) ? $_FILES['file']['tmp_name'] : '',
            'error'    => isset($_FILES['file']['error']) ? (int) $_FILES['file']['error'] : UPLOAD_ERR_NO_FILE,
            'size'     => isset($_FILES['file']['size']) ? (int) $_FILES['file']['size'] : 0,
        );
        // phpcs:enable WordPress.Security.NonceVerification.Missing
        $upload_error = (int) $file['error'];
        if ($upload_error !== UPLOAD_ERR_OK) {
            if ($upload_error === UPLOAD_ERR_INI_SIZE || $upload_error === UPLOAD_ERR_FORM_SIZE) {
                wp_send_json_error(array('message' => esc_html__('File exceeds the maximum allowed upload size.', 'easy-appointments')), 400);
            }
            wp_send_json_error(array('message' => esc_html__('File upload failed. Please try again.', 'easy-appointments')), 400);
        }

        $allowed_mimes = $this->get_allowed_file_mimes($field->mixed);
        if (empty($allowed_mimes)) {
            wp_send_json_error(array('message' => esc_html__('File type is not allowed.', 'easy-appointments')), 400);
        }

        $max_mb = !empty($field->default_value) ? absint($field->default_value) : 5;
        if ($max_mb < 1) {
            $max_mb = 5;
        }
        $max_mb = min($max_mb, 50);
        $max_bytes = min($max_mb * 1024 * 1024, wp_max_upload_size());
        if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > $max_bytes) {
            wp_send_json_error(
                array(
                    'message' => sprintf(
                        /* translators: %d: max size in MB */
                        esc_html__('File is too large. Maximum allowed size is %d MB.', 'easy-appointments'),
                        $max_mb
                    ),
                ),
                400
            );
        }

        $original_name = isset($file['name']) ? sanitize_file_name(wp_unslash($file['name'])) : '';
        if ($original_name === '' || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            wp_send_json_error(array('message' => esc_html__('Invalid uploaded file.', 'easy-appointments')), 400);
        }

        $checked = wp_check_filetype_and_ext($file['tmp_name'], $original_name, $allowed_mimes);
        if (empty($checked['ext']) || empty($checked['type'])) {
            wp_send_json_error(array('message' => esc_html__('File type is not allowed.', 'easy-appointments')), 400);
        }

        if (!function_exists('wp_handle_upload')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        $file['name'] = $original_name;

        $upload_dir_filter = array($this, 'filter_ea_upload_dir');
        add_filter('upload_dir', $upload_dir_filter);
        try {
            $upload_dir = wp_upload_dir();
            if (!empty($upload_dir['basedir'])) {
                $this->ensure_upload_dir_security(trailingslashit($upload_dir['basedir']) . 'easy-appointments');
            }

            $uploaded = wp_handle_upload(
                $file,
                array(
                    'test_form' => false,
                    'mimes'     => $allowed_mimes,
                )
            );
        } finally {
            remove_filter('upload_dir', $upload_dir_filter);
        }

        if (isset($uploaded['error'])) {
            wp_send_json_error(array('message' => esc_html($uploaded['error'])), 400);
        }

        wp_send_json_success(
            array(
                'url'  => esc_url_raw($uploaded['url']),
                'name' => basename($uploaded['file']),
                'size' => (int) $file['size'],
            )
        );
    }

    /**
     * Redirect WordPress uploads for Easy Appointments custom fields into a dedicated folder.
     *
     * @param array $uploads Upload directory data.
     * @return array
     */
    public function filter_ea_upload_dir($uploads)
    {
        $subdir = isset($uploads['subdir']) ? $uploads['subdir'] : '';
        $uploads['subdir'] = '/easy-appointments' . $subdir;
        $uploads['path']   = $uploads['basedir'] . $uploads['subdir'];
        $uploads['url']    = $uploads['baseurl'] . $uploads['subdir'];
        return $uploads;
    }

    /**
     * Save sanitized custom field values for an appointment.
     *
     * @param int   $app_id
     * @param array $data
     * @param array $meta
     * @param bool  $response
     * @return bool
     */
    protected function save_appointment_meta_fields($app_id, $data, $meta, $response)
    {
        foreach ($meta as $f) {
            $fields = array(
                'app_id'   => $app_id,
                'field_id' => $f->id,
                'value'    => '',
            );

            $raw = null;
            if (array_key_exists($f->slug, $data)) {
                $raw = isset($data[$f->slug]) ? wp_unslash($data[$f->slug]) : '';
            } else {
                $alt_key = str_replace('-', '_', $f->slug);
                if (array_key_exists($alt_key, $data)) {
                    $raw = isset($data[$alt_key]) ? wp_unslash($data[$alt_key]) : '';
                }
            }

            if ($raw !== null) {
                $fields['value'] = $this->sanitize_meta_field_value($f, $raw);
            }

            $response = $response && $this->models->replace('ea_fields', $fields, true, true);
        }

        return $response;
    }

    /**
     * Sanitize an incoming custom field value according to field type.
     *
     * @param object $field
     * @param mixed  $value
     * @return string
     */
    protected function sanitize_meta_field_value($field, $value)
    {
        if ($field->type === 'TEXTAREA') {
            return sanitize_textarea_field($value);
        }

        if ($field->type === 'FILE') {
            $url = esc_url_raw(trim((string) $value));
            if ($url === '') {
                return '';
            }
            $upload_dir = wp_upload_dir();
            $allowed_prefix = trailingslashit($upload_dir['baseurl']) . 'easy-appointments/';
            if (strpos($url, $allowed_prefix) !== 0) {
                return '';
            }
            return $url;
        }

        return sanitize_text_field($value);
    }

    /**
     * Return safe allowed MIME types for a FILE custom field configuration.
     *
     * @param string $configured_extensions Comma-separated extension string from field->mixed.
     * @return array
     */
    protected function get_allowed_file_mimes($configured_extensions = '')
    {
        $safe_mimes = array(
            'pdf'  => 'application/pdf',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'csv'  => 'text/csv',
            'txt'  => 'text/plain',
            'rtf'  => 'application/rtf',
            'odt'  => 'application/vnd.oasis.opendocument.text',
            'ods'  => 'application/vnd.oasis.opendocument.spreadsheet',
            'zip'  => 'application/zip',
        );

        $raw = trim((string) $configured_extensions);
        $extensions = $raw === ''
            ? array('pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx')
            : array_filter(array_map(function ($ext) {
                return ltrim(strtolower(trim($ext)), '.');
            }, explode(',', $raw)));

        $result = array();
        foreach ($extensions as $ext) {
            if (isset($safe_mimes[$ext])) {
                $result[$ext] = $safe_mimes[$ext];
            }
        }

        return $result;
    }

    /**
     * Create directory protection files inside the Easy Appointments upload folder.
     *
     * @param string $base_dir
     */
    protected function ensure_upload_dir_security($base_dir)
    {
        if (empty($base_dir)) {
            return;
        }
        if (!file_exists($base_dir)) {
            wp_mkdir_p($base_dir);
        }
        $index_file = trailingslashit($base_dir) . 'index.php';
        if (!file_exists($index_file)) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            @file_put_contents($index_file, "<?php\n// Silence is golden.\n");
        }
        $htaccess_file = trailingslashit($base_dir) . '.htaccess';
        if (!file_exists($htaccess_file)) {
            $rules = "<FilesMatch \"\\.(?i:php|phtml|phar|php[0-9])$\">\n"
                . "    <IfModule mod_authz_core.c>\n"
                . "        Require all denied\n"
                . "    </IfModule>\n"
                . "    <IfModule !mod_authz_core.c>\n"
                . "        Order allow,deny\n"
                . "        Deny from all\n"
                . "    </IfModule>\n"
                . "</FilesMatch>\n";
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
            @file_put_contents($htaccess_file, $rules);
        }
    }

    /**
     * REST enter point
     */
    private function parse_input_data()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field( wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( isset( $_REQUEST['_method'] ) && ! empty( $_REQUEST['_method'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $method = strtoupper( sanitize_text_field( wp_unslash( $_REQUEST['_method'] ) ) );
            unset( $_REQUEST['_method'] );
        }


        $data = array();
        $local_type = $this->type;

        switch ($method) {
            case 'POST':
                $data = json_decode(file_get_contents("php://input"), true);
                $this->type = 'NEW';
                break;

            case 'PUT':
                $data = json_decode(file_get_contents("php://input"), true);
                $this->type = 'UPDATE';
                break;

            case 'GET':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $data = $_REQUEST;
                $this->type = 'GET';
                break;

            case 'DELETE':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $data = $_REQUEST;
                $this->type = 'DELETE';
                break;
        }

        // sometimes this method is called more then once and in compatibility mode it is removing type value
        if ($local_type) {
            $this->type = $local_type;
        }

        return $data;
    }

    /**
     * Ajax call for report data
     */
    public function ajax_report()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('reports');

        $data = $this->parse_input_data();

        $type = $data['report'];

        $response = $this->report->get($type, $data);

        $this->send_ok_json_result($response);
    }

    public function ajax_export()
    {
        $this->validate_admin_nonce();

        $this->validate_access_rights('reports');

        $data = $this->parse_input_data();

        $workersTmp = $response = $this->models->get_all_rows('ea_staff');
        $locationsTmp = $response = $this->models->get_all_rows('ea_locations');
        $servicesTmp = $response = $this->models->get_all_rows('ea_services');

        $app_fields = array('id', 'location', 'service', 'worker', 'date', 'start', 'end', 'end_date', 'status', 'user', 'price', 'ip', 'created', 'session');
        $meta_fields_tmp = $this->models->get_all_rows('ea_meta_fields');

        $workers = array();
        $locations = array();
        $services = array();

        foreach ($workersTmp as $w) {
            $workers[$w->id] = $w->name;
        }

        foreach ($locationsTmp as $l) {
            $locations[$l->id] = $l->name;
        }

        foreach ($servicesTmp as $s) {
            $services[$s->id] = $s->name;
        }

        foreach ($meta_fields_tmp as $item) {
            $app_fields[] = $item->slug;
        }

        $fields_from_option = get_option('ea_excel_columns', '');

        if (!empty($fields_from_option)) {
            $app_fields = explode(',', $fields_from_option);
        }

        header('Content-Encoding: UTF-8');
        header('Content-type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename=Customers_Export.csv');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM
        // set_time_limit(0);

        $params = array(
            'from' => $data['ea-export-from'],
            'to'   => $data['ea-export-to']
        );

        $rows = $this->models->get_all_appointments($params);

        $out = fopen('php://output', 'w');

        if (count($rows) > 0) {
            fputcsv($out, $app_fields, ',', '"', '\\');
        }

        foreach ($rows as $row) {
            $arr = get_object_vars($row);
            $app = array();

            foreach ($app_fields as $field) {

                // if key is not existing
                if (!array_key_exists($field, $arr)) {
                    $app[] = '';
                    continue;
                }

                if ($field == 'worker') {
                    $app[] = $workers[$arr['worker']];
                    continue;
                }

                if ($field == 'location') {
                    $app[] = $locations[$arr['location']];
                    continue;
                }

                if ($field == 'service') {
                    $app[] = $services[$arr['service']];
                    continue;
                }

                $app[] = $arr[$field];
            }

            fputcsv($out, $app, ',', '"', '\\');
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose($out);
        die;
    }

    /**
     * @param $table
     * @param bool $end
     * @return array|bool|false|int|null|object|stdClass|void
     */
    private function parse_single_model($table, $end = true)
    {
        $data = $this->parse_input_data();

        if (!$end) {
            $this->data = $data;
        }

        $response = array();

        switch ($this->type) {
            case 'GET':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
                $response = $this->models->get_row($table, $id);
                break;
            case 'UPDATE':
            case 'NEW':
                if ($table === 'ea_connections' && class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui()) {
                    if (!empty($data['time_from']) && !empty($data['time_to']) && !empty($data['service'])) {
                        $service = $this->models->get_row('ea_services', absint($data['service']));
                        if ($service && isset($service->duration)) {
                            $service_duration = intval($service->duration);
                            $start_ts = strtotime('1970-01-01 ' . trim($data['time_from']));
                            $end_ts   = strtotime('1970-01-01 ' . trim($data['time_to']));
                            if ($start_ts !== false && $end_ts !== false) {
                                $conn_duration = ($end_ts - $start_ts) / 60;
                                if ($conn_duration < $service_duration) {
                                    /* translators: 1: Connection duration in minutes, 2: Service duration in minutes */
                                    $conn_err_msg = sprintf( esc_html__( 'Connection duration (%1$d minutes) must be greater than or equal to the selected service duration (%2$d minutes).', 'easy-appointments' ), $conn_duration, $service_duration );
                                    $this->send_err_json_result(json_encode(array(
                                        'err'     => true,
                                        'message' => $conn_err_msg,
                                    )));
                                }
                            }
                        }
                    }
                }
                if ($table === 'ea_services') {
                    if (array_key_exists('is_active', $data)) {
                        $data['is_active'] = ((int) $data['is_active']) ? 1 : 0;
                    } elseif ($this->type === 'NEW') {
                        $data['is_active'] = 1;
                    }
                    if ($this->type === 'NEW' && !isset($data['sequence'])) {
                        global $wpdb;
                        $services_table = $wpdb->prefix . 'ea_services';
                        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Reading max sequence from custom services table.
                        $max_sequence     = (int) $wpdb->get_var("SELECT COALESCE(MAX(sequence), 0) FROM {$services_table}");
                        $data['sequence'] = $max_sequence + 1;
                    }
                }
                $response = $this->models->replace($table, $data, true);
                if ($table === 'ea_staff' && !empty($response->id)) {
                    if ($this->type === 'UPDATE') {
                        do_action('easy_ea_staff_updated', $response->id, $data);
                    } else {
                        do_action('easy_ea_staff_created', $response->id, $data);
                    }
                }
                break;
            case 'DELETE':
                if ( empty( $data['id'] ) ) {
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing
                    $data['id'] = isset( $_REQUEST['id'] ) ? absint( wp_unslash( $_REQUEST['id'] ) ) : 0;
                }
                $response = $this->models->delete($table, $data, true);
                break;
        }

        if ($response == false) {
            $this->send_err_json_result('{"err":true}');
        }

        if ($end) {
            $this->send_ok_json_result($response);
        } else {
            return $response;
        }
    }

    /**
     * @param bool $end
     * @return array|bool|false|int|null|object|stdClass|void
     */
    private function parse_appointment($end = true)
    {
        $data = $this->parse_input_data();

        if (!$end) {
            $this->data = $data;
        }

        $table = 'ea_appointments';
        $fields = 'ea_fields';

        $app_fields = array('id', 'location', 'service', 'worker', 'date', 'start', 'end', 'end_date', 'status', 'user', 'price');
        $app_data = array();

        foreach ($app_fields as $value) {
            if (array_key_exists($value, $data)) {
                $app_data[$value] = $data[$value];
            }
        }

        $is_exempt = (isset($app_data['status']) && in_array($app_data['status'], array('canceled', 'abandoned'), true));

        $old_appointment = null;
        $is_existing_past_appointment = false;
        if ($this->type === 'UPDATE') {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce verified by caller (ajax_appointment).
            $update_id = !empty($app_data['id']) ? (int) $app_data['id'] : (isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0);
            if ($update_id > 0) {
                $app_data['id'] = $update_id;
                $old_appointment = $this->models->get_row($table, $update_id, ARRAY_A);
            }

            if (!$old_appointment) {
                $this->send_err_json_result(
                    wp_json_encode(array(
                        'err'     => true,
                        'message' => __('Appointment not found.', 'easy-appointments'),
                    ))
                );
            }

            // Preserve existing relational/scheduling values if client omitted them or sent null/empty (e.g. expired connection).
            foreach (array('location', 'service', 'worker', 'date', 'end_date', 'start') as $preserve_key) {
                if (!isset($app_data[$preserve_key]) || $app_data[$preserve_key] === '' || $app_data[$preserve_key] === null) {
                    $app_data[$preserve_key] = $old_appointment[$preserve_key];
                }
            }

            // If date and start time did not change, editing existing past appointment is allowed
            if (
                isset($app_data['date'], $app_data['start']) &&
                $old_appointment['date'] === $app_data['date'] &&
                substr((string) $old_appointment['start'], 0, 5) === substr((string) $app_data['start'], 0, 5)
            ) {
                $is_existing_past_appointment = true;
            }

            // If status is being changed to abandoned or canceled, always preserve original date/time
            if ($is_exempt) {
                $app_data['date']     = $old_appointment['date'];
                $app_data['end_date'] = $old_appointment['end_date'];
                $app_data['start']    = $old_appointment['start'];
                $app_data['end']      = $old_appointment['end'];
            }
        }

        if (in_array($this->type, array('NEW', 'UPDATE'), true)) {
            if (empty($app_data['location']) || empty($app_data['service']) || empty($app_data['worker'])) {
                $this->send_err_json_result(
                    wp_json_encode(array(
                        'err'     => true,
                        'message' => __('Location, service, and worker are required.', 'easy-appointments'),
                    ))
                );
            }

            // Ensure end_date is never empty or earlier than date
            if (!empty($app_data['date']) && (empty($app_data['end_date']) || $app_data['end_date'] < $app_data['date'])) {
                $app_data['end_date'] = $app_data['date'];
            }

            if (
                $this->type === 'UPDATE' &&
                $old_appointment &&
                (
                    $is_exempt ||
                    (
                        (string) $app_data['service'] === (string) $old_appointment['service'] &&
                        substr((string) $app_data['start'], 0, 5) === substr((string) $old_appointment['start'], 0, 5)
                    )
                )
            ) {
                $app_data['end'] = $old_appointment['end'];
            } else {
                $service = $this->models->get_row('ea_services', (int) $app_data['service']);
                if ($service && isset($service->duration) && !empty($app_data['start'])) {
                    $ref_date = !empty($app_data['date']) ? $app_data['date'] : '1970-01-01';
                    $computed_end = $this->compute_appointment_end_time($ref_date, $app_data['start'], $service->duration);
                    if ($computed_end !== '') {
                        $app_data['end'] = $computed_end;
                    }
                }
            }
        }

        if (!$is_exempt && !$is_existing_past_appointment && !empty($app_data['date']) && !empty($app_data['start'])) {

            // Appointment datetime (YYYY-mm-dd HH:ii)
            $appointment_datetime = strtotime(
                $app_data['date'] . ' ' . $app_data['start']
            );

            // Current WP time (respects site timezone)
            $current_datetime = strtotime(current_time('Y-m-d H:i'));

            if ($appointment_datetime < $current_datetime) {
                $this->send_err_json_result(
                    json_encode(array(
                        'err'     => true,
                        'message' => __('You cannot book an appointment in the past.', 'easy-appointments')
                    ))
                );
            }
        }


        $meta_fields = $this->models->get_all_rows('ea_meta_fields');
        $meta_data = array();

        foreach ($meta_fields as $value) {
            if (array_key_exists($value->slug, $data)) {
                $raw_val = is_scalar($data[$value->slug]) ? (string) $data[$value->slug] : '';
                if (in_array($this->type, array('GET', 'DELETE'), true)) {
                    $raw_val = wp_unslash($raw_val);
                }
                $meta_data[] = array(
                    'app_id'   => null,
                    'field_id' => $value->id,
                    'value'    => $this->sanitize_meta_field_value($value, $raw_val)
                );
            }
        }

        $response = array();

        switch ($this->type) {
            case 'GET':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
                $response = $this->models->get_row($table, $id);
                break;
            case 'UPDATE':
                $old_status = isset($old_appointment['status']) ? $old_appointment['status'] : '';
                $new_status = isset($app_data['status']) ? $app_data['status'] : '';

                $response = $this->models->replace($table, $app_data, true);
                if ($response === false) {
                    $this->send_err_json_result(
                        wp_json_encode(array(
                            'err'     => true,
                            'message' => __('Failed to update appointment.', 'easy-appointments'),
                        ))
                    );
                }

                if (!empty($meta_data)) {
                    $this->models->delete($fields, array('app_id' => $app_data['id']), true);

                    foreach ($meta_data as $value) {
                        $value['app_id'] = $app_data['id'];
                        $this->models->replace($fields, $value, true, true);
                    }
                }

                // edit app
                do_action('easy_ea_edit_app', $app_data['id']);

                if ($new_status !== $old_status) {
                    do_action('easy_ea_status_changed', $app_data['id'], $new_status, $old_status, $app_data);

                    if ('canceled' === $new_status) {
                        do_action('easy_ea_cancel_app', $app_data['id'], $app_data);
                    }
                }

                $updated_appointment = $this->models->get_row($table, $app_data['id']);
                if ($updated_appointment) {
                    $app_meta_rows = $this->models->get_fields_for_apps(array((int) $app_data['id']));
                    if (is_array($app_meta_rows)) {
                        foreach ($app_meta_rows as $f) {
                            $updated_appointment->{$f->slug} = $f->value;
                        }
                    }
                    $response = $updated_appointment;
                }

                break;
            case 'NEW':
                $response = $this->models->replace($table, $app_data, true);
                if ($response === false) {
                    break;
                }
                foreach ($meta_data as $value) {
                    $value['app_id'] = $response->id;
                    $this->models->replace($fields, $value, true, true);
                }

                // trigger new appointment
                do_action('easy_ea_new_app', $response->id, $app_data, false);

                break;
            case 'DELETE':
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $data = $_GET;
                $response = $this->models->delete($table, $data, true);
                $this->models->delete($fields, array('app_id' => $app_data['id']), true);
                break;
        }

        if ($response == false) {
            $this->send_err_json_result('{"err":true}');
        }

        if ($end) {
            $this->send_ok_json_result($response);
        } else {
            return $response;
        }
    }

    private function delete_parse_appointment()
    {
        $table = 'ea_appointments';
        $fields = 'ea_fields';
        $app_data = array();

        $meta_fields = $this->models->get_all_rows('ea_meta_fields');
        $meta_data = array();
        $response = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $appointments = $_POST['appointments'];
        foreach ($appointments as $appointment_id) {
            $app_data['id'] = $appointment_id;
            $data = [
                'id' => $appointment_id
            ];

            foreach ($meta_fields as $value) {
                if (array_key_exists($value->slug, $data)) {
                    $meta_data[] = array(
                        'app_id'   => null,
                        'field_id' => $value->id,
                        'value'    => $data[$value->slug]
                    );
                }
            }
    
            
            $response = $this->models->delete($table, $data, true);
            $this->models->delete($fields, array('app_id' => $app_data['id']), true);
        }

        

        if ($response == false) {
            $this->send_err_json_result('{"err":true}');
        }

        
        return $response;
    }

    private function send_ok_json_result($result)
    {
        header("Content-Type: application/json");

        die(json_encode($result));
    }

    private function send_err_json_result($message)
    {
        header('HTTP/1.1 400 BAD REQUEST');
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        die($message);
    }

    private function validate_access_rights($resource, $default_capability = 'manage_options')
    {
        $capability = apply_filters('easy-appointments-user-ajax-capabilities', $default_capability, $resource);

        if (!current_user_can( $capability ) && !current_user_can('manage_options')) {
            header('HTTP/1.1 403 Forbidden');
            die('You don\'t have rights for this action');
        }
    }

    /**
     * Sometimes users want to skip nonce validation because of caching that is making it impossible to have valid one
     */
    private function validate_nonce()
    {
        // we need to unset check value
        unset($_GET['check']);

        $value = $this->options->get_option_value('nonce.off');

        if (!empty($value)) {
            return; // skip ONLY if explicitly disabled
        }

        check_ajax_referer('ea-bootstrap-form', 'check');
    }

    private function validate_admin_nonce()
    {
        // Admin AJAX endpoints must always validate the CSRF nonce regardless of
        // the frontend caching option `nonce.off`.
        check_ajax_referer('wp_rest');
    }

    public function save_custom_columns()
    {

        $this->validate_admin_nonce();
        $this->validate_access_rights( 'settings', 'manage_options' );
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotValidated
        $raw_fields = $_POST['fields'];

        $fields = explode(',', $raw_fields);

        $columns = array_map(function($element) {
            return trim($element);
        }, $fields);

        $all_columns = $this->models->get_all_tags_for_template();

        $result = array();

        foreach ($columns as $column) {
            if (in_array($column, $all_columns)) {
                $result[] = $column;
            }
        }

        update_option('ea_excel_columns', implode(',', $result));

        die;
    }

    private function validate_captcha()
    {
        $site_key = $this->options->get_option_value('captcha.site-key');
        $secret   = $this->options->get_option_value('captcha.secret-key');

        $site_key3 = $this->options->get_option_value('captcha3.site-key');
        $secret3   = $this->options->get_option_value('captcha3.secret-key');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $captcha = array_key_exists('captcha', $_REQUEST) ? sanitize_text_field( wp_unslash($_REQUEST['captcha'])) : '';

        if (empty($site_key3) && empty($site_key)) {
            return;
        }

        if (!empty($site_key3)) {
            $secret = $secret3;
        }

        // check if curl extension is loaded
        $curl_enabled = extension_loaded('curl');

        // Try first curl
        if ($curl_enabled) {
            $response = wp_remote_post(
                'https://www.google.com/recaptcha/api/siteverify',
                [
                    'body' => [
                        'secret'   => $secret,
                        'response' => $captcha,
                        'remoteip' => isset( $_SERVER['REMOTE_ADDR'] )
                            ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
                            : '',
                    ],
                    'timeout' => 15,
                ]
            );


            if (is_wp_error($response)) {
                $this->send_err_json_result(
                    '{"message":"' . esc_html__('Captcha verification failed.', 'easy-appointments') . '"}'
                );
            }
            $response = wp_remote_retrieve_body($response);

        } else {

            // if not use regular remote file open
            $post_data = http_build_query(
                array(
                    'secret'   => $secret,
                    'response' => $captcha,
                    'remoteip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field( wp_unslash($_SERVER['REMOTE_ADDR']) ) : ''
                )
            );
            $opts = array('http' =>
                array(
                    'method'  => 'POST',
                    'header'  => 'Content-type: application/x-www-form-urlencoded',
                    'content' => $post_data
                )
            );
            $context  = stream_context_create($opts);
            $response = file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $context);

        }

        $result = json_decode($response);

        if (!$result->success) {
            $message = esc_html__('Invalid captcha!', 'easy-appointments');
            $this->send_err_json_result('{"message":"' . $message . '"}');
        }
    }

    public function add_customer_data($id)
    {
        global $wpdb;

        $table_prefix = $wpdb->prefix;
        $dbmodels = new EADBModels($wpdb, new EATableColumns(), new EAOptions($wpdb));
        $appointment = $dbmodels->get_appintment_by_id($id);

        if (empty($appointment)) {
            return;
        }

        $name    = isset($appointment['name']) ? sanitize_text_field($appointment['name']) : '';
        $email   = isset($appointment['email']) ? sanitize_email($appointment['email']) : '';
        $mobile  = isset($appointment['phone']) ? sanitize_text_field($appointment['phone']) : '';

        $current_user_id = get_current_user_id();
        $current_user = $current_user_id > 0 ? wp_get_current_user() : null;
        $current_user_email = ($current_user && !empty($current_user->user_email)) ? strtolower(trim($current_user->user_email)) : '';
        $booking_email = strtolower(trim($email));

        // Only associate user_id if the current logged-in user's email matches the booking email
        $is_owner = ($current_user_id > 0 && !empty($current_user_email) && !empty($booking_email) && $current_user_email === $booking_email);
        $user_id_to_store = $is_owner ? $current_user_id : null;

        // Check if customer exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $existing_customer = $wpdb->get_row($wpdb->prepare(
            "SELECT id, user_id FROM {$wpdb->prefix}ea_customers WHERE email = %s",
            $email
        ));

        if (!$existing_customer) {
            // Insert new customer - only set user_id if current user owns this email
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
            $inserted = $wpdb->insert("{$wpdb->prefix}ea_customers", [
                'name'    => $name,
                'email'   => $email,
                'mobile'  => $mobile,
                'user_id' => $user_id_to_store,
            ]);

            if ($inserted) {
                $customer_id = $wpdb->insert_id;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->update(
                    "{$wpdb->prefix}ea_appointments",
                    ['customer_id' => $customer_id],
                    ['id' => $id],
                    ['%d'],
                    ['%d']
                );
            }

        } else {
            // Append user_id ONLY if the logged-in user actually owns this email
            if ($is_owner) {
                $existing_user_ids = array_filter(array_map('trim', explode(',', (string)$existing_customer->user_id)));
                if (!in_array((string)$current_user_id, $existing_user_ids, true)) {
                    $existing_user_ids[] = (string)$current_user_id;
                    $new_user_id_string = implode(',', array_unique($existing_user_ids));
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $wpdb->update(
                        "{$wpdb->prefix}ea_customers",
                        ['user_id' => $new_user_id_string],
                        ['id' => $existing_customer->id],
                        ['%s'],
                        ['%d']
                    );
                }
            }

            // Also update appointment with existing customer ID
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $wpdb->update(
                "{$wpdb->prefix}ea_appointments",
                ['customer_id' => $existing_customer->id],
                ['id' => $id],
                ['%d'],
                ['%d']
            );
        }
    }


    public function handle_customers_ajax() {

        if ( ! is_user_logged_in() ) {
            wp_send_json_error(
                array(
                    'message' => esc_html__( 'Unauthorized.', 'easy-appointments' ),
                ),
                401
            );
        }

        check_ajax_referer( 'ea_customer_list', 'ea_nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error(
                array(
                    'message' => esc_html__( 'Unauthorized.', 'easy-appointments' ),
                ),
                403
            );
        }

        global $wpdb;

        $table = $wpdb->prefix . 'ea_customers';
        $per_page = $this->get_validated_per_page(10);
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $paged = isset( $_POST['paged'] )
        ? max( 1, absint( wp_unslash( $_POST['paged'] ) ) )
        : 1;
        $offset = ($paged - 1) * $per_page;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $search = isset( $_POST['search'] )
                    ? sanitize_text_field( wp_unslash( $_POST['search'] ) )
                    : '';
        $search_sql = '';
        $params = [];

        if (!empty($search)) {
            $search_sql = "WHERE name LIKE %s OR email LIKE %s OR mobile LIKE %s";
            $like = '%' . $wpdb->esc_like($search) . '%';
            $params = [$like, $like, $like];
        }

        $total_sql = "SELECT COUNT(*) FROM $table " . ($search_sql ? $search_sql : '');

        if (!empty($params)) {
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $total_customers = $wpdb->get_var(
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,
                $wpdb->prepare($total_sql, ...$params)
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
            $total_customers = $wpdb->get_var($total_sql);
        }
        
        $query_sql = "SELECT * FROM $table " . ($search_sql ? $search_sql : '') . " ORDER BY id DESC LIMIT %d OFFSET %d";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $customers = $wpdb->get_results($wpdb->prepare($query_sql, ...array_merge($params, [$per_page, $offset])));

        wp_send_json([
            'data' => $customers,
            'total_pages' => ceil($total_customers / $per_page),
            'paged' => $paged,
            'total_records' => intval($total_customers),
        ]);
    }

    /**
     * Resolve and validate the requested items-per-page count.
     *
     * @param int $default Fallback per-page value.
     * @return int
     */
    private function get_validated_per_page($default = 10)
    {
        $allowed_per_page = array(10, 25, 50, 100);
        $per_page = $default;

        // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Caller validates nonce before reading pagination params.
        if (isset($_GET['per_page'])) {
            $per_page = absint(wp_unslash($_GET['per_page']));
        }
        if (isset($_POST['per_page'])) {
            $per_page = absint(wp_unslash($_POST['per_page']));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing

        return in_array($per_page, $allowed_per_page, true) ? $per_page : $default;
    }

    public function handle_update_customer_ajax() {
        if ( ! current_user_can('manage_options') ) {
            wp_send_json_error(['message' => 'Unauthorized'], 403);
        }

        global $wpdb;
        check_ajax_referer('ea_customer_edit', 'ea_nonce');

        $table = $wpdb->prefix . 'ea_customers';
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $name = isset($_POST['name']) ? sanitize_text_field( wp_unslash($_POST['name'])) : '';
        $email = isset($_POST['email']) ? sanitize_email( wp_unslash($_POST['email'])) : '';
        $mobile = isset($_POST['mobile']) ? sanitize_text_field( wp_unslash($_POST['mobile'])) : '';
        $address = isset($_POST['address']) ? sanitize_text_field( wp_unslash($_POST['address'])) : '';
        $current_user_id = get_current_user_id();

        // Check for duplicate email for the same user_id (excluding the current customer ID)
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $duplicate = $wpdb->get_var($wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE email = %s AND user_id = %d AND id != %d",
            $email,
            $current_user_id,
            $id
        ));

        if ($duplicate > 0) {
            wp_send_json_error(['message' => esc_html__('A customer with this email already exists for your account.', 'easy-appointments')]);
        }

        $data = [
            'name'    => $name,
            'email'   => $email,
            'mobile'  => $mobile,
            'address' => $address,
            'user_id' => $current_user_id, // ensure user_id is always stored
        ];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $updated = $wpdb->update($table, $data, ['id' => $id]);

        if ($updated !== false) {
            wp_send_json_success();
        }

        wp_send_json_error(['message' => esc_html__('Failed to update customer.', 'easy-appointments')]);
    }

    public function ea_handle_delete_customer() {
        check_ajax_referer('ea_customer_delete', 'ea_nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => esc_html__('Unauthorized', 'easy-appointments')], 403);
        }

        global $wpdb;
        $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
        $user_id = get_current_user_id();

        if (!$customer_id) {
            wp_send_json_error(['message' => esc_html__('Invalid customer ID.', 'easy-appointments')]);
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $deleted = $wpdb->delete(
            $wpdb->prefix . 'ea_customers',
            ['id' => $customer_id],
            ['%d']
        );

        if ($deleted) {
            wp_send_json_success();
        } else {
            wp_send_json_error(['message' => esc_html__('Failed to delete customer.', 'easy-appointments')]);
        }
    }

    public function handle_insert_customer_ajax() {
        if ( ! current_user_can('manage_options') ) {
            wp_send_json_error(['message' => esc_html__('Unauthorized', 'easy-appointments')], 403);
        }
        check_ajax_referer('ea_customer_edit', 'ea_nonce');

        $name    = isset($_POST['name'])    ? sanitize_text_field(wp_unslash($_POST['name']))    : '';
        $email   = isset($_POST['email'])   ? sanitize_email(wp_unslash($_POST['email']))        : '';
        $mobile  = isset($_POST['mobile'])  ? sanitize_text_field(wp_unslash($_POST['mobile']))  : '';
        $address = isset($_POST['address']) ? sanitize_textarea_field(wp_unslash($_POST['address'])) : '';

        global $wpdb;
        $current_user_id = get_current_user_id();

        // Check for duplicate email for the same user_id
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}ea_customers WHERE email = %s AND user_id = %d",
            $email,
            $current_user_id
        ));

        if ($existing > 0) {
            wp_send_json_error(['message' => esc_html__('Customer with this email already exists.', 'easy-appointments')]);
        }

        // Proceed to insert
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        $inserted = $wpdb->insert("{$wpdb->prefix}ea_customers", [
            'name'    => $name,
            'email'   => $email,
            'mobile'  => $mobile,
            'address' => $address,
            'user_id' => $current_user_id ? $current_user_id : null,
        ]);

        if ($inserted) {
            wp_send_json_success();
        } else {
            wp_send_json_error(['message' => esc_html__('Failed to insert customer.', 'easy-appointments')]);
        }
    }
    public function handle_customer_detail_ajax() {
        if ( ! is_user_logged_in() ) {
            wp_send_json_error(
                array(
                    'message' => esc_html__( 'Unauthorized.', 'easy-appointments' ),
                ),
                401
            );
        }

        check_ajax_referer(
            'ea_customer_detail',
            'ea_nonce'
        );

        $this->validate_access_rights( 'customers' );
        if ( ! current_user_can('manage_options') ) {
            wp_send_json_error('Permission denied', 403);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $type = isset($_POST['type']) && $_POST['type'] === 'past' ? 'past' : 'upcoming';

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $customer = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM {$wpdb->prefix}ea_customers WHERE id = %d", $id),
            ARRAY_A
        );

        if (!$customer) {
            wp_send_json_error(esc_html__('Customer not found', 'easy-appointments'));
        }

        $date_compare = $type === 'past' ? '<' : '>=';
        $today = current_time('Y-m-d');
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $appointments = $wpdb->get_results($wpdb->prepare("SELECT a.id, a.date, a.start, a.end, a.price, loc.name AS location_name, srv.name AS service_name, st.name AS staff_name FROM {$wpdb->prefix}ea_appointments a LEFT JOIN {$wpdb->prefix}ea_locations loc ON a.location = loc.id LEFT JOIN {$wpdb->prefix}ea_services srv ON a.service = srv.id LEFT JOIN {$wpdb->prefix}ea_staff st ON a.worker = st.id WHERE a.customer_id = %d AND a.date $date_compare %s ORDER BY a.date DESC", $id, $today), ARRAY_A);


        wp_send_json_success([
            'customer' => $customer,
            'appointments' => $appointments
        ]);
    }

    /**
     * Check if the current user is authorized to search/read all customer records
     * via the front-end customer search.
     *
     * @return bool
     */
    protected function is_customer_search_authorized_staff() {
        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }

        $settings = $this->options->get_options();
        if ( empty( $settings['show.customer_search_front'] ) ) {
            return false;
        }

        if ( empty( $settings['customer_search_roles'] ) ) {
            return false;
        }

        $allowed_roles = json_decode( $settings['customer_search_roles'], true );
        if ( ! is_array( $allowed_roles ) || empty( $allowed_roles ) ) {
            return false;
        }

        // Never allow subscriber role to search all customers
        $allowed_roles = array_diff( $allowed_roles, [ 'subscriber' ] );
        if ( empty( $allowed_roles ) ) {
            return false;
        }

        $current_user = wp_get_current_user();
        if ( ! $current_user || empty( $current_user->roles ) ) {
            return false;
        }

        foreach ( (array) $current_user->roles as $role ) {
            if ( in_array( $role, $allowed_roles, true ) ) {
                return true;
            }
        }

        return false;
    }

    public function ajax_search_customers () {
        $settings = $this->options->get_options();

        // Require login — unauthenticated users cannot search customer records
        if ( ! is_user_logged_in() ) {
            wp_send_json( [] );
            return;
        }

        // Customer search front must be enabled, or caller must have manage_options
        if ( empty( $settings['show.customer_search_front'] ) && ! current_user_can( 'manage_options' ) ) {
            wp_send_json( [] );
            return;
        }

        // Nonce verification supporting both 'nonce' and 'check' parameters
        $nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : ( isset( $_REQUEST['check'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['check'] ) ) : '' );
        if ( ! wp_verify_nonce( $nonce, 'ea-bootstrap-form' ) ) {
            wp_send_json( [], 403 );
            return;
        }

        global $wpdb;
        $current_user = wp_get_current_user();
        $current_user_id = get_current_user_id();
        $current_user_email = ( $current_user && ! empty( $current_user->user_email ) ) ? strtolower( trim( $current_user->user_email ) ) : '';
        $q = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

        $like_clause = '%' . $wpdb->esc_like( $q ) . '%';

        if ( $this->is_customer_search_authorized_staff() ) {
            // Admins or explicitly authorized staff roles can search all customers
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $results = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, name, email FROM {$wpdb->prefix}ea_customers WHERE (name LIKE %s OR email LIKE %s) LIMIT 20",
                $like_clause, $like_clause
            ) );
        } elseif ( ! empty( $settings['show.customer_search_front'] ) && $current_user_id > 0 && ! empty( $current_user_email ) ) {
            // Non-staff logged-in users: strictly limited to customer rows matching BOTH their user_id and verified email
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $results = $wpdb->get_results( $wpdb->prepare(
                "SELECT id, name, email FROM {$wpdb->prefix}ea_customers WHERE FIND_IN_SET(%d, user_id) AND LOWER(email) = %s AND (name LIKE %s OR email LIKE %s) LIMIT 20",
                $current_user_id, $current_user_email, $like_clause, $like_clause
            ) );
        } else {
            $results = [];
        }

        wp_send_json( $results );
    }

    function ajax_customer_detail () {
        $settings = $this->options->get_options();

        // Require login — unauthenticated users cannot retrieve customer details
        if ( ! is_user_logged_in() ) {
            wp_send_json( [], 403 );
            return;
        }

        // Customer search front must be enabled, or caller must have manage_options
        if ( empty( $settings['show.customer_search_front'] ) && ! current_user_can( 'manage_options' ) ) {
            wp_send_json( [], 403 );
            return;
        }

        $this->validate_nonce();

        global $wpdb;
        $current_user_id = get_current_user_id();
        $current_user = wp_get_current_user();
        $current_user_email = ( $current_user && ! empty( $current_user->user_email ) ) ? strtolower( trim( $current_user->user_email ) ) : '';

        $id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $cust = $wpdb->get_row( $wpdb->prepare(
            "SELECT id, name, email, mobile, address, user_id FROM {$wpdb->prefix}ea_customers WHERE id = %d", $id
        ), ARRAY_A );

        if ( empty( $cust ) ) {
            wp_send_json( [], 404 );
            return;
        }

        // Admins or explicitly authorized staff roles can view any customer record
        if ( $this->is_customer_search_authorized_staff() ) {
            wp_send_json( $cust );
            return;
        }

        // Non-staff users: strictly enforce ownership check:
        // 1. Caller user_id must be present in user_id column
        // 2. Caller user_email MUST match customer email
        $allowed_user_ids = array_filter( array_map( 'trim', explode( ',', (string) ( $cust['user_id'] ?? '' ) ) ) );
        $cust_email = strtolower( trim( (string) ( $cust['email'] ?? '' ) ) );

        if (
            $current_user_id <= 0 ||
            empty( $current_user_email ) ||
            empty( $cust_email ) ||
            $current_user_email !== $cust_email ||
            ! in_array( (string) $current_user_id, $allowed_user_ids, true )
        ) {
            wp_send_json( [], 403 );
            return;
        }

        wp_send_json( $cust );
    }

    public function ea_update_customer_data() {
        global $wpdb;
        if ( !isset($_POST['ea_edit_appointment_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ea_edit_appointment_nonce'])), 'ea_edit_appointment_action')
        ) {
            wp_send_json_error(esc_html__('Invalid nonce', 'easy-appointments'));
            exit;
        }
        $data = $_POST;
        $id =  isset($data['appointment_id']) ? absint( sanitize_text_field(wp_unslash($data['appointment_id'])) ) : 0;

        if (empty($id)) {
            wp_send_json_error(esc_html__('Invalid appointment', 'easy-appointments'), 400);
        }

        $appointment = $this->models->get_row('ea_appointments', $id, ARRAY_A);
        if (empty($appointment)) {
            wp_send_json_error(esc_html__('Appointment not found', 'easy-appointments'), 404);
        }

        if ( ! current_user_can('manage_options') && (int) ($appointment['user'] ?? 0) !== get_current_user_id() ) {
            wp_send_json_error(esc_html__('Unauthorized', 'easy-appointments'), 403);
        }
        $name   = isset($data['name']) ? sanitize_text_field(wp_unslash($data['name'])) : '';
        $email  = isset($data['email']) ? sanitize_email(wp_unslash($data['email'])) : '';
        $mobile = isset($data['mobile'])
            ? sanitize_text_field(wp_unslash($data['mobile']))
            : (isset($data['phone']) ? sanitize_text_field(wp_unslash($data['phone'])) : '');
        $fields = 'ea_fields';
        $meta_fields = $this->models->get_all_rows('ea_meta_fields');
        $meta_data = array();

        foreach ($meta_fields as $value) {
            if (array_key_exists($value->slug, $data)) {
                $meta_data[] = array(
                    'app_id'   => null,
                    'field_id' => $value->id,
                    'value'    => $this->sanitize_meta_field_value($value, wp_unslash($data[$value->slug]))
                );
            }
        }

        $this->models->delete($fields, array('app_id' => $id), true);

        foreach ($meta_data as $value) {
            $value['app_id'] = $id;
            $this->models->replace($fields, $value, true, true);
        }

        // Only update the customer record directly linked to this appointment
        // so non-admins cannot overwrite arbitrary customer rows by email.
        $customer_id = isset($appointment['customer_id']) ? absint($appointment['customer_id']) : 0;

        if ($customer_id > 0) {
            $customer_update = array();
            if (isset($data['name'])) {
                $customer_update['name'] = $name;
            }
            if (isset($data['email'])) {
                $customer_update['email'] = $email;
            }
            if (isset($data['mobile']) || isset($data['phone'])) {
                $customer_update['mobile'] = $mobile;
            }

            if (!empty($customer_update)) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $wpdb->update(
                    $wpdb->prefix . 'ea_customers',
                    $customer_update,
                    ['id' => $customer_id]
                );
            }
        }

        wp_send_json_success();
    }

    /**
     * Compute appointment end date and time from date, start time, and duration.
     *
     * If a booking ends right at midnight (00:00 of the next day), clamp it to
     * 23:59:59 on the same date so same-day overlap checks, daily limits, and
     * external calendar syncs remain consistent. Only advance end_date when the
     * computed duration extends strictly past midnight.
     *
     * @param string $date
     * @param string $start
     * @param int    $duration_minutes
     * @return array{end: string, end_date: string}
     */
    private function compute_appointment_end_datetime($date, $start, $duration_minutes)
    {
        $base_date = !empty($date) ? $date : '1970-01-01';
        $start_ts  = strtotime($base_date . ' ' . $start . ' UTC');
        $midnight  = strtotime($base_date . ' 00:00:00 UTC');

        if ($start_ts === false || $midnight === false) {
            return array(
                'end'      => '',
                'end_date' => $base_date,
            );
        }

        $end_ts = $start_ts + (max(0, (int) $duration_minutes) * 60);
        if ($end_ts === ($midnight + 86400)) {
            return array(
                'end'      => '23:59:59',
                'end_date' => $base_date,
            );
        }

        if ($end_ts > ($midnight + 86400)) {
            return array(
                'end'      => gmdate('H:i', $end_ts),
                'end_date' => gmdate('Y-m-d', $end_ts),
            );
        }

        return array(
            'end'      => gmdate('H:i', $end_ts),
            'end_date' => $base_date,
        );
    }

    /**
     * Compute appointment end time from date, start time, and duration.
     *
     * If a booking ends right at midnight (00:00 of the next day), clamp it to
     * 23:59:59 on the same date so same-day overlap checks, daily limits, and
     * external calendar syncs remain consistent.
     *
     * @param string $date
     * @param string $start
     * @param int    $duration_minutes
     * @return string
     */
    private function compute_appointment_end_time($date, $start, $duration_minutes)
    {
        $meta = $this->compute_appointment_end_datetime($date, $start, $duration_minutes);
        return $meta['end'];
    }

}
