<?php
/**
 * Template partial: Settings New UI - "Calendar" tab.
 *
 * Included from templates/settings-page.php inside EA_Settings_New_UI::render_page().
 * Inherits the following variables from the parent template scope:
 *
 * @var array    $settings Current option values, keyed by ea_key.
 * @var callable $ea_get   Helper: $ea_get( 'option.key', 'default' )
 *
 * @package EasyAppointments
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

if ( ! defined( 'WPINC' ) ) {
    die;
}
?>
                <?php
                /**
                 * ============ CALENDAR (FullCalendar shortcode) ============
                 * Ported from legacy tab-full-calendar in admin.tpl.php.
                 */
                $ea_nsui_title_fields = array(
                    'name'           => __('Name', 'easy-appointments'),
                    'location_name'  => __('Location', 'easy-appointments'),
                    'service_name'   => __('Service', 'easy-appointments'),
                    'worker_name'    => __('Worker', 'easy-appointments'),
                    'calendar_price' => __('Price', 'easy-appointments'),
                );
                $ea_nsui_selected_title_fields = array_filter(array_map(
                    'trim',
                    explode(',', $ea_get('fullcalendar.event.title_fields', 'name'))
                ));
                if (empty($ea_nsui_selected_title_fields)) {
                    $ea_nsui_selected_title_fields = array('name');
                }
                ?>
                <section class="ea-nsui-panel" data-panel="calendar">
                    <div class="ea-nsui-panel-head">
                        <h2><?php esc_html_e('Calendar', 'easy-appointments'); ?></h2>
                        <p><?php esc_html_e('Settings for the FullCalendar shortcode.', 'easy-appointments'); ?></p>
                    </div>

                    <div class="ea-nsui-card">

                        <?php
                        $ea_nsui_fc_style = $ea_get('fullcalendar.ui_style', 'default');
                        $ea_nsui_fc_style = in_array($ea_nsui_fc_style, array('modern_month', 'modern_week'), true) ? 'modern_month' : 'default';
                        ?>
                        <div class="ea-nsui-row ea-nsui-row-stacked">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('FullCalendar Design', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Choose the frontend FullCalendar shortcode visual design. All settings and shortcode options remain active.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control ea-nsui-row-control-full">
                                <div class="ea-nsui-visual-selector ea-nsui-layout-selector" data-hidden-target="ea-nsui-fc-ui-style">
                                    <div class="ea-nsui-visual-option ea-nsui-layout-option <?php echo $ea_nsui_fc_style === 'default' ? 'is-selected' : ''; ?>" data-value="default">
                                        <div class="ea-nsui-layout-preview">
                                            <div class="ea-wireframe-fc ea-wireframe-fc-classic">
                                                <div class="ea-wfc-top"><span></span><span></span><span></span></div>
                                                <div class="ea-wfc-grid">
                                                    <span></span><span></span><span></span><span></span>
                                                    <span class="pill-legacy"></span><span></span><span class="pill-legacy"></span><span></span>
                                                </div>
                                            </div>
                                        </div>
                                        <span class="ea-nsui-visual-label"><?php esc_html_e('Classic (Default)', 'easy-appointments'); ?></span>
                                        <small class="ea-nsui-layout-caption"><?php esc_html_e('Current running FullCalendar layout and popup', 'easy-appointments'); ?></small>
                                        <span class="ea-nsui-visual-check">✓</span>
                                    </div>
                                    <div class="ea-nsui-visual-option ea-nsui-layout-option <?php echo $ea_nsui_fc_style === 'modern_month' ? 'is-selected' : ''; ?>" data-value="modern_month">
                                        <div class="ea-nsui-layout-preview">
                                            <div class="ea-wireframe-fc ea-wireframe-fc-month">
                                                <div class="ea-wfc-top"><span></span><span class="accent"></span></div>
                                                <div class="ea-wfc-grid">
                                                    <span></span><span><i class="dot-g"></i></span><span><i class="dot-b"></i></span><span></span>
                                                    <span><i class="dot-a"></i></span><span class="today"></span><span><i class="dot-g"></i></span><span></span>
                                                </div>
                                                <div class="ea-wfc-popover"></div>
                                            </div>
                                        </div>
                                        <span class="ea-nsui-visual-label"><?php esc_html_e('Modern Calendar (2026 UI)', 'easy-appointments'); ?></span>
                                        <small class="ea-nsui-layout-caption"><?php esc_html_e('Modern filter bar, readable cards, and detail modal', 'easy-appointments'); ?></small>
                                        <span class="ea-nsui-visual-check">✓</span>
                                    </div>
                                </div>
                                <input type="hidden" id="ea-nsui-fc-ui-style" data-key="fullcalendar.ui_style" value="<?php echo esc_attr($ea_nsui_fc_style); ?>">
                            </div>
                        </div>

                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Allow public access to FullCalendar shortcode', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('By default only logged in users can see data in FullCalendar. Mark this option if you want to allow public access for all.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <label class="ea-nsui-switch">
                                    <input type="checkbox" data-key="fullcalendar.public" value="1" <?php checked($ea_get('fullcalendar.public', '0'), '1'); ?>>
                                    <span class="ea-nsui-switch-track"><span class="ea-nsui-switch-thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Display My Bookings menu appointments based on the logged-in user', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Allow only logged in users to see their bookings in FullCalendar.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <label class="ea-nsui-switch">
                                    <input type="checkbox" data-key="fullcalendar.my_booking" value="1" <?php checked($ea_get('fullcalendar.my_booking', '0'), '1'); ?>>
                                    <span class="ea-nsui-switch-track"><span class="ea-nsui-switch-thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Display appointments in the full calendar based on the logged-in user', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Allow only logged in users to see their bookings in FullCalendar.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <label class="ea-nsui-switch">
                                    <input type="checkbox" data-key="fullcalendar.my_booking_full_calendar" value="1" <?php checked($ea_get('fullcalendar.my_booking_full_calendar', '0'), '1'); ?>>
                                    <span class="ea-nsui-switch-track"><span class="ea-nsui-switch-thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <?php
                        $ea_nsui_fc_roles = array();
                        if (function_exists('wp_roles')) {
                            $ea_nsui_fc_roles = wp_roles()->roles;
                        } else {
                            global $wp_roles;
                            if (isset($wp_roles) && is_object($wp_roles)) {
                                $ea_nsui_fc_roles = $wp_roles->roles;
                            }
                        }
                        $ea_nsui_fc_selected_roles = json_decode($ea_get('fullcalendar.visible_roles', '[]'), true);
                        if (!is_array($ea_nsui_fc_selected_roles)) {
                            $ea_nsui_fc_selected_roles = array();
                        }
                        ?>
                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('FullCalendar Data Visible Roles', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Select user roles that can view all appointments in FullCalendar along with Administrators.', 'easy-appointments'); ?>">?</span>
                                </span>
                                <small style="color: #64748b; display: block; margin-top: 3px; font-weight: 400;"><?php esc_html_e('Administrators always have full access to view all appointments.', 'easy-appointments'); ?></small>
                            </div>
                            <div class="ea-nsui-row-control ea-nsui-row-control-stack" style="width: 250px;">
                                <select multiple class="ea-nsui-select ea-nsui-select-multi" data-key="fullcalendar.visible_roles" data-multi="1" data-placeholder="<?php esc_attr_e('Select user roles…', 'easy-appointments'); ?>">
                                    <?php foreach ($ea_nsui_fc_roles as $ea_nsui_fc_role_key => $ea_nsui_fc_role) : ?>
                                        <?php if ('administrator' === $ea_nsui_fc_role_key) { continue; } ?>
                                        <option value="<?php echo esc_attr($ea_nsui_fc_role_key); ?>" <?php echo in_array($ea_nsui_fc_role_key, $ea_nsui_fc_selected_roles, true) ? 'selected' : ''; ?>>
                                            <?php echo esc_html($ea_nsui_fc_role['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Manage appointment in popup', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Popup dialog to modify appointment details. Works only for logged in users.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <label class="ea-nsui-switch">
                                    <input type="checkbox" data-key="fullcalendar.manage_appointment.show" value="1" <?php checked($ea_get('fullcalendar.manage_appointment.show', '0'), '1'); ?>>
                                    <span class="ea-nsui-switch-track"><span class="ea-nsui-switch-thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Show event content in popup', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Popup dialog for event content.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <label class="ea-nsui-switch">
                                    <input type="checkbox" data-key="fullcalendar.event.show" value="1" <?php checked($ea_get('fullcalendar.event.show', '0'), '1'); ?>>
                                    <span class="ea-nsui-switch-track"><span class="ea-nsui-switch-thumb"></span></span>
                                </label>
                            </div>
                        </div>

                        <div class="ea-nsui-row">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Event popup action links', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Choose whether Confirm and Cancel links inside the calendar popup open in a new tab or in the same tab and return to the calendar page.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <select class="ea-nsui-select" data-key="fullcalendar.event.link_target">
                                    <option value="new_tab" <?php selected($ea_get('fullcalendar.event.link_target', 'new_tab'), 'new_tab'); ?>><?php esc_html_e('Open in new tab', 'easy-appointments'); ?></option>
                                    <option value="same_tab" <?php selected($ea_get('fullcalendar.event.link_target', 'new_tab'), 'same_tab'); ?>><?php esc_html_e('Open in same tab & return to calendar', 'easy-appointments'); ?></option>
                                </select>
                            </div>
                        </div>

                        <?php
                        /**
                         * Row: Event title display fields (chip multi-select,
                         * stored as a single comma-separated string - same
                         * format the legacy hidden field used).
                         */
                        ?>
                        <div class="ea-nsui-row ea-nsui-row-chips">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Event title display fields', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Select what should be shown inside the calendar event block.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control">
                                <div class="ea-nsui-chip-group ea-nsui-title-fields-group">
                                    <?php foreach ($ea_nsui_title_fields as $ea_nsui_field_value => $ea_nsui_field_label) : ?>
                                        <label class="ea-nsui-chip">
                                            <input type="checkbox" class="ea-nsui-title-field-chip" value="<?php echo esc_attr($ea_nsui_field_value); ?>" <?php echo in_array($ea_nsui_field_value, $ea_nsui_selected_title_fields, true) ? 'checked' : ''; ?>>
                                            <span class="ea-nsui-chip-box"></span>
                                            <span class="ea-nsui-chip-text"><?php echo esc_html($ea_nsui_field_label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <input type="hidden" data-key="fullcalendar.event.title_fields" value="<?php echo esc_attr(implode(',', $ea_nsui_selected_title_fields)); ?>">
                            </div>
                        </div>

                        <?php
                        /**
                         * Row: Event content in popup (template code, not
                         * rich HTML - kept as a plain monospace textarea).
                         */
                        ?>
                        <div class="ea-nsui-row ea-nsui-row-last ea-nsui-row-stacked">
                            <div class="ea-nsui-row-label">
                                <span class="ea-nsui-row-title">
                                    <?php esc_html_e('Event content in popup', 'easy-appointments'); ?>
                                    <span class="ea-nsui-tip" data-tooltip="<?php esc_attr_e('Event content shown when an event is clicked.', 'easy-appointments'); ?>">?</span>
                                </span>
                            </div>
                            <div class="ea-nsui-row-control ea-nsui-row-control-full">
                                <textarea class="ea-nsui-textarea ea-nsui-code-textarea" data-key="fullcalendar.event.template" rows="6"><?php echo esc_textarea($ea_get('fullcalendar.event.template', '')); ?></textarea>
                                <small>
                                    <?php
                                    printf(
                                        /* translators: %s: link to documentation */
                                        esc_html__('Example: (%s)', 'easy-appointments'),
                                        '<a href="https://easy-appointments.com/documentation/templates/" target="_blank" rel="noopener noreferrer">' . esc_html__('Full documentation', 'easy-appointments') . '</a>'
                                    );
                                    ?>
                                </small>
                                <div class="ea-nsui-code-hint">
                                    <code>{= event.location_name}</code> / <code>{= language}</code> / <code>{= link_confirm}</code>
                                </div>
                                <small><?php esc_html_e('To see all available options, use:', 'easy-appointments'); ?> <code>{= __CONTEXT__ | raw}</code></small>
                            </div>
                        </div>

                    </div>
                </section>
