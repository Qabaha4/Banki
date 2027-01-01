<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\AdminStats;
use App\Filament\Admin\Widgets\LatestChanges;
use App\Filament\Admin\Widgets\NewUsersChart;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 0;

    public function getWidgets(): array
    {
        return [
            AdminStats::class,
            NewUsersChart::class,
            LatestChanges::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
