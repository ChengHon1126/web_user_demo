<?php

if (!function_exists('flattenArray')) {
    function flattenArray(array $array): array
    {
        $flat = [];
        foreach ($array as $sub) {
            if (is_array($sub) && !empty($sub)) {
                $flat = array_merge($flat, $sub);
            }
        }
        return $flat;
    }
}