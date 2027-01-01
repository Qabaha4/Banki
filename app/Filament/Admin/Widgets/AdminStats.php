<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Backups\BackupsResource;
use App\Filament\Admin\Resources\Currencies\CurrencyResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Account;
use App\Models\Backup;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected int|array|null $columns = ['default' => 2, 'lg' => 4];

    /**
     * Accounts and transactions are normally limited to the person who is
     * signed in. Here they are counted for everyone.
     */
    protected function getStats(): array
    {
        $newUsers = User::where('created_at', '>=', now()->subDays(30))->count();
        $backup = Backup::where('status', Backup::STATUS_COMPLETED)->latest('completed_at')->first();

        return [
            Stat::make('Users', number_format(User::count()))
                ->description("{$newUsers} new in the last 30 days")
                ->url(UserResource::getUrl()),

            Stat::make('Accounts', number_format(Account::withoutGlobalScope('user')->count()))
                ->description(Currency::active()->count().' active currencies')
                ->url(CurrencyResource::getUrl()),

            Stat::make('Transactions', number_format(Transaction::withoutGlobalScope('user')->count()))
                ->description(number_format(Transaction::withoutGlobalScope('user')->where('created_at', '>=', now()->subDays(30))->count()).' in the last 30 days'),

            Stat::make('Last backup', $backup?->completed_at?->diffForHumans(short: true) ?? 'Never')
                ->description($backup ? $backup->completed_at->format('M j, Y H:i') : 'Create one to protect the data')
                ->descriptionIcon($backup?->completed_at?->isAfter(now()->subWeek()) ? null : Heroicon::ExclamationTriangle)
                ->color($backup?->completed_at?->isAfter(now()->subWeek()) ? 'gray' : 'warning')
                ->url(BackupsResource::getUrl()),
        ];
    }
}
