<?php

namespace App\Services\Gestionale;

use App\Enums\PersonType;
use App\Filament\Support\FormHelpers;
use App\Mail\PatientDataRequestMail;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\PatientDataRequest;
use App\Enums\Sex;
use App\Support\CodiceFiscale;
use App\Support\ComuniItaliani;
use Illuminate\Support\Carbon;
use App\Support\Gestionale\Studio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * "Chiedi i dati al paziente" (Generali of the patient page): a message, changed by the
 * physiotherapist, with a personal link to a form for the data of the invoices (codice fiscale,
 * date and place of birth, address; the codice fiscale must match date, place of birth and sex).
 * By email it is
 * sent right away; on WhatsApp the chat opens with the text ready. What the patient fills in
 * goes straight into the patient record; every step goes to the access log.
 */
class PatientDataRequests
{
    public const MESSAGE_MAX = 2000;

    public const SUBJECT_MAX = 150;

    /** The fields of the patient record filled by the form. */
    public const FIELDS = ['fiscal_code', 'birth_date', 'birth_city', 'birth_province', 'address_country', 'address', 'city', 'province', 'postal_code', 'email', 'contact_preference', 'ts_transmission'];

    /**
     * What the form sends: the place of birth as "born in Italy or abroad" (birth_abroad 0 / 1), the
     * municipality ("Torino (TO)", from the list) or the foreign country; saved in birth_city and
     * birth_province ("EE" abroad, as on the Italian forms).
     */
    public const INPUTS = ['fiscal_code', 'birth_date', 'birth_abroad', 'birth_place', 'birth_country', 'address_country', 'address', 'city', 'province', 'postal_code', 'email', 'contact_preference', 'ts_transmission'];

    /** The email is asked only when the patient record has none. */
    public static function asksEmail(Patient $patient): bool
    {
        return blank($patient->email);
    }

    public static function defaultSubject(): string
    {
        return 'Completa i tuoi dati per la fattura';
    }

    public static function defaultMessage(Patient $patient): string
    {
        $sender = Studio::senderName();

        return 'Ciao '.trim((string) $patient->first_name).",\n\n"
            .'per intestarti correttamente le fatture mi servono il tuo codice fiscale, la tua data e il tuo luogo di nascita'
            .(self::asksEmail($patient) ? ', il tuo indirizzo di residenza e la tua email. ' : ' e il tuo indirizzo di residenza. ')
            ."Puoi inserirli dal link qui sotto: bastano un paio di minuti.\n\n"
            .'Grazie'.($sender !== '' ? ",\n{$sender}" : '!');
    }

    /** Added after the WhatsApp message: the link and how it works. */
    public static function linkNote(?string $url = null): string
    {
        return 'Completa i tuoi dati qui: '.($url ?? '[link al modulo]')."\n"
            .'Il link vale '.PatientDataRequest::DAYS.' giorni e si può usare una sola volta.';
    }

    /** Why it cannot be sent by this channel with this message, or null. */
    public static function problem(Patient $patient, string $channel, string $message, ?string $subject = null): ?string
    {
        return match (true) {
            ! in_array($channel, PatientDataRequest::CHANNELS, true) => 'Scegli email o WhatsApp',
            $channel === 'email' && blank($patient->email) => 'Il paziente non ha un indirizzo email',
            $channel === 'whatsapp' && $patient->whatsappNumber() === null => 'Il paziente non ha un cellulare valido',
            trim($message) === '' => 'Scrivi il messaggio',
            mb_strlen($message) > self::MESSAGE_MAX => 'Il messaggio può avere al massimo '.self::MESSAGE_MAX.' caratteri',
            $channel === 'email' && trim((string) $subject) === '' => 'Scrivi l’oggetto dell’email',
            $channel === 'email' && mb_strlen((string) $subject) > self::SUBJECT_MAX => 'L’oggetto può avere al massimo '.self::SUBJECT_MAX.' caratteri',
            default => null,
        };
    }

    /** Creates the link and sends it: null by email, the wa.me address for WhatsApp. */
    public static function send(Patient $patient, string $channel, string $message, ?string $subject = null): ?string
    {
        $message = trim(str_replace("\r\n", "\n", $message));
        if ($problem = self::problem($patient, $channel, $message, $subject)) {
            throw new InvalidArgumentException($problem);
        }

        [$request, $token] = PatientDataRequest::issue($patient, $channel);
        $url = $request->url($token);
        AccessLog::record('patient_data_requested', $patient, ['channel' => $channel]);

        if ($channel === 'email') {
            Mail::to($patient->email)->send(new PatientDataRequestMail(trim((string) $subject), $message, $url, PatientDataRequest::DAYS));

            return null;
        }

        return 'https://wa.me/'.$patient->whatsappNumber().'?text='.rawurlencode($message."\n\n".self::linkNote($url));
    }

    /**
     * Checks what the patient wrote; the clean data, or a ValidationException with the messages.
     *
     * @return array<string, string|null>
     */
    public static function validate(Patient $patient, array $input): array
    {
        $input = array_map(fn ($value) => is_string($value) ? trim($value) : $value, array_intersect_key($input, array_flip(self::INPUTS)));
        $input['fiscal_code'] = CodiceFiscale::normalize($input['fiscal_code'] ?? null);
        // Written GG/MM/AAAA (birth-date-input).
        $input['birth_date'] = \App\Support\ItalianDate::toIso($input['birth_date'] ?? null);
        $input['province'] = filled($input['province'] ?? null) ? strtoupper($input['province']) : null;
        $italy = ($input['address_country'] ?? null) === 'IT';
        $asksEmail = self::asksEmail($patient);
        if (! $asksEmail) {
            unset($input['email']);
        }
        $company = $patient->person_type === PersonType::Company;

        $validator = Validator::make($input, [
            'fiscal_code' => ['required', 'string', 'max:16', function (string $attribute, $value, $fail) use ($patient, $company) {
                $valid = $company ? CodiceFiscale::isValidCompany($value)
                    : (($patient->nationality ?? 'IT') !== 'IT' ? mb_strlen($value) >= 5 : CodiceFiscale::isValidIndividual($value));
                if (! $valid) {
                    $fail('Il codice fiscale non è valido: controlla di averlo scritto tutto (16 caratteri).');
                }
            }],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'birth_abroad' => ['required', 'in:0,1'],
            'birth_place' => ['required_if:birth_abroad,0', 'nullable', 'string', 'max:255'],
            'birth_country' => ['required_if:birth_abroad,1', 'nullable', 'string', 'max:255'],
            'address_country' => ['required', 'string', 'in:'.implode(',', array_keys(FormHelpers::countryOptions()))],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => [$italy ? 'required' : 'nullable', 'regex:/^[A-Z]{2}$/'],
            'postal_code' => [$italy ? 'required' : 'nullable', 'string', 'max:10', $italy ? 'regex:/^\d{5}$/' : 'regex:/^[A-Za-z0-9 -]{2,10}$/'],
            ...($asksEmail ? ['email' => ['required', 'string', 'email:rfc', 'max:255']] : []),
            // Sistema TS: the expenses sent for the pre-filled tax return (no: opposition, art. 3 DM 31-07-2015).
            'ts_transmission' => ['required', 'in:0,1'],
            'contact_preference' => ['required', 'in:'.implode(',', array_column(\App\Enums\ContactPreference::cases(), 'value'))],
        ], [
            'contact_preference.required' => 'Scegli come preferisci essere contattato.',
            'contact_preference.in' => 'Scegli come preferisci essere contattato.',
            'ts_transmission.required' => 'Indica se vuoi l’invio delle spese al Sistema Tessera Sanitaria.',
            'ts_transmission.in' => 'Indica se vuoi l’invio delle spese al Sistema Tessera Sanitaria.',
            'email.required' => 'Scrivi la tua email.',
            'email.email' => 'L’indirizzo email non è valido.',
            'fiscal_code.required' => 'Scrivi il codice fiscale.',
            'birth_date.required' => 'Scrivi la data di nascita.',
            'birth_date.date_format' => 'Scrivi la data di nascita come GG/MM/AAAA, es. 25/03/1980.',
            'birth_date.before' => 'La data di nascita deve essere nel passato.',
            'birth_date.after' => 'La data di nascita non è valida.',
            'birth_abroad.required' => 'Indica se sei nato/a in Italia o all’estero.',
            'birth_abroad.in' => 'Indica se sei nato/a in Italia o all’estero.',
            'birth_place.required_if' => 'Scrivi il comune di nascita.',
            'birth_country.required_if' => 'Scrivi lo stato di nascita.',
            'address_country.required' => 'Scegli la nazione.',
            'address_country.in' => 'Scegli la nazione dall’elenco.',
            'address.required' => 'Scrivi l’indirizzo (via e numero civico).',
            'city.required' => 'Scrivi il comune.',
            'province.required' => 'Scrivi la sigla della provincia.',
            'province.regex' => 'Usa la sigla di 2 lettere, es. RM.',
            'postal_code.required' => 'Scrivi il CAP.',
            'postal_code.regex' => $italy ? 'Il CAP ha 5 cifre.' : 'Il codice postale non è valido.',
            '*.max' => 'Il testo è troppo lungo.',
        ]);

        $data = $validator->validate();
        $data['ts_transmission'] = (string) $data['ts_transmission'] === '1';

        return array_intersect_key(self::withBirthPlace($patient, $data, $company), array_flip(self::FIELDS));
    }

    /**
     * The place of birth into birth_city / birth_province, and the codice fiscale checked against
     * date, place of birth and sex (only for an Italian personal code).
     */
    private static function withBirthPlace(Patient $patient, array $data, bool $company): array
    {
        $abroad = (string) $data['birth_abroad'] === '1';
        $comune = null;

        if ($abroad) {
            $data['birth_city'] = $data['birth_country'];
            $data['birth_province'] = 'EE';
        } else {
            $comune = ComuniItaliani::find($data['birth_place']);
            if ($comune === null && ComuniItaliani::ambiguous(preg_replace('/\s*\(.*$/', '', $data['birth_place']))) {
                throw ValidationException::withMessages(['birth_place' => 'Ci sono più comuni con questo nome: sceglilo dall’elenco (con la provincia).']);
            }
            // A municipality not in the list (e.g. merged or abolished): kept as written.
            $data['birth_city'] = $comune[0] ?? preg_replace('/\s*\(.*$/', '', $data['birth_place']);
            $data['birth_province'] = $comune[1] ?? null;
        }

        if (! $company && CodiceFiscale::isValidIndividual((string) $data['fiscal_code'])) {
            $female = match ($patient->sex) {
                Sex::Female => true,
                Sex::Male => false,
                default => null,
            };
            $problem = CodiceFiscale::birthMismatch($data['fiscal_code'], Carbon::parse($data['birth_date']), $abroad ? 'Z' : ($comune[2] ?? null), $female);
            if ($problem !== null) {
                throw ValidationException::withMessages(['fiscal_code' => $problem]);
            }
        }

        return $data;
    }

    /** The data go into the patient record and the link stops working. */
    public static function complete(PatientDataRequest $request, array $data): void
    {
        DB::transaction(function () use ($request, $data) {
            $patient = $request->patient;
            $current = fn (string $field) => match ($field) {
                'birth_date' => $patient->birth_date?->format('Y-m-d'),
                'ts_transmission' => (bool) $patient->ts_transmission,
                'contact_preference' => $patient->contact_preference?->value,
                default => $patient->{$field},
            };
            $changed = collect($data)->filter(fn ($value, $field) => (string) $current($field) !== (string) $value)->keys()->all();

            $patient->update($data);
            $request->forceFill(['completed_at' => now(), 'token_hash' => null])->save();

            // Which fields changed, never their values.
            AccessLog::record('patient_data_completed', $patient, ['fields' => $changed]);
        });
    }
}
