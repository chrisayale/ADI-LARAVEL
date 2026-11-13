<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Sacco;
use App\Models\Zone;
use App\Models\User;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use Carbon\Carbon;

class CollectorTestLoansSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Starting Collector Test Loans Seeder for collector@sacco.com...');

        // ============================================
        // 1. FIND THE COLLECTOR
        // ============================================
        $collector = User::where('email', 'collector@sacco.com')->first();

        if (!$collector) {
            $this->command->error('Collector with email collector@sacco.com not found!');
            return;
        }

        $this->command->info("Found collector: {$collector->name} (ID: {$collector->id})");

        $saccoId = $collector->sacco_id;
        $sacco = Sacco::find($saccoId);

        if (!$sacco) {
            $this->command->error('SACCO not found for collector!');
            return;
        }

        $this->command->info("SACCO: {$sacco->name} (ID: {$saccoId})");

        // ============================================
        // 2. GET/ASSIGN ZONES TO COLLECTOR
        // ============================================
        $collectorZoneIds = $collector->zones()->pluck('zones.id')->toArray();

        if (empty($collectorZoneIds)) {
            $this->command->warn('Collector has no zones assigned. Assigning 2 active zones...');

            // Get 2 active zones from SACCO (excluding test/debug zones)
            $activeZones = Zone::where('sacco_id', $saccoId)
                ->where('is_active', true)
                ->whereNotIn('code', ['TZ001', 'DZ001', 'TC001', 'TZA', 'AAS', 'ZON', 'ZON1', 'NOU', 'ZON2', 'ZN1', 'MANUAL001', 'ZAK'])
                ->take(2)
                ->get();

            if ($activeZones->count() < 2) {
                $this->command->error('Not enough active zones available!');
                return;
            }

            foreach ($activeZones as $zone) {
                $collector->zones()->syncWithoutDetaching([$zone->id]);
            }

            $collectorZoneIds = $collector->zones()->pluck('zones.id')->toArray();
            $this->command->info("Assigned zones: " . $activeZones->pluck('name')->join(', '));
        } else {
            $this->command->info("Collector already has zones: " . $collector->zones()->pluck('name')->join(', '));
        }

        // ============================================
        // 3. GET MEMBERS IN COLLECTOR'S ZONES (or create new ones)
        // ============================================
        // We need 8 members. First check existing active members in collector's zones.
        $existingMembers = User::where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            })
            ->whereIn('zone_id', $collectorZoneIds)
            ->get();

        $this->command->info("Existing members in collector's zones: {$existingMembers->count()}");

        // We'll create 8 test members specifically for this seeder
        // Using a specific prefix to identify them
        $memberPrefix = 'CTL-'; // Collector Test Loans

        // ============================================
        // 4. CREATE 8 TEST MEMBERS
        // ============================================
        $this->command->info('Creating/verifying 8 test members...');

        $memberData = [
            // 2 members with 0% repaid (fresh loans)
            ['name' => 'Jean-Baptiste Kibali', 'zone_idx' => 0, 'phone_suffix' => '1001', 'progress' => 0, 'description' => '0% remboursé (prêt frais)'],
            ['name' => 'Marie-Claire Mukendi', 'zone_idx' => 0, 'phone_suffix' => '1002', 'progress' => 0, 'description' => '0% remboursé (prêt frais)'],

            // 3 members with 35-60% repaid
            ['name' => 'Pierre-Antoine Lumbu', 'zone_idx' => 0, 'phone_suffix' => '1003', 'progress' => 40, 'description' => '40% remboursé (2 paiements)'],
            ['name' => 'Sophie Ngoma', 'zone_idx' => 1, 'phone_suffix' => '1004', 'progress' => 50, 'description' => '50% remboursé (3 paiements)'],
            ['name' => 'Antoine Tshibangu', 'zone_idx' => 1, 'phone_suffix' => '1005', 'progress' => 55, 'description' => '55% remboursé (2 paiements)'],

            // 2 members with 85-90% repaid
            ['name' => 'Grace Kabongo', 'zone_idx' => 0, 'phone_suffix' => '1006', 'progress' => 87, 'description' => '87% remboursé (presque soldé)'],
            ['name' => 'Michel Mwamba', 'zone_idx' => 1, 'phone_suffix' => '1007', 'progress' => 90, 'description' => '90% remboursé (presque soldé)'],

            // 1 member in arrears (overdue)
            ['name' => 'Julie Mutombo', 'zone_idx' => 0, 'phone_suffix' => '1008', 'progress' => 30, 'description' => '30% remboursé (EN RETARD)'],
        ];

        $memberRole = \Spatie\Permission\Models\Role::where('name', 'member')->first();
        $createdMembers = [];
        $zoneObjects = Zone::whereIn('id', $collectorZoneIds)->get();

        foreach ($memberData as $index => $data) {
            $zone = $zoneObjects[$data['zone_idx']] ?? $zoneObjects->first();

            // Generate unique identifiers
            $membershipNumber = $memberPrefix . date('Y') . '-' . str_pad($index + 1, 5, '0', STR_PAD_LEFT);
            $emailSlug = Str::slug($data['name']);
            $email = $emailSlug . '@adi-digital.cd';
            $phoneNumber = '+2439' . $data['phone_suffix'] . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
            $nationalId = 'CTL-' . str_pad($index + 1, 6, '0', STR_PAD_LEFT);

            // Check if member already exists (idempotent)
            $member = User::where('email', $email)->first();

            if (!$member) {
                $member = User::create([
                    'name' => $data['name'],
                    'email' => $email,
                    'password' => Hash::make('password'),
                    'phone_number' => $phoneNumber,
                    'address' => 'Kinshasa, DRC',
                    'national_id' => $nationalId,
                    'status' => 'active',
                    'next_of_kin_name' => 'Contact Urgence',
                    'next_of_kin_phone' => '+243900000000',
                    'next_of_kin_relationship' => 'Parent',
                    'sacco_id' => $saccoId,
                    'membership_number' => $membershipNumber,
                    'membership_date' => now(),
                    'zone_id' => $zone->id,
                    'email_verified_at' => now(),
                ]);

                if ($memberRole) {
                    $member->assignRole('member');
                }

                $this->command->info("Member created: {$member->name} (Zone: {$zone->name}, Membership: {$membershipNumber})");
            } else {
                // Update zone if needed
                if ($member->zone_id != $zone->id) {
                    $member->update(['zone_id' => $zone->id]);
                }
                $this->command->info("Member already exists: {$member->name} (Zone: {$zone->name}, Membership: {$member->membership_number})");
            }

            $createdMembers[] = [
                'member' => $member,
                'zone' => $zone,
                'progress_target' => $data['progress'],
                'description' => $data['description'],
            ];
        }

        // ============================================
        // 5. CREATE LOANS WITH VARIED REPAYMENT PROGRESS
        // ============================================
        $this->command->info('');
        $this->command->info('Creating loans with repayment schedules...');

        $loanConfigs = [
            // 0% repaid - fresh loans
            ['amount' => 150000, 'duration' => 30, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 0, 'paid_count' => 0, 'overdue' => false],
            ['amount' => 200000, 'duration' => 45, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 0, 'paid_count' => 0, 'overdue' => false],

            // 35-60% repaid
            ['amount' => 180000, 'duration' => 30, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 40, 'paid_count' => 12, 'overdue' => false],
            ['amount' => 120000, 'duration' => 30, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 50, 'paid_count' => 15, 'overdue' => false],
            ['amount' => 160000, 'duration' => 45, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 55, 'paid_count' => 25, 'overdue' => false],

            // 85-90% repaid
            ['amount' => 100000, 'duration' => 30, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 87, 'paid_count' => 26, 'overdue' => false],
            ['amount' => 250000, 'duration' => 60, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 90, 'paid_count' => 54, 'overdue' => false],

            // 1 member in arrears (overdue)
            ['amount' => 150000, 'duration' => 30, 'rate' => 10, 'frequency' => 'daily', 'amortization' => 'pato_ndogo', 'progress' => 30, 'paid_count' => 9, 'overdue' => true, 'overdue_count' => 3],
        ];

        $summary = [];

        foreach ($createdMembers as $index => $memberDataItem) {
            $member = $memberDataItem['member'];
            $zone = $memberDataItem['zone'];
            $config = $loanConfigs[$index];

            // Check if loan already exists for this member (idempotent)
            $existingLoan = LoanApplication::where('user_id', $member->id)
                ->where('status', 'disbursed')
                ->where('amortization_method', 'pato_ndogo')
                ->first();

            if ($existingLoan) {
                $loan = $existingLoan;
                $this->command->info("Loan already exists for {$member->name}: {$loan->application_number}");
            } else {
                // Create loan application
                $loan = LoanApplication::create([
                    'user_id' => $member->id,
                    'treasurer_id' => $collector->id,
                    'sacco_id' => $saccoId,
                    'amount_applied' => $config['amount'],
                    'amount_approved' => $config['amount'],
                    'interest_rate' => $config['rate'],
                    'duration_months' => null,
                    'duration_value' => $config['duration'],
                    'repayment_frequency' => $config['frequency'],
                    'amortization_method' => $config['amortization'],
                    'monthly_repayment' => 0,
                    'total_repayable' => 0,
                    'purpose' => 'Test Pato Ndogo loan for collector testing',
                    'has_collateral' => false,
                    'status' => 'disbursed',
                    'verified_by' => $collector->id,
                    'verified_at' => now()->subDays(10),
                    'approved_by' => $collector->id,
                    'approved_at' => now()->subDays(5),
                    'disbursed_by' => $collector->id,
                    'disbursed_at' => now()->subDays(5),
                    'first_payment_date' => now()->subDays(5)->addDay(),
                    'maturity_date' => now()->subDays(5)->addDays($config['duration']),
                    'apply_late_penalty' => true,
                    'late_penalty_amount' => 1500,
                    // Pato Ndogo specific fields
                    'adjusted_daily_amount' => ceil($config['amount'] * 1.1 / $config['duration'] / 100) * 100, // Rounded up to nearest 100
                ]);

                $this->command->info("Loan created for {$member->name}: {$loan->application_number} (Amount: " . number_format($config['amount']) . " CDF, {$config['duration']} days)");
            }

            // Update loan dates to ensure proper repayment schedule timing
            $loan->update([
                'disbursed_at' => now()->subDays(5),
                'first_payment_date' => now()->subDays(4),
                'maturity_date' => now()->subDays(5)->addDays($config['duration']),
            ]);

            // Now create/update repayment schedule with specific progress
            $this->createTestRepaymentSchedule($loan, $config);

            // Calculate remaining balance for summary
            $totalDue = $loan->repayments->sum('effective_amount_due');
            $totalPaid = $loan->repayments->sum('total_paid');
            $remainingBalance = max(0, $totalDue - $totalPaid);
            $paidPercentage = $totalDue > 0 ? round(($totalPaid / $totalDue) * 100, 1) : 0;
            // Check for actual overdue status (status = 'overdue'), not just past due dates
            $hasOverdue = $loan->repayments->where('status', 'overdue')->isNotEmpty();

            $summary[] = [
                'name' => $member->name,
                'membership_number' => $member->membership_number,
                'zone' => $zone->name,
                'loan_number' => $loan->application_number,
                'loan_amount' => $config['amount'],
                'duration' => $config['duration'],
                'paid_percentage' => $paidPercentage,
                'remaining_balance' => $remainingBalance,
                'has_overdue' => $hasOverdue,
                'description' => $memberDataItem['description'],
            ];
        }

        // ============================================
        // 6. DISPLAY SUMMARY
        // ============================================
        $this->command->info('');
        $this->command->info('=== SUMMARY: Test Loans Created for Collector ===');
        $this->command->info("Collector: {$collector->name} ({$collector->email})");
        $this->command->info("SACCO: {$sacco->name}");
        $this->command->info('');

        foreach ($summary as $item) {
            $overdueMarker = $item['has_overdue'] ? ' ⚠️ RETARD' : '';
            $this->command->info("• {$item['name']} ({$item['membership_number']}) - Zone: {$item['zone']}");
            $this->command->info("  Prêt: {$item['loan_number']} | Montant: " . number_format($item['loan_amount']) . " CDF | Durée: {$item['duration']} jours");
            $this->command->info("  Progression: {$item['paid_percentage']}% | Reste à encaisser: " . number_format($item['remaining_balance']) . " CDF {$overdueMarker}");
            $this->command->info("  ({$item['description']})");
            $this->command->info('');
        }

        $totalRemaining = array_sum(array_column($summary, 'remaining_balance'));
        $totalOverdue = count(array_filter($summary, fn($s) => $s['has_overdue']));

        $this->command->info('=== TOTAUX ===');
        $this->command->info("Total restant à encaisser: " . number_format($totalRemaining) . " CDF");
        $this->command->info("Membres en retard: {$totalOverdue} / " . count($summary));
    }

    /**
     * Create a custom repayment schedule for testing with specific progress
     */
    private function createTestRepaymentSchedule(LoanApplication $loan, array $config)
    {
        // Delete existing repayments
        $loan->repayments()->delete();

        $principal = (float) $loan->amount_approved;
        $duration = (int) $config['duration'];
        $rate = (float) $config['rate'];
        $frequency = $config['frequency'];
        $amortization = $config['amortization'];
        $targetProgress = $config['progress'];
        $paidCount = $config['paid_count'];
        $isOverdue = $config['overdue'] ?? false;
        $overdueCount = $config['overdue_count'] ?? 0;

        // Calculate theoretical values for Pato Ndogo
        $theoreticalRate = (($duration / 30) * 10) / 100;
        $theoreticalTotalInterest = $principal * $theoreticalRate;
        $theoreticalTotalRepayable = $principal + $theoreticalTotalInterest;
        $theoreticalDailyPayment = $theoreticalTotalRepayable / $duration;
        $theoreticalDailyPrincipal = $principal / $duration;
        $theoreticalDailyInterest = $theoreticalTotalInterest / $duration;

        // Adjusted daily amount (from loan)
        $adjustedDailyAmount = $loan->adjusted_daily_amount ?? ceil($theoreticalDailyPayment / 100) * 100;

        // Disbursement date
        $disbursedAt = Carbon::parse($loan->disbursed_at ?? now()->subDays(5));
        $dueDate = $disbursedAt->copy()->addDay();

        for ($i = 1; $i <= $duration; $i++) {
            // Calculate exact theoretical values
            $principalDue = round($theoreticalDailyPrincipal, 6);
            $interestDue = round($theoreticalDailyInterest, 6);
            $amountDue = round($theoreticalDailyPrincipal + $theoreticalDailyInterest, 2);

            // Determine status and payment
            $status = 'pending';
            $amountPaid = 0;
            $penalty = 0;
            $paidDate = null;

            if ($i <= $paidCount) {
                // This installment is PAID
                $status = 'paid';
                $amountPaid = $adjustedDailyAmount; // Pay the adjusted amount
                $penalty = 0;
                $paidDate = $dueDate->copy()->addDays(rand(0, 2));
            } elseif ($isOverdue && $i > $paidCount && $i <= $paidCount + $overdueCount) {
                // This installment is OVERDUE
                $status = 'overdue';
                $amountPaid = 0;
                $penalty = $loan->late_penalty_amount ?? 1500;
                // Set due date in the past
                $dueDate = Carbon::now()->subDays(($overdueCount - ($i - $paidCount) + 1) * 5);
            } else {
                // Future installments
                $status = 'pending';
                $amountPaid = 0;
                $penalty = 0;
            }

            $totalPaid = $amountPaid + $penalty;

            // Create repayment
            $loan->repayments()->create([
                'repayment_number' => 'RPT-' . $loan->id . '-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'sacco_id' => $loan->sacco_id,
                'installment_number' => $i,
                'amount_due' => $amountDue,
                'principal_due' => $principalDue,
                'interest_due' => $interestDue,
                'adjusted_amount' => $adjustedDailyAmount,
                'difference_amount' => round($adjustedDailyAmount - $amountDue, 2),
                'difference_type' => ($adjustedDailyAmount - $amountDue) > 0 ? 'surplus' : 'none',
                'amount_paid' => round($amountPaid, 2),
                'penalty_amount' => $penalty,
                'total_paid' => round($totalPaid, 2),
                'due_date' => $dueDate->copy(),
                'paid_date' => $paidDate,
                'status' => $status,
                'recorded_by' => $loan->disbursed_by ?? $loan->treasurer_id,
            ]);

            // Next due date
            if (!($isOverdue && $i > $paidCount && $i <= $paidCount + $overdueCount)) {
                $dueDate = $dueDate->copy()->addDay();
            }
        }
    }
}