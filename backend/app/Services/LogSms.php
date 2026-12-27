<?php
namespace App\Services;

use Illuminate\Support\Facades\Log;

/** Simulation de développement : le code est écrit dans le journal, aucun SMS ne part. */
class LogSms implements Sms
{
    public function send(string $phone, string $message): void
    {
        abort_unless(app()->environment('local', 'testing'), 503, 'Aucun fournisseur SMS configuré.');
        Log::info("SMS $phone : $message");
    }
}
