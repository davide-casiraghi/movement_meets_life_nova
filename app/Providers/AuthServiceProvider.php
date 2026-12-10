<?php

namespace App\Providers;

use App\Contracts\ContainsHealthData;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Expense;
use App\Models\EvaluationTemplate;
use App\Models\FormTemplate;
use App\Models\Invoice;
use App\Models\BodyChart;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\SessionPackage;
use App\Models\TreatmentNote;
use App\Models\User;
use App\Policies\AccessLogPolicy;
use App\Policies\AppointmentPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\EvaluationTemplatePolicy;
use App\Policies\FormTemplatePolicy;
use App\Policies\InvoicePolicy;
use App\Policies\BodyChartPolicy;
use App\Policies\PatientEvaluationPolicy;
use App\Policies\PatientPolicy;
use App\Policies\ScaleResultPolicy;
use App\Policies\SessionPackagePolicy;
use App\Policies\TreatmentNotePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        Patient::class => PatientPolicy::class,
        Appointment::class => AppointmentPolicy::class,
        Invoice::class => InvoicePolicy::class,
        Expense::class => ExpensePolicy::class,
        \App\Models\SupplierInvoice::class => \App\Policies\SupplierInvoicePolicy::class,
        FormTemplate::class => FormTemplatePolicy::class,
        EvaluationTemplate::class => EvaluationTemplatePolicy::class,
        AccessLog::class => AccessLogPolicy::class,
        SessionPackage::class => SessionPackagePolicy::class,
        TreatmentNote::class => TreatmentNotePolicy::class,
        PatientEvaluation::class => PatientEvaluationPolicy::class,
        \App\Models\PatientAttachment::class => \App\Policies\PatientAttachmentPolicy::class,
        \App\Models\SignedDocument::class => \App\Policies\SignedDocumentPolicy::class,
        BodyChart::class => BodyChartPolicy::class,
        \App\Models\Exercise::class => \App\Policies\ExercisePolicy::class,
        \App\Models\Label::class => \App\Policies\LabelPolicy::class,
        // Every scale has its own model: the policy of their parent class.
        \App\Models\Scales\ScaleResult::class => ScaleResultPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {

        // Give the admin full authorization to this resource
        // Health data and its audit trail are excluded: their policies always decide.
        Gate::before(function (User $user, string $ability, array $arguments) {
            if (self::concernsHealthData($arguments)) {
                return null;
            }

            if ($user->isAdmin()) {
                return true;
            }
        });
    }

    /**
     * True when the gate check is about a model holding health data or about the access log.
     */
    private static function concernsHealthData(array $arguments): bool
    {
        $subject = $arguments[0] ?? null;

        if (is_object($subject)) {
            $subject = $subject::class;
        }

        return is_string($subject)
            && (is_a($subject, ContainsHealthData::class, true) || is_a($subject, AccessLog::class, true));
    }
}
