<?php
defined( 'ABSPATH' ) || exit;
// phpcs:disable Generic.PHP.DisallowAlternativePHPTags.MaybeASPOpenTagFound, Generic.PHP.DisallowAlternativePHPTags
?>
<script type="text/template" id="ea-settings-main">
    <?php
    get_current_screen()->render_screen_meta();

    ?>
    <div class="wrap">
        <?php
        if (class_exists('EA_Black_Friday')) {
            EA_Black_Friday::render_banner();
        }
        ?>
        <div id="tab-content"></div>
    </div>
</script>

<!--Customize -->
<script type="text/template" id="ea-tpl-custumize">
    <div class="wp-filter">
        <div class="custom-tab-view">
            <!-- TAB SECTION -->
            <div class="tab-selection">
                <div class="tabs-list">
                    <a data-tab="tab-connections" class="selected" href="#">
                        <span class="icon icon-general"></span><span class="text-label"><?php esc_html_e('General', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-mail" href="#">
                        <span class="icon icon-mail"></span><span class="text-label"><?php esc_html_e('Mail Notifications', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-full-calendar" href="#">
                      <span class="icon icon-fullcalendar"></span><span class="text-label"><?php esc_html_e('FullCalendar Shortcode', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-user-access" href="#">
                        <span class="icon icon-workers"></span><span class="text-label"><?php esc_html_e('User access', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-labels" href="#">
                        <span class="icon icon-label"></span><span class="text-label"><?php esc_html_e('Labels', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-date-time" href="#">
                        <span class="icon icon-datetime"></span><span class="text-label"><?php esc_html_e('Date & Time', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-fields" href="#">
                        <span class="icon icon-fields"></span><span class="text-label"><?php esc_html_e('Custom Form Fields', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-captcha" href="#">
                        <span class="icon icon-recaptcha"></span><span class="text-label"><?php esc_html_e('Google reCAPTCHA v2', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-captcha-3" href="#">
                        <span class="icon icon-recaptcha"></span><span class="text-label"><?php esc_html_e('Google reCAPTCHA v3', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-form" href="#">
                        <span class="icon icon-redirect"></span><span class="text-label"><?php esc_html_e('Form Style & Redirect', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-gdpr" href="#">
                        <span class="icon icon-gdpr"></span><span class="text-label"><?php esc_html_e('GDPR', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-money" href="#">
                        <span class="icon icon-money"></span><span class="text-label"><?php esc_html_e('Money Format', 'easy-appointments'); ?></span>
                    </a>
                    <a data-tab="tab-webhooks" href="#">
                        <span class="icon icon-mail"></span>
                        <span class="text-label">
                            <?php esc_html_e('Webhooks', 'easy-appointments'); ?>
                        </span>
                    </a>
                </div>
                <div class="button-wrap">
                    <button class="button button-primary btn-save-settings"><?php esc_html_e('Save', 'easy-appointments'); ?></button>
                </div>
            </div>

            <div id="tab-connections" class="form-section">
                <span class="separator vertical"></span>
                <div class="form-container" id="customize-general">
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Busy slots are calculated by same', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('IMPORTANT! This is used to calculate busy slots based on settings that are set here.', 'easy-appointments'); ?>"></span>
                        </div>
                        <select id="multiple-work" class="field" data-key="multiple.work" name="multiple.work">
                            <option value="0" data-tip="<?php esc_html_e('Use case example: Employee can only provide single service at the time.', 'easy-appointments'); ?>"><?php esc_html_e('Worker', 'easy-appointments'); ?></option>
                            <option value="4" data-tip="<?php esc_html_e('Use case example: Employee can only provide single service at the time and other services and locations are blocked during service one is provided.', 'easy-appointments'); ?>"><?php esc_html_e('Exclusive by Worker', 'easy-appointments'); ?></option>
                            <option value="2" data-tip="<?php esc_html_e('Use case example: Multiple employees share same location as resource.', 'easy-appointments'); ?>"><?php esc_html_e('Location', 'easy-appointments'); ?></option>
                            <option value="3" data-tip="<?php esc_html_e('Use case example: Service as a shared resource between employees.', 'easy-appointments'); ?>"><?php esc_html_e('Service', 'easy-appointments'); ?></option>
                            <option value="1" data-tip="<?php esc_html_e('Use case example: Worker can provide different service at different locations at the same time.', 'easy-appointments'); ?>"><?php esc_html_e('Worker, Location and Service', 'easy-appointments'); ?></option>
                        </select>
                        <small id="multiple-work-tip"></small>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="compatibility-mode"><?php esc_html_e('Compatibility mode', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('If you can\'t EDIT or DELETE conecntion or any other settings, you should mark this option. NOTE: After saving this options you must refresh page!', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <!-- phpcs:ignore Generic.PHP.DisallowAlternativePHPTags -->
                            <input class="field" id="compatibility-mode" data-key="compatibility.mode" name="compatibility.mode" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'compatibility.mode'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="is-multiple-booking-allowed"><?php esc_html_e('Allow Multi Slot Selection', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('If you want allow multiple slot to select for booking, you should mark this option. NOTE: After saving this options you must refresh page!', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="is-multiple-booking-allowed" data-key="is_multiple_booking_allowed"
                                   name="is_multiple_booking_allowed" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'is_multiple_booking_allowed'}) && _.findWhere(settings, {ea_key:'is_multiple_booking_allowed'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="services-allow-multiple"><?php esc_html_e('Allow Multiple Services', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_attr_e('Allow customers to select and book multiple services consecutively in a single booking. Separate appointments will be created for each selected service.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="services-allow-multiple" data-key="services.allow_multiple"
                                   name="services.allow_multiple" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'services.allow_multiple'}) && _.findWhere(settings, {ea_key:'services.allow_multiple'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="feedback-enabled"><?php esc_html_e('Customer Feedback After Booking', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_attr_e('When enabled, customers will be asked once per user for a rating and feedback immediately after completing a booking.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="feedback-enabled" data-key="feedback.enabled"
                                   name="feedback.enabled" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'feedback.enabled'}) && _.findWhere(settings, {ea_key:'feedback.enabled'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="services-order-by-sequence"><?php esc_html_e('Order services by sequence', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_attr_e('When enabled, services in the frontend booking form will be displayed ordered by their custom sequence.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="services-order-by-sequence" data-key="services.order_by_sequence"
                                   name="services.order_by_sequence" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'services.order_by_sequence'}) && _.findWhere(settings, {ea_key:'services.order_by_sequence'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="daily-schedule-enabled"><?php esc_html_e('Enable Daily Schedule', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_attr_e('Enable the admin Daily Schedule view with free slots and booking status color coding. Refresh the page after saving to update the admin menu.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="daily-schedule-enabled" data-key="daily_schedule.enabled"
                                   name="daily_schedule.enabled" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'daily_schedule.enabled'}) && _.findWhere(settings, {ea_key:'daily_schedule.enabled'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Max number of appointments', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Number of appointments that one visitor can make reservation before limit alert is shown. Appointments are counted during one day.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="max.appointments" name="max.appointments"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'max.appointments'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Max number of appointments for logged in user', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Number of appointments that one visitor can make reservation before limit alert is shown. Appointments are counted during one day.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="max.appointments_by_user" name="max.appointments_by_users"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'max.appointments_by_user'}).ea_value %>">
                               <small><?php esc_html_e('Keep 0 for no restriction', 'easy-appointments'); ?></small>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="pre-reservation"><?php esc_html_e('Auto reservation', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Make reservation at moment user select date and time!', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="pre-reservation" data-key="pre.reservation" name="pre.reservation"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'pre.reservation'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="nonce-off"><?php esc_html_e('Turn nonce off', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('if you have issues with validation code that is expired in form you can turn off nonce but you are doing that on your own risk.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="nonce-off" data-key="nonce.off" name="nonce.off"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'nonce.off'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Default status', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default status of Appointment made by visitor.', 'easy-appointments'); ?>"></span>
                        </div>
                        <select id="ea-select-status" class="field" name="ea-select-status" data-key="default.status">
                            <option value="pending"
                            <% if (_.findWhere(settings, {ea_key:'default.status'}).ea_value ==
                            "pending") {
                            %>selected="selected"<% } %>><%- eaData.Status.pending %></option>
                            <option value="confirmed"
                            <% if (_.findWhere(settings, {ea_key:'default.status'}).ea_value ==
                            "confirmed") {
                            %>selected="selected"<% } %>><%- eaData.Status.confirmed %></option>
                            <option value="reservation"
                            <% if (_.findWhere(settings, {ea_key:'default.status'}).ea_value ==
                            "reservation") {
                            %>selected="selected"<% } %>><%- eaData.Status.reservation %></option>
                        </select>
                        <div id="ea-select-status-notification" style="display: none"><?php esc_html_e('Reservation status is short term, if you don\'t change it within 5 minutes it will be set to cancelled', 'easy-appointments'); ?></div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="shortcode-compress"><?php esc_html_e('Compress shortcode output (removes new lines from templates).', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('WordPress can add auto paragraph html element for each line break. This option prevents WP from doing that on EA shortcode.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="shortcode-compress" data-key="shortcode.compress"
                                   name="shortcode.compress" type="checkbox" <% if
                            (_.findWhere(settings, {ea_key:'shortcode.compress'}).ea_value == "1") {
                            %>checked<% } %>>
                        </div>
                    </div>

                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="show-customer-search-front"><?php esc_html_e('Customer Search', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('This will allow to search customer in front from dropdown', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="show-customer-search-front" type="checkbox" name="show.customer_search_front"
                                   data-key="show.customer_search_front"<% if (typeof _.findWhere(settings,
                            {ea_key:'show.customer_search_front'}) !== 'undefined' && _.findWhere(settings,
                            {ea_key:'show.customer_search_front'}).ea_value == '1') { %>checked<% } %> />
                        </div>
                    </div>

                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="customer_search_roles">
                                <?php esc_html_e('Customer Search Roles', 'easy-appointments'); ?>
                            </label>
                            <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Show customer search only for selected user roles', 'easy-appointments'); ?>">
                            </span>
                        </div>
                        <?php
                        global $wp_roles;
                        $easy_ea_roles = $wp_roles->roles;
                        ?>

                        <div class="form-item">
                            <select multiple
                                    class="field"
                                    style="height: auto;"
                                    name="customer_search_roles[]"
                                    data-key="customer_search_roles">

                                <?php foreach ($easy_ea_roles as $easy_ea_role_key => $role) : ?>
                                    <option value="<?php echo esc_attr($easy_ea_role_key); ?>"
                                    <%
                                        var roleSetting = _.findWhere(settings, { ea_key: 'customer_search_roles' });
                                        var selectedRoles = [];

                                        if (roleSetting && roleSetting.ea_value) {
                                            try {
                                                selectedRoles = JSON.parse(roleSetting.ea_value);
                                            } catch (e) {
                                                selectedRoles = [];
                                            }
                                        }

                                        if (_.contains(selectedRoles, '<?php echo esc_js($easy_ea_role_key); ?>')) {
                                    %> selected <% } %>>
                                        <?php echo esc_html($role['name']); ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>
                    </div>

                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="customer-search-password-only">
                                <?php esc_html_e('Password Protected Only', 'easy-appointments'); ?>
                            </label>
                            <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Display customer search only on password-protected pages', 'easy-appointments'); ?>">
                            </span>
                        </div>

                        <div class="field-wrap">
                            <input type="checkbox"
                                class="field"
                                id="customer-search-password-only"
                                name="customer_search_password_only"
                                data-key="customer_search_password_only"
                                <% if (
                                        typeof _.findWhere(settings,{ea_key:'customer_search_password_only'}) !== 'undefined'
                                        && _.findWhere(settings,{ea_key:'customer_search_password_only'}).ea_value == '1'
                                ) { %> checked <% } %> />
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="delete-data-on-uninstall">
                                <?php esc_html_e('Remove Data on Uninstall?', 'easy-appointments'); ?>
                            </label>
                            <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Check this box if you would like to completely remove all of its data when the plugin is deleted.', 'easy-appointments'); ?>">
                            </span>
                        </div>

                        <div class="field-wrap">
                            <input type="checkbox"
                                class="field"
                                id="delete-data-on-uninstall"
                                name="delete_data_on_uninstall"
                                data-key="delete_data_on_uninstall"
                                <% if (
                                        typeof _.findWhere(settings,{ea_key:'delete_data_on_uninstall'}) !== 'undefined'
                                        && _.findWhere(settings,{ea_key:'delete_data_on_uninstall'}).ea_value == '1'
                                ) { %> checked <% } %> />
                        </div>
                    </div>

                    
                    <div class="form-item"> <div class="label-with-tooltip"> <label> <?php esc_html_e('Export Plugin Data', 'easy-appointments'); ?> </label> <span class="tooltip tooltip-right" data-tooltip="<?php esc_html_e('Export or import all Easy Appointments data including services, staff, appointments, customers and settings.', 'easy-appointments'); ?>"> </span> </div> <div class="field-wrap"> <!-- EXPORT --> <button type="button" class="button button-secondary" id="ea-full-export" style="line-height: 2; min-height:30px;"> <?php esc_html_e('Export All Data', 'easy-appointments'); ?> </button> </div> </div> <div class="form-item"> <div class="label-with-tooltip"> <label> <?php esc_html_e('Import Plugin Data', 'easy-appointments'); ?> </label> <span class="tooltip tooltip-right" data-tooltip="<?php esc_html_e('⚠ Import will overwrite ALL existing Easy Appointments data.', 'easy-appointments'); ?>"> </span> </div> <div class="field-wrap"> <!-- IMPORT --> <input type="file" id="ea-full-import-file" accept=".json" /> <button type="button" class="button button-primary" id="ea-full-import" style="line-height: 2; min-height:30px;"> <?php esc_html_e('Import Data', 'easy-appointments'); ?> </button> <span id="ea-full-import-spinner" class="spinner" style="display:none; margin-left: 10px; vertical-align: middle;"></span> </div> </div>
                    <hr />
                    
                    
                    
                    
                </div>
                
            </div>
            

            <div id="tab-user-access" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item" style="background-color: #ccc">
                        <blockquote><?php esc_html_e('Note: Please use those options carefully because this will allow you to change which capability is needed to access EasyAppointments admin pages. Leave empty to use only default settings', 'easy-appointments'); ?></blockquote>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.appointments"><?php esc_html_e('Appointments Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.appointments"
                            name="user.access.appointments" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'user.access.appointments'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.locations"><?php esc_html_e('Locations Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.locations"
                            name="user.access.locations" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'user.access.locations'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.services"><?php esc_html_e('Services Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.services"
                           name="user.access.services" type="text"
                           value="<%- _.findWhere(settings, {ea_key:'user.access.services'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.workers"><?php esc_html_e('Workers Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.workers"
                           name="user.access.workers" type="text"
                           value="<%- _.findWhere(settings, {ea_key:'user.access.workers'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.connections"><?php esc_html_e('Connections Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.connections"
                               name="user.access.connections" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'user.access.connections'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.reports"><?php esc_html_e('Reports Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.reports"
                               name="user.access.reports" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'user.access.reports'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="user.access.vacation"><?php esc_html_e('Vacation Page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Default capability: manage_options.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="user.access.vacation"
                               name="user.access.vacation" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'user.access.vacation'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="form-wrap">
                            <?php esc_html_e('Current logged in user have:', 'easy-appointments'); ?> <small>x<?php
                                                                                                                $easy_ea_data = get_userdata(get_current_user_id());
                                                                                                                if (is_object($easy_ea_data)) {
                                                                                                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                                                                                    echo implode(', ', array_keys($easy_ea_data->allcaps));
                                                                                                                }
                                                                                                                ?></small>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-mail" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Notifications', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('You can use this tags inside email content. Just place for example #id# inside mail template and that value will be replaced with value.', 'easy-appointments'); ?>"></span>
                        </div>
                        <table class='notifications form-table'>
                            <tbody>
                            <tr>
                                <td colspan="2">
                                    <p>
                                        <a class="mail-tab selected"
                                           data-textarea="#mail-pending"><?php esc_html_e('Pending', 'easy-appointments'); ?></a>
                                        <a class="mail-tab"
                                           data-textarea="#mail-reservation"><?php esc_html_e('Reservation', 'easy-appointments'); ?></a>
                                        <a class="mail-tab"
                                           data-textarea="#mail-canceled"><?php esc_html_e('Cancelled', 'easy-appointments'); ?></a>
                                        <a class="mail-tab"
                                           data-textarea="#mail-confirmed"><?php esc_html_e('Confirmed', 'easy-appointments'); ?></a>
                                        <a class="mail-tab"
                                           data-textarea="#mail-abandoned"><?php esc_html_e('Abandoned', 'easy-appointments'); ?></a>
                                        <a class="mail-tab"
                                           data-textarea="#mail-admin-all"><?php esc_html_e('Admin', 'easy-appointments'); ?></a>
                                    </p>
                                    <div id="admin-subtabs-row" style="display:none; margin:10px 0 15px 0;">

                                        <div class="nav-tab-wrapper">
                                            <a href="#" class="nav-tab admin-sub-tab"
                                            data-textarea="#mail-admin-pending">
                                                <?php esc_html_e('Pending', 'easy-appointments'); ?>
                                            </a>

                                            <a href="#" class="nav-tab admin-sub-tab"
                                            data-textarea="#mail-admin-reservation">
                                                <?php esc_html_e('Reservation', 'easy-appointments'); ?>
                                            </a>

                                            <a href="#" class="nav-tab admin-sub-tab"
                                            data-textarea="#mail-admin-confirmed">
                                                <?php esc_html_e('Confirmed', 'easy-appointments'); ?>
                                            </a>

                                            <a href="#" class="nav-tab admin-sub-tab"
                                            data-textarea="#mail-admin-canceled">
                                                <?php esc_html_e('Cancelled', 'easy-appointments'); ?>
                                            </a>

                                            <a href="#" class="nav-tab admin-sub-tab"
                                            data-textarea="#mail-admin-abandoned">
                                                <?php esc_html_e('Abandoned', 'easy-appointments'); ?>
                                            </a>
                                        </div>

                                        <!-- Hidden Admin Templates -->
                                        <div style="display:none;">

                                            <%
                                                var adminAll = _.findWhere(settings,{ea_key:'mail.admin'});

                                                function clean(val){
                                                    return val ? val.trim() : '';
                                                }

                                                function getAdminValue(key){
                                                    var item = _.findWhere(settings,{ea_key:key});

                                                    return clean(item && item.ea_value)
                                                        ? item.ea_value
                                                        : clean(adminAll && adminAll.ea_value)
                                                            ? adminAll.ea_value
                                                            : '';
                                                }
                                            %>

                                            <textarea id="mail-admin-pending" class="field"
                                                data-key="mail.admin.pending">
                                                <%- getAdminValue('mail.admin.pending') %>
                                            </textarea>

                                            <textarea id="mail-admin-reservation" class="field"
                                                data-key="mail.admin.reservation">
                                                <%- getAdminValue('mail.admin.reservation') %>
                                            </textarea>

                                            <textarea id="mail-admin-confirmed" class="field"
                                                data-key="mail.admin.confirmed">
                                                <%- getAdminValue('mail.admin.confirmed') %>
                                            </textarea>

                                            <textarea id="mail-admin-canceled" class="field"
                                                data-key="mail.admin.canceled">
                                                <%- getAdminValue('mail.admin.canceled') %>
                                            </textarea>

                                            <textarea id="mail-admin-abandoned" class="field"
                                                data-key="mail.admin.abandoned">
                                                <%- getAdminValue('mail.admin.abandoned') %>
                                            </textarea>

                                        </div>
                                    </div>

                                    <textarea id="mail-template" style="height: 150px;"
                                              name="mail-template"><%- _.findWhere(settings, {ea_key:'mail.pending'}).ea_value %></textarea>
                                </td>
                            </tr>
                            <tr style="display:none;">
                                <td>
                                    <textarea id="mail-pending" class="field"
                                              data-key="mail.pending"><%- _.findWhere(settings, {ea_key:'mail.pending'}).ea_value %></textarea>
                                </td>
                                <td>
                                    <textarea id="mail-reservation" class="field"
                                              data-key="mail.reservation"><%- _.findWhere(settings, {ea_key:'mail.reservation'}).ea_value %></textarea>
                                </td>
                            </tr>
                            <tr style="display:none;">
                                <td>
                                    <textarea id="mail-canceled" class="field"
                                              data-key="mail.canceled"><%- _.findWhere(settings, {ea_key:'mail.canceled'}).ea_value %></textarea>
                                </td>
                                <td>
                                    <textarea id="mail-confirmed" class="field"
                                              data-key="mail.confirmed"><%- _.findWhere(settings, {ea_key:'mail.confirmed'}).ea_value %></textarea>
                                </td>
                            </tr>
                            <tr style="display:none;">
                                <td>
                                    <textarea id="mail-abandoned" class="field"
                                              data-key="mail.abandoned"><%- _.findWhere(settings, {ea_key:'mail.abandoned'}) ? _.findWhere(settings, {ea_key:'mail.abandoned'}).ea_value : '' %></textarea>
                                </td>
                                <td></td>
                            </tr>


                            </tbody>
                        </table>
                        <a id="load-default-admin-template" href="#" style="padding-top: 5px; padding-bottom: 5px; display: none;"><?php esc_html_e('Load default admin template', 'easy-appointments'); ?></a>
                        <div><small><?php esc_html_e('Available tags', 'easy-appointments'); ?>: #id#, #date#, #start#, #end#, #status#, #created#, #price#, #ip#, #link_confirm#, #link_cancel#, #url_confirm#, #url_cancel#, #service_name#, #service_duration#, #service_description#, #service_price#, #worker_name#, #worker_email#, #worker_phone#,#worker_description#, #location_name#, #location_address#, #location_location#, <?php
                                                                                                                                                                                                                                                                                                                                                                                                                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                                                                                                                                                                                                                                                                                                                                                                                    echo implode(', ', EADBModels::get_custom_fields_tags()); ?></small></div>
                    </div>
                    <div class="form-item" style="border: 1px solid #ececec; padding: 4px 10px 8px 10px; border-radius: 4px;">
                        <div class="label-with-tooltip" style="display:flex; align-items:center; gap:8px;">
                            <label for="connection-expire-mail-enabled" style="display:flex; align-items:center; gap:6px;">
                                <input class="field"
                                    id="connection-expire-mail-enabled"
                                    data-key="connection_expire.mail_enabled"
                                    name="connection_expire.mail_enabled"
                                    type="checkbox"
                                    <% var expireEnabledOpt = _.findWhere(settings, {ea_key:'connection_expire.mail_enabled'});
                                    if (!expireEnabledOpt || expireEnabledOpt.ea_value == "1") { %>checked<% } %>>
                                <?php esc_html_e('Enable connection expiration email alerts', 'easy-appointments'); ?>
                            </label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_attr_e('Configure automated email notifications for expiring and expired connections.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="ea-connection-expire-days" style="width: 100%; margin-top: 6px; padding-top: 6px; border-top: 1px solid #f0f0f0;">
                            <div class="label-with-tooltip">
                                <label for="connection-expire-days-before"><?php esc_html_e('Alert before (Days)', 'easy-appointments'); ?></label>
                                <span class="tooltip tooltip-right"
                                      data-tooltip="<?php esc_attr_e('Number of days before connection end date to send the email alert to administrator.', 'easy-appointments'); ?>"></span>
                            </div>
                            <input class="field"
                                id="connection-expire-days-before"
                                data-key="connection_expire.days_before"
                                name="connection_expire.days_before"
                                type="number"
                                min="1"
                                max="60"
                                style="width: 120px; height: 32px; padding: 4px 11px; color: rgba(0, 0, 0, 0.65); font-size: 14px; line-height: 1.5; background-color: #fff; border: 1px solid #d9d9d9; border-radius: 4px;"
                                value="<%- (_.findWhere(settings, {ea_key:'connection_expire.days_before'}) && _.findWhere(settings, {ea_key:'connection_expire.days_before'}).ea_value) ? _.findWhere(settings, {ea_key:'connection_expire.days_before'}).ea_value : '7' %>">
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="mail.send_email_notification"><?php esc_html_e('Send email notification on edit', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Send email notification when an appointment is edited. you can also change this in appointments edit screen.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" data-key="mail.send_email_notification" name="mail.send_email_notification"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'mail.send_email_notification'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="mail.action.two_step"><?php esc_html_e('Two step action links in email', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Sometimes Mail servers can open links from email for inspection. That will trigger actions such as #link_confirm#, #link_cancel#. Mark this option if you want to have additional prompt for user action via links.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" data-key="mail.action.two_step" name="mail.action.two_step"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'mail.action.two_step'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Pending notification emails', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Enter email adress that will receive new reservation notification. Separate multiple emails with , (comma)', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="pending.email" name="pending.email"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'pending.email'}).ea_value %>">
                    </div>
                    
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Admin Reply-To Address', 'easy-appointments'); ?></label>
                        </div>
                        <input class="field" data-key="admin_reply_to_address"
                               name="admin_reply_to_address" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'admin_reply_to_address'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Visitor Reply-To Address', 'easy-appointments'); ?></label>
                        </div>
                        <input class="field" data-key="visitor_reply_to_address"
                               name="visitor_reply_to_address" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'visitor_reply_to_address'}).ea_value %>">
                    </div>
                    <div class="form-item" style="border: 1px solid #ececec; padding-left: 10px; border-radius: 4px;">
                        <div class="label-with-tooltip" style="display:flex; align-items:center; gap:8px;">
        
                            <label for="send-worker-email" style="display:flex; align-items:center; gap:6px;">
                                <input class="field ea_send_worker_email"
                                    id="send-worker-email"
                                    data-key="send.worker.email"
                                    name="send.worker.email"
                                    type="checkbox"
                                    <% if (_.findWhere(settings, {ea_key:'send.worker.email'}).ea_value == "1") { %>checked<% } %>>
                                
                                <?php esc_html_e('Send email to worker', 'easy-appointments'); ?>
                            </label>
                            <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Mark this option if you want to employee receive admin email after filing the form.', 'easy-appointments'); ?>">
                            </span>
                        </div>
                        <div class="field-wrap ea_worker_mail_group" style="border: none; padding: 0;">                           
                            <div class="">
                                <div class="label-with-tooltip">
                                    <label for="send.worker.pending_email"><input class="field" id="send.worker.pending_email" data-key="send.worker.pending_email"
                                        name="send.worker.pending_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.worker.pending_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Pending', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.worker.reservation_email"><input class="field" data-key="send.worker.reservation_email"
                                        name="send.worker.reservation_email" id="send.worker.reservation_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.worker.reservation_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Reservation', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.worker.cancelled_email"><input class="field" data-key="send.worker.cancelled_email"
                                        name="send.worker.cancelled_email" id="send.worker.cancelled_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.worker.cancelled_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Cancelled', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.worker.confirmed_email"><input class="field" data-key="send.worker.confirmed_email"
                                        name="send.worker.confirmed_email" id="send.worker.confirmed_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.worker.confirmed_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Confirmed', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.worker.abandoned_email"><input class="field" data-key="send.worker.abandoned_email"
                                        name="send.worker.abandoned_email" id="send.worker.abandoned_email" type="checkbox" <% if
                                    (typeof _.findWhere(settings, {ea_key:'send.worker.abandoned_email'}) !== 'undefined' && _.findWhere(settings, {ea_key:'send.worker.abandoned_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Abandoned', 'easy-appointments'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>                        
                    </div>
                    
                    <div class="form-item" style="border: 1px solid #ececec; padding-left: 10px; border-radius: 4px;">
                        <div class="label-with-tooltip" style="display:flex; align-items:center; gap:8px;">
                            <label for="send-user-email" style="display:flex; align-items:center; gap:6px;">
                                <input class="field ea_send_user_email" id="send-user-email" data-key="send.user.email" name="send.user.email"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'send.user.email'}).ea_value == "1") { %>checked<% } %>>
                            <?php esc_html_e('Send email to user', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Mark this option if you want to user receive email after filing the form.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap ea_user_mail_group" style="border: none; padding: 0;">                            
                            <div>
                                <div class="label-with-tooltip">
                                    <label for="send.user.pending_email"><input class="field" id="send.user.pending_email" data-key="send.user.pending_email"
                                        name="send.user.pending_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.user.pending_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Pending', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.user.reservation_email"><input class="field" data-key="send.user.reservation_email"
                                        name="send.user.reservation_email" id="send.user.reservation_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.user.reservation_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Reservation', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.user.cancelled_email"><input class="field" data-key="send.user.cancelled_email"
                                        name="send.user.cancelled_email" id="send.user.cancelled_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.user.cancelled_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Cancelled', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.user.confirmed_email"><input class="field" data-key="send.user.confirmed_email"
                                        name="send.user.confirmed_email" id="send.user.confirmed_email" type="checkbox" <% if
                                    (_.findWhere(settings, {ea_key:'send.user.confirmed_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Confirmed', 'easy-appointments'); ?>
                                    </label>&nbsp;&nbsp;&nbsp;&nbsp;
                                    <label for="send.user.abandoned_email"><input class="field" data-key="send.user.abandoned_email"
                                        name="send.user.abandoned_email" id="send.user.abandoned_email" type="checkbox" <% if
                                    (typeof _.findWhere(settings, {ea_key:'send.user.abandoned_email'}) !== 'undefined' && _.findWhere(settings, {ea_key:'send.user.abandoned_email'}).ea_value == "1") {
                                    %>checked<% } %>> <?php esc_html_e('Abandoned', 'easy-appointments'); ?>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Send from', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Send from email adress (Example: Name &lt;name@domain.com&gt;). Leave blank to use default address.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="send.from.email" name="send.from.email"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'send.from.email'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Admin notification subject', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('You can use any tag that is available as in custom email notifications.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="pending.subject.email"
                               name="pending.subject.email" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'pending.subject.email'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Visitor notification subject', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('You can use any tag that is available as in custom email notifications.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="pending.subject.visitor.email"
                               name="pending.subject.visitor.email" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'pending.subject.visitor.email'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="enable-status-subjects">
                                <?php esc_html_e('Enable different subjects per status', 'easy-appointments'); ?>
                            </label>
                            <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Allows setting different email subjects for Pending, Confirmed, Cancelled and Reservation statuses.', 'easy-appointments'); ?>">
                            </span>
                        </div>
                        <div class="field-wrap">
                            <input class="field"
                                id="enable-status-subjects"
                                type="checkbox"
                                data-key="enable_status_subjects"
                                name="enable_status_subjects"
                                <% if (_.findWhere(settings, {ea_key:'enable_status_subjects'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>


                    <!-- ADMIN SUBJECTS -->
                    <h3 class="ea-status-heading ea-status-subjects"><?php esc_html_e('Admin Subjects', 'easy-appointments'); ?></h3>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Pending', 'easy-appointments'); ?></label>
                        <input class="field" data-key="pending_subject_admin"
                            name="pending_subject_admin" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'pending_subject_admin'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Confirmed', 'easy-appointments'); ?></label>
                        <input class="field" data-key="confirmed_subject_admin"
                            name="confirmed_subject_admin" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'confirmed_subject_admin'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Cancelled', 'easy-appointments'); ?></label>
                        <input class="field" data-key="cancelled_subject_admin"
                            name="cancelled_subject_admin" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'cancelled_subject_admin'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Reservation', 'easy-appointments'); ?></label>
                        <input class="field" data-key="reservation_subject_admin"
                            name="reservation_subject_admin" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'reservation_subject_admin'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Abandoned', 'easy-appointments'); ?></label>
                        <input class="field" data-key="abandoned_subject_admin"
                            name="abandoned_subject_admin" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'abandoned_subject_admin'}) ? _.findWhere(settings, {ea_key:'abandoned_subject_admin'}).ea_value : 'New Reservation #id#' %>">
                    </div>


                    <!-- VISITOR SUBJECTS -->
                    <h3 class="ea-status-heading ea-status-subjects"><?php esc_html_e('Visitor Subjects', 'easy-appointments'); ?></h3>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Pending', 'easy-appointments'); ?></label>
                        <input class="field" data-key="pending_subject_visitor"
                            name="pending_subject_visitor" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'pending_subject_visitor'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Confirmed', 'easy-appointments'); ?></label>
                        <input class="field" data-key="confirmed_subject_visitor"
                            name="confirmed_subject_visitor" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'confirmed_subject_visitor'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Cancelled', 'easy-appointments'); ?></label>
                        <input class="field" data-key="cancelled_subject_visitor"
                            name="cancelled_subject_visitor" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'cancelled_subject_visitor'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Reservation', 'easy-appointments'); ?></label>
                        <input class="field" data-key="reservation_subject_visitor"
                            name="reservation_subject_visitor" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'reservation_subject_visitor'}).ea_value %>">
                    </div>

                    <div class="form-item ea-status-subjects">
                        <label><?php esc_html_e('Abandoned', 'easy-appointments'); ?></label>
                        <input class="field" data-key="abandoned_subject_visitor"
                            name="abandoned_subject_visitor" type="text"
                            value="<%- _.findWhere(settings, {ea_key:'abandoned_subject_visitor'}) ? _.findWhere(settings, {ea_key:'abandoned_subject_visitor'}).ea_value : 'Reservation #id#' %>">
                    </div>





                </div>
            </div>

            <div id="tab-full-calendar" class="form-section hidden">
              <span class="separator vertical"></span>
              <div class="form-container">
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for="fullcalendar-ui-style"><?php esc_html_e('FullCalendar Design', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Choose the frontend FullCalendar shortcode visual design. All settings and shortcode options remain active.', 'easy-appointments'); ?>"></span>
                      </div>
                      <%
                          var fcStyleSetting = _.findWhere(settings, {ea_key:'fullcalendar.ui_style'});
                          var fcUiStyle = (fcStyleSetting && (fcStyleSetting.ea_value === 'modern_month' || fcStyleSetting.ea_value === 'modern_week')) ? 'modern_month' : 'default';
                      %>
                      <select id="fullcalendar-ui-style" class="field" name="fullcalendar.ui_style" data-key="fullcalendar.ui_style">
                          <option value="default" <% if (fcUiStyle === 'default') { %>selected<% } %>><?php esc_html_e('Classic (Default)', 'easy-appointments'); ?></option>
                          <option value="modern_month" <% if (fcUiStyle === 'modern_month') { %>selected<% } %>><?php esc_html_e('Modern Calendar (2026 UI)', 'easy-appointments'); ?></option>
                      </select>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for=""><?php esc_html_e('Allow public access to FullCalendar shortcode', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('By default only logged in users can see data in FullCalendar. Mark this option if you want to allow public access for all.', 'easy-appointments'); ?>"></span>
                      </div>
                      <div class="field-wrap">
                          <input class="field" data-key="fullcalendar.public"
                                 name="fullcalendar.public" type="checkbox" <% if
                          (_.findWhere(settings, {ea_key:'fullcalendar.public'}).ea_value == "1") {
                          %>checked<% } %>>
                      </div>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for="fullcalendar.my_booking"><?php esc_html_e('Display My Bookings menu appointments based on the logged-in user', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Allow only logged in users can see there booking in FullCalendar.', 'easy-appointments'); ?>"></span>
                      </div>
                      <div class="field-wrap">
                          <input class="field" data-key="fullcalendar.my_booking"
                                 name="fullcalendar.my_booking" type="checkbox" <% if
                          (_.findWhere(settings, {ea_key:'fullcalendar.my_booking'}).ea_value == "1") {
                          %>checked<% } %>>
                      </div>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for="fullcalendar.my_booking_full_calendar"><?php esc_html_e('Display appointments in the full calendar based on the logged-in user', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_html_e('Allow only logged in users can see there booking in FullCalendar.', 'easy-appointments'); ?>"></span>
                      </div>
                      <div class="field-wrap">
                          <input class="field" data-key="fullcalendar.my_booking_full_calendar"
                                 name="fullcalendar.my_booking_full_calendar" type="checkbox" <% if
                          (_.findWhere(settings, {ea_key:'fullcalendar.my_booking_full_calendar'}).ea_value == "1") {
                          %>checked<% } %>>
                      </div>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for="fullcalendar_visible_roles"><?php esc_html_e('FullCalendar Data Visible Roles', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Select user roles that can view all appointments in FullCalendar along with Administrators.', 'easy-appointments'); ?>"></span>
                      </div>
                      <?php
                      $easy_ea_fc_roles = array();
                      if (function_exists('wp_roles')) {
                          $easy_ea_fc_roles = wp_roles()->roles;
                      } else {
                          global $wp_roles;
                          if (isset($wp_roles) && is_object($wp_roles)) {
                              $easy_ea_fc_roles = $wp_roles->roles;
                          }
                      }
                      ?>
                      <select multiple
                              class="field"
                              id="fullcalendar_visible_roles"
                              style="height: auto; min-height: 90px;"
                              name="fullcalendar.visible_roles[]"
                              data-key="fullcalendar.visible_roles">
                          <?php foreach ($easy_ea_fc_roles as $easy_ea_fc_role_key => $easy_ea_fc_role) : ?>
                              <?php if ('administrator' === $easy_ea_fc_role_key) { continue; } ?>
                              <option value="<?php echo esc_attr($easy_ea_fc_role_key); ?>"
                              <%
                                  var fcRoleSetting = _.findWhere(settings, { ea_key: 'fullcalendar.visible_roles' });
                                  var fcSelectedRoles = [];

                                  if (fcRoleSetting && fcRoleSetting.ea_value) {
                                      try {
                                          fcSelectedRoles = JSON.parse(fcRoleSetting.ea_value);
                                      } catch (e) {
                                          fcSelectedRoles = [];
                                      }
                                  }

                                  if (_.contains(fcSelectedRoles, '<?php echo esc_js($easy_ea_fc_role_key); ?>')) {
                              %> selected <% } %>>
                                  <?php echo esc_html($easy_ea_fc_role['name']); ?>
                              </option>
                          <?php endforeach; ?>
                      </select>
                      <small><?php esc_html_e('Administrators always have full access to view all appointments. Hold Ctrl/Cmd to select multiple roles.', 'easy-appointments'); ?></small>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for=""><?php esc_attr_e('Manage appointmennt in popup', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Popup dialog for modify appointment details, It works only for logged in users.', 'easy-appointments'); ?>"></span>
                      </div>
                      <div class="field-wrap">
                          <input class="field" data-key="fullcalendar.manage_appointment.show"
                                 name="fullcalendar.manage_appointment.show" type="checkbox" <% if
                          (_.findWhere(settings, {ea_key:'fullcalendar.manage_appointment.show'}).ea_value == "1") {
                          %>checked<% } %>>
                      </div>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for=""><?php esc_attr_e('Show event content in popup', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Popup dialog for event content.', 'easy-appointments'); ?>"></span>
                      </div>
                      <div class="field-wrap">
                          <input class="field" data-key="fullcalendar.event.show"
                                 name="fullcalendar.event.show" type="checkbox" <% if
                          (_.findWhere(settings, {ea_key:'fullcalendar.event.show'}).ea_value == "1") {
                          %>checked<% } %>>
                      </div>
                  </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for=""><?php esc_html_e('Event popup action links', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Choose whether Confirm and Cancel links inside the calendar popup open in a new tab or in the same tab and return to the calendar page.', 'easy-appointments'); ?>"></span>
                      </div>
                      <div class="field-wrap">
                          <%
                              var linkTargetSetting = _.findWhere(settings, {ea_key:'fullcalendar.event.link_target'});
                              var linkTargetValue = linkTargetSetting ? linkTargetSetting.ea_value : 'new_tab';
                          %>
                          <select class="field" data-key="fullcalendar.event.link_target" name="fullcalendar.event.link_target">
                              <option value="new_tab" <% if (linkTargetValue !== 'same_tab') { %>selected<% } %>><?php esc_html_e('Open in new tab', 'easy-appointments'); ?></option>
                              <option value="same_tab" <% if (linkTargetValue === 'same_tab') { %>selected<% } %>><?php esc_html_e('Open in same tab & return to calendar', 'easy-appointments'); ?></option>
                          </select>
                      </div>
                  </div>
                  <div class="form-item">
                        <div class="label-with-tooltip">
                            <label><?php esc_html_e('Event title display fields', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Select what should be shown inside calendar event block.', 'easy-appointments'); ?>">
                            </span>
                        </div>

                        <%
                            var titleSetting = _.findWhere(settings, {ea_key:'fullcalendar.event.title_fields'});
                            var selectedFields = [];

                            if (titleSetting && titleSetting.ea_value) {
                                selectedFields = titleSetting.ea_value.split(',');
                            } else {
                                selectedFields = ['name']; // default
                            }
                        %>

                        <div class="field-wrap">

                            
                                <input type="checkbox" style="margin: 0 5px 0 0;"
                                    class="ea-title-field field"
                                    value="name"
                                    <% if (_.contains(selectedFields, 'name')) { %>checked<% } %> >
                                <?php esc_html_e('Name', 'easy-appointments'); ?>
                            

                            
                                <input type="checkbox" style="margin: 0 5px 0 10px;"
                                    class="ea-title-field field"
                                    value="location_name"
                                    <% if (_.contains(selectedFields, 'location_name')) { %>checked<% } %> >
                                <?php esc_html_e('Location', 'easy-appointments'); ?>
                            

                            
                                <input type="checkbox" style="margin: 0 5px 0 10px;"
                                    class="ea-title-field field"
                                    value="service_name"
                                    <% if (_.contains(selectedFields, 'service_name')) { %>checked<% } %> >
                                <?php esc_html_e('Service', 'easy-appointments'); ?>
                            

                            
                                <input type="checkbox" style="margin: 0 5px 0 10px;"
                                    class="ea-title-field field"
                                    value="worker_name"
                                    <% if (_.contains(selectedFields, 'worker_name')) { %>checked<% } %> >
                                <?php esc_html_e('Worker', 'easy-appointments'); ?>
                                
                                <input type="checkbox" style="margin: 0 5px 0 10px;"
                                    class="ea-title-field field"
                                    value="calendar_price"
                                    <% if (_.contains(selectedFields, 'calendar_price')) { %>checked<% } %> >
                                <?php esc_html_e('Price', 'easy-appointments'); ?>
                            

                            <!-- hidden real field -->
                            <input type="hidden"
                                class="field"
                                data-key="fullcalendar.event.title_fields"
                                value="<%- selectedFields.join(',') %>">
                        </div>
                    </div>
                  <div class="form-item">
                      <div class="label-with-tooltip">
                          <label for=""><?php esc_attr_e('Event content in popup', 'easy-appointments'); ?></label>
                          <span class="tooltip tooltip-right"
                                data-tooltip="<?php esc_attr_e('Event content when clicked on event', 'easy-appointments'); ?>"></span>
                      </div>
                      <textarea id="fullcalendar-event-template" class="field" name="fullcalendar.event.template" data-key="fullcalendar.event.template"><%- (_.findWhere(settings, {ea_key:'fullcalendar.event.template'})).ea_value %></textarea>
                      <small><?php esc_attr_e('Example', 'easy-appointments'); ?> : (<a href="https://easy-appointments.com/documentation/templates/" target="_blank"><?php esc_attr_e('Full documentation', 'easy-appointments'); ?></a>)</small>
                      <div style="display: inline-block"><code>{= event.location_name}</code><small> / </small><code>{= language}</code><small> / </small><code>{= link_confirm}</code></div>
                      <small><?php esc_attr_e('To get all available options use', 'easy-appointments'); ?> :</small>
                      <code>{= __CONTEXT__ | raw}</code>
                  </div>
              </div>
            </div>

            <div id="tab-labels" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Service Label', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.service" name="service" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.service'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Service Dropdown Default Option', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.service_option" name="service" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.service_option'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Location Label', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.location" name="location" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.location'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Location Dropdown Default Option', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.location_option" name="location" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.location_option'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Worker Label', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.worker" name="worker" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.worker'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Worker Dropdown Default Option', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.worker_option" name="worker" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.worker_option'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Done message', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Message that user receive after completing appointment', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="trans.done_message" name="done_message"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.done_message'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Submit Button Text', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Text will display on submit button in frontend booking form', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="trans.submit_button_text" name="submit_button_text"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.submit_button_text'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Search Customer', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.customer_search_label" name="customer_search_label" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.customer_search_label'}).ea_value %>">
                    </div>
                </div>
            </div>

            <div id="tab-date-time" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Time format', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Notice : date/time formating for email notification are done by Settings > General.', 'easy-appointments'); ?>"></span>
                        </div>
                        <select data-key="time_format" class="field" name="time_format">
                            <option value="00-24"
                            <% if (_.findWhere(settings, {ea_key:'time_format'}).ea_value ===
                            "00-24") {
                            %>selected="selected"<% } %>>00-24</option>
                            <option value="am-pm"
                            <% if (_.findWhere(settings, {ea_key:'time_format'}).ea_value ===
                            "am-pm") {
                            %>selected="selected"<% } %>>AM-PM</option>
                        </select>
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Calendar localization', 'easy-appointments'); ?></label>
                        <select data-key="datepicker" class="field" name="datepicker">
                            <% var langs = [
                            'af','ar','ar-DZ','az','be','bg','bs','ca','cs','cy-GB','da','de','el','en','en-AU','en-GB','en-NZ','en-US','eo','es','et','eu','fa','fi','fo','fr','fr-CA','fr-CH','gl','he','hi','hr','hu','hy','id','is','it','it-CH','ja','ka','kk','km','ko','ky','lb','lt','lv','mk','ml','ms','nb','nl','nl-BE','nn','no','pl','pt','pt-BR','rm','ro','ru','sk','sl','sq','sr','sr-SR','sv','ta','th','tj','tr','uk','vi','zh-CN','zh-HK','zh-TW'
                            ];
                            _.each(langs,function(item,key,list){
                            if(_.findWhere(settings, {ea_key:'datepicker'}).ea_value === item) { %>
                            <option value="<%- item %>" selected="selected"><%- item %></option>
                            <% } else { %>
                            <option value="<%- item %>"><%- item %></option>
                            <% }
                            });%>
                        </select>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Block time', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('(in minutes). Prevent visitor from making an appointment if there are less minutes than this.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="block.time" name="block.time" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'block.time'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Cancel Booking Before hour', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Users are allowed to cancel their appointments only up to hours before the scheduled time.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="cancel_time" name="cancel_time" type="time"
                               value="<%- _.findWhere(settings, {ea_key:'cancel_time'}).ea_value %>">
                    </div>
                </div>
            </div>

            <div id="tab-fields" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <span class="pure-text"><?php esc_html_e('Create all fields that you need. Custom order them by drag and drop.', 'easy-appointments'); ?></span>
                    </div>
                    <div class="form-item inline-fields">
                        <div class="form-item">
                            <label for="">Name</label>
                            <input type="text">
                        </div>
                        <div class="form-item">
                            <label for="">Type</label>
                            <select>
                                <option value="INPUT"><?php esc_html_e('Input', 'easy-appointments'); ?></option>
                                <option value="MASKED"><?php esc_html_e('Masked Input', 'easy-appointments'); ?></option>
                                <option value="SELECT"><?php esc_html_e('Select', 'easy-appointments'); ?></option>
                                <option value="TEXTAREA"><?php esc_html_e('Textarea', 'easy-appointments'); ?></option>
                                <option value="PHONE"><?php esc_html_e('Phone', 'easy-appointments'); ?></option>
                                <option value="EMAIL"><?php esc_html_e('Email', 'easy-appointments'); ?></option>
                                <option value="FILE"><?php esc_html_e('File', 'easy-appointments'); ?></option>
                            </select>
                        </div>
                        <button class="button button-primary btn-add-field button-field"><?php esc_html_e('Add', 'easy-appointments'); ?></button>
                    </div>
                    <div class="form-item">
                        <ul id="custom-fields"></ul>
                    </div>                   
                    
                    <div class="form-item">
                        <span class="pure-text hint"><?php esc_html_e('* To use using the email notification for user there must be field named "email" or "e-mail" or field with type "email"', 'easy-appointments'); ?></span>
                    </div>
                </div>
            </div>

            <div id="tab-captcha" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Site key', 'easy-appointments'); ?></label>
                        <input style="width: 100%" class="field" data-key="captcha.site-key"
                               name="captcha.site-key" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'captcha.site-key'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <span class="pure-text hint"><?php esc_html_e('* Google reCAPTCHA key can be generated via', 'easy-appointments'); ?> <a
                                    href="https://www.google.com/recaptcha/admin" target="_blank">LINK</a></span>
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Secret key', 'easy-appointments'); ?></label>
                        <input style="width: 100%" class="field" data-key="captcha.secret-key"
                               name="captcha.secret-key" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'captcha.secret-key'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <span class="pure-text hint"><?php esc_html_e('* If you want to use Captcha you must have auto reservation option turned off. If you don\'t want to use Captcha just leave fields empty.', 'easy-appointments'); ?></span>
                    </div>
                </div>
            </div>

            <div id="tab-captcha-3" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Site key', 'easy-appointments'); ?></label>
                        <input style="width: 100%" class="field" data-key="captcha3.site-key"
                               name="captcha3.site-key" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'captcha3.site-key'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <span class="pure-text hint"><?php esc_html_e('* Google reCAPTCHA key can be generated via', 'easy-appointments'); ?> <a
                                    href="https://www.google.com/recaptcha/admin" target="_blank">LINK</a></span>
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Secret key', 'easy-appointments'); ?></label>
                        <input style="width: 100%" class="field" data-key="captcha3.secret-key"
                               name="captcha3.secret-key" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'captcha3.secret-key'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <span class="pure-text hint"><?php esc_html_e('* If you want to use Captcha you must have auto reservation option turned off. If you don\'t want to use Captcha just leave fields empty.', 'easy-appointments'); ?></span>
                    </div>
                    <div class="form-item">
                        <span class="pure-text hint"><?php esc_html_e('* Only request with recaptcha score 0.5 or greater will be processed. Others will be rejected as bot calls.', 'easy-appointments'); ?></span>
                    </div>
                </div>
            </div>

            <div id="tab-form" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Custom style', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Place here custom css styles. This will be included in both standard and bootstrap widget.', 'easy-appointments'); ?>"></span>
                        </div>
                        <textarea class="field" data-key="custom.css"><% if (typeof _.findWhere(settings, {ea_key:'custom.css'}) !== 'undefined') { %><%- (_.findWhere(settings, {ea_key:'custom.css'})).ea_value %><% } %></textarea>
                    </div>
                    <div class="form-item">
                        <label for="css-off"><?php esc_html_e('Turn off css files', 'easy-appointments'); ?></label>
                        <div class="field-wrap">
                            <input class="field" id="css-off" data-key="css.off" name="css.off" type="checkbox"
                            <% if (_.findWhere(settings,
                            {ea_key:'css.off'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="form.label.above"><?php esc_html_e('Form label style', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Show labels above or inline with fields option on [ea_bootstrap] shortcode.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div>
                            <img data-value="0" class="form-label-option" title="inline" src="<?php echo esc_url(plugin_dir_url(__DIR__) . '../img/label-inline.png'); ?>"/>
                            <img data-value="1" class="form-label-option" title="above" src="<?php echo esc_url(plugin_dir_url(__DIR__) . '../img/label-above.png'); ?>"/>
                            <input class="field" type="hidden" name="form.label.above"
                                   data-key="form.label.above" value="<%- _.findWhere(settings,
                            {ea_key:'form.label.above'}).ea_value %>" />
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="label.from_to"><?php esc_html_e('Select label style', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Show From or From-To label on time slot in [ea_bootstrap] shortcode.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div>
                            <img data-value="1" class="select-label-option" title="From - To" width="200px" src="<?php echo esc_url(plugin_dir_url(__DIR__) . '../img/label-from-to.png'); ?>"/>
                            <img data-value="0" class="select-label-option" title="From" width="200px" src="<?php echo esc_url(plugin_dir_url(__DIR__) . '../img/label-from.png'); ?>"/>
                            <input class="field" type="hidden" name="label.from_to"
                                   data-key="label.from_to" value="<%- _.findWhere(settings,
                            {ea_key:'label.from_to'}).ea_value %>" />
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="show-iagree"><?php esc_html_e('I agree field', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('I agree option at the end of form. If this is marked user must confirm "I agree" checkbox.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="show-iagree" type="checkbox" name="show.iagree"
                                   data-key="show.iagree"<% if (typeof _.findWhere(settings,
                            {ea_key:'show.iagree'}) !== 'undefined' && _.findWhere(settings,
                            {ea_key:'show.iagree'}).ea_value == '1') { %>checked<% } %> />
                        </div>
                    </div>
                    <div class="form-item" style="background-color: #ccc">
                        <blockquote><?php esc_html_e('Note: you can use dynamic form values for redirect params. Redirect example: https://example.com/customer_name={{name}}. This will put value from custom form field with slug `name` to that redirect value. Please check custom form fields for slug names of the fields and just put them in {{}} where you need that param.', 'easy-appointments'); ?></blockquote>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Go to page', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('After a visitor creates an appointment on the front-end form. Leave blank to turn off redirect.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="submit.redirect" name="submit.redirect"
                               type="text"
                               value="<%- _.findWhere(settings, {ea_key:'submit.redirect'}).ea_value %>">
                    </div>
                    <div class="form-item subgroup">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Advance Go to', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Add custom redirect based on service.', 'easy-appointments'); ?>"></span>
                        </div>
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Service', 'easy-appointments'); ?></label>
                        <select id="redirect-service" class="field">
                            <% _.each(eaData.Services,function(item,key,list){ %>
                            <option value="<%- _.escape(item.id) %>"><%- _.escape(item.name) %></option>
                            <% });%>
                        </select>
                    </div>
                    <div class="form-item inline-fields">
                        <div class="form-item">
                            <label for=""><?php esc_html_e('Redirect to', 'easy-appointments'); ?></label>
                            <input id="redirect-url" name="redirect-url" type="text">
                        </div>
                        <button class="button button-primary btn-add-redirect button-field"><?php esc_html_e('Add advance redirect', 'easy-appointments'); ?></button>
                    </div>
                    <input type="hidden" id="advance-redirect" data-key="advance.redirect" class="field" name="advance.redirect" value="<%- _.escape(ea_settings['advance.redirect']) %>">
                    <div class="form-item">
                        <ul id="custom-redirect-list" class="list-form-item"></ul>
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('After cancel go to', 'easy-appointments'); ?></label>
                        <select data-key="cancel.scroll" class="field" name="cancel.scroll">
                            <% var langs = [
                            'calendar', 'worker', 'service', 'location'
                            ];
                            _.each(langs,function(item,key,list){
                            if(typeof _.findWhere(settings, {ea_key:'cancel.scroll'}) !==
                            'undefined' &&
                            _.findWhere(settings, {ea_key:'cancel.scroll'}).ea_value === item) { %>
                            <option value="<%- item %>" selected="selected"><%- item %></option>
                            <% } else { %>
                            <option value="<%- item %>"><%- item %></option>
                            <% }
                            });%>
                        </select>
                    </div>
                    <div class="form-item subgroup">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Advance Go to on Cancel', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Add custom cancels redirect based on service.', 'easy-appointments'); ?>"></span>
                        </div>
                    </div>
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Service', 'easy-appointments'); ?></label>
                        <select id="cancel-redirect-service" class="field">
                            <% _.each(eaData.Services,function(item,key,list){ %>
                            <option value="<%- _.escape(item.id) %>"><%- _.escape(item.name) %></option>
                            <% });%>
                        </select>
                    </div>
                    <div class="form-item inline-fields">
                        <div class="form-item">
                            <label for=""><?php esc_html_e('Redirect to', 'easy-appointments'); ?></label>
                            <input id="cancel-redirect-url" name="cancel-redirect-url" type="text">
                        </div>
                        <button class="button button-primary btn-add-cancel-redirect button-field"><?php esc_html_e('Add advance redirect', 'easy-appointments'); ?></button>
                    </div>
                    <div class="form-item">
                        <ul id="custom-cancel-redirect-list" class="list-form-item"></ul>
                    </div>
                    <input type="hidden" id="advance-cancel-redirect" data-key="advance_cancel.redirect" class="field" name="advance_cancel.redirect" value="<%- _.escape(ea_settings['advance_cancel.redirect']) %>">

                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="show-display-thankyou-note"><?php esc_html_e('Display Thank You Note & Status messages', 'easy-appointments'); ?></label>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="show-display-thankyou-note" type="checkbox" name="show.display_thankyou_note"
                                   data-key="show.display_thankyou_note"<% if (typeof _.findWhere(settings,
                            {ea_key:'show.display_thankyou_note'}) !== 'undefined' && _.findWhere(settings,
                            {ea_key:'show.display_thankyou_note'}).ea_value == '1') { %>checked<% } %> />
                        </div>
                        <div class="form-item inline-fields">
                            <div class="form-item">
                                <label for=""><?php esc_html_e('Heading', 'easy-appointments'); ?></label>
                                <input class="field" data-key="trans.confirmation-title" name="trans.confirmation-title" type="text" value="<%- _.findWhere(settings, {ea_key:'trans.confirmation-title'}).ea_value %>">
                            </div>
                        </div>
                        <div class="form-item inline-fields">
                            <div class="form-item">
                                <label for=""><?php esc_html_e('Pending', 'easy-appointments'); ?></label>
                                <input class="field" data-key="pending_message" name="pending_message" type="text" value="<%- _.findWhere(settings, {ea_key:'pending_message'}).ea_value %>">
                            </div>
                        </div>
                        <div class="form-item inline-fields">
                            <div class="form-item">
                                <label for=""><?php esc_html_e('Confirmed', 'easy-appointments'); ?></label>
                                <input class="field" data-key="confirmed_message" name="confirmed_message" type="text" value="<%- _.findWhere(settings, {ea_key:'confirmed_message'}).ea_value %>">
                            </div>
                        </div>
                        <div class="form-item inline-fields">
                            <div class="form-item">
                                <label for=""><?php esc_html_e('Reservation', 'easy-appointments'); ?></label>
                                <input class="field" data-key="reservation_message" name="reservation_message" type="text" value="<%- _.findWhere(settings, {ea_key:'reservation_message'}).ea_value %>">
                            </div>
                        </div>
                    </div>
                    <div class="form-item" style="background-color: #ccc; padding: 15px;">
                        <blockquote style="margin: 0;">
                                <strong><?php esc_html_e('Display Thank You Note', 'easy-appointments'); ?>:</strong> <?php esc_html_e('Action Buttons', 'easy-appointments'); ?><br><br>
                                <strong><?php esc_html_e('This screen is displayed immediately after a user successfully books an appointment using the booking form, Its featured Appointment summary and Action buttons', 'easy-appointments'); ?>:</strong><br>
                                <ul style="margin: 0 0 0 20px; padding: 0;">
                                    <li><strong><?php esc_html_e('Book New Appointment', 'easy-appointments'); ?>:</strong> <?php esc_html_e('Allows the user to return and book another appointment', 'easy-appointments'); ?>.</li>
                                    <li><strong><?php esc_html_e('Add to Google Calendar', 'easy-appointments'); ?>:</strong><?php esc_html_e('Its add the appointment directly to their Google Calendar for easy reminders', 'easy-appointments'); ?> .</li>
                                </ul>
                        </blockquote>
                    </div>
                </div>
            </div>

            <div id="tab-gdpr" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="gdpr-on"><?php esc_html_e('Turn on checkbox', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('GDPR section checkbox.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" id="gdpr-on" type="checkbox" name="gdpr.on" data-key="gdpr.on"<%
                            if (typeof _.findWhere(settings, {ea_key:'gdpr.on'}) !== 'undefined' &&
                            _.findWhere(settings, {ea_key:'gdpr.on'}).ea_value == '1') { %>checked<%
                            } %> />
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Label', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Label next to checkbox.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="gdpr.label" name="gdpr.label" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'gdpr.label'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Page with GDPR content', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Link to page with GDPR content.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="gdpr.link" name="gdpr.link" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'gdpr.link'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for=""><?php esc_html_e('Error message', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Message if user don\'t mark the GDPR checkbox.', 'easy-appointments'); ?>"></span>
                        </div>
                        <input class="field" data-key="gdpr.message" name="gdpr.message" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'gdpr.message'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="gdpr-auto-remove"><?php esc_html_e('Clear customer data older then 6 months', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('This action will remove custom form field values older then 6 months. After that appointments older then 6 months will not hold any customer related data.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap button">
                            <input class="field" id="gdpr-auto-remove" type="checkbox" name="gdpr.auto_remove" style="margin-right: 10px;" data-key="gdpr.auto_remove"<%
                            if (typeof _.findWhere(settings, {ea_key:'gdpr.auto_remove'}) !== 'undefined' &&
                            _.findWhere(settings, {ea_key:'gdpr.auto_remove'}).ea_value == '1') { %>checked<%
                            } %> /> <?php esc_html_e('Auto remove data via Cron that runs once a day', 'easy-appointments'); ?><button class="button button-primary btn-gdpr-delete-data button-field" style="margin-left: 10px"><?php esc_html_e('Remove data now', 'easy-appointments'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-money" class="form-section hidden">
                <span class="separator vertical"></span>
                <div class="form-container">
                    <div class="form-item">
                        <label for=""><?php esc_html_e('Currency', 'easy-appointments'); ?></label>
                        <input class="field" data-key="trans.currency" name="currency" type="text"
                               value="<%- _.findWhere(settings, {ea_key:'trans.currency'}).ea_value %>">
                    </div>
                    <div class="form-item">
                        <label for="currency-before"><?php esc_html_e('Currency before price', 'easy-appointments'); ?></label>
                        <div class="field-wrap">
                            <input class="field" id="currency-before" data-key="currency.before" name="currency.before"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'currency.before'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <label for="hide-decimal-in-price"><?php esc_html_e('Hide decimal in price', 'easy-appointments'); ?></label>
                        <div class="field-wrap">
                            <input class="field" id="hide-decimal-in-price" data-key="hide.decimal_in_price" name="hide.decimal_in_price"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'hide.decimal_in_price'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <label for="price-hide-service"><?php esc_html_e('Hide price in service select', 'easy-appointments'); ?></label>
                        <div class="field-wrap">
                            <input class="field" id="price-hide-service" data-key="price.hide.service" name="price.hide.service"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'price.hide.service'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                    <div class="form-item">
                        <div class="label-with-tooltip">
                            <label for="price.hide"><?php esc_html_e('Hide price', 'easy-appointments'); ?></label>
                            <span class="tooltip tooltip-right"
                                  data-tooltip="<?php esc_html_e('Hide price in whole customers form.', 'easy-appointments'); ?>"></span>
                        </div>
                        <div class="field-wrap">
                            <input class="field" data-key="price.hide" name="price.hide"
                                   type="checkbox" <% if (_.findWhere(settings,
                            {ea_key:'price.hide'}).ea_value == "1") { %>checked<% } %>>
                        </div>
                    </div>
                </div>
            </div>

            <div id="tab-webhooks" class="form-section hidden">
                <span class="separator vertical"></span>

                <div class="form-container">

                    <div class="form-item">
                        <span class="pure-text">
                            <?php esc_html_e(
                                'Add multiple webhook endpoints and assign events for each endpoint.',
                                'easy-appointments'
                            ); ?>
                        </span>
                    </div>

                    <div class="form-item">
                        <button type="button"
                                class="button button-primary"
                                id="ea-add-webhook-row">

                            <?php esc_html_e('Add Webhook', 'easy-appointments'); ?>
                        </button>
                    </div>

                    <div class="form-item">

                        <ul id="ea-webhook-list" class="list-form-item"></ul>

                        <input type="hidden"
                            id="ea-webhook-storage"
                            class="field"
                            data-key="webhook.endpoints"
                            value="<%- typeof ea_settings['webhook.endpoints'] !== 'undefined' ? ea_settings['webhook.endpoints'] : '[]' %>">
                    </div>

                </div>
            </div>
        </div>
        
        <br><br><br><br>
        <?php easy_ea_newsletter_form(); ?>
    </div>
</script>

<script type="text/template" id="ea-tpl-custom-forms">
    <li data-name="<%- _.escape(item.label) %>" style="display: list-item;">
        <div class="menu-item-bar">
            <div class="menu-item-handle">
                <span class="item-title"><span class="menu-item-title"><%- item.label %></span> <span
                            class="is-submenu" style="display: none;">sub item</span></span>
                <span class="item-controls">
                <span class="item-type"><%- item.type %></span>
                    <a class="single-field-options"><i class="fa fa-chevron-down"></i></a>
                </span>
            </div>
        </div>
    </li>
</script>

<script type="text/template" id="ea-tpl-custom-form-options">
    <div class="field-settings">
    <% if (item.slug && item.slug.length > 0) { %>
    <p><label>Slug :</label>
        <input type="text" class="field-slug" name="field-slug"
               value="<%- item.slug %>">
    </p>
    <% } %>
    <p>
        <label>Label</label><input type="text" class="field-label" name="field-label" value="<%- item.label %>">
    </p>

    <% if (item.type !== "PHONE" && item.type !== "SELECT" && item.type !== "MASKED" && item.type !== "FILE") { %>
    <p>
        <label>Placeholder</label><input type="text" class="field-mixed" name="field-mixed" value="<%- item.mixed %>">
    </p>
    <% } %>

    <% if (item.type !== "PHONE" && item.type !== "SELECT" && item.type !== "MASKED" && item.type !== "FILE") { %>
    <p>
        <label>Default value</label><input type="text" class="field-default_value" name="field-default_value" value="<%- item.default_value %>">
        <small>You can put values from logged in user (list of keys: <?php
                                                                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                                                        echo EasyEAUserFieldMapper::all_field_keys(); ?>)</small>
    </p>
    <% } %>

    <% if (item.type === "FILE") { %>
    <p>
        <label><?php esc_html_e('Allowed file extensions', 'easy-appointments'); ?></label>
        <input type="text" class="field-mixed" name="field-mixed" value="<%- item.mixed %>" placeholder="pdf,jpg,jpeg,png,doc,docx">
        <small><?php esc_html_e('Comma-separated extensions. Leave blank for default (pdf, jpg, jpeg, png, doc, docx).', 'easy-appointments'); ?></small>
    </p>
    <p>
        <label><?php esc_html_e('Max file size (MB)', 'easy-appointments'); ?></label>
        <input type="number" min="1" max="50" step="1" class="field-default_value" name="field-default_value" value="<%- item.default_value %>" placeholder="5">
        <small><?php esc_html_e('Maximum upload size in MB (default: 5 MB).', 'easy-appointments'); ?></small>
    </p>
    <% } %>

    <% if (item.type === "PHONE") { %>
    <p>
        <label>Default value</label><select class="field-default_value" name="field-default_value"><?php require __DIR__ . '/phone.list.tpl.php'; ?></select>
    </p>
    <% } %>

    <% if (item.type === "MASKED") { %>
    <p>
        <label>Mask</label><input type="text" class="field-default_value" name="field-default_value" value="<%- item.default_value %>">
        <p><?php esc_html_e('Mask options', 'easy-appointments'); ?> : </p>
        <code>9 : numeric</code> , <code>a : alphabetical</code> , <code>* : alphanumeric</code>
        <p><?php esc_html_e('Example', 'easy-appointments'); ?> : </p>
        <code>(99) 9999[9]-9999</code> , <code>999-999-9999</code> , <code>aa-9{1,4}</code>
    </p>
    <% } %>

    <% if (item.type === "SELECT") { %>
    <p>
        <label>Options :</label>
    </p>
    <p>
    <ul class="select-options">
        <% _.each(item.options, function(element) { %>
        <li data-element="<%- element %>"><%- element %><a href="#" class="remove-select-option"><i
                        class="fa fa-trash-o"></i></a></li>
        <% }); %>
    </ul>
    </p>
    <p><input type="text"><a href="#" class="add-select-option">&nbsp;&nbsp;<i class="fa fa-plus"></i> Add option</a>
    </p>
    <% } %>
    <p>
        <label>Required :</label><input type="checkbox" class="required" name="required" <% if (item.required == "1") {
        %>checked<% } %>>
    </p>
    <p>
        <label>Visible: </label>
        <select class="visible" name="visible">
            <option value="0"
            <% if (item.visible === "0") {
            %>selected="selected"<% } %>>No</option>
            <option value="1"
            <% if (item.visible === "1") {
            %>selected="selected"<% } %>>Yes</option>
            <option value="2"
            <% if (item.visible === "2") {
            %>selected="selected"<% } %>>No, but rendered as hidden field</option>
        </select>
    </p>
    <p><a href="#" class="deletion item-delete" data-id="<%- item.id %>">Delete</a> | <a href="#" class="item-save">Apply</a></p>
</div>
</script>

<script type="text/template" id="ea-tpl-advance-redirect">
    <div style="min-height: 380px; max-height: 380px;">

    </div>
    <div class="bulk-footer">
        <button id="close-advance-redirect" class="button-primary" disabled>Close</button>
    </div>
</script>
<script type="text/template" id="ea-tpl-webhook-item">

    <li class="ea-webhook-item">

        <div style="
            border:1px solid #dcdcde;
            background:#fff;
            padding:15px;
            border-radius:4px;
            margin-bottom:15px;
        ">

            <div class="form-item">

                <label>
                    <?php esc_html_e('Endpoint URL', 'easy-appointments'); ?>
                </label>

                <input type="text"
                    class="ea-webhook-url"
                    placeholder="https://example.com/webhook"
                    value="<%- item.url %>"
                    style="width:80%;">
            </div>

            <div class="form-item">

                <label>
                    <strong>
                        <?php esc_html_e('Webhook Events', 'easy-appointments'); ?>
                    </strong>
                </label>

                <div style="
                    margin-top:10px;
                    display:grid;
                    grid-template-columns:repeat(2,minmax(200px,1fr));
                    gap:8px;
                ">

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_created"
                            <% if (_.contains(item.events, 'appointment_created')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment created', 'easy-appointments'); ?>
                    </label>

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_updated"
                            <% if (_.contains(item.events, 'appointment_updated')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment updated', 'easy-appointments'); ?>
                    </label>

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_status_changed"
                            <% if (_.contains(item.events, 'appointment_status_changed')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment status changed', 'easy-appointments'); ?>
                    </label>

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_confirmed"
                            <% if (_.contains(item.events, 'appointment_confirmed')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment confirmed', 'easy-appointments'); ?>
                    </label>

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_pending"
                            <% if (_.contains(item.events, 'appointment_pending')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment pending', 'easy-appointments'); ?>
                    </label>

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_reserved"
                            <% if (_.contains(item.events, 'appointment_reserved')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment reserved', 'easy-appointments'); ?>
                    </label>

                    <label>
                        <input type="checkbox"
                            class="ea-webhook-event"
                            value="appointment_cancelled"
                            <% if (_.contains(item.events, 'appointment_cancelled')) { %>checked<% } %>>

                        <?php esc_html_e('Appointment cancelled', 'easy-appointments'); ?>
                    </label>

                </div>
            </div>

            <div class="form-item">

                <button type="button"
                        class="button ea-remove-webhook">

                    <?php esc_html_e('Remove', 'easy-appointments'); ?>
                </button>
            </div>

        </div>
    </li>

</script>

<script type="text/template" id="ea-tpl-single-advance-redirect">
    <li>
        <span class="bulk-value"><%- _.findWhere(locations, {id:row.location})?.name %></span>
        <span class="bulk-value"><%- _.findWhere(services,  {id:row.service})?.name %></span>
        <span class="bulk-value"><%- _.findWhere(workers,   {id:row.worker})?.name %></span>
        <span style="display: inline-block;"><button class="button bulk-connection-remove">Remove</button></span>
    </li>
</script>

<script>
    jQuery(document).ready(function($) {

        $(document).on('change', '.ea-title-field', function() {

            var values = [];

            $('.ea-title-field:checked').each(function() {
                values.push($(this).val());
            });

            if (values.length === 0) {
                values = ['name']; // fallback
                $('.ea-title-field[value="name"]').prop('checked', true);
            }

            $('[data-key="fullcalendar.event.title_fields"]').val(values.join(','));
        });
        $(document).on('submit', '#ea_newsletter', function(e) {
            e.preventDefault();
            var form = jQuery(this);
            var email = form.find('input[name="newsletter-email"]').val();
            jQuery.post(ea_obj.ajax_url, {
                    action: 'easy_ea_newsletter_submit',
                    email: email,
                    ea_security_nonce: ea_obj.ea_security_nonce
                },
                function(data) {
                    if (data.status == 200) {
                        alert(data.message); // 👉 show success message
                    } else {
                        alert("Something went wrong");
                    }
                },
                "json"
            );
            return true;
        });
        $(document).on('click', '.ea_newsletter_hide', function(e) {
            e.preventDefault();
            jQuery('.ea-newsletter-wrapper').css("display", "none");
            var form = jQuery(this);
            jQuery.post(ajaxurl, {
                    action: 'easy_ea_newsletter_hide_form',
                    ea_security_nonce: ea_obj.ea_security_nonce
                },
                function(data) {}
            );
            return true;
        });

        function checked_worker_count() {
            var checkedCount = $('.ea_send_worker_email:checked').length;
            if (checkedCount > 0) {
                $('.ea_worker_mail_group').show();
            } else {
                $('.ea_worker_mail_group').hide();

            }
        }

        function checked_user_count() {
            var checkedCount = $('.ea_send_user_email:checked').length;
            if (checkedCount > 0) {
                $('.ea_user_mail_group').show();
            } else {
                $('.ea_user_mail_group').hide();

            }
        }
        $('body').on('change', '.ea_send_worker_email', function() {
            checked_worker_count();
        });
        $('body').on('change', '.ea_send_user_email', function() {
            checked_user_count();
        });

        setInterval(() => {
            checked_worker_count();
            checked_user_count();
            toggleStatusSubjects();
            toggleConnectionExpireDays();
        }, 2000);



        function toggleStatusSubjects() {
            var enabled = $('[name="enable_status_subjects"]').is(':checked');
            $('.ea-status-subjects').toggle(enabled);
        }

        function toggleConnectionExpireDays() {
            var $expireCheck = $('[data-key="connection_expire.mail_enabled"]');
            if ($expireCheck.length) {
                $('.ea-connection-expire-days').toggle($expireCheck.is(':checked'));
            }
        }



        $(document).on('change', '[name="enable_status_subjects"]', toggleStatusSubjects);
        $(document).on('change', '[data-key="connection_expire.mail_enabled"]', toggleConnectionExpireDays);
        $(document).on('click', '.tab-selection a', function() {
            toggleConnectionExpireDays();
            toggleStatusSubjects();
            checked_worker_count();
            checked_user_count();
        });

        $(document).on('click', '#ea-full-export', function() {
            if (!confirm('Export all Easy Appointments data?')) {
                return;
            }

            window.location.href =
                ajaxurl +
                '?action=ea_full_export&_wpnonce=' +
                ea_obj.ea_security_nonce;
        });

        $(document).on('click', '#ea-full-import', function() {

            const fileInput = document.getElementById('ea-full-import-file');
            const importButton = $('#ea-full-import');
            const importSpinner = $('#ea-full-import-spinner');

            if (!fileInput.files.length) {
                alert('<?php echo esc_js( __( 'Please select a JSON backup file.', 'easy-appointments' ) ); ?>');
                return;
            }

            if (!confirm('<?php echo esc_js( __( '⚠ This will DELETE existing data and import the backup. Continue?', 'easy-appointments' ) ); ?>')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'ea_full_import');
            formData.append('_wpnonce', ea_obj.ea_security_nonce);
            formData.append('file', fileInput.files[0]);

            importButton.prop('disabled', true);
            importSpinner.show();
            importButton.data('original-text', importButton.text()).text('<?php echo esc_js( __( 'Importing…', 'easy-appointments' ) ); ?>');

            $.ajax({
                url: ajaxurl,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                complete: function() {
                    importButton.prop('disabled', false);
                    importSpinner.hide();
                    importButton.text(importButton.data('original-text') || '<?php esc_html_e('Import Data', 'easy-appointments'); ?>');
                },
                success: function(res) {
                    if (res && res.success === false) {
                        alert((res && res.data) || '<?php echo esc_js( __( 'Import failed.', 'easy-appointments' ) ); ?>');
                        return;
                    }
                    alert((res && res.data) || '<?php echo esc_js( __( 'Import completed successfully.', 'easy-appointments' ) ); ?>');
                    location.reload();
                },
                error: function(xhr, textStatus) {
                    var message = '';
                    if (xhr.responseJSON && xhr.responseJSON.data) {
                        message = xhr.responseJSON.data;
                    } else if (xhr.status === 413) {
                        message = '<?php echo esc_js( __( 'Upload failed: File exceeds server upload limit (HTTP 413 Payload Too Large). Please increase upload_max_filesize and post_max_size in php.ini.', 'easy-appointments' ) ); ?>';
                    } else if (xhr.status === 504 || xhr.status === 502) {
                        message = '<?php echo esc_js( __( 'Server timed out during import. The dataset may be too large for current server timeout settings.', 'easy-appointments' ) ); ?>';
                    } else if (xhr.status === 500) {
                        message = '<?php echo esc_js( __( 'Internal server error (HTTP 500). Please check your server PHP error logs.', 'easy-appointments' ) ); ?>';
                    } else if (xhr.status === 403) {
                        message = '<?php echo esc_js( __( 'Permission denied or session expired (HTTP 403). Please refresh the page and try again.', 'easy-appointments' ) ); ?>';
                    } else if (textStatus === 'timeout') {
                        message = '<?php echo esc_js( __( 'Request timed out while importing data.', 'easy-appointments' ) ); ?>';
                    } else if (xhr.responseText && xhr.responseText.length < 300 && !/<[a-z][\s\S]*>/i.test(xhr.responseText)) {
                        message = xhr.responseText;
                    } else {
                        message = '<?php echo esc_js( __( 'Import failed.', 'easy-appointments' ) ); ?>';
                    }
                    alert(message);
                }
            });
        });

        function applyDefaultOnce() {
            var workerChecked = $('.ea_worker_mail_group input[type="checkbox"]:checked').length;
            var userChecked = $('.ea_user_mail_group input[type="checkbox"]:checked').length;

            if (workerChecked > 0 || userChecked > 0) {
                return; //
            }

            var status = jQuery('#ea-select-status').val();

            var map = {
                pending: 'pending_email',
                confirmed: 'confirmed_email',
                reservation: 'reservation_email',
                abandoned: 'abandoned_email'
            };

            var key = map[status];

            if (key) {
                // Worker
                $('input[data-key="send.worker.' + key + '"]').prop('checked', true);
                $('.ea_send_worker_email').prop('checked', true);

                // User
                $('input[data-key="send.user.' + key + '"]').prop('checked', true);
                $('.ea_send_user_email').prop('checked', true);
            }
        }
        setTimeout(function() {
            applyDefaultOnce();
        }, 500);
    });
</script>
<?php
// phpcs:enable Generic.PHP.DisallowAlternativePHPTags
?>
