<?php
/**
 * Easy Appointments - New Services UI
 *
 * Self-contained module that adds a brand new "Services (New UI)"
 * admin page on its own URL, without touching any of the existing/legacy
 * Services page code. All data reads/writes reuse the plugin's existing
 * AJAX endpoints (ea_services / ea_service / ea_delete_multiple_services)
 * so there is a single source of truth for service data - no duplicated
 * backend logic is introduced by this module.
 *
 * All assets for this module (CSS/JS) live in the shared /new-ui/assets/
 * folder so nothing here can collide with, or break, the existing bundle.
 * Follows the same pattern established by class-ea-workers-new-ui.php.
 *
 * @package EasyAppointments
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

/**
 * Class EA_Services_New_UI
 */
class EA_Services_New_UI
{
    /**
     * Top level parent menu slug (already registered by EAAdminPanel::add_menu_pages()).
     */
    const PARENT_SLUG = 'easy_app_top_level';

    /**
     * Slug / URL for the new services page.
     * Reachable at: wp-admin/admin.php?page=easy_app_services_new
     */
    const MENU_SLUG = 'easy_app_services_new';

    /**
     * Nonce action used to authorise the legacy REST-style AJAX endpoints
     * (ea_services / ea_service / ea_delete_multiple_services).
     * Matches the 'wp_rest' action already expected by EAAjax::validate_admin_nonce().
     */
    const REST_NONCE_ACTION = 'wp_rest';

    /**
     * Flag used by enqueue_assets() to know we are on our own page.
     *
     * @var bool
     */
    protected static $on_own_screen = false;

    /**
     * Register all hooks. Called once from main.php.
     */
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'register_menu'), 20);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
    }

    /**
     * Capability required to access this screen. Kept as its own helper so
     * every entry point (menu registration + page render) always agrees.
     *
     * @return string
     */
    protected static function capability()
    {
        return apply_filters(
            'easy-appointments-user-menu-capabilities',
            'manage_options',
            self::MENU_SLUG
        );
    }

    /**
     * Register the new admin submenu page under the existing
     * "Easy Appointments" top level menu.
     */
    public static function register_menu()
    {
        // Only show this module's menu item while the plugin is in
        // "new" UI mode; the classic equivalent shows instead when
        // the site owner switches back via EA_UI_Switcher.
        if (class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_old_ui()) {
            return;
        }

        $hook_suffix = add_submenu_page(
            self::PARENT_SLUG,
            esc_html__('Services', 'easy-appointments'),
            '2. ' . esc_html__('Services', 'easy-appointments'),
            self::capability(),
            self::MENU_SLUG,
            array(__CLASS__, 'render_page')
        );

        // Only load our assets on our own screen.
        add_action('load-' . $hook_suffix, array(__CLASS__, 'mark_current_screen'));
    }

    /**
     * Marks that the current admin screen is this module's own page.
     */
    public static function mark_current_screen()
    {
        self::$on_own_screen = true;
    }

    /**
     * Enqueue CSS/JS only on the new services screen.
     *
     * @param string $hook Current admin page hook suffix.
     */
    public static function enqueue_assets($hook)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only, no state change
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

        if (!self::$on_own_screen && $page !== self::MENU_SLUG) {
            return;
        }

        $base_dir = EA_PLUGIN_DIR . 'new-ui/assets/';
        $base_url = EA_PLUGIN_URL . 'new-ui/assets/';

        $css_file = $base_dir . 'css/manage.css';
        $js_file  = $base_dir . 'js/services.js';

        // Version by file modification time so every edit busts the
        // browser cache immediately during development.
        $css_ver = file_exists($css_file) ? filemtime($css_file) : EASY_APPOINTMENTS_VERSION;
        $js_ver  = file_exists($js_file) ? filemtime($js_file) : EASY_APPOINTMENTS_VERSION;

        wp_enqueue_style(
            'ea-new-manage-ui',
            $base_url . 'css/manage.css',
            array(),
            $css_ver
        );

        wp_enqueue_script(
            'ea-new-common-ui',
            $base_url . 'js/common.js',
            array('jquery'),
            $js_ver,
            true
        );

        wp_enqueue_script(
            'ea-new-services-ui',
            $base_url . 'js/services.js',
            array('jquery', 'jquery-ui-sortable', 'ea-new-common-ui'),
            $js_ver,
            true
        );

        wp_localize_script('ea-new-services-ui', 'eaNewServicesUI', self::get_localized_data());
    }

    /**
     * Build the payload passed to the front-end script: nonce + i18n strings.
     *
     * @return array
     */
    protected static function get_localized_data()
    {
        return array(
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'restNonce' => wp_create_nonce(self::REST_NONCE_ACTION),
            'i18n'      => array(
                'addNew'                => esc_html__('Add service', 'easy-appointments'),
                'editService'           => esc_html__('Edit service', 'easy-appointments'),
                'edit'                  => esc_html__('Edit', 'easy-appointments'),
                'delete'                => esc_html__('Delete', 'easy-appointments'),
                'save'                  => esc_html__('Save', 'easy-appointments'),
                'saving'                => esc_html__('Saving…', 'easy-appointments'),
                'cancel'                => esc_html__('Cancel', 'easy-appointments'),
                'loading'               => esc_html__('Loading services…', 'easy-appointments'),
                /* translators: %s: service name */
                'confirmDelete'                         => esc_html__('Are you sure you want to delete "%s"?', 'easy-appointments'),
                /* translators: 1: service name, 2: number of linked connections */
                'confirmDeleteWithConnSingle'           => esc_html__('Are you sure you want to delete "%1$s"? This service is linked to %2$d connection, which will also be deleted.', 'easy-appointments'),
                /* translators: 1: service name, 2: number of linked connections */
                'confirmDeleteWithConnPlural'           => esc_html__('Are you sure you want to delete "%1$s"? This service is linked to %2$d connections, which will also be deleted.', 'easy-appointments'),
                /* translators: %d: number of services */
                'confirmDeleteSelected'                 => esc_html__('Delete %d services?', 'easy-appointments'),
                /* translators: 1: number of services, 2: number of linked connections */
                'confirmDeleteSelectedWithConnSingle'   => esc_html__('Delete %1$d services? This will also delete %2$d linked connection.', 'easy-appointments'),
                /* translators: 1: number of services, 2: number of linked connections */
                'confirmDeleteSelectedWithConnPlural'   => esc_html__('Delete %1$d services? This will also delete %2$d linked connections.', 'easy-appointments'),
                /* translators: %d: number of linked connections */
                'linkedConnectionsTooltip'              => esc_html__('%d linked connection(s)', 'easy-appointments'),
                'deletedSuccess'        => esc_html__('Service(s) deleted successfully.', 'easy-appointments'),
                'savedSuccess'          => esc_html__('Service saved successfully.', 'easy-appointments'),
                'genericError'          => esc_html__('Something went wrong. Please try again.', 'easy-appointments'),
                'selectColor'           => esc_html__('Select Color', 'easy-appointments'),
                'minutes'               => esc_html__('minutes', 'easy-appointments'),
                /* translators: 1: first item number, 2: last item number, 3: total services count */
                'showingRange'          => esc_html__('Showing %1$d–%2$d of %3$d services', 'easy-appointments'),
                /* translators: %d: total services count */
                'showingSingle'         => esc_html__('Showing %d service', 'easy-appointments'),
                'reorderSuccess'        => esc_html__('Services reordered.', 'easy-appointments'),
                'reorderFailed'         => esc_html__('Failed to save service order. Please try again.', 'easy-appointments'),
                'reordering'            => esc_html__('Saving order…', 'easy-appointments'),
                'dragToReorder'         => esc_html__('Drag to reorder', 'easy-appointments'),
                'deleteService'         => esc_html__('Delete Service', 'easy-appointments'),
                'deleteServices'        => esc_html__('Delete Services', 'easy-appointments'),
                'duration'              => esc_html__('Duration', 'easy-appointments'),
                'slotStep'              => esc_html__('Slot Step', 'easy-appointments'),
                'blockBefore'           => esc_html__('Block Before', 'easy-appointments'),
                'blockAfter'            => esc_html__('Block After', 'easy-appointments'),
                'dailyLimit'            => esc_html__('Daily Limit', 'easy-appointments'),
                'price'                 => esc_html__('Price', 'easy-appointments'),
                'color'                 => esc_html__('Color', 'easy-appointments'),
                'description'           => esc_html__('Description', 'easy-appointments'),
                'status'                => esc_html__('Status', 'easy-appointments'),
                'enabled'               => esc_html__('Enabled', 'easy-appointments'),
                'disabled'              => esc_html__('Disabled', 'easy-appointments'),
                'clickToDisable'        => esc_html__('Click to disable for frontend booking', 'easy-appointments'),
                'clickToEnable'         => esc_html__('Click to enable for frontend booking', 'easy-appointments'),
                'statusUpdatedEnabled'  => esc_html__('Service enabled for frontend booking.', 'easy-appointments'),
                'statusUpdatedDisabled' => esc_html__('Service disabled for frontend booking.', 'easy-appointments'),
                'disableService'        => esc_html__('Disable Service', 'easy-appointments'),
                'enableService'         => esc_html__('Enable Service', 'easy-appointments'),
                'disable'               => esc_html__('Disable', 'easy-appointments'),
                'enable'                => esc_html__('Enable', 'easy-appointments'),
                /* translators: %s: service name */
                'confirmDisableService' => esc_html__('Are you sure you want to disable "%s"? Customers will not be able to select or book it on the frontend.', 'easy-appointments'),
                /* translators: %s: service name */
                'confirmEnableService'  => esc_html__('Are you sure you want to enable "%s"? Customers will be able to select and book it on the frontend.', 'easy-appointments'),
            ),
        );
    }

    /**
     * Render the services page markup.
     */
    public static function render_page()
    {
        if (!current_user_can(self::capability())) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'easy-appointments'));
        }

        require EA_PLUGIN_DIR . 'new-ui/templates/services-page.php';
    }
}

EA_Services_New_UI::init();