<?php

namespace App\Console\Commands;

use App\Mail\BookingInstructionReminderMail;
use App\Models\Booking;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Send 12-hour pre-booking instruction reminder emails.
 *
 * Runs every 15 minutes via scheduler. Finds confirmed bookings
 * starting in the [now+12h, now+12h+window) range that haven't
 * received a reminder yet (instruction_email_sent_at IS NULL).
 *
 * Multi-day groups: sends one email per group (anchored on the
 * first upcoming confirmed day) and marks all group rows as sent.
 */
class SendBookingInstructionReminders extends Command
{
    protected $signature = 'bookings:send-instruction-reminders
                            {--dry-run : Show candidates without sending}
                            {--tenant= : Only process a specific tenant by ID}
                            {--window=15 : Window size in minutes (default 15)}';

    protected $description = 'Send 12-hour pre-booking instruction reminder emails with PDF attachment';

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $tenantFilter = $this->option('tenant');
        $windowMinutes = (int) $this->option('window');

        if ($windowMinutes < 1) {
            $this->error('Invalid --window value. Must be >= 1.');
            return self::FAILURE;
        }

        if ($isDryRun) {
            $this->info('🔍 DRY RUN MODE — no emails will be sent.');
        }

        $this->newLine();

        // Get tenants to process
        $tenants = $tenantFilter
            ? Tenant::where('id', $tenantFilter)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return self::FAILURE;
        }

        $totalSent = 0;
        $totalSkipped = 0;
        $failedTenants = [];

        foreach ($tenants as $tenant) {
            $this->info("Processing tenant: {$tenant->name} (ID: {$tenant->id})");
            $this->line(str_repeat('-', 50));

            try {
                $tenant->makeCurrent();

                $result = $this->processTenant($isDryRun, $windowMinutes);
                $totalSent += $result['sent'];
                $totalSkipped += $result['skipped'];

                $this->table(
                    ['Metric', 'Count'],
                    [
                        ['Candidates', $result['sent'] + $result['skipped']],
                        [$isDryRun ? 'Would send' : 'Sent', $result['sent']],
                        ['Skipped', $result['skipped']],
                    ]
                );

                $this->newLine();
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
                ['Total ' . ($isDryRun ? 'Would Send' : 'Sent'), $totalSent],
                ['Total Skipped', $totalSkipped],
            ]
        );

        if ($isDryRun) {
            $this->newLine();
            $this->info('Run without --dry-run to send emails.');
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

    /**
     * Process a single tenant: find and send reminder emails.
     */
    private function processTenant(bool $isDryRun, int $windowMinutes): array
    {
        $sent = 0;
        $skipped = 0;

        // DEMO MODE (staging): fast trigger for client demo.
        // TODO AFTER MEETING: revert to ->addHours(12) for production behavior.
        // Production line:
        // $windowStart = Carbon::now('UTC')->addHours(12);
        $windowStart = Carbon::now('UTC')->addSeconds(30);
        $windowEnd = $windowStart->copy()->addMinutes($windowMinutes);

        // Find single bookings (not part of a group) in the window
        $singleBookings = Booking::where('status', Booking::STATUS_CONFIRMED)
            ->whereNull('instruction_email_sent_at')
            ->where(function ($q) {
                $q->whereNull('booking_group_id')
                  ->orWhere('is_part_of_group', false);
            })
            ->whereBetween('start_datetime', [$windowStart, $windowEnd])
            ->with(['facility.site'])
            ->get();

        foreach ($singleBookings as $booking) {
            if ($isDryRun) {
                $this->line("  [WOULD SEND] Single: {$booking->public_id} | {$booking->guest_email} | starts {$booking->start_datetime}");
                $sent++;
                continue;
            }

            try {
                Mail::to($booking->guest_email)
                    ->send(new BookingInstructionReminderMail($booking));

                $booking->update(['instruction_email_sent_at' => now('UTC')]);
                $sent++;

                $this->line("  [SENT] Single: {$booking->public_id} | {$booking->guest_email}");
            } catch (\Throwable $e) {
                $this->warn("  [FAILED] {$booking->public_id}: {$e->getMessage()}");
                \Log::error('Instruction reminder send failed', [
                    'booking_id' => $booking->id,
                    'public_id' => $booking->public_id,
                    'error' => $e->getMessage(),
                ]);
                // instruction_email_sent_at stays null → next run retries
            }
        }

        // Find multi-day group anchors in the window
        // Anchor = first confirmed booking in group where start_datetime > now(UTC)
        // We only process groups where the anchor falls in our reminder window
        $groupAnchors = Booking::where('status', Booking::STATUS_CONFIRMED)
            ->whereNull('instruction_email_sent_at')
            ->where('is_part_of_group', true)
            ->whereNotNull('booking_group_id')
            ->whereBetween('start_datetime', [$windowStart, $windowEnd])
            ->with(['facility.site'])
            ->get()
            ->groupBy('booking_group_id');

        // For each group, check if this is the earliest upcoming confirmed day
        foreach ($groupAnchors as $groupId => $groupCandidates) {
            // Get the full group to find the true anchor
            $allGroupBookings = Booking::where('booking_group_id', $groupId)
                ->orderBy('day_number')
                ->get();

            // Find anchor: first confirmed day where start > now
            $anchor = $allGroupBookings
                ->where('status', Booking::STATUS_CONFIRMED)
                ->where('start_datetime', '>', Carbon::now('UTC'))
                ->sortBy('start_datetime')
                ->first();

            if (!$anchor) {
                $skipped++;
                continue;
            }

            // Only process if the anchor is in our window
            if ($anchor->start_datetime->lt($windowStart) || $anchor->start_datetime->gte($windowEnd)) {
                continue;
            }

            // Check if any row in group already has instruction_email_sent_at
            $alreadySent = $allGroupBookings->whereNotNull('instruction_email_sent_at')->isNotEmpty();
            if ($alreadySent) {
                $skipped++;
                continue;
            }

            if ($isDryRun) {
                $this->line("  [WOULD SEND] Group: {$groupId} | anchor {$anchor->public_id} | {$anchor->guest_email} | {$allGroupBookings->count()} days");
                $sent++;
                continue;
            }

            try {
                // Send one email with full group schedule
                Mail::to($anchor->guest_email)
                    ->send(new BookingInstructionReminderMail($anchor, $allGroupBookings));

                // Mark ALL rows in group as sent
                Booking::where('booking_group_id', $groupId)
                    ->update(['instruction_email_sent_at' => now('UTC')]);

                $sent++;

                $this->line("  [SENT] Group: {$groupId} | {$anchor->public_id} | {$allGroupBookings->count()} days | {$anchor->guest_email}");
            } catch (\Throwable $e) {
                $this->warn("  [FAILED] Group {$groupId}: {$e->getMessage()}");
                \Log::error('Instruction reminder send failed (group)', [
                    'booking_group_id' => $groupId,
                    'anchor_booking_id' => $anchor->id,
                    'error' => $e->getMessage(),
                ]);
                // instruction_email_sent_at stays null → next run retries
            }
        }

        return ['sent' => $sent, 'skipped' => $skipped];
    }
}
