<?php

namespace Watchfulli\XClonerCore;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Exception;
use League\Flysystem\FileNotFoundException;
use splitbrain\PHPArchive\ArchiveCorruptedException;
use splitbrain\PHPArchive\ArchiveIllegalCompressionException;
use splitbrain\PHPArchive\ArchiveIOException;
use splitbrain\PHPArchive\FileInfoException;

class Xcloner_cli
{
    /** @var Xcloner */
    private $xcloner_container;

    public static function register_command()
    {
        \WP_CLI::add_command(
            'xcloner_generate_backup',
            function ($args, $options) {
                if (\WP_CLI::get_config('quiet')) {
                    $options['quiet'] = true;
                }

                if (!array_intersect(array('profile', 'list', 'encrypt', 'decrypt'), array_keys($options))) {
                    \WP_CLI::error('Specify --profile, --list, --encrypt or --decrypt.');
                }

                try {
                    (new self())->execute($options);
                } catch (\Throwable $e) {
                    \WP_CLI::error($e->getMessage());
                }
            },
            array(
                'when' => 'after_wp_load',
                'shortdesc' => 'Run an XCloner backup profile or manage a backup archive.',
                'synopsis' => '[--profile=<profile>] [--list=<archive>] [--encrypt=<archive>] [--decrypt=<archive>] [--key=<key>]',
            )
        );
    }

    private function execute($options)
    {
        if (isset($options['quiet']) && !defined('XCLONER_DISABLE_OUTPUT')) {
            define('XCLONER_DISABLE_OUTPUT', true);
        }

        $this->xcloner_container = new Xcloner();

        if (isset($options['list'])) {
            $this->list_backup_contents($options['list']);
        } elseif (isset($options['encrypt'])) {
            $this->encrypt_backup($options['encrypt'], $options['key'] ?? null);
        } elseif (isset($options['decrypt'])) {
            $this->decrypt_backup($options['decrypt'], $options['key'] ?? null);
        } elseif (isset($options['profile'])) {
            $this->execute_backup($options['profile']);
        }
    }

    /**
     * @throws FileNotFoundException
     * @throws ArchiveIllegalCompressionException
     * @throws ArchiveIOException
     * @throws Exception
     */
    private function list_backup_contents($backup_name)
    {
        $xcloner_settings = $this->xcloner_container->get_xcloner_settings();
        $xcloner_file_system = $this->xcloner_container->get_xcloner_filesystem();

        if ($this->xcloner_container->get_xcloner_encryption()->is_encrypted_file($backup_name)) {
            \WP_CLI::error(sprintf('%s is encrypted. Decrypt it before listing its contents.', $backup_name));
        }

        $tar = $this->xcloner_container->get_archive_system();

        $backup_parts = [$backup_name];

        if ($xcloner_file_system->is_multipart($backup_name)) {
            $backup_parts = $xcloner_file_system->get_multipart_files($backup_name);
        }

        foreach ($backup_parts as $backup_name) {
            $tar->open($xcloner_settings->get_xcloner_store_path() . DS . $backup_name);

            $data = $tar->contents($xcloner_settings->get_xcloner_option('xcloner_files_to_process_per_request'));

            foreach ($data['extracted_files'] as $file) {
                echo sprintf("%s (%s) " . PHP_EOL, $file->getPath(), size_format($file->getSize())); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }
        }
    }

    private function encrypt_backup($backup_name, $key)
    {
        if ($this->xcloner_container->get_xcloner_encryption()->is_encrypted_file($backup_name)) {
            \WP_CLI::error(sprintf('File %s is already encrypted.', $backup_name));
        }
        $this->xcloner_container->get_xcloner_encryption()->encrypt_file($backup_name, "", $key, 0, 0, true, true);
        echo sprintf('File %s encrypted successfully'. PHP_EOL, $backup_name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    private function decrypt_backup($backup_name, $key)
    {
        if (!$this->xcloner_container->get_xcloner_encryption()->is_encrypted_file($backup_name)) {
            \WP_CLI::error(sprintf('File %s is already decrypted.', $backup_name));
        }

        $this->xcloner_container->get_xcloner_encryption()->decrypt_file($backup_name, "", $key, 0, 0, true);
        echo sprintf('File %s decrypted successfully' . PHP_EOL, $backup_name); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * @throws ArchiveCorruptedException
     * @throws ArchiveIOException
     * @throws FileInfoException
     * @throws ArchiveIllegalCompressionException
     */
    private function execute_backup($profile_name)
    {
        try {
            $profile = $this->xcloner_container->get_xcloner_scheduler()->get_schedule_by_id_or_name($profile_name);
        } catch (Exception $e) {
            \WP_CLI::error(sprintf('Could not find profile %s.', $profile_name));
        }

        $this->xcloner_container->get_xcloner_scheduler()->run_cli_profile($profile['id']);
    }

}
