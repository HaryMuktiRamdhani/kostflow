<?php

namespace App\Filament\Resources\Leases\Tables;

use App\Models\Lease;
use App\Notifications\BookingStatusNotification;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Throwable;

class LeasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('organization.name')
                    ->label('Organisasi')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('room.property.name')
                    ->label('Properti')
                    ->searchable(),
                TextColumn::make('room.room_number')
                    ->label('Kamar')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tenant.name')
                    ->label('Penyewa')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('monthly_rent')
                    ->label('Sewa/bln')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('deposit_amount')
                    ->label('Deposit')
                    ->money('IDR', locale: 'id')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Aktif',
                        'pending' => 'Menunggu',
                        'cancelled' => 'Dibatalkan',
                        'ended' => 'Selesai',
                        default => ucfirst($state),
                    })
                    ->searchable(),
                TextColumn::make('booking_expires_at')
                    ->label('Batas Bayar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('notes')
                    ->label('WA / Catatan')
                    ->limit(30)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('signed_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Lease $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui & Aktifkan Sewa?')
                    ->modalDescription('Status kontrak akan berubah menjadi Aktif dan status kamar menjadi Terisi (occupied). Email konfirmasi akan dikirim ke penyewa.')
                    ->action(function (Lease $record): void {
                        DB::transaction(function () use ($record): void {
                            $locked = Lease::query()->with(['room.property', 'tenant'])->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            $locked->update([
                                'status' => 'active',
                                'signed_at' => now('Asia/Jakarta'),
                                'booking_expires_at' => null,
                            ]);

                            if ($locked->room) {
                                $locked->room->update(['status' => 'occupied']);
                            }
                        });

                        try {
                            $record->refresh()->load(['room.property', 'tenant']);
                            $record->tenant?->notify(new BookingStatusNotification('tenant_booking_approved', $record));
                        } catch (Throwable $e) {
                            report($e);
                        }

                        Notification::make()
                            ->title('Sewa disetujui & kamar diaktifkan')
                            ->success()
                            ->send();
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Lease $record): bool => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalHeading('Tolak Pengajuan Sewa?')
                    ->modalDescription('Pengajuan akan dibatalkan, invoice yang belum lunas ikut dibatalkan, dan kamar kembali menjadi Tersedia (available).')
                    ->action(function (Lease $record): void {
                        DB::transaction(function () use ($record): void {
                            $locked = Lease::query()->with(['room.property', 'tenant'])->whereKey($record->id)->lockForUpdate()->firstOrFail();

                            $locked->update([
                                'status' => 'cancelled',
                                'booking_expires_at' => null,
                            ]);

                            $locked->invoices()
                                ->whereIn('status', ['unpaid', 'overdue', 'pending_verification'])
                                ->update(['status' => 'cancelled']);

                            if ($locked->room && $locked->room->status === 'booked') {
                                $locked->room->update(['status' => 'available']);
                            }
                        });

                        try {
                            $record->refresh()->load(['room.property', 'tenant']);
                            $record->tenant?->notify(new BookingStatusNotification('tenant_booking_rejected', $record));
                        } catch (Throwable $e) {
                            report($e);
                        }

                        Notification::make()
                            ->title('Pengajuan ditolak & kamar dibuka kembali')
                            ->warning()
                            ->send();
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}