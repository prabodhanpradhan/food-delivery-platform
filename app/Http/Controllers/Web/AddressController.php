<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\AddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    public function __construct(
        private readonly AddressService $addressService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Customer/Addresses/Index', [
            'addresses' => $this->addressService->listForUser($request->user()->id),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $this->addressService->create($request->user()->id, $data);

        return back()->with('success', 'Address saved.');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $this->addressService->delete($request->user()->id, $address);

        return back()->with('success', 'Address deleted.');
    }
}
