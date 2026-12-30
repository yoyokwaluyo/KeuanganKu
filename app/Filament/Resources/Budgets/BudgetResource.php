<?php

namespace App\Filament\Resources\Budgets;

use App\Filament\Resources\Budgets\Pages\ListBudgets;
use App\Filament\Resources\Budgets\Schemas\BudgetForm;
use App\Filament\Resources\Budgets\Tables\BudgetsTable;
use App\Models\Budget;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class BudgetResource extends Resource
{
    protected static ?string $model = Budget::class;

    protected static ?string $tenantOwnershipRelationshipName = 'household';

    protected static ?string $navigationLabel = 'Anggaran Bulanan';

    protected static ?string $modelLabel = 'Anggaran';
    
    protected static ?string $recordTitleAttribute = 'amount'; //untuk global search

    protected static ?string $pluralModelLabel = 'Anggaran Bulanan';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';
    
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return BudgetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BudgetsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBudgets::route('/'),
        ];
    }
}