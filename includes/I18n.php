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
            'image'                 => 'Image',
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
            'campus_selection'      => 'Sélection de campus',
            'campus_list'           => 'Liste des campus',
            'campus_other'          => 'Autres',
            'allergens_selection'   => 'Allergènes à éviter',
            'allergens_list'        => 'Choisir les allergènes',
            'without'               => 'Sans',
            'score_filter'          => 'Score',
            'score_choose'          => 'Choisir un score',
            'eco_filter'            => 'Eco-Score',
            'eco_choose'            => 'Choisir un Eco-Score',
            // Errors
            'error'                 => 'Erreur',
            'error_unavailable'     => 'données indisponibles',
            'error_nomenu'          => 'aucun menu disponible',
            'error_configuration'   => 'configuration manquante',
            'error_unknown_resto'   => 'restaurant inconnu',
            'warning_partial'       => 'Certains restaurants n’ont pas pu être chargés : ',
            // Admin page
            'admin_menu' => 'Restauration',
            'admin_api_url' => 'URL de l’API GraphQL',
            'admin_restaurants' => 'Restaurants',
            'admin_help' => 'Chaque restaurant a son propre calendrier et sa propre clé API. Les clés ne sont jamais réaffichées : laissez le champ vide pour conserver la clé actuelle. Le shortcode s’utilise ainsi :',
            'admin_col_slug' => 'Identifiant (slug)',
            'admin_col_campus' => 'Campus',
            'admin_col_group' => 'Groupe',
            'admin_col_name' => 'Nom (optionnel)',
            'admin_col_calendar' => 'Calendar ID',
            'admin_col_key' => 'Clé API',
            'admin_col_url' => 'URL (optionnel)',
            'admin_add' => '+ Ajouter un restaurant',
            'admin_remove' => 'Supprimer',
            'admin_save' => 'Enregistrer',
            'admin_key_unchanged' => '•••••••• (inchangée)',
            'admin_key_placeholder' => 'Clé API',
            'admin_confirm_remove' => 'Supprimer « %s » ? La suppression sera effective après « Enregistrer ».',
            'admin_saved' => 'Réglages enregistrés. Le cache des menus a été vidé.',
            'admin_not_saved' => 'Rien n’a été enregistré :',
            'admin_denied' => 'Accès refusé.',
            'admin_err_no_slug' => 'Un restaurant n’a pas d’identifiant (slug).',
            'admin_err_dup' => 'L’identifiant « %s » est utilisé plusieurs fois.',
            'admin_err_cal' => '%s : le calendar_id est obligatoire.',
            'admin_err_key' => '%s : la clé API est obligatoire.',
            'admin_err_url' => '%s : URL invalide.',
            'admin_err_group' => 'Le groupe « %s » porte le même nom qu’un restaurant.',
            'admin_err_api_required' => 'L’URL de l’API est obligatoire.',
            'admin_err_api_https' => 'L’URL de l’API doit commencer par https://.',
            'admin_err_none' => 'Ajoutez au moins un restaurant.',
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
            'image'                 => 'Image',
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
            'campus_selection'      => 'Selection of campuses',
            'campus_list'           => 'List of campuses',
            'campus_other'          => 'Other',
            'allergens_selection'   => 'Allergens to avoid',
            'allergens_list'        => 'Select allergens',
            'without'               => 'Without',
            'score_filter'          => 'Score',
            'score_choose'          => 'Select a score',
            'eco_filter'            => 'Eco-Score',
            'eco_choose'            => 'Select an Eco-Score',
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
            // Admin page
            'admin_menu' => 'Restaurants',
            'admin_api_url' => 'GraphQL API URL',
            'admin_restaurants' => 'Restaurants',
            'admin_help' => 'Each restaurant has its own calendar and API key. Keys are never displayed again: leave the field empty to keep the current key. Use the shortcode like this:',
            'admin_col_slug' => 'Identifier (slug)',
            'admin_col_campus' => 'Campus',
            'admin_col_group' => 'Group',
            'admin_col_name' => 'Name (optional)',
            'admin_col_calendar' => 'Calendar ID',
            'admin_col_key' => 'API key',
            'admin_col_url' => 'URL (optional)',
            'admin_add' => '+ Add a restaurant',
            'admin_remove' => 'Delete',
            'admin_save' => 'Save',
            'admin_key_unchanged' => '•••••••• (unchanged)',
            'admin_key_placeholder' => 'API key',
            'admin_confirm_remove' => 'Delete “%s”? The deletion takes effect after you click “Save”.',
            'admin_saved' => 'Settings saved. The menu cache has been cleared.',
            'admin_not_saved' => 'Nothing was saved:',
            'admin_denied' => 'Access denied.',
            'admin_err_no_slug' => 'A restaurant has no identifier (slug).',
            'admin_err_dup' => 'The identifier “%s” is used more than once.',
            'admin_err_cal' => '%s: calendar_id is required.',
            'admin_err_key' => '%s: the API key is required.',
            'admin_err_url' => '%s: invalid URL.',
            'admin_err_group' => 'The group “%s” has the same name as a restaurant.',
            'admin_err_api_required' => 'The API URL is required.',
            'admin_err_api_https' => 'The API URL must start with https://.',
            'admin_err_none' => 'Add at least one restaurant.',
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

    /** Language of the admin user (their profile language), 'fr' or 'en'. */
    public static function admin_lang()
    {
        $locale = function_exists('get_user_locale') ? get_user_locale() : get_locale();
        return strpos((string) $locale, 'en') === 0 ? 'en' : 'fr';
    }

    public static function t($key, $lang)
    {
        $lang = isset(self::$strings[$lang]) ? $lang : 'fr';
        return self::$strings[$lang][$key] ?? $key;
    }
}
