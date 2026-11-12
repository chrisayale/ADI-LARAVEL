<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Sacco;
use App\Models\Zone;
use App\Models\User;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use Carbon\Carbon;

class CollectorTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Starting Collector Test Data Seeder...');

        // Get the first SACCO
        $sacco = Sacco::first();

        if (!$sacco) {
            $this->command->error('No SACCO found. Please run DemoSaccoSeeder first.');
            return;
        }

        $this->command->info("Using SACCO: {$sacco->name} (ID: {$sacco->id})");

        // ============================================
        // 1. CREATE ZONES
        // ============================================
        $this->command->info('Creating zones...');

        $zones = [];
        $zoneData = [
            ['name' => 'Zone Nord', 'code' => 'ZON-N', 'description' => 'Zone Nord de la ville'],
            ['name' => 'Zone Sud', 'code' => 'ZON-S', 'description' => 'Zone Sud de la ville'],
            ['name' => 'Zone Centre', 'code' => 'ZON-C', 'description' => 'Zone Centre de la ville'],
        ];

        foreach ($zoneData as $data) {
            $zone = Zone::firstOrCreate(
                ['code' => $data['code'], 'sacco_id' => $sacco->id],
                array_merge($data, ['sacco_id' => $sacco->id, 'is_active' => true])
            );
            $zones[] = $zone;
            $this->command->info("Zone created: {$zone->name} ({$zone->code}) - ID: {$zone->id}");
        }

        // ============================================
        // 2. CREATE TEST COLLECTOR
        // ============================================
        $this->command->info('Creating test collector...');

        $collector = User::firstOrCreate(
            ['email' => 'paul.collector@example.com'],
            [
                'name' => 'Paul Collector',
                'password' => Hash::make('password'),
                'phone_number' => '+243900000001',
                'address' => 'Kinshasa, DRC',
                'national_id' => 'COL-001-TEST',
                'status' => 'active',
                'next_of_kin_name' => 'Marie Collector',
                'next_of_kin_phone' => '+243900000002',
                'next_of_kin_relationship' => 'Spouse',
                'sacco_id' => $sacco->id,
                'employee_id' => 'EMP-COL-001',
                'employment_date' => now(),
                'position' => 'Agent de collecte',
            ]
        );

        // Assign collector role
        $collectorRole = \Spatie\Permission\Models\Role::where('name', 'collector')->first();
        if ($collectorRole) {
            $collector->assignRole('collector');
        }

        // Assign zones to collector: Zone Nord and Zone Centre
        $collectorZones = Zone::where('sacco_id', $sacco->id)
            ->whereIn('code', ['ZON-N', 'ZON-C'])
            ->get();

        foreach ($collectorZones as $zone) {
            $collector->zones()->syncWithoutDetaching([$zone->id]);
        }

        $this->command->info("Collector created: {$collector->name} (Email: {$collector->email})");
        $this->command->info("Assigned zones: " . $collectorZones->pluck('name')->join(', '));

        // ============================================
        // 3. CREATE 10 MEMBERS ACROSS ZONES
        // ============================================
        $this->command->info('Creating 10 members...');

        $members = [];
        $memberData = [
            ['name' => 'Jean Mbemba', 'zone_code' => 'ZON-N', 'phone' => '+243910000001', 'national_id' => 'MEM-001'],
            ['name' => 'Marie Kabasele', 'zone_code' => 'ZON-N', 'phone' => '+243910000002', 'national_id' => 'MEM-002'],
            ['name' => 'Pierre Ilunga', 'zone_code' => 'ZON-N', 'phone' => '+243910000003', 'national_id' => 'MEM-003'],
            ['name' => 'Sophie Mutombo', 'zone_code' => 'ZON-C', 'phone' => '+243910000004', 'national_id' => 'MEM-004'],
            ['name' => 'Antoine Tshisekedi', 'zone_code' => 'ZON-C', 'phone' => '+243910000005', 'national_id' => 'MEM-005'],
            ['name' => 'Grace Lumumba', 'zone_code' => 'ZON-C', 'phone' => '+243910000006', 'national_id' => 'MEM-006'],
            ['name' => 'Michel Katumbi', 'zone_code' => 'ZON-C', 'phone' => '+243910000007', 'national_id' => 'MEM-007'],
            ['name' => 'Julie Bemba', 'zone_code' => 'ZON-S', 'phone' => '+243910000008', 'national_id' => 'MEM-008'],
            ['name' => 'David Muyaya', 'zone_code' => 'ZON-S', 'phone' => '+243910000009', 'national_id' => 'MEM-009'],
            ['name' => 'Aline Mukendi', 'zone_code' => 'ZON-S', 'phone' => '+243910000010', 'national_id' => 'MEM-010'],
        ];

        $memberRole = \Spatie\Permission\Models\Role::where('name', 'member')->first();

        foreach ($memberData as $index => $data) {
            $zone = Zone::where('code', $data['zone_code'])
                ->where('sacco_id', $sacco->id)
                ->first();

            if (!$zone) {
                $this->command->warn("Zone {$data['zone_code']} not found, skipping member {$data['name']}");
                continue;
            }

            $member = User::firstOrCreate(
                ['email' => "member{$index}@example.com"],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'phone_number' => $data['phone'],
                    'address' => 'Kinshasa, DRC',
                    'national_id' => $data['national_id'],
                    'status' => 'active',
                    'next_of_kin_name' => 'Contact Urgence',
                    'next_of_kin_phone' => '+243900000000',
                    'next_of_kin_relationship' => 'Parent',
                    'sacco_id' => $sacco->id,
                    'membership_number' => 'MEM-' . date('Y') . '-' . str_pad($index + 1, 5, '0', STR_PAD_LEFT),
                    'membership_date' => now(),
                    'zone_id' => $zone->id,
                ]
            );

            if ($memberRole) {
                $member->assignRole('member');
            }

            $members[] = $member;
            $this->command->info("Member created: {$member->name} (Zone: {$zone->name}, Membership: {$member->membership_number})");
        }

        // ============================================
        // 4. CREATE ACTIVE LOANS WITH REPAYMENTS
        // ============================================
        $this->command->info('Creating active loans with repayment schedules...');

        // Members with OVERDUE repayments (first 3 members)
        $overdueMemberIndices = [0, 1, 2]; // Jean, Marie, Pierre
        $penaltyAmount = 15000; // 15,000 CDF penalty per period

        foreach ($members as $index => $member) {
            // Create loan application
            $loanAmount = rand(50000, 200000); // 50k - 200k CDF
            $durationMonths = 6;
            $interestRate = 10; // 10% per month

            $loan = LoanApplication::create([
                'user_id' => $member->id,
                'treasurer_id' => $collector->id,
                'sacco_id' => $sacco->id,
                'amount_applied' => $loanAmount,
                'amount_approved' => $loanAmount,
                'interest_rate' => $interestRate,
                'duration_months' => $durationMonths,
                'duration_value' => $durationMonths,
                'repayment_frequency' => 'monthly',
                'amortization_method' => 'french',
                'monthly_repayment' => 0, // Will be calculated
                'total_repayable' => 0, // Will be calculated
                'purpose' => 'Test loan for collector testing',
                'has_collateral' => false,
                'status' => 'disbursed',
                'verified_by' => $collector->id,
                'verified_at' => now()->subDays(10),
                'approved_by' => $collector->id,
                'approved_at' => now()->subDays(5),
                'disbursed_by' => $collector->id,
                'disbursed_at' => now()->subDays(5),
                'first_payment_date' => now()->subDays(5)->addMonth(),
                'maturity_date' => now()->subDays(5)->addMonths($durationMonths),
                'apply_late_penalty' => true,
                'late_penalty_amount' => $penaltyAmount,
            ]);

            // Create repayment schedule with manual control over due dates
            $this->createTestRepaymentSchedule($loan, $index, $overdueMemberIndices, $penaltyAmount);

            $this->command->info("Loan created for {$member->name}: {$loan->application_number} (Amount: " . number_format($loanAmount) . " CDF)");
        }

        $this->command->info('Collector Test Data Seeder completed successfully!');
        $this->command->info('');
        $this->command->info('=== TEST CREDENTIALS ===');
        $this->command->info('Collector: paul.collector@example.com / password');
        $this->command->info('Members: member0@example.com ... member9@example.com / password');
        $this->command->info('');
        $this->command->info('=== OVERDUE MEMBERS (with penalties) ===');
        foreach ($overdueMemberIndices as $idx) {
            $this->command->info("- {$members[$idx]->name} (Zone: {$members[$idx]->zone->name})");
        }
    }

    /**
     * Create a custom repayment schedule for testing
     * - First 3 members: have overdue repayments with penalties
     * - Other 7 members: all repayments current
     */
    private function createTestRepaymentSchedule(LoanApplication $loan, int $memberIndex, array $overdueMemberIndices, int $penaltyAmount)
    {
        $durationMonths = $loan->duration_value ?? $loan->duration_months ?? 6;
        $principal = (float) $loan->amount_approved;
        $annualRate = (float) $loan->interest_rate / 100;
        $monthlyRate = $annualRate / 12;

        // French amortization calculation
        $monthlyPayment = 0;
        if ($monthlyRate > 0) {
            $monthlyPayment = $principal * $monthlyRate * pow(1 + $monthlyRate, $durationMonths) / (pow(1 + $monthlyRate, $durationMonths) - 1);
        } else {
            $monthlyPayment = $principal / $durationMonths;
        }
        $monthlyPayment = round($monthlyPayment, 2);

        // Update loan with calculated values
        $loan->update([
            'monthly_repayment' => $monthlyPayment,
            'total_repayable' => round($monthlyPayment * $durationMonths, 2),
        ]);

        // Delete any existing repayments
        $loan->repayments()->delete();

        $remainingBalance = $principal;
        $isOverdueMember = in_array($memberIndex, $overdueMemberIndices);

        // Start date for repayments
        $baseDate = Carbon::parse($loan->disbursed_at ?? now())->addMonth();

        for ($i = 1; $i <= $durationMonths; $i++) {
            $dueDate = $baseDate->copy()->addMonths($i - 1);

            // Calculate principal and interest portions
            $interestDue = round($remainingBalance * $monthlyRate, 2);
            $principalDue = round($monthlyPayment - $interestDue, 2);
            $remainingBalance -= $principalDue;

            // Determine status and payment info based on whether member is overdue
            $status = 'pending';
            $amountPaid = 0;
            $penalty = 0;

            if ($isOverdueMember && $i <= 2) {
                // First 2 installments are OVERDUE
                // Set due date to past
                $dueDate = Carbon::now()->subMonths(2 - $i + 1); // e.g., 2 months ago, 1 month ago

                // Apply penalty
                $penalty = $penaltyAmount;
                $status = 'overdue';
                $amountPaid = 0;
            } elseif ($isOverdueMember && $i == 3) {
                // 3rd installment: partially paid, overdue
                $dueDate = Carbon::now()->subDays(15);
                $penalty = $penaltyAmount;
                $status = 'partial';
                $amountPaid = round($monthlyPayment * 0.5, 2); // Half paid
            } else {
                // Current members: all future due dates, no penalty
                $penalty = 0;
                $amountPaid = 0;
                $status = 'pending';
            }

            // For paid installments (simulate some payments for current members)
            if (!$isOverdueMember && $i <= 1) {
                // First installment paid
                $amountPaid = $monthlyPayment;
                $status = 'paid';
                $penalty = 0;
            }

            $loan->repayments()->create([
                'repayment_number' => 'RPT-' . $loan->id . '-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'sacco_id' => $loan->sacco_id,
                'installment_number' => $i,
                'amount_due' => $monthlyPayment,
                'principal_due' => $principalDue,
                'interest_due' => $interestDue,
                'amount_paid' => $amountPaid,
                'penalty_amount' => $penalty,
                'total_paid' => $amountPaid + $penalty,
                'due_date' => $dueDate,
                'paid_date' => $amountPaid > 0 ? $dueDate->copy()->addDays(rand(1, 5)) : null,
                'status' => $status,
                'recorded_by' => $loan->disbursed_by ?? $loan->treasurer_id,
            ]);
        }
    }
}