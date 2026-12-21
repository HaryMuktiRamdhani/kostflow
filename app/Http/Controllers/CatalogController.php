<?php

namespace App\Http\Controllers;

use App\Models\Property;

class CatalogController extends Controller
{
    public function index()
    {
        $properties = Property::query()
            ->where('is_published', true)
            ->with([
                'rooms' => fn ($query) => $query
                    ->orderBy('monthly_price'),
            ])
            ->get()
            ->map(function (Property $property) {
                $availableRooms = $property->rooms->where('status', 'available');

                return [
                    'id' => $property->id,
                    'name' => $property->name,
                    'slug' => $property->slug,
                    'type' => $property->type,
                    'city' => $property->city,
                    'address' => $property->address,
                    'description' => $property->description,
                    'rules' => $property->rules ?? [],
                    'min_price' => $property->rooms->min('monthly_price') ?? 0,
                    'available_count' => $availableRooms->count(),
                    'total_rooms' => $property->rooms->count(),
                    'rooms' => $property->rooms->map(fn ($room) => [
                        'id' => $room->id,
                        'room_number' => $room->room_number,
                        'floor' => $room->floor,
                        'size' => $room->size ?? '-',
                        'monthly_price' => $room->monthly_price,
                        'deposit_amount' => $room->deposit_amount,
                        'status' => $room->status,
                        'facilities' => $room->facilities ?? [],
                    ])->values()->all(),
                ];
            })
            ->values();

        return view('catalog', [
            'properties' => $properties,
        ]);
    }
}