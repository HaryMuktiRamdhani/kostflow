<?php

namespace App\Filament\Resources\Leases\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class LeaseForm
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
                Select::make('tenant_id')
                    ->relationship('tenant', 'name')
                    ->required(),
                DatePicker::make('start_date')
                    ->required(),
                DatePicker::make('end_date'),
                TextInput::make('monthly_rent')
                    ->required()
                    ->numeric(),
                TextInput::make('deposit_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('billing_day')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                DateTimePicker::make('booking_expires_at'),
                DateTimePicker::make('signed_at'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
