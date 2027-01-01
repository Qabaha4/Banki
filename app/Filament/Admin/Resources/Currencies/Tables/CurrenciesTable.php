<?php

namespace App\Filament\Admin\Resources\Currencies\Tables;

use App\Filament\Admin\Resources\Currencies\CurrencyResource;
use App\Models\Currency;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CurrenciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Currency')
                    ->searchable(['name', 'code'])
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Currency $record): string => $record->code),

                TextColumn::make('symbol'),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive'),

                TextColumn::make('accounts_count')
                    ->label('Accounts')
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),

                TextColumn::make('decimal_places')
                    ->label('Decimals')
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),

                TextColumn::make('exchange_rate')
                    ->label('Rate to USD')
                    ->numeric(decimalPlaces: 6)
                    ->sortable()
                    ->placeholder('Not set')
                    ->description(fn (Currency $record): ?string => $record->rate_source)
                    ->alignEnd(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive'),

                TrashedFilter::make()
                    ->label('Deleted currencies'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),

                    Action::make('update_exchange_rate')
                        ->label('Update rate')
                        ->icon(Heroicon::ArrowPath)
                        ->modalHeading(fn (Currency $record): string => "Rate of {$record->name}")
                        ->modalWidth('md')
                        ->modalSubmitActionLabel('Save')
                        ->schema([
                            TextInput::make('exchange_rate')
                                ->label(fn (Currency $record): string => "1 {$record->code} in USD")
                                ->numeric()
                                ->minValue(0.000001)
                                ->required(),
                            Textarea::make('notes')
                                ->maxLength(500),
                        ])
                        ->fillForm(fn (Currency $record): array => $record->only(['exchange_rate', 'notes']))
                        ->action(fn (Currency $record, array $data) => $record->update([...$data, 'rate_source' => 'Manual']))
                        ->successNotificationTitle('Rate saved')
                        ->hidden(fn (Currency $record): bool => $record->code === 'USD' || $record->trashed()),

                    Action::make('toggle_status')
                        ->label(fn (Currency $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                        ->icon(fn (Currency $record): Heroicon => $record->is_active ? Heroicon::XCircle : Heroicon::CheckCircle)
                        ->requiresConfirmation()
                        ->modalHeading(fn (Currency $record): string => ($record->is_active ? 'Deactivate' : 'Activate')." {$record->name}?")
                        ->modalDescription(fn (Currency $record): string => $record->is_active
                            ? 'No new accounts can be opened in it. Accounts that already use it stay as they are.'
                            : 'New accounts can be opened in it again.')
                        ->action(fn (Currency $record) => $record->update(['is_active' => ! $record->is_active]))
                        ->successNotificationTitle('Status changed')
                        ->hidden(fn (Currency $record): bool => $record->trashed()),

                    DeleteAction::make(),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('Currencies that accounts use are kept.')
                        ->authorizeIndividualRecords(fn (Currency $record): bool => CurrencyResource::canDelete($record)),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make()
                        ->modalDescription('This cannot be undone. Currencies that accounts use are kept.')
                        ->authorizeIndividualRecords(fn (Currency $record): bool => CurrencyResource::canForceDelete($record)),
                ]),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100]);
    }
}
