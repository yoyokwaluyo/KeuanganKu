<?php

namespace App\Filament\Resources\SavingsGoals;

use App\Filament\Resources\SavingsGoals\Pages\ListSavingsGoals;
use App\Filament\Resources\SavingsGoals\Schemas\SavingsGoalForm;
use App\Filament\Resources\SavingsGoals\Tables\SavingsGoalsTable;
use App\Models\SavingsGoal;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SavingsGoalResource extends Resource
{
    protected static ?string $model = SavingsGoal::class;

    protected static ?string $tenantOwnershipRelationshipName = 'household';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Target Tabungan';

    protected static ?string $modelLabel = 'Target Tabungan';

    protected static ?string $pluralModelLabel = 'Target Tabungan';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    //hide menu
    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        return SavingsGoalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SavingsGoalsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSavingsGoals::route('/'),
        ];
    }
}