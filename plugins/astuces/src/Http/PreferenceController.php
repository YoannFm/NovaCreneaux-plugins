<?php

namespace NovaPlugin\Astuces\Http;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use NovaPlugin\Astuces\TipBook;

/** Carte Astuces de Mon profil : chacun choisit de voir les astuces ou non. */
class PreferenceController extends Controller
{
    public function update(Request $request, TipBook $book): RedirectResponse
    {
        $book->setHidden($request->user(), ! $request->boolean('shown'));

        return redirect()->route('profile.edit')->with('status', 'astuces-updated');
    }
}
