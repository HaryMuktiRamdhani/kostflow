<?php

namespace App\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('invoice_id')
                    ->relationship('invoice', 'id')
                    ->required(),
                TextInput::make('method')
                    ->required(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('external_ref'),
                TextInput::make('status')
                    ->required()
                    ->default('pending'),
                TextInput::make('proof_path'),
                Textarea::make('gateway_payload')
                    ->columnSpanFull(),
                DateTimePicker::make('paid_at'),
            ]);
    }
}
