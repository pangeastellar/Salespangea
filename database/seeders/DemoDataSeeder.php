<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\BusinessUnit;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\Opportunity;
use App\Models\OpportunityStage;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public const PASSWORD = 'Password123!';

    public function run(): void
    {
        $pfl = BusinessUnit::query()->updateOrCreate(['code' => 'PFL'], ['name' => 'PFL', 'is_active' => true]);
        $pangea = BusinessUnit::query()->updateOrCreate(['code' => 'PANGEA'], ['name' => 'Pangea', 'is_active' => true]);

        $users = [
            'superadmin@salespangea.test' => ['Super Admin', Roles::SUPER_ADMIN, null],
            'director@salespangea.test' => ['Management Director', Roles::MANAGEMENT, null],
            'admin.pfl@salespangea.test' => ['PFL Admin', Roles::ADMIN, $pfl->id],
            'admin.pangea@salespangea.test' => ['Pangea Admin', Roles::ADMIN, $pangea->id],
            'manager.pfl@salespangea.test' => ['PFL Sales Manager', Roles::SALES_MANAGER, $pfl->id],
            'manager.pangea@salespangea.test' => ['Pangea Sales Manager', Roles::SALES_MANAGER, $pangea->id],
            'exec.pfl@salespangea.test' => ['PFL Sales Executive', Roles::SALES_EXECUTIVE, $pfl->id],
            'exec.pangea@salespangea.test' => ['Pangea Sales Executive', Roles::SALES_EXECUTIVE, $pangea->id],
            'finance.manager.pfl@salespangea.test' => ['PFL Finance Manager', Roles::FINANCE_MANAGER, $pfl->id],
            'finance.exec.pfl@salespangea.test' => ['PFL Finance Executive', Roles::FINANCE_EXECUTIVE, $pfl->id],
            'marketing.pfl@salespangea.test' => ['PFL Marketing', Roles::MARKETING, $pfl->id],
        ];

        $created = [];
        foreach ($users as $email => [$name, $role, $unitId]) {
            $user = User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => self::PASSWORD,
                'business_unit_id' => $unitId,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->syncRoles([$role]);
            $created[$email] = $user;
        }

        $created['exec.pfl@salespangea.test']->update(['manager_id' => $created['manager.pfl@salespangea.test']->id]);
        $created['exec.pangea@salespangea.test']->update(['manager_id' => $created['manager.pangea@salespangea.test']->id]);

        $newStage = LeadStage::query()->where('slug', 'new')->firstOrFail();
        $qualification = OpportunityStage::query()->where('slug', 'qualification')->firstOrFail();

        if (! Lead::withoutGlobalScopes()->where('email', 'asha@example.com')->exists()) {
            $lead = Lead::query()->create([
                'business_unit_id' => $pfl->id,
                'owner_id' => $created['exec.pfl@salespangea.test']->id,
                'first_name' => 'Asha',
                'last_name' => 'Premium',
                'company_name' => 'Premium Locations Demo',
                'email' => 'asha@example.com',
                'mobile' => '9845011111',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'country' => 'India',
                'lead_stage_id' => $newStage->id,
                'priority' => 'high',
                'interested_brand' => 'Flagship cafe',
                'expected_investment' => 2500000,
                'created_by' => $created['exec.pfl@salespangea.test']->id,
            ]);

            $account = Account::query()->create([
                'business_unit_id' => $pfl->id,
                'owner_id' => $created['exec.pfl@salespangea.test']->id,
                'name' => 'Premium Locations Demo',
                'company_name' => 'Premium Locations Demo',
                'email' => 'asha@example.com',
                'mobile' => '9845011111',
                'city' => 'Bengaluru',
                'created_by' => $created['manager.pfl@salespangea.test']->id,
            ]);

            Opportunity::query()->create([
                'name' => 'Asha flagship cafe',
                'business_unit_id' => $pfl->id,
                'account_id' => $account->id,
                'lead_id' => $lead->id,
                'owner_id' => $created['exec.pfl@salespangea.test']->id,
                'sales_manager_id' => $created['manager.pfl@salespangea.test']->id,
                'product' => 'Flagship cafe',
                'deal_value' => 2500000,
                'expected_investment' => 2500000,
                'probability' => 40,
                'opportunity_stage_id' => $qualification->id,
                'expected_close_date' => now()->addMonths(2)->toDateString(),
                'created_by' => $created['manager.pfl@salespangea.test']->id,
            ]);
        }

        if (! Lead::withoutGlobalScopes()->where('email', 'zara@example.com')->exists()) {
            Lead::query()->create([
                'business_unit_id' => $pangea->id,
                'owner_id' => $created['exec.pangea@salespangea.test']->id,
                'first_name' => 'Zara',
                'last_name' => 'PangeaSecret',
                'company_name' => 'Stellar Holdings',
                'email' => 'zara@example.com',
                'mobile' => '9845022222',
                'city' => 'Mumbai',
                'lead_stage_id' => $newStage->id,
                'priority' => 'medium',
                'created_by' => $created['exec.pangea@salespangea.test']->id,
            ]);
        }
    }
}
