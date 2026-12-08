<?php

namespace App\Services\Gestionale;

use App\Mail\QuestionnaireMail;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\QuestionnaireRequest;
use App\Models\Scales\ScaleResult;
use App\Scales\Scale;
use App\Scales\Scales;
use App\Support\Gestionale\Studio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * "Invia questionario": a scale of the "Scale di valutazione" marked "Compilabile dal paziente",
 * sent by email or WhatsApp and filled in by the patient on the public page.
 *
 * The patient sends only the chosen value of each question: each one is checked against the
 * options of the scale, and the answers become a result of the scale (in its table).
 */
class Questionnaires
{
    /** @return array<string, class-string<Scale>> the scales that can be sent: key => scale */
    public static function sheets(): array
    {
        return array_intersect_key(Scales::all(), array_flip(Scales::patientFillable()));
    }

    /** @return class-string<Scale>|null */
    public static function scale(?string $key): ?string
    {
        return self::sheets()[$key] ?? null;
    }

    /** Why the questionnaire cannot be sent to this patient by this channel, or null. */
    public static function problem(Patient $patient, string $scaleKey, string $channel): ?string
    {
        return match (true) {
            ! self::scale($scaleKey) => 'Scheda non trovata',
            ! in_array($channel, QuestionnaireRequest::CHANNELS, true) => 'Canale non valido',
            $patient->birth_date === null => 'Inserisci la data di nascita del paziente: serve per aprire il questionario',
            $channel === 'email' && blank($patient->email) => 'Il paziente non ha un indirizzo email',
            $channel === 'whatsapp' && $patient->whatsappNumber() === null => 'Il paziente non ha un cellulare valido',
            default => null,
        };
    }

    /** "Tipo messaggio" of "Anteprima del messaggio": type => label (each with its proposed message). */
    public const MESSAGE_TYPES = [
        'first' => 'Primo questionario',
        'another' => 'Altro questionario',
        'followup' => 'Follow up',
    ];

    /** The longest message and subject the physiotherapist can write ("Anteprima del messaggio"). */
    public const MESSAGE_MAX = 2000;

    public const SUBJECT_MAX = 150;

    /** The email subject proposed in "Anteprima del messaggio". */
    public static function defaultSubject(): string
    {
        return QuestionnaireMail::defaultSubject();
    }

    /**
     * The message proposed in "Anteprima del messaggio", that the physiotherapist can change, with
     * the time it takes ("Tempo" of the scale). No health data: not even the name of the
     * questionnaire. The link is added after it.
     *
     * @param  class-string<Scale>|null  $scale
     */
    public static function defaultMessage(Patient $patient, ?string $scale = null, string $type = 'first'): string
    {
        // Signed with the first name of the physiotherapist (Impostazioni > Dati studio).
        $sender = Studio::senderName();
        $time = $scale ? $scale::completionTime() : null;

        return 'Ciao '.trim((string) $patient->first_name).",\n\n"
            .match ($type) {
                'another' => 'ti invio anche questo questionario: mi aiuterà ad avere un quadro più completo della tua situazione e a seguire meglio i tuoi progressi.',
                'followup' => 'prima della nostra ultima sessione ti chiedo di compilare di nuovo questo questionario: '
                    .'confrontandolo con le risposte dell’inizio potremo valutare insieme i cambiamenti e i miglioramenti ottenuti.',
                default => 'prima della nostra sessione ti chiedo di compilare un breve questionario: '
                    .'mi aiuterà a capire da dove partiamo, a fissare insieme gli obiettivi e a monitorare i tuoi miglioramenti.',
            }."\n\n"
            .($time ? 'Per compilarlo servono '.mb_strtolower(mb_substr($time, 0, 1)).mb_substr($time, 1).".\n\n" : '')
            .'Grazie e a presto'.($sender !== '' ? ",\n{$sender}" : '!');
    }

    /**
     * Creates the link and sends it with the message (the proposed one when null): by email right
     * away, for WhatsApp returns the wa.me URL with the message ready (sent from WhatsApp by the
     * physiotherapist). The link and how it works are always added after the message.
     */
    public static function send(Patient $patient, string $scaleKey, string $channel, ?string $message = null, ?string $subject = null): ?string
    {
        if ($problem = self::problem($patient, $scaleKey, $channel)) {
            throw new InvalidArgumentException($problem);
        }

        [$request, $token] = QuestionnaireRequest::issue($patient, $scaleKey, $channel);
        $url = $request->url($token);
        $studio = self::studioName();
        $message = filled($message) ? trim(str_replace("\r\n", "\n", $message)) : self::defaultMessage($patient, self::scale($scaleKey));

        AccessLog::record('questionnaire_sent', $patient, ['sheet' => self::scale($scaleKey)::name(), 'channel' => $channel]);

        if ($channel === 'email') {
            Mail::to($patient->email)->send(new QuestionnaireMail(
                firstName: (string) $patient->first_name,
                studio: $studio,
                url: $url,
                days: QuestionnaireRequest::DAYS,
                body: $message,
                customSubject: filled($subject) ? trim($subject) : null,
            ));

            return null;
        }

        $text = $message."\n\n".self::linkNote($url);

        return 'https://wa.me/'.$patient->whatsappNumber().'?text='.rawurlencode($text);
    }

    /**
     * Only the answers of the scale, each one among its options; null when one is
     * missing or not valid (the patient answers every question).
     *
     * @return array<string, string>|null
     */
    public static function validAnswers(string $scale, array $input): ?array
    {
        $answers = [];
        $required = $scale::requiredKeys();
        foreach ($scale::questionKeys() as $key) {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : ($input[$key] ?? null);
            if (! in_array($key, $required, true) && ($value === null || $value === '')) {
                $answers[$key] = null;

                continue;
            }
            if (! $scale::isValidAnswer($key, $value)) {
                return null;
            }
            $answers[$key] = $value;
        }

        return $answers;
    }

    /**
     * The patient's answers become a result of the scale (encrypted like the evaluations)
     * and the link stops working.
     *
     * @param  array<string, string>  $answers  already checked by validAnswers()
     */
    public static function complete(QuestionnaireRequest $request, array $answers): ScaleResult
    {
        $scale = $request->scale();

        return DB::transaction(function () use ($request, $scale, $answers) {
            $result = $scale::model()::create([
                ...$answers,
                'patient_id' => $request->patient_id,
                'filled_by' => ScaleResult::FILLED_BY_PATIENT,
            ]);

            $request->forceFill([
                'completed_at' => now(),
                'token_hash' => null,
                'result_id' => $result->id,
            ])->save();

            AccessLog::record('questionnaire_completed', $request->patient, ['sheet' => $scale::name()]);

            return $result;
        });
    }

    /** Added after the WhatsApp message: the link and how it works. */
    public static function linkNote(?string $url = null): string
    {
        return 'Compila il questionario qui: '.($url ?? '[link al questionario]')."\n"
            .'Il link vale '.QuestionnaireRequest::DAYS.' giorni e ti verrà chiesta la tua data di nascita.';
    }

    private static function studioName(): string
    {
        return (string) (Studio::isCompany() ? Studio::get('company_name') : Studio::config()['name']);
    }
}
