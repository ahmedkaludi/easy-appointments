<?php
// phpcs:disable Generic.PHP.DisallowAlternativePHPTags
defined( 'ABSPATH' ) || exit;
?>
<div class="error error-warning">
    <p>
        <strong><?php esc_html_e('EasyAppointments Error Message', 'easy-appointments'); ?></strong>.
        <?php esc_html_e('You have APS tags turned on inside yours PHP settings. Please turn it off before you continue with using EasyAppointments. ASP tags are deprecated option and it is removed in latest version of PHP (7.0). More details on', 'easy-appointments'); ?>
        <a href="https://easy-appointments.com/faq/#blank-admin-pages" target="_blank"><?php esc_html_e('LINK', 'easy-appointments'); ?></a>
    </p>
</div>
<?php
// phpcs:enable Generic.PHP.DisallowAlternativePHPTags
?>
