<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

/**
 * UI string translations (FR / EN). Dynamic menu, type, and allergen labels come from Beelong.
 */
class I18n
{
    private static $strings = [
        'fr' => [
            // Daily offer view
            'restaurants_selection' => 'Sélection de restaurants',
            'menus_selection'       => 'Sélection de menus',
            'restaurants_list'      => 'Liste des restaurants',
            'menus_types'           => 'Types de menus',
            'search_filters'        => 'Filtres de recherche',
            'reset_all'             => 'Tout effacer',
            'offer'                 => 'Offre',
            'menu'                  => 'Menu',
            'dish'                  => 'Plat',
            'dish_type'             => 'Type de plat',
            'category'              => 'Catégorie',
            'nutri_score'           => 'Score',
            'eco_score'             => 'Eco-Score',
            'score'                 => 'Score',
            'restaurant'            => 'Restaurant',
            'price'                 => 'Prix',
            'origin'                => 'Provenance',
            'allergen'              => 'Allergène',
            'allergens'             => 'Allergènes',
            'details'               => 'Détails',
            'student_price'         => 'Prix étudiant/apprenti',
            'campus_price'          => 'Prix campus',
            'visitor_price'         => 'Prix visiteur',
            'phd_student_price'     => 'Prix doctorant',
            'no_match'              => 'Aucun menu ne correspond à ces filtres.',
            // Errors
            'error'                 => 'Erreur',
            'error_unavailable'     => 'données indisponibles',
            'error_nomenu'          => 'aucun menu disponible',
            'error_configuration'   => 'configuration manquante',
            'error_unknown_resto'   => 'restaurant inconnu',
            'warning_partial'       => 'Certains restaurants n’ont pas pu être chargés : ',
            // Weekdays
            'MONDAY'    => 'Lundi',
            'TUESDAY'   => 'Mardi',
            'WEDNESDAY' => 'Mercredi',
            'THURSDAY'  => 'Jeudi',
            'FRIDAY'    => 'Vendredi',
            'SATURDAY'  => 'Samedi',
            'SUNDAY'    => 'Dimanche',
        ],
        'en' => [
            'restaurants_selection' => 'Selection of restaurants',
            'menus_selection'       => 'Selection of menus',
            'restaurants_list'      => 'List of restaurants',
            'menus_types'           => 'Types of menus',
            'search_filters'        => 'Search filters',
            'reset_all'             => 'Reset all',
            'offer'                 => 'Offer',
            'menu'                  => 'Menu',
            'dish'                  => 'Dish',
            'dish_type'             => 'Course',
            'category'              => 'Category',
            'nutri_score'           => 'Score',
            'eco_score'             => 'Eco-Score',
            'score'                 => 'Score',
            'restaurant'            => 'Restaurant',
            'price'                 => 'Price',
            'origin'                => 'Origin',
            'allergen'              => 'Allergen',
            'allergens'             => 'Allergens',
            'details'               => 'Details',
            'student_price'         => 'Student/apprentice price',
            'campus_price'          => 'Campus price',
            'visitor_price'         => 'Visitor price',
            'phd_student_price'     => 'PhD student price',
            'no_match'              => 'No menu matches these filters.',
            'opening_time'          => 'Opening time',
            'closing'               => 'Holidays/Closing',
            'from'                  => 'From ',
            'to'                    => ' to ',
            'closed'                => 'closed',
            'error'                 => 'Error',
            'error_unavailable'     => 'data unavailable',
            'error_nomenu'          => 'no menu available',
            'error_configuration'   => 'missing configuration',
            'error_unknown_resto'   => 'unknown restaurant',
            'warning_partial'       => 'Some restaurants could not be loaded: ',
            'MONDAY'    => 'Monday',
            'TUESDAY'   => 'Tuesday',
            'WEDNESDAY' => 'Wednesday',
            'THURSDAY'  => 'Thursday',
            'FRIDAY'    => 'Friday',
            'SATURDAY'  => 'Saturday',
            'SUNDAY'    => 'Sunday',
        ],
    ];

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

    public static function t($key, $lang)
    {
        $lang = isset(self::$strings[$lang]) ? $lang : 'fr';
        return self::$strings[$lang][$key] ?? $key;
    }
}
