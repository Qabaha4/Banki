<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Details')
                    ->description('Who they are and how they sign in')
                    ->aside()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->required(fn (string $context): bool => $context === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->minLength(8)
                            ->helperText(fn (string $context): ?string => $context === 'edit' ? 'Leave this empty to keep the current password.' : null),

                        Toggle::make('email_verified')
                            ->helperText('They cannot use the app until their email is verified.')
                            ->afterStateHydrated(fn (Toggle $component, ?User $record) => $component->state($record?->hasVerifiedEmail() ?? false))
                            ->disabled(fn (?User $record): bool => self::isOwnAccount($record)),
                    ]),

                Section::make('Access')
                    ->description('What they can open')
                    ->aside()
                    ->schema([
                        Select::make('role')
                            ->options(['user' => 'User', 'admin' => 'Admin'])
                            ->required()
                            ->default('user')
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->disabled(fn (?User $record): bool => self::isOwnAccount($record))
                            ->helperText(fn (?User $record): string => self::isOwnAccount($record)
                                ? 'You cannot change your own role, so that you never lock yourself out.'
                                : 'Admins can manage all users, currencies and backups.'),
                    ]),
            ]);
    }

    private static function isOwnAccount(?User $record): bool
    {
        return $record !== null && $record->is(auth()->user());
    }
}
