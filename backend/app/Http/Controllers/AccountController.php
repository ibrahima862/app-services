<?php
namespace App\Http\Controllers;

use App\Models\{CourierProfile, Provider, User};
use Illuminate\Http\Request;

class AccountController
{
    public function pressing(Request $r)
    {
        return Provider::where('owner_id', $r->user()->id)->firstOrFail();
    }

    public function availability(Request $r)
    {
        $data = $r->validate(['available' => 'required|boolean']);
        $courier = CourierProfile::where('user_id', $r->user()->id)->firstOrFail();
        abort_unless($courier->validation_status === 'approved', 403, 'Compte en attente de validation.');
        $courier->forceFill($data)->save();
        return $courier;
    }

    public function pending()
    {
        $verified = fn ($column) => User::whereNotNull('phone_verified_at')->select('id');
        $name = fn ($profile, string $column) => $profile->toArray()
            + User::find($profile->$column)->only(['full_name', 'phone']);
        return [
            'providers' => Provider::where('validation_status', 'pending')->whereIn('owner_id', $verified('owner_id'))->get()
                ->map(fn ($p) => $name($p, 'owner_id')),
            'couriers' => CourierProfile::where('validation_status', 'pending')->whereIn('user_id', $verified('user_id'))->get()
                ->map(fn ($c) => $name($c, 'user_id')),
        ];
    }

    public function decideProvider(Request $r, Provider $provider)
    {
        return $this->decide($r, $provider);
    }

    public function decideCourier(Request $r, CourierProfile $courier)
    {
        return $this->decide($r, $courier);
    }

    public function suspend(Request $r, User $user)
    {
        abort_if($user->is($r->user()), 422, 'Impossible de suspendre votre propre compte.');
        $user->forceFill(['status' => 'suspended'])->save();
        $user->tokens()->delete();
        CourierProfile::where('user_id', $user->id)->update(['available' => false]);
        return response()->noContent();
    }

    private function decide(Request $r, Provider|CourierProfile $profile)
    {
        $data = $r->validate(['decision' => 'required|in:approved,rejected']);
        if ($data['decision'] === 'approved') {
            [$user, $type] = $profile instanceof Provider ? [$profile->owner_id, 'justificatif'] : [$profile->user_id, 'piece_identite'];
            abort_unless(\Illuminate\Support\Facades\DB::table('documents')->where('user_id', $user)->where('type', $type)->exists(),
                422, 'Document obligatoire non envoyé.');
        }
        $profile->forceFill(['validation_status' => $data['decision']]);
        if ($profile instanceof CourierProfile && $data['decision'] === 'rejected') {
            $profile->available = false;
        }
        $profile->save();
        return $profile;
    }
}
