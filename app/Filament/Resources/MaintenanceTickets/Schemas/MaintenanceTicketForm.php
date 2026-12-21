<?php

namespace App\Filament\Resources\MaintenanceTickets\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class MaintenanceTicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('organization_id')
                    ->relationship('organization', 'name')
                    ->required(),
                Select::make('room_id')
                    ->relationship('room', 'id')
                    ->required(),
                TextInput::make('reported_by')
                    ->required()
                    ->numeric(),
                TextInput::make('assigned_to')
                    ->numeric(),
                TextInput::make('category')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('priority')
                    ->required()
                    ->default('medium'),
                TextInput::make('status')
                    ->required()
                    ->default('open'),
                Textarea::make('photos')
                    ->columnSpanFull(),
                TextInput::make('repair_cost')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('$'),
                DateTimePicker::make('resolved_at'),
            ]);
    }
}
