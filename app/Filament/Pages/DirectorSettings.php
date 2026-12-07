<?php

namespace App\Filament\Pages;

use App\Enums\DirectorWidget;
use App\Models\DirectorSetting;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;

class DirectorSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'بوابة المدير';

    protected static ?string $navigationLabel = 'إعدادات بوابة المدير';

    protected static ?string $title = 'إعدادات بوابة المدير';

    protected static ?string $slug = 'director-settings';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.director-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $settings = DirectorSetting::current();

        $this->form->fill([
            'visible_widgets' => $settings->visible_widgets ?? array_keys(DirectorWidget::options()),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Forms\Components\Section::make('كلمة مرور بوابة المدير')
                    ->description('تُحفظ كلمة المرور مشفرة. اتركها فارغة للإبقاء على كلمة المرور الحالية.')
                    ->schema([
                        Forms\Components\TextInput::make('access_password')
                            ->label('كلمة المرور الجديدة')
                            ->password()
                            ->revealable()
                            ->nullable()
                            ->minLength(8)
                            ->maxLength(255)
                            ->confirmed()
                            ->autocomplete('new-password'),
                        Forms\Components\TextInput::make('access_password_confirmation')
                            ->label('تأكيد كلمة المرور')
                            ->password()
                            ->revealable()
                            ->nullable()
                            ->maxLength(255)
                            ->autocomplete('new-password'),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('العناصر الظاهرة للمدير')
                    ->description('اختر البطاقات والتقارير التي تظهر في بوابة المدير.')
                    ->schema([
                        Forms\Components\CheckboxList::make('visible_widgets')
                            ->label('العناصر')
                            ->options(DirectorWidget::options())
                            ->columns(2)
                            ->bulkToggleable()
                            ->required()
                            ->minItems(1),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $settings = DirectorSetting::current();

        $settings->visible_widgets = array_values($data['visible_widgets'] ?? []);

        if (filled($data['access_password'] ?? null)) {
            $settings->access_password = Hash::make($data['access_password']);
        }

        $settings->save();

        $this->form->fill([
            'visible_widgets' => $settings->visible_widgets,
        ]);

        Notification::make()
            ->success()
            ->title('تم حفظ إعدادات بوابة المدير')
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('حفظ الإعدادات')
                ->icon('heroicon-o-check')
                ->color('success')
                ->action('save'),
        ];
    }
}
