<?php

namespace App\Services;

use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CustomFieldService
{
    public function definitions(string $module): Collection
    {
        return CustomFieldDefinition::query()
            ->where('module', $module)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function valuesFor(Model $model): array
    {
        return CustomFieldValue::query()
            ->where('fieldable_type', $model::class)
            ->where('fieldable_id', $model->getKey())
            ->pluck('value', 'definition_id')
            ->all();
    }

    public function sync(Model $model, string $module, array $input): void
    {
        $errors = [];

        foreach ($this->definitions($module) as $definition) {
            $value = $input[$definition->id] ?? $input[(string) $definition->id] ?? null;
            $value = is_string($value) ? trim($value) : $value;

            if ($definition->is_required && ($value === null || $value === '')) {
                $errors['custom.'.$definition->id] = $definition->name.' is required.';

                continue;
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'definition_id' => $definition->id,
                    'fieldable_type' => $model::class,
                    'fieldable_id' => $model->getKey(),
                ],
                ['value' => $value === '' ? null : $value],
            );
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
