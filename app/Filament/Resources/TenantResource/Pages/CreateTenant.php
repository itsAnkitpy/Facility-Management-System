<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Filament\Resources\TenantResource;
use App\Mail\TenantAdminWelcomeMail;
use App\Models\Tenant;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Promote the form field to the DB column name before stripping form-only fields.
        // NULL means "use the system default" — resolvePrimaryAdminRole() handles the fallback.
        $data['primary_role_name'] = filled($data['admin_role_name'] ?? null)
            ? trim($data['admin_role_name'])
            : null;

        // Remove form-only fields that must not be saved to the tenants table
        unset(
            $data['manage_admin_user'],
            $data['admin_name'],
            $data['admin_email'],
            $data['admin_password'],
            $data['send_welcome_email'],
            $data['admin_role_name']
        );

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->createOrUpdateAdminUser();
    }

    protected function createOrUpdateAdminUser(): void
    {
        $data = $this->form->getState();
        
        // Create admin user if requested
        if (!empty($data['manage_admin_user']) && $data['manage_admin_user']) {
            $tenant = $this->record;
            $schemaName = $tenant->schema;

            try {
                // Switch to tenant context and ensure connection is fresh
                $tenant->makeCurrent();
                DB::purge('tenant');
                DB::reconnect('tenant');
                DB::connection('tenant')->statement("SET search_path TO \"{$schemaName}\", public");

                // Enable common module for permissions
                if (!$tenant->hasModule('common')) {
                    $tenant->enableModule('common');
                    // CRITICAL: enableModule() calls forgetCurrent(), so we must re-establish tenant context
                    $tenant->makeCurrent();
                    DB::connection('tenant')->statement("SET search_path TO \"{$schemaName}\", public");
                }

                // Create admin user using fully qualified table name to avoid schema path issues
                $result = DB::connection('tenant')->selectOne("
                    INSERT INTO \"{$schemaName}\".\"users\" 
                    (name, email, password, status, email_verified_at, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    RETURNING id
                ", [
                    $data['admin_name'],
                    $data['admin_email'],
                    Hash::make($data['admin_password']),
                    'active',
                    now(),
                    now(),
                    now(),
                ]);

                // Re-set search_path after raw INSERT (it may have been reset)
                DB::connection('tenant')->statement("SET search_path TO \"{$schemaName}\", public");

                // Fetch user model and assign primary admin role
                // (enableModule already granted permissions to this role)
                $adminUser = User::on('tenant')->find($result->id);
                $tenantAdminRole = $tenant->resolvePrimaryAdminRole();
                $adminUser->assignRole($tenantAdminRole);
                $resolvedRoleName = $tenantAdminRole->name;
            } finally {
                // Ensure context always returns to landlord
                $tenant->forgetCurrent();
            }

            // Send welcome email (outside tenant context, fail-safe)
            $this->sendWelcomeEmail($tenant, $data, $resolvedRoleName);
        }
    }

    /**
     * Send welcome email to the new admin user.
     * Wrapped in try/catch — email failure must never block tenant creation.
     */
    private function sendWelcomeEmail(Tenant $tenant, array $data, string $roleName): void
    {
        if (empty($data['send_welcome_email'])) {
            return;
        }

        try {
            // Send synchronously — do NOT queue, as payload contains temp password
            Mail::to($data['admin_email'])->send(
                new TenantAdminWelcomeMail(
                    tenantName: $tenant->name,
                    loginUrl: $tenant->portal_url,
                    adminEmail: $data['admin_email'],
                    tempPassword: $data['admin_password'],
                    roleName: $roleName,
                )
            );

            Notification::make()
                ->title('Welcome email sent')
                ->success()
                ->body("Login details sent to {$data['admin_email']}")
                ->send();

        } catch (\Exception $e) {
            Log::error('Failed to send tenant admin welcome email', [
                'tenant_id' => $tenant->id,
                'admin_email' => $data['admin_email'],
                'error' => $e->getMessage(),
            ]);

            Notification::make()
                ->title('Welcome email failed')
                ->warning()
                ->body('Tenant created successfully, but the welcome email could not be sent. Check logs for details.')
                ->persistent()
                ->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        return TenantResource::getUrl('sites', ['record' => $this->record]);
    }
}
