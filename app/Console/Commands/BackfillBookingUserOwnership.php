<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * F3: Backfill user_id on legacy bookings where it is null.
 *
 * Matches by case-insensitive guest_email to find the owning user.
 * Supports --dry-run, --tenant filtering, and --chunk sizing.Le
 */
class BackfillBookingUserOwnership extends Command
{
    protected $signature = 'bookings:backfill-user-ownership
                            {--dry-run : Show what would change without modifying data}
                            {--tenant= : Only process a specific tenant by ID}
                            {--chunk=100 : Number of bookings to process per batch}';

    protected $description = 'Backfill user_id on legacy bookings by matching guest_email to user records';

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $tenantFilter = $this->option('tenant');
        $chunkSize = (int) $this->option('chunk');

        if ($chunkSize < 1) {
            $this->error('Invalid --chunk value. Please provide an integer greater than or equal to 1.');
            return self::FAILURE;
        }

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE — no data will be modified.');
        }

        $this->newLine();

        // Get tenants to process
        $tenants = $tenantFilter
            ? Tenant::where('id', $tenantFilter)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return 1;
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

                // Find all bookings with null user_id
                Booking::whereNull('user_id')
                    ->chunkById($chunkSize, function ($bookings) use (
                        $isDryRun, &$scanned, &$updated, &$unmatched, &$unmatchedEmails
                    ) {
                        foreach ($bookings as $booking) {
                            $scanned++;

                            // Case-insensitive + trimmed email match.
                            $normalizedGuestEmail = strtolower(trim((string) $booking->guest_email));

                            if ($normalizedGuestEmail === '') {
                                $unmatched++;
                                $unmatchedEmails['[empty email]'] =
                                    ($unmatchedEmails['[empty email]'] ?? 0) + 1;
                                continue;
                            }

                            $user = User::whereRaw('LOWER(TRIM(email)) = ?', [$normalizedGuestEmail])
                                ->first();

                            if ($user) {
                                if (!$isDryRun) {
                                    $booking->update(['user_id' => $user->id]);
                                }
                                $updated++;
                            } else {
                                $unmatched++;
                                $unmatchedEmails[$normalizedGuestEmail] =
                                    ($unmatchedEmails[$normalizedGuestEmail] ?? 0) + 1;
                            }
                        }
                    });

                // Per-tenant summary
                $this->table(
                    ['Metric', 'Count'],
                    [
                        ['Scanned', $scanned],
                        ['Updated' . ($isDryRun ? ' (would update)' : ''), $updated],
                        ['Unmatched', $unmatched],
                    ]
                );

                // Show unmatched emails if any
                if (!empty($unmatchedEmails)) {
                    $this->warn('Unmatched emails:');
                    foreach ($unmatchedEmails as $email => $count) {
                        $this->line("  - {$email} ({$count} booking(s))");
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
