<?php

namespace App\Services;

use App\Filament\Pages\Contabilita;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\Event;
use App\Models\Glossary;
use App\Models\Insight;
use App\Models\Organizer;
use App\Models\PatientAttachment;
use App\Models\Post;
use App\Models\Quote;
use App\Models\SignedDocument;
use App\Models\SupplierInvoice;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * "Large files", column "Dove è usato": where a file of the backup is used, with the link to it.
 * - storage/app/public/{id}/...: a file of the media library (intro image, photo...) of a post, event...;
 * - storage/app/public/uploads/...: an image put in a text with the editor (searched in the texts);
 * - patient-attachments, signed-documents: a file of a patient (the link opens the patient page in
 *   the gestionale, behind its 2FA: here nothing about the patient, not even the name);
 * - supplier-invoices: the PDF of a fattura passiva.
 */
class BackupFileUsage
{
    /** The models of the site: label, the field of the title, the route of "edit". */
    private const SITE_MODELS = [
        Post::class => ['Articolo', 'title', 'posts.edit'],
        Event::class => ['Evento', 'title', 'events.edit'],
        Insight::class => ['Insight', 'title', 'insights.edit'],
        Glossary::class => ['Glossario', 'term', 'glossaries.edit'],
        Teacher::class => ['Insegnante', 'name', 'teachers.edit'],
        Organizer::class => ['Organizzatore', 'name', 'organizers.edit'],
        Venue::class => ['Luogo', 'name', 'venues.edit'],
        Testimonial::class => ['Testimonianza', 'name', 'testimonials.edit'],
        Quote::class => ['Citazione', 'author', 'quotes.edit'],
    ];

    /** The collections of the media library, in words. */
    private const COLLECTIONS = ['introimage' => 'immagine intro', 'profile_picture' => 'foto', 'photo' => 'foto', 'avatar' => 'avatar'];

    /** Folders of storage/app/public with the fixed images of the site (not of a record). */
    private const SITE_FOLDERS = [
        'static_pages' => 'Pagine statiche del sito',
        'images_pages' => 'Pagine statiche del sito',
        'flags' => 'Bandiere delle lingue',
        'avatars_neutrals' => 'Avatar predefiniti',
        'helpers' => 'Immagini del sito',
        'quotes' => 'Citazioni',
    ];

    /**
     * @param  string  $path  relative to the project folder (storage/app/public/156/foto.png)
     * @return array<int, array{label: string, url: ?string}> empty: not used anywhere
     */
    public function usage(string $path): array
    {
        try {
            if (preg_match('#^storage/app/public/(\d+)/#', $path, $match)) {
                return $this->media((int) $match[1]);
            }
            if (str_starts_with($path, 'storage/app/public/uploads/')) {
                return $this->inTexts(basename($path));
            }
            if (str_starts_with($path, 'storage/app/public/')) {
                $folder = Str::before(Str::after($path, 'storage/app/public/'), '/');

                return [['label' => self::SITE_FOLDERS[$folder] ?? 'Immagini del sito', 'url' => null]];
            }

            $stored = Str::after($path, 'storage/app/');

            return match (true) {
                str_starts_with($stored, PatientAttachment::FOLDER.'/') => $this->patientFile(PatientAttachment::query()->where('path', $stored)->value('patient_id'), 'Allegato di un paziente', 'allegati'),
                str_starts_with($stored, SignedDocument::FOLDER.'/') => $this->patientFile(SignedDocument::query()->where('pdf_path', $stored)->value('patient_id'), 'Documento firmato di un paziente', 'consensi'),
                str_starts_with($stored, SupplierInvoice::FOLDER.'/') => SupplierInvoice::query()->where('file_path', $stored)->orWhere('xml_path', $stored)->exists()
                    ? [['label' => 'Fattura passiva', 'url' => Contabilita::getUrl(['tab' => 'passive'], panel: 'gestionale')]]
                    : [],
                default => [],
            };
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }

    /** A file of the media library: the record it belongs to. */
    private function media(int $id): array
    {
        $media = Media::query()->find($id);
        $model = $media?->model;

        return $model ? [$this->siteRecord($model, $media->collection_name)] : [];
    }

    /** An image of the editor: the records whose texts contain its name. */
    private function inTexts(string $file): array
    {
        $found = [];
        foreach (self::SITE_MODELS as $class => $config) {
            $model = new $class;
            $columns = collect(Schema::getColumns($model->getTable()))
                ->filter(fn (array $column) => in_array(strtolower($column['type_name']), ['text', 'mediumtext', 'longtext', 'json', 'varchar'], true))
                ->pluck('name');
            if ($columns->isEmpty()) {
                continue;
            }
            $records = $class::query()
                ->where(fn ($query) => $columns->each(fn (string $column) => $query->orWhere($column, 'like', '%'.$file.'%')))
                ->limit(5)
                ->get();
            foreach ($records as $record) {
                $found[] = $this->siteRecord($record);
            }
        }

        return $found;
    }

    /** @return array{label: string, url: ?string} */
    private function siteRecord(Model $model, ?string $collection = null): array
    {
        [$label, $field, $route] = self::SITE_MODELS[$model::class] ?? [class_basename($model), 'id', null];
        $title = trim((string) ($model->{$field} ?? ''));

        return [
            'label' => $label.($title !== '' ? ': '.Str::limit($title, 60) : ' #'.$model->getKey()).($collection && $collection !== 'default' ? ' ('.(self::COLLECTIONS[$collection] ?? $collection).')' : ''),
            'url' => $route ? route($route, $model->getKey()) : null,
        ];
    }

    /** A file of a patient: the page of the patient, on the tab of the file. */
    private function patientFile(?int $patientId, string $label, string $tab): array
    {
        return $patientId ? [['label' => $label, 'url' => PatientResource::getUrl('view', ['record' => $patientId, 'tab' => $tab], panel: 'gestionale')]] : [];
    }
}
