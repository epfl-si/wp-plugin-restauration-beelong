<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

/**
 * Settings page (top-level admin menu): API endpoint and list of restaurants.
 *
 * API keys are never printed back into the page. A blank key field on an existing
 * restaurant means "keep the current key".
 */
class Admin
{
    const PAGE   = 'restauration-beelong';
    const ACTION = 'restauration_beelong_save';

    private static $hook = '';

    private static function t($key)
    {
        return I18n::t($key, I18n::admin_lang());
    }

    public static function register()
    {
        add_action('admin_menu', [__CLASS__, 'menu']);
    }

    public static function menu()
    {
        // Single top-level page (no submenu): the form itself.
        self::$hook = add_menu_page(
            'Restauration Beelong',
            self::t('admin_menu'),
            'manage_options',
            self::PAGE,
            [__CLASS__, 'render'],
            'dashicons-food',
            58
        );
        add_action('load-' . self::$hook, [__CLASS__, 'handle_post']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
    }

    public static function assets($hook)
    {
        if ($hook !== self::$hook) {
            return;
        }
        wp_enqueue_script('restauration-beelong-admin', RESTAURATION_BEELONG_URL . 'assets/js/admin.js', [], VERSION, true);
        wp_localize_script('restauration-beelong-admin', 'rbAdmin', [
            'confirmRemove' => self::t('admin_confirm_remove'),
        ]);
    }

    /**
     * Validates submitted rows and builds the JSON structure stored in the option.
     *
     * @param array $rows     Submitted rows (already unslashed).
     * @param array $existing Current restaurants (slug => data), used to keep API keys.
     * @return array{tree: array, errors: string[]}
     */
    public static function build(array $rows, array $existing)
    {
        $tree   = [];
        $errors = [];
        $seen   = [];
        $slugs  = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $slug  = sanitize_key((string) ($row['slug'] ?? ''));
            $cal   = trim(sanitize_text_field((string) ($row['calendar_id'] ?? '')));
            $key   = trim(sanitize_text_field((string) ($row['api_key'] ?? '')));
            $campus = trim(sanitize_text_field((string) ($row['campus'] ?? '')));
            $name  = trim(sanitize_text_field((string) ($row['name'] ?? '')));
            $url   = trim((string) ($row['url'] ?? ''));
            $orig  = sanitize_key((string) ($row['orig'] ?? ''));

            if ($slug === '' && $cal === '' && $key === '' && $name === '' && $url === '' && $campus === '') {
                continue; // empty row
            }
            if ($slug === '') {
                $errors[] = self::t('admin_err_no_slug');
                continue;
            }
            if (isset($seen[$slug])) {
                $errors[] = sprintf(self::t('admin_err_dup'), $slug);
                continue;
            }
            $seen[$slug] = true;

            if ($cal === '') {
                $errors[] = sprintf(self::t('admin_err_cal'), $slug);
            }
            if ($key === '' && $orig !== '' && !empty($existing[$orig]['api_key'])) {
                $key = (string) $existing[$orig]['api_key'];
            }
            if ($key === '') {
                $errors[] = sprintf(self::t('admin_err_key'), $slug);
            }
            if ($url !== '') {
                $url = esc_url_raw($url);
                if ($url === '') {
                    $errors[] = sprintf(self::t('admin_err_url'), $slug);
                }
            }

            $leaf = ['calendar_id' => $cal, 'api_key' => $key];
            if ($name !== '') {
                $leaf['name'] = $name;
            }
            if ($campus !== '') {
                $leaf['campus'] = $campus;
            }
            if ($url !== '') {
                $leaf['url'] = $url;
            } else {
                $tree[$slug] = $leaf;
            }
            $slugs[$slug] = $campus;
        }

        // A campus name must not collide with a top-level restaurant slug.
        foreach (array_unique(array_filter($slugs)) as $campus) {
            if (isset($slugs[$campus]) && $slugs[$campus] === '') {
                $errors[] = sprintf(self::t('admin_err_campus'), $campus);
            }
        }

        return ['tree' => $tree, 'errors' => $errors];
    }

    /** Validates the GraphQL endpoint. Returns [url, error]. */
    public static function clean_api_url($raw)
    {
        $url = esc_url_raw(trim((string) $raw));
        if ($url === '') {
            return ['', self::t('admin_err_api_required')];
        }
        $local = function_exists('wp_get_environment_type') && wp_get_environment_type() === 'local';
        if (strpos($url, 'https://') !== 0 && !($local && strpos($url, 'http://') === 0)) {
            return [$url, self::t('admin_err_api_https')];
        }
        return [$url, ''];
    }

    private static $posted = null;
    private static $errors = [];

    public static function handle_post()
    {
        if (empty($_POST['action']) || $_POST['action'] !== self::ACTION) {
            return;
        }
        if (!current_user_can('manage_options')) {
            wp_die(esc_html(self::t('admin_denied')), 403);
        }
        check_admin_referer(self::ACTION);

        $post = wp_unslash($_POST);
        $rows = isset($post['restaurants']) && is_array($post['restaurants']) ? $post['restaurants'] : [];
        list($url, $url_error) = self::clean_api_url($post['api_url'] ?? '');
        $built = self::build($rows, Config::restaurants());

        $errors = $built['errors'];
        if ($url_error !== '') {
            array_unshift($errors, $url_error);
        }
        if (!$built['tree']) {
            $errors[] = self::t('admin_err_none');
        }

        if ($errors) {
            // Nothing is saved: show the form again with what was typed.
            self::$errors = $errors;
            self::$posted = ['api_url' => $url, 'rows' => $rows];
            return;
        }

        update_option(Config::OPTION_API_URL, $url);
        update_option(Config::OPTION_RESTAURANTS, wp_json_encode($built['tree'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        self::flush_cache();

        wp_safe_redirect(add_query_arg(['page' => self::PAGE, 'saved' => 1], admin_url('admin.php')));
        exit;
    }

    /** Removes cached menus (including cached failures) so changes apply immediately. */
    private static function flush_cache()
    {
        global $wpdb;
        $like = $wpdb->esc_like('_transient_' . CACHE_PREFIX) . '%';
        $like_timeout = $wpdb->esc_like('_transient_timeout_' . CACHE_PREFIX) . '%';
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $like_timeout));
    }

    public static function render()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (self::$posted !== null) {
            $api_url = self::$posted['api_url'];
            $rows    = array_values(array_filter(self::$posted['rows'], 'is_array'));
        } else {
            $api_url = Config::api_url();
            $rows    = [];
            foreach (Config::restaurants() as $slug => $r) {
                $rows[] = [
                    'slug'        => $slug,
                    'orig'        => $slug,
                    'campus'      => $r['campus'] ?? '',
                    'name'        => $r['name'] ?? '',
                    'calendar_id' => $r['calendar_id'] ?? '',
                    'url'         => $r['url'] ?? '',
                    'has_key'     => !empty($r['api_key']),
                ];
            }
        }
        $existing = Config::restaurants();
        ?>
        <div class="wrap">
            <h1>Restauration Beelong</h1>

            <?php if (!empty($_GET['saved'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html(self::t('admin_saved')); ?></p></div>
            <?php endif; ?>
            <?php if (self::$errors) : ?>
                <div class="notice notice-error"><p><strong><?php echo esc_html(self::t('admin_not_saved')); ?></strong></p>
                    <ul style="list-style:disc;margin-left:1.5em">
                        <?php foreach (self::$errors as $error) : ?>
                            <li><?php echo esc_html($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(add_query_arg('page', self::PAGE, admin_url('admin.php'))); ?>" autocomplete="off">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                <?php wp_nonce_field(self::ACTION); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="rb-api-url"><?php echo esc_html(self::t('admin_api_url')); ?></label></th>
                        <td>
                            <input id="rb-api-url" name="api_url" type="url" class="regular-text code" value="<?php echo esc_attr($api_url); ?>" placeholder="https://…/graphql" required>
                        </td>
                    </tr>
                </table>

                <h2><?php echo esc_html(self::t('admin_restaurants')); ?></h2>
                <p class="description">
                    <?php echo esc_html(self::t('admin_help')); ?>
                    <code>[restauration_beelong resto="identifiant"]</code>.
                </p>

                <table class="widefat striped" id="rb-restaurants">
                    <thead>
                        <tr>
                            <th><?php echo esc_html(self::t('admin_col_slug')); ?></th>
                            <th><?php echo esc_html(self::t('admin_col_campus')); ?></th>
                            <th><?php echo esc_html(self::t('admin_col_name')); ?></th>
                            <th><?php echo esc_html(self::t('admin_col_calendar')); ?></th>
                            <th><?php echo esc_html(self::t('admin_col_key')); ?></th>
                            <th><?php echo esc_html(self::t('admin_col_url')); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $row) : self::row($i, $row, $existing); endforeach; ?>
                    </tbody>
                </table>

                <p>
                    <button type="button" class="button" id="rb-add"><?php echo esc_html(self::t('admin_add')); ?></button>
                </p>

                <?php submit_button(self::t('admin_save')); ?>
            </form>

            <template id="rb-row-template">
                <?php self::row('__i__', [], []); ?>
            </template>
        </div>
        <?php
    }

    private static function row($i, array $row, array $existing)
    {
        $orig    = sanitize_key((string) ($row['orig'] ?? ''));
        $has_key = !empty($row['has_key']) || ($orig !== '' && !empty($existing[$orig]['api_key']));
        $n       = 'restaurants[' . $i . ']';
        ?>
        <tr class="rb-row">
            <td>
                <input type="text" name="<?php echo esc_attr($n); ?>[slug]" value="<?php echo esc_attr($row['slug'] ?? ''); ?>" class="regular-text code" pattern="[a-z0-9_\-]+" placeholder="montreux_jazz">
                <input type="hidden" name="<?php echo esc_attr($n); ?>[orig]" value="<?php echo esc_attr($orig); ?>">
            </td>
            <td><input type="text" name="<?php echo esc_attr($n); ?>[campus]" value="<?php echo esc_attr($row['campus'] ?? ''); ?>" placeholder="EPFL"></td>
            <td><input type="text" name="<?php echo esc_attr($n); ?>[name]" value="<?php echo esc_attr($row['name'] ?? ''); ?>"></td>
            <td><input type="text" name="<?php echo esc_attr($n); ?>[calendar_id]" value="<?php echo esc_attr($row['calendar_id'] ?? ''); ?>" class="code"></td>
            <td>
                <input type="password" name="<?php echo esc_attr($n); ?>[api_key]" value="<?php echo esc_attr($row['api_key'] ?? ''); ?>" autocomplete="new-password"
                       placeholder="<?php echo $has_key ? esc_attr(self::t('admin_key_unchanged')) : esc_attr(self::t('admin_key_placeholder')); ?>">
            </td>
            <td><input type="url" name="<?php echo esc_attr($n); ?>[url]" value="<?php echo esc_attr($row['url'] ?? ''); ?>" placeholder="https://…"></td>
            <td><button type="button" class="button-link button-link-delete rb-remove"><?php echo esc_html(self::t('admin_remove')); ?></button></td>
        </tr>
        <?php
    }
}
