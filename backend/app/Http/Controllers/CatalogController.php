<?php
namespace App\Http\Controllers;

use App\Models\{Provider, Service, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController
{
    public function mine(Request $r)
    {
        return Service::where('provider_id', $this->provider($r)->id)->orderBy('name')->get();
    }

    public function store(Request $r)
    {
        $service = new Service($this->data($r) + [
            'category_id' => DB::table('service_categories')->where('code', 'pressing')->value('id'),
        ]);
        $service->provider_id = $this->provider($r)->id;
        $service->save();
        return response()->json($service, 201);
    }

    public function update(Request $r, Service $service)
    {
        abort_unless($service->provider_id === $this->provider($r)->id, 404);
        $service->update($this->data($r));
        return $service;
    }

    public function pressings(Request $r)
    {
        $data = $r->validate(['zone_id' => 'nullable|uuid']);
        return $this->visible()
            ->when($data['zone_id'] ?? null, fn ($q, $zone) => $q->whereIn('zone_id', \App\Services\Zones::family($zone)))
            ->orderBy('trade_name')->get(['id', 'owner_id', 'trade_name', 'address', 'zone_id'])
            ->map(fn ($p) => $p->only(['id', 'trade_name', 'address', 'zone_id']) + ['rating' => $this->rating($p->owner_id)]);
    }

    public function show(Provider $provider)
    {
        abort_unless($this->visible()->whereKey($provider->id)->exists(), 404);
        return [
            'id' => $provider->id,
            'trade_name' => $provider->trade_name,
            'address' => $provider->address,
            'delivery_fee' => \App\Services\Zones::deliveryFee($provider->zone_id),
            'rating' => $this->rating($provider->owner_id),
            'comments' => DB::table('reviews')->where('target_id', $provider->owner_id)->whereNotNull('comment')
                ->orderByDesc('id')->limit(10)->get(['id', 'rating', 'comment']),
            'services' => Service::where('provider_id', $provider->id)->where('active', true)->orderBy('name')->get(),
        ];
    }

    private function rating(string $userId): ?float
    {
        $average = DB::table('reviews')->where('target_id', $userId)->avg('rating');
        return $average === null ? null : round((float) $average, 1);
    }

    /** Seuls les pressings approuvés, au compte actif, sont publics. */
    private function visible()
    {
        return Provider::where('validation_status', 'approved')
            ->whereIn('owner_id', User::where('status', 'active')->select('id'));
    }

    private function provider(Request $r): Provider
    {
        return Provider::where('owner_id', $r->user()->id)->firstOrFail();
    }

    private function data(Request $r): array
    {
        return $r->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'price' => 'required|integer|min:1|max:1000000',
            'delay_hours' => 'required|integer|min:1|max:720',
            'active' => 'required|boolean',
        ]);
    }
}
