<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Contact;
use App\Models\User;
use App\Support\Normalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountService
{
    public function persist(User $actor, array $data, ?Account $account = null): Account
    {
        return DB::transaction(function () use ($actor, $data, $account) {
            $businessUnitId = (int) ($data['business_unit_id'] ?? 0);
            if (! $actor->canAccessAllUnits()) {
                $businessUnitId = (int) $actor->business_unit_id;
            }

            $ownerId = $actor->seesOnlyOwnedRecords()
                ? $actor->id
                : (int) ($data['owner_id'] ?: ($account->owner_id ?? $actor->id));

            $payload = [
                'business_unit_id' => $businessUnitId,
                'owner_id' => $ownerId,
                'name' => trim((string) $data['name']),
                'account_type_id' => $data['account_type_id'] ?: null,
                'company_name' => $this->nullString($data['company_name'] ?? null),
                'email' => Normalizer::email($data['email'] ?? null),
                'mobile' => Normalizer::phone($data['mobile'] ?? null),
                'alternate_mobile' => Normalizer::phone($data['alternate_mobile'] ?? null),
                'address' => $this->nullString($data['address'] ?? null),
                'city' => $this->nullString($data['city'] ?? null),
                'state' => $this->nullString($data['state'] ?? null),
                'country' => $this->nullString($data['country'] ?? null),
                'industry_id' => $data['industry_id'] ?: null,
                'gst_number' => $this->nullString($data['gst_number'] ?? null),
                'pan_number' => $this->nullString($data['pan_number'] ?? null),
                'website' => $this->nullString($data['website'] ?? null),
                'description' => $this->nullString($data['description'] ?? null),
            ];

            $duplicate = $this->findDuplicate($businessUnitId, $payload['email'], $payload['mobile'], $account?->id);
            if ($duplicate) {
                $field = $payload['email'] && $duplicate->email === $payload['email'] ? 'email' : 'mobile';
                throw ValidationException::withMessages([
                    'account.'.$field => 'An account with this '.$field.' already exists: '.$duplicate->name.'.',
                ]);
            }

            if ($account) {
                $account->update($payload);

                return $account->refresh();
            }

            $payload['created_by'] = $actor->id;

            return Account::query()->create($payload);
        });
    }

    public function duplicateName(int $businessUnitId, string $name, ?int $ignoreId = null): ?Account
    {
        return Account::withoutGlobalScopes()
            ->where('business_unit_id', $businessUnitId)
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($name))])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }

    public function findDuplicate(int $businessUnitId, ?string $email, ?string $mobile, ?int $ignoreId = null, string $errorPrefix = 'account'): ?Account
    {
        $email = Normalizer::email($email);
        $mobile = Normalizer::phone($mobile);

        $byEmail = $this->matchField($businessUnitId, 'email', $email, $ignoreId);
        $byMobile = $this->matchField($businessUnitId, 'mobile', $mobile, $ignoreId);

        if ($byEmail && $byMobile && (int) $byEmail->id !== (int) $byMobile->id) {
            throw ValidationException::withMessages([
                $errorPrefix.'.email' => 'This email belongs to '.$byEmail->name.' and this mobile belongs to '.$byMobile->name.'.',
                $errorPrefix.'.mobile' => 'This email belongs to '.$byEmail->name.' and this mobile belongs to '.$byMobile->name.'.',
            ]);
        }

        return $byEmail ?? $byMobile;
    }

    private function matchField(int $businessUnitId, string $column, ?string $value, ?int $ignoreId = null): ?Account
    {
        if ($value === null) {
            return null;
        }

        return Account::withoutGlobalScopes()
            ->where('business_unit_id', $businessUnitId)
            ->where($column, $value)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }

    public function addContact(User $actor, Account $account, array $data): Contact
    {
        abort_unless($actor->can('create', Contact::class) || $actor->can('contacts.create'), 403);

        $contact = $account->contacts()->create([
            'business_unit_id' => $account->business_unit_id,
            'first_name' => trim((string) $data['first_name']),
            'last_name' => $this->nullString($data['last_name'] ?? null),
            'email' => Normalizer::email($data['email'] ?? null),
            'mobile' => Normalizer::phone($data['mobile'] ?? null),
            'is_primary' => (bool) ($data['is_primary'] ?? false),
        ]);

        if ($contact->is_primary || ! $account->primary_contact_id) {
            $account->contacts()->whereKeyNot($contact->id)->update(['is_primary' => false]);
            $contact->update(['is_primary' => true]);
            $account->update(['primary_contact_id' => $contact->id]);
        }

        return $contact;
    }

    private function nullString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
