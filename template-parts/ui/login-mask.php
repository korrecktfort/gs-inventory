<?php
$title = trim((string) ($args['title'] ?? ''));

// Build the redirect from scheme+host+REQUEST_URI directly (not home_url() + path),
// since REQUEST_URI already includes any subdirectory/proxy path prefix and
// concatenating it onto home_url() would duplicate that prefix and 404.
$scheme = is_ssl() ? 'https://' : 'http://';
$host = isset($_SERVER['HTTP_HOST']) ? wp_unslash($_SERVER['HTTP_HOST']) : wp_parse_url(home_url(), PHP_URL_HOST);
$request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/';

$redirect_target = wp_validate_redirect($scheme . $host . $request_uri, home_url('/'));
?>

<main class="gs-login-mask-page">
    <section class="gs-login-mask border">
        <h1 class="gs-login-mask-title">
            <?php if ($title !== '') : ?>
                <?php echo esc_html($title); ?>
            <?php else : ?>
                Please sign in
            <?php endif; ?>
        </h1>
        <p class="gs-login-mask-text">You need to be logged in to access this page.</p>
        <?php
        wp_login_form([
            'redirect' => $redirect_target,
            'label_username' => __('Username'),
            'label_password' => __('Password'),
            'label_remember' => __('Remember Me'),
            'label_log_in' => __('Log In'),
            'remember' => true,
        ]);
        ?>
    </section>
</main>