<?php

namespace App\Filament\Resources\AccessLogs;

use App\Filament\Resources\AccessLogs\Pages\ListAccessLogs;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\BodyChart;
use App\Models\GestionaleMember;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\TreatmentNote;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Read-only view of the audit trail.
 */
class AccessLogResource extends Resource
{
    protected static ?string $model = AccessLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $slug = 'registro-accessi';

    protected static ?string $modelLabel = 'registro accessi';

    protected static ?string $pluralModelLabel = 'registro accessi';

    protected static ?string $navigationLabel = 'Registro accessi';

    protected static ?int $navigationSort = 11;

    /** Shown as the "Registro accessi" tab of the Impostazioni, not in the menu. */
    protected static bool $shouldRegisterNavigation = false;

    public static function table(Table $table): Table
    {
        return $table
            // The subjects of the "Dato" tooltips, with what they show, in a few queries.
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['subject' => fn (MorphTo $morphTo) => $morphTo->morphWith([
                Appointment::class => ['patient', 'professional.gestionaleMember', 'professional.profile'],
                TreatmentNote::class => ['patient'],
                PatientEvaluation::class => ['patient'],
                ...array_fill_keys(array_map(fn (string $scale) => $scale::model(), \App\Scales\Scales::ALL), ['patient']),
                BodyChart::class => ['patient'],
            ])]))
            ->columns([
                TextColumn::make('created_at')->label('Quando')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('user.email')->label('Utente')->placeholder('—')->searchable(),
                TextColumn::make('event')
                    ->label('Evento')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => AccessLog::EVENT_LABELS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'login_failed', 'force_deleted', 'questionnaire_wrong_birth_date' => 'danger',
                        'deleted', 'updated', 'two_factor_reset', 'consent_revoked', 'collaborator_deactivated' => 'warning',
                        'viewed', 'form_generated', 'proforma_sent', 'invoice_sent', 'accounting_export_requested', 'accounting_export_downloaded', 'questionnaire_sent', 'questionnaire_opened', 'questionnaire_completed', 'consent_granted', 'unpaid_sessions_viewed', 'whatsapp_reminder', 'email_reminder', 'appointments_printed', 'evaluation_printed' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')
                    ->label('Dato')
                    ->formatStateUsing(fn (?string $state, AccessLog $record) => match ($state) {
                        (new Patient)->getMorphClass() => 'Paziente #'.$record->subject_id,
                        // Entries left by the "Sedute" section, now removed.
                        'App\\Models\\TreatmentSession' => 'Seduta #'.$record->subject_id,
                        (new Appointment)->getMorphClass() => 'Appuntamento #'.$record->subject_id,
                        (new \App\Models\TreatmentNote)->getMorphClass() => 'Trattamento #'.$record->subject_id,
                        (new \App\Models\PatientEvaluation)->getMorphClass() => 'Valutazione #'.$record->subject_id,
                        (new \App\Models\BodyChart)->getMorphClass() => 'Body chart #'.$record->subject_id,
                        (new \App\Models\GestionaleMember)->getMorphClass() => 'Collaboratore #'.$record->subject_id,
                        // A scale filled in for a patient (one model per scale).
                        default => $state && is_subclass_of($state, \App\Models\Scales\ScaleResult::class) ? 'Scala #'.$record->subject_id : $state,
                    })
                    ->tooltip(fn (AccessLog $record) => self::subjectSummary($record))
                    ->placeholder('—'),
                TextColumn::make('properties')
                    ->label('Dettagli')
                    ->getStateUsing(function (AccessLog $record): ?string {
                        $properties = $record->properties ?? [];

                        return match (true) {
                            isset($properties['fields']) => 'Campi: '.implode(', ', $properties['fields']),
                            isset($properties['email']) => 'Email: '.$properties['email'],
                            default => null,
                        };
                    })
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('ip_address')->label('IP')->toggleable(),
                TextColumn::make('user_agent')->label('Browser')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('event')->label('Evento')->options(AccessLog::EVENT_LABELS),
                SelectFilter::make('user')->label('Utente')->relationship('user', 'email'),
                SelectFilter::make('subject_type')->label('Tipo di dato')->options([
                    (new Patient)->getMorphClass() => 'Paziente',
                    (new Appointment)->getMorphClass() => 'Appuntamento',
                    (new \App\Models\TreatmentNote)->getMorphClass() => 'Diario trattamenti',
                    (new \App\Models\PatientEvaluation)->getMorphClass() => 'Valutazioni',
                    (new \App\Models\BodyChart)->getMorphClass() => 'Body chart',
                    (new \App\Models\GestionaleMember)->getMorphClass() => 'Collaboratori',
                ]),
                Filter::make('created_at')
                    ->schema([
                        DatePicker::make('from')->label('Dal'),
                        DatePicker::make('until')->label('Al'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
            ]);
    }

    /**
     * Tooltip of the "Dato" column: the main details of the patient or appointment (or the patient of
     * a diary entry, evaluation or body chart). Registry data only, never notes or health data.
     */
    public static function subjectSummary(AccessLog $record): ?string
    {
        if ($record->subject_type === null) {
            return null;
        }

        $subject = $record->subject;
        if ($subject === null) {
            return 'Dato eliminato definitivamente';
        }

        $tz = (string) config('gestionale.timezone', 'Europe/Rome');
        $lines = match (true) {
            $subject instanceof Patient => [
                $subject->full_name,
                $subject->birth_date ? 'Nato/a il '.$subject->birth_date->format('d/m/Y') : null,
                $subject->city ? 'Residente a '.$subject->city : null,
                $subject->mobile ? 'Cellulare '.$subject->mobile : null,
            ],
            $subject instanceof Appointment => [
                $subject->patient?->full_name ?? $subject->title,
                $subject->starts_at
                    ? ucfirst($subject->starts_at->copy()->setTimezone($tz)->locale('it')->translatedFormat('D d/m/Y'))
                        .', '.$subject->starts_at->copy()->setTimezone($tz)->format('H:i').'-'.$subject->ends_at?->copy()->setTimezone($tz)->format('H:i')
                    : null,
                $subject->patient ? $subject->title : null,
                $subject->professional ? 'Operatore: '.$subject->professional->getFilamentName() : null,
                'Stato: '.mb_strtolower($subject->status->getLabel()),
            ],
            $subject instanceof \App\Models\Scales\ScaleResult => [
                $subject::scale()::name(),
                $subject->patient ? 'Paziente: '.$subject->patient->full_name : null,
                $subject->created_at ? 'Creato il '.$subject->created_at->copy()->setTimezone($tz)->format('d/m/Y') : null,
            ],
            $subject instanceof TreatmentNote, $subject instanceof PatientEvaluation, $subject instanceof BodyChart => [
                $subject->patient ? 'Paziente: '.$subject->patient->full_name : null,
                $subject->created_at ? 'Creato il '.$subject->created_at->copy()->setTimezone($tz)->format('d/m/Y') : null,
            ],
            $subject instanceof GestionaleMember => [$subject->fullName(), $subject->roleLabel()],
            default => [],
        };

        if (method_exists($subject, 'trashed') && $subject->trashed()) {
            $lines[] = $subject instanceof Patient ? 'Archiviato' : 'Eliminato';
        }

        $lines = array_values(array_filter($lines, fn ($line) => filled($line)));

        return $lines === [] ? null : implode("\n", $lines);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccessLogs::route('/'),
        ];
    }
}
