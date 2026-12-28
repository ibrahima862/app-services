<?php
namespace App\Http\Controllers;

use App\Models\{User, Zone};
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController
{
    public function users(Request $r)
    {
        $q = str_replace(['%', '_'], ['\%', '\_'], (string) $r->query('q'));
        return User::when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('full_name', 'ilike', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->latest()->limit(50)->get()
            ->map(fn (User $u) => ['id' => $u->id, 'full_name' => $u->full_name, 'phone' => $u->phone, 'status' => $u->status, 'roles' => $u->roles()]);
    }

    public function reactivate(User $user)
    {
        $user->forceFill(['status' => 'active'])->save();
        return response()->noContent();
    }

    public function settings()
    {
        return collect(Settings::KEYS)->mapWithKeys(fn ($k) => [$k => Settings::get($k)]);
    }

    public function saveSettings(Request $r)
    {
        $data = $r->validate([
            'commission_rate' => 'required|integer|between:0,50',
            'delivery_commission_rate' => 'required|integer|between:0,50',
            'delivery_fee' => 'required|integer|between:0,100000',
            'debt_cap' => 'required|integer|between:0,1000000',
            'expire_minutes' => 'required|integer|between:10,10080',
        ]);
        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }
        return $this->settings();
    }

    public function zones()
    {
        return Zone::orderBy('name')->get(['id', 'name', 'type', 'parent_id', 'active', 'delivery_fee']);
    }

    /** Ajoute une commune sous un département, ou un quartier sous une commune. */
    public function addZone(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:80', 'parent_id' => 'required|uuid|exists:zones,id']);
        $type = ['departement' => 'commune', 'commune' => 'quartier'][Zone::findOrFail($data['parent_id'])->type] ?? null;
        abort_unless($type, 422, 'Choisissez un département ou une commune.');
        return response()->json(Zone::firstOrCreate($data + ['type' => $type]), 201);
    }

    public function updateZone(Request $r, Zone $zone)
    {
        $data = $r->validate(['active' => 'required|boolean', 'delivery_fee' => 'nullable|integer|between:0,100000']);
        $zone->forceFill($data)->save();
        return $zone;
    }
}
