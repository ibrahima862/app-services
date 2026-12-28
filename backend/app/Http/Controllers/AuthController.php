<?php
namespace App\Http\Controllers;

use App\Models\{CourierProfile, Provider, User};
use App\Services\{Otp, Phone};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Validation\Rule;

class AuthController
{
    public function register(Request $r, Otp $otp)
    {
        $r->merge(['phone' => Phone::normalize((string) $r->input('phone'))]);
        $zone = Rule::exists('zones', 'id')->where('active', true)->whereNot('type', 'region');
        $data = $r->validate([
            'role' => 'required|in:CLIENT,PRESSING,LIVREUR',
            'full_name' => 'required|string|max:120',
            'phone' => ['required', Rule::unique('users')->whereNotNull('phone_verified_at')],
            'email' => ['nullable', 'email', Rule::unique('users')->whereNotNull('phone_verified_at')],
            'password' => 'required|string|min:8|max:128',
            'trade_name' => 'required_if:role,PRESSING|string|max:120',
            'address' => 'required_if:role,PRESSING|string|max:255',
            'vehicle_type' => 'required_if:role,LIVREUR|in:moto,voiture,tricycle,velo,pied',
            'plate' => 'nullable|string|max:20',
            'zone_id' => ['exclude_if:role,CLIENT', 'required', 'uuid', $zone],
        ]);

        DB::transaction(function () use ($data) {
            // Une inscription jamais vérifiée est remplacée.
            User::whereNull('phone_verified_at')
                ->where(fn ($q) => $q->where('phone', $data['phone'])
                    ->when($data['email'] ?? null, fn ($q, $email) => $q->orWhere('email', $email)))
                ->delete();
            $user = User::create($data);
            $user->addRole($data['role']);
            if ($data['role'] === 'PRESSING') {
                Provider::create($data + ['owner_id' => $user->id]);
            } elseif ($data['role'] === 'LIVREUR') {
                CourierProfile::create($data + ['user_id' => $user->id]);
            }
        });
        $otp->send($data['phone'], 'register');

        return response()->json(['message' => 'Code envoyé.'], 201);
    }

    /** Le mot de passe est redemandé : le code seul n'active pas le compte d'un tiers. */
    public function verify(Request $r, Otp $otp)
    {
        $data = $this->validated($r, ['password' => 'required|string', 'code' => 'required|digits:6']);
        $user = User::where('phone', $data['phone'])->whereNull('phone_verified_at')->first();
        abort_unless($user && Hash::check($data['password'], $user->password)
            && $otp->check($data['phone'], 'register', $data['code']), 422, 'Code ou mot de passe incorrect.');
        $user->forceFill(['phone_verified_at' => now()])->save();

        return $this->session($user);
    }

    public function login(Request $r)
    {
        $data = $this->validated($r, ['password' => 'required|string']);
        $user = User::where('phone', $data['phone'])->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 422, 'Identifiants incorrects.');
        abort_unless($user->phone_verified_at, 403, 'Numéro non vérifié.');
        abort_unless($user->status === 'active', 403, 'Compte suspendu.');

        return $this->session($user);
    }

    public function forgot(Request $r, Otp $otp)
    {
        $data = $this->validated($r);
        if (User::where('phone', $data['phone'])->whereNotNull('phone_verified_at')->exists()) {
            $otp->send($data['phone'], 'reset');
        }
        return ['message' => 'Si ce numéro existe, un code a été envoyé.'];
    }

    public function reset(Request $r, Otp $otp)
    {
        $data = $this->validated($r, ['password' => 'required|string|min:8|max:128', 'code' => 'required|digits:6']);
        abort_unless($otp->check($data['phone'], 'reset', $data['code']), 422, 'Code incorrect.');
        $user = User::where('phone', $data['phone'])->firstOrFail();
        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return ['message' => 'Mot de passe modifié.'];
    }

    public function me(Request $r)
    {
        return ['user' => $r->user(), 'roles' => $r->user()->roles()];
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    private function validated(Request $r, array $rules = []): array
    {
        $r->merge(['phone' => Phone::normalize((string) $r->input('phone'))]);
        return $r->validate(['phone' => 'required'] + $rules);
    }

    private function session(User $user): array
    {
        return ['token' => $user->createToken('app')->plainTextToken, 'roles' => $user->roles()];
    }
}
