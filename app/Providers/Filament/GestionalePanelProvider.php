<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Contabilita;
use App\Filament\Pages\Modulistica;
use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Http\Controllers\Gestionale\CollaboratorInvitationController;
use App\Http\Controllers\Gestionale\FormPdfController;
use App\Http\Controllers\Gestionale\PatientAppointmentsPrintController;
use App\Http\Controllers\Gestionale\PatientEvaluationPrintController;
use App\Http\Controllers\Gestionale\PatientRecordPrintController;
use App\Http\Controllers\Gestionale\ProformaPdfController;
use App\Http\Controllers\Gestionale\TemplateImageController;
use App\Http\Middleware\SetPanelLocale;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Personal physiotherapy management panel, reachable at /gestionale.
 *
 * Only users with the "Fisioterapista" role can enter (User::canAccessPanel),
 * and they must set up app-based two-factor authentication before using it.
 */
class GestionalePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('gestionale')
            ->path('gestionale')
            ->brandName('Gestionale fisioterapia')
            ->login()
            ->passwordReset()
            ->profile(\App\Filament\Pages\Auth\EditProfile::class, isSimple: false)
            ->multiFactorAuthentication(
                AppAuthentication::make()->recoverable(),
                isRequired: true,
            )
            // Light content with a dark full-height sidebar (no top bar): see resources/views/filament/gestionale/theme.blade.php
            ->topbar(false)
            // No global search: patients are searched in their list.
            ->globalSearch(false)
            ->darkMode(false)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.gestionale.theme'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.gestionale.note-editor-script'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.gestionale.body-chart-script'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.gestionale.settings-hours-script'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.gestionale.site-button'))
            // Clock icon right of the brand name: Reminders / Scheduled messages.
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_AFTER, fn () => view('filament.gestionale.reminders-button'))
            ->renderHook(TablesRenderHook::TOOLBAR_SEARCH_AFTER, fn () => view('filament.gestionale.patients-status-filter'), scopes: ListPatients::class)
            // Clienti: "Pazienti" and "Anagrafica RSA".
            ->renderHook(PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE, fn (array $scopes) => view('filament.gestionale.clients-tabs', ['rsa' => in_array(\App\Filament\Resources\RsaFacilities\Pages\ListRsaFacilities::class, $scopes, true)]), scopes: [ListPatients::class, \App\Filament\Resources\RsaFacilities\Pages\ListRsaFacilities::class])
            ->renderHook(TablesRenderHook::TOOLBAR_SEARCH_AFTER, fn () => view('filament.gestionale.expenses-add-button'), scopes: Contabilita::class)
            ->renderHook(TablesRenderHook::CONTENT_AFTER, fn () => view('filament.gestionale.table-footer'), scopes: [Modulistica::class, Contabilita::class, SchedeDiValutazione::class])
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Also applied to the Livewire requests of the panel pages.
            ->middleware([SetPanelLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ])
            // Link of the invitation email of a collaborator (no login yet).
            ->routes(function (): void {
                Route::get('/invito/{token}', [CollaboratorInvitationController::class, 'show'])
                    ->where('token', '[A-Za-z0-9]{64}')
                    ->name('invitation');
                Route::post('/invito/{token}', [CollaboratorInvitationController::class, 'accept'])
                    ->where('token', '[A-Za-z0-9]{64}')
                    ->middleware('throttle:10,1')
                    ->name('invitation.accept');
            })
            ->authenticatedRoutes(function (): void {
                Route::get('/modulistica/genera', [\App\Http\Controllers\Gestionale\GeneratedFormsController::class, 'show'])
                    ->name('forms.generated');
                Route::get('/modulistica/genera/pdf', [\App\Http\Controllers\Gestionale\GeneratedFormsController::class, 'pdf'])
                    ->name('forms.generated.pdf');
                Route::get('/modulistica/anteprima/{form}', \App\Http\Controllers\Gestionale\FormPreviewController::class)
                    ->where('form', '(lib|tpl):[a-z0-9_]+')
                    ->name('forms.preview');
                Route::get('/modulistica/pdf/{form}', FormPdfController::class)
                    ->where('form', '(lib|tpl):[a-z0-9_]+')
                    ->name('forms.pdf');
                Route::get('/editor/immagini/{image}', TemplateImageController::class)
                    ->where('image', '[a-f0-9-]{36}(\.(jpg|png|gif|webp))?')
                    ->name('template-images.show');
                Route::get('/contabilita/proforma/{invoice}/pdf', ProformaPdfController::class)
                    ->whereNumber('invoice')
                    ->name('proforma.pdf');
                Route::get('/contabilita/esportazioni/{export}', \App\Http\Controllers\Gestionale\AccountingExportController::class)
                    ->whereNumber('export')
                    ->name('accounting-export');
                Route::get('/contabilita/fatture/{invoice}/pdf', \App\Http\Controllers\Gestionale\InvoicePdfController::class)
                    ->whereNumber('invoice')
                    ->name('invoice.pdf');
                Route::get('/pazienti/{patient}/appuntamenti/stampa', PatientAppointmentsPrintController::class)
                    ->whereNumber('patient')
                    ->name('patient-appointments.print');
                Route::get('/pazienti/{patient}/valutazioni/{evaluation}/stampa', PatientEvaluationPrintController::class)
                    ->whereNumber(['patient', 'evaluation'])
                    ->name('patient-evaluations.print');
                Route::get('/pazienti/{patient}/cartella/stampa', PatientRecordPrintController::class)
                    ->whereNumber('patient')
                    ->name('patient-record.print');
            });
    }
}
