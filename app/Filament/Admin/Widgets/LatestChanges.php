<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\AuditLogs\AuditLogResource;
use App\Filament\Admin\Resources\AuditLogs\Tables\AuditLogsTable;
use App\Models\AuditLog;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestChanges extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest changes')
            ->query(AuditLog::query()->with('user')->latest('created_at')->latest('id')->limit(5))
            ->columns(AuditLogsTable::columns(sortable: false))
            ->headerActions([
                Action::make('all')->label('See all')->link()->url(AuditLogResource::getUrl()),
            ])
            ->paginated(false)
            ->emptyStateHeading('No changes yet');
    }
}
