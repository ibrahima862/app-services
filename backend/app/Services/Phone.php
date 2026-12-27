<?php
namespace App\Services;

class Phone
{
    /** Numéro mobile sénégalais au format +2217XXXXXXXX ; chaîne vide si invalide. */
    public static function normalize(string $raw): string
    {
        $n = preg_replace('/[\s.\-()]/', '', $raw);
        return preg_match('/^(?:\+221|00221)?(7\d{8})$/', $n, $m) ? '+221'.$m[1] : '';
    }
}
