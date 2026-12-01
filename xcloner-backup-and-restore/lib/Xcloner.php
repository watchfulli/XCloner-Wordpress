<?php

namespace Watchfulli\XClonerCore;

if ( ! defined( 'ABSPATH' ) ) exit;


use Exception;
use stdClass;
use Xcloner_Admin;

/**
 * XCloner - Backup and Restore backup plugin for Wordpress
 *
 * class-xcloner.php
 * @author Liuta Ovidiu <info@thinkovi.com>
 *
 *        This program is free software; you can redistribute it and/or modify
 *        it under the terms of the GNU General Public License as published by
 *        the Free Software Foundation; either version 2 of the License, or
 *        (at your option) any later version.
 *
 *        This program is distributed in the hope that it will be useful,
 *        but WITHOUT ANY WARRANTY; without even the implied warranty of
 *        MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *        GNU General Public License for more details.
 *
 *        You should have received a copy of the GNU General Public License
 *        along with this program; if not, write to the Free Software
 *        Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston,
 *        MA 02110-1301, USA.
 *
 * @link https://github.com/ovidiul/XCloner-Wordpress
 *
 * @modified 7/31/18 3:29 PM
 *
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    Xcloner
 * @subpackage Xcloner/includes
 * @author     Liuta Ovidiu <info@thinkovi.com>
 * @link       https://watchful.net
 *
 *
 */
class Xcloner
{
    const PLUGIN_NAME = 'xcloner';

    /** @var Xcloner_Settings  */
    private $xcloner_settings;
    /** @var Xcloner_Loader  */
    private $xcloner_loader;
    /** @var Xcloner_Api  */
    private $xcloner_api;
    /** @var Xcloner_Logger  */
    private $xcloner_logger;
    /** @var Xcloner_Sanitization  */
    private $xcloner_sanitization;
    /** @var Xcloner_Requirements  */
    private $xcloner_requirements;
    /** @var Xcloner_Filesystem  */
    private $xcloner_filesystem;
    /** @var Xcloner_Archive  */
    private $archive_system;
    /** @var Xcloner_Database  */
    private $xcloner_database;
    /** @var Xcloner_Scheduler  */
    private $xcloner_scheduler;
    /** @var Xcloner_Remote_Storage */
    private $xcloner_remote_storage;
    /** @var Xcloner_File_Transfer  */
    private $xcloner_file_transfer;
    /** @var Xcloner_Encryption  */
    private $xcloner_encryption;
    /** @var Xcloner_Admin  */
    private $xcloner_admin;
    /** @var Xcloner_Restore  */
    private $xcloner_restore;

    /**
     * @throws Exception
     */
    public function __construct($hash = null)
    {
        $this->xcloner_sanitization = new Xcloner_Sanitization();
        $this->xcloner_settings = new Xcloner_Settings($this);
        $hash = $hash ?? $this->get_hash_from_request();
        if ($hash) {
            $this->xcloner_settings->set_hash($hash);
        }

        $this->xcloner_logger = new Xcloner_Logger($this, "xcloner_api");
        $this->xcloner_loader = new Xcloner_Loader($this);
        $this->xcloner_requirements = new Xcloner_Requirements($this);
        $this->xcloner_filesystem = new Xcloner_Filesystem($this);
        $this->archive_system = new Xcloner_Archive($this);
        $this->xcloner_database = new Xcloner_Database($this);
        $this->xcloner_scheduler = new Xcloner_Scheduler($this);
        $this->xcloner_remote_storage = new Xcloner_Remote_Storage($this);
        $this->xcloner_file_transfer = new Xcloner_File_Transfer($this);
        $this->xcloner_encryption = new Xcloner_Encryption($this);
        $this->xcloner_api = new Xcloner_Api($this);
        $this->xcloner_restore = new Xcloner_Restore($this);

        if (!class_exists('Xcloner_Admin') && defined('XCLONER_PLUGIN_DIR')) {
            require_once XCLONER_PLUGIN_DIR . '/admin/class-xcloner-admin.php';
        }

        $this->xcloner_admin = new Xcloner_Admin($this);
    }

    private function get_hash_from_request()
    {
        try {
            $this->check_access();
        } catch (Exception $e) {
            return null;
        }

        if (!isset($_POST['hash'])) {
            return null;
        }

        return $this->xcloner_sanitization->sanitize_input_as_string($_POST['hash']) ?: null;
    }

    /**
     * Checks API access
     * @throws Exception
     */
    public function check_access()
    {
        require_once( ABSPATH . '/wp-includes/pluggable.php' );

        if (!function_exists('wp_verify_nonce')) {
            throw new Exception("wp_verify_nonce function not found");
        }

        $nonce = $_POST['_wpnonce'] ?? $_GET['_wpnonce'] ?? null;
        if (!is_string($nonce) || !wp_verify_nonce(sanitize_text_field(wp_unslash($nonce)), 'xcloner-api-nonce')) {
            throw new Exception("Invalid nonce, please try again by refreshing the page!");
        }

        if (!function_exists('current_user_can')) {
            throw new Exception("current_user_can function not found");
        }

        if (!current_user_can('manage_options')) {
            throw new Exception("Access denied!");
        }
    }

    public function get_xcloner_loader()
    {
        return $this->xcloner_loader;
    }

    public function get_xcloner_settings()
    {
        return $this->xcloner_settings;
    }

    public function get_xcloner_api()
    {
        return $this->xcloner_api;
    }

    public function get_xcloner_logger()
    {
        return $this->xcloner_logger;
    }

    public function get_xcloner_sanitization()
    {
        return $this->xcloner_sanitization;
    }

    public function get_xcloner_requirements()
    {
        return $this->xcloner_requirements;
    }

    public function get_xcloner_filesystem()
    {
        return $this->xcloner_filesystem;
    }

    public function get_archive_system()
    {
        return $this->archive_system;
    }

    public function get_xcloner_database()
    {
        return $this->xcloner_database;
    }

    public function get_xcloner_scheduler()
    {
        return $this->xcloner_scheduler;
    }

    public function get_xcloner_remote_storage()
    {
        return $this->xcloner_remote_storage;
    }

    public function get_xcloner_file_transfer()
    {
        return $this->xcloner_file_transfer;
    }

    public function get_xcloner_encryption()
    {
        return $this->xcloner_encryption;
    }

    public function get_xcloner_admin()
    {
        return $this->xcloner_admin;
    }


    /**
     * Define the core functionality of the plugin.
     *
     * Set the plugin name and the plugin version that can be used throughout the plugin.
     * Load the dependencies, define the locale, and set the hooks for the admin area and
     * the public-facing side of the site.
     *
     * @throws Exception
     * @since    1.0.0
     */
    public function init()
    {
        $this->log_php_errors();

        $this->set_locale();
        $this->define_admin_hooks();

        $this->define_admin_menu();
        $this->define_plugin_settings();

        $this->define_ajax_hooks();
        $this->define_cron_hooks();
    }

    public function log_php_errors()
    {
        register_shutdown_function(array($this, 'exception_handler'));
    }

    /**
     * Dynamic get of class methods get_
     * @param $property
     * @param $args
     * @return mixed
     */
    public function __call($property, $args)
    {
        $property = str_replace("get_", "", $property);

        if (property_exists($this, $property)) {
            return $this->$property;
        }
    }

    /**
     * Generate a random string of indicated length $length
     *
     * @param int $length
     * @return string
     */
    public function randomString($length = 6)
    {
        $str = "";
        $characters = array_merge(range('A', 'Z'), range('a', 'z'), range('0', '9'));
        $max = count($characters) - 1;
        for ($i = 0; $i < $length; $i++) {
            $rand = wp_rand(0, $max);
            $str .= $characters[$rand];
        }
        return $str;
    }

    /**
     * @throws Exception
     */
    public function check_dependencies()
    {
        $configured_storage_path = get_option('xcloner_store_path');
        $backup_storage_path = $this->xcloner_settings->resolve_backup_storage_path($configured_storage_path);

        if (!$backup_storage_path) {
            $backup_storage_path = realpath(__DIR__ . DS . ".." . DS . ".." . DS . "..") . DS . "backups-" . $this->randomString('5') . DS;
        }

        if (!is_dir($backup_storage_path)) {
            if (!@mkdir($backup_storage_path)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
                $message = sprintf(
                    /* translators: %1$s is a value */
                    __('Unable to create the Backup Storage Location Folder %1$s. Check the path and permissions. The configured storage location has not been changed.', 'xcloner-backup-and-restore'),
                    $backup_storage_path
                );
                throw new Exception($message); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped in the admin notice at the point of output.
            }
        }
        if (!is_writable($backup_storage_path)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
            $message = sprintf(
                /* translators: %1$s is a value */
                __('Unable to write to the Backup Storage Location Folder %1$s. Check the path and permissions. The configured storage location has not been changed.', 'xcloner-backup-and-restore'),
                $backup_storage_path
            );
            throw new Exception($message); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped in the admin notice at the point of output.
        }

        // Only initialize an empty configuration; never replace a configured path.
        if (!$configured_storage_path) {
            update_option("xcloner_store_path", $backup_storage_path);
        }
    }

    /**
     * @throws Exception
     */
    public function trigger_message($message, $status = "error", $message_param1 = "", $message_param2 = "", $message_param3 = "")
    {
        $message = sprintf(__($message), $message_param1, $message_param2, $message_param3); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.MissingArgDomain
        add_action('xcloner_admin_notices', array($this, "trigger_message_notice"), 10, 2);
        do_action('xcloner_admin_notices', $message, $status);

        if (defined('XCLONER_STANDALONE_MODE') && XCLONER_STANDALONE_MODE) {
            throw new Exception($message); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    public function trigger_message_notice($message, $status = "success")
    {
        ?>
        <div class="notice notice-<?php echo esc_attr($status) ?> is-dismissible">
            <p><?php echo wp_kses_post($message); ?></p>
        </div>
        <?php
    }

    /**
     * Define the locale for this plugin for internationalization.
     *
     * Uses the Xcloner_i18n class in order to set the domain and to register the hook
     * with WordPress.
     *
     * @since    1.0.0
     * @access   private
     */
    private function set_locale()
    {
        $plugin_i18n = new Xcloner_i18n();

        $this->xcloner_loader->add_action('plugins_loaded', [$plugin_i18n, 'load_plugin_textdomain']);
    }

    /**
     * Register all of the hooks related to the admin area functionality
     * of the plugin.
     *
     * @since    1.0.0
     * @access   private
     */
    private function define_admin_hooks()
    {
        $this->xcloner_loader->add_action('admin_enqueue_scripts', [$this->xcloner_admin, 'enqueue_styles']);
        $this->xcloner_loader->add_action('admin_enqueue_scripts', [$this->xcloner_admin, 'enqueue_scripts']);
        $this->xcloner_loader->add_action('admin_notices', [$this, 'show_skipped_pre_update_backups']);

        $this->xcloner_loader->add_action('backup_archive_finished', [$this, 'do_action_after_backup_finished'], 10, 2);

        //xcloner nonce
        $this->xcloner_loader->add_action('admin_head', [$this, 'xcloner_header_nonce'], 0);
    }

    public function xcloner_header_nonce()
    {
        ?>
        <script type='text/javascript'>
            <?php
            if (function_exists('wp_create_nonce')) {
                echo "const XCLONER_WPNONCE = '" . wp_create_nonce('xcloner-api-nonce') . "';"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } else {
                echo "const XCLONER_WPNONCE = null;"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            } ?>

            const XCLONER_AJAXURL = ajaxurl + "?_wpnonce=" + XCLONER_WPNONCE;
        </script>
        <?php
    }

    /**
     * Register the Admin Sidebar menu
     *
     * @access    private
     *
     */
    private function define_admin_menu()
    {
        $this->xcloner_loader->add_action('admin_menu', [$this, 'xcloner_backup_add_admin_menu']);
    }

    public function define_plugin_settings()
    {
        /**
         * register wporg_settings_init to the admin_init action hook
         */

        if (get_option('xcloner_restore_defaults')) {
            $this->xcloner_settings->restore_defaults();
        }

        if (defined('DOING_CRON')) {
            $this->xcloner_loader->add_action('shutdown', [$this, 'do_shutdown']);
        }

        $this->xcloner_loader->add_action('admin_init', [$this->xcloner_settings, 'settings_init']);

        //adding links to the Manage Plugins Wordpress page for XCloner
        $this->xcloner_loader->add_filter('plugin_action_links', $this, 'add_plugin_action_links', 10, 2);
    }

    /**
     * Shutdown actions
     *
     * @return void
     */
    public function do_shutdown()
    {
        $this->xcloner_filesystem = new Xcloner_Filesystem($this);
        $this->xcloner_filesystem->remove_tmp_filesystem();
    }

    /*
     * @method static $this get_xcloner_logger()
     * @method static $this get_xcloner_settings()
     * type = core|plugin|theme|translation
     */
    public function pre_auto_update($type, $item, $context)
    {
        if (!$type) {
            return;
        }

        $exclude_files = array();
        $logger = $this->get_xcloner_logger();
        $logger->info(sprintf("Doing automatic backup before %s upgrade, pre_auto_update hook.", $type));

        switch ($type) {
            case 'core':
                $exclude_files = array("^(?!(wp-admin|wp-includes|(?!.*\\/.*.php)))(.*)$");
                break;
            case 'plugin':
                $target = WP_PLUGIN_DIR;
                break;
            case 'theme':
                $target = get_theme_root($item->theme ?? '');
                break;
            case 'translation':
                $target = WP_LANG_DIR;
                break;
        }

        $filter = '';
        if (isset($target)) {
            $filter = $this->check_pre_update_coverage($target, $reason);
            if ($filter === null) {
                $logger->error(sprintf('Skipping %s pre-update backup for %s: %s', $type, $target, $reason));
                $skips = get_option('xcloner_pre_update_backup_skips', array());
                $skips[$type] = array('path' => $target, 'reason' => $reason, 'time' => time());
                update_option('xcloner_pre_update_backup_skips', $skips, false);
                return;
            }
        }

        $schedule = array();

        $schedule['id'] = 0;
        $schedule['name'] = "pre_auto_update";
        $schedule['recurrence'] = "single";
        $schedule['excluded_files'] = json_encode($exclude_files);
        $schedule['table_params'] = json_encode(array("#" => array($this->get_xcloner_database()->dbname)));

        $schedule['backup_params'] = new stdClass();
        $schedule['backup_params']->email_notification = get_option('admin_email');
        $schedule['backup_params']->backup_name = "backup_pre_auto_update_" . $type . "_[domain]-[time]-sql";

        $this->xcloner_filesystem->set_pre_update_filter($filter);
        try {
            $this->xcloner_scheduler->xcloner_scheduler_callback(0, $schedule);
        } catch (Exception $e) {
            $this->get_xcloner_logger()->error($e->getMessage());
        } finally {
            $this->xcloner_filesystem->set_pre_update_filter('');
        }
    }

    private function check_pre_update_coverage($target, &$reason)
    {
        $root = $this->get_xcloner_settings()->get_xcloner_start_path();
        $filter = self::pre_update_directory_filter($root, $target, $reason);

        if ($filter !== null && $this->xcloner_filesystem->is_pre_update_directory_excluded($root, $target)) {
            $reason = 'excluded';
            return null;
        }

        return $filter;
    }

    private function pre_update_labels()
    {
        return array(
            'plugin' => __('Plugins', 'xcloner-backup-and-restore'),
            'theme' => __('Themes', 'xcloner-backup-and-restore'),
            'translation' => __('Translations', 'xcloner-backup-and-restore'),
        );
    }

    private function pre_update_coverage_reason($reason)
    {
        switch ($reason) {
            case 'outside':
                return __('The directory is outside the Backup Start Path.', 'xcloner-backup-and-restore');
            case 'excluded':
                return __('A backup exclusion rule matches this directory or one of its parent directories.', 'xcloner-backup-and-restore');
            default:
                return __('The directory or Backup Start Path is missing or unreadable.', 'xcloner-backup-and-restore');
        }
    }

    public function show_pre_update_coverage()
    {
        $theme_dirs = array();
        foreach (array_keys(wp_get_themes()) as $stylesheet) {
            $theme_dirs[] = get_theme_root($stylesheet);
        }
        $directories = array(
            'plugin' => array(WP_PLUGIN_DIR),
            'theme' => $theme_dirs ? array_unique($theme_dirs) : array(get_theme_root()),
            'translation' => array(WP_LANG_DIR),
        );
        $labels = $this->pre_update_labels();

        echo '<ul>';
        foreach ($directories as $type => $paths) {
            foreach ($paths as $path) {
                $filter = $this->check_pre_update_coverage($path, $reason);
                printf('<li><strong>%s:</strong> <code>%s</code> — %s</li>',
                    esc_html($labels[$type]),
                    esc_html($path),
                    esc_html($filter === null ? $this->pre_update_coverage_reason($reason) : __('Directory is eligible for backup. Individual files may still be excluded.', 'xcloner-backup-and-restore'))
                );
            }
        }
        echo '</ul>';
    }

    public function show_skipped_pre_update_backups()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $skips = get_option('xcloner_pre_update_backup_skips', array());
        if (!$skips) {
            return;
        }

        foreach ($this->pre_update_labels() as $type => $label) {
            $skip = $skips[$type] ?? null;
            if (!$skip || $skip['time'] < time() - WEEK_IN_SECONDS) {
                continue;
            }

            printf('<div class="notice notice-warning"><p>%s</p></div>', esc_html(sprintf(
                /* translators: 1: update type, 2: local date and time, 3: directory path, 4: reason the backup was skipped. */
                __('XCloner skipped a pre-update backup (%1$s) on %2$s for %3$s. %4$s The backup did not block the automatic update.', 'xcloner-backup-and-restore'),
                $label,
                get_date_from_gmt(gmdate('Y-m-d H:i:s', $skip['time'])),
                $skip['path'],
                $this->pre_update_coverage_reason($skip['reason'])
            )));
        }
    }

    /**
     * Return a filter that retains the target directory, its contents and its ancestors.
     * An empty filter means the target is the backup root; null means it is unavailable.
     */
    public static function pre_update_directory_filter($backup_root, $target, &$reason = null)
    {
        $reason = null;
        $root = realpath($backup_root);
        $directory = realpath($target);
        if ($root === false || $directory === false || !is_dir($root) || !is_dir($directory) ||
            !is_readable($root) || !is_readable($directory)) {
            $reason = 'unavailable';
            return null;
        }

        $root = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $directory = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($root === $directory) {
            return '';
        }
        if (strpos($directory, $root) !== 0) {
            $reason = 'outside';
            return null;
        }

        $relative = trim(substr($directory, strlen($root)), DIRECTORY_SEPARATOR);
        $branches = array('\/\z');
        $prefix = '';
        foreach (explode(DIRECTORY_SEPARATOR, $relative) as $segment) {
            $prefix .= '\/' . preg_quote($segment, '/');
            $branches[] = $prefix . '\z';
        }
        $branches[] = $prefix . '\/';

        return '^(?!(?:' . implode('|', $branches) . ')).*$';
    }

    public function exception_handler()
    {
        $logger = new Xcloner_Logger($this, "php_system");
        $error = error_get_last();

        if (isset($error['type']) && $error['type'] === E_ERROR and $logger) {
            $logger->error($this->friendly_error_type($error['type']) . ": " . var_export($error, true));
        } elseif (isset($error['type']) && $logger) {
            $logger->debug($this->friendly_error_type($error['type']) . ": " . var_export($error, true));
        }
    }

    public function friendly_error_type($type)
    {
        static $levels = null;
        if ($levels === null) {
            $levels = [];
            foreach (get_defined_constants() as $key => $value) {
                if (strpos($key, 'E_') !== 0) {
                    continue;
                }
                $levels[$value] = $key; //substr($key,2);
            }
        }
        return (isset($levels[$type]) ? $levels[$type] : "Error #{$type}");
    }

    /**
     * @method get_xcloner_settings()
     * @throws Exception
     */
    public function define_ajax_hooks()
    {
        //Do a pre-update backup of targeted files
        if ($this->get_xcloner_settings()->get_xcloner_option('xcloner_enable_pre_update_backup')) {
            $this->xcloner_loader->add_action("pre_auto_update", [$this, "pre_auto_update"], 1, 3);
        }

        if (!is_admin() && !defined('DOING_CRON') ) {
            return;
        }

        $this->xcloner_loader->add_action('wp_ajax_get_database_tables_action', [$this->xcloner_api, 'get_database_tables_action']);
        $this->xcloner_loader->add_action('wp_ajax_get_file_system_action', [$this->xcloner_api, 'get_file_system_action']);
        $this->xcloner_loader->add_action('wp_ajax_scan_filesystem', [$this->xcloner_api, 'scan_filesystem']);
        $this->xcloner_loader->add_action('wp_ajax_backup_database', [$this->xcloner_api, 'backup_database']);
        $this->xcloner_loader->add_action('wp_ajax_backup_files', [$this->xcloner_api, 'backup_files']);
        $this->xcloner_loader->add_action('wp_ajax_save_schedule', [$this->xcloner_api, 'save_schedule']);
        $this->xcloner_loader->add_action('wp_ajax_get_schedule_by_id', [$this->xcloner_api, 'get_schedule_by_id']);
        $this->xcloner_loader->add_action('wp_ajax_get_scheduler_list', [$this->xcloner_api, 'get_scheduler_list']);
        $this->xcloner_loader->add_action('wp_ajax_delete_schedule_by_id', [$this->xcloner_api, 'delete_schedule_by_id']);
        $this->xcloner_loader->add_action('wp_ajax_delete_backup_by_name', [$this->xcloner_api, 'delete_backup_by_name']);
        $this->xcloner_loader->add_action('wp_ajax_download_backup_by_name', [$this->xcloner_api, 'download_backup_by_name']);
        $this->xcloner_loader->add_action('wp_ajax_remote_storage_save_status', [$this->xcloner_api, 'remote_storage_save_status']);
        $this->xcloner_loader->add_action('wp_ajax_upload_backup_to_remote', [$this->xcloner_api, 'upload_backup_to_remote']);
        $this->xcloner_loader->add_action('wp_ajax_list_backup_files', [$this->xcloner_api, 'list_backup_files']);
        $this->xcloner_loader->add_action('wp_ajax_restore_upload_backup', [$this->xcloner_api, 'restore_upload_backup']);
        $this->xcloner_loader->add_action('wp_ajax_copy_backup_remote_to_local', [$this->xcloner_api, 'copy_backup_remote_to_local']);
        $this->xcloner_loader->add_action('wp_ajax_restore_backup', [$this, 'restore_backup']);
        $this->xcloner_loader->add_action('wp_ajax_backup_encryption', [$this->xcloner_api, 'backup_encryption']);
        $this->xcloner_loader->add_action('wp_ajax_backup_decryption', [$this->xcloner_api, 'backup_decryption']);
        $this->xcloner_loader->add_action('wp_ajax_get_manage_backups_list', [$this->xcloner_api, 'get_manage_backups_list']);
        $this->xcloner_loader->add_action('admin_notices', [$this, 'xcloner_error_admin_notices']);
        $this->xcloner_loader->add_action('admin_post_xcloner_onedrive_authorize', [$this, 'onedrive_authorize']);
        $this->xcloner_loader->add_action('admin_init', [$this, 'onedrive_auth_token']);
    }

    public function onedrive_authorize()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Access denied.', 'xcloner-backup-and-restore'), '', array('response' => 403));
        }
        check_admin_referer('xcloner_onedrive_authorize');

        $client_id = get_option('xcloner_onedrive_client_id');
        if (!get_option('xcloner_onedrive_enable') || !$client_id || !get_option('xcloner_onedrive_client_secret')) {
            wp_die(esc_html__('Enable OneDrive and save your settings before authorizing.', 'xcloner-backup-and-restore'));
        }

        $state = bin2hex(random_bytes(32));
        $state_key = $this->onedrive_state_key($state);
        if ($state_key === null || !set_transient($state_key, $client_id, 10 * MINUTE_IN_SECONDS)) {
            wp_die(esc_html__('Could not start OneDrive authorization. Please try again.', 'xcloner-backup-and-restore'));
        }

        $url = 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize?' . http_build_query(array(
            'client_id' => $client_id,
            'scope' => 'offline_access files.readwrite.all files.read files.read.all files.readwrite',
            'response_type' => 'code',
            'redirect_uri' => get_admin_url(),
            'state' => $state,
        ), '', '&', PHP_QUERY_RFC3986);

        // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect -- The Microsoft endpoint is fixed; only query values vary.
        wp_redirect($url);
        exit;
    }

    private function onedrive_state_key($state)
    {
        $session = wp_get_session_token();
        return $session === '' ? null : 'xcloner_onedrive_' . hash_hmac('sha256', $state, $session);
    }

    /**
     * Exchange a verified OneDrive authorization code or refresh an existing token.
     *
     * @throws Exception
     */
    public function onedrive_auth_token()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (!get_option('xcloner_onedrive_enable', 0)) {
            return;
        }

        $client_id = get_option('xcloner_onedrive_client_id');
        $parameters = array(
            'client_id' => $client_id,
            'client_secret' => get_option('xcloner_onedrive_client_secret'),
            'redirect_uri' => get_admin_url(),
        );

        // The registered redirect URI is the admin home. Do not treat other admin pages as callbacks.
        global $pagenow;
        $is_callback = $pagenow === 'index.php' && (isset($_GET['code']) || isset($_GET['state']));
        if ($is_callback) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate the exact OAuth state against the current session below.
            $state = isset($_GET['state']) && is_string($_GET['state']) ? wp_unslash($_GET['state']) : '';
            $state_key = preg_match('/\A[0-9a-f]{64}\z/', $state) ? $this->onedrive_state_key($state) : null;
            if ($state_key === null || !$client_id || get_transient($state_key) !== $client_id || !delete_transient($state_key)) {
                return;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- OAuth state has been verified; validate the opaque code without changing it.
            $code = isset($_GET['code']) && is_string($_GET['code']) ? wp_unslash($_GET['code']) : '';
            if ($code === '' || strlen($code) > 8192 || preg_match('/[\x00-\x20\x7f]/', $code)) {
                return;
            }
            $parameters['code'] = $code;
            $parameters['grant_type'] = 'authorization_code';
        } else {
            $refresh_token = get_option('xcloner_onedrive_refresh_token');
            if (!$refresh_token || time() <= get_option('xcloner_onedrive_expires_in')) {
                return;
            }
            $parameters['refresh_token'] = $refresh_token;
            $parameters['grant_type'] = 'refresh_token';
        }

        $response = wp_remote_post('https://login.microsoftonline.com/common/oauth2/v2.0/token', array('body' => $parameters));
        $tokens = json_decode(wp_remote_retrieve_body($response), true);
        if (wp_remote_retrieve_response_code($response) !== 200
            || !isset($tokens['access_token'], $tokens['refresh_token'], $tokens['expires_in'])
            || !is_string($tokens['access_token']) || $tokens['access_token'] === ''
            || !is_string($tokens['refresh_token']) || $tokens['refresh_token'] === ''
            || !is_numeric($tokens['expires_in']) || (int) $tokens['expires_in'] <= 0) {
            $this->trigger_message(__('There was a communication error with the OneDrive API details.', 'xcloner-backup-and-restore'));
            return;
        }

        update_option('xcloner_onedrive_access_token', $tokens['access_token']);
        update_option('xcloner_onedrive_refresh_token', $tokens['refresh_token']);
        update_option('xcloner_onedrive_expires_in', time() + (int) $tokens['expires_in']);

        if ($is_callback) {
            $this->trigger_message(
                /* translators: %s: URL of the OneDrive settings. */
                __('OneDrive successfully authenticated, please click <a href="%s">here</a> to continue', 'xcloner-backup-and-restore'),
                'success',
                esc_url(admin_url('admin.php?page=xcloner_remote_storage_page#onedrive'))
            );
        }
    }

    public function add_plugin_action_links($links, $file)
    {
        if ($file == plugin_basename(dirname(__FILE__, 2) . '/xcloner.php')) {
            $links[] = '<a href="admin.php?page=xcloner_settings_page">' . esc_html__('Settings', 'xcloner-backup-and-restore') . '</a>';
            $links[] = '<a href="admin.php?page=xcloner_generate_backups_page">' . esc_html__('Generate Backup', 'xcloner-backup-and-restore') . '</a>';
            //$links[] = '<a href="admin.php?page=xcloner_restore_defaults">'.__('Restore Defaults', 'xcloner-backup-and-restore').'</a>';
        }

        return $links;
    }

    public function xcloner_error_admin_notices()
    {
        settings_errors('xcloner_error_message');
    }

    /**
     * @method get_xcloner_scheduler()
     */
    public function define_cron_hooks()
    {
        //registering new schedule intervals
        add_filter('cron_schedules', array($this, 'add_new_intervals'));

        $this->xcloner_scheduler->update_wp_cron_hooks();
    }

    /**
     * @param $schedules
     * @return mixed
     */
    public function add_new_intervals($schedules)
    {
        //weekly scheduler interval
        $schedules['weekly'] = array(
            'interval' => 604800,
            'display' => __('Once Weekly', 'xcloner-backup-and-restore')
        );

        //monthly scheduler interval
        $schedules['monthly'] = array(
            'interval' => 2635200,
            'display' => __('Once Monthly', 'xcloner-backup-and-restore')
        );

        //monthly scheduler interval
        $schedules['twicedaily'] = array(
            'interval' => 43200,
            'display' => __('Twice Daily', 'xcloner-backup-and-restore')
        );

        return $schedules;
    }

    /**
     * Add XCloner to Admin Menu
     */
    public function xcloner_backup_add_admin_menu()
    {
        if (function_exists('add_menu_page')) {
            add_menu_page(
                __('Site Backup', 'xcloner-backup-and-restore'),
                __('Site Backup', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_init_page',
                array($this, 'xcloner_display'),
                'dashicons-backup'
            );
        }

        if (function_exists('add_submenu_page')) {
            add_submenu_page(
                'xcloner_init_page',
                __('Dashboard', 'xcloner-backup-and-restore'),
                __('Dashboard', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_init_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Backup Settings', 'xcloner-backup-and-restore'),
                __('Settings', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_settings_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Storage Locations', 'xcloner-backup-and-restore'),
                __('Storage Locations', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_remote_storage_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Manage Backups', 'xcloner-backup-and-restore'),
                __('Manage Backups', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_manage_backups_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Schedules & Profiles', 'xcloner-backup-and-restore'),
                __('Schedules & Profiles', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_scheduled_backups_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Generate Backups', 'xcloner-backup-and-restore'),
                __('Generate Backups', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_generate_backups_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Restore Site', 'xcloner-backup-and-restore'),
                __('Restore Site', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_restore_site_page',
                array($this, 'xcloner_display')
            );
            add_submenu_page(
                'xcloner_init_page',
                __('Clone Site', 'xcloner-backup-and-restore'),
                __('Clone Site', 'xcloner-backup-and-restore'),
                'manage_options',
                'xcloner_clone_site_page',
                array($this, 'xcloner_display')
            );
        }
    }

    /**
     * Run the loader to execute all the hooks with WordPress.
     *
     * @since    1.0.0
     */
    public function run()
    {
        $this->xcloner_loader->run();
    }


    public function xcloner_display()
    {
        // check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        $page = sanitize_key($_GET['page']);

        if ($page) {
            $this->display($page);
        }
    }

    public function display($page)
    {
        call_user_func_array(array($this->xcloner_admin, $page), array());
    }

    public function execute_backup($profile_id = null)
    {
        $profile_config = $this->xcloner_settings->get_xcloner_option('profile');

        $data['params'] = "";
        $data['backup_params'] = $profile_config->backup_params;
        $data['table_params'] = json_encode($profile_config->database);
        $data['excluded_files'] = json_encode($profile_config->excluded_files);
        if (isset($profile_id) && $profile_id) {
            $data['id'] = $profile_id;
        }

        $this->xcloner_scheduler->xcloner_scheduler_callback($data['id'], $data);
    }

    /**
     * Restore backup api call
     *
     * @throws Exception
     */
    public function restore_backup()
    {
        $this->check_access();

        $action = wp_unslash($_POST['xcloner_action'] ?? '');
        if (!is_string($action)) {
            wp_die(esc_html__('Invalid restore action.', 'xcloner-backup-and-restore'), '', array('response' => 400));
        }
        if ($action === '') {
            return $this->xcloner_restore->init();
        }

        return $this->xcloner_restore->execute_action($action);
    }
}
