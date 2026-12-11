{{--
    A date always written GG/MM/AAAA, whatever the language of the browser (an <input type="date">
    follows it: mm/dd/yyyy in an English one). The slashes are added while typing; the server reads
    it with App\Support\ItalianDate::toIso.
--}}
@props(['name' => 'birth_date', 'id' => null, 'value' => null, 'required' => true])
@php($id ??= $name)
@php($shown = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $value, $m) ? "{$m[3]}/{$m[2]}/{$m[1]}" : $value)
<input id="{{ $id }}" name="{{ $name }}" type="text" value="{{ $shown }}" placeholder="GG/MM/AAAA" maxlength="10"
       inputmode="numeric" autocomplete="bday" pattern="\d{1,2}/\d{1,2}/\d{4}" title="Scrivi la data come GG/MM/AAAA, es. 25/03/1980"
       @required($required) {{ $attributes }}
       oninput="(function (el) {
           const digits = el.value.replace(/\D/g, '').slice(0, 8);
           let text = digits.slice(0, 2);
           if (digits.length > 2) text += '/' + digits.slice(2, 4);
           if (digits.length > 4) text += '/' + digits.slice(4);
           if (! (event.inputType || '').startsWith('delete')) el.value = text;
       })(this)">
