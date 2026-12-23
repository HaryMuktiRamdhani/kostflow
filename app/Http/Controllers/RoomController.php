<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function show(Room $room): View
    {
        $room->load(['property.organization', 'property.rooms' => function ($query) use ($room) {
            $query->where('id', '!=', $room->id)->orderBy('monthly_price');
        }]);

        abort_unless($room->property && $room->property->is_published, 404);

        $images = collect($room->images ?? [])
            ->filter(fn ($item) => filled($item) && is_string($item))
            ->map(function (string $img) {
                $trimmed = trim($img);
                if (Str::startsWith($trimmed, ['http://', 'https://'])) {
                    return $trimmed;
                }

                return Storage::disk('public')->url($trimmed);
            })
            ->values()
            ->all();

        $facilities = collect($room->facilities ?? [])
            ->filter(fn ($item) => filled($item) && is_string($item))
            ->values()
            ->all();

        $rules = collect($room->property->rules ?? [])
            ->filter(fn ($item) => filled($item) && is_string($item))
            ->values()
            ->all();

        $rawWa = config('app.owner_whatsapp') ?: env('OWNER_WHATSAPP', '6281234567890');
        $cleanWa = preg_replace('/\D+/', '', (string) $rawWa);
        if (Str::startsWith($cleanWa, '0')) {
            $cleanWa = '62'.substr($cleanWa, 1);
        }

        $waMessage = "Halo Pengelola {$room->property->name}, saya tertarik dengan Kamar {$room->room_number} (Rp "
            .number_format($room->monthly_price, 0, ',', '.').'/bulan). Apakah kamar ini masih tersedia dan boleh info detailnya?';

        $whatsappUrl = "https://wa.me/{$cleanWa}?text=".urlencode($waMessage);

        return view('rooms.show', [
            'room' => $room,
            'property' => $room->property,
            'images' => $images,
            'facilities' => $facilities,
            'rules' => $rules,
            'otherRooms' => $room->property->rooms->take(4),
            'whatsappUrl' => $whatsappUrl,
        ]);
    }
}