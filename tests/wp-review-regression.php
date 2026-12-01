<?php
// Run with: php tests/wp-review-regression.php

if (PHP_SAPI !== 'cli') {
    exit;
}

define('ABSPATH', __DIR__ . '/');
define('MINUTE_IN_SECONDS', 60);
require dirname(__DIR__) . '/xcloner-backup-and-restore/lib/Xcloner.php';

function expect($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

class TestRedirect extends RuntimeException {}
class TestRejected extends RuntimeException {}

function current_user_can($capability) { return $capability === 'manage_options' && $GLOBALS['is_admin']; }
function wp_get_session_token() { return $GLOBALS['session']; }
function get_option($name, $default = false) { return $GLOBALS['options'][$name] ?? $default; }
function update_option($name, $value) { $GLOBALS['options'][$name] = $value; }
function get_admin_url() { return 'https://example.test/wp-admin/'; }
function admin_url($path) { return get_admin_url() . $path; }
function wp_die($message, ...$args) { throw new TestRejected($message); }
function check_admin_referer($action)
{
    if ($action !== 'xcloner_onedrive_authorize' || !$GLOBALS['valid_nonce']) {
        throw new TestRejected('Invalid nonce');
    }
}
function wp_redirect($url) { throw new TestRedirect($url); }
function wp_unslash($value) { return stripslashes($value); }
function set_transient($name, $value, $ttl)
{
    $GLOBALS['states'][$name] = array($value, time() + $ttl);
    return true;
}
function get_transient($name)
{
    $state = $GLOBALS['states'][$name] ?? null;
    return $state && $state[1] > time() ? $state[0] : false;
}
function delete_transient($name)
{
    if (!isset($GLOBALS['states'][$name])) {
        return false;
    }
    unset($GLOBALS['states'][$name]);
    return true;
}
function wp_remote_post($url, $args)
{
    expect($url === 'https://login.microsoftonline.com/common/oauth2/v2.0/token', 'Unexpected token endpoint');
    $GLOBALS['requests'][] = $args['body'];
    return $GLOBALS['token_status'] === 200
        ? array('access_token' => 'test-access', 'refresh_token' => 'test-refresh', 'expires_in' => 3600)
        : array('error' => 'invalid_grant');
}
function wp_remote_retrieve_response_code($response) { return $GLOBALS['token_status']; }
function wp_remote_retrieve_body($response) { return json_encode($response); }
function __($value, $domain = '') { return $value; }
function esc_html__($value, $domain = '') { return esc_html($value); }
function esc_attr($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function esc_url($value) { return esc_attr($value); }
function plugin_dir_url($path) { return 'https://example.test/plugin/'; }
function get_admin_page_title() { return 'Restore'; }
function menu_page_url($page, $echo) { return admin_url('admin.php?page=' . $page); }
function is_ssl() { return true; }
function home_url() { return 'https://example.test'; }
function site_url() { return home_url(); }

class OneDriveTestXcloner extends \Watchfulli\XClonerCore\Xcloner
{
    public $notices = array();
    public function __construct() {}
    public function trigger_message($message, $status = 'error', $p1 = '', $p2 = '', $p3 = '')
    {
        $this->notices[] = $status;
    }
}

function start_authorization($xcloner)
{
    try {
        $xcloner->onedrive_authorize();
    } catch (TestRedirect $redirect) {
        $url = parse_url($redirect->getMessage());
        expect($url['scheme'] === 'https' && $url['host'] === 'login.microsoftonline.com', 'Unexpected authorization endpoint');
        parse_str($url['query'], $query);
        expect($query['redirect_uri'] === get_admin_url(), 'Keep the existing registered redirect URI');
        expect($query['client_id'] === get_option('xcloner_onedrive_client_id'), 'Use the saved client ID');
        return $query['state'];
    }
    throw new RuntimeException('Expected an authorization redirect');
}

$xcloner = new OneDriveTestXcloner();
$options = array(
    'xcloner_onedrive_enable' => true,
    'xcloner_onedrive_client_id' => 'test-client',
    'xcloner_onedrive_client_secret' => 'test-secret',
);
$requests = $states = array();
$session = 'test-session-a';
$pagenow = 'index.php';
$token_status = 200;
$is_admin = $valid_nonce = false;
foreach (array(array(false, true), array(true, false)) as list($is_admin, $valid_nonce)) {
    try {
        $xcloner->onedrive_authorize();
        throw new RuntimeException('Authorization initiation must require both privilege and nonce');
    } catch (TestRejected $e) {
        expect($states === array(), 'Rejected initiation must not issue a state');
    }
}

$is_admin = $valid_nonce = true;
$state = start_authorization($xcloner);
expect(preg_match('/\A[0-9a-f]{64}\z/', $state) === 1, 'Expected a random state');
foreach (array(null, array($state), str_repeat('0', 64)) as $invalid_state) {
    $_GET = array('code' => 'test-code', 'state' => $invalid_state);
    $xcloner->onedrive_auth_token();
}
$_GET = array('code' => 'test-code', 'state' => $state);
$session = 'test-session-b';
$xcloner->onedrive_auth_token();
$session = 'test-session-a';
$is_admin = false;
$xcloner->onedrive_auth_token();
$is_admin = true;
expect(!$requests, 'Unverified callbacks must not reach the provider');

$xcloner->onedrive_auth_token();
$xcloner->onedrive_auth_token();
expect(count($requests) === 1 && $requests[0]['grant_type'] === 'authorization_code', 'A valid state must work only once');
expect(get_option('xcloner_onedrive_access_token') === 'test-access', 'A successful exchange saves the token');

$state = start_authorization($xcloner);
foreach ($states as &$stored_state) {
    $stored_state[1] = time() - 1;
}
unset($stored_state);
$_GET['state'] = $state;
$xcloner->onedrive_auth_token();
expect(count($requests) === 1, 'Expired states must not reach the provider');

$_GET = array();
update_option('xcloner_onedrive_expires_in', 1);
$xcloner->onedrive_auth_token();
expect(count($requests) === 2 && $requests[1]['grant_type'] === 'refresh_token', 'Existing tokens refresh independently of OAuth state');
$expiry = get_option('xcloner_onedrive_expires_in');
$token_status = 400;
$_GET = array('code' => 'test-code', 'state' => start_authorization($xcloner));
$xcloner->onedrive_auth_token();
expect(get_option('xcloner_onedrive_expires_in') === $expiry && end($xcloner->notices) === 'error', 'A failed exchange must not update token options');

$_GET = array('page' => 'xcloner_restore_site_page');
$restore = new class {
    public function get_xcloner_container() { return $this; }
    public function get_xcloner_filesystem() { return $this; }
    public function get_xcloner_sanitization() { return $this; }
    public function __call($method, $args) { return null; }
    public function sanitize_input_as_string($value) { return $value; }
    public function get_latest_backups() { return array(array('basename' => 'backup "A&B".tar', 'size' => '1 < 2')); }
    public function render()
    {
        ob_start();
        include dirname(__DIR__) . '/xcloner-backup-and-restore/admin/partials/xcloner_restore_page.php';
        return ob_get_clean();
    }
};
$html = $restore->render();
expect(strpos($html, 'value="backup &quot;A&amp;B&quot;.tar"') !== false, 'Escape the backup filename in the option attribute');
expect(strpos($html, 'backup &quot;A&amp;B&quot;.tar (1 &lt; 2)') !== false, 'Escape filename and size in option text');

echo "WordPress review regression checks passed.\n";
