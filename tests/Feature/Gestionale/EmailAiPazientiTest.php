<?php

namespace Tests\Feature\Gestionale;

use App\Mail\ScheduledMessageMail;
use App\Mail\SignatureRequestMail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The emails to the patients: without the heading with the name of the site (<x-mail::patient-message>). */
class EmailAiPazientiTest extends TestCase
{
    #[Test]
    public function theSignatureRequestAsksInFirstPersonWithoutTheHeading(): void
    {
        config(['app.name' => 'MovementMeetsLife']);
        $html = (new SignatureRequestMail('Mario', 'IlTuoFisio', 'Consenso informato', 'https://example.test/firma/abc', 7))->render();

        $this->assertStringContainsString('ti chiederei di leggere e firmare questi documenti: <strong', $html);
        $this->assertStringContainsString('Consenso informato</strong>', $html);
        $this->assertStringNotContainsString('ti chiede di leggere', $html);
        $this->assertStringNotContainsString('IlTuoFisio', $html);
        // No heading with the name of the site: it is only in the footer (and in the <title>, not shown).
        $this->assertStringNotContainsString('class="header"', $html);
        $this->assertStringContainsString('© '.date('Y').' MovementMeetsLife.', $html);
        $this->assertSame(2, substr_count($html, 'MovementMeetsLife'));
    }

    #[Test]
    public function theCopyOfTheSignedDocumentsIsSignedWithTheFirstNameOfThePhysiotherapist(): void
    {
        $html = (new \App\Mail\SignedDocumentMail('Mario', 'IlTuoFisio', 'Consenso informato', '08/12/2026', '%PDF', 'documenti.pdf', 'Davide'))->render();

        $this->assertMatchesRegularExpression('#Grazie,<br>\s*Davide#', $html);
        $this->assertStringNotContainsString('IlTuoFisio', $html);
        $this->assertStringNotContainsString('class="header"', $html);
    }

    #[Test]
    public function theOtherEmailsToThePatientsHaveNoHeading(): void
    {
        foreach (['signed-document', 'questionnaire', 'scheduled-message', 'proforma', 'signature-request'] as $view) {
            $this->assertStringStartsWith('<x-mail::patient-message>', trim(file_get_contents(resource_path("views/mail/{$view}.blade.php"))), $view);
        }
        // The emails to the physiotherapist keep it.
        $this->assertStringStartsWith('<x-mail::message>', trim(file_get_contents(resource_path('views/mail/online-booking.blade.php'))));
    }

    #[Test]
    public function theSubjectsHaveNoNameOfTheStudio(): void
    {
        (new SignatureRequestMail('Mario', 'IlTuoFisio', 'Consenso informato', 'https://example.test/firma/abc', 7))->assertHasSubject('Documenti da firmare');
        (new \App\Mail\SignedDocumentMail('Mario', 'IlTuoFisio', 'Consenso informato', '08/12/2026', '%PDF', 'documenti.pdf', 'Davide'))->assertHasSubject('Copia dei documenti firmati');
    }
}
