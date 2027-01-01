<?php

namespace App\Filament\Admin\Pages;

use App\Mcp\Permission;
use App\Services\AiAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * What AI apps may do for everyone who has no setting of their own.
 *
 * @property-read Schema $form
 */
class AiApps extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'AI apps';

    protected static ?string $title = 'AI apps';

    protected static ?int $navigationSort = 3;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public function mount(AiAccess $access): void
    {
        $this->form->fill(['permissions' => array_column($access->defaults(), 'value')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Default for everyone')
                    ->description('What users may let apps such as Claude and ChatGPT do. Each user still chooses, for each app, which of these to allow. Anything you take away stops working at once.')
                    ->aside()
                    ->schema([
                        CheckboxList::make('permissions')
                            ->hiddenLabel()
                            ->options(Permission::labels())
                            ->bulkToggleable()
                            ->helperText('With nothing ticked, AI apps are off. To decide differently for one person, edit that user.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save')->submit('save')->keyBindings(['mod+s']),
                    ]),
                ]),
        ]);
    }

    public function save(AiAccess $access): void
    {
        $access->setDefaults($this->form->getState()['permissions'] ?? []);

        Notification::make()->success()->title('Saved')->send();
    }
}
