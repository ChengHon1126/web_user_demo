<?php

namespace App\Enums;

class Kpi
{
    public static function kpiGredient($score)
    {
        if ($score > 90) {
            return 'G1';
        } elseif ($score > 80) {
            return 'G2';
        } elseif ($score > 70) {
            return 'G3';
        } elseif ($score > 60) {
            return 'G4';
        } else {
            return 'G5';
        }
    }
}
