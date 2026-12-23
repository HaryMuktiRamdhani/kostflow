<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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
                    ->label('Properti / Kost')
                    ->relationship('property', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('room_number')
                    ->label('Nomor Kamar')
                    ->placeholder('Contoh: A-101')
                    ->required(),
                TextInput::make('floor')
                    ->label('Lantai')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->default(1),
                TextInput::make('size')
                    ->label('Ukuran Kamar')
                    ->placeholder('Contoh: 3x4 m'),
                TextInput::make('monthly_price')
                    ->label('Harga Sewa per Bulan')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp'),
                TextInput::make('deposit_amount')
                    ->label('Deposit')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->default(0),
                Select::make('status')
                    ->label('Status Kamar')
                    ->options([
                        'available' => 'Tersedia',
                        'booked' => 'Dipesan (Pending)',
                        'occupied' => 'Terisi',
                        'maintenance' => 'Perawatan',
                    ])
                    ->required()
                    ->default('available'),
                TagsInput::make('facilities')
                    ->label('Fasilitas Kamar')
                    ->placeholder('Ketik lalu Enter (contoh: AC, WiFi, Kamar Mandi Dalam)')
                    ->columnSpanFull(),
                TagsInput::make('images')
                    ->label('URL Foto Galeri Kamar')
                    ->placeholder('Tempel link gambar https://... lalu tekan Enter')
                    ->helperText('Tambahkan 1 atau beberapa URL foto (misal dari Cloudinary/Imgur/Unsplash) agar galeri tampil rapi di halaman detail kamar.')
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Deskripsi / Catatan Kamar')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}