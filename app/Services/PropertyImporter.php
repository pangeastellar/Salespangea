<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Property;
use App\Models\User;
use App\Support\SimpleSpreadsheet;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class PropertyImporter
{
    /**
     * @return array<string, array{required: bool, hint: string}>
     */
    public static function fields(): array
    {
        return [
            'agent_id' => ['required' => true, 'hint' => 'Existing agent id. The business unit and owner are copied from that agent.'],
            'name' => ['required' => true, 'hint' => 'Property name.'],
            'location' => ['required' => true, 'hint' => 'Location.'],
            'description' => ['required' => false, 'hint' => 'Description.'],
            'type' => ['required' => true, 'hint' => self::keys(Property::TYPES)],
            'landlord_name' => ['required' => false, 'hint' => 'Landlord name.'],
            'floor' => ['required' => true, 'hint' => 'Basement, Ground, or 1st through 30th.'],
            'area_sqft' => ['required' => true, 'hint' => 'Total area, as a number.'],
            'area_unit' => ['required' => false, 'hint' => self::keys(Property::AREA_UNITS)],
            'rent_asking' => ['required' => true, 'hint' => 'Asking rent, as a number.'],
            'security_deposit' => ['required' => false, 'hint' => 'Months from 1 to 12.'],
            'fitment_period' => ['required' => false, 'hint' => 'Months from 1 to 12.'],
            'negotiable' => ['required' => false, 'hint' => 'yes or no. Blank means no.'],
            'fire_exit' => ['required' => false, 'hint' => 'yes or no. Blank means no.'],
            'ownership_clear' => ['required' => false, 'hint' => 'yes or no. Blank means no.'],
            'status' => ['required' => true, 'hint' => self::keys(Property::STATUSES)],
            'available_from' => ['required' => false, 'hint' => 'Date, such as 2026-12-01.'],
            'parking_spaces' => ['required' => false, 'hint' => self::keys(Property::YES_NO)],
            'washrooms' => ['required' => false, 'hint' => 'Whole number.'],
            'ceiling_height' => ['required' => false, 'hint' => 'Ceiling height.'],
            'liquor_license' => ['required' => false, 'hint' => self::keys(Property::YES_NO)],
            'google_map_location' => ['required' => false, 'hint' => 'A map URL.'],
            'property_age' => ['required' => false, 'hint' => self::keys(Property::ages())],
            'capex' => ['required' => false, 'hint' => self::keys(Property::YES_NO).'. yes also needs capex_details.'],
            'capex_details' => ['required' => false, 'hint' => 'Required when capex is yes.'],
            'property_stage' => ['required' => false, 'hint' => self::keys(Property::STAGES)],
            'property_front' => ['required' => false, 'hint' => 'Property front/fasad.'],
        ];
    }

    /**
     * @return list<list<string>>
     */
    public static function sampleRows(): array
    {
        $example = [
            'agent_id' => '1',
            'name' => 'Sample Shop',
            'location' => 'CG Road, Ahmedabad',
            'description' => 'Near the metro',
            'type' => 'shop_showroom',
            'landlord_name' => 'Rakesh Patel',
            'floor' => 'Ground',
            'area_sqft' => '1200',
            'area_unit' => 'sq_ft',
            'rent_asking' => '85000',
            'security_deposit' => '3',
            'fitment_period' => '2',
            'negotiable' => 'yes',
            'fire_exit' => 'yes',
            'ownership_clear' => 'yes',
            'status' => 'available',
            'available_from' => '2026-12-01',
            'parking_spaces' => 'yes',
            'washrooms' => '2',
            'ceiling_height' => '12 ft',
            'liquor_license' => 'no',
            'google_map_location' => 'https://maps.google.com/?q=CG+Road',
            'property_age' => '1_3',
            'capex' => 'yes',
            'capex_details' => 'New flooring and lighting',
            'property_stage' => 'semi_furnished',
            'property_front' => '30 ft',
        ];

        $columns = array_keys(self::fields());

        return [$columns, array_map(fn (string $column): string => $example[$column], $columns)];
    }

    /**
     * @return array{created: int, skipped: list<array{row: int, reason: string}>}
     */
    public function import(User $actor, string $path, string $extension): array
    {
        if (! $actor->can('create', Property::class)) {
            throw new RuntimeException('You cannot import properties.');
        }

        $rows = SimpleSpreadsheet::read($path, $extension);
        if ($rows === []) {
            throw new RuntimeException('The file is empty.');
        }

        $header = array_map(fn (string $column): string => $this->header($column), array_shift($rows));
        $missing = array_values(array_filter(
            array_keys(array_filter(self::fields(), fn (array $field): bool => $field['required'])),
            fn (string $column): bool => ! in_array($column, $header, true),
        ));
        if ($missing !== []) {
            throw new RuntimeException('The first row is missing '.implode(', ', $missing).'. Download the sample and keep those column names.');
        }

        $result = ['created' => 0, 'skipped' => []];
        foreach ($rows as $offset => $cells) {
            $number = $offset + 2;
            $values = $this->combine($header, $cells);
            if ($this->blankRow($values)) {
                continue;
            }

            $reason = $this->importRow($values);
            if ($reason === null) {
                $result['created']++;
            } else {
                $result['skipped'][] = ['row' => $number, 'reason' => $reason];
            }
        }

        return $result;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function importRow(array $values): ?string
    {
        $capex = $this->choice($values['capex'] ?? '', Property::YES_NO);
        $payload = [
            'agent_id' => trim($values['agent_id'] ?? ''),
            'name' => trim($values['name'] ?? ''),
            'location' => trim($values['location'] ?? ''),
            'description' => $this->blank($values['description'] ?? ''),
            'type' => $this->choice($values['type'] ?? '', Property::TYPES),
            'landlord_name' => $this->blank($values['landlord_name'] ?? ''),
            'floor' => $this->floor($values['floor'] ?? ''),
            'area_sqft' => $this->number($values['area_sqft'] ?? ''),
            'area_unit' => $this->choice($values['area_unit'] ?? '', Property::AREA_UNITS),
            'rent_asking' => $this->number($values['rent_asking'] ?? ''),
            'security_deposit' => $this->choice($values['security_deposit'] ?? '', Property::months()),
            'fitment_period' => $this->choice($values['fitment_period'] ?? '', Property::months()),
            'negotiable' => $this->boolean($values['negotiable'] ?? ''),
            'fire_exit' => $this->boolean($values['fire_exit'] ?? ''),
            'ownership_clear' => $this->boolean($values['ownership_clear'] ?? ''),
            'status' => $this->choice($values['status'] ?? '', Property::STATUSES),
            'available_from' => $this->date($values['available_from'] ?? ''),
            'parking_spaces' => $this->choice($values['parking_spaces'] ?? '', Property::YES_NO),
            'washrooms' => $this->blank($this->number($values['washrooms'] ?? '')),
            'ceiling_height' => $this->blank($values['ceiling_height'] ?? ''),
            'liquor_license' => $this->choice($values['liquor_license'] ?? '', Property::YES_NO),
            'google_map_location' => $this->blank($values['google_map_location'] ?? ''),
            'property_age' => $this->choice($values['property_age'] ?? '', Property::ages()),
            'capex' => $capex,
            'capex_details' => $capex === 'yes' ? $this->blank($values['capex_details'] ?? '') : null,
            'property_stage' => $this->choice($values['property_stage'] ?? '', Property::STAGES),
            'property_front' => $this->blank($values['property_front'] ?? ''),
        ];

        $validator = Validator::make($payload, [
            'agent_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'type' => ['required', Rule::in(array_keys(Property::TYPES))],
            'landlord_name' => 'nullable|string|max:255',
            'floor' => ['required', Rule::in(Property::floors())],
            'area_sqft' => 'required|numeric|min:0',
            'area_unit' => ['nullable', Rule::in(array_keys(Property::AREA_UNITS))],
            'rent_asking' => 'required|numeric|min:0',
            'security_deposit' => ['nullable', Rule::in(array_keys(Property::months()))],
            'fitment_period' => ['nullable', Rule::in(array_keys(Property::months()))],
            'negotiable' => 'boolean',
            'fire_exit' => 'boolean',
            'ownership_clear' => 'boolean',
            'status' => ['required', Rule::in(array_keys(Property::STATUSES))],
            'available_from' => 'nullable|date',
            'parking_spaces' => ['nullable', Rule::in(array_keys(Property::YES_NO))],
            'washrooms' => 'nullable|integer|min:0|max:1000',
            'ceiling_height' => 'nullable|string|max:100',
            'liquor_license' => ['nullable', Rule::in(array_keys(Property::YES_NO))],
            'google_map_location' => 'nullable|url|max:2000',
            'property_age' => ['nullable', Rule::in(array_keys(Property::ages()))],
            'capex' => ['nullable', Rule::in(array_keys(Property::YES_NO))],
            'capex_details' => 'required_if:capex,yes|nullable|string|max:5000',
            'property_stage' => ['nullable', Rule::in(array_keys(Property::STAGES))],
            'property_front' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        $agent = Agent::query()->find($payload['agent_id']);
        if (! $agent) {
            return 'agent_id was not found, or you cannot use that agent.';
        }

        try {
            Property::query()->create([
                ...$payload,
                'agent_id' => $agent->id,
                'business_unit_id' => $agent->business_unit_id,
                'owner_id' => $agent->owner_id,
            ]);
        } catch (Throwable) {
            return 'This row could not be saved.';
        }

        return null;
    }

    /**
     * @param  list<string>  $header
     * @param  list<string>  $cells
     * @return array<string, string>
     */
    private function combine(array $header, array $cells): array
    {
        $values = [];
        foreach ($header as $index => $column) {
            if ($column === '') {
                continue;
            }
            $values[$column] = trim((string) ($cells[$index] ?? ''));
        }

        return $values;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function blankRow(array $values): bool
    {
        return implode('', $values) === '';
    }

    private function header(string $column): string
    {
        $column = preg_replace('/^\xEF\xBB\xBF/', '', $column) ?? $column;
        $column = strtolower(trim($column));

        return str_replace([' ', '-'], '_', $column);
    }

    /**
     * @param  array<string, string>  $choices
     */
    private function choice(string $value, array $choices): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (array_key_exists($value, $choices)) {
            return $value;
        }

        $lower = strtolower($value);
        foreach ($choices as $key => $label) {
            if (strtolower((string) $key) === $lower || strtolower($label) === $lower) {
                return (string) $key;
            }
        }

        return $value;
    }

    private function floor(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        foreach (Property::floors() as $floor) {
            if (strcasecmp($floor, $value) === 0) {
                return $floor;
            }
        }

        return $value;
    }

    private function boolean(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'y'], true);
    }

    private function number(string $value): ?string
    {
        $value = str_replace([',', ' '], '', trim($value));

        return $value === '' ? null : $value;
    }

    private function date(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $serial = (int) floor((float) $value);
            if ($serial > 0) {
                return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')->addDays($serial)->toDateString();
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return $value;
        }
    }

    private function blank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, string>  $choices
     */
    private static function keys(array $choices): string
    {
        return implode(', ', array_keys($choices));
    }
}
