<?php

namespace App\Filament\Resources\MonthlyClosings;

use App\Filament\Resources\MonthlyClosings\Pages\ListMonthlyClosings;
use App\Filament\Resources\MonthlyClosings\Schemas\MonthlyClosingForm;
use App\Filament\Resources\MonthlyClosings\Tables\MonthlyClosingsTable;
use App\Models\MonthlyClosing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MonthlyClosingResource extends Resource
{
    protected static ?string $model = MonthlyClosing::class;

    protected static ?string $tenantOwnershipRelationshipName = 'household';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Tutup Buku Bulanan';

    protected static ?string $modelLabel = 'Tutup Buku Bulanan';

    protected static ?string $pluralModelLabel = 'Tutup Buku Bulanan';

    protected static ?string $recordTitleAttribute = 'period';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return MonthlyClosingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonthlyClosingsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMonthlyClosings::route('/'),
        ];
    }
}