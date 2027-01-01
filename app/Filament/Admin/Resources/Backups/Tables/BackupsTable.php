<?php

namespace App\Filament\Admin\Resources\Backups\Tables;

use App\Models\Backup;
use App\Services\BackupService;
use App\Services\RestoreService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use Throwable;

class BackupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('filename')
                    ->label('File')
                    ->searchable()
                    ->weight('medium')
                    // Where it came from, or why it failed.
                    ->description(fn (Backup $record): ?string => $record->notes)
                    ->wrap(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Backup::STATUS_COMPLETED => 'success',
                        Backup::STATUS_PROCESSING => 'warning',
                        Backup::STATUS_FAILED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                TextColumn::make('file_size')
                    ->label('Size')
                    ->formatStateUsing(fn (int $state): string => Number::fileSize($state, maxPrecision: 1))
                    ->placeholder('-')
                    ->sortable()
                    ->alignEnd(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->sortable()
                    ->since()
                    ->dateTimeTooltip(),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon(Heroicon::ArrowDownTray)
                    ->visible(fn (Backup $record): bool => $record->isCompleted())
                    ->url(fn (Backup $record): string => route('admin.backups.download', $record))
                    ->openUrlInNewTab(),

                ActionGroup::make([
                    Action::make('restore')
                        ->icon(Heroicon::ArrowUturnLeft)
                        ->color('warning')
                        ->visible(fn (Backup $record): bool => $record->isCompleted())
                        ->requiresConfirmation()
                        ->modalHeading('Go back to this backup?')
                        ->modalDescription('Everything that is in the app now is replaced, for every user. The data of this moment is saved in a new backup first.')
                        ->modalSubmitActionLabel('Replace everything')
                        ->action(function (Backup $record): void {
                            set_time_limit(0);

                            try {
                                app(RestoreService::class)->restore($record);
                            } catch (Throwable $e) {
                                report($e);
                                Notification::make()->title('The backup was not restored')->body($e->getMessage())->danger()->persistent()->send();

                                return;
                            }

                            Notification::make()->title('Backup restored')->body('The data from before is in a new backup.')->success()->send();
                        }),

                    Action::make('delete')
                        ->icon(Heroicon::Trash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('The file is deleted too, and cannot be brought back.')
                        ->visible(fn (Backup $record): bool => ! $record->isProcessing())
                        ->action(fn (Backup $record) => app(BackupService::class)->delete($record))
                        ->successNotificationTitle('Backup deleted'),
                ]),
            ])
            // One that is being made shows up when it is done.
            ->poll(fn (): ?string => Backup::whereIn('status', [Backup::STATUS_PENDING, Backup::STATUS_PROCESSING])->exists() ? '5s' : null)
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No backups yet')
            ->emptyStateDescription('Create one to protect the data of everyone.')
            ->emptyStateIcon(Heroicon::OutlinedArchiveBox);
    }
}
