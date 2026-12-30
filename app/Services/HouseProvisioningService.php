<?php

namespace App\Services;

use App\Models\City;
use App\Models\FrontendUser;
use App\Models\House;
use App\Models\HouseUnit;
use App\Models\RegistrationRequest;
use App\Models\Sector;
use Illuminate\Support\Facades\DB;

/**
 * Bridges a portal identity into a mobile house identity.
 *
 * The admin approval workflow (Admin\RegistrationRequestController::approve)
 * creates a `frontend_users` row, because that is what the public portal
 * signs in with. The mobile app signs in against `houses`. Without this
 * bridge an approved app registration could never actually be used.
 *
 * Nothing in the admin panel is modified: this only creates (or repairs) the
 * app-side `houses` row that the mobile API needs, so the resident sees the
 * same complaints, region scope and profile on the app.
 */
class HouseProvisioningService
{
    /**
     * Create (or repair) the app-side house identity for an approved app
     * registration. The registration already carries the unit/office scope the
     * admin assigned and the password hash, so nothing is invented here.
     *
     * A physical house has exactly one row: match by house_no + city + sector
     * first and update that row with the approved resident's credentials,
     * instead of creating a second row for the same physical house.
     */
    public function provisionFromRegistration(RegistrationRequest $registration): ?House
    {
        return DB::transaction(function () use ($registration) {
            return $this->provisionFromRegistrationInsideTransaction($registration);
        });
    }

    private function provisionFromRegistrationInsideTransaction(RegistrationRequest $registration): ?House
    {
        $house = $this->findByPhysicalHouse(
            $registration->house_no,
            $registration->city_id,
            $registration->sector_id
        );

        // Legacy fallback for older registrations that lack a full physical key.
        if (! $house) {
            $house = House::withTrashed()
                ->where(function ($query) use ($registration) {
                    if ($registration->registration_no) {
                        $query->where('registration_no', $registration->registration_no);
                    }
                    if ($registration->cnic) {
                        $query->orWhere('cnic', $registration->cnic);
                    }
                    if ($registration->mobile_primary) {
                        $query->orWhere('mobile_primary', $registration->mobile_primary);
                    }
                    if ($registration->username) {
                        $query->orWhere('username', $registration->username);
                    }
                })
                ->first();
        }

        // Without a physical house identity no new row may be created, otherwise
        // the same house would appear more than once in Houses.
        if (! $house && ! $this->hasPhysicalKey($registration->house_no, $registration->city_id, $registration->sector_id)) {
            return null;
        }

        $unit = null;
        if ($registration->unit_id) {
            $unit = HouseUnit::withTrashed()->find($registration->unit_id);
        }

        if (! $unit && $registration->house_no && $registration->city_id && $registration->sector_id) {
            // Never invent master data: a unit must already exist in House
            // Management. If it is missing the resident is still provisioned,
            // but without a physical unit until the office allocates one.
            $unit = HouseUnit::withTrashed()
                ->whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower(trim((string) $registration->house_no))])
                ->where('city_id', $registration->city_id)
                ->where('sector_id', $registration->sector_id)
                ->first();
        }

        // Never persist a stale current_unit_id from legacy rows.
        if (! $this->unitMatchesPhysicalKey($unit, $registration->house_no, $registration->city_id, $registration->sector_id)) {
            $unit = null;
        }

        $currentUnitId = $unit->id ?? null;
        if (! $currentUnitId && $house->current_unit_id) {
            $existingUnit = HouseUnit::withTrashed()->find($house->current_unit_id);
            if ($this->unitMatchesPhysicalKey($existingUnit, $registration->house_no, $registration->city_id, $registration->sector_id)) {
                $currentUnitId = $existingUnit->id;
            }
        }

        $isNew = ! $house;
        if (! $house) {
            $house = new House();
        }

        // A previously released physical house may be revived for the newly
        // approved resident instead of creating a second row.
        $house->deleted_at = null;

        $house->fill([
            'registration_no' => $registration->registration_no ?: $house->registration_no,
            'username' => $registration->username ?: $house->username,
            'name' => $registration->name,
            'phone' => $registration->mobile_primary ?: $registration->phone,
            'cnic' => $registration->cnic,
            'mobile_primary' => $registration->mobile_primary ?: $registration->phone,
            'mobile_secondary' => $registration->mobile_secondary,
            'p_no' => $registration->p_no,
            'rank' => $registration->rank,
            'unit_name' => $registration->unit_name,
            'house_no' => $registration->house_no ?: $house->house_no,
            'city_id' => $registration->city_id ?: $house->city_id,
            'sector_id' => $registration->sector_id ?: $house->sector_id,
            'office_id' => $registration->office_id ?: ($unit->office_id ?? $house->office_id),
            'current_unit_id' => $currentUnitId,
            'address' => $registration->address ?: $house->address,
            'status' => 1,
            'approval_state' => 'approved',
            'created_via' => $isNew ? 'app' : ($house->created_via ?: 'app'),
            'password_updated_at' => $registration->password ? now() : ($house->password_updated_at ?: now()),
        ]);

        // Rejecting a resident leaves their credentials on the old house row.
        // Re-approving into a different physical house would otherwise hit the
        // unique username / registration_no indexes on `houses` and throw a 500.
        $this->releaseConflictingCredentials($registration, $house);

        $house->save();

        if ($unit) {
            $unit->is_occupied = true;
            if (! $unit->office_id && $registration->office_id) {
                $unit->office_id = $registration->office_id;
            }
            $unit->save();
        }

        if ($registration->password) {
            $this->writePassword($house->id, (string) $registration->password);
        }

        return $house->fresh();
    }

    /**
     * Release the same applicant's credentials held by other house rows so the
     * unique username / registration_no indexes cannot block re-approval after
     * the resident is moved to another physical house.
     */
    private function releaseConflictingCredentials(RegistrationRequest $registration, House $target): void
    {
        $username = trim((string) ($registration->username ?: $target->username));
        $registrationNo = trim((string) ($registration->registration_no ?: $target->registration_no));

        if ($username === '' && $registrationNo === '') {
            return;
        }

        $conflicts = House::withTrashed()
            ->whereKeyNot($target->getKey())
            ->where(function ($query) use ($username, $registrationNo) {
                if ($username !== '') {
                    $query->orWhere('username', $username);
                }
                if ($registrationNo !== '') {
                    $query->orWhere('registration_no', $registrationNo);
                }
            })
            ->get();

        foreach ($conflicts as $conflict) {
            // Never strip credentials from an active approved resident whose
            // identity does not match the applicant being provisioned.
            if ($conflict->isApproved() && ! $this->isSameApplicant($registration, $conflict)) {
                throw new \RuntimeException(
                    'House ' . ($conflict->house_no ?: '#' . $conflict->id)
                    . ' is already assigned to ' . ($conflict->name ?: 'another active resident')
                    . '. Remove their access first.'
                );
            }

            $conflict->forceFill([
                'username' => null,
                'registration_no' => null,
                'fcm_token' => null,
                'status' => 0,
                'approval_state' => 'rejected',
            ])->save();
        }
    }

    private function isSameApplicant(RegistrationRequest $registration, House $house): bool
    {
        foreach (['username', 'registration_no', 'cnic', 'mobile_primary', 'mobile_secondary'] as $field) {
            $left = strtolower(trim((string) ($registration->{$field} ?? '')));
            $right = strtolower(trim((string) ($house->{$field} ?? '')));

            if ($left !== '' && $left === $right) {
                return true;
            }
        }

        return false;
    }

    private function unitMatchesPhysicalKey(?HouseUnit $unit, ?string $houseNo, $cityId, $sectorId): bool
    {
        if (! $unit || trim((string) $houseNo) === '' || ! $cityId || ! $sectorId) {
            return false;
        }

        return (int) $unit->city_id === (int) $cityId
            && (int) $unit->sector_id === (int) $sectorId
            && strtolower(trim((string) $unit->house_no)) === strtolower(trim((string) $houseNo));
    }

    /**
     * Return the existing physical house identity for a portal user.
     *
     * Never fabricates a new "APP-<id>" house: the admin approval flow already
     * provisions (or reuses) the single row for that physical house.
     */
    public function provision(FrontendUser $portalUser): ?House
    {
        $existing = House::withTrashed()->where('username', $portalUser->username)->first();

        if ($existing) {
            return $existing->trashed() ? null : $this->repair($existing, $portalUser);
        }

        $registration = RegistrationRequest::where('username', $portalUser->username)
            ->where('status', 'approved')
            ->orderByDesc('reviewed_at')
            ->first();

        if ($registration) {
            $house = $this->findByPhysicalHouse(
                $registration->house_no,
                $registration->city_id,
                $registration->sector_id
            );

            if ($house) {
                return $this->repair($house, $portalUser);
            }
        }

        return null;
    }

    /**
     * Find the single row representing a physical house, preferring an active
     * row over a soft-deleted one.
     */
    private function findByPhysicalHouse(?string $houseNo, $cityId, $sectorId): ?House
    {
        if (! $this->hasPhysicalKey($houseNo, $cityId, $sectorId)) {
            return null;
        }

        return House::withTrashed()
            ->whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower(trim((string) $houseNo))])
            ->where('city_id', (int) $cityId)
            ->where('sector_id', (int) $sectorId)
            ->orderByRaw('deleted_at IS NULL DESC')
            ->orderBy('id')
            ->first();
    }

    private function hasPhysicalKey(?string $houseNo, $cityId, $sectorId): bool
    {
        return trim((string) $houseNo) !== '' && ! empty($cityId) && ! empty($sectorId);
    }

    /**
     * Repair a house row that exists but cannot be used to sign in.
     *
     * Legacy imports left some house rows without a real password ("NA" or an
     * empty string). When the same person exists as an approved portal user
     * the portal credentials are adopted so the app account works, while the
     * existing row keeps its id, region scope and complaint history.
     */
    private function repair(House $house, FrontendUser $portalUser): House
    {
        if (self::hasUsablePassword($house->password)) {
            return $house;
        }

        if (! $house->name) {
            $house->name = $portalUser->name ?: $portalUser->username;
        }

        if (! $house->phone) {
            $house->phone = $portalUser->phone;
        }

        if (! $house->address) {
            $house->address = $this->approvedAddress($portalUser);
        }

        if (! $house->house_no) {
            $house->house_no = 'APP-' . $portalUser->id;
        }

        [$cityId, $sectorId] = $this->resolveScope($portalUser);
        if (! $house->city_id && $cityId) {
            $house->city_id = $cityId;
        }
        if (! $house->sector_id && $sectorId) {
            $house->sector_id = $sectorId;
        }

        $house->save();

        // Written raw: the portal hash must not be hashed a second time.
        $this->writePassword($house->id, (string) $portalUser->password);

        return $house->fresh();
    }

    /**
     * The address the resident typed on the sign-up property step.
     *
     * It is stored on the approved registration request, so the app-side
     * house row can carry it and the admin complaint/approval screens (which
     * render the house address) show where the unit really is.
     */
    private function approvedAddress(FrontendUser $portalUser): ?string
    {
        $address = \App\Models\RegistrationRequest::where('username', $portalUser->username)
            ->where('status', 'approved')
            ->whereNotNull('address')
            ->orderByDesc('reviewed_at')
            ->value('address');

        return is_string($address) && trim($address) !== '' ? $address : null;
    }

    /**
     * Store an already hashed password verbatim.
     *
     * The House model hashes every password it is given, so the hash coming
     * from the portal identity has to be written with the query builder.
     */
    private function writePassword(int $houseId, string $hash): void
    {
        if ($hash === '') {
            return;
        }

        DB::table('houses')->where('id', $houseId)->update(['password' => $hash]);
    }

    /**
     * Decide which city and sector the house belongs to.
     *
     * The admin complaint list scopes by the house's city and sector, so the
     * complaint a resident files on the app has to land in the same queue the
     * admin side expects.
     *
     * @return array{0: int|null, 1: int|null}
     */
    private function resolveScope(FrontendUser $portalUser): array
    {
        $cityIds = $this->asIds($portalUser->group_ids);
        $sectorIds = $this->asIds($portalUser->node_ids);
        $cmeIds = $this->asIds($portalUser->cme_ids);

        // 1. A sector the person picked decides both the city and the sector.
        foreach ($sectorIds as $sectorId) {
            $sector = Sector::where('id', $sectorId)->where('status', 1)->first();
            if (! $sector || ! $sector->city_id) {
                continue;
            }
            $city = City::where('id', $sector->city_id)->where('status', 1)->first();
            if ($city) {
                return [$city->id, $sector->id];
            }
        }

        // 2. A city the person picked, with that city's first active sector.
        foreach ($cityIds as $cityId) {
            $city = City::where('id', $cityId)->where('status', 1)->first();
            if (! $city) {
                continue;
            }
            $sector = Sector::where('city_id', $city->id)->where('status', 1)->orderBy('id')->first();
            if ($sector) {
                return [$city->id, $sector->id];
            }
        }

        // 3. A CME the person picked, with its first active city and sector.
        foreach ($cmeIds as $cmeId) {
            $city = City::where('cme_id', $cmeId)->where('status', 1)->orderBy('id')->first();
            if (! $city) {
                continue;
            }
            $sector = Sector::where('city_id', $city->id)->where('status', 1)->orderBy('id')->first();
            if ($sector) {
                return [$city->id, $sector->id];
            }
        }

        // 4. Last resort so an approved account is never left unscoped.
        $city = City::where('status', 1)->orderBy('id')->first();
        $sector = $city
            ? Sector::where('city_id', $city->id)->where('status', 1)->orderBy('id')->first()
            : null;

        return $city && $sector ? [$city->id, $sector->id] : [null, null];
    }

    /**
     * Normalise a json / csv / scalar id list into an array of integers.
     *
     * @return array<int, int>
     */
    private function asIds($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : explode(',', $value);
        }

        if (! is_array($value)) {
            $value = [$value];
        }

        $ids = [];
        foreach ($value as $id) {
            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * A password can only be verified when it is a real hash.
     */
    public static function hasUsablePassword(?string $password): bool
    {
        return is_string($password) && $password !== '' && $password !== 'NA';
    }
}
