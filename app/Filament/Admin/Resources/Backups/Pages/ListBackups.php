<?php

namespace App\Filament\Admin\Resources\Backups\Pages;

use App\Filament\Admin\Resources\Backups\BackupsResource;
use App\Jobs\CreateBackupJob;
use App\Services\BackupService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Number;
use Throwable;

class ListBackups extends ListRecords
{
    protected static string $resource = BackupsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadBackup')
                ->label('Upload backup')
                ->icon(Heroicon::ArrowUpTray)
                ->color('gray')
                ->modalWidth('lg')
                ->modalSubmitActionLabel('Upload')
                ->schema([
                    FileUpload::make('file')
                        ->label('Backup file (.zip)')
                        ->acceptedFileTypes(['application/zip', 'application/x-zip-compressed', 'application/zip-compressed'])
                        ->maxSize(self::largestUpload())
                        ->helperText('Up to '.Number::fileSize(self::largestUpload() * 1024).' on this server')
                        // The service gives it a name and puts it in its place.
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $backup = app(BackupService::class)->upload($data['file']);

                    Notification::make()->title('Backup uploaded')->body($backup->filename)->success()->send();
                }),

            Action::make('createBackup')
                ->label('Create backup')
                ->icon(Heroicon::Plus)
                ->action(function (): void {
                    if (config('queue.default') !== 'sync') {
                        dispatch(new CreateBackupJob);
                        Notification::make()->title('The backup is being made')->success()->send();

                        return;
                    }

                    set_time_limit(0);

                    try {
                        app(BackupService::class)->create();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->title('The backup failed')->body($e->getMessage())->danger()->persistent()->send();

                        return;
                    }

                    Notification::make()->title('Backup created')->success()->send();
                }),
        ];
    }

    /** In kilobytes: what we allow, or what PHP does when that is less. */
    private static function largestUpload(): int
    {
        return (int) min(BackupService::LARGEST_UPLOAD, UploadedFile::getMaxFilesize() / 1024);
    }
}
