<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Models\Invoice;
use App\Notifications\PaymentStatusNotification;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. Invoice')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),
                TextColumn::make('lease.tenant.name')
                    ->label('Penyewa')
                    ->searchable()
                    ->default('-'),
                TextColumn::make('lease.room.room_number')
                    ->label('Kamar')
                    ->formatStateUsing(fn ($state, Invoice $record) => $record->lease?->room
                        ? $record->lease->room->property->name.' · '.$state
                        : '-'),
                TextColumn::make('period_month')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state, Invoice $record) => sprintf('%02d/%04d', $state, $record->period_year))
                    ->sortable(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format((int) $state, 0, ',', '.'))
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'paid' => 'Lunas',
                        'pending_verification' => 'Menunggu Verifikasi',
                        'overdue' => 'Terlambat',
                        'cancelled' => 'Dibatalkan',
                        default => 'Belum Lunas',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'paid' => 'success',
                        'pending_verification' => 'warning',
                        'overdue' => 'danger',
                        'cancelled' => 'gray',
                        default => 'info',
                    })
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label('Tgl. Lunas')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'unpaid' => 'Belum Lunas',
                        'pending_verification' => 'Menunggu Verifikasi',
                        'paid' => 'Lunas',
                        'overdue' => 'Terlambat',
                        'cancelled' => 'Dibatalkan',
                    ]),
                SelectFilter::make('period_year')
                    ->label('Tahun')
                    ->options(
                        collect(range((int) now()->year + 1, 2024))
                            ->mapWithKeys(fn ($y) => [$y => (string) $y])
                            ->all()
                    ),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('viewProof')
                    ->label('Lihat Bukti')
                    ->icon('heroicon-o-photo')
                    ->color('info')
                    ->visible(function (Invoice $record) {
                        return $record->payments()->whereNotNull('proof_path')->exists();
                    })
                    ->url(function (Invoice $record) {
                        $payment = $record->payments()->whereNotNull('proof_path')->latest('id')->first();

                        return $payment ? route('payments.proof', $payment) : '#';
                    })
                    ->openUrlInNewTab(),

                Action::make('approvePayment')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Invoice $record) => $record->status === 'pending_verification')
                    ->modalHeading(fn (Invoice $record) => 'Setujui Pembayaran '.$record->invoice_number)
                    ->modalDescription(fn (Invoice $record) => 'Pastikan mutasi rekening sebesar Rp '.number_format($record->total_amount, 0, ',', '.').' benar-benar sudah masuk. Tindakan ini akan menandai invoice sebagai LUNAS, mengaktifkan sewa jika masih pending, dan mengirim email ke penyewa.')
                    ->modalSubmitActionLabel('Ya, Setujui & Tandai Lunas')
                    ->form([
                        Textarea::make('admin_note')
                            ->label('Catatan Persetujuan Admin (Wajib)')
                            ->placeholder('Contoh: Dana diterima di BCA a.n. KostFlow pada 23 Des 2026 jam 10.15.')
                            ->required()
                            ->minLength(5)
                            ->maxLength(500)
                            ->rows(3),
                        Checkbox::make('confirm_checked')
                            ->label('Saya sudah mengecek mutasi bank dan nominal sesuai dengan tagihan.')
                            ->accepted()
                            ->validationMessages([
                                'accepted' => 'Wajib centang konfirmasi mutasi bank sebelum menyetujui.',
                            ]),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        $payment = DB::transaction(function () use ($record, $data) {
                            $locked = Invoice::with('lease.room')
                                ->whereKey($record->id)
                                ->lockForUpdate()
                                ->firstOrFail();

                            $targetPayment = $locked->payments()
                                ->where('status', 'pending')
                                ->latest('id')
                                ->first();

                            if (! $targetPayment) {
                                return null;
                            }

                            $payload = $targetPayment->gateway_payload ?? [];
                            $payload['admin_note'] = $data['admin_note'];
                            $payload['reviewed_by'] = Auth::user()?->name ?? 'Admin';
                            $payload['reviewed_at'] = now()->toDateTimeString();
                            $payload['decision'] = 'approved';

                            $targetPayment->update([
                                'status' => 'settled',
                                'paid_at' => now(),
                                'gateway_payload' => $payload,
                            ]);

                            $locked->update([
                                'status' => 'paid',
                                'paid_at' => now(),
                            ]);

                            // Otomatis aktifkan sewa & ubah status kamar jika masih pending booking
                            if ($locked->lease && $locked->lease->status === 'pending') {
                                $locked->lease->update([
                                    'status' => 'active',
                                    'booking_expires_at' => null,
                                ]);

                                if ($locked->lease->room) {
                                    $locked->lease->room->update([
                                        'status' => 'occupied',
                                    ]);
                                }
                            }

                            return $targetPayment;
                        });

                        if (! $payment) {
                            Notification::make()
                                ->title('Tidak ada bukti transfer menunggu verifikasi.')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {
                            $tenant = $record->lease?->tenant;
                            if ($tenant) {
                                $tenant->notify(new PaymentStatusNotification(
                                    $record->fresh(['lease.room.property', 'lease.tenant']),
                                    $payment,
                                    'payment_approved_tenant',
                                    $data['admin_note']
                                ));
                            }
                        } catch (Throwable) {
                            // Jangan gagalkan approval jika email sementara bermasalah.
                        }

                        Notification::make()
                            ->title('Pembayaran berhasil disetujui!')
                            ->body("Invoice {$record->invoice_number} sekarang berstatus Lunas dan kontrak sewa sudah aktif.")
                            ->success()
                            ->send();
                    }),

                Action::make('rejectPayment')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Invoice $record) => $record->status === 'pending_verification')
                    ->modalHeading(fn (Invoice $record) => 'Tolak Bukti Transfer '.$record->invoice_number)
                    ->modalDescription('Status tagihan akan dikembalikan agar penyewa bisa mengunggah ulang bukti transfer yang valid. Alasan penolakan akan ditampilkan di dashboard dan dikirim ke email penyewa.')
                    ->modalSubmitActionLabel('Ya, Tolak Bukti Transfer')
                    ->form([
                        Textarea::make('admin_note')
                            ->label('Alasan Penolakan (Wajib)')
                            ->placeholder('Contoh: Nominal transfer kurang Rp 50.000 / Foto buram / Rekening tujuan salah.')
                            ->required()
                            ->minLength(10)
                            ->maxLength(500)
                            ->rows(3),
                        Checkbox::make('confirm_reject')
                            ->label('Saya yakin menolak bukti transfer ini dan alasan di atas sudah jelas bagi penyewa.')
                            ->accepted()
                            ->validationMessages([
                                'accepted' => 'Wajib centang konfirmasi penolakan.',
                            ]),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        $payment = DB::transaction(function () use ($record, $data) {
                            $locked = Invoice::whereKey($record->id)->lockForUpdate()->firstOrFail();

                            $targetPayment = $locked->payments()
                                ->where('status', 'pending')
                                ->latest('id')
                                ->first();

                            if (! $targetPayment) {
                                return null;
                            }

                            $payload = $targetPayment->gateway_payload ?? [];
                            $payload['admin_note'] = $data['admin_note'];
                            $payload['reviewed_by'] = Auth::user()?->name ?? 'Admin';
                            $payload['reviewed_at'] = now()->toDateTimeString();
                            $payload['decision'] = 'rejected';

                            $targetPayment->update([
                                'status' => 'failed',
                                'gateway_payload' => $payload,
                            ]);

                            $nextStatus = $locked->due_date && $locked->due_date->isPast()
                                ? 'overdue'
                                : 'unpaid';

                            $locked->update([
                                'status' => $nextStatus,
                            ]);

                            return $targetPayment;
                        });

                        if (! $payment) {
                            Notification::make()
                                ->title('Tidak ada bukti transfer menunggu verifikasi.')
                                ->danger()
                                ->send();

                            return;
                        }

                        try {
                            $tenant = $record->lease?->tenant;
                            if ($tenant) {
                                $tenant->notify(new PaymentStatusNotification(
                                    $record->fresh(['lease.room.property', 'lease.tenant']),
                                    $payment,
                                    'payment_rejected_tenant',
                                    $data['admin_note']
                                ));
                            }
                        } catch (Throwable) {
                            // Jangan gagalkan penolakan jika email sementara bermasalah.
                        }

                        Notification::make()
                            ->title('Bukti transfer ditolak')
                            ->body("Invoice {$record->invoice_number} dikembalikan agar penyewa bisa unggah ulang.")
                            ->warning()
                            ->send();
                    }),

                Action::make('downloadPdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->url(fn (Invoice $record) => route('invoices.pdf', $record))
                    ->openUrlInNewTab(),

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