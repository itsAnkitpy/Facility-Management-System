<?php

namespace App\Console\Commands;

use App\Models\Issue;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Backfill user_id on legacy issues where it is null.
 * Matches by case-insensitive email to find the owning user.
 * Follows the same pattern as BackfillBookingUserOwnership.
 */
class BackfillIssueUserOwnership extends Command
{
    protected $signature = 'issues:backfill-user-ownership
                            {--dry-run : Show what would change without modifying data}
                            {--tenant= : Only process a specific tenant by ID}
                            {--chunk=100 : Number of issues to process per batch}';

    protected $description = 'Backfill user_id on legacy issues by matching email to user records';

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $tenantFilter = $this->option('tenant');
        $chunkSize = (int) $this->option('chunk');

        if ($chunkSize < 1) {
            $this->error('Invalid --chunk value.');
            return self::FAILURE;
        }

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE — no data will be modified.');
        }

        $this->newLine();

        $tenants = $tenantFilter
            ? Tenant::where('id', $tenantFilter)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return self::FAILURE;
        }

        $totalScanned = 0;
        $totalUpdated = 0;
        $totalUnmatched = 0;
        $failedTenants = [];

        foreach ($tenants as $tenant) {
            $this->info("Processing tenant: {$tenant->name} (ID: {$tenant->id})");
            $this->line(str_repeat('-', 50));

            try {
                $tenant->makeCurrent();

                $scanned = 0;
                $updated = 0;
                $unmatched = 0;
                $unmatchedEmails = [];

                Issue::whereNull('user_id')
                    ->chunkById($chunkSize, function ($issues) use (
                        $isDryRun, &$scanned, &$updated, &$unmatched, &$unmatchedEmails
                    ) {
                        foreach ($issues as $issue) {
                            $scanned++;

                            $normalizedEmail = strtolower(trim((string) $issue->email));

                            if ($normalizedEmail === '') {
                                $unmatched++;
                                $unmatchedEmails['[empty email]'] =
                                    ($unmatchedEmails['[empty email]'] ?? 0) + 1;
                                continue;
                            }

                            $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedEmail])
                                ->first();

                            if ($user) {
                                if (!$isDryRun) {
                                    $issue->update(['user_id' => $user->id]);
                                }
                                $updated++;
                            } else {
                                $unmatched++;
                                $unmatchedEmails[$normalizedEmail] =
                                    ($unmatchedEmails[$normalizedEmail] ?? 0) + 1;
                            }
                        }
                    });

                $this->table(
                    ['Metric', 'Count'],
                    [
                        ['Scanned', $scanned],
                        ['Updated' . ($isDryRun ? ' (would update)' : ''), $updated],
                        ['Unmatched', $unmatched],
                    ]
                );

                if (!empty($unmatchedEmails)) {
                    $this->warn('Unmatched emails:');
                    foreach ($unmatchedEmails as $email => $count) {
                        $this->line("  - {$email} ({$count} issue(s))");
                    }
                }

                $this->newLine();

                $totalScanned += $scanned;
                $totalUpdated += $updated;
                $totalUnmatched += $unmatched;
            } catch (\Throwable $e) {
                $this->error("Failed on tenant {$tenant->name}: {$e->getMessage()}");
                $failedTenants[] = [
                    'tenant_id' => $tenant->id,
                    'tenant_name' => $tenant->name,
                    'error' => $e->getMessage(),
                ];
                $this->newLine();
            } finally {
                Tenant::forgetCurrent();
            }
        }

        // Overall summary
        $this->newLine();
        $this->info('=== OVERALL SUMMARY ===');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Tenants', $tenants->count()],
                ['Total Scanned', $totalScanned],
                ['Total Updated' . ($isDryRun ? ' (would update)' : ''), $totalUpdated],
                ['Total Unmatched', $totalUnmatched],
            ]
        );

        if ($isDryRun) {
            $this->newLine();
            $this->info('Run without --dry-run to apply changes.');
        }

        if (!empty($failedTenants)) {
            $this->newLine();
            $this->error('=== TENANT FAILURES ===');
            foreach ($failedTenants as $failure) {
                $this->line("[Tenant {$failure['tenant_id']}] {$failure['tenant_name']}: {$failure['error']}");
            }
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
