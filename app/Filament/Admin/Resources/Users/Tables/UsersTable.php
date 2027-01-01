<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (User $record): string => $record->email),

                TextColumn::make('role')
                    ->sortable()
                    ->badge()
                    ->color(fn (string $state): string => $state === 'admin' ? 'primary' : 'gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'admin' ? 'Admin' : 'User'),

                IconColumn::make('email_verified')
                    ->label('Email verified')
                    ->boolean()
                    ->falseColor('warning')
                    ->state(fn (User $record): bool => $record->hasVerifiedEmail()),

                IconColumn::make('two_factor')
                    ->label('Two-factor')
                    ->boolean()
                    ->falseColor('gray')
                    ->state(fn (User $record): bool => $record->hasEnabledTwoFactorAuthentication()),

                TextColumn::make('accounts_count')
                    ->label('Accounts')
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),

                TextColumn::make('transactions_count')
                    ->label('Transactions')
                    ->numeric()
                    ->sortable()
                    ->alignEnd(),

                TextColumn::make('created_at')
                    ->label('Joined')
                    ->sortable()
                    ->since()
                    ->dateTimeTooltip(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->options(['user' => 'User', 'admin' => 'Admin']),

                TernaryFilter::make('email_verified_at')
                    ->label('Email')
                    ->nullable()
                    ->trueLabel('Verified')
                    ->falseLabel('Not verified'),

                TernaryFilter::make('two_factor_confirmed_at')
                    ->label('Two-factor')
                    ->nullable()
                    ->trueLabel('On')
                    ->falseLabel('Off'),

                TrashedFilter::make()
                    ->label('Deleted users'),
            ])
            ->recordUrl(fn (User $record): string => UserResource::getUrl('edit', ['record' => $record]))
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),

                    Action::make('toggle_role')
                        ->label(fn (User $record): string => $record->isAdmin() ? 'Remove admin' : 'Make admin')
                        ->icon(fn (User $record): Heroicon => $record->isAdmin() ? Heroicon::ShieldExclamation : Heroicon::ShieldCheck)
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => $record->isAdmin() ? "Remove admin from {$record->name}?" : "Make {$record->name} an admin?")
                        ->modalDescription(fn (User $record): string => $record->isAdmin()
                            ? 'They keep their own accounts, but can no longer open this panel.'
                            : 'They will be able to manage all users, currencies and backups.')
                        ->action(fn (User $record) => $record->update(['role' => $record->isAdmin() ? 'user' : 'admin']))
                        ->successNotificationTitle('Role changed')
                        ->hidden(fn (User $record): bool => $record->is(auth()->user()) || $record->trashed()),

                    Action::make('reset_2fa')
                        ->label('Turn off two-factor')
                        ->icon(Heroicon::Key)
                        ->requiresConfirmation()
                        ->modalHeading(fn (User $record): string => "Turn off two-factor for {$record->name}?")
                        ->modalDescription('They can sign in with only their password until they set it up again. Do this when they have lost their device.')
                        // These fields cannot be filled in, so that no form ever reaches them.
                        ->action(fn (User $record) => $record->forceFill([
                            'two_factor_secret' => null,
                            'two_factor_recovery_codes' => null,
                            'two_factor_confirmed_at' => null,
                        ])->save())
                        ->successNotificationTitle('Two-factor turned off')
                        ->visible(fn (User $record): bool => $record->two_factor_secret !== null),

                    DeleteAction::make()
                        ->modalDescription('They can no longer sign in. You can restore them later.'),
                    RestoreAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('They can no longer sign in. You can restore them later.')
                        ->authorizeIndividualRecords(fn (User $record): bool => UserResource::canDelete($record)),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make()
                        ->modalDescription('This also deletes all their accounts and transactions, and cannot be undone.')
                        ->authorizeIndividualRecords(fn (User $record): bool => UserResource::canForceDelete($record)),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
