<?php

namespace App\Filament\Resources\HouseholdMembers;

use App\Filament\Resources\HouseholdMembers\Pages\ListHouseholdMembers;
use App\Filament\Resources\HouseholdMembers\Schemas\HouseholdMemberForm;
use App\Filament\Resources\HouseholdMembers\Tables\HouseholdMembersTable;
use App\Models\HouseholdMember;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class HouseholdMemberResource extends Resource
{
    protected static ?string $model = HouseholdMember::class;

    protected static ?string $recordTitleAttribute = 'role';

    protected static ?string $tenantOwnershipRelationshipName = 'household';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = 'Users';

    protected static ?string $modelLabel = 'User';

    protected static ?string $pluralModelLabel = 'Users';

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return HouseholdMemberForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HouseholdMembersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHouseholdMembers::route('/'),
        ];
    }
}