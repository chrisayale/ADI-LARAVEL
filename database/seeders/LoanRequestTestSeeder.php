<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Sacco;
use App\Models\User;
use App\Models\LoanApplication;
use App\Models\Zone;
use Carbon\Carbon;

class LoanRequestTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Starting Loan Request Test Data Seeder...');

        // ============================================
        // 1. GET DEFAULT SACCO
        // ============================================
        $sacco = Sacco::first();

        if (!$sacco) {
            $this->command->error('No SACCO found. Please run DemoSaccoSeeder first.');
            return;
        }

        $this->command->info("Using SACCO: {$sacco->name} (ID: {$sacco->id})");

        // ============================================
        // 2. ENSURE MEMBERS EXIST
        // ============================================
        $members = User::role('member')
            ->where('sacco_id', $sacco->id)
            ->where('status', 'active')
            ->get();

        if ($members->isEmpty()) {
            $this->command->info('No members found. Creating test members...');
            $members = $this->createTestMembers($sacco);
        }

        $this->command->info("Found {$members->count()} active members");

        // ============================================
        // 3. CREATE LOAN APPLICATIONS WITH VARIED STATUSES
        // ============================================
        $this->command->info('Creating loan applications...');

        $loanPurposes = [
            'Agriculture' => ['Achat de semences et engrais', 'Achat de matériel agricole', 'Culture de maïs', 'Élevage de poulets'],
            'Commerce' => ['Expansion du petit commerce', 'Achat de stock de marchandises', 'Ouverture d\'une boutique', 'Commerce de détail'],
            'Élevage' => ['Achat de bétail', 'Construction de poulailler', 'Achat de porcs', 'Élevage de chèvres'],
            'Artisanat' => ['Achat d\'outils de menuiserie', 'Équipement de couture', 'Matériel de soudure', 'Outils de maçonnerie'],
            'Services' => ['Achat de moto-taxi', 'Équipement de salon de coiffure', 'Matériel de restauration', 'Services de transport'],
            'Transformation' => ['Achat de machine à moudre', 'Équipement de transformation de manioc', 'Presse à huile', 'Séchage de produits'],
        ];

        $statusDistribution = [
            'pending' => 3,
            'under_verification' => 2,
            'approved' => 2,
            'rejected' => 2,
        ];

        $createdCount = 0;
        $applicationNumber = 1;

        foreach ($statusDistribution as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                // Pick a random member
                $member = $members->random();

                // Pick random purpose and detail
                $category = array_rand($loanPurposes);
                $purpose = $loanPurposes[$category][array_rand($loanPurposes[$category])];

                // Random loan amount between 50,000 and 500,000 CDF
                $amountApplied = rand(50000, 500000);
                // Round to nearest 10,000
                $amountApplied = round($amountApplied / 10000) * 10000;

                // Duration: 6 to 24 months
                $durationMonths = rand(6, 24);

                // Interest rate: 1% to 3% per month (12% to 36% annually)
                $interestRate = rand(12, 36) / 100 * 100; // Store as annual percentage
                $monthlyRate = $interestRate / 12;

                // Calculate monthly repayment (French method)
                $principal = $amountApplied;
                $periods = $durationMonths;
                if ($monthlyRate > 0) {
                    $monthlyRepayment = $principal * ($monthlyRate / 100) * pow(1 + ($monthlyRate / 100), $periods) / (pow(1 + ($monthlyRate / 100), $periods) - 1);
                } else {
                    $monthlyRepayment = $principal / $periods;
                }
                $monthlyRepayment = round($monthlyRepayment, 2);
                $totalRepayable = round($monthlyRepayment * $periods, 2);

                // Create the loan application
                $loan = LoanApplication::create([
                    'user_id' => $member->id,
                    'treasurer_id' => $status !== 'pending' ? $this->getTreasurer($sacco) : null,
                    'sacco_id' => $sacco->id,
                    'amount_applied' => $amountApplied,
                    'amount_approved' => in_array($status, ['approved', 'disbursed']) ? $amountApplied : null,
                    'interest_rate' => $interestRate,
                    'duration_months' => $durationMonths,
                    'duration_value' => $durationMonths,
                    'repayment_frequency' => 'monthly',
                    'amortization_method' => 'french',
                    'monthly_repayment' => $monthlyRepayment,
                    'total_repayable' => $totalRepayable,
                    'purpose' => "{$category}: {$purpose}",
                    'has_collateral' => $amountApplied > 200000, // Require collateral for large loans
                    'collateral_type' => $amountApplied > 200000 ? 'Land/Property' : null,
                    'collateral_description' => $amountApplied > 200000 ? 'Terrain familial à Kinshasa' : null,
                    'collateral_value' => $amountApplied > 200000 ? $amountApplied * 1.5 : null,
                    'status' => $status,
                    'verified_by' => in_array($status, ['under_verification', 'verified', 'approved', 'rejected']) ? $this->getTreasurer($sacco) : null,
                    'verified_at' => in_array($status, ['under_verification', 'verified', 'approved', 'rejected']) ? now()->subDays(rand(1, 5)) : null,
                    'verification_notes' => $this->getVerificationNotes($status),
                    'approved_by' => in_array($status, ['approved', 'disbursed']) ? $this->getTreasurer($sacco) : null,
                    'approved_at' => in_array($status, ['approved', 'disbursed']) ? now()->subDays(rand(1, 3)) : null,
                    'approval_notes' => $this->getApprovalNotes($status),
                    'disbursed_by' => $status === 'disbursed' ? $this->getTreasurer($sacco) : null,
                    'disbursed_at' => $status === 'disbursed' ? now()->subDays(rand(0, 2)) : null,
                    'first_payment_date' => in_array($status, ['approved', 'disbursed']) ? now()->addMonth() : null,
                    'maturity_date' => in_array($status, ['approved', 'disbursed']) ? now()->addMonths($durationMonths) : null,
                    'apply_late_penalty' => true,
                    'late_penalty_amount' => 15000,
                ]);

                $createdCount++;
                $applicationNumber++;

                $statusLabel = match($status) {
                    'pending' => 'En attente',
                    'under_verification' => 'En vérification',
                    'approved' => 'Approuvée',
                    'rejected' => 'Rejetée',
                    default => $status
                };

                $this->command->info("Loan created: {$loan->application_number} | Member: {$member->name} | Amount: " . number_format($amountApplied) . " CDF | Status: {$statusLabel} | Purpose: {$purpose}");
            }
        }

        $this->command->info('');
        $this->command->info("=== SUMMARY ===");
        $this->command->info("Total loan applications created: {$createdCount}");
        foreach ($statusDistribution as $status => $count) {
            $statusLabel = match($status) {
                'pending' => 'En attente (pending)',
                'under_verification' => 'En vérification (under_verification)',
                'approved' => 'Approuvée (approved)',
                'rejected' => 'Rejetée (rejected)',
                default => $status
            };
            $this->command->info("- {$statusLabel}: {$count}");
        }
        $this->command->info('');
        $this->command->info('Loan Request Test Data Seeder completed successfully!');
    }

    /**
     * Create test members if none exist
     */
    private function createTestMembers(Sacco $sacco): \Illuminate\Database\Eloquent\Collection
    {
        // Ensure zones exist
        $zones = Zone::where('sacco_id', $sacco->id)->get();
        if ($zones->isEmpty()) {
            $zones = collect([
                Zone::firstOrCreate(['code' => 'ZON-N', 'sacco_id' => $sacco->id], ['name' => 'Zone Nord', 'description' => 'Zone Nord', 'is_active' => true, 'sacco_id' => $sacco->id]),
                Zone::firstOrCreate(['code' => 'ZON-C', 'sacco_id' => $sacco->id], ['name' => 'Zone Centre', 'description' => 'Zone Centre', 'is_active' => true, 'sacco_id' => $sacco->id]),
                Zone::firstOrCreate(['code' => 'ZON-S', 'sacco_id' => $sacco->id], ['name' => 'Zone Sud', 'description' => 'Zone Sud', 'is_active' => true, 'sacco_id' => $sacco->id]),
            ]);
        }

        $memberRole = \Spatie\Permission\Models\Role::where('name', 'member')->first();
        $members = collect();

        $memberNames = [
            ['Jean', 'Mukendi'],
            ['Marie', 'Kabongo'],
            ['Pierre', 'Ilunga'],
            ['Sophie', 'Mutombo'],
            ['Antoine', 'Tshisekedi'],
            ['Grace', 'Lumumba'],
            ['Michel', 'Katumbi'],
            ['Julie', 'Bemba'],
            ['David', 'Muyaya'],
            ['Aline', 'Mukendi'],
        ];

        foreach ($memberNames as $index => $names) {
            $zone = $zones->random();
            $member = User::create([
                'name' => "{$names[0]} {$names[1]}",
                'email' => "testmember{$index}@example.com",
                'password' => bcrypt('password'),
                'phone_number' => '+2439' . str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                'address' => 'Kinshasa, DRC',
                'national_id' => 'TEST-' . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                'status' => 'active',
                'next_of_kin_name' => 'Contact Urgence',
                'next_of_kin_phone' => '+243900000000',
                'next_of_kin_relationship' => 'Parent',
                'sacco_id' => $sacco->id,
                'membership_number' => 'MEM-' . date('Y') . '-' . str_pad($index + 1, 5, '0', STR_PAD_LEFT),
                'membership_date' => now()->subMonths(rand(1, 12)),
                'zone_id' => $zone->id,
            ]);

            if ($memberRole) {
                $member->assignRole('member');
            }

            $members->push($member);
        }

        return $members;
    }

    /**
     * Get a treasurer for the SACCO
     */
    private function getTreasurer(Sacco $sacco): ?int
    {
        $treasurer = User::role('treasurer')->where('sacco_id', $sacco->id)->first();
        if (!$treasurer) {
            // Fallback to any admin or the first user
            $treasurer = User::where('sacco_id', $sacco->id)->whereHas('roles', function($q) {
                $q->whereIn('name', ['admin', 'treasurer', 'super_admin']);
            })->first();
        }
        return $treasurer?->id;
    }

    /**
     * Get verification notes based on status
     */
    private function getVerificationNotes(string $status): ?string
    {
        return match($status) {
            'under_verification' => 'Documents reçus, vérification en cours. Revenu du membre vérifié.',
            'verified' => 'Tous les documents vérifiés. Garanties validées. Dossier complet.',
            'approved' => 'Dossier validé par le comité de crédit. Approuvé pour décaissement.',
            'rejected' => 'Revenu insuffisant pour le montant demandé. Garanties non conformes.',
            default => null,
        };
    }

    /**
     * Get approval notes based on status
     */
    private function getApprovalNotes(string $status): ?string
    {
        return match($status) {
            'approved' => 'Approuvé selon les conditions standard. Taux d\'intérêt appliqué selon grille SACCO.',
            'disbursed' => 'Fonds décaissés sur le compte mobile money du membre. Planning de remboursement transmis.',
            default => null,
        };
    }
}