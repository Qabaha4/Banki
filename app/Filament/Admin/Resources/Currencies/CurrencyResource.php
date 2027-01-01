<?php

namespace App\Filament\Admin\Resources\Currencies;

use App\Filament\Admin\Resources\Currencies\Pages\CreateCurrency;
use App\Filament\Admin\Resources\Currencies\Pages\EditCurrency;
use App\Filament\Admin\Resources\Currencies\Pages\ListCurrencies;
use App\Filament\Admin\Resources\Currencies\Schemas\CurrencyForm;
use App\Filament\Admin\Resources\Currencies\Tables\CurrenciesTable;
use App\Models\Currency;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CurrencyResource extends Resource
{
    protected static ?string $model = Currency::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    protected static ?string $navigationLabel = 'Currencies';

    protected static ?string $modelLabel = 'Currency';

    protected static ?string $pluralModelLabel = 'Currencies';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return CurrencyForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CurrenciesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCurrencies::route('/'),
            'create' => CreateCurrency::route('/create'),
            'edit' => EditCurrency::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount([
            'accounts' => fn (Builder $query) => $query->withoutGlobalScope('user'),
        ]);
    }

    /** So that a deleted currency can be opened, and restored. */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class);
    }

    /** An account cannot be shown without its currency. */
    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return self::isInUse($record) ? Response::deny('Accounts use this currency.') : Response::allow();
    }

    public static function getForceDeleteAuthorizationResponse(Model $record): Response
    {
        return self::isInUse($record) ? Response::deny('Accounts use this currency.') : Response::allow();
    }

    /** By anyone, not only the person who is signed in. The list has the count already. */
    private static function isInUse(Model $record): bool
    {
        return ($record->accounts_count ?? $record->accounts()->withoutGlobalScope('user')->count()) > 0;
    }
}
