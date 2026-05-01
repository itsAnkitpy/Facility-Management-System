<?php

namespace App\Console\Commands;

use App\Mail\SlaBreachMail;
use App\Models\Issue;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class CheckIssueSla extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'issues:check-sla';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check for SLA breaches on open issues and send notifications';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Checking SLA for all tenants...');

        $tenants = Tenant::all();

        foreach ($tenants as $tenant) {
            $tenant->execute(function () use ($tenant) {
                $this->checkTenantIssues($tenant);
            });
        }

        $this->info('SLA check completed.');

        return Command::SUCCESS;
    }

    /**
     * Check issues for a specific tenant.
     */
    protected function checkTenantIssues(Tenant $tenant): void
    {
        // Find issues that have breached SLA but not yet marked as such
        $breachedIssues = Issue::query()
            ->whereNotIn('status', [Issue::STATUS_RESOLVED, Issue::STATUS_CLOSED])
            ->where('sla_breached', false)
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<', now())
            ->get();

        foreach ($breachedIssues as $issue) {
            // Mark as breached (but DO NOT auto-escalate - user must do this)
            $issue->update([
                'sla_breached' => true,
            ]);

            // Send notification to user
            try {
                Mail::to($issue->email)->send(new SlaBreachMail($issue));

                $this->info("SLA breach notified: {$issue->public_id} (Tenant: {$tenant->name})");

                \Log::info('SLA breach detected and notified', [
                    'issue_id' => $issue->public_id,
                    'tenant_id' => $tenant->id,
                ]);
            } catch (\Exception $e) {
                $this->error("Failed to send SLA breach email for {$issue->public_id}: {$e->getMessage()}");

                \Log::error('Failed to send SLA breach email', [
                    'issue_id' => $issue->public_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($breachedIssues->count() > 0) {
            $this->info("Found {$breachedIssues->count()} breached issues for tenant: {$tenant->name}");
        }
    }
}
