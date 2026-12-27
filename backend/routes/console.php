<?php
use App\Models\User;
use App\Services\Phone;
use Illuminate\Support\Facades\Artisan;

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
