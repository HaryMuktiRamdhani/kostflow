<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('property_id')
                    ->relationship('property', 'name')
                    ->required(),
                TextInput::make('room_number')
                    ->required(),
                TextInput::make('floor')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('size'),
                TextInput::make('monthly_price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('deposit_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('status')
                    ->required()
                    ->default('available'),
                Textarea::make('facilities')
                    ->columnSpanFull(),
                Textarea::make('images')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
