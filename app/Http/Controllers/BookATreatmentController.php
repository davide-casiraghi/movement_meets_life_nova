<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BookATreatmentController extends Controller
{
    // Show booking calendar
    public function create(Request $request)
    {
        return view('forms.bookATreatment');
    }

    // Online booking with the free hours of the gestionale calendar (Livewire BookTreatment)
    public function createNew(Request $request)
    {
        return view('forms.bookATreatmentNew');
    }

    // Show the confirmation message
    public function confirmed(Request $request)
    {
        return view('forms.bookATreatmentConfirmation');
    }

}
