<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'slug', 'sort_order', 'is_active', 'is_converted', 'is_system'])]
class LeadStage extends Model
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function pipeline(): array
    {
        return [
            'new' => [
                'label' => 'New Lead',
                'description' => 'Lead received through website, calls, referrals or marketing.',
            ],
            'attempting-contact' => [
                'label' => 'Attempting Contact',
                'description' => 'Sales team trying to establish communication.',
            ],
            'contacted' => [
                'label' => 'Contacted',
                'description' => 'Initial conversation established.',
            ],
            'qualified' => [
                'label' => 'Qualified',
                'description' => 'Requirements, budget, interest and potential verified.',
            ],
            'nurturing' => [
                'label' => 'Nurturing / Follow-up',
                'description' => 'Potential customer requiring additional follow-ups.',
            ],
            'converted' => [
                'label' => 'Converted',
                'description' => 'Creates the customer account first, then an opportunity linked to that account.',
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function pipelineSlugs(): array
    {
        return array_keys(self::pipeline());
    }

    public static function tabForSlug(?string $slug): string
    {
        return match ($slug) {
            'not-contacted', 'attempted-to-contact', 'attempting-contact' => 'attempting-contact',
            'connected', 'interested', 'contacted' => 'contacted',
            'follow-up-required', 'nurturing' => 'nurturing',
            'qualified' => 'qualified',
            'converted' => 'converted',
            'disqualified' => 'disqualified',
            default => 'new',
        };
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_converted' => 'boolean',
            'is_system' => 'boolean',
        ];
    }
}
