{{-- "Informazioni sulla firma elettronica" of "Scheda paziente > Consensi" (modal). --}}
<div class="gest-help">
    <h3>La firma usata adesso: firma elettronica semplice (FES)</h3>
    <ul>
        <li>Chi firma <strong>traccia la firma sullo schermo</strong> (tablet, telefono o computer), dopo aver letto i documenti e scelto <em>Acconsento / Non acconsento</em> per ogni consenso.</li>
        <li><strong>In studio</strong> («Firma un documento»), oppure <strong>a distanza</strong> («Invia da firmare»): chi firma riceve via email o WhatsApp un link personale, valido {{ \App\Models\SignatureRequest::DAYS }} giorni e usabile una sola volta, che si apre solo inserendo la data di nascita del paziente.</li>
        <li>Dopo la firma chi ha firmato riceve una <strong>copia del PDF per email</strong>; puoi rimandarla con «Invia copia».</li>
        <li>Il PDF firmato ha la firma sui moduli e un'ultima pagina con <strong>firmatario, data e ora, chi ha raccolto la firma, indirizzo IP, dispositivo</strong> e l'<strong>impronta (SHA-256)</strong> del testo firmato. Il PDF è salvato cifrato, incluso nel backup, e non si può modificare né cancellare.</li>
        <li><strong>Valore legale:</strong> è una firma elettronica valida (regolamento europeo eIDAS e Codice dell'Amministrazione Digitale), ma il suo valore come prova <strong>è valutato liberamente dal giudice</strong>, caso per caso, in base a sicurezza, integrità e non modificabilità.</li>
        <li><strong>Costi:</strong> nessuno, è tutto nel gestionale.</li>
        <li>È adatta a informativa privacy, consenso al trattamento dei dati e consensi facoltativi. Per il consenso informato, chiedi conferma al tuo DPO o consulente se la FES basta per la tua attività.</li>
    </ul>

    <h3>Si potrà aggiungere: firma elettronica avanzata (FEA)</h3>
    <ul>
        <li>È la firma usata per esempio da FisioDesk: il paziente riceve via <strong>SMS un codice usa e getta (OTP)</strong> e un link, apre il documento e firma inserendo il codice. In studio si può fare anche con la <strong>firma grafometrica</strong> su tablet (che registra pressione, velocità e tratto della firma).</li>
        <li>Collega la firma in modo univoco al firmatario, che viene <strong>identificato</strong>, e rende visibile qualsiasi modifica del documento dopo la firma.</li>
        <li><strong>Valore legale:</strong> soddisfa la forma scritta e ha un <strong>valore di prova più forte</strong> della FES: chi la contesta deve dimostrare che non è sua.</li>
        <li><strong>Come:</strong> tramite un <strong>fornitore accreditato</strong> collegato al gestionale, che gestisce SMS, identificazione, certificati e conservazione dei documenti.</li>
        <li><strong>Costi:</strong> abbonamento o costo per firma del fornitore.</li>
    </ul>

    <h3>I fornitori possibili</h3>
    <ul>
        <li><strong>Yousign</strong>: europeo, API semplice da collegare con ambiente di prova gratuito, iscrizione online. È quello consigliato per il gestionale.</li>
        <li><strong>Namirial</strong>: italiano, molto usato nella sanità, forte su firma grafometrica in studio e FEA. Prezzi e attivazione tramite commerciale.</li>
        <li><strong>InfoCert</strong> (gruppo Tinexta): italiano, molto affidabile, pensato soprattutto per aziende e grandi clienti.</li>
    </ul>
    <p>In tutti i casi serve un contratto per il trattamento dei dati (DPA) con server in Unione Europea, perché i documenti contengono dati sanitari.</p>

    <h3>Esiste anche</h3>
    <p>La <strong>firma elettronica qualificata (FEQ)</strong>, come la firma digitale con certificato: ha lo stesso valore della firma autografa, ma richiede che il paziente abbia un proprio certificato di firma. Non è pratica per i consensi in studio.</p>
</div>
