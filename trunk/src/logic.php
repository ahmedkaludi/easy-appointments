<?php

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}


/**
 * Class responsible for App logic
 * reservation, free times...
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
class EALogic
{

    /**
     * @var EADBModels
     */
    protected $models;

    /**
     * @var EAOptions
     */
    protected $options;

    /**
     * @var wpdb
     */
    protected $wpdb;

    /**
     * @var array Cache for services
     */
    protected $service_cache = [];

    /**
     * @var EASlotsLogic
     */
    protected $slots_logic;

    /**
     * EALogic constructor.
     * @param wpdb $wpdb
     * @param EADBModels $models
     * @param EAOptions $options
     */
    function __construct($wpdb, $models, $options, $slots_logic)
    {
        $this->wpdb = $wpdb;
        $this->models = $models;
        $this->options = $options;
        $this->slots_logic = $slots_logic;
    }

    /**
     * Get all open slots / times
     *
     * @param  int $location Location
     * @param  int $service Service
     * @param  int $worker Worker
     * @param  datetime $day DateTime
     * @param  int $app_id Previus appointment
     * @param  bool $check_current_day Previus appointment
     * @param  int $block_before
     * @return array Array of free times
     */
    public function oldget_open_slots(
        $location = null,
        $service = null,
        $worker = null,
        $day = null,
        $app_id = null,
        $check_current_day = true,
        $block_before = 0
    )
    {
        // current day as weekday now (string)
        $day_of_week = gmdate('l', strtotime($day));

        // get current local date & time strings
        $today_str      = current_time('Y-m-d');
        $time_now_str   = current_time('H:i');
        $is_current_day = ($today_str === $day);

        // Reference DateTime for lead-time (block_before) checking based on the site's local time
        $current_local_dt = new DateTime(current_time('Y-m-d H:i'));
        $min_allowed_dt   = $block_before > 0 ? (clone $current_local_dt)->modify("+{$block_before} minutes") : null;
        $tomorrow         = (clone $current_local_dt)->modify('+1 day')->format('Y-m-d');

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared	
        $query = $this->wpdb->prepare("SELECT * FROM {$this->wpdb->prefix}ea_connections WHERE 
			location=%d AND 
			service=%d AND 
			worker=%d AND 
			day_of_week LIKE %s AND 
			is_working = 1 AND 
			(day_from IS NULL OR day_from <= %s) AND 
			(day_to IS NULL OR day_to >= %s)",
            $location, $service, $worker, "%{$day_of_week}%", $day, $day
        );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $open_days = $this->wpdb->get_results($query);

        $working_hours = array();

        $serviceObj = $this->get_service($service);

        /**
         * Example on Appointment 08:00 - 20:00 today
         */
        foreach ($open_days as $working_day) {
            // "Tomorrow Only" mode: only return slots for tomorrow's date.
            $repeat_week = (int)$working_day->repeat_week;
            if ($repeat_week === -1) {
                if ($day !== $tomorrow) {
                    continue;
                }
            }

            // upper time 20:00;
            $upper_time = strtotime($working_day->time_to);

            $counter = 0;

            while (true) {
                // 08:00 at first
                $temp_time = strtotime($working_day->time_from);
                $diff_between_duration_and_slot_step = 0;

                // use smaller step
                if (!empty($serviceObj->slot_step)) {
                    $run_time = $serviceObj->slot_step * 60 * $counter++;
                    $diff_between_duration_and_slot_step = ($serviceObj->duration - $serviceObj->slot_step) * 60;
                } else {
                    $run_time = $serviceObj->duration * 60 * $counter++;
                }

                // 08:00 at first pass, second 09:00
                $temp_time += $run_time;

                // is that before upper time limit (slot end time must not exceed working hours end time)
                if (($temp_time + ($serviceObj->duration * 60)) <= $upper_time) {
                    $current_time = gmdate('H:i', $temp_time);

                    // check if current time is greater than slot start time on today
                    if ($check_current_day && $is_current_day && $current_time <= $time_now_str) {
                        continue;
                    }

                    // block time - skip if it is under block time
                    if ($block_before > 0 && $min_allowed_dt !== null) {
                        $slot_dt = new DateTime("$day $current_time");
                        if ($slot_dt < $min_allowed_dt) {
                            continue;
                        }
                    }

                    // slot count
                    $slot_count = is_numeric($working_day->slot_count) ? (int) $working_day->slot_count : 1;

                    if (!array_key_exists($current_time, $working_hours)) {
                        $working_hours[$current_time] = $slot_count;
                    } else {
                        $working_hours[$current_time] += $slot_count;
                    }
                } else {
                    break;
                }
            }
        }

        $service_duration = $serviceObj->duration;

        // remove non-working time
        $this->remove_closed_slots($working_hours, $location, $service, $worker, $day, $serviceObj->duration);

        // remove already reserved times
        $this->remove_reserved_slots($working_hours, $location, $service, $worker, $day, $service_duration, $app_id, $serviceObj->block_before, $serviceObj->block_after);

        // format time
        return $this->format_time($working_hours, $serviceObj->duration);
    }

    /**
     * Whether multi-service sequential booking is enabled in settings.
     *
     * @return bool
     */
    public function is_multiple_services_enabled()
    {
        return $this->options->get_option_value('services.allow_multiple', '0') === '1';
    }

    /**
     * Parse service parameter (single ID, comma-separated IDs, or array) into unique positive ints.
     *
     * @param mixed $service
     * @return array
     */
    public function parse_service_ids($service)
    {
        if (is_array($service)) {
            $raw = $service;
        } elseif (is_string($service) && strpos($service, ',') !== false) {
            $raw = explode(',', $service);
        } elseif (!empty($service) && is_numeric($service)) {
            $raw = array($service);
        } else {
            return array();
        }

        $ids = array();
        foreach ($raw as $item) {
            $id = intval(trim((string) $item));
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Check whether a connection row applies to the given calendar date.
     *
     * @param object $working_day
     * @param string $day Y-m-d
     * @param string $day_of_week Full day name
     * @param string $tomorrow Y-m-d
     * @return bool
     */
    private function is_connection_active_on_day($working_day, $day, $day_of_week, $tomorrow)
    {
        $day_name_map = array(
            'Sunday' => 0, 'Monday' => 1, 'Tuesday' => 2,
            'Wednesday' => 3, 'Thursday' => 4, 'Friday' => 5, 'Saturday' => 6
        );

        $allowed_days = array_map('trim', explode(',', $working_day->day_of_week));
        if (!in_array($day_of_week, $allowed_days, true)) {
            return false;
        }

        $repeat_week = (int) $working_day->repeat_week;
        if ($repeat_week === -1 && $day !== $tomorrow) {
            return false;
        }

        if ($repeat_week > 1) {
            $day_from = !empty($working_day->day_from) ? $working_day->day_from : $day;
            $current_date = new DateTime($day);
            $target_dow = $day_name_map[$day_of_week];
            $start_date = new DateTime($day_from);
            while ((int) $start_date->format('w') !== $target_dow) {
                $start_date->modify('+1 day');
            }
            $interval = $start_date->diff($current_date);
            $weeks_between = floor($interval->days / 7);
            if ($weeks_between % $repeat_week !== 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Query active or closed connections for (location, service, worker, day).
     *
     * @param int    $location
     * @param int    $service
     * @param int    $worker
     * @param string $day
     * @param int    $is_working 1 or 0
     * @return array
     */
    private function get_connections_for_day($location, $service, $worker, $day, $is_working = 1)
    {
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare(
            "SELECT * FROM {$this->wpdb->prefix}ea_connections WHERE
            location=%d AND
            service=%d AND
            worker=%d AND
            is_working=%d AND
            (day_from IS NULL OR day_from <= %s) AND
            (day_to IS NULL OR day_to >= %s)",
            $location, $service, $worker, $is_working, $day, $day
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        return $this->wpdb->get_results($query);
    }

    /**
     * Compute open start slots when booking multiple services sequentially (same worker).
     *
     * Each returned start time guarantees continuous availability across all selected
     * services in order, respecting each service's working/closed connections, daily limit,
     * block_before/block_after buffers, and existing overlapping appointments.
     *
     * @param int    $location
     * @param array  $service_ids
     * @param int    $worker
     * @param string $day
     * @param mixed  $app_id
     * @param bool   $check_current_day
     * @param int    $block_before
     * @return array
     */
    private function get_open_slots_multiple_services($location, $service_ids, $worker, $day, $app_id, $check_current_day, $block_before)
    {
        $services = array();
        $total_duration = 0;

        foreach ($service_ids as $sid) {
            $svc = $this->get_service($sid);
            if (empty($svc) || (int) $svc->duration <= 0 || (isset($svc->is_active) && (int) $svc->is_active === 0)) {
                return array();
            }
            $services[] = $svc;
            $total_duration += (int) $svc->duration;
        }

        $day_of_week      = gmdate('l', strtotime($day . ' UTC'));
        $today_str        = current_time('Y-m-d');
        $time_now_str     = current_time('H:i');
        $is_current_day   = ($today_str === $day);
        $site_tz          = $this->get_site_timezone();
        $current_local_dt = new DateTime(current_time('Y-m-d H:i'), $site_tz);
        $min_allowed_dt   = $block_before > 0 ? (clone $current_local_dt)->modify("+{$block_before} minutes") : null;
        $tomorrow         = (clone $current_local_dt)->modify('+1 day')->format('Y-m-d');

        // Candidate start times driven by the first service's working schedule, spanning total_duration
        $first_service  = $services[0];
        $first_open_raw = $this->get_connections_for_day($location, $first_service->id, $worker, $day, 1);
        $candidate_slots = array();

        foreach ($first_open_raw as $working_day) {
            if (!$this->is_connection_active_on_day($working_day, $day, $day_of_week, $tomorrow)) {
                continue;
            }

            $upper_time = $this->get_connection_upper_time($working_day->time_to);
            $step_mins  = !empty($first_service->slot_step) ? (int) $first_service->slot_step : (int) $first_service->duration;
            if ($step_mins <= 0) {
                $step_mins = 15;
            }

            $counter = 0;
            while (true) {
                $temp_time = $this->parse_wall_time($working_day->time_from) + ($step_mins * 60 * $counter++);
                if (($temp_time + ($total_duration * 60)) > $upper_time) {
                    break;
                }

                $current_time = gmdate('H:i', $temp_time);

                if ($check_current_day && $is_current_day && $current_time <= $time_now_str) {
                    continue;
                }

                if ($block_before > 0 && $min_allowed_dt !== null) {
                    $slot_dt = new DateTime("$day $current_time", $site_tz);
                    if ($slot_dt < $min_allowed_dt) {
                        continue;
                    }
                }

                $slot_count = is_numeric($working_day->slot_count) ? (int) $working_day->slot_count : 1;
                if (!array_key_exists($current_time, $candidate_slots)) {
                    $candidate_slots[$current_time] = $slot_count;
                } else {
                    $candidate_slots[$current_time] += $slot_count;
                }
            }
        }

        if (empty($candidate_slots)) {
            return $this->format_time($candidate_slots, $total_duration);
        }

        if ($app_id == '') {
            $app_id = -1;
        }

        // Validate every sequential sub-service segment against working/closed rules and busy appointments
        $offset_minutes = 0;
        foreach ($services as $svc) {
            $seg_duration = (int) $svc->duration;
            $open_conns   = $this->get_connections_for_day($location, $svc->id, $worker, $day, 1);
            $closed_conns = $this->get_connections_for_day($location, $svc->id, $worker, $day, 0);

            $busy_query   = $this->slots_logic->get_busy_slot_query($location, $svc->id, $worker, $day, $app_id);
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
            $appointments = $this->wpdb->get_results($busy_query);

            $limit = $svc->daily_limit ? (int) $svc->daily_limit : 0;
            $service_count = 0;
            foreach ($appointments as $app) {
                if ((int) $svc->id === (int) $app->service) {
                    $service_count++;
                }
            }
            $limit_reached = ($limit > 0 && $limit <= $service_count);

            foreach ($candidate_slots as $start_str => $curr_count) {
                if ($curr_count <= 0) {
                    continue;
                }

                if ($limit_reached) {
                    $candidate_slots[$start_str] = 0;
                    continue;
                }

                $seg_start_ts = $this->parse_wall_time($start_str) + ($offset_minutes * 60);
                $seg_end_ts   = $seg_start_ts + ($seg_duration * 60);

                // Capacity from active working connections covering [seg_start_ts, seg_end_ts]
                $seg_capacity = 0;
                foreach ($open_conns as $conn) {
                    if (!$this->is_connection_active_on_day($conn, $day, $day_of_week, $tomorrow)) {
                        continue;
                    }
                    $conn_from = $this->parse_wall_time($conn->time_from);
                    $conn_to   = $this->get_connection_upper_time($conn->time_to);
                    if ($seg_start_ts >= $conn_from && $seg_end_ts <= $conn_to) {
                        $seg_capacity += is_numeric($conn->slot_count) ? (int) $conn->slot_count : 1;
                    }
                }

                // Subtract closed connections overlapping [seg_start_ts, seg_end_ts]
                foreach ($closed_conns as $closed) {
                    $c_from = $this->parse_wall_time($closed->time_from);
                    $c_to   = $this->get_connection_upper_time($closed->time_to);
                    if (!($c_to <= $seg_start_ts || $c_from >= $seg_end_ts)) {
                        $seg_capacity -= is_numeric($closed->slot_count) ? (int) $closed->slot_count : 1;
                    }
                }

                // Subtract overlapping existing appointments (including block_before/after)
                foreach ($appointments as $app) {
                    $effective_end_date = (empty($app->end_date) || $app->end_date < $app->date) ? $app->date : $app->end_date;
                    $app_start_str = ($app->date == $day) ? $app->start : '00:00';
                    $app_end_str   = ($effective_end_date == $day) ? $app->end : '23:59';
                    $lower_time    = $this->parse_wall_time($app_start_str);
                    $upper_time    = $this->parse_wall_time($app_end_str);

                    $app_svc = $this->get_service($app->service);
                    if (!empty($app_svc)) {
                        $lower_time -= ((int) $app_svc->block_before * 60);
                        $upper_time += ((int) $app_svc->block_after * 60);
                    }

                    $svc_bb = (int) $svc->block_before * 60;
                    $svc_ba = (int) $svc->block_after * 60;

                    if (!(($seg_end_ts + $svc_ba) <= $lower_time || $upper_time <= ($seg_start_ts - $svc_bb))) {
                        if ($this->slots_logic->is_exclusive_mode() && $this->slots_logic->is_provider_is_busy($app, $location, $svc->id)) {
                            $seg_capacity = 0;
                            break;
                        }
                        $seg_capacity -= 1;
                    }
                }

                $candidate_slots[$start_str] = max(0, min($curr_count, $seg_capacity));
            }

            $offset_minutes += $seg_duration;
        }

        return $this->format_time($candidate_slots, $total_duration);
    }

    public function get_open_slots(
        $location = null,
        $service = null,
        $worker = null,
        $day = null,
        $app_id = null,
        $check_current_day = true,
        $block_before = 0
    )
    {
        if ($this->is_multiple_services_enabled()) {
            $service_ids = $this->parse_service_ids($service);
            if (count($service_ids) > 1) {
                return $this->get_open_slots_multiple_services($location, $service_ids, $worker, $day, $app_id, $check_current_day, $block_before);
            }
            if (count($service_ids) === 1) {
                $service = $service_ids[0];
            }
        }

        $day_of_week = gmdate('l', strtotime($day . ' UTC'));

        $today_str      = current_time('Y-m-d');
        $time_now_str   = current_time('H:i');
        $is_current_day = ($today_str === $day);

        // Reference DateTime for lead-time (block_before) checking based on the site's local time
        $site_tz          = $this->get_site_timezone();
        $current_local_dt = new DateTime(current_time('Y-m-d H:i'), $site_tz);
        $min_allowed_dt   = $block_before > 0 ? (clone $current_local_dt)->modify("+{$block_before} minutes") : null;
        $tomorrow         = (clone $current_local_dt)->modify('+1 day')->format('Y-m-d');

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare("SELECT * FROM {$this->wpdb->prefix}ea_connections WHERE 
            location=%d AND 
            service=%d AND 
            worker=%d AND 
            is_working = 1 AND 
            (day_from IS NULL OR day_from <= %s) AND 
            (day_to IS NULL OR day_to >= %s)",
            $location, $service, $worker, $day, $day
        );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $open_days = $this->wpdb->get_results($query);

        $working_hours = array();
        $serviceObj = $this->get_service($service);

        if (empty($serviceObj) || (isset($serviceObj->is_active) && (int) $serviceObj->is_active === 0)) {
            return array();
        }

        $day_name_map = [
            'Sunday' => 0, 'Monday' => 1, 'Tuesday' => 2,
            'Wednesday' => 3, 'Thursday' => 4, 'Friday' => 5, 'Saturday' => 6
        ];

        foreach ($open_days as $working_day) {
            $allowed_days = array_map('trim', explode(',', $working_day->day_of_week));

            if (!in_array($day_of_week, $allowed_days)) {
                continue;
            }

            $repeat_week = (int)$working_day->repeat_week;

            // "Tomorrow Only" mode: only return slots for tomorrow's date.
            if ($repeat_week === -1) {
                if ($day !== $tomorrow) {
                    continue;
                }
            }

            $day_from = !empty($working_day->day_from) ? $working_day->day_from : $day;
            $current_date = new DateTime($day);
            if ($repeat_week > 1) {
                $target_dow = $day_name_map[$day_of_week];
                $start_date = new DateTime($day_from);
                while ((int)$start_date->format('w') !== $target_dow) {
                    $start_date->modify('+1 day');
                }

                $interval = $start_date->diff($current_date);
                $weeks_between = floor($interval->days / 7);

                if ($weeks_between % $repeat_week !== 0) {
                    continue;
                }
            }

            $upper_time = $this->get_connection_upper_time($working_day->time_to);
            $counter = 0;

            while (true) {
                $temp_time = $this->parse_wall_time($working_day->time_from);
                $diff_between_duration_and_slot_step = 0;

                if (!empty($serviceObj->slot_step)) {
                    $run_time = $serviceObj->slot_step * 60 * $counter++;
                    $diff_between_duration_and_slot_step = ($serviceObj->duration - $serviceObj->slot_step) * 60;
                } else {
                    $run_time = $serviceObj->duration * 60 * $counter++;
                }

                $temp_time += $run_time;

                // is that before upper time limit (slot end time must not exceed working hours end time)
                if (($temp_time + ($serviceObj->duration * 60)) <= $upper_time) {
                    $current_time = gmdate('H:i', $temp_time);

                    if ($check_current_day && $is_current_day && $current_time <= $time_now_str) {
                        continue;
                    }

                    if ($block_before > 0 && $min_allowed_dt !== null) {
                        $slot_dt = new DateTime("$day $current_time", $site_tz);
                        if ($slot_dt < $min_allowed_dt) {
                            continue;
                        }
                    }

                    $slot_count = is_numeric($working_day->slot_count) ? (int) $working_day->slot_count : 1;

                    if (!array_key_exists($current_time, $working_hours)) {
                        $working_hours[$current_time] = $slot_count;
                    } else {
                        $working_hours[$current_time] += $slot_count;
                    }
                } else {
                    break;
                }
            }
        }

        $service_duration = $serviceObj->duration;

        $this->remove_closed_slots($working_hours, $location, $service, $worker, $day, $serviceObj->duration);
        $this->remove_reserved_slots($working_hours, $location, $service, $worker, $day, $service_duration, $app_id, $serviceObj->block_before, $serviceObj->block_after);

        return $this->format_time($working_hours, $serviceObj->duration);
    }




    /**
     * Remove times when is not working
     *
     * @param  array &$slots Free slots
     * @param  int $location Location
     * @param  int $service Service
     * @param  int $worker Worker
     * @param  DateTime $day DateTime
     * @param  time $service_duration Service duration in minuts
     * @return null
     */
    private function remove_closed_slots(&$slots, $location = null, $service = null, $worker = null, $day = null, $service_duration = 60)
    {
        $day_of_week = gmdate('l', strtotime($day . ' UTC'));
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare("SELECT * FROM {$this->wpdb->prefix}ea_connections WHERE 
			location=%d AND 
			service=%d AND 
			worker=%d AND 
			day_of_week LIKE %s AND 
			is_working = 0 AND 
			(day_from IS NULL OR day_from <= %s) AND 
			(day_to IS NULL OR day_to >= %s)",
            $location, $service, $worker, "%{$day_of_week}%", $day, $day
        );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $closed_days = $this->wpdb->get_results($query);


        // check all no working times
        foreach ($closed_days as $working_day) {

            $lower_time = $this->parse_wall_time($working_day->time_from);
            $upper_time = $this->get_connection_upper_time($working_day->time_to);

            $counter = 0;

            // check slots
            foreach ($slots as $temp_time => $value) {
                $current_time = $this->parse_wall_time($temp_time);
                $current_time_end = $current_time + ((int) $service_duration * 60);

                if ($lower_time < $current_time && $upper_time <= $current_time) {
                    // before
                } else if ($lower_time >= $current_time_end && $upper_time > $current_time_end) {
                    // after
                } else {
                    // remove slot
                    $slot_count = is_numeric($working_day->slot_count) ? (int) $working_day->slot_count : 1;
                    $slots[$temp_time] = $value - $slot_count;
                }
            }
        }
    }

    /**
     * Can make reservation for that ip
     *
     * @param $data
     * @return bool Can make reservation
     */
    public function can_make_reservation($data)
    {
        $ip = $data['ip'];

        $result = array(
            'status'  => true,
            'message' => ''
        );
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $query = $this->wpdb->prepare("SELECT id AS no_apps FROM {$this->wpdb->prefix}ea_appointments WHERE 
				ip=%s AND 
				status IN ('abandoned', 'pending') AND
				created >= now() - INTERVAL 1 DAY",
            $ip
        );
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $appIds = $this->wpdb->get_col($query);

        $maxNumber = (int) $this->options->get_option_value('max.appointments', 10);

        if (count($appIds) >= $maxNumber) {
            $result['status'] = false;
            $result['message'] = $maxNumber . __('Daily limit of booking request has been reached. Please contact us by email!', 'easy-appointments');
        }

        $result = apply_filters( 'easy_ea_can_make_reservation', $result, $data);

        return $result;
    }

    public function can_update_reservation($appointment, $data)
    {
        $result = array(
            'status'  => true,
            'message' => ''
        );

        $result = apply_filters( 'easy_ea_can_update_reservation', $result, $appointment, $data);

        return $result;
    }

    /**
     * Can make reservation for that User
     *
     * @param $data
     * @return bool Can make reservation by user
     */
    public function can_make_reservation_by_user($data)
    {
        $result = array(
            'status'  => true,
            'message' => ''
        );

        $maxNumber = (int) $this->options->get_option_value('max.appointments_by_user', 10);
        if ($maxNumber > 0) {
            $user = $data['user'];
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $query = $this->wpdb->prepare("SELECT id AS no_apps FROM {$this->wpdb->prefix}ea_appointments WHERE 
                    user=%s AND 
                    status IN ('abandoned', 'pending') AND
                    created >= now() - INTERVAL 1 DAY",
                $user
            );
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
            $appIds = $this->wpdb->get_col($query);
    
            $maxNumber = (int) $this->options->get_option_value('max.appointments_by_user', 10);
    
            if (count($appIds) >= $maxNumber) {
                $result['status'] = false;
                $result['message'] = $maxNumber." " . __('Daily limit of booking request has been reached. Please contact us by email!', 'easy-appointments');
            }
    
            $result = apply_filters( 'easy_ea_can_make_reservation', $result, $data);
        }

        return $result;
    }

    /**
     * Remove times that are reserved (already booked)
     *
     * @param  array &$slots Free slots
     * @param  int $location Location
     * @param  int $service Service
     * @param  int $worker Worker
     * @param  DateTime $day DateTime
     * @param int $service_duration Service duration in minutes
     * @param int $app_id
     */
    private function remove_reserved_slots(&$slots, $location, $service, $worker, $day, $service_duration, $app_id = -1, $block_before = 0, $block_after = 0)
    {
        if ($app_id == "") {
            $app_id = -1;
        }

        $query = $this->slots_logic->get_busy_slot_query($location, $service, $worker, $day, $app_id);
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared
        $appointments = $this->wpdb->get_results($query);

        // dailyLimit section
        $currentService = $this->get_service($service);
        $limit = $currentService->daily_limit ? (int) $currentService->daily_limit : 0;
        $serviceCount = 0;
        foreach ($appointments as $app) {
            if ($service === $app->service) {
                $serviceCount++;
            }
        }
        $limitReached = $limit > 0 && $limit <= $serviceCount;
        // dailyLimit section end

        // check all no working times
        foreach ($appointments as $app) {
            $effective_end_date = (empty($app->end_date) || $app->end_date < $app->date) ? $app->date : $app->end_date;
            $start = ($app->date == $day) ? $app->start : '00:00';
            $end = ($effective_end_date == $day) ? $app->end : '23:59';

            $lower_time = $this->parse_wall_time($start);
            $upper_time = $this->parse_wall_time($end);

            $serviceObj = $this->get_service($app->service);
            // add block before and after time
            if (!empty($serviceObj)) {
                $lower_time -= ($serviceObj->block_before * 60);
                $upper_time += ($serviceObj->block_after * 60);
            }

            // check slots
            foreach ($slots as $temp_time => $value) {
                // if we reached daily limit no point to go to calculation
                if ($limitReached) {
                    $slots[$temp_time] = 0;
                    continue;
                }

                $slot_time = $this->parse_wall_time($temp_time);
                $slot_time_end = $slot_time + ((int) $service_duration * 60);

                // before / after
                if (($slot_time_end + $block_after * 60) <= $lower_time || $upper_time <= ($slot_time - $block_before * 60)) { } else {
                    if ($this->slots_logic->is_exclusive_mode() && $this->slots_logic->is_provider_is_busy($app, $location, $service)) {
                        $slots[$temp_time] = 0;
                        continue;
                    }

                    // Cross time - remove one slot
                    $slots[$temp_time] = $value - 1;
                }
            }
        }
    }

    /**
     * Return service
     *
     * @param $service_id
     * @return array|null|object|void
     */
    public function get_service($service_id)
    {
        if (array_key_exists($service_id, $this->service_cache)) {
            return $this->service_cache[$service_id];
        }

        $model = $this->models->get_row('ea_services', $service_id);

        $this->service_cache[$service_id] = $model;

        return $model;
    }

    /**
     * Get all statuses
     *
     * @return array
     */
    public function getStatus()
    {
        return array(
            'pending'     => __('pending', 'easy-appointments'),
            'reservation' => __('reservation', 'easy-appointments'),
            'abandoned'   => __('abandoned', 'easy-appointments'),
            'canceled'    => __('cancelled', 'easy-appointments'),
            'confirmed'   => __('confirmed', 'easy-appointments'),
        );
    }

    /**
     * Translation for current statu
     */
    public function get_status_translation($status)
    {
        $statusCollection = $this->getStatus();

        if (array_key_exists($status, $statusCollection)) {
            return $statusCollection[$status];
        }

        return '';
    }

    /**
     * Return WordPress site timezone in a WordPress 5.0+ compatible way.
     *
     * @return DateTimeZone
     */
    private function get_site_timezone()
    {
        $timezone_string = get_option('timezone_string');
        if (!empty($timezone_string)) {
            return new DateTimeZone($timezone_string);
        }

        $offset   = (float) get_option('gmt_offset');
        $hours    = (int) $offset;
        $minutes  = $offset - $hours;
        $sign     = ($offset < 0) ? '-' : '+';
        $abs_hour = abs($hours);
        $abs_mins = (int) round(abs($minutes * 60));

        return new DateTimeZone(sprintf('%s%02d:%02d', $sign, $abs_hour, $abs_mins));
    }

    /**
     * Parse a wall-clock time-of-day string (HH:MM or HH:MM:SS) on a fixed UTC
     * reference date so slot math is immune to PHP default timezone or DST changes.
     *
     * @param string $time_str
     * @return int|false
     */
    public function parse_wall_time($time_str)
    {
        $clean = trim((string) $time_str);
        if ($clean === '') {
            return false;
        }
        return strtotime('2000-01-01 ' . $clean . ' UTC');
    }

    /**
     * Resolve a connection's upper working-hour boundary timestamp.
     *
     * The Connections UI clamps time inputs to 23:59:59 as the maximum end-of-day
     * value; treat 23:59:59 as midnight (24:00:00) so final slots ending at 00:00
     * remain bookable.
     *
     * @param string $time_to
     * @return int|false
     */
    public function get_connection_upper_time($time_to)
    {
        $upper_time = $this->parse_wall_time($time_to);
        if ($upper_time !== false && substr(trim((string) $time_to), 0, 8) === '23:59:59') {
            $upper_time += 1;
        }
        return $upper_time;
    }

    /**
     * Time format function
     *
     * @param array &$times Array of slots
     * @param int $service_duration
     * @return array         Result times array
     */
    public function format_time(&$times, $service_duration)
    {
        $result = array();

        $format = $this->options->get_option_value('time_format');

        foreach ($times as $time => $count) {
            $start_ts = $this->parse_wall_time($time);
            $end_ts   = $start_ts + ((int) $service_duration * 60);

            switch ($format) {
                case '00-24':
                    $result[] = array(
                        'count' => $count,
                        'value' => $time,
                        'show'  => $time,
                        'ends'  => gmdate('G:i', $end_ts)
                    );
                    break;
                case 'am-pm':
                    $result[] = array(
                        'count' => $count,
                        'value' => $time,
                        'show'  => gmdate('h:i a', $start_ts),
                        'ends'  => gmdate('h:i a', $end_ts)
                    );
                    break;
                default:
                    $result[] = $time;
                    break;
            }
        }

        return $result;
    }
}