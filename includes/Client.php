<?php
namespace RestaurationBeelong;

defined('ABSPATH') || exit;

/**
 * Beelong GraphQL client: one request per restaurant (each has its own calendar
 * and API key), dispatched in parallel when possible, cached per restaurant,
 * date, and locale.
 */
class Client
{
    /** Daily menus and venue metadata. $locale is passed to shareDetails (required argument). */
    const QUERY_MENUS = <<<'GRAPHQL'
query GetCalendarMenus($filters: CalendarFilters!, $locale: String!, $enumLocale: Locale = FR) {
  publicClientCalendar(filters: $filters) {
    id
    entity {
      name
      url
      openingHours { day isOpen hours }
      closingDays { description startDate endDate }
    }
    formulas {
      id
      name
      date
      description
      prices { price priceType { id code(locale: $enumLocale) name(locale: $enumLocale) } }
      menus {
        menuId
        name
        date
        imageUrl
        meatOrigins
        ecoGrade { grade imageUrl }
        nutriGrade { grade imageUrl }
        shareDetails(locale: $locale)
        types { id name icon color }
        allergens { name imageUrl }
        pricesInFormula { price priceType { id code(locale: $enumLocale) name(locale: $enumLocale) } }
        recipes {
          id
          name
          hiddenFromPublic
          ecoGrade { grade imageUrl }
          nutriGrade { grade imageUrl }
          mealType { id name }
        }
      }
    }
  }
}
GRAPHQL;

    /**
     * @param string[] $ids  Restaurant slugs.
     * @param string   $date Date in YYYY-MM-DD format.
     * @param string   $lang Locale code ('fr' | 'en').
     * @return array{restaurants: array, failed: array<string,string>}
     */
    public static function fetch(array $ids, $date, $lang)
    {
        $confs       = Config::restaurants();
        $ttl         = self::ttl();
        $end         = (new \DateTimeImmutable($date))->modify('+1 day')->format('Y-m-d');
        $restaurants = [];
        $failed      = [];
        $requests    = [];
        $keys        = [];

        foreach ($ids as $id) {
            $conf = $confs[$id] ?? null;
            if (!$conf) {
                $failed[$id] = 'configuration';
                continue;
            }
            if (empty($conf['calendar_id']) || empty($conf['api_key'])) {
                $failed[$id] = 'configuration';
                continue;
            }

            $key = CACHE_PREFIX . md5(implode('|', [VERSION, 'm', $id, $date, $lang, $conf['calendar_id']]));
            if ($ttl > 0) {
                $cached = get_transient($key);
                if (is_array($cached)) {
                    $restaurants[$id] = $cached;
                    continue;
                }
                // Short negative cache avoids hammering the API after a transient error.
                if (get_transient($key . '_f')) {
                    $failed[$id] = 'recent failure';
                    continue;
                }
            }

            $variables = [
                'filters' => [
                    'id'        => $conf['calendar_id'],
                    'startDate' => $date,
                    'endDate'   => $end,
                ],
                'locale'  => strtoupper($lang),
            ];

            $keys[$id]     = $key;
            $requests[$id] = [
                'url'     => Config::api_url(),
                'type'    => 'POST',
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
                    'x-api-key'    => $conf['api_key'],
                ],
                'data'    => wp_json_encode([
                    'query'     => self::QUERY_MENUS,
                    'variables' => $variables,
                ]),
                'options' => ['timeout' => HTTP_TIMEOUT, 'verify' => true],
            ];
        }

        foreach (self::post_all($requests) as $id => $response) {
            $calendar = null;

            if ($response['code'] === 200) {
                $json = json_decode($response['body'], true);
                if (is_array($json) && empty($json['errors']) && !empty($json['data']['publicClientCalendar'])) {
                    $calendar = $json['data']['publicClientCalendar'];
                }
            }

            if ($calendar === null) {
                $failed[$id] = 'request failed';
                if ($ttl > 0) {
                    set_transient($keys[$id] . '_f', 1, 30);
                }
                continue;
            }

            $restaurants[$id] = Normalizer::restaurant($calendar, $id, $confs[$id], $date);
            if ($ttl > 0) {
                set_transient($keys[$id], $restaurants[$id], $ttl);
            }
        }

        return ['restaurants' => array_values($restaurants), 'failed' => $failed];
    }

    private static function ttl()
    {
        if (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'local') {
            return 0;
        }
        return max(0, (int) apply_filters('restauration_beelong_cache_ttl', CACHE_TTL));
    }

    private static function post_all(array $requests)
    {
        $results = [];
        if (!$requests) {
            return $results;
        }

        // Batch concurrent requests via bundled Requests library when available.
        if (count($requests) > 1 && class_exists('\WpOrg\Requests\Requests')) {
            $responses = \WpOrg\Requests\Requests::request_multiple($requests);
            foreach ($responses as $id => $r) {
                if (is_object($r) && isset($r->status_code)) {
                    $results[$id] = ['code' => (int) $r->status_code, 'body' => (string) $r->body, 'error' => ''];
                } else {
                    $results[$id] = [
                        'code'  => 0,
                        'body'  => '',
                        'error' => is_object($r) && method_exists($r, 'getMessage') ? $r->getMessage() : 'request failed',
                    ];
                }
            }
            return $results;
        }

        foreach ($requests as $id => $req) {
            $r = wp_remote_post($req['url'], [
                'headers'   => $req['headers'],
                'body'      => $req['data'],
                'timeout'   => $req['options']['timeout'],
                'sslverify' => $req['options']['verify'],
            ]);
            if (is_wp_error($r)) {
                $results[$id] = ['code' => 0, 'body' => '', 'error' => $r->get_error_message()];
            } else {
                $results[$id] = [
                    'code'  => (int) wp_remote_retrieve_response_code($r),
                    'body'  => (string) wp_remote_retrieve_body($r),
                    'error' => '',
                ];
            }
        }
        return $results;
    }
}
