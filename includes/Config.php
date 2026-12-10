<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

/**
 * Reads plugin configuration from WordPress options.
 *
 *  - restauration_beelong_api_url      GraphQL endpoint URL.
 *  - restauration_beelong_restaurants  JSON map of restaurants and arbitrary-depth groups:
 *
 *    {
 *      "montreux_jazz": {"calendar_id": "…", "api_key": "…", "url": "https://…"},
 *      "greenpea": {
 *        "manira_wokshop": {"calendar_id": "…", "api_key": "…"}
 *      }
 *    }
 *
 * Any object containing "calendar_id" or "api_key" is treated as a restaurant leaf;
 * other objects are treated as groups. Optional fields: "name" (fallback), "url".
 */
class Config
{
    const OPTION_API_URL     = 'restauration_beelong_api_url';
    const OPTION_RESTAURANTS = 'restauration_beelong_restaurants';

    public static function api_url()
    {
        return (string) get_option(self::OPTION_API_URL, '');
    }

    /** @return array<string, array> slug => [calendar_id, api_key, name?, url?, group] */
    public static function restaurants()
    {
        $raw = get_option(self::OPTION_RESTAURANTS, '');
        if ($raw === '' || $raw === false || $raw === null) {
            return [];
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return [];
            }
            $raw = $decoded;
        }
        if (!is_array($raw)) {
            return [];
        }

        $flat = [];
        self::flatten($raw, '', $flat);
        return $flat;
    }

    public static function is_configured()
    {
        return self::api_url() !== '' && !empty(self::restaurants());
    }

    private static function flatten(array $node, $group, array &$flat)
    {
        foreach ($node as $key => $value) {
            if (!is_array($value)) {
                continue;
            }
            if (isset($value['calendar_id']) || isset($value['api_key'])) {
                $slug = sanitize_key((string) $key);
                $value['group'] = $group;
                $flat[$slug] = $value;
            } else {
                self::flatten($value, (string) $key, $flat);
            }
        }
    }
}
