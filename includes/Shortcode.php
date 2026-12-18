<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

class Shortcode
{
    const TAG = 'restauration_beelong';

    public static function register()
    {
        add_action('init', function () {
            add_shortcode(self::TAG, [__CLASS__, 'render']);
        });
    }

    public static function render($atts)
    {
        $atts = shortcode_atts([
            'restaurant' => '',
            'lang'       => '',
        ], $atts, self::TAG);

        $lang = I18n::lang($atts['lang']);

        if (!Config::is_configured()) {
            return self::error('error_configuration', $lang);
        }

        // All restaurants are loaded; `restaurant` only decides which one is preselected in the filter.
        $confs    = Config::restaurants();
        $selected = sanitize_key($atts['restaurant']);
        if ($selected !== '' && !isset($confs[$selected])) {
            return self::error('error_unknown_resto', $lang);
        }
        $ids = array_keys($confs);

        $date        = self::selected_date();
        $result      = Client::fetch($ids, $date, $lang);
        $restaurants = $result['restaurants'];

        if (!$restaurants) {
            return self::error('error_unavailable', $lang);
        }
        usort($restaurants, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });

        // Beelong type icons are Tabler class names (ti-plant-2…): load the webfont unless the theme has it.
        if (!wp_style_is('tabler-icons', 'registered')) {
            wp_enqueue_style('tabler-icons', 'https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css', [], '3.19.0');
        }
        wp_enqueue_style('epfl-resto-beelong', RESTAURATION_BEELONG_URL . 'assets/css/style.css', [], self::asset_version('assets/css/style.css'));

        $html = '';
        if ($result['failed'] && current_user_can('edit_posts')) {
            $html .= '<div class="alert alert-warning" role="alert">' .
                esc_html(I18n::t('warning_partial', $lang) . implode(', ', array_keys($result['failed']))) .
                '</div>';
        }

        wp_enqueue_script('epfl-resto-beelong', RESTAURATION_BEELONG_URL . 'assets/js/script.js', ['jquery'], self::asset_version('assets/js/script.js'), true);

        return $html . self::template('menus', [
            'restaurants' => $restaurants,
            'lang'        => $lang,
            'date'        => $date,
            'single'      => count($restaurants) === 1,
            'selected'    => $selected,
        ]);
    }

    /** Plugin version + file modification time, so browsers and caches reload a changed asset. */
    private static function asset_version($file)
    {
        $path  = RESTAURATION_BEELONG_DIR . $file;
        $mtime = is_readable($path) ? filemtime($path) : 0;
        return VERSION . ($mtime ? '.' . $mtime : '');
    }

    private static function selected_date()
    {
        $today = wp_date('Y-m-d');
        if (empty($_GET['date'])) {
            return $today;
        }
        $requested = sanitize_text_field(wp_unslash($_GET['date']));
        $parsed    = \DateTimeImmutable::createFromFormat('!Y-m-d', $requested);
        return ($parsed && $parsed->format('Y-m-d') === $requested) ? $requested : $today;
    }

    private static function template($name, array $vars)
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        include RESTAURATION_BEELONG_DIR . 'templates/' . $name . '.php';
        return ob_get_clean();
    }

    private static function error($key, $lang)
    {
        return '<div class="alert alert-danger" role="alert"><strong>' . esc_html(I18n::t('error', $lang)) . ':</strong> ' .
            esc_html(I18n::t($key, $lang)) . '</div>';
    }
}
