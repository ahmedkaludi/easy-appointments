<?php
// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

$easy_ea_rows          = isset($feedback_data['rows']) ? $feedback_data['rows'] : array();
$easy_ea_rating_filter = isset($feedback_data['rating_filter']) ? (int) $feedback_data['rating_filter'] : 0;
$easy_ea_search        = isset($feedback_data['search']) ? (string) $feedback_data['search'] : '';
$easy_ea_sort_by       = isset($feedback_data['sort_by']) ? (string) $feedback_data['sort_by'] : 'id';
$easy_ea_sort_dir      = isset($feedback_data['sort_dir']) ? (string) $feedback_data['sort_dir'] : 'DESC';
$easy_ea_paged          = isset($feedback_data['paged']) ? (int) $feedback_data['paged'] : 1;
$easy_ea_per_page       = isset($feedback_data['per_page']) ? (int) $feedback_data['per_page'] : 10;
$easy_ea_total_pages    = isset($feedback_data['total_pages']) ? (int) $feedback_data['total_pages'] : 1;
$easy_ea_filtered_total = isset($feedback_data['filtered_total']) ? (int) $feedback_data['filtered_total'] : count($easy_ea_rows);
$easy_ea_is_enabled    = !empty($feedback_data['is_enabled']);
$easy_ea_settings_url  = isset($feedback_data['settings_url']) ? $feedback_data['settings_url'] : admin_url('admin.php?page=easy_app_settings_new');
$easy_ea_total_count   = isset($feedback_data['total_count']) ? (int) $feedback_data['total_count'] : 0;
$easy_ea_avg_rating    = isset($feedback_data['avg_rating']) ? $feedback_data['avg_rating'] : '0.0';
$easy_ea_base_args     = isset($feedback_data['base_args']) ? $feedback_data['base_args'] : array('page' => 'easy_app_feedback');

$easy_ea_sort_url = function ($key) use ($easy_ea_base_args, $easy_ea_sort_by, $easy_ea_sort_dir) {
    $next_dir = ($easy_ea_sort_by === $key && $easy_ea_sort_dir === 'DESC') ? 'ASC' : 'DESC';
    return add_query_arg(
        array_merge($easy_ea_base_args, array('sortBy' => $key, 'sortDir' => $next_dir, 'paged' => 1)),
        admin_url('admin.php')
    );
};
?>
<div id="ea-admin-app" class="wrap ea-mnui-wrap">
    <div id="ea-mnui-feedback-app" class="ea-mnui">

        <header class="ea-mnui-header">
            <div class="ea-mnui-brand">
                <span class="ea-mnui-brand-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 3.5l2.65 5.37 5.93.86-4.29 4.18 1.01 5.9L12 17.02l-5.3 2.79 1.01-5.9L3.42 9.73l5.93-.86L12 3.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    </svg>
                </span>
                <h1><?php esc_html_e('Customer Feedback', 'easy-appointments'); ?></h1>
                <span class="ea-mnui-version">v<?php echo esc_html(EASY_APPOINTMENTS_VERSION); ?></span>
            </div>
            <div class="ea-mnui-header-actions">
                <a href="<?php echo esc_url($easy_ea_settings_url); ?>" class="ea-mnui-btn ea-mnui-btn-ghost">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"></circle>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"></path>
                    </svg>
                    <?php esc_html_e('Feedback Settings', 'easy-appointments'); ?>
                </a>
            </div>
        </header>

        <div class="ea-mnui-body">

            <!-- Summary Stat Cards -->
            <div class="ea-mnui-fb-stats">
                <div class="ea-mnui-fb-stat-card">
                    <div class="ea-mnui-fb-stat-content">
                        <div class="ea-mnui-fb-stat-label"><?php esc_html_e('Total Feedback', 'easy-appointments'); ?></div>
                        <div class="ea-mnui-fb-stat-value" id="ea-mnui-fb-total"><?php echo esc_html($easy_ea_total_count); ?></div>
                    </div>
                    <span class="ea-mnui-fb-stat-icon" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </span>
                </div>

                <div class="ea-mnui-fb-stat-card">
                    <div class="ea-mnui-fb-stat-content">
                        <div class="ea-mnui-fb-stat-label"><?php esc_html_e('Average Rating', 'easy-appointments'); ?></div>
                        <div class="ea-mnui-fb-stat-value">
                            <span id="ea-mnui-fb-avg"><?php echo esc_html($easy_ea_avg_rating); ?></span>
                            <span class="ea-mnui-fb-stat-sub">/ 5</span>
                        </div>
                    </div>
                    <span class="ea-mnui-fb-stat-icon is-rating" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                            <path d="M12 3.5l2.65 5.37 5.93.86-4.29 4.18 1.01 5.9L12 17.02l-5.3 2.79 1.01-5.9L3.42 9.73l5.93-.86L12 3.5Z"></path>
                        </svg>
                    </span>
                </div>

                <div class="ea-mnui-fb-stat-card">
                    <div class="ea-mnui-fb-stat-content">
                        <div class="ea-mnui-fb-stat-label"><?php esc_html_e('Collection Status', 'easy-appointments'); ?></div>
                        <div class="ea-mnui-fb-stat-status">
                            <?php if ($easy_ea_is_enabled) : ?>
                                <span class="ea-mnui-badge ea-mnui-badge-working"><?php esc_html_e('Enabled', 'easy-appointments'); ?></span>
                            <?php else : ?>
                                <span class="ea-mnui-badge ea-mnui-badge-not-working"><?php esc_html_e('Disabled', 'easy-appointments'); ?></span>
                            <?php endif; ?>
                            <a class="ea-mnui-fb-settings-link" href="<?php echo esc_url($easy_ea_settings_url); ?>"><?php esc_html_e('Configure in General Settings', 'easy-appointments'); ?></a>
                        </div>
                    </div>
                    <span class="ea-mnui-fb-stat-icon <?php echo $easy_ea_is_enabled ? 'is-enabled' : 'is-disabled'; ?>" aria-hidden="true">
                        <?php if ($easy_ea_is_enabled) : ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                <polyline points="22 4 12 14.01 9 11.01"></polyline>
                            </svg>
                        <?php else : ?>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="15" y1="9" x2="9" y2="15"></line>
                                <line x1="9" y1="9" x2="15" y2="15"></line>
                            </svg>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <!-- Toolbar -->
            <div class="ea-mnui-toolbar">
                <label class="ea-mnui-select-all-label">
                    <input type="checkbox" id="ea-mnui-select-all">
                    <?php esc_html_e('Select All', 'easy-appointments'); ?>
                </label>

                <span id="ea-mnui-status-msg" class="ea-mnui-status-msg"></span>

                <div class="ea-mnui-toolbar-actions" style="margin-left: auto;">
                    <a href="#" class="ea-mnui-btn ea-mnui-btn-danger ea-mnui-delete-selected" style="display:none;">
                        <?php esc_html_e('Delete Selected', 'easy-appointments'); ?>
                    </a>
                </div>

                <form id="ea-mnui-fb-filter-form" class="ea-mnui-fb-toolbar-form" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                    <input type="hidden" name="page" value="easy_app_feedback">
                    <input type="hidden" name="sortBy" value="<?php echo esc_attr($easy_ea_sort_by); ?>">
                    <input type="hidden" name="sortDir" value="<?php echo esc_attr($easy_ea_sort_dir); ?>">
                    <input type="hidden" name="per_page" value="<?php echo esc_attr($easy_ea_per_page); ?>">

                    <div class="ea-mnui-fb-filter-wrap">
                        <label for="ea-fb-rating-filter"><?php esc_html_e('Filter by Rating:', 'easy-appointments'); ?></label>
                        <select id="ea-fb-rating-filter" name="rating" class="ea-mnui-fb-select">
                            <option value="0"><?php esc_html_e('All Ratings', 'easy-appointments'); ?></option>
                            <?php for ($easy_ea_r = 5; $easy_ea_r >= 1; $easy_ea_r--) : ?>
                                <option value="<?php echo esc_attr($easy_ea_r); ?>" <?php selected($easy_ea_rating_filter, $easy_ea_r); ?>>
                                    <?php
                                    /* translators: %d: star rating number */
                                    echo esc_html(sprintf(__('%d Star(s)', 'easy-appointments'), $easy_ea_r));
                                    ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="ea-mnui-search-wrap" style="margin-left: 0;">
                        <input type="text" id="ea-mnui-search" name="s" class="ea-mnui-search"
                            value="<?php echo esc_attr($easy_ea_search); ?>"
                            placeholder="<?php esc_attr_e('Search by customer, comment or booking', 'easy-appointments'); ?>">
                    </div>
                </form>
            </div>

            <!-- Table -->
            <div class="ea-mnui-table-wrap">
                <table class="ea-mnui-table">
                    <thead>
                        <tr>
                            <th class="ea-mnui-col-check"></th>
                            <th><a href="<?php echo esc_url($easy_ea_sort_url('id')); ?>" class="<?php echo $easy_ea_sort_by === 'id' ? 'ea-mnui-sort-active' : ''; ?>"><?php esc_html_e('Id', 'easy-appointments'); ?></a></th>
                            <th><a href="<?php echo esc_url($easy_ea_sort_url('rating')); ?>" class="<?php echo $easy_ea_sort_by === 'rating' ? 'ea-mnui-sort-active' : ''; ?>"><?php esc_html_e('Rating', 'easy-appointments'); ?></a></th>
                            <th><?php esc_html_e('Customer', 'easy-appointments'); ?></th>
                            <th><?php esc_html_e('Comment', 'easy-appointments'); ?></th>
                            <th><?php esc_html_e('Booking Details', 'easy-appointments'); ?></th>
                            <th><a href="<?php echo esc_url($easy_ea_sort_url('created')); ?>" class="<?php echo $easy_ea_sort_by === 'created' ? 'ea-mnui-sort-active' : ''; ?>"><?php esc_html_e('Date', 'easy-appointments'); ?></a></th>
                            <th class="ea-mnui-col-actions"><?php esc_html_e('Actions', 'easy-appointments'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="ea-mnui-rows">
                        <?php foreach ($easy_ea_rows as $easy_ea_fb) : ?>
                            <?php
                            $easy_ea_customer_name = !empty($easy_ea_fb->customer_name) ? $easy_ea_fb->customer_name : __('Guest', 'easy-appointments');
                            $easy_ea_comment_text  = isset($easy_ea_fb->comment) ? trim((string) $easy_ea_fb->comment) : '';
                            $easy_ea_booking_parts = array_filter(array($easy_ea_fb->service_name, $easy_ea_fb->worker_name, $easy_ea_fb->location_name));
                            ?>
                            <tr class="ea-mnui-row" data-feedback-row="<?php echo esc_attr($easy_ea_fb->id); ?>">
                                <td class="ea-mnui-col-check">
                                    <input type="checkbox" class="ea-mnui-row-check" data-id="<?php echo esc_attr($easy_ea_fb->id); ?>">
                                </td>
                                <td>#<?php echo esc_html($easy_ea_fb->id); ?></td>
                                <td>
                                    <span class="ea-mnui-fb-stars" title="<?php echo esc_attr($easy_ea_fb->rating . '/5'); ?>">
                                        <?php
                                        for ($easy_ea_i = 1; $easy_ea_i <= 5; $easy_ea_i++) {
                                            echo $easy_ea_i <= (int) $easy_ea_fb->rating ? '&#9733;' : '<span class="ea-mnui-fb-star-dim">&#9733;</span>';
                                        }
                                        ?>
                                        <span class="ea-mnui-fb-rating-score"><?php echo esc_html((int) $easy_ea_fb->rating . '/5'); ?></span>
                                    </span>
                                </td>
                                <td class="ea-mnui-col-name">
                                    <strong><?php echo esc_html($easy_ea_customer_name); ?></strong>
                                    <?php if (!empty($easy_ea_fb->customer_email)) : ?>
                                        <span class="ea-mnui-sub"><?php echo esc_html($easy_ea_fb->customer_email); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="ea-mnui-fb-comment">
                                    <?php if ($easy_ea_comment_text !== '') : ?>
                                        <div class="ea-mnui-fb-comment-text"><?php echo esc_html($easy_ea_comment_text); ?></div>
                                    <?php else : ?>
                                        <span class="ea-mnui-fb-no-comment"><?php esc_html_e('No comment', 'easy-appointments'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($easy_ea_fb->appointment_id)) : ?>
                                        <div class="ea-mnui-fb-booking-id"><?php echo esc_html(sprintf('#%d', (int) $easy_ea_fb->appointment_id)); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($easy_ea_booking_parts)) : ?>
                                        <div class="ea-mnui-sub"><?php echo esc_html(implode(' · ', $easy_ea_booking_parts)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="ea-mnui-fb-date"><?php echo esc_html($easy_ea_fb->created); ?></td>
                                <td class="ea-mnui-col-actions">
                                    <button type="button"
                                            class="ea-mnui-icon-btn ea-mnui-danger ea-mnui-delete"
                                            data-id="<?php echo esc_attr($easy_ea_fb->id); ?>"
                                            title="<?php esc_attr_e('Delete', 'easy-appointments'); ?>"
                                            aria-label="<?php esc_attr_e('Delete', 'easy-appointments'); ?>">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            <line x1="10" y1="11" x2="10" y2="17"></line>
                                            <line x1="14" y1="11" x2="14" y2="17"></line>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div id="ea-mnui-empty" class="ea-mnui-empty" <?php echo empty($easy_ea_rows) ? '' : 'style="display:none;"'; ?>>
                    <?php esc_html_e('No customer feedback found.', 'easy-appointments'); ?>
                </div>
            </div>

            <?php
            $easy_ea_range_start = $easy_ea_filtered_total > 0 ? (($easy_ea_paged - 1) * $easy_ea_per_page) + 1 : 0;
            $easy_ea_range_end   = $easy_ea_filtered_total > 0 ? min($easy_ea_filtered_total, $easy_ea_range_start + count($easy_ea_rows) - 1) : 0;
            $easy_ea_count_text  = '';
            if ($easy_ea_filtered_total === 1) {
                /* translators: %d: total feedback entries */
                $easy_ea_count_text = sprintf(__('Showing %d entry', 'easy-appointments'), 1);
            } elseif ($easy_ea_filtered_total > 1) {
                /* translators: 1: first item number, 2: last item number, 3: total feedback entries */
                $easy_ea_count_text = sprintf(__('Showing %1$d–%2$d of %3$d entries', 'easy-appointments'), $easy_ea_range_start, $easy_ea_range_end, $easy_ea_filtered_total);
            }
            ?>
            <div class="ea-mnui-pagination-container"<?php echo $easy_ea_filtered_total > 0 ? '' : ' style="display:none;"'; ?> data-paged="<?php echo esc_attr($easy_ea_paged); ?>" data-per-page="<?php echo esc_attr($easy_ea_per_page); ?>" data-total-records="<?php echo esc_attr($easy_ea_filtered_total); ?>">
                <?php if ($easy_ea_total_pages > 1) : ?>
                    <div id="ea-mnui-pagination" class="ea-mnui-pagination">
                        <?php
                        $easy_ea_page_url = function ($p) use ($easy_ea_base_args) {
                            return add_query_arg(array_merge($easy_ea_base_args, array('paged' => $p)), admin_url('admin.php'));
                        };

                        if ($easy_ea_paged <= 1) {
                            echo '<span class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn is-disabled" aria-disabled="true">&larr;</span>';
                        } else {
                            echo '<a class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn" href="' . esc_url($easy_ea_page_url($easy_ea_paged - 1)) . '" aria-label="' . esc_attr__('Previous page', 'easy-appointments') . '">&larr;</a>';
                        }

                        $easy_ea_items = array();
                        if ($easy_ea_total_pages <= 7) {
                            for ($easy_ea_i = 1; $easy_ea_i <= $easy_ea_total_pages; $easy_ea_i++) {
                                $easy_ea_items[] = $easy_ea_i;
                            }
                        } elseif ($easy_ea_paged <= 4) {
                            for ($easy_ea_i = 1; $easy_ea_i <= 5; $easy_ea_i++) {
                                $easy_ea_items[] = $easy_ea_i;
                            }
                            $easy_ea_items[] = '...';
                            $easy_ea_items[] = $easy_ea_total_pages;
                        } elseif ($easy_ea_paged >= $easy_ea_total_pages - 3) {
                            $easy_ea_items[] = 1;
                            $easy_ea_items[] = '...';
                            for ($easy_ea_i = $easy_ea_total_pages - 4; $easy_ea_i <= $easy_ea_total_pages; $easy_ea_i++) {
                                $easy_ea_items[] = $easy_ea_i;
                            }
                        } else {
                            $easy_ea_items[] = 1;
                            $easy_ea_items[] = '...';
                            for ($easy_ea_i = $easy_ea_paged - 1; $easy_ea_i <= $easy_ea_paged + 1; $easy_ea_i++) {
                                $easy_ea_items[] = $easy_ea_i;
                            }
                            $easy_ea_items[] = '...';
                            $easy_ea_items[] = $easy_ea_total_pages;
                        }

                        foreach ($easy_ea_items as $easy_ea_item) {
                            if ($easy_ea_item === '...') {
                                echo '<span class="ea-mnui-pagination-ellipsis">&hellip;</span>';
                            } elseif ($easy_ea_item === $easy_ea_paged) {
                                echo '<span class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn is-active" aria-current="page">' . esc_html($easy_ea_item) . '</span>';
                            } else {
                                echo '<a class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn" href="' . esc_url($easy_ea_page_url($easy_ea_item)) . '">' . esc_html($easy_ea_item) . '</a>';
                            }
                        }

                        if ($easy_ea_paged >= $easy_ea_total_pages) {
                            echo '<span class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn is-disabled" aria-disabled="true">&rarr;</span>';
                        } else {
                            echo '<a class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn" href="' . esc_url($easy_ea_page_url($easy_ea_paged + 1)) . '" aria-label="' . esc_attr__('Next page', 'easy-appointments') . '">&rarr;</a>';
                        }
                        ?>
                    </div>
                <?php else : ?>
                    <div id="ea-mnui-pagination" class="ea-mnui-pagination"></div>
                <?php endif; ?>
                <div class="ea-mnui-pagination-right">
                    <span id="ea-mnui-total-count" class="ea-mnui-total-count"><?php echo esc_html($easy_ea_count_text); ?></span>
                    <div class="ea-mnui-per-page">
                        <label for="ea-mnui-per-page-select"><?php esc_html_e('Per page:', 'easy-appointments'); ?></label>
                        <select id="ea-mnui-per-page-select">
                            <option value="10" <?php selected($easy_ea_per_page, 10); ?>>10</option>
                            <option value="25" <?php selected($easy_ea_per_page, 25); ?>>25</option>
                            <option value="50" <?php selected($easy_ea_per_page, 50); ?>>50</option>
                            <option value="100" <?php selected($easy_ea_per_page, 100); ?>>100</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Screen Loader -->
    <div id="ea-screen-loader"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
               background: rgba(255, 255, 255, 0.6); z-index: 999999;
               align-items: center; justify-content: center;">
        <div class="ea-loader" style="display: flex; flex-direction: column; align-items: center;">
            <img src="<?php echo esc_url(plugins_url('src/assets/img/loader.svg', dirname(dirname(__FILE__)))); ?>"
                alt="<?php esc_attr_e('Loading...', 'easy-appointments'); ?>" style="width: 60px; height: 60px; margin-bottom: 10px;">
            <div style="color: #333; font-size: 16px;"><?php esc_html_e('Updating Feedback...', 'easy-appointments'); ?></div>
        </div>
    </div>
</div>
<?php
