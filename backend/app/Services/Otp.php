<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB, Hash};

class Otp
{
    public function __construct(private Sms $sms) {}

    public function send(string $phone, string $purpose): void
    {
        $row = DB::table('phone_codes')->where(compact('phone', 'purpose'));
        if ((clone $row)->where('updated_at', '>', now()->subMinute())->exists()) {
            return; // un envoi par minute au maximum
        }
        $code = (string) random_int(100000, 999999);
        DB::table('phone_codes')->updateOrInsert(compact('phone', 'purpose'), [
            'code_hash' => Hash::make($code), 'attempts' => 0,
            'expires_at' => now()->addMinutes(10), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->sms->send($phone, "Votre code : $code");
    }

    /** Cinq essais, usage unique. */
    public function check(string $phone, string $purpose, string $code): bool
    {
        $query = DB::table('phone_codes')->where(compact('phone', 'purpose'))
            ->where('expires_at', '>', now());
        if (! (clone $query)->where('attempts', '<', 5)->increment('attempts')) {
            return false;
        }
        $row = (clone $query)->first();
        if (! Hash::check($code, $row->code_hash)) {
            return false;
        }
        return DB::table('phone_codes')->where('id', $row->id)->delete() === 1;
    }
}
