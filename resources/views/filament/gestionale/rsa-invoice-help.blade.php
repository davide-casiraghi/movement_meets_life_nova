{{-- Nuova fattura made out to an RSA: how to fill it (App\Services\Gestionale\RsaBilling fills it this way). --}}
<details class="gest-rsa-help">
    <summary><x-filament::icon icon="heroicon-s-information-circle" class="gest-rsa-help-icon" /> Come compilare la fattura per una RSA</summary>
    <div class="gest-rsa-help-body">
        <ol>
            <li><strong>Tipo documento:</strong> TD01 (fattura) oppure TD06 (parcella). Qui: "Fattura elettronica" (TD01).</li>
            <li><strong>Regime fiscale e natura IVA:</strong> RF19 e N2.2, con aliquota 0%.</li>
            <li><strong>Bollo:</strong> 2 € se il totale, rivalsa compresa, supera 77,47 €. Il campo "Bollo Virtuale" va impostato su "SI".</li>
            <li><strong>Ritenuta d'acconto:</strong> non va applicata.</li>
            <li><strong>Rivalsa INPS 4%:</strong> puoi addebitarla se sei iscritto alla Gestione separata. È facoltativa e conta come compenso tassabile, quindi concordala prima con la RSA.</li>
        </ol>
        <p><strong>Diciture da inserire</strong> (già nel testo centrale):</p>
        <ul>
            <li>Operazione in franchigia da IVA ai sensi dell'art. 1, commi 54-89, L. 190/2014.</li>
            <li>Si richiede la non applicazione della ritenuta alla fonte ai sensi dell'art. 1, comma 67, L. 190/2014.</li>
        </ul>
        <p><strong>Descrizione:</strong> non inserire nomi o dati dei pazienti. Basta, per esempio: "Prestazioni professionali di fisioterapia, dicembre 2026, n. 40 ore."</p>
        <p><strong>Codice destinatario o PEC:</strong> ne basta uno, quindi chiedi alla RSA quale usa. Codice destinatario: 7 caratteri, il caso più comune. PEC: inserisci 0000000 come codice e compila il campo PEC. RSA pubblica (ASL, Comune): serve il Codice Univoco Ufficio di 6 caratteri, con formato FPA12; chiedi anche se serve il CIG.</p>
        <p><strong>Tempi e Tessera Sanitaria:</strong> invia la fattura entro 12 giorni dal pagamento, o dalla data del documento se la emetti prima. Queste fatture non vanno comunicate al Sistema Tessera Sanitaria, che riguarda le spese dei pazienti.</p>
    </div>
</details>
