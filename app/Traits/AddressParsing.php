<?php

namespace App\Traits;

trait AddressParsing
{
    public static function extractCounty(string $address): string
    {
        if (preg_match('/^(.{2,3}[縣市])/u', $address, $m)) {
            return $m[1];
        }
        return '';
    }

    public static function extractTown(string $address): string
    {
        if (preg_match('/^[\p{Han}]{2,3}[縣市]([\p{Han}]{1,3}[鄉鎮市區])/u', $address, $m)) {
            return $m[1];
        }
        return '';
    }
}
