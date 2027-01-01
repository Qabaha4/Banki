<?php

namespace App\Filament\Admin\Resources\Currencies\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CurrencyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Currency')
                    ->description('How it is named and written')
                    ->aside()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('US Dollar')
                            ->columnSpanFull(),

                        TextInput::make('code')
                            ->required()
                            ->maxLength(3)
                            ->rule('regex:/^[A-Z]{3}$/')
                            ->validationMessages(['regex' => 'Use three capital letters, such as USD.'])
                            ->unique(ignoreRecord: true)
                            ->placeholder('USD')
                            ->helperText('Three capital letters'),

                        TextInput::make('symbol')
                            ->required()
                            ->maxLength(10)
                            ->placeholder('$'),

                        TextInput::make('decimal_places')
                            ->required()
                            ->integer()
                            ->default(2)
                            ->minValue(0)
                            ->maxValue(8),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->helperText('New accounts can be opened in it')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),

                Section::make('Exchange rate')
                    ->description('For your own records')
                    ->aside()
                    ->columns(2)
                    ->schema([
                        TextInput::make('exchange_rate')
                            ->label('Rate to USD')
                            ->numeric()
                            ->minValue(0.000001)
                            ->helperText('What one unit is worth in US dollars'),

                        TextInput::make('rate_source')
                            ->label('Source')
                            ->maxLength(100),

                        Textarea::make('notes')
                            ->maxLength(500)
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
