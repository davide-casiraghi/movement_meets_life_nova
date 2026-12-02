<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BookATreatmentController extends Controller
{
    // "Prenota un trattamento": online booking with the free hours of the gestionale calendar (Livewire BookTreatment)
    public function create(Request $request)
    {
        return view('forms.bookATreatmentNew');
    }

    // "Prenota un trattamento - old": the previous booking page, kept but hidden from the menu and the sitemap
    public function createOld(Request $request)
    {
        return view('forms.bookATreatment');
    }

    // Show the confirmation message
    public function confirmed(Request $request)
    {
        return view('forms.bookATreatmentConfirmation');
    }

}
