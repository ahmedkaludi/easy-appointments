<?php

// If this file is called directly, abort.

use Stripe\ErrorObject;

if (!defined('WPINC')) {
    die;
}

/**
 * DataBase models
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
class EADBModels
{
    /**
     * WPDB
     *
     * @var wpdb $wpdb
     **/
    protected $wpdb;

    /**
     * @var EATableColumns
     */
    protected $table_columns;

    /**
     * @var EAOptions
     */
    protected $options;

    function __construct($wpdb, $table_columns, $options)
    {
        $this->wpdb = $wpdb;
        $this->table_columns = $table_columns;
        $this->options = $options;
    }

    /**
     * @param string $table_name
     * @param array $data
     * @param array $order
     * @return array|null|object
     */
    public function get_all_rows($table_name, $data = array(), $order = array('id' => 'DESC'))
    {

        $ignore = array('action');

        $where = '';

        $params = array();

        foreach ($data as $key => $value) {
            if (!in_array($key, $ignore)) {

                $helper = '=';

                // if equal or greater
                if (strpos($value, '+') === 0) {
                    $helper = '>=';
                    $value = substr($value, 1);

                    // if equal or smaller
                } else if (strpos($value, '-') === 0) {
                    $helper = '<=';
                    $value = substr($value, 1);
                }

                if (in_array($key, array('from', 'to'))) {
                    $key = 'date';
                }

                if (is_numeric($value)) {
                    $where .= " AND {$key}{$helper}%d";
                } else {
                    $where .= " AND {$key}{$helper}%s";
                }

                $params[] = $value;
            }
        }

        if ($where === '') {
            $where = ' AND 1=%d';
            $params[] = 1;
        }

        $order_part = array();

        foreach ($order as $key => $value) {
            $order_part[] = $key . ' ' . $value;
        }

        $order_part = implode(',', $order_part);
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $query = $this->wpdb->prepare("SELECT * FROM {$this->wpdb->prefix}{$table_name} WHERE 1$where ORDER BY {$order_part}", $params );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_results($query);
    }

    public function get_all_appointments($data)
    {
        $tableName = $this->wpdb->prefix . 'ea_appointments';
        $tableFields = $this->wpdb->prefix . 'ea_fields';

        $params = array(
            $data['from'],
            $data['to']
        );

        $location = '';
        $service = '';
        $worker = '';
        $status = '';
        $search = '';
        $user = '';

        if (array_key_exists('location', $data)) {
            $location = ' AND location = %d';
            $params[] = $data['location'];
        }

        if (array_key_exists('service', $data)) {
            $service = ' AND service = %d';
            $params[] = $data['service'];
        }

        if (array_key_exists('worker', $data)) {
            $worker = ' AND worker = %d';
            $params[] = $data['worker'];
        }

        if (array_key_exists('status', $data)) {
            $status = ' AND status = %s';
            $params[] = $data['status'];
        }

        if (array_key_exists('user', $data)) {
            $user = ' AND user = %d';
            $params[] = (int) $data['user'];
        }

        if (array_key_exists('search', $data)) {
            $search = " AND id IN (SELECT app_id FROM $tableFields WHERE `value` LIKE %s)";
            $params[] = '%' . $this->wpdb->esc_like($data['search']) . '%';
        }

        $query = "SELECT * 
			FROM $tableName
			WHERE 1 AND date >= %s AND date <= %s {$location}{$service}{$worker}{$status}{$user}{$search}
			ORDER BY id DESC";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $apps = $this->wpdb->get_results($this->wpdb->prepare($query, $params), OBJECT_K);

        $ids = array_keys($apps);

        if (!empty($ids)) {
            $fields = $this->get_fields_for_apps($ids);

            foreach ($fields as $f) {
                if (array_key_exists($f->app_id, $apps)) {
                    $apps[$f->app_id]->{$f->slug} = $f->value;
                }
            }
        }

        return array_values($apps);
    }

    /**
     * List of custom fields for appointments
     *
     * @param array $ids
     * @return array|null|object
     */
    public function get_fields_for_apps($ids = array())
    {
        $meta = $this->wpdb->prefix . 'ea_meta_fields';
        $fields = $this->wpdb->prefix . 'ea_fields';

        $apps = implode(',', $ids);

        $query = "SELECT f.app_id, m.slug, f.value FROM {$meta} m JOIN {$fields} f ON (m.id = f.field_id) WHERE f.app_id IN ($apps)";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $result = $this->wpdb->get_results($query);

        return $result;
    }

    /**
     * Get a list of email for that appointment
     *
     * @param $id
     * @return array
     */
    public function get_email_values_for_app_id($id)
    {
        $meta = $this->wpdb->prefix . 'ea_meta_fields';
        $fields = $this->wpdb->prefix . 'ea_fields';

        if (!is_numeric($id)) {
            return array();
        }

        $query = "SELECT f.value FROM {$meta} m JOIN {$fields} f ON (m.id = f.field_id) WHERE m.type = 'EMAIL' AND f.app_id = $id";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $result = $this->wpdb->get_col($query);

        return $result;
    }

    /**
     * @param $table_name
     * @param array $order
     * @return mixed|string|void
     */
    public function get_pre_cache_json($table_name, $order = array('id' => 'DESC'))
    {
        $tmp = array();

        foreach ($order as $key => $value) {
            if (empty($key) || empty($value)) {
                continue;
            }

            $tmp[] = "{$key} {$value}";
        }

        if (count($tmp) === 0) {
            $tmp = 'id DESC';
        }

        $order = is_array($tmp) ? implode(',', $tmp) : $tmp;
        $query = "SELECT * FROM {$this->wpdb->prefix}{$table_name} 
			ORDER BY {$order}";

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $rows = $this->wpdb->get_results($query);

        if ($table_name === 'ea_locations') {
            $rows = apply_filters('easy_ea_get_locations', $rows);
        } elseif ($table_name === 'ea_services') {
            $rows = apply_filters('easy_ea_get_services', $rows);
        } elseif ($table_name === 'ea_staff') {
            $rows = apply_filters('easy_ea_get_workers', $rows);
        }
        return json_encode(array_values($rows));
    }

    /**
     * @param $table_name
     * @param $id
     * @param string $output_type
     * @return array|null|object|void
     */
    public function get_row($table_name, $id, $output_type = OBJECT)
    {
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare("SELECT * FROM {$this->wpdb->prefix}{$table_name} WHERE id=%d", $id );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return $this->wpdb->get_row($query, $output_type);
    }

    /**
     * @param $table_name
     * @param $data
     * @param bool $json
     * @param bool $forceStrings
     * @return bool|int|stdClass
     */
    public function replace($table_name, $data, $json = false, $forceStrings = false)
    {
        if ($table_name === 'ea_appointments' && (empty($data['id']) || $data['id'] == '-1') && empty($data['created'])) {
            $data['created'] = current_time('mysql', 1);
        }

        if ($table_name === 'ea_appointments' && (empty($data['id']) || $data['id'] == '-1') && empty($data['token'])) {
            $data['token'] = wp_generate_password(32, false);
        }

        // strip out fields that are not mapped inside table
        $this->table_columns->clear_data($table_name, $data);

        // full table name
        $table_name = $this->wpdb->prefix . $table_name;

        $insert_id = -1;

        $is_update = array_key_exists('id', $data) && $data['id'] != '-1' && !empty($data['id']);
        $update_id = $is_update ? $data['id'] : null;

        if (!$is_update && array_key_exists('id', $data)) {
            unset($data['id']);
        }

        $types = array();

        foreach ($data as $key => $value) {
            if (substr($key, 0, 1) == '_') {
                // remove key->value
                unset($data[$key]);

                continue;
            }

            if (
                isset($data['ea_key']) &&
                in_array($data['ea_key'], array('customer_search_roles', 'fullcalendar.visible_roles'), true) &&
                $key === 'ea_value'
            ) {
                if (is_array($value)) {
                    $value = wp_json_encode(
                        array_map('sanitize_text_field', $value)
                    );
                    $data[$key] = $value;
                }
            }

            // 🔒 Global safety: ANY array → JSON
            if (is_array($value)) {
                $value = wp_json_encode($value);
                $data[$key] = $value;
            }


            if (strlen((string) $value) > 0 && substr((string) $value, 0, 1) == '0') {
                $types[] = '%s';
            } else {
                if (is_float($value) && !$forceStrings) {
                    // float type
                    $types[] = '%f';

                } else if (is_integer($value) && !$forceStrings) {
                    // integer type
                    $types[] = '%d';

                } else {
                    // string as default
                    $types[] = '%s';
                }
            }
        }

        // check if there is id set, if true just update
        if ($is_update) {
            $return = $this->wpdb->update(
                $table_name,
                $data,
                array('id' => $update_id),
                $types
            );

            $insert_id = $update_id;
        } else {
            $return = $this->wpdb->insert(
                $table_name,
                $data,
                $types
            );

            $insert_id = $this->wpdb->insert_id;
        }

        if ($return === false) {
            return false;
        }

        if ($json) {
            $output = new stdClass;
            $output->id = "{$insert_id}";
            return $output;
        }

        return $this->wpdb->insert_id;
    }

    /**
     * @param $table
     * @param $data
     * @param bool $json
     * @return false|int
     */
    public function delete($table, $data, $json = false)
    {

        $table_name = $this->wpdb->prefix . $table;

        if ($table == 'ea_fields') {
            return $this->wpdb->delete($table_name, array('app_id' => (int)$data['app_id']), array('%d'));
        }

        return $this->wpdb->delete($table_name, array('id' => (int)$data['id']), array('%d'));
    }

    /**
     * @param $options
     * @param string $order
     * @return array|null|object
     */
    public function oldget_next($options, $order = '')
    {
        $table_name = $this->wpdb->prefix . 'ea_connections';

        $options['next'] = $this->table_columns->validate_next_step($options['next']);

        $vars = '';
        $values = array();

        foreach ($options as $key => $value) {
            if ($key === 'next' || is_array($value)) {
                continue;
            }

            if (is_numeric($value)) {
                $vars .= " AND $key=%d";
            } else {
                $vars .= " AND $key=%s";
            }

            $values[] = $value;
        }
        $current_date = current_time('Y-m-d');
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
        $query = $this->wpdb->prepare("SELECT DISTINCT {$options['next']} FROM $table_name WHERE is_working=1 AND (day_to IS NULL OR CAST(day_to AS CHAR) = '' OR CAST(day_to AS CHAR) = '0000-00-00' OR day_to >= %s)$vars", array_merge(array($current_date), $values) );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, 
        $next_rows_raw = $this->wpdb->get_results($query, ARRAY_N);

        $next_rows = array();

        foreach ($next_rows_raw as $value) {
            $next_rows[] = $value[0];
        }

        $ids = implode(',', $next_rows);

        if ($options['next'] == 'worker') {
            $entity_table = 'staff';
        } else {
            $entity_table = $options['next'] . 's';
        }

        $next_table = $this->wpdb->prefix . "ea_{$entity_table}";

        $query = "SELECT * FROM $next_table WHERE id IN ({$ids})";

        if ($order != '') {
            $query .= $order;
        }
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_results($query);
    }

    public function get_next($options, $order = '')
    {
        $table_name     = $this->wpdb->prefix . 'ea_connections';
        $services_table = $this->wpdb->prefix . 'ea_services';

        $options['next'] = $this->table_columns->validate_next_step($options['next']);

        $vars = '';
        $values = array();
        $multi_service_count = 0;
        $allow_multiple_services = $this->options->get_option_value('services.allow_multiple', '0') === '1';

        foreach ($options as $key => $value) {

            if ($key === 'next' || is_array($value)) {
                continue;
            }

            // =========================
            // MULTIPLE SERVICES SUPPORT
            // =========================
            if ($key === 'service' && strpos((string)$value, ',') !== false) {

                $ids = array_values(array_unique(array_filter(
                    array_map('intval', explode(',', $value))
                )));

                if (!empty($ids)) {

                    $vars .= " AND c.$key IN (" . implode(',', $ids) . ")";
                    if ($allow_multiple_services && $options['next'] !== 'service' && count($ids) > 1) {
                        $multi_service_count = count($ids);
                    }
                }

                continue;
            }

            // =========================
            // NORMAL EXISTING LOGIC
            // =========================
            if (is_numeric($value)) {

                $vars .= " AND c.$key=%d";

            } else {

                $vars .= " AND c.$key=%s";
            }

            $values[] = $value;
        }

        $current_date = current_time('Y-m-d');
        if ($multi_service_count > 1) {
            // Require workers/locations with active connections for ALL selected services
            // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
            $query = $this->wpdb->prepare(
                "SELECT c.{$options['next']} FROM $table_name c INNER JOIN $services_table svc ON (svc.id = c.service) WHERE c.is_working=1 AND svc.is_active=1 AND (c.day_to IS NULL OR CAST(c.day_to AS CHAR) = '' OR CAST(c.day_to AS CHAR) = '0000-00-00' OR c.day_to >= %s)$vars GROUP BY c.{$options['next']} HAVING COUNT(DISTINCT c.service) = %d",
                array_merge(array($current_date), $values, array($multi_service_count))
            );
            // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
            $query = $this->wpdb->prepare( "SELECT DISTINCT c.{$options['next']} FROM $table_name c INNER JOIN $services_table svc ON (svc.id = c.service) WHERE c.is_working=1 AND svc.is_active=1 AND (c.day_to IS NULL OR CAST(c.day_to AS CHAR) = '' OR CAST(c.day_to AS CHAR) = '0000-00-00' OR c.day_to >= %s)$vars", array_merge(array($current_date), $values) );
        }

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $next_rows_raw = $this->wpdb->get_results($query, ARRAY_N);

        $next_rows = array();

        foreach ($next_rows_raw as $value) {

            $next_rows[] = intval($value[0]);
        }

        // prevent SQL error
        if (empty($next_rows)) {
            return array();
        }

        $ids = implode(',', $next_rows);

        if ($options['next'] == 'worker') {

            $entity_table = 'staff';

        } else {

            $entity_table = $options['next'] . 's';
        }

        $next_table = $this->wpdb->prefix . "ea_{$entity_table}";

        $query = "SELECT * FROM $next_table WHERE id IN ({$ids})";

        if ($order != '') {

            $query .= $order;
        }

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_results($query);
    }

    /**
     * Check table name
     * @param  [type] $table_name [description]
     * @return bool [type]
     */
    private static function check_table_name($table_name)
    {
        $tables = array(
            'appointments',
            'connections',
            'locations',
            'options',
            'services',
            'staff',
            'fields',
            'meta_fields'
        );

        return in_array($table_name, $tables);
    }

    /**
     * Retrive all data for single appointment
     */
    public function get_appintment_by_id($id)
    {

        $table_app = $this->wpdb->prefix . 'ea_appointments';
        $table_services = $this->wpdb->prefix . 'ea_services';
        $table_workers = $this->wpdb->prefix . 'ea_staff';
        $table_locations = $this->wpdb->prefix . 'ea_locations';
        $table_meta = $this->wpdb->prefix . 'ea_meta_fields';
        $table_fields = $this->wpdb->prefix . 'ea_fields';

        /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare */
        $query = $this->wpdb->prepare("SELECT a.*, s.name AS service_name, s.duration AS service_duration, s.description AS service_description, s.price AS service_price, w.name AS worker_name, w.email AS worker_email, w.phone AS worker_phone, w.description AS worker_description, l.name AS location_name, l.address AS location_address, l.location AS location_location FROM {$table_app} a LEFT JOIN {$table_services} s ON (a.service = s.id) LEFT JOIN {$table_locations} l ON (a.location = l.id) LEFT JOIN {$table_workers} w ON (a.worker = w.id) WHERE a.id = %d", $id);

        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, 
        $results = $this->wpdb->get_results($query, ARRAY_A);
        /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare */
        $f_query = $this->wpdb->prepare("SELECT m.slug, f.value FROM {$table_meta} m JOIN $table_fields f ON (m.id = f.field_id) WHERE f.app_id = %d", $id);
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, 
        $fields = $this->wpdb->get_results($f_query);

        if (count($results) == 1) {
            foreach ($fields as $f) {
                $results[0][$f->slug] = $f->value;
            }

            // Fallback for customer fields if linked via customer_id
            if (!empty($results[0]['customer_id'])) {
                $table_customers = $this->wpdb->prefix . 'ea_customers';
                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $customer_query  = $this->wpdb->prepare("SELECT * FROM {$table_customers} WHERE id = %d", (int)$results[0]['customer_id']);
                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
                $customer        = $this->wpdb->get_row($customer_query, ARRAY_A);
                if ($customer) {
                    if (empty($results[0]['name']) && !empty($customer['name'])) {
                        $results[0]['name'] = $customer['name'];
                    }
                    if (empty($results[0]['email']) && !empty($customer['email'])) {
                        $results[0]['email'] = $customer['email'];
                    }
                    if (empty($results[0]['phone']) && !empty($customer['mobile'])) {
                        $results[0]['phone'] = $customer['mobile'];
                    }
                    if (empty($results[0]['address']) && !empty($customer['address'])) {
                        $results[0]['address'] = $customer['address'];
                    }
                    if (empty($results[0]['dob']) && !empty($customer['dob'])) {
                        $results[0]['dob'] = $customer['dob'];
                    }
                }
            }

            return $results[0];
        }

        return array();
    }

    /**
     * Removes reservation older then 15 minutes (UTC-safe)
     */
    public function delete_reservations()
    {
        $table_app = $this->wpdb->prefix . 'ea_appointments';

        // Stored created timestamps are UTC via current_time('mysql', 1)
        $cutoff = gmdate('Y-m-d H:i:s', time() - 900);
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare("DELETE FROM $table_app WHERE status = 'reservation' AND created < %s", $cutoff);
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $this->wpdb->query($query);
    }

    /**
     * @param $table_name
     * @param null $location_id
     * @param null $service_id
     * @param null $worker_id
     * @return array|null|object
     */
    public function get_frontend_select_options($table_name, $location_id = null, $service_id = null, $worker_id = null)
    {
        $table = $this->wpdb->prefix . $table_name;
        $connections = $this->wpdb->prefix . 'ea_connections';
        $services_table = $this->wpdb->prefix . 'ea_services';
        $current_date = current_time('Y-m-d');

        $query = '';

        switch ($table_name) {
            case 'ea_locations':
                $query  = "SELECT DISTINCT l.* FROM {$table} l INNER JOIN $connections c ON (l.id = c.location) INNER JOIN $services_table s ON (s.id = c.service) WHERE c.is_working=1 AND s.is_active=1 AND (c.day_to IS NULL OR CAST(c.day_to AS CHAR) = '' OR CAST(c.day_to AS CHAR) = '0000-00-00' OR c.day_to >= '{$current_date}')";

                if (!empty($service_id)) {

                    // Multiple services support
                    if (strpos((string)$service_id, ',') !== false) {

                        $service_ids = array_filter(
                            array_map('intval', explode(',', $service_id))
                        );

                        if (!empty($service_ids)) {

                            $query .= ' AND c.service IN (' . implode(',', $service_ids) . ')';
                        }

                    } elseif (is_numeric($service_id)) {

                        $query .= ' AND c.service=' . intval($service_id);
                    }
                }

                if (!empty($worker_id) && is_numeric($worker_id)) {
                    $query .= ' AND c.worker=' . $worker_id;
                }

                $query .= $this->get_order_by_part('ea_locations', true);

                break;
            case 'ea_services':

                $query  = "SELECT DISTINCT s.* 
                        FROM {$table} s 
                        INNER JOIN $connections c ON (s.id = c.service) 
                        WHERE c.is_working=1 AND s.is_active=1 AND (c.day_to IS NULL OR CAST(c.day_to AS CHAR) = '' OR CAST(c.day_to AS CHAR) = '0000-00-00' OR c.day_to >= '{$current_date}')";

                if (!empty($location_id) && is_numeric($location_id)) {
                    $query .= ' AND c.location=' . intval($location_id);
                }

                // =========================
                // MULTIPLE SERVICES SUPPORT
                // =========================
                if (!empty($service_id)) {

                    if (strpos((string)$service_id, ',') !== false) {

                        $service_ids = array_filter(
                            array_map('intval', explode(',', $service_id))
                        );

                        if (!empty($service_ids)) {

                            $query .= ' AND c.service IN (' . implode(',', $service_ids) . ')';
                        }

                    } elseif (is_numeric($service_id)) {

                        $query .= ' AND c.service=' . intval($service_id);
                    }
                }

                if (!empty($worker_id) && is_numeric($worker_id)) {
                    $query .= ' AND c.worker=' . intval($worker_id);
                }

                $query .= $this->get_order_by_part('ea_services', true);

                break;
            case 'ea_staff':
                $query  = "SELECT DISTINCT w.* FROM {$table} w INNER JOIN $connections c ON (w.id = c.worker) INNER JOIN $services_table s ON (s.id = c.service) WHERE c.is_working=1 AND s.is_active=1 AND (c.day_to IS NULL OR CAST(c.day_to AS CHAR) = '' OR CAST(c.day_to AS CHAR) = '0000-00-00' OR c.day_to >= '{$current_date}')";

                if (!empty($location_id) && is_numeric($location_id)) {
                    $query .= ' AND c.location=' . $location_id;
                }

                if (!empty($service_id)) {

                    // Multiple services support
                    if (strpos((string)$service_id, ',') !== false) {

                        $service_ids = array_filter(
                            array_map('intval', explode(',', $service_id))
                        );

                        if (!empty($service_ids)) {

                            $query .= ' AND c.service IN (' . implode(',', $service_ids) . ')';
                        }

                    } elseif (is_numeric($service_id)) {

                        $query .= ' AND c.service=' . intval($service_id);
                    }
                }

                $query .= $this->get_order_by_part('ea_workers', true);

                break;
        };
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_results($query);
    }

    public function clear_options($type = 'default')
    {
        $table = $this->wpdb->prefix . 'ea_options';
        if ($type === 'default') {
            /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared */
            $query = $this->wpdb->prepare("DELETE FROM $table WHERE `type` = %s OR `type` IS NULL OR `type` = ''", $type);
        } else {
            /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared */
            $query = $this->wpdb->prepare("DELETE FROM $table WHERE `type` = %s", $type);
        }
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $this->wpdb->query($query);
    }

    /**
     *
     */
    public function get_connections_combinations()
    {
        $connections = $this->wpdb->prefix . 'ea_connections';
        $current_date = current_time('Y-m-d');

        // Select the full scheduling fields so the admin UI can disable
        // non-working calendar days (day_of_week / day_from / day_to).
        // The cascade-select logic only reads location / service / worker,
        // so extra columns are harmlessly ignored there.
        $query = "SELECT location, service, worker, day_of_week, day_from, day_to, repeat_week FROM $connections WHERE is_working=1 AND (day_to IS NULL OR CAST(day_to AS CHAR) = '' OR CAST(day_to AS CHAR) = '0000-00-00' OR day_to >= '{$current_date}')";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_results($query);
    }

    /**
     * @return array
     */
    public function get_all_tags_for_template()
    {
        $fields = json_decode($this->get_pre_cache_json('ea_meta_fields', array('position' => 'ASC')), true);

        // default tags
        $default = array(
            'id', 'location', 'service', 'worker', 'date', 'start', 'end', 'end_date', 'status', 'user', 'price', 'ip', 'session'
        );

        $mapped = array_map(function($element) {
            return $element['slug'];
        }, $fields);

        return array_merge($default, $mapped);
    }

    /**
     * @return int
     */
    public function get_next_meta_field_id() {
        $meta = $this->wpdb->prefix . 'ea_meta_fields';

        $query = "SELECT MAX(id) FROM $meta";
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $max = (int)$this->wpdb->get_var($query);

        return $max + 1;
    }


    public function update_option($option)
    {
        $table_name = $this->wpdb->prefix . 'ea_options';
        $key = $option['ea_key'];
        /* phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared */
        $query = $this->wpdb->prepare("DELETE FROM $table_name WHERE ea_key=%s", $key);
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $this->wpdb->query($query);

        return $this->wpdb->insert($table_name, $option);
    }

    public function get_wpdb() {
        return $this->wpdb;
    }

    /**
     * @param string $table_name
     * @param bool $as_string
     * @return string|array
     */
    public function get_order_by_part($table_name, $as_string = false)
    {
        /**
         *
         */
        if ('ea_services' === $table_name) {
            $order_by_sequence = $this->options->get_option_value('services.order_by_sequence', '0');
            $sort_services_by  = $this->options->get_option_value('sort.services-by', 'id');
            if ($order_by_sequence === '1' || $order_by_sequence === 1 || $order_by_sequence === true || $sort_services_by === 'sequence') {
                if ($as_string) {
                    return " ORDER BY `sequence` ASC, `id` ASC";
                }
                return array('sequence' => 'ASC', 'id' => 'ASC');
            }
        }

        $mapping = array(
            'ea_locations' => array(
                'sort'  => 'sort.locations-by',
                'order' => 'order.locations-by'
            ),
            'ea_workers'   => array(
                'sort'  => 'sort.workers-by',
                'order' => 'order.workers-by'
            ),
            'ea_services'  => array(
                'sort'  => 'sort.services-by',
                'order' => 'order.services-by'
            ),
        );

        if (!array_key_exists($table_name, $mapping)) {
            if ('ea_services' == $table_name && $as_string) {
                return " ORDER BY `sequence` ASC";
            }
            if ($as_string) {
                return " ORDER BY `id` DESC";
            }

            return array('id' => 'DESC');
        }

        $column = $this->options->get_option_value($mapping[$table_name]['sort'], 'id');
        $order = $this->options->get_option_value($mapping[$table_name]['order'], 'DESC');

        if (!in_array($order, array('ASC', 'DESC'))) {
            if ($as_string) {
                return " ORDER BY `id` DESC";
            }

            return array('id' => 'DESC');
        }

        $this->wpdb->escape_by_ref($column);
        $this->wpdb->escape_by_ref($order);

        if ($as_string) {

            return " ORDER BY `$column` $order";
        }

        return array($column => $order);
    }

    public static function get_custom_fields_tags()
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'ea_meta_fields';
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $fields = $wpdb->get_col('SELECT CONCAT(\'#\', `slug`, \'#\') FROM ' . $table_name);

        return $fields;
    }

    public function get_worker_id_by_email($email)
    {
        $table_name = $this->wpdb->prefix . 'ea_staff';
        //  phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare("SELECT id FROM {$table_name} WHERE email = %s", array($email));
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_var($query);
    }
}
