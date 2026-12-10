<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Contracts\Repositories\AddressRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AddressService
{
    public function __construct(
        private readonly AddressRepositoryInterface $addresses,
    ) {}

    public function listForUser(int $userId): Collection
    {
        return $this->addresses->forUser($userId);
    }

    public function create(int $userId, array $data): Model
    {
        return DB::transaction(function () use ($userId, $data) {
            if (! empty($data['is_default'])) {
                $this->addresses->clearDefaultForUser($userId);
            }

            return $this->addresses->create([
                'user_id' => $userId,
                'label' => $data['label'] ?? 'home',
                'line1' => $data['line1'],
                'line2' => $data['line2'] ?? null,
                'city' => $data['city'],
                'state' => $data['state'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'is_default' => (bool) ($data['is_default'] ?? false),
            ]);
        });
    }

    public function update(int $userId, int $addressId, array $data): Model
    {
        $address = $this->ownedAddress($userId, $addressId);

        return DB::transaction(function () use ($userId, $address, $data) {
            if (! empty($data['is_default'])) {
                $this->addresses->clearDefaultForUser($userId);
            }

            return $this->addresses->update($address->id, $data);
        });
    }

    public function delete(int $userId, int $addressId): bool
    {
        $this->ownedAddress($userId, $addressId);

        return $this->addresses->delete($addressId);
    }

    private function ownedAddress(int $userId, int $addressId): Model
    {
        $address = $this->addresses->find($addressId);

        if ($address === null) {
            throw new NotFoundHttpException('Address not found.');
        }

        if ((int) $address->user_id !== $userId) {
            throw new AccessDeniedHttpException('You do not own this address.');
        }

        return $address;
    }
}
