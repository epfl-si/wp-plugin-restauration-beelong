<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

/**
 * Normalizes Beelong GraphQL `publicClientCalendar` payloads into template-ready arrays.
 *
 * Restaurant: id, name, group, url, hours[], closings[], formulas[]
 * Formula:    name, description, menus[]
 * Menu:       id, name, image, items[{name, main, type, nutri, eco}], types[{key, label}],
 *             origin, details_url, allergens[{name, image}],
 *             prices[{code, label, amount, currency}], nutri, eco
 */
class Normalizer
{
    const DAYS = ['MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY'];

    public static function restaurant(array $cal, $id, array $conf, $date)
    {
        $entity = isset($cal['entity']) && is_array($cal['entity']) ? $cal['entity'] : [];
        $name   = trim((string) ($entity['name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($conf['name'] ?? ''));
        }
        if ($name === '') {
            $name = ucwords(str_replace(['_', '-'], ' ', (string) $id));
        }

        return [
            'id'       => (string) $id,
            'name'     => $name,
            'group'    => (string) ($conf['group'] ?? ''),
            'campus'   => trim((string) ($conf['campus'] ?? '')),
            'url'      => (string) ($conf['url'] ?? ($entity['url'] ?? '')),
            'hours'    => self::hours($entity['openingHours'] ?? []),
            'closings' => self::closings($entity['closingDays'] ?? []),
            'formulas' => self::formulas($cal['formulas'] ?? [], $date),
        ];
    }

    /** Returns one entry per day with parsed `[start, end]` time ranges, or raw string if unparseable. */
    private static function hours($rows)
    {
        $by_day = [];
        foreach ((array) $rows as $row) {
            if (!empty($row['day'])) {
                $by_day[$row['day']] = $row;
            }
        }

        $out = [];
        foreach (self::DAYS as $day) {
            if (!isset($by_day[$day])) {
                continue;
            }
            $row     = $by_day[$day];
            $is_open = !empty($row['isOpen']);
            $raw     = trim((string) ($row['hours'] ?? ''));
            $ranges  = [];

            if ($is_open && $raw !== '') {
                foreach (preg_split('/\R/', $raw) as $line) {
                    if (preg_match('/^\s*(\d{1,2})\s*[:hH]\s*(\d{2})?\s*[-–—]\s*(\d{1,2})\s*[:hH]\s*(\d{2})?\s*$/u', $line, $m)) {
                        $ranges[] = [
                            sprintf('%02d:%02d', $m[1], $m[2] !== '' ? $m[2] : 0),
                            sprintf('%02d:%02d', $m[3], isset($m[4]) && $m[4] !== '' ? $m[4] : 0),
                        ];
                    }
                }
            }

            $out[] = [
                'day'     => $day,
                'is_open' => $is_open,
                'ranges'  => $ranges,
                // Keep raw text only when range parsing yields no intervals.
                'raw'     => ($is_open && !$ranges) ? $raw : '',
            ];
        }
        return $out;
    }

    /** Filters out past closures and sorts upcoming/active ones chronologically by start date. */
    private static function closings($rows)
    {
        $today = function_exists('wp_date') ? wp_date('Y-m-d') : date('Y-m-d');
        $out   = [];
        foreach ((array) $rows as $row) {
            $start = substr((string) ($row['startDate'] ?? ''), 0, 10);
            $end   = substr((string) ($row['endDate'] ?? ''), 0, 10);
            if ($end !== '' && $end < $today) {
                continue;
            }
            $out[] = [
                'note'  => trim((string) ($row['description'] ?? '')),
                'start' => $start,
                'end'   => $end,
            ];
        }
        usort($out, function ($a, $b) {
            return strcmp($a['start'], $b['start']);
        });
        return $out;
    }

    private static function formulas($formulas, $date)
    {
        $out = [];
        foreach ((array) $formulas as $formula) {
            $menus = [];
            foreach ((array) ($formula['menus'] ?? []) as $menu) {
                if (!empty($menu['date']) && substr((string) $menu['date'], 0, 10) !== $date) {
                    continue;
                }
                $menus[] = self::menu($menu, $formula);
            }
            if ($menus) {
                $out[] = [
                    'name'        => trim((string) ($formula['name'] ?? '')),
                    'description' => trim((string) ($formula['description'] ?? '')),
                    'menus'       => $menus,
                ];
            }
        }
        return $out;
    }

    private static function menu(array $menu, array $formula)
    {
        // Exclude recipes marked hiddenFromPublic or lacking a name.
        $items    = [];
        $has_main = false;
        foreach ((array) ($menu['recipes'] ?? []) as $recipe) {
            if (!empty($recipe['hiddenFromPublic']) || trim((string) ($recipe['name'] ?? '')) === '') {
                continue;
            }
            $type     = (string) ($recipe['mealType']['name'] ?? '');
            $is_main  = (bool) preg_match('/^(plat|main|hauptgang|hauptgericht|piatto)/iu', $type);
            $has_main = $has_main || $is_main;
            $items[]  = [
                'name'  => trim($recipe['name']),
                'main'  => $is_main,
                'type'  => trim($type),
                'nutri' => self::grade($recipe['nutriGrade'] ?? null),
                'eco'   => self::grade($recipe['ecoGrade'] ?? null),
            ];
        }
        if (!$items) {
            $items[] = [
                'name'  => trim((string) ($menu['name'] ?? '')),
                'main'  => true,
                'type'  => '',
                'nutri' => self::grade($menu['nutriGrade'] ?? null),
                'eco'   => self::grade($menu['ecoGrade'] ?? null),
            ];
        } elseif (!$has_main) {
            $items[0]['main'] = true;
        }

        // Use Beelong type ID for a locale-independent key.
        $types = [];
        foreach ((array) ($menu['types'] ?? []) as $type) {
            $label = trim((string) ($type['name'] ?? ''));
            if ($label === '') {
                continue;
            }
            $source      = (string) ($type['id'] ?? '') !== '' ? $type['id'] : $label;
            $key         = 't-' . sanitize_html_class(sanitize_title(remove_accents((string) $source)));
            $types[$key] = [
                'key'   => $key,
                'label' => $label,
                'icon'  => trim((string) ($type['icon'] ?? '')),
                'color' => self::color($type['color'] ?? ''),
            ];
        }

        $allergens = [];
        foreach ((array) ($menu['allergens'] ?? []) as $allergen) {
            if (trim((string) ($allergen['name'] ?? '')) === '') {
                continue;
            }
            $allergens[] = [
                'name'  => trim($allergen['name']),
                'image' => (string) ($allergen['imageUrl'] ?? ''),
            ];
        }

        // Menu-level prices within a formula override formula-level prices.
        $raw_prices = !empty($menu['pricesInFormula']) ? $menu['pricesInFormula'] : ($formula['prices'] ?? []);
        $prices     = [];
        foreach ((array) $raw_prices as $price) {
            if (!isset($price['price'])) {
                continue;
            }
            $label    = trim((string) ($price['priceType']['name'] ?? ''));
            $ptype    = trim((string) ($price['priceType']['code'] ?? ''));
            $prices[] = [
                'code'     => self::price_code($ptype . ' ' . $label),
                'label'    => $label === '-' ? '' : $label,
                'amount'   => number_format(((int) $price['price']) / 100, 2, '.', ''),
                'currency' => 'CHF',
            ];
        }

        return [
            'id'          => (string) ($menu['menuId'] ?? ''),
            'name'        => trim((string) ($menu['name'] ?? '')),
            'items'       => $items,
            'types'       => array_values($types),
            'image'       => trim((string) ($menu['imageUrl'] ?? '')),
            'origin'      => trim((string) ($menu['meatOrigins'] ?? '')),
            'details_url' => (string) ($menu['shareDetails'] ?? ''),
            'allergens'   => $allergens,
            'prices'      => $prices,
            'nutri'       => self::menu_grade($menu['nutriGrade'] ?? null, array_column($items, 'nutri')),
            'eco'         => self::menu_grade($menu['ecoGrade'] ?? null, array_column($items, 'eco')),
        ];
    }

    /** Accepts #rgb / #rrggbb (with or without #); anything else is dropped. */
    private static function color($value)
    {
        $value = ltrim(trim((string) $value), '#');
        return preg_match('/^([0-9a-f]{3}|[0-9a-f]{6})$/i', $value) ? '#' . strtolower($value) : '';
    }

    /** Uses menu-level grade if present; otherwise falls back to worst recipe grade (A+ is best, E is worst). */
    private static function menu_grade($menu_grade, array $recipe_grades)
    {
        $g = self::grade($menu_grade);
        if ($g['image'] !== '' || $g['letter'] !== '') {
            return $g;
        }
        $rank = function ($letter) {
            $base = substr($letter, 0, 1);
            $mod  = substr($letter, 1);
            return (ord($base) - 65) * 3 + ($mod === '+' ? 0 : ($mod === '-' ? 2 : 1));
        };
        $worst = null;
        foreach ($recipe_grades as $rg) {
            if ($rg['letter'] === '' && $rg['image'] === '') {
                continue;
            }
            if ($worst === null || $rank($rg['letter'] ?: 'A') > $rank($worst['letter'] ?: 'A')) {
                $worst = $rg;
            }
        }
        return $worst ?: $g;
    }

    /** Maps `A_MIN`..`E` enum values to compact display grades (`A-`, `A`, `A+`; `E` has no modifier). */
    private static function grade($grade)
    {
        $image  = is_array($grade) ? (string) ($grade['imageUrl'] ?? '') : '';
        $letter = '';
        if (is_array($grade) && !empty($grade['grade']) && preg_match('/^([A-E])(?:_(MIN|MID|MAX))?$/', $grade['grade'], $m)) {
            $mod    = $m[2] ?? '';
            $letter = $m[1] === 'E' ? 'E' : $m[1] . ($mod === 'MIN' ? '-' : ($mod === 'MAX' ? '+' : ''));
        }
        return ['letter' => $letter, 'image' => $image];
    }

    /** Maps price type labels/codes to normalized categories: student, employee, doctoral, visitor, or other. */
    private static function price_code($label)
    {
        $n = strtolower(remove_accents($label));
        if (preg_match('/etudiant|apprenti|student/', $n)) {
            return 'student';
        }
        if (preg_match('/collaborateur|campus|employ|mitarbeit/', $n)) {
            return 'employee';
        }
        if (preg_match('/doctorant|phd|doktorand/', $n)) {
            return 'doctoral';
        }
        if (preg_match('/externe|visiteur|visitor|extern/', $n)) {
            return 'visitor';
        }
        return 'other';
    }
}
