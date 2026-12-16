<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

/**
 * UI strings. They all live in gettext catalogs, one per language, in languages/:
 *
 *     restauration-beelong.pot            template (msgid = key, same for every language)
 *     restauration-beelong-<locale>.po    translations
 *     restauration-beelong-<locale>.mo    compiled file read by the plugin
 *
 * A language is available as soon as its .mo file exists: the file restauration-beelong-fr_FR.mo
 * serves lang="fr", restauration-beelong-en_US.mo serves lang="en", and so on.
 * Menu, type and allergen names come from Beelong and are not translated here.
 */
class I18n
{
    const DOMAIN   = 'restauration-beelong';
    const FALLBACK = 'en';

    private static $catalogs = [];

    /** Precedence: shortcode attribute > Polylang > WordPress locale. Returns 'fr' or 'en'. */
    public static function lang($requested = '')
    {
        $requested = strtolower(substr((string) $requested, 0, 2));
        if ($requested === 'fr' || $requested === 'en') {
            return $requested;
        }
        if (function_exists('pll_current_language')) {
            $pll = pll_current_language();
            if ($pll) {
                return strtolower(substr($pll, 0, 2)) === 'en' ? 'en' : 'fr';
            }
        }
        return strpos((string) get_locale(), 'en') === 0 ? 'en' : 'fr';
    }

    /** Language of the admin user (their profile language), 'fr' or 'en'. */
    public static function admin_lang()
    {
        $locale = function_exists('get_user_locale') ? get_user_locale() : get_locale();
        return strpos((string) $locale, 'en') === 0 ? 'en' : 'fr';
    }

    /** No-op marker: lets xgettext (make pot) see keys that are translated later, e.g. $t($variable). */
    public static function n($key)
    {
        return $key;
    }

    /** Translates a key into $lang. Falls back to English, then to the key itself. */
    public static function t($key, $lang)
    {
        foreach ([$lang, self::FALLBACK] as $code) {
            $catalog = self::catalog($code);
            if (isset($catalog[$key]) && $catalog[$key] !== '') {
                return $catalog[$key];
            }
        }
        return $key;
    }

    /** @return array<string,string> key => text for a two-letter language code, loaded once per request. */
    private static function catalog($code)
    {
        if (!isset(self::$catalogs[$code])) {
            $dir   = defined('RESTAURATION_BEELONG_DIR') ? RESTAURATION_BEELONG_DIR : dirname(__DIR__) . '/';
            $files = preg_match('/^[a-z]{2}$/', (string) $code)
                ? glob($dir . 'languages/' . self::DOMAIN . '-' . $code . '_*.mo')
                : [];
            self::$catalogs[$code] = $files ? self::read_mo($files[0]) : [];
        }
        return self::$catalogs[$code];
    }

    /** Minimal reader for the binary .mo format (singular messages only, which is all we use). */
    private static function read_mo($file)
    {
        $data = (string) file_get_contents($file);
        if (strlen($data) < 28) {
            return [];
        }
        $magic = unpack('V', substr($data, 0, 4))[1];
        if ($magic === 0x950412de) {
            $u = 'V'; // little endian
        } elseif ($magic === 0xde120495) {
            $u = 'N'; // big endian
        } else {
            return [];
        }
        $head  = unpack($u . '6', substr($data, 4, 24));
        $count = $head[2];
        $orig  = $head[3];
        $trans = $head[4];

        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $o     = unpack($u . '2', substr($data, $orig + $i * 8, 8));
            $t     = unpack($u . '2', substr($data, $trans + $i * 8, 8));
            $msgid = substr($data, $o[2], $o[1]);
            if ($msgid === '' || strpos($msgid, "\0") !== false) {
                continue; // header entry or plural form
            }
            $out[$msgid] = substr($data, $t[2], $t[1]);
        }
        return $out;
    }
}
