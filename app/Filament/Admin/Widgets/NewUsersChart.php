<?php

namespace App\Filament\Admin\Widgets;

use App\Models\User;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;

class NewUsersChart extends ChartWidget
{
    protected ?string $heading = 'New users';

    protected ?string $description = 'By day, over the last 30 days';

    protected ?string $maxHeight = '220px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $from = now()->subDays(29)->startOfDay();

        $counts = User::where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as people')
            ->groupBy('day')
            ->pluck('people', 'day');

        // A day on which no one joined is a zero, not a gap.
        $days = collect(CarbonPeriod::create($from, now()));

        return [
            'datasets' => [[
                'label' => 'New users',
                'data' => $days->map(fn ($day): int => (int) ($counts[$day->toDateString()] ?? 0))->all(),
                'backgroundColor' => '#1fa37c',
                'borderWidth' => 0,
                'borderRadius' => 4,
            ]],
            'labels' => $days->map(fn ($day): string => $day->format('M j'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 8, 'maxRotation' => 0]],
                'y' => ['beginAtZero' => true, 'suggestedMax' => 4, 'ticks' => ['precision' => 0]],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
