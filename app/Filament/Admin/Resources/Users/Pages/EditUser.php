<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('They can no longer sign in. You can restore them later.'),
            RestoreAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill(Arr::except($data, 'email_verified'));

        // Not among the fields that can be filled in, and the day stays the
        // same when nothing changed. Your own is not sent.
        if (isset($data['email_verified']) && $data['email_verified'] !== $record->hasVerifiedEmail()) {
            $record->forceFill(['email_verified_at' => $data['email_verified'] ? now() : null]);
        }

        $record->save();

        return $record;
    }
}
