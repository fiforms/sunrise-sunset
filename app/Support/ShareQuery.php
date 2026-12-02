<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The short, shareable query-string format:
 *   ?year=2027&cities=1-4,7&zip=28146:Salisbury,28025:Concord
 * "cities" is a list of city ids (ranges allowed); "zip" is a list of ZIP[:column heading].
 */
class ShareQuery
{
    /** @return ?array<int,int> city ids, or null when the URL does not choose any */
    public static function cities(Request $request): ?array
    {
        $ids = [];
        foreach (explode(',', self::string($request, 'cities')) as $part) {
            if (preg_match('/^\s*(\d+)(?:\s*-\s*(\d+))?\s*$/', $part, $m)) {
                $from = (int) $m[1];
                $to = isset($m[2]) ? min((int) $m[2], $from + 999) : $from;
                for ($i = $from; $i <= $to; $i++) {
                    $ids[$i] = $i;
                }
            }
        }

        return $ids ? array_values($ids) : null;
    }

    /** @return array<int,array{zip:string,label:string}> unvalidated */
    public static function custom(Request $request): array
    {
        $custom = [];
        foreach (explode(',', self::string($request, 'zip')) as $part) {
            [$zip, $label] = array_pad(explode(':', $part, 2), 2, '');
            $zip = substr(preg_replace('/\D/', '', $zip), 0, 5);
            if ($zip !== '') {
                $custom[] = ['zip' => $zip, 'label' => mb_substr(trim($label), 0, 60)];
            }
        }

        return $custom;
    }

    /** "zip" query value for a list of ZIP/label pairs, e.g. 28146:Salisbury,28025 */
    public static function zipParam(array $custom): string
    {
        return implode(',', array_map(
            fn ($c) => $c['zip'].(($c['label'] ?? '') !== '' ? ':'.str_replace([',', ':'], ' ', $c['label']) : ''),
            $custom
        ));
    }

    /** A query value as a string; arrays (?zip[]=...) are ignored rather than crashing. */
    private static function string(Request $request, string $key): string
    {
        $v = $request->query($key, '');

        return is_string($v) ? $v : '';
    }
}
