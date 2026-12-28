<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class Settings
{
    public const KEYS = ['commission_rate', 'delivery_commission_rate', 'delivery_fee', 'debt_cap', 'expire_minutes'];

    /** La valeur réglée par l'administrateur, sinon celle du fichier de configuration. */
    public static function get(string $key): int
    {
        return (int) (DB::table('settings')->where('key', $key)->value('value') ?? config("pricing.$key"));
    }
}
