<?php
// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

global $wpdb;
$feedback_table  = $wpdb->prefix . 'ea_feedback';
$charset_collate = $wpdb->get_charset_collate();

// Ensure table exists before querying
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $feedback_table)) !== $feedback_table) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS {$feedback_table} (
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
        ) {$charset_collate}"
    );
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
$paged    = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1;
$per_page = 20;
$offset   = ($paged - 1) * $per_page;

// Stats summary
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$stats = $wpdb->get_row("SELECT COUNT(*) AS total_count, COALESCE(AVG(rating), 0) AS avg_rating FROM {$feedback_table}");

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

$count_sql = "SELECT COUNT(*) FROM {$feedback_table} f {$joins_sql} {$where_sql}";
if (!empty($where_args)) {
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
    $count_sql = $wpdb->prepare($count_sql, $where_args);
}
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
$filtered_total = (int) $wpdb->get_var($count_sql);
$total_pages    = max(1, (int) ceil($filtered_total / $per_page));
if ($paged > $total_pages) {
    $paged  = $total_pages;
    $offset = ($paged - 1) * $per_page;
}

$list_sql = "SELECT f.*, s.name AS service_name, w.name AS worker_name, l.name AS location_name
    FROM {$feedback_table} f
    {$joins_sql}
    {$where_sql}
    ORDER BY {$order_column} {$sort_dir}
    LIMIT %d OFFSET %d";
$query_args = array_merge($where_args, array($per_page, $offset));
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
$rows = $wpdb->get_results($wpdb->prepare($list_sql, $query_args));

$is_enabled    = ($this->options->get_option_value('feedback.enabled', '0') === '1');
$settings_slug = (class_exists('EA_UI_Switcher') && EA_UI_Switcher::is_new_ui()) ? 'easy_app_settings_new' : 'easy_app_settings';
$settings_url  = admin_url('admin.php?page=' . $settings_slug);
$total_count   = (int) ($stats ? $stats->total_count : 0);
$avg_rating    = number_format((float) ($stats ? $stats->avg_rating : 0), 1);

$base_args = array(
    'page'    => 'easy_app_feedback',
    'rating'  => $rating_filter,
    's'       => $search,
    'sortBy'  => $sort_by,
    'sortDir' => $sort_dir,
);

$ea_sort_url = function ($key) use ($base_args, $sort_by, $sort_dir) {
    $next_dir = ($sort_by === $key && $sort_dir === 'DESC') ? 'ASC' : 'DESC';
    return add_query_arg(
        array_merge($base_args, array('sortBy' => $key, 'sortDir' => $next_dir, 'paged' => 1)),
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
                <a href="<?php echo esc_url($settings_url); ?>" class="ea-mnui-btn ea-mnui-btn-ghost">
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
                        <div class="ea-mnui-fb-stat-value" id="ea-mnui-fb-total"><?php echo esc_html($total_count); ?></div>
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
                            <span id="ea-mnui-fb-avg"><?php echo esc_html($avg_rating); ?></span>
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
                            <?php if ($is_enabled) : ?>
                                <span class="ea-mnui-badge ea-mnui-badge-working"><?php esc_html_e('Enabled', 'easy-appointments'); ?></span>
                            <?php else : ?>
                                <span class="ea-mnui-badge ea-mnui-badge-not-working"><?php esc_html_e('Disabled', 'easy-appointments'); ?></span>
                            <?php endif; ?>
                            <a class="ea-mnui-fb-settings-link" href="<?php echo esc_url($settings_url); ?>"><?php esc_html_e('Configure in General Settings', 'easy-appointments'); ?></a>
                        </div>
                    </div>
                    <span class="ea-mnui-fb-stat-icon <?php echo $is_enabled ? 'is-enabled' : 'is-disabled'; ?>" aria-hidden="true">
                        <?php if ($is_enabled) : ?>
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
                    <input type="hidden" name="sortBy" value="<?php echo esc_attr($sort_by); ?>">
                    <input type="hidden" name="sortDir" value="<?php echo esc_attr($sort_dir); ?>">

                    <div class="ea-mnui-fb-filter-wrap">
                        <label for="ea-fb-rating-filter"><?php esc_html_e('Filter by Rating:', 'easy-appointments'); ?></label>
                        <select id="ea-fb-rating-filter" name="rating" class="ea-mnui-fb-select">
                            <option value="0"><?php esc_html_e('All Ratings', 'easy-appointments'); ?></option>
                            <?php for ($r = 5; $r >= 1; $r--) : ?>
                                <option value="<?php echo esc_attr($r); ?>" <?php selected($rating_filter, $r); ?>>
                                    <?php
                                    /* translators: %d: star rating number */
                                    echo esc_html(sprintf(__('%d Star(s)', 'easy-appointments'), $r));
                                    ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="ea-mnui-search-wrap" style="margin-left: 0;">
                        <input type="text" id="ea-mnui-search" name="s" class="ea-mnui-search"
                            value="<?php echo esc_attr($search); ?>"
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
                            <th><a href="<?php echo esc_url($ea_sort_url('id')); ?>" class="<?php echo $sort_by === 'id' ? 'ea-mnui-sort-active' : ''; ?>"><?php esc_html_e('Id', 'easy-appointments'); ?></a></th>
                            <th><a href="<?php echo esc_url($ea_sort_url('rating')); ?>" class="<?php echo $sort_by === 'rating' ? 'ea-mnui-sort-active' : ''; ?>"><?php esc_html_e('Rating', 'easy-appointments'); ?></a></th>
                            <th><?php esc_html_e('Customer', 'easy-appointments'); ?></th>
                            <th><?php esc_html_e('Comment', 'easy-appointments'); ?></th>
                            <th><?php esc_html_e('Booking Details', 'easy-appointments'); ?></th>
                            <th><a href="<?php echo esc_url($ea_sort_url('created')); ?>" class="<?php echo $sort_by === 'created' ? 'ea-mnui-sort-active' : ''; ?>"><?php esc_html_e('Date', 'easy-appointments'); ?></a></th>
                            <th class="ea-mnui-col-actions"><?php esc_html_e('Actions', 'easy-appointments'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="ea-mnui-rows">
                        <?php foreach ($rows as $fb) : ?>
                            <?php
                            $customer_name = !empty($fb->customer_name) ? $fb->customer_name : __('Guest', 'easy-appointments');
                            $comment_text  = isset($fb->comment) ? trim((string) $fb->comment) : '';
                            $booking_parts = array_filter(array($fb->service_name, $fb->worker_name, $fb->location_name));
                            ?>
                            <tr class="ea-mnui-row" data-feedback-row="<?php echo esc_attr($fb->id); ?>">
                                <td class="ea-mnui-col-check">
                                    <input type="checkbox" class="ea-mnui-row-check" data-id="<?php echo esc_attr($fb->id); ?>">
                                </td>
                                <td>#<?php echo esc_html($fb->id); ?></td>
                                <td>
                                    <span class="ea-mnui-fb-stars" title="<?php echo esc_attr($fb->rating . '/5'); ?>">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo $i <= (int) $fb->rating ? '&#9733;' : '<span class="ea-mnui-fb-star-dim">&#9733;</span>';
                                        }
                                        ?>
                                        <span class="ea-mnui-fb-rating-score"><?php echo esc_html((int) $fb->rating . '/5'); ?></span>
                                    </span>
                                </td>
                                <td class="ea-mnui-col-name">
                                    <strong><?php echo esc_html($customer_name); ?></strong>
                                    <?php if (!empty($fb->customer_email)) : ?>
                                        <span class="ea-mnui-sub"><?php echo esc_html($fb->customer_email); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="ea-mnui-fb-comment">
                                    <?php if ($comment_text !== '') : ?>
                                        <div class="ea-mnui-fb-comment-text"><?php echo esc_html($comment_text); ?></div>
                                    <?php else : ?>
                                        <span class="ea-mnui-fb-no-comment"><?php esc_html_e('No comment', 'easy-appointments'); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($fb->appointment_id)) : ?>
                                        <div class="ea-mnui-fb-booking-id"><?php echo esc_html(sprintf('#%d', (int) $fb->appointment_id)); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($booking_parts)) : ?>
                                        <div class="ea-mnui-sub"><?php echo esc_html(implode(' · ', $booking_parts)); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="ea-mnui-fb-date"><?php echo esc_html($fb->created); ?></td>
                                <td class="ea-mnui-col-actions">
                                    <button type="button"
                                            class="ea-mnui-icon-btn ea-mnui-danger ea-mnui-delete"
                                            data-id="<?php echo esc_attr($fb->id); ?>"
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
                <div id="ea-mnui-empty" class="ea-mnui-empty" <?php echo empty($rows) ? '' : 'style="display:none;"'; ?>>
                    <?php esc_html_e('No customer feedback found.', 'easy-appointments'); ?>
                </div>
            </div>

            <?php if ($total_pages > 1) : ?>
                <div id="ea-mnui-pagination" class="ea-mnui-pagination">
                    <?php
                    $ea_page_url = function ($p) use ($base_args) {
                        return add_query_arg(array_merge($base_args, array('paged' => $p)), admin_url('admin.php'));
                    };

                    if ($paged <= 1) {
                        echo '<span class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn is-disabled" aria-disabled="true">&larr;</span>';
                    } else {
                        echo '<a class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn" href="' . esc_url($ea_page_url($paged - 1)) . '" aria-label="' . esc_attr__('Previous page', 'easy-appointments') . '">&larr;</a>';
                    }

                    $items = array();
                    if ($total_pages <= 7) {
                        for ($i = 1; $i <= $total_pages; $i++) {
                            $items[] = $i;
                        }
                    } elseif ($paged <= 4) {
                        for ($i = 1; $i <= 5; $i++) {
                            $items[] = $i;
                        }
                        $items[] = '...';
                        $items[] = $total_pages;
                    } elseif ($paged >= $total_pages - 3) {
                        $items[] = 1;
                        $items[] = '...';
                        for ($i = $total_pages - 4; $i <= $total_pages; $i++) {
                            $items[] = $i;
                        }
                    } else {
                        $items[] = 1;
                        $items[] = '...';
                        for ($i = $paged - 1; $i <= $paged + 1; $i++) {
                            $items[] = $i;
                        }
                        $items[] = '...';
                        $items[] = $total_pages;
                    }

                    foreach ($items as $item) {
                        if ($item === '...') {
                            echo '<span class="ea-mnui-pagination-ellipsis">&hellip;</span>';
                        } elseif ($item === $paged) {
                            echo '<span class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn is-active" aria-current="page">' . esc_html($item) . '</span>';
                        } else {
                            echo '<a class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn" href="' . esc_url($ea_page_url($item)) . '">' . esc_html($item) . '</a>';
                        }
                    }

                    if ($paged >= $total_pages) {
                        echo '<span class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn is-disabled" aria-disabled="true">&rarr;</span>';
                    } else {
                        echo '<a class="ea-mnui-btn ea-mnui-btn-ghost ea-mnui-page-btn" href="' . esc_url($ea_page_url($paged + 1)) . '" aria-label="' . esc_attr__('Next page', 'easy-appointments') . '">&rarr;</a>';
                    }
                    ?>
                </div>
            <?php else : ?>
                <div id="ea-mnui-pagination" class="ea-mnui-pagination"></div>
            <?php endif; ?>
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
