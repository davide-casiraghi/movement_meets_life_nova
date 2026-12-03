<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * "Reminders" and "Scheduled messages", in two tabs: both still under construction.
 * Not in the menu: reached from the clock icon right of "Gestionale fisioterapia" at the top of
 * the sidebar (filament.gestionale.reminders-button).
 */
class Reminders extends Page
{
    protected static ?string $slug = 'reminders';

    protected static ?string $title = 'Reminders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.reminders';

    /** 'reminders' or 'scheduled'. */
    #[Url]
    public string $tab = 'reminders';

    public function mount(): void
    {
        if (! in_array($this->tab, ['reminders', 'scheduled'], true)) {
            $this->tab = 'reminders';
        }
    }
}
