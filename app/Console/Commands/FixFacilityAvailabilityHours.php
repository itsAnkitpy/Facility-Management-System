<?php

namespace App\Console\Commands;

use App\Models\Facility;
use App\Models\Tenant;
use Illuminate\Console\Command;

class FixFacilityAvailabilityHours extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'facilities:fix-availability-hours 
                            {--tenant= : Specific tenant ID to fix}
                            {--dry-run : Show what would be fixed without making changes}';

    /**
     * The console command description.
     */
    protected $description = 'Fix availability_hours JSON structure for all facilities to ensure start/end times exist for closed days';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dryRun = $this->option('dry-run');
        $specificTenant = $this->option('tenant');

        $this->info('🔧 Facility Availability Hours Fix Utility');
        $this->info('==========================================');
        $this->newLine();

        if ($dryRun) {
            $this->warn('⚠️  DRY RUN MODE - No changes will be saved');
            $this->newLine();
        }

        // Get tenants to process
        $tenants = $specificTenant
            ? Tenant::where('id', $specificTenant)->get()
            : Tenant::all();

        if ($tenants->isEmpty()) {
            $this->error('No tenants found.');
            return 1;
        }

        $totalFixed = 0;
        $totalChecked = 0;

        foreach ($tenants as $tenant) {
            $this->info("Processing Tenant: {$tenant->name} (ID: {$tenant->id})");

            // Switch to tenant context
            $tenant->makeCurrent();

            $facilities = Facility::whereNotNull('availability_hours')->get();
            $fixedInTenant = 0;

            foreach ($facilities as $facility) {
                $totalChecked++;
                $hours = $facility->availability_hours;

                if (!is_array($hours)) {
                    continue;
                }

                $needsUpdate = false;
                $updatedHours = $hours;

                foreach ($hours as $day => $data) {
                    if (!is_array($data)) {
                        continue;
                    }

                    // If closed but missing start/end, add defaults
                    if (isset($data['closed']) && $data['closed'] === true) {
                        if (!isset($data['start']) || !isset($data['end'])) {
                            $updatedHours[$day]['start'] = '09:00';
                            $updatedHours[$day]['end'] = '22:00';
                            $needsUpdate = true;

                            $this->line("  → Facility '{$facility->name}' (ID: {$facility->id}): Fixed '{$day}' - added default times");
                        }
                    }
                    // If not marked as closed but missing the 'closed' key, add it
                    elseif (!isset($data['closed'])) {
                        $updatedHours[$day]['closed'] = false;
                        $needsUpdate = true;

                        $this->line("  → Facility '{$facility->name}' (ID: {$facility->id}): Fixed '{$day}' - added 'closed' key");
                    }
                }

                if ($needsUpdate) {
                    if (!$dryRun) {
                        $facility->availability_hours = $updatedHours;
                        $facility->saveQuietly(); // Skip validation to avoid errors
                    }
                    $fixedInTenant++;
                    $totalFixed++;
                }
            }

            $this->info("  ✓ Checked {$facilities->count()} facilities, fixed {$fixedInTenant}");
            $this->newLine();

            // Forget tenant context
            Tenant::forgetCurrent();
        }

        $this->newLine();
        $this->info('==========================================');
        $this->info("📊 Summary:");
        $this->info("  • Total facilities checked: {$totalChecked}");
        $this->info("  • Total facilities fixed: {$totalFixed}");

        if ($dryRun) {
            $this->warn("\n⚠️  DRY RUN - No actual changes were made");
            $this->info("   Run without --dry-run to apply fixes");
        } else {
            $this->info("\n✅ All fixes applied successfully!");
        }

        return 0;
    }
}
