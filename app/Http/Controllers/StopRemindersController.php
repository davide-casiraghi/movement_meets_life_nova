<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\ConsentType;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * "Non vuole più ricevere promemoria?" under the automatic reminders (email and WhatsApp): a signed
 * link (valid DAYS days), without logging in. The GET page only asks to confirm (the link scanners
 * of the mail services open the links); the POST revokes the consent "Promemoria appuntamenti",
 * which turns the automatic reminders off.
 */
class StopRemindersController extends Controller
{
    public const DAYS = 60;

    public static function url(Patient $patient): string
    {
        return URL::temporarySignedRoute('appointment-reminders.stop', now()->addDays(self::DAYS), ['patient' => $patient->getKey()]);
    }

    public function show(Request $request, Patient $patient): View
    {
        return view('stop-reminders', [
            ...self::names($patient),
            'state' => $patient->auto_reminders ? 'confirm' : 'already',
            'action' => $request->fullUrl(),
        ]);
    }

    /** Who reads the page: the patient, or the legal representative ("i promemoria degli appuntamenti di Luca"). */
    private static function names(Patient $patient): array
    {
        $contact = $patient->reminderContact($patient->reminder_channel ?: 'email');

        return [
            'firstName' => (string) ($contact['name'] ?? ($patient->remindsRepresentative() ? '' : $patient->first_name)),
            'patientName' => $patient->remindsRepresentative() ? (string) $patient->first_name : '',
        ];
    }

    public function store(Patient $patient): View
    {
        $consent = $patient->consents()
            ->whereHas('type', fn ($query) => $query->where('key', ConsentType::APPOINTMENT_REMINDERS))
            ->first();

        if ($consent?->isGranted()) {
            $consent->update(['revoked_at' => now()]);
            AccessLog::record('consent_revoked', $patient, ['consent' => $consent->type->name, 'by' => 'patient']);
        }
        if ($patient->auto_reminders) {
            $patient->update(['auto_reminders' => false]);
        }

        return view('stop-reminders', [...self::names($patient), 'state' => 'done', 'action' => null]);
    }
}
