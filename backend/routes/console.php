<?php
use App\Models\User;
use App\Services\Phone;
use Illuminate\Support\Facades\Artisan;

// Reprend les commandes terminées avant l'installation du suivi des soldes.
Artisan::command('ledger:backfill', function () {
    \App\Models\Order::where('status', 'COMPLETED')->get()->each(fn ($o) => \App\Services\Ledger::settle($o));
    $this->info('Soldes à jour.');
});

Artisan::command('orders:expire', function () {
    $stale = \App\Models\Order::where('status', 'SENT')->where('created_at', '<', now()->subMinutes(\App\Services\Settings::get('expire_minutes')))->get();
    foreach ($stale as $order) {
        if (\App\Models\Order::where('id', $order->id)->where('status', 'SENT')->update(['status' => 'EXPIRED'])) {
            $order->refresh()->record(User::findOrFail($order->client_id));
        }
    }
});
\Illuminate\Support\Facades\Schedule::command('orders:expire')->everyMinute();

Artisan::command('admin:create {phone} {name}', function (string $phone, string $name) {
    $phone = Phone::normalize($phone);
    $password = (string) $this->secret('Mot de passe (12 caractères minimum)');
    if ($phone === '' || strlen($password) < 12 || User::where('phone', $phone)->exists()) {
        $this->error('Numéro invalide ou déjà utilisé, ou mot de passe trop court.');
        return 1;
    }
    $user = User::create(['phone' => $phone, 'full_name' => $name, 'password' => $password]);
    $user->forceFill(['phone_verified_at' => now()])->save();
    $user->addRole('ADMIN');
    $this->info('Administrateur créé.');
});
