<?php
/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://watchful.net
 * @since             1.0.0
 * @package           Xcloner
 *
 * @wordpress-plugin
 * Plugin Name: XCloner - Site Backup and Restore
 * Plugin URI: https://xcloner.com/
 * Description: XCloner is a tool that will help you manage your website backups, generate/restore/move so your website will be always secured! With XCloner you will be able to clone your site to any other location with just a few clicks, as well as transfer the backup archives to remote FTP, SFTP, DropBox, Amazon S3, Google Drive, WebDAV, Backblaze, Azure accounts.
 * Version: 4.8.9
 * Author: watchful
 * Author URI: https://watchful.net/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: xcloner-backup-and-restore
 * Domain Path: /languages
 */
if ( ! defined( 'ABSPATH' ) ) {
    if ( PHP_SAPI === 'cli' && realpath( $_SERVER['SCRIPT_FILENAME'] ?? '' ) === realpath( __FILE__ ) ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CLI diagnostic; STDERR is not a backup file.
        fwrite( STDERR, "XCloner requires WP-CLI. Use: wp --path=/path/to/wordpress xcloner_generate_backup --profile=PROFILE\n" );
        exit( 1 );
    }

    exit;
}

require_once(__DIR__ . '/vendor/autoload.php');

use Watchfulli\XClonerCore\Xcloner_Activator;
use Watchfulli\XClonerCore\Xcloner_cli;
use Watchfulli\XClonerCore\Xcloner_Deactivator;
use Watchfulli\XClonerCore\Xcloner;

if (!defined('XCLONER_PLUGIN_VERSION')) {
	define('XCLONER_PLUGIN_VERSION', '4.9.0');
}

if (!defined("DS")) {
    define("DS", DIRECTORY_SEPARATOR);
}

if (!defined("XCLONER_PLUGIN_DIR")) {
    define("XCLONER_PLUGIN_DIR", dirname(__FILE__));
}

if (defined('WP_CLI') && WP_CLI) {
    Xcloner_cli::register_command();
    return;
}

// If this file is called directly, and we're not in CLI mode, then exit.
if (!defined('WPINC')) {
    die;
}


if (function_exists('register_activation_hook')) {
    register_activation_hook(__FILE__, [new Xcloner_Activator(), 'activate']);
}

if (function_exists('register_deactivation_hook')) {
    register_deactivation_hook(__FILE__, [new Xcloner_Deactivator(), 'deactivate']);
}

if (version_compare(phpversion(), Xcloner_Activator::xcloner_minimum_version, '<')) {
    ?>
    <div class="error notice">
        <p><?php /* translators: %1$s is a value, %2$s is a value */
            echo esc_html(sprintf(__('XCloner requires minimum PHP version %1$s in order to run correctly. We have detected your version as %2$s. Plugin is now deactivated.', 'xcloner-backup-and-restore'), Xcloner_Activator::xcloner_minimum_version, phpversion())); ?></p>    </div>
    <?php
    include_once(ABSPATH . 'wp-admin/includes/plugin.php');

    if (function_exists('deactivate_plugins')) {
        deactivate_plugins(plugin_basename(__FILE__));
    }


    return;
}


// Don't load the plugin outside admin or cron
if (!is_admin() && !defined('DOING_CRON')) {
    //Check if we are running tests before leaving
    if (!defined('XCLONER_TESTING')) {
        return;
    }
}


$db_installed_ver = get_option("xcloner_db_version");
$xcloner_db_version = Xcloner_Activator::xcloner_db_version;

if ($db_installed_ver != $xcloner_db_version) {
    Xcloner_Activator::activate();
}

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @throws Exception
 * @since    1.0.0
 */
function run_xcloner()
{
    /**
     * The class responsible for defining all actions that occur in the admin area.
     */
    require_once plugin_dir_path((__FILE__)) . 'admin/class-xcloner-admin.php';

    $xcloner = new Xcloner();
    try {
        $xcloner->check_dependencies();
    } catch (Exception $e) {
        add_action('admin_notices', static function () use ($e) {
            if (current_user_can('manage_options')) {
                echo '<div class="notice notice-error"><p>' . esc_html($e->getMessage()) . '</p></div>';
            }
        });
        return;
    }

    $xcloner->init();
    $xcloner->run();
}

try {
    run_xcloner();
} catch (Exception $e) {
    add_action('admin_notices', static function () {
        if (current_user_can('manage_options')) {
            echo '<div class="notice notice-error"><p>' .
                esc_html(__('XCloner could not start. Check the plugin configuration and logs.', 'xcloner-backup-and-restore')) .
                '</p></div>';
        }
    });
}
