<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Enums\CategoryType;
use App\Models\Category;
use Filament\Facades\Filament;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function components(): array
    {
        return [
            TextInput::make('name')
                ->label('Nama Kategori')
                ->required()
                ->maxLength(100),

            ToggleButtons::make('type')
                ->label('Jenis Kategori')
                ->options([
                    'income' => 'Pemasukan',
                    'expense' => 'Pengeluaran',
                ])
                ->icons([
                    'income' => 'heroicon-o-arrow-trending-up',
                    'expense' => 'heroicon-o-arrow-trending-down',
                ])
                ->colors([
                    'income' => 'success',
                    'expense' => 'danger',
                ])
                ->inline()
                ->default('expense')
                ->required()
                ->live()
                ->afterStateUpdated(function (Set $set) {
                    $set('parent_id', null);
                }),

            Select::make('parent_id')
                ->label('Kategori Induk')
                ->placeholder('Tidak ada (kategori utama)')
                ->options(function (Get $get): array {
                    $tenant = Filament::getTenant();

                    if (! $tenant || ! $get('type')) {
                        return [];
                    }

                    return Category::query()
                        ->where('household_id', $tenant->getKey())
                        ->where('type', $get('type'))
                        ->whereNull('parent_id')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->searchable()
                ->native(false)
                ->helperText(
                    'Kosongkan jika kategori ini merupakan kategori utama.'
                ),

            Select::make('icon')
                ->label('Icon Kategori')
                ->options([
                    '🍽️' => '🍽️ Makanan',
                    '🛒' => '🛒 Belanja',
                    '🚗' => '🚗 Transportasi',
                    '🏠' => '🏠 Rumah',
                    '💡' => '💡 Tagihan',
                    '💊' => '💊 Kesehatan',
                    '🎓' => '🎓 Pendidikan',
                    '🎮' => '🎮 Hiburan',
                    '👕' => '👕 Pakaian',
                    '💰' => '💰 Gaji / Penghasilan',
                    '💳' => '💳 Pembayaran',
                    '🏦' => '🏦 Tabungan',
                    '🎁' => '🎁 Hadiah',
                    '🐾' => '🐾 Hewan Peliharaan',
                    '📦' => '📦 Lainnya',
                ])
                ->searchable()
                ->native(false)
                ->placeholder('Pilih icon kategori')
                ->required(),

            Select::make('color')
                ->label('Warna Kategori')
                ->options([
                    '#16A34A' => 'Hijau',
                    '#2563EB' => 'Biru',
                    '#9333EA' => 'Ungu',
                    '#EA580C' => 'Oranye',
                    '#DC2626' => 'Merah',
                    '#DB2777' => 'Pink',
                    '#0891B2' => 'Cyan',
                    '#CA8A04' => 'Kuning',
                    '#475569' => 'Abu-abu',
                    '#78716C' => 'Cokelat',
                ])
                ->native(false)
                ->required()
                ->default('#2563EB'),

            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(
            self::components()
        );
    }
}