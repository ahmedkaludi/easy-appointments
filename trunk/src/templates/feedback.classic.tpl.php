<?php
// phpcs:disable Generic.PHP.DisallowAlternativePHPTags
defined('ABSPATH') || exit;

$easy_ea_rows          = isset($feedback_data['rows']) ? $feedback_data['rows'] : array();
$easy_ea_rating_filter = isset($feedback_data['rating_filter']) ? (int) $feedback_data['rating_filter'] : 0;
$easy_ea_search        = isset($feedback_data['search']) ? (string) $feedback_data['search'] : '';
$easy_ea_sort_by       = isset($feedback_data['sort_by']) ? (string) $feedback_data['sort_by'] : 'id';
$easy_ea_sort_dir      = isset($feedback_data['sort_dir']) ? (string) $feedback_data['sort_dir'] : 'DESC';
$easy_ea_paged         = isset($feedback_data['paged']) ? (int) $feedback_data['paged'] : 1;
$easy_ea_total_pages   = isset($feedback_data['total_pages']) ? (int) $feedback_data['total_pages'] : 1;
$easy_ea_is_enabled    = !empty($feedback_data['is_enabled']);
$easy_ea_settings_url  = isset($feedback_data['settings_url']) ? $feedback_data['settings_url'] : admin_url('admin.php?page=easy_app_settings');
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
<style>
    .ea-customer-card {
        background: #fff;
        border: 1px solid #e1e1e1;
        padding: 16px 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        margin-bottom: 16px;
    }

    .ea-fb-classic-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 16px;
    }

    .ea-fb-classic-stat-card {
        margin-bottom: 0;
    }

    .ea-fb-classic-stat-label {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #666;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .ea-fb-classic-stat-value {
        font-size: 24px;
        font-weight: 700;
        color: #222;
        line-height: 1.2;
    }

    .ea-fb-classic-badge-on {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        background: #dcfce7;
        color: #166534;
    }

    .ea-fb-classic-badge-off {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        background: #fee2e2;
        color: #991b1b;
    }

    .table-container {
        border: 1px solid #ddd;
        border-radius: 6px;
        overflow: hidden;
        background-color: #fff;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        font-family: 'Roboto', sans-serif;
    }

    table.custom-table {
        width: 100%;
        border-collapse: collapse;
    }

    table.custom-table thead {
        background-color: #f3f4ff;
    }

    table.custom-table thead th {
        text-align: left;
        padding: 12px 16px;
        font-weight: 600;
        font-size: 14px;
        color: #333;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        border-bottom: 1px solid #dcdef1;
    }

    table.custom-table thead th a {
        color: #333;
        text-decoration: none;
    }

    table.custom-table thead th a:hover,
    table.custom-table thead th a.ea-sort-active {
        color: #184f7c;
    }

    table.custom-table tbody tr {
        transition: background 0.2s ease-in-out;
        border-bottom: 1px solid #dcdef1;
    }

    table.custom-table tbody tr:hover {
        background-color: #f9f9f9;
    }

    table.custom-table td {
        padding: 16px 14px;
        font-size: 15px;
        color: #222;
        vertical-align: middle;
    }

    .ea_action-buttons {
        display: flex;
        gap: 20px;
        align-items: center;
        justify-content: center;
    }

    .ea_action-buttons i {
        font-size: 20px;
        cursor: pointer;
    }

    .ea_delete-btn {
        color: #dc3545;
    }

    .ea-fb-stars {
        color: #f59e0b;
        font-size: 16px;
        white-space: nowrap;
    }

    .ea-fb-stars-dim {
        color: #cbd5e1;
    }

    .ea-fb-comment-text {
        max-width: 340px;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .ea-fb-sub {
        display: block;
        font-size: 12px;
        color: #666;
        margin-top: 2px;
    }

    .ea-fb-classic-notice {
        margin-left: 10px;
        font-style: italic;
        color: #555;
    }

    @media (max-width: 782px) {
        .ea-fb-classic-stats {
            grid-template-columns: 1fr;
        }
    }
</style>

<div id="ea-classic-feedback-app">
    <div class="wrap">
        <h2><?php esc_html_e('Customer Feedback', 'easy-appointments'); ?></h2>
        <br>

        <div class="ea-fb-classic-stats">
            <div class="ea-customer-card ea-fb-classic-stat-card">
                <div class="ea-fb-classic-stat-label"><?php esc_html_e('Total Feedback', 'easy-appointments'); ?></div>
                <div class="ea-fb-classic-stat-value" id="ea-mnui-fb-total"><?php echo esc_html($easy_ea_total_count); ?></div>
            </div>
            <div class="ea-customer-card ea-fb-classic-stat-card">
                <div class="ea-fb-classic-stat-label"><?php esc_html_e('Average Rating', 'easy-appointments'); ?></div>
                <div class="ea-fb-classic-stat-value"><span id="ea-mnui-fb-avg"><?php echo esc_html($easy_ea_avg_rating); ?></span> / 5</div>
            </div>
            <div class="ea-customer-card ea-fb-classic-stat-card">
                <div class="ea-fb-classic-stat-label"><?php esc_html_e('Collection Status', 'easy-appointments'); ?></div>
                <div>
                    <?php if ($easy_ea_is_enabled) : ?>
                        <span class="ea-fb-classic-badge-on"><?php esc_html_e('Enabled', 'easy-appointments'); ?></span>
                    <?php else : ?>
                        <span class="ea-fb-classic-badge-off"><?php esc_html_e('Disabled', 'easy-appointments'); ?></span>
                    <?php endif; ?>
                    <span class="ea-fb-sub" style="margin-top: 6px;">
                        <a href="<?php echo esc_url($easy_ea_settings_url); ?>"><?php esc_html_e('Configure in General Settings', 'easy-appointments'); ?></a>
                    </span>
                </div>
            </div>
        </div>

        <form id="ea-mnui-fb-filter-form" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
            <input type="hidden" name="page" value="easy_app_feedback">
            <input type="hidden" name="sortBy" value="<?php echo esc_attr($easy_ea_sort_by); ?>">
            <input type="hidden" name="sortDir" value="<?php echo esc_attr($easy_ea_sort_dir); ?>">
            <table class="filter-part wp-filter" style="padding: 10px;">
                <tbody>
                    <tr>
                        <td class="filter-label">
                            <label for="ea-fb-rating-filter"><strong><?php esc_html_e('Filter by Rating:', 'easy-appointments'); ?></strong></label>
                            <select id="ea-fb-rating-filter" name="rating">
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
                            &nbsp;&nbsp;
                            <label for="ea-mnui-search"><strong><?php esc_html_e('Search', 'easy-appointments'); ?> :</strong></label>
                            <input id="ea-mnui-search" type="text" name="s" value="<?php echo esc_attr($easy_ea_search); ?>" placeholder="<?php esc_attr_e('Search by customer, comment or booking', 'easy-appointments'); ?>">
                            <button type="submit" id="ea-search-button" style="top:0px;" class="add-new-h2" title="<?php esc_attr_e('Search', 'easy-appointments'); ?>"><i class="fa fa-search"></i></button>
                        </td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </form>

        <div>
            <a href="<?php echo esc_url($easy_ea_settings_url); ?>" class="button">
                <i class="fa fa-cog"></i>
                <?php esc_html_e('Feedback Settings', 'easy-appointments'); ?>
            </a>
            &nbsp;
            <button type="button" class="button ea-mnui-delete-selected" id="ea-fb-delete-selected" style="display:none; top:5px; border: 1px solid rgb(214, 54, 56); color: rgb(214, 54, 56);">
                <i class="fa fa-trash"></i> <?php esc_html_e('Delete Selected', 'easy-appointments'); ?>
            </button>
            <span id="ea-mnui-status-msg" class="ea-fb-classic-notice"></span>
        </div>
    </div>

    <div class="wrap">
        <div class="table-container">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th width="36px"><input type="checkbox" id="ea-mnui-select-all"></th>
                        <th width="80px"><a href="<?php echo esc_url($easy_ea_sort_url('id')); ?>" class="<?php echo $easy_ea_sort_by === 'id' ? 'ea-sort-active' : ''; ?>"><?php esc_html_e('ID', 'easy-appointments'); ?></a></th>
                        <th><a href="<?php echo esc_url($easy_ea_sort_url('rating')); ?>" class="<?php echo $easy_ea_sort_by === 'rating' ? 'ea-sort-active' : ''; ?>"><?php esc_html_e('Rating', 'easy-appointments'); ?></a></th>
                        <th><?php esc_html_e('Customer', 'easy-appointments'); ?></th>
                        <th><?php esc_html_e('Comment', 'easy-appointments'); ?></th>
                        <th><?php esc_html_e('Booking Details', 'easy-appointments'); ?></th>
                        <th><a href="<?php echo esc_url($easy_ea_sort_url('created')); ?>" class="<?php echo $easy_ea_sort_by === 'created' ? 'ea-sort-active' : ''; ?>"><?php esc_html_e('Date', 'easy-appointments'); ?></a></th>
                        <th width="90px" style="text-align:center;"><?php esc_html_e('Action', 'easy-appointments'); ?></th>
                    </tr>
                </thead>
                <tbody id="ea-mnui-rows">
                    <?php if (empty($easy_ea_rows)) : ?>
                        <tr id="ea-fb-empty-row">
                            <td colspan="8"><?php esc_html_e('No customer feedback found.', 'easy-appointments'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($easy_ea_rows as $easy_ea_fb) : ?>
                            <?php
                            $easy_ea_customer_name = !empty($easy_ea_fb->customer_name) ? $easy_ea_fb->customer_name : __('Guest', 'easy-appointments');
                            $easy_ea_comment_text  = isset($easy_ea_fb->comment) ? trim((string) $easy_ea_fb->comment) : '';
                            $easy_ea_booking_parts = array_filter(array($easy_ea_fb->service_name, $easy_ea_fb->worker_name, $easy_ea_fb->location_name));
                            ?>
                            <tr class="ea-mnui-row" data-feedback-row="<?php echo esc_attr($easy_ea_fb->id); ?>">
                                <td><input type="checkbox" class="ea-mnui-row-check" data-id="<?php echo esc_attr($easy_ea_fb->id); ?>"></td>
                                <td>#<?php echo esc_html($easy_ea_fb->id); ?></td>
                                <td>
                                    <span class="ea-fb-stars" title="<?php echo esc_attr($easy_ea_fb->rating . '/5'); ?>">
                                        <?php
                                        for ($easy_ea_i = 1; $easy_ea_i <= 5; $easy_ea_i++) {
                                            echo $easy_ea_i <= (int) $easy_ea_fb->rating ? '&#9733;' : '<span class="ea-fb-stars-dim">&#9733;</span>';
                                        }
                                        ?>
                                    </span>
                                    <span class="ea-fb-sub"><?php echo esc_html((int) $easy_ea_fb->rating . '/5'); ?></span>
                                </td>
                                <td>
                                    <strong><?php echo esc_html($easy_ea_customer_name); ?></strong>
                                    <?php if (!empty($easy_ea_fb->customer_email)) : ?>
                                        <span class="ea-fb-sub"><?php echo esc_html($easy_ea_fb->customer_email); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($easy_ea_comment_text !== '') : ?>
                                        <div class="ea-fb-comment-text"><?php echo esc_html($easy_ea_comment_text); ?></div>
                                    <?php else : ?>
                                        <em style="color:#888;"><?php esc_html_e('No comment', 'easy-appointments'); ?></em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($easy_ea_fb->appointment_id)) : ?>
                                        <strong><?php echo esc_html(sprintf('#%d', (int) $easy_ea_fb->appointment_id)); ?></strong>
                                    <?php endif; ?>
                                    <?php if (!empty($easy_ea_booking_parts)) : ?>
                                        <span class="ea-fb-sub"><?php echo esc_html(implode(' · ', $easy_ea_booking_parts)); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html($easy_ea_fb->created); ?></td>
                                <td>
                                    <div class="ea_action-buttons">
                                        <i data-id="<?php echo esc_attr($easy_ea_fb->id); ?>" class="fa fa-trash ea_delete-btn ea-mnui-delete" title="<?php esc_attr_e('Delete', 'easy-appointments'); ?>"></i>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="ea-mnui-pagination" style="margin-top: 15px;">
            <?php if ($easy_ea_total_pages > 1) : ?>
                <?php
                for ($easy_ea_p = 1; $easy_ea_p <= $easy_ea_total_pages; $easy_ea_p++) {
                    $easy_ea_url = add_query_arg(array_merge($easy_ea_base_args, array('paged' => $easy_ea_p)), admin_url('admin.php'));
                    if ($easy_ea_p === $easy_ea_paged) {
                        echo '<button type="button" class="button page-btn" disabled>' . esc_html($easy_ea_p) . '</button> ';
                    } else {
                        echo '<a class="button page-btn" href="' . esc_url($easy_ea_url) . '">' . esc_html($easy_ea_p) . '</a> ';
                    }
                }
                ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="ea-screen-loader"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
               background: rgba(255, 255, 255, 0.6); z-index: 10000;
               align-items: center; justify-content: center;">
        <div class="ea-loader" style="display: flex; flex-direction: column; align-items: center;">
            <img src="<?php echo esc_url(plugins_url('assets/img/loader.svg', dirname(__FILE__))); ?>"
                alt="<?php esc_attr_e('Loading...', 'easy-appointments'); ?>" style="width: 60px; height: 60px; margin-bottom: 10px;">
            <div style="color: #333; font-size: 16px;"><?php esc_html_e('Updating Feedback...', 'easy-appointments'); ?></div>
        </div>
    </div>
</div>
<?php
// phpcs:enable Generic.PHP.DisallowAlternativePHPTags
