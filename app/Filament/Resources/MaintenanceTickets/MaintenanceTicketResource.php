<?php

namespace App\Filament\Resources\MaintenanceTickets;

use App\Filament\Resources\MaintenanceTickets\Pages\CreateMaintenanceTicket;
use App\Filament\Resources\MaintenanceTickets\Pages\EditMaintenanceTicket;
use App\Filament\Resources\MaintenanceTickets\Pages\ListMaintenanceTickets;
use App\Filament\Resources\MaintenanceTickets\Schemas\MaintenanceTicketForm;
use App\Filament\Resources\MaintenanceTickets\Tables\MaintenanceTicketsTable;
use App\Models\MaintenanceTicket;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MaintenanceTicketResource extends Resource
{
    protected static ?string $model = MaintenanceTicket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return MaintenanceTicketForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MaintenanceTicketsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaintenanceTickets::route('/'),
            'create' => CreateMaintenanceTicket::route('/create'),
            'edit' => EditMaintenanceTicket::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
