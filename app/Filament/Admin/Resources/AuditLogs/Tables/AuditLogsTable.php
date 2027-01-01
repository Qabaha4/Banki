<?php

namespace App\Filament\Admin\Resources\AuditLogs\Tables;

use App\Models\AuditLog;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AuditLogsTable
{
    private const ACTIONS = [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'restored' => 'Restored',
        'force_deleted' => 'Deleted for good',
        'signed_in' => 'Signed in',
        'signed_out' => 'Signed out',
        'sign_in_failed' => 'Failed sign-in',
        'locked_out' => 'Locked out',
        'password_reset' => 'Password reset',
        'two_factor_started' => 'Two-factor setup',
        'two_factor_on' => 'Two-factor on',
        'two_factor_off' => 'Two-factor off',
        'two_factor_failed' => 'Wrong two-factor code',
        'ai_connected' => 'AI app let in',
        'ai_disconnected' => 'AI app disconnected',
        'backup_created' => 'Backup created',
        'backup_uploaded' => 'Backup uploaded',
        'backup_downloaded' => 'Backup downloaded',
        'backup_restored' => 'Backup restored',
        'backup_deleted' => 'Backup deleted',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('action')
                    ->options(self::ACTIONS),

                SelectFilter::make('model_type')
                    ->label('What')
                    ->options(fn (): array => AuditLog::query()->distinct()->orderBy('model_type')->pluck('model_type')
                        ->mapWithKeys(fn (string $type): array => [$type => self::nameOf($type)])->all()),

                SelectFilter::make('user_id')
                    ->label('Who')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),

                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'], fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'], fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Details')
                    ->modalHeading(fn (AuditLog $record): string => $record->description ?? 'Change')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('user.name')->label('Who')->placeholder('System'),
                            TextEntry::make('created_at')->label('When')->dateTime(),
                            TextEntry::make('ip_address')->label('IP address')->placeholder('Unknown'),
                            TextEntry::make('model_id')->label('ID')->copyable(),
                            TextEntry::make('user_agent')->label('Browser')->placeholder('Unknown')->columnSpanFull(),
                        ]),

                        RepeatableEntry::make('changes')
                            ->state(fn (AuditLog $record): array => self::changes($record))
                            ->table([
                                TableColumn::make('Field'),
                                TableColumn::make('Before'),
                                TableColumn::make('After'),
                            ])
                            ->schema([
                                TextEntry::make('field'),
                                TextEntry::make('before')->placeholder('Empty'),
                                TextEntry::make('after')->placeholder('Empty'),
                            ])
                            ->visible(fn (AuditLog $record): bool => self::changes($record) !== []),
                    ]),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->latest('created_at')->latest('id'))
            ->paginated([25, 50, 100])
            ->emptyStateHeading('No changes yet')
            ->emptyStateDescription('What people change in the app and in this panel is listed here.');
    }

    /**
     * @return array<int, Column>
     */
    public static function columns(bool $sortable = true): array
    {
        return [
            TextColumn::make('description')
                ->label('Change')
                ->searchable($sortable)
                ->weight('medium')
                ->wrap(),

            TextColumn::make('action')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'created', 'restored' => 'success',
                    'deleted', 'force_deleted', 'sign_in_failed', 'locked_out', 'two_factor_failed', 'two_factor_off', 'backup_restored' => 'danger',
                    default => 'gray',
                })
                ->formatStateUsing(fn (string $state): string => self::ACTIONS[$state] ?? Str::headline($state)),

            TextColumn::make('user.name')
                ->label('Who')
                ->searchable($sortable)
                ->placeholder('System'),

            TextColumn::make('created_at')
                ->label('When')
                ->sortable($sortable)
                ->since()
                ->dateTimeTooltip(),
        ];
    }

    /**
     * Only what is different, and not the time of the change itself.
     *
     * @return array<int, array{field: string, before: ?string, after: ?string}>
     */
    private static function changes(AuditLog $record): array
    {
        $before = $record->old_values ?? [];
        $after = $record->new_values ?? [];

        return collect($before + $after)
            ->keys()
            ->reject(fn (string $field): bool => $field === 'updated_at' || self::written($before[$field] ?? null) === self::written($after[$field] ?? null))
            ->map(fn (string $field): array => [
                'field' => Str::headline($field),
                'before' => self::written($before[$field] ?? null),
                'after' => self::written($after[$field] ?? null),
            ])
            ->values()
            ->all();
    }

    private static function written(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? '1' : '0',
            // The same moment is written in two ways, before and after.
            is_string($value) && preg_match('/^\d{4}-\d\d-\d\d[T ]\d\d:\d\d:\d\d/', $value) === 1 => Carbon::parse($value)->format('Y-m-d H:i:s'),
            is_scalar($value) => (string) $value,
            default => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }

    private static function nameOf(string $type): string
    {
        return Str::headline(class_basename($type));
    }
}
