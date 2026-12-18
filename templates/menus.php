<?php
defined('ABSPATH') || exit;

use RestaurationBeelong\Client;
use RestaurationBeelong\I18n;

$t = function ($key) use ($lang) {
    return I18n::t($key, $lang);
};

$grouped_restaurants = [];
$categories = [];
$scores     = [];
$ecos       = [];
$allergens  = [];
$has_menu   = false;
$has_score  = false;
$total_restaurants = 0;

// Campus comes from the settings (falls back to the group); restaurants without one go to "other".
$campus_key = function ($restaurant) {
    $campus = trim((string) (($restaurant['campus'] ?? '') !== '' ? $restaurant['campus'] : ($restaurant['group'] ?? '')));
    return $campus === '' ? 'other' : sanitize_title(remove_accents($campus));
};
$campus_label = function ($restaurant) use ($t) {
    $campus = trim((string) (($restaurant['campus'] ?? '') !== '' ? $restaurant['campus'] : ($restaurant['group'] ?? '')));
    return $campus === '' ? $t('campus_other') : $campus;
};

foreach ($restaurants as $rIdx => $restaurant) {
    $c_key   = $campus_key($restaurant);
    $c_label = $campus_label($restaurant);
    if (!isset($grouped_restaurants[$c_key])) {
        $grouped_restaurants[$c_key] = [
            'label' => $c_label,
            'items' => [],
        ];
    }

    $resto_key  = sanitize_title(remove_accents((string) ($restaurant['name'] ?? $rIdx)));
    $resto_name = trim((string) ($restaurant['name'] ?? ''));
    if ($resto_key !== '' && $resto_name !== '') {
        $grouped_restaurants[$c_key]['items'][$resto_key] = $resto_name;
        $total_restaurants++;
    }

    $rId           = $restaurant['id'] ?? ('idx_' . $rIdx);
    $rFormulasCnt  = isset($restaurant['formulas']) && is_array($restaurant['formulas']) ? count($restaurant['formulas']) : 0;
    $rMenusCnt     = 0;

    foreach ($restaurant['formulas'] as $formula) {
        foreach ($formula['menus'] as $menu) {
            $has_menu = true;
            $rMenusCnt++;
            foreach ($menu['types'] as $type) {
                $categories[$type['key']] = $type['label'];
            }
            if ($menu['nutri']['letter'] !== '') {
                $scores[strtolower($menu['nutri']['letter'][0])] = strtoupper($menu['nutri']['letter'][0]);
            }
            if ($menu['eco']['letter'] !== '') {
                $ecos[strtolower($menu['eco']['letter'][0])] = strtoupper($menu['eco']['letter'][0]);
            }
            foreach ($menu['allergens'] as $allergen) {
                $allergens[sanitize_title(remove_accents($allergen['name']))] = $allergen['name'];
            }
            if ($menu['nutri']['image'] !== '' || $menu['eco']['image'] !== '') {
                $has_score = true;
            }
        }
    }
}

uasort($grouped_restaurants, function ($a, $b) {
    return strnatcasecmp($a['label'], $b['label']);
});
foreach ($grouped_restaurants as &$group) {
    asort($group['items'], SORT_NATURAL | SORT_FLAG_CASE);
}
unset($group);

asort($allergens, SORT_NATURAL | SORT_FLAG_CASE);
asort($categories, SORT_NATURAL | SORT_FLAG_CASE);
ksort($scores);
ksort($ecos);

$show_restaurant = !$single && count($restaurants) > 1;

// Restaurant preselected by the shortcode (its option value is the slug of the restaurant name).
$default_resto = '';
foreach ($restaurants as $restaurant) {
    if (($selected ?? '') !== '' && $restaurant['id'] === $selected) {
        $default_resto = sanitize_title(remove_accents((string) ($restaurant['name'] ?? '')));
    }
}

$show_campus = !$single && $campuses;

$tz    = wp_timezone();
$today = new \DateTimeImmutable('now', $tz);

$price_badges = [
    'student'  => ['E', I18n::n('student_price')],
    'employee' => ['C', I18n::n('campus_price')],
    'doctoral' => ['D', I18n::n('phd_student_price')],
    'visitor'  => ['V', I18n::n('visitor_price')],
];
$price_order = ['student', 'employee', 'doctoral', 'visitor', 'other'];

// Sort rank of a grade: A+ = 0 (best) ... E = 14 (worst); no grade = 99 (always last).
$grade_rank = function ($letter) {
    $letter = (string) $letter;
    if ($letter === '' || $letter[0] < 'A' || $letter[0] > 'E') {
        return 99;
    }
    $mod = substr($letter, 1);
    return (ord($letter[0]) - 65) * 3 + ($mod === '+' ? 0 : ($mod === '-' ? 2 : 1));
};
?>
<div class="eprb eprb-menus container">
    <ul class="nav nav-tabs" role="tablist">
        <?php for ($i = 0; $i < 7; $i++) :
            $day    = $today->modify('+' . $i . ' days');
            $ymd    = $day->format('Y-m-d');
            $active = $ymd === $date ? 'active' : '';
            ?>
            <li class="nav-item<?php echo $i > 5 ? ' d-none d-sm-inline' : ''; ?>">
                <a class="nav-link <?php echo esc_attr($active); ?>" href="<?php echo esc_url(add_query_arg('date', $ymd)); ?>">
                    <?php echo esc_html(wp_date('D', $day->getTimestamp(), $tz)); ?>
                </a>
            </li>
        <?php endfor; ?>
    </ul>

    <div class="tab-content py-3">
        <?php if (!$has_menu) : ?>
            <div class="alert alert-danger" role="alert">
                <strong><?php echo esc_html($t('error')); ?>:</strong> <?php echo esc_html($t('error_nomenu')); ?>
            </div>
        <?php else : ?>

            <?php
            // [select class, id, label, placeholder, options, tag prefix]
            $flat_filters = [];
            if ($categories) {
                $flat_filters[] = ['select-menu', 'eprb-types', $t('menus_selection'), $t('menus_types'), $categories, ''];
            }
            if ($allergens) {
                $flat_filters[] = ['select-allergen', 'eprb-allergens', $t('allergens_selection'), $t('allergens_list'), $allergens, $t('without')];
            }
            ?>
            <?php if ($show_restaurant || $flat_filters) : ?>
            <div class="row my-3">
                <?php if ($show_restaurant) : ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="form-group">
                            <label for="eprb-restaurant"><?php echo esc_html($t('restaurant_selection')); ?></label>
                            <select id="eprb-restaurant" class="select-multiple select-restaurant" multiple="multiple" data-filter="true"
                                    data-tag-prefix=""
                                    data-placeholder="<?php echo esc_attr($t('restaurant_list')); ?>">
                                <?php foreach ($grouped_restaurants as $group) :
                                    if (empty($group['items'])) {
                                        continue;
                                    }
                                    ?>
                                    <optgroup label="<?php echo esc_attr($group['label']); ?>">
                                        <?php foreach ($group['items'] as $key => $label) : ?>
                                            <option value="<?php echo esc_attr($key); ?>"<?php selected($key, $default_resto); ?>><?php echo esc_html($label); ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>
                <?php foreach ($flat_filters as $f) : ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="form-group">
                            <label for="<?php echo esc_attr($f[1]); ?>"><?php echo esc_html($f[2]); ?></label>
                            <select id="<?php echo esc_attr($f[1]); ?>" class="select-multiple <?php echo esc_attr($f[0]); ?>" multiple="multiple" data-filter="true"
                                    data-tag-prefix="<?php echo esc_attr($f[5]); ?>"
                                    data-placeholder="<?php echo esc_attr($f[3]); ?>">
                                <?php foreach ($f[4] as $key => $label) : ?>
                                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="tag-group mb-3">
                <label><?php echo esc_html($t('search_filters')); ?></label>
                <div class="filterTags eprb-tags">
                    <a href="javascript:void(0)" class="tag tag-plain eprb-reset"><?php echo esc_html($t('reset_all')); ?><span class="remove" tabindex="-1" title="Remove">×</span></a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-restauration eprb-table">
                    <thead>
                        <tr>
                            <th class="eprb-image"><span class="sr-only screen-reader-text"><?php echo esc_html($t('image')); ?></span></th>
                            <th><?php echo esc_html($t('menu')); ?></th>
                            <th class="eprb-types-head"><?php echo esc_html($t('category')); ?></th>
                            <th><?php echo esc_html($t('allergens')); ?></th>
                            <?php if ($has_score) : ?>
                                <th class="eprb-sortable" data-sort="nutri" role="columnheader" aria-sort="none" tabindex="0" title="<?php echo esc_attr($t('sort')); ?>"><?php echo esc_html($t('nutri_score')); ?></th>
                                <th class="eprb-sortable" data-sort="eco" role="columnheader" aria-sort="none" tabindex="0" title="<?php echo esc_attr($t('sort')); ?>"><?php echo esc_html($t('eco_score')); ?></th>
                            <?php endif; ?>
                            <?php if (!$single) : ?><th><?php echo esc_html($t('restaurant')); ?></th><?php endif; ?>
                            <th><?php echo esc_html($t('price')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($restaurants as $restaurant) :
                        foreach ($restaurant['formulas'] as $formula) :
                            foreach ($formula['menus'] as $menu) :
                                $type_keys = implode(' ', array_map(function ($type) {
                                    return $type['key'];
                                }, $menu['types']));
                                $nutri_key = $menu['nutri']['letter'] !== '' ? strtolower($menu['nutri']['letter'][0]) : '';
                                $eco_key   = $menu['eco']['letter'] !== '' ? strtolower($menu['eco']['letter'][0]) : '';
                                $allergen_keys = implode(' ', array_map(function ($allergen) {
                                    return sanitize_title(remove_accents($allergen['name']));
                                }, $menu['allergens']));
                                $title = $menu['name'] !== '' ? $menu['name'] : $formula['name'];
                                ?>
                        <tr class="eprb-row menuPage"
                            data-restoid="<?php echo esc_attr($restaurant['id']); ?>"
                            data-restaurant="<?php echo esc_attr(sanitize_title(remove_accents((string) ($restaurant['name'] ?? '')))); ?>"
                            data-campus="<?php echo esc_attr($campus_key($restaurant)); ?>"
                            data-types="<?php echo esc_attr($type_keys); ?>"
                            data-allergens="<?php echo esc_attr($allergen_keys); ?>"
                            data-nutri="<?php echo esc_attr($nutri_key); ?>"
                            data-eco="<?php echo esc_attr($eco_key); ?>"
                            data-nutri-rank="<?php echo (int) $grade_rank($menu['nutri']['letter']); ?>"
                            data-eco-rank="<?php echo (int) $grade_rank($menu['eco']['letter']); ?>">

                            <td class="eprb-image">
                                <?php if ($menu['image'] !== '') : ?>
                                    <span class="eprb-thumb"><img src="<?php echo esc_url($menu['image']); ?>" alt="<?php echo esc_attr($title); ?>" width="64" height="64" loading="lazy" decoding="async"></span>
                                <?php endif; ?>
                            </td>

                            <td class="eprb-menu">
                                <strong><?php echo esc_html($title); ?></strong>
                                <?php if ($formula['name'] !== '' && $formula['name'] !== $title) : ?>
                                    <small class="text-muted d-block"><?php echo esc_html($formula['name']); ?></small>
                                <?php endif; ?>
                                <?php if (count($menu['items']) > 1 || ($menu['items'] && $menu['items'][0]['name'] !== $title)) : ?>
                                    <ul class="eprb-dishes list-unstyled mb-0">
                                        <?php foreach ($menu['items'] as $item) : ?>
                                            <li><?php echo esc_html($item['name']); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <?php if ($menu['origin'] !== '') : ?>
                                    <em class="d-block"><?php echo esc_html($t('origin') . ': ' . $menu['origin']); ?></em>
                                <?php endif; ?>
                                <?php if ($menu['details_url'] !== '') : ?>
                                    <a class="eprb-details" href="<?php echo esc_url($menu['details_url']); ?>" target="_blank" rel="noopener"><?php echo esc_html($t('details')); ?></a>
                                <?php endif; ?>
                            </td>

                            <td class="eprb-types">
                                <?php foreach ($menu['types'] as $type) :
                                    $type_label = (string) ($type['label'] ?? '');
                                    $type_icon  = trim((string) ($type['icon'] ?? ''));
                                    $has_ti     = $type_icon !== '' && (strpos($type_icon, 'ti-') === 0 || strpos($type_icon, 'ti ') === 0);
                                    $ti_class   = $has_ti && strpos($type_icon, 'ti ') !== 0 ? 'ti ' . $type_icon : $type_icon;
                                    ?>
                                    <span class="badge badge-secondary eprb-type-badge"<?php echo !empty($type['color']) ? ' style="color:' . esc_attr($type['color']) . '"' : ''; ?> title="<?php echo esc_attr($type_label); ?>" aria-label="<?php echo esc_attr($type_label); ?>">
                                        <?php if ($has_ti) : ?>
                                            <i class="<?php echo esc_attr($ti_class); ?>" aria-hidden="true"></i>
                                        <?php elseif ($type_icon !== '' && (preg_match('#^https?://#i', $type_icon) || strpos($type_icon, '/') === 0)) : ?>
                                            <img src="<?php echo esc_url($type_icon); ?>" alt="" height="16" loading="lazy">
                                        <?php else : ?>
                                            <?php echo esc_html($type_label); ?>
                                        <?php endif; ?>
                                    </span>
                                <?php endforeach; ?>
                            </td>

                            <td class="eprb-allergens">
                                <?php foreach ($menu['allergens'] as $allergen) : ?>
                                    <span class="eprb-allergen">
                                        <?php if ($allergen['image'] !== '') : ?>
                                            <img src="<?php echo esc_url($allergen['image']); ?>" alt="" height="16" loading="lazy">
                                        <?php endif; ?>
                                        <?php echo esc_html($allergen['name']); ?>
                                    </span>
                                <?php endforeach; ?>
                            </td>

                            <?php if ($has_score) : ?>
                                <td class="eprb-score">
                                    <?php if ($menu['nutri']['image'] !== '') : ?>
                                        <img src="<?php echo esc_url($menu['nutri']['image']); ?>" alt="Score <?php echo esc_attr($menu['nutri']['letter']); ?>" height="40" loading="lazy">
                                    <?php endif; ?>
                                </td>
                                <td class="eprb-score">
                                    <?php if ($menu['eco']['image'] !== '') : ?>
                                        <img src="<?php echo esc_url($menu['eco']['image']); ?>" alt="Eco-Score <?php echo esc_attr($menu['eco']['letter']); ?>" height="40" loading="lazy">
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                            <?php if (!$single) : ?>
                                <td class="restaurant">
                                    <?php if ($restaurant['url'] !== '') : ?>
                                        <a href="<?php echo esc_url($restaurant['url']); ?>"><?php echo esc_html($restaurant['name']); ?></a>
                                    <?php else : ?>
                                        <?php echo esc_html($restaurant['name']); ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                            <td class="prices">
                                <?php
                                $prices = $menu['prices'];
                                usort($prices, function ($a, $b) use ($price_order) {
                                    return array_search($a['code'], $price_order, true) - array_search($b['code'], $price_order, true);
                                });
                                foreach ($prices as $price) :
                                    $amount = $price['amount'] . ' ' . $price['currency'];
                                    ?>
                                    <span class="price">
                                        <?php if (isset($price_badges[$price['code']])) : ?>
                                            <abbr title="<?php echo esc_attr($t($price_badges[$price['code']][1])); ?>" class="text-primary"><?php echo esc_html($price_badges[$price['code']][0]); ?></abbr>
                                        <?php elseif ($price['label'] !== '') : ?>
                                            <abbr class="text-primary"><?php echo esc_html($price['label']); ?></abbr>
                                        <?php endif; ?>
                                        <?php echo esc_html($amount); ?>
                                    </span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                            <?php endforeach;
                        endforeach;
                    endforeach; ?>
                    </tbody>
                </table>
                <p class="eprb-empty" style="display:none"><?php echo esc_html($t('no_match')); ?></p>
            </div>

        <?php endif; ?>
    </div>
</div>
