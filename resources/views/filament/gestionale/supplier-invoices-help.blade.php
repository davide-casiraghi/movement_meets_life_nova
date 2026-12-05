{{-- "Come importare le fatture elettroniche" of "Contabilità > Fatture Passive" (modal). --}}
<div class="gest-help">
    <h3>Come si usa</h3>
    <ol>
        <li>Da <strong>Fatture e Corrispettivi</strong> dell'Agenzia delle Entrate (o dal tuo commercialista) scarica la fattura elettronica: il file <code>.xml</code> oppure <code>.xml.p7m</code>.</li>
        <li>Clicca <strong>Carica fattura passiva</strong> (o il <strong>+</strong> accanto alla ricerca) e trascina il file nel campo <strong>"Fattura (PDF, XML o P7M)"</strong>.</li>
        <li><strong>Fornitore, numero, data e importo si compilano da soli.</strong> Scegli solo la <strong>categoria</strong> e premi <strong>Salva fattura</strong>. Se serve, puoi correggere i campi prima di salvare.</li>
    </ol>

    <h3>Cosa viene salvato</h3>
    <ul>
        <li>L'<strong>XML originale</strong>, che è il documento con valore legale, e un <strong>PDF leggibile</strong> creato dall'XML: fornitore con partita IVA, cliente, numero e data, righe con quantità, prezzi e IVA, riepilogo IVA, totale, scadenza e IBAN.</li>
        <li>Nell'elenco la fattura compare con <em>"Fattura elettronica (SdI)"</em> e ha in più il pulsante <strong>Scarica XML</strong>.</li>
        <li>Se carichi <strong>due volte la stessa fattura</strong> (stesso fornitore e stesso numero), non viene salvata di nuovo: compare l'avviso <em>"Fattura già importata"</em>.</li>
    </ul>

    <h3>Fatture in PDF</h3>
    <p>Puoi sempre caricare un semplice <strong>PDF</strong> e compilare i campi a mano, ad esempio per le fatture di fornitori esteri o per le ricevute.</p>

    <h3>Sicurezza</h3>
    <p>XML e PDF sono cifrati sul server e inclusi nel backup notturno. Della firma del file <code>.p7m</code> viene letto solo il contenuto: la firma la controlla già lo SdI prima di consegnare la fattura.</p>

    <h3>Cosa non fa</h3>
    <p>Il gestionale non scarica le fatture da solo dallo SdI: vanno scaricate da Fatture e Corrispettivi e caricate qui.</p>
</div>
