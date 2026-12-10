<?php
defined('ABSPATH') || exit;

use RestaurationBeelong\Client;
use RestaurationBeelong\I18n;

$t = function ($key) use ($lang) {
    return I18n::t($key, $lang);
};

$categories = [];
$has_menu   = false;
$has_score  = false;
foreach ($restaurants as $rIdx => $restaurant) {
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
            if ($menu['nutri']['image'] !== '' || $menu['eco']['image'] !== '') {
                $has_score = true;
            }
        }
    }
}
asort($categories, SORT_NATURAL | SORT_FLAG_CASE);

$tz    = wp_timezone();
$today = new \DateTimeImmutable('now', $tz);

$price_badges = [
    'student'  => ['E', 'student_price'],
    'employee' => ['C', 'campus_price'],
    'doctoral' => ['D', 'phd_student_price'],
    'visitor'  => ['V', 'visitor_price'],
];
$price_order = ['student', 'employee', 'doctoral', 'visitor', 'other'];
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

            <div class="row my-3">
                <?php if (!$single) : ?>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="eprb-resto"><?php echo esc_html($t('restaurants_selection')); ?></label>
                            <select id="eprb-resto" class="select-multiple select-resto" multiple="multiple"
                                    data-placeholder="<?php echo esc_attr($t('restaurants_list')); ?>">
                                <?php foreach ($restaurants as $restaurant) : ?>
                                    <option value="<?php echo esc_attr($restaurant['id']); ?>"><?php echo esc_html($restaurant['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($categories) : ?>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="eprb-types"><?php echo esc_html($t('menus_selection')); ?></label>
                            <select id="eprb-types" class="select-multiple select-menu" multiple="multiple"
                                    data-placeholder="<?php echo esc_attr($t('menus_types')); ?>">
                                <?php foreach ($categories as $key => $label) : ?>
                                    <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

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
                            <th><?php echo esc_html($t('menu')); ?></th>
                            <th><?php echo esc_html($t('category')); ?></th>
                            <th><?php echo esc_html($t('allergens')); ?></th>
                            <?php if ($has_score) : ?>
                                <th><?php echo esc_html($t('nutri_score')); ?></th>
                                <th><?php echo esc_html($t('eco_score')); ?></th>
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
                                $title = $menu['name'] !== '' ? $menu['name'] : $formula['name'];
                                ?>
                        <tr class="eprb-row menuPage"
                            data-restoid="<?php echo esc_attr($restaurant['id']); ?>"
                            data-types="<?php echo esc_attr($type_keys); ?>">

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
                                <?php foreach ($menu['types'] as $type) : ?>
                                    <span class="badge badge-secondary"><?php echo esc_html($type['label']); ?></span>
                                <?php endforeach; ?>
                            </td>

                            <td class="eprb-allergens">
                                <?php foreach ($menu['allergens'] as $allergen) : ?>
                                    <span class="eprb-allergen">
                                        <?php if ($allergen['image'] !== '') : ?>
                                            <img src="<?php echo esc_url($allergen['image']); ?>" alt="" height="20" loading="lazy">
                                        <?php endif; ?>
                                        <?php echo esc_html($allergen['name']); ?>
                                    </span><br>
                                <?php endforeach; ?>
                            </td>

                            <?php if ($has_score) : ?>
                                <td class="eprb-score">
                                    <?php if ($menu['nutri']['image'] !== '') : ?>
                                        <img src="<?php echo esc_url($menu['nutri']['image']); ?>" alt="Score <?php echo esc_attr($menu['nutri']['letter']); ?>" height="55" loading="lazy">
                                    <?php endif; ?>
                                </td>
                                <td class="eprb-score">
                                    <?php if ($menu['eco']['image'] !== '') : ?>
                                        <img src="<?php echo esc_url($menu['eco']['image']); ?>" alt="Eco-Score <?php echo esc_attr($menu['eco']['letter']); ?>" height="55" loading="lazy">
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
                                    <span class="price" style="white-space: nowrap">
                                        <?php if (isset($price_badges[$price['code']])) : ?>
                                            <abbr title="<?php echo esc_attr($t($price_badges[$price['code']][1])); ?>" class="text-primary"><?php echo esc_html($price_badges[$price['code']][0]); ?></abbr>
                                        <?php elseif ($price['label'] !== '') : ?>
                                            <abbr class="text-primary"><?php echo esc_html($price['label']); ?></abbr>
                                        <?php endif; ?>
                                        <?php echo esc_html($amount); ?>
                                    </span><br>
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
