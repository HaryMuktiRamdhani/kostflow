<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Room;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function locations(): View
    {
        $properties = Property::query()
            ->where('is_published', true)
            ->with(['rooms' => fn ($q) => $q->orderBy('monthly_price')])
            ->get();

        $cities = $properties
            ->groupBy(fn (Property $p) => trim($p->city) ?: 'Lainnya')
            ->map(function ($group, $city) {
                $allRooms = $group->flatMap->rooms;
                $available = $allRooms->where('status', 'available');

                return [
                    'city' => $city,
                    'property_count' => $group->count(),
                    'available_count' => $available->count(),
                    'min_price' => (int) ($allRooms->min('monthly_price') ?? 0),
                    'properties' => $group->map(fn (Property $p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'type' => $p->type,
                        'address' => $p->address,
                        'available_count' => $p->rooms->where('status', 'available')->count(),
                        'min_price' => (int) ($p->rooms->min('monthly_price') ?? 0),
                        'first_room_id' => $p->rooms->firstWhere('status', 'available')?->id ?? $p->rooms->first()?->id,
                    ])->values()->all(),
                ];
            })
            ->sortByDesc('available_count')
            ->values();

        return view('pages.lokasi', [
            'cities' => $cities,
            'totalProperties' => $properties->count(),
            'totalAvailable' => $properties->flatMap->rooms->where('status', 'available')->count(),
        ]);
    }

    public function facilities(): View
    {
        $rooms = Room::query()
            ->with('property')
            ->whereHas('property', fn ($q) => $q->where('is_published', true))
            ->orderBy('monthly_price')
            ->get();

        $facilityCounts = [];
        foreach ($rooms as $room) {
            foreach (($room->facilities ?? []) as $fac) {
                $clean = trim((string) $fac);
                if ($clean !== '') {
                    $facilityCounts[$clean] = ($facilityCounts[$clean] ?? 0) + 1;
                }
            }
        }
        arsort($facilityCounts);

        $roomList = $rooms->map(function (Room $r) {
            $firstImg = collect($r->images ?? [])->filter()->first();
            $imageUrl = null;
            if ($firstImg && is_string($firstImg)) {
                $trimmed = trim($firstImg);
                $imageUrl = Str::startsWith($trimmed, ['http://', 'https://'])
                    ? $trimmed
                    : Storage::disk('public')->url($trimmed);
            }

            return [
                'id' => $r->id,
                'property_name' => $r->property->name,
                'city' => $r->property->city,
                'type' => $r->property->type,
                'room_number' => $r->room_number,
                'floor' => $r->floor,
                'size' => $r->size ?? '-',
                'monthly_price' => (int) $r->monthly_price,
                'status' => $r->status,
                'facilities' => array_values(array_filter($r->facilities ?? [])),
                'image' => $imageUrl,
            ];
        })->values();

        return view('pages.fasilitas', [
            'facilities' => array_keys($facilityCounts),
            'facilityCounts' => $facilityCounts,
            'rooms' => $roomList,
        ]);
    }

    public function favorites(): View
    {
        $rooms = Room::query()
            ->with('property')
            ->whereHas('property', fn ($q) => $q->where('is_published', true))
            ->orderBy('monthly_price')
            ->get()
            ->map(function (Room $r) {
                $firstImg = collect($r->images ?? [])->filter()->first();
                $imageUrl = null;
                if ($firstImg && is_string($firstImg)) {
                    $trimmed = trim($firstImg);
                    $imageUrl = Str::startsWith($trimmed, ['http://', 'https://'])
                        ? $trimmed
                        : Storage::disk('public')->url($trimmed);
                }

                return [
                    'id' => $r->id,
                    'property_name' => $r->property->name,
                    'city' => $r->property->city,
                    'type' => $r->property->type,
                    'room_number' => $r->room_number,
                    'size' => $r->size ?? '-',
                    'monthly_price' => (int) $r->monthly_price,
                    'status' => $r->status,
                    'facilities' => array_slice(array_values(array_filter($r->facilities ?? [])), 0, 4),
                    'image' => $imageUrl,
                ];
            })->values();

        return view('pages.favorit', [
            'rooms' => $rooms,
        ]);
    }
}