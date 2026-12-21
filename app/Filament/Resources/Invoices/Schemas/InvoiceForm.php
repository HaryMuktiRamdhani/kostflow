<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('organization_id')
                    ->relationship('organization', 'name')
                    ->required(),
                Select::make('lease_id')
                    ->relationship('lease', 'id')
                    ->required(),
                TextInput::make('invoice_number')
                    ->required(),
                TextInput::make('period_month')
                    ->required()
                    ->numeric(),
                TextInput::make('period_year')
                    ->required()
                    ->numeric(),
                TextInput::make('base_amount')
                    ->required()
                    ->numeric(),
                TextInput::make('utility_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('late_fee')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('discount_amount')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_amount')
                    ->required()
                    ->numeric(),
                DatePicker::make('due_date')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('unpaid'),
                DateTimePicker::make('paid_at'),
            ]);
    }
}
