<?php

namespace App\Filament\Resources\MonthlyClosings\Schemas;

use Filament\Schemas\Schema;

class MonthlyClosingForm
{
    public static function components(): array
    {
        return [];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }
}