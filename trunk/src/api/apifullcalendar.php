<?php

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

class EasyEAApiFullCalendar
{
    /**
     * The namespace.
     *
     * @var string
     */
    protected $namespace;

    /**
     * Rest base for the current object.
     *
     * @var string
     */
    protected $rest_base;

    /**
     * @var EADBModels
     */
    protected $db_models;

    /**
     * @var EAOptions
     */
    private $options;

    /**
     * @var EAMail
     */
    private $mail;

    /**
     * Category_List_Rest constructor.
     * @param $db_models
     * @param $options
     */
    public function __construct($db_models, $options, $mail) {
        $this->namespace = 'easy-appointments/v1';
        $this->rest_base = 'appointments';
        $this->db_models = $db_models;
        $this->options = $options;
        $this->mail = $mail;
    }

    /**
     * Register the routes for the objects of the controller.
     */
    public function register_routes() {
        register_rest_route( $this->namespace, '/' . $this->rest_base, array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_items' ),
                'permission_callback' => array( $this, 'get_items_permissions_check' ),
                'args'                => $this->arguments_definition(),
            )
        ));

        register_rest_route( $this->namespace, '/appointment/(?P<id>\d+)', array(
            array(
                'methods'             => WP_REST_Server::READABLE,
                'callback'            => array( $this, 'get_item' ),
                'permission_callback' => array( $this, 'get_items_permissions_check' ),
                'args'                => $this->get_item_arguments_definition(),
            )
        ));
    }

    public static function get_url()
    {
        return rest_url('easy-appointments/v1/appointments');
    }

    /**
     * Check whether the current logged-in user belongs to any role granted
     * FullCalendar data visibility in plugin settings.
     *
     * @return bool
     */
    protected function current_user_has_fullcalendar_role_access() {
        if ( ! is_user_logged_in() ) {
            return false;
        }

        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }

        $raw_roles = $this->options->get_option_value( 'fullcalendar.visible_roles', '[]' );
        $allowed_roles = is_array( $raw_roles ) ? $raw_roles : json_decode( (string) $raw_roles, true );

        if ( ! is_array( $allowed_roles ) || empty( $allowed_roles ) ) {
            return false;
        }

        $user = wp_get_current_user();
        if ( ! $user || empty( $user->roles ) ) {
            return false;
        }

        return ! empty( array_intersect( (array) $user->roles, $allowed_roles ) );
    }

    /**
     * Check permissions for the read.
     *
     * @param WP_REST_Request $request get data from request.
     *
     * @return bool|WP_Error
     */
    public function get_items_permissions_check( $request ) {
        $have_access = apply_filters( 'easy_ea_calendar_public_access', false);

        // Administrators can always access all appointments.
        if ( current_user_can( 'manage_options' ) ) {
            return true;
        }

        // Users whose role is explicitly selected in FullCalendar visibility settings
        // can access FullCalendar appointments along with Administrators.
        if ( $this->current_user_has_fullcalendar_role_access() ) {
            return true;
        }

        // Public access is granted via the filter (e.g. when the public shortcode
        // is rendered on the front-end). In this context the caller is not
        // authenticated or does not hold a privileged role, so the ownership filter
        // inside get_items() will still restrict results to the current user's own
        // appointments when a user is logged in.
        if ( $have_access ) {
            return true;
        }

        // Any other authenticated user must have at least edit_posts to reach this
        // endpoint. Their results will be restricted to their own appointments
        // inside get_items() unless the admin has explicitly opted them in to a
        // broader view via the fullcalendar.my_booking_full_calendar setting.
        if ( is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
            return true;
        }

        return new WP_Error(
            'rest_forbidden',
            esc_html__( 'You cannot view the category resource.', 'easy-appointments' ),
            array( 'status' => $this->authorization_status_code() )
        );
    }

    /**
     * Check permissions for the update
     *
     * @param WP_REST_Request $request get data from request.
     *
     * @return bool|WP_Error
     */
    public function update_item_permissions_check( $request ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'rest_forbidden', esc_html__( 'You cannot update the category resource.', 'easy-appointments' ), array( 'status' => $this->authorization_status_code() ) );
        }
        return true;
    }

    /**
     * Grabs all the category list.
     *
     * @param WP_REST_Request $request get data from request.
     *
     * @return mixed|WP_REST_Response
     */
    public function get_items( $request ) {
        $title_key = $request->get_param('title_field');
        $service_color = $request->get_param('color') === 'true';

        $params = array(
            'hide_cancelled' => $request->get_param('hide_cancelled'),
            'from'           => $request->get_param('start'),
            'to'             => $request->get_param('end'),
            'location'       => $request->get_param('location'),
            'worker'         => $request->get_param('worker'),
            'service'        => $request->get_param('service'),
        );

        if ($params['location'] === null) {
            unset($params['location']);
        }

        if ( is_array($params) && array_key_exists("worker", $params) && $params['worker'] === null) {
            unset($params['worker']);
        }

        if ($params['service'] === null) {
            unset($params['service']);
        }

        /**
         * Process current logged user and show only his/her events
         */
        if ( is_array($params) && array_key_exists("worker", $params) && $params['worker'] === 'logged') {
            $params['worker'] = '0';

            $current_user = wp_get_current_user();
            $current_id = $this->db_models->get_worker_id_by_email($current_user->user_email);

            if ($current_id !== null) {
                $params['worker'] = (int)$current_id;
            }

            if ($current_user->has_cap('manage_options')) {
                unset($params['worker']);
            }
        }

        $res = $this->db_models->get_all_appointments($params);


        if ($params['hide_cancelled'] == '1') {
            $res = array_filter($res, function ($element) {
                return $element->status !== 'canceled';
            });
        }

        $fields = $this->db_models->get_all_rows('ea_meta_fields', array(), array('position' => 'ASC'));
        $services = $this->db_models->get_all_rows('ea_services', array(), array('id' => 'ASC'));
        $locations = $this->db_models->get_all_rows('ea_locations', array(), array('id' => 'ASC'));
        $workers   = $this->db_models->get_all_rows('ea_staff', array(), array('id' => 'ASC'));
        

        $service_map = [];
        foreach ($services as $s) {
            $service_map[$s->id] = $s->name;
        }

        $location_map = [];
        foreach ($locations as $l) {
            $location_map[$l->id] = $l->name;
        }

        $worker_map = [];
        foreach ($workers as $w) {
            $worker_map[$w->id] = $w->name;
        }

        // Security: non-admin users must only see their own appointments.
        //
        // Admins (manage_options) always see all appointments.
        //
        // For every other authenticated caller (e.g. Contributors with edit_posts)
        // the ownership filter is applied by default UNLESS the admin has explicitly
        // opted into granting them a broader view via the
        // fullcalendar.my_booking_full_calendar setting.
        //
        // When the endpoint is accessed via public access (easy_ea_calendar_public_access
        // filter), unauthenticated visitors see all appointments (shortcode use-case);
        // logged-in non-admin visitors in the same public context are also restricted
        // to their own appointments for privacy.
        if ( ! current_user_can( 'manage_options' ) ) {
            $show_all = apply_filters( 'easy_ea_calendar_public_access', false )
                        && ! is_user_logged_in();

            // Explicitly opt-in setting: admin can grant non-admin authenticated
            // users a full calendar view (e.g. for a staff admin panel).
            $opted_in_full_view = ! empty(
                $this->options->get_option_value( 'fullcalendar.my_booking_full_calendar' )
            ) && current_user_can( 'edit_posts' );

            $role_has_full_view = $this->current_user_has_fullcalendar_role_access();

            if ( ! $show_all && ! $opted_in_full_view && ! $role_has_full_view ) {
                $current_user_id = get_current_user_id();

                $res = array_values( array_filter( $res, function ( $element ) use ( $current_user_id ) {
                    return (int) $element->user === (int) $current_user_id;
                } ) );
            }
        }


        $res = array_map(function($element) use ($fields, $title_key, $services, $service_color, $service_map, $location_map, $worker_map) {
                $result = array(
                    'start'  => $element->date . 'T' . $element->start,
                    'end'    => $element->end_date . 'T' . $element->end,
                    'status' => $element->status,
                    'id'     => $element->id,
                    'user'   => $element->user,
                    'hash'   => $this->calculate_hash($element->id),
                );
    
                if ($service_color) {
                    foreach ($services as $service) {
                        if ($service->id !== $element->service) {
                            continue;
                        }
    
                        $result['color'] = $service->service_color;
                        break;
                    }
                }
    
                // $result['title'] = $element->{$title_key};
                            $title_fields_option = $this->options->get_option_value(
                'fullcalendar.event.title_fields',
                'name'
            );

            $title_fields = explode(',', $title_fields_option);

            $title_parts = [];

            foreach ($title_fields as $field) {
                switch ($field) {
                    case 'name':
                        if (!empty($element->name)) {
                            $title_parts[] = $element->name;
                        }
                    break;

                    case 'location_name':
                        if (isset($location_map[$element->location])) {
                            $title_parts[] = $location_map[$element->location];
                        }
                    break;

                    case 'service_name':
                        if (isset($service_map[$element->service])) {
                            $title_parts[] = $service_map[$element->service];
                        }
                    break;

                    case 'worker_name':
                        if (isset($worker_map[$element->worker])) {
                            $title_parts[] = $worker_map[$element->worker];
                        }
                    break;
                    case 'calendar_price':
                        if (!empty($element->price)) {
                            $currency = $this->options->get_option_value('trans.currency');
                            $title_parts[] =  $element->price . ' ' . $currency;
                        }
                    break;
                }
            }

            if (empty($title_parts)) {
                $title_parts[] = $element->name;
            }

            $result['title'] = implode(", ", $title_parts);

            return $result;
        }, $res);

        // Return all of our comment response data.
        return rest_ensure_response( $res );
    }

    private function calculate_hash($id) {
        return md5($id . wp_salt());
    }

    /**
     * Sets up the proper HTTP status code for authorization.
     *
     * @return int
     */
    public function authorization_status_code() {
        $status = 401;
        if ( is_user_logged_in() ) {
            $status = 403;
        }
        return $status;
    }


    /**
     * We can use this function to contain our arguments for the example product endpoint.
     */
    public function arguments_definition() {
        $args = array();

        $args['_wpnonce'] = array(
            'description' => esc_html__( 'Nonce', 'easy-appointments' ),
            'type'        => 'string',
            'required'    => true,
        );

        $args['color'] = array(
            'description' => esc_html__( 'To show service with own color', 'easy-appointments' ),
            'type'        => 'string',
        );

        $args['location'] = array(
            'description'       => esc_html__( 'Location id that will be used for getting free / taken slots', 'easy-appointments' ),
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
        );

        $args['service'] = array(
            'description'       => esc_html__( 'Service id that will be used for getting free / taken slots', 'easy-appointments' ),
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
        );

        $args['hide_cancelled'] = array(
            'description'       => esc_html__( 'Should remove cancelled events in calendar view.', 'easy-appointments' ),
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
        );

        $args['worker'] = array(
            'description'       => esc_html__( 'Worker id that will be used for getting free / taken slots', 'easy-appointments' ),
            'type'              => 'string',
            'validate_callback' => function($param, $request, $key) {
                if ($param === 'logged') {
                    return true;
                }

                return is_numeric($param);
            }
        );

        $args['title_field'] = array(
            'description'       => esc_html__( 'Field that will be used as title', 'easy-appointments' ),
            'type'              => 'string',
            'required'          => true,
        );

        $args['start'] = array(
            'description'       => esc_html__( 'Start filter from', 'easy-appointments' ),
            'type'              => 'string',
            'required'          => true,
            'validate_callback' => function($param, $request, $key) {
                // 2000-01-01
                if (strlen($param) !== 10) {
                    return false;
                }

                return (DateTime::createFromFormat('Y-m-d', $param) !== false);
            }
        );

        $args['end'] = array(
            'description'       => esc_html__( 'End filter from', 'easy-appointments' ),
            'type'              => 'string',
            'required'          => true,
            'validate_callback' => function($param, $request, $key) {
                // 2000-01-01
                if (strlen($param) !== 10) {
                    return false;
                }

                if (DateTime::createFromFormat('Y-m-d', $param) === false) {
                    return false;
                }

                $ts1 = strtotime($request->get_param('start'));
                $ts2 = strtotime($request->get_param('end'));

                $diff = floor(($ts2-$ts1)/3600/24);

                if ($diff >= 40) {
                    return false;
                }

                return true;
            }
        );

        return $args;
    }

    /**
     * @param WP_REST_Request $request get data from request.
     */
    public function get_item($request) {
        header('Content-Type: text/html');

        $id         = $request->get_param('id');
        $edit       = $request->get_param('edit');
        $eventpopup = $request->get_param('eventpopup');
        $hash       = $request->get_param('hash');
        $app        = $this->db_models->get_appintment_by_id($id);

        // Load template string from options
        $tplStr = $this->options->get_option_value('fullcalendar.event.template', '');

        $link_target_opt = $this->options->get_option_value('fullcalendar.event.link_target', 'new_tab');
        $is_same_tab     = ($link_target_opt === 'same_tab');
        $target          = $is_same_tab ? '_self' : '_blank';
        $extra_args      = array();

        if ($is_same_tab) {
            $raw_return_url = $request->get_param('return_url');
            if (empty($raw_return_url)) {
                $raw_return_url = wp_get_referer();
            }
            if (!empty($raw_return_url)) {
                $validated_return = wp_validate_redirect(esc_url_raw((string) $raw_return_url), '');
                if (!empty($validated_return)) {
                    $extra_args['_ea-return'] = $validated_return;
                }
            }
        }

        $data = [
            'id'           => $id,
            'hash'         => $hash,
            'event'        => $app,
            'user'         => wp_get_current_user(),
            'is_admin'     => is_admin(),
            'is_logged_in' => is_user_logged_in(),
            'language'     => get_locale(),
            'link_cancel'  => $this->mail->generate_link_element($app, 'cancel', __('Cancel appointment', 'easy-appointments'), $target, $extra_args),
            'link_confirm' => $this->mail->generate_link_element($app, 'confirm', __('Confirm appointment', 'easy-appointments'), $target, $extra_args),
        ];

        $template = new Leuffen\TextTemplate\TextTemplate($tplStr);

        try {
            $display = 'block';

            if ($edit && $eventpopup && (get_current_user_id() === (int) $app['user'] || current_user_can('manage_options'))) {
                echo '<button style="float:right;" type="button" class="button ea-edit-appointment-icon">
                        <span class="dashicons dashicons-edit" style="cursor:pointer;"></span>
                    </button>';
            }

            if ($eventpopup) {
                $display = "none";
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo '<div id="ea_event_popup">' . $template->apply($data) . '</div>';
            }

            ob_start();

            if (get_current_user_id() === (int) $app['user'] || current_user_can('manage_options')) {
                $meta_fields = $this->db_models->get_all_rows('ea_meta_fields', array(), array('id' => 'ASC'));
                ?>
                <div class="ea-edit-appointment-wrapper" style="max-width:600px; margin:auto; display:<?php echo esc_attr($display); ?>;">
                    <h3><?php esc_html_e('Personal Information', 'easy-appointments'); ?></h3>
                    <form id="ea-appointment-edit-form" method="post">
                        <?php wp_nonce_field('ea_edit_appointment_action', 'ea_edit_appointment_nonce'); ?>
                        <?php foreach ($meta_fields as $field): ?>
                            <?php
                                $slug        = esc_attr($field->slug);
                                $label       = esc_html($field->label);
                                $placeholder = esc_attr($field->mixed);
                                $required    = ($field->required == "1") ? 'required' : '';
                                $value       = isset($app[$field->slug]) ? esc_attr($app[$field->slug]) : '';
                            ?>
                            <div class="form-group">
                                <label for="<?php echo esc_attr($slug); ?>"><strong><?php echo esc_attr($label); ?></strong><?php echo $required ? ' *' : ''; ?></label>
                                <div>
                                    <?php if ($field->type === 'INPUT'): ?>
                                        <input class="form-control custom-field" id="<?php echo esc_attr($slug); ?>" name="<?php echo esc_attr($slug); ?>"
                                            type="<?php echo $field->validation === 'email' ? 'email' : 'text'; ?>"
                                            value="<?php echo esc_attr($value); ?>" placeholder="<?php echo esc_attr($placeholder); ?>" maxlength="499" <?php echo esc_attr($required); ?> />
                                    <?php elseif ($field->type === 'TEXTAREA'): ?>
                                        <textarea class="form-control custom-field" id="<?php echo esc_attr($slug); ?>" name="<?php echo esc_attr($slug); ?>" rows="3"
                                            maxlength="499" placeholder="<?php echo esc_attr($placeholder); ?>" <?php echo esc_attr($required); ?>><?php echo esc_html($value); ?></textarea>
                                    <?php elseif ($field->type === 'SELECT'): ?>
                                        <select class="form-control custom-field" id="<?php echo esc_attr($slug); ?>" name="<?php echo esc_attr($slug); ?>" <?php echo esc_attr($required); ?>>
                                            <?php foreach (explode(',', $field->mixed) as $option): ?>
                                                <?php $option = trim($option); ?>
                                                <option value="<?php echo esc_attr($option); ?>" <?php selected($value, $option); ?>>
                                                    <?php echo esc_html($option); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>


                        <h3><?php esc_html_e('Appointment Summary', 'easy-appointments'); ?></h3>
                        <p><strong><?php esc_html_e('Location:', 'easy-appointments'); ?></strong> <?php echo esc_html($app['location_name']); ?></p>
                        <p><strong><?php esc_html_e('Service:', 'easy-appointments'); ?></strong> <?php echo esc_html($app['service_name'] . ' ' . $app['service_price'] . '€'); ?></p>
                        <p><strong><?php esc_html_e('Worker:', 'easy-appointments'); ?></strong> <?php echo esc_html($app['worker_name']); ?></p>
                        <p><strong><?php esc_html_e('Price:', 'easy-appointments'); ?></strong> <?php echo esc_html($app['price'] . '€'); ?></p>
                        <?php
                        $wp_date_format = get_option('date_format', 'd/m/Y');
                        $wp_time_format = get_option('time_format', 'H:i');
                        $dt_format      = trim(($wp_date_format ? $wp_date_format : 'd/m/Y') . ' ' . ($wp_time_format ? $wp_time_format : 'H:i'));
                        ?>
                        <p><strong><?php esc_html_e('Date and Time:', 'easy-appointments'); ?></strong> <?php echo esc_html(date_i18n($dt_format, strtotime($app['date'] . ' ' . $app['start']))); ?></p>

                        <input type="hidden" name="appointment_id" value="<?php echo (int) $app['id']; ?>" />

                        <div style="margin-top: 20px;">
                            <button type="submit" class="button button-primary" style="background: #0073aa; border: 1px solid #006799; color: #fff; text-decoration: none; text-shadow: none; font-size: 14px; padding: 8px 16px; border-radius: 3px; cursor: pointer;">
                                <?php esc_html_e('Submit', 'easy-appointments'); ?>
                            </button>
                            <?php if (!empty($this->options->get_option_value('fullcalendar.event.show'))) { ?>
                            <button type="button" style=" border: 1px solid rgb(98, 99, 100); text-decoration: none; text-shadow: none; font-size: 14px; padding: 8px 16px; border-radius: 3px; cursor: pointer;" class="button ea-cancel-edit"><?php esc_html_e('Cancel', 'easy-appointments'); ?></button>
                            <?php } ?>
                        </div>
                    </form>
                </div>
                <?php
            }
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo ob_get_clean();
        } catch (\Leuffen\TextTemplate\TemplateParsingException $e) {
            echo '';
        }

        exit;
    }

    /**
     * @return array
     */
    public function get_item_arguments_definition() {
        $args = array();

        $args['id'] = array(
            'description' => esc_html__( 'Appointments id', 'easy-appointments' ),
            'type'        => 'integer',
            'required'    => true,
        );

        $args['hash'] = array(
            'description' => esc_html__( 'Appointments hash', 'easy-appointments' ),
            'type'        => 'string',
            'required'    => true,
            'validate_callback' => function($param, $request, $key) {
                return $param === $this->calculate_hash($request->get_param('id'));
            },
        );

        $args['return_url'] = array(
            'description'       => esc_html__( 'Calendar page URL to return to after action', 'easy-appointments' ),
            'type'              => 'string',
            'sanitize_callback' => 'esc_url_raw',
        );

        return $args;
    }
}
