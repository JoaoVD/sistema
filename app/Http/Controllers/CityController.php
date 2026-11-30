<?php

namespace App\Http\Controllers;

use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CityController extends Controller
{
    public function index(): View
    {
        return view('cities.index', ['cities' => City::withCount('leads')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100', 'unique:cities,name']]);
        City::create(['name' => trim($data['name']), 'active' => true]);

        return back()->with('ok', 'Cidade adicionada.');
    }

    public function toggle(City $city): RedirectResponse
    {
        $city->update(['active' => ! $city->active]);

        return back()->with('ok', $city->active ? 'Cidade ativada.' : 'Cidade desativada.');
    }
}
