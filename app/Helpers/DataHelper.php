<?php

namespace App\Helpers;

/**
 * Class DataHelper.
 *
 * @package namespace App\Helpers;
 */
class DataHelper
{

    public static function filterArrayWithKeys(array $array, array $keys): array
    {
        $filtered = array_filter(
            $array,
            function ($key) use ($keys) {
                return in_array($key, $keys, true);
            },
            ARRAY_FILTER_USE_KEY
        );

        return array_map(static function ($item) {
            return filter_var($item, FILTER_SANITIZE_STRING, FILTER_FLAG_NO_ENCODE_QUOTES);
        }, $filtered);
    }

    public static function getTranslatableFieldsVariations(array $fields, array $locals): array
    {
        $translatableFields = [];
        unset($locals['es']);
        $locals = array_replace($locals, ["en", "ar"]);
        foreach ($fields as $field) {
            foreach ($locals as $local) {
                $translatableFields[] = $field . ':' . $local;
            }
        }

        return $translatableFields;
    }

    /**
     * Calculate percentage from 2 numbers
     * @param float $achieved
     * @param float $total
     * @return float  percentage value
     */
    public static function calculatePercentage(float $achieved, float $total): float
    {
        $percentage = 0;
        if ($total > 0 && $achieved > 0) {
            $percentage = ($achieved / $total) * 100;
        }
        return floor($percentage);
    }

    /**
     * Calculate Average from 2 numbers
     * @param float $achieved
     * @param float $total
     * @return float  Average value
     */
    public static function calculateAverage(float $achieved, float $total): float
    {
        $average = 0;
        if ($total > 0 && $achieved > 0) {
            $average = ($achieved / $total);
        }
        return $average;
    }

    /**
     * check if var under validation has value or not
     * @param String $value
     * @return Boolean
     */
    public static function isSetValue($value)
    {
        if ($value) {
            return true;
        }
        return false;
    }
}
