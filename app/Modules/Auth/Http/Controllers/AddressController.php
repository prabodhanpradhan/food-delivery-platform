<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\StoreAddressRequest;
use App\Modules\Auth\Http\Resources\AddressResource;
use App\Modules\Auth\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AddressController extends Controller
{
    public function __construct(
        private readonly AddressService $addressService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return AddressResource::collection(
            $this->addressService->listForUser($request->user()->id),
        );
    }

    public function store(StoreAddressRequest $request): JsonResponse
    {
        $address = $this->addressService->create(
            $request->user()->id,
            $request->validated(),
        );

        return (new AddressResource($address))
            ->response()
            ->setStatusCode(201);
    }

    public function update(StoreAddressRequest $request, int $address): AddressResource
    {
        return new AddressResource(
            $this->addressService->update(
                $request->user()->id,
                $address,
                $request->validated(),
            ),
        );
    }

    public function destroy(Request $request, int $address): JsonResponse
    {
        $this->addressService->delete($request->user()->id, $address);

        return response()->json(['message' => 'Address deleted.']);
    }
}
