<?php

namespace App\Filament\Widgets;

use App\Models\Property;
use Filament\Widgets\Widget;

class FloorPlanWidget extends Widget
{
    protected string $view = 'filament.widgets.floor-plan-widget';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $properties = Property::with([
            'rooms' => fn ($query) => $query
                ->with(['leases' => fn ($q) => $q->whereIn('status', ['active', 'pending'])->with('tenant')])
                ->orderBy('floor')
                ->orderBy('room_number'),
        ])->get();

        return [
            'properties' => $properties,
        ];
    }
}