<?php

namespace Watchfulli\XClonerCore;

use Exception;
use League\Flysystem\Util;

class Xcloner_Sanitization
{
    /**
     * Validate a single backup filename or remote object ID without changing it.
     *
     * @return string|null
     */
    public function backup_identifier($value)
    {
        if (!is_string($value) || trim($value) === '' || $value === '.' || $value === '..' ||
            strpbrk($value, "/\\\\") !== false || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            return null;
        }

        return $value;
    }

    public function integer_range($option, $min, $max)
    {
        return static function ($value) use ($option, $min, $max) {
            $number = is_int($value) || is_string($value)
                ? filter_var($value, FILTER_VALIDATE_INT, array('options' => array('min_range' => $min, 'max_range' => $max)))
                : false;
            if ($number !== false) {
                return $number;
            }

            add_settings_error(
                'xcloner_error_message',
                'invalid_' . $option,
                sprintf(
                    /* translators: 1: setting name, 2: minimum allowed value, 3: maximum allowed value. */
                    __('The setting %1$s was not changed. Enter a whole number between %2$d and %3$d.', 'xcloner-backup-and-restore'),
                    $option,
                    $min,
                    $max
                )
            );
            return get_option($option);
        };
    }

    public function sanitize_checkbox($value)
    {
        return in_array($value, array(1, '1', true), true) ? 1 : 0;
    }

    public static function exclusion_expression($pattern)
    {
        return '/(^|^\/)' . $pattern . '/i';
    }

    public static function exclusion_lines($value, $legacy = false)
    {
        if ($legacy) {
            return array_map(static function ($pattern) {
                return substr($pattern, -1) === "\r" ? substr($pattern, 0, -1) : $pattern;
            }, explode(PHP_EOL, $value));
        }

        return preg_split('/\r\n|\r|\n/', $value);
    }

    public static function exclusion_patterns($value)
    {
        return array_values(array_filter(self::exclusion_lines($value), static function ($line) {
            return trim($line) !== '';
        }));
    }

    public static function exclusion_lines_after_first_empty($value)
    {
        $lines = array();
        $found_empty = false;
        foreach (self::exclusion_lines($value, true) as $index => $line) {
            if ($line === '') {
                $found_empty = true;
            } elseif ($found_empty && trim($line) !== '') {
                $lines[] = $index + 1;
            }
        }

        return $lines;
    }

    public function sanitize_exclusion_settings($value)
    {
        $previous = get_option('xcloner_regex_exclude_v2');
        if (!is_array($previous) && get_option('xcloner_regex_exclude') !== false &&
            ($value['confirmed'] ?? null) !== '1') {
            return $previous;
        }

        if (is_array($value) && is_string($value['patterns'] ?? null)) {
            $patterns = array();
            foreach (self::exclusion_lines($value['patterns']) as $index => $pattern) {
                if (trim($pattern) !== '') {
                    // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Report invalid expressions through the Settings API.
                    if (@preg_match(self::exclusion_expression($pattern), '') === false) {
                        add_settings_error(
                            'xcloner_error_message',
                            'invalid_xcloner_regex_exclude',
                            sprintf(
                                /* translators: %d is the line number of the invalid regular expression. */
                                __('Exclusions were not changed. The regular expression on line %d is invalid.', 'xcloner-backup-and-restore'),
                                $index + 1
                            )
                        );
                        return $previous;
                    }
                    $patterns[] = $pattern;
                }
            }

            // WordPress may sanitize the value again when creating the option.
            return array('patterns' => implode("\n", $patterns), 'confirmed' => '1');
        }

        add_settings_error(
            'xcloner_error_message',
            'invalid_xcloner_regex_exclude',
            __('Exclusion patterns were not changed. Enter one valid regular expression per line.', 'xcloner-backup-and-restore')
        );
        return $previous;
    }

    /**
     * @param mixed $option
     * @return int | false
     */
    public function sanitize_input_as_int($option)
    {
        return filter_var($option, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * @param mixed $option
     * @return int | false
     */
    public function sanitize_input_as_float($option)
    {
        return filter_var($option, FILTER_VALIDATE_FLOAT);
    }

    /**
     * @param mixed $option
     * @return string | false
     */
    public function sanitize_input_as_string($option)
    {
        return sanitize_text_field($option);
    }

    /**
     * @param mixed $option
     * @return string | false
     */
    public function sanitize_input_as_path($option)
    {
        return filter_var(urlencode($option ?: ''), FILTER_SANITIZE_URL);
    }

    /**
     * @param mixed $option
     * @return string | false
     */
    public function sanitize_input_as_relative_path($option)
    {
        $option = filter_var($option, FILTER_SANITIZE_URL);
        if (!$option) {
            /* translators: %1$s is a value */
            add_settings_error('xcloner_error_message', '', sprintf(__('Invalid Server Path %1$s', 'xcloner-backup-and-restore'), $option));
            return false;
        }
        return str_replace("..", "", $option);
    }

    /**
     * @param mixed $option
     * @return string | false
     */
    public function sanitize_input_as_email($option)
    {
        return filter_var($option, FILTER_SANITIZE_EMAIL);
    }

    /**
     * @param mixed $option
     * @return string | false
     */
    public function sanitize_input_as_raw($option)
    {
        return filter_var($option, FILTER_UNSAFE_RAW);
    }
}
