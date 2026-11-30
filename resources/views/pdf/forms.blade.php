{{-- Forms of the Modulistica as a PDF (dompdf): see App\Services\Gestionale\FormDocuments. --}}
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <title>{{ collect($documents)->pluck('name')->implode(' - ') }}</title>
    <style>
        @page { margin: 56px 64px 120px 64px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11.5px; line-height: 1.32; color: #111; }
        h1, h2, h3, h4 { font-weight: normal; margin: 0 0 22px; }
        h1 { font-size: 17px; } h2 { font-size: 15px; } h3 { font-size: 13px; } h4 { font-size: 12px; }
        p { margin: 0 0 18px; }
        ul, ol { margin: 0 0 18px; padding-left: 22px; }
        li { margin: 0; }
        table { border-collapse: collapse; }
        td, th { border: 1px solid #999; padding: 4px 6px; vertical-align: top; }
        a { color: #111; }
        .page-break { page-break-after: always; }
        .signature { position: absolute; left: 0; right: 0; bottom: -48px; width: 100%; }
        .signature td { border: 0; padding: 0; vertical-align: top; font-size: 10px; }
        .signature .line { border-top: 1px solid #111; text-align: center; padding-top: 3px; }
    </style>
</head>
<body>
    @foreach ($documents as $document)
        <div class="document">
            {!! $document['html'] !!}

            <table class="signature">
                <tr>
                    <td style="width: 44%">Letto, confermato e sottoscritto il ________________</td>
                    <td style="width: 10%"></td>
                    <td class="line" style="width: 46%">
                        Firma
                        @if (filled($signer))
                            <br><span style="color: #444">{{ $signer }}</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        @unless ($loop->last)
            <div class="page-break"></div>
        @endunless
    @endforeach
</body>
</html>
