<?php

namespace App\Http\Controllers;

use App\Models\Reminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * "Segna come fatto" of the email of a reminder: works without logging in, through a signed link
 * (valid DAYS days) that only the email gives. The GET page sends the POST by itself (with a
 * button when JavaScript is off), so the link scanners of the mail services, which only open
 * the link, do not mark the reminder done.
 */
class ReminderDoneController extends Controller
{
    public const DAYS = 30;

    /** The link of the email. */
    public static function url(Reminder $reminder): string
    {
        return URL::temporarySignedRoute('reminders.done', now()->addDays(self::DAYS), ['reminder' => $reminder->getKey()]);
    }

    public function show(Request $request, Reminder $reminder): View
    {
        return view('reminder-done', [
            'reminder' => $reminder,
            'state' => $reminder->isDone() ? 'already' : 'confirm',
            'action' => $request->fullUrl(),
        ]);
    }

    public function store(Reminder $reminder): View
    {
        $wasDone = $reminder->isDone();
        if (! $wasDone) {
            // In the access log as its owner, only while saving: nobody is logged in.
            Auth::onceUsingId($reminder->user_id);
            try {
                $reminder->update(['done_at' => now()]);
            } finally {
                Auth::forgetUser();
            }
        }

        return view('reminder-done', ['reminder' => $reminder, 'state' => $wasDone ? 'already' : 'done', 'action' => null]);
    }
}
