<?php

namespace App\Filament\Resources\TenantResource\Pages;

use App\Filament\Resources\TenantResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function () {
                    // Clean up tenant schema before deleting tenant record
                    $this->record->dropSchema();
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $tenant = $this->record;

        // Pre-fill the custom role name field from the stored tenant column
        $data['admin_role_name'] = $tenant->primary_role_name ?? null;

        try {
            $tenant->makeCurrent();

            // Find the first user (typically the tenant admin created on setup)
            $adminUser = User::orderBy('id')->first();

            if ($adminUser) {
                $data['manage_admin_user'] = true;
                $data['admin_name']        = $adminUser->name;
                $data['admin_email']       = $adminUser->email;
                // Don't load password for security
            } else {
                $data['manage_admin_user'] = false;
            }
        } finally {
            $tenant->forgetCurrent();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Promote admin_role_name → primary_role_name (the actual DB column)
        $data['primary_role_name'] = filled($data['admin_role_name'] ?? null)
            ? trim($data['admin_role_name'])
            : null;

        // Strip form-only fields that must not be persisted to the tenants table
        unset(
            $data['manage_admin_user'],
            $data['admin_name'],
            $data['admin_email'],
            $data['admin_password'],
            $data['admin_role_name'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        $this->createOrUpdateAdminUser();
    }

    protected function createOrUpdateAdminUser(): void
    {
        $data = $this->form->getState();
        
        // Update or create admin user if requested
        if (!empty($data['manage_admin_user']) && $data['manage_admin_user']) {
            $tenant = $this->record;
            
            try {
                // Switch to tenant context
                $tenant->makeCurrent();
                
                // Find the first user (typically the tenant admin)
                $adminUser = User::orderBy('id')->first();
                
                if ($adminUser) {
                    // Update existing admin user
                    $adminUser->name = $data['admin_name'];
                    $adminUser->email = $data['admin_email'];
                    
                    // Only update password if provided
                    if (!empty($data['admin_password'])) {
                        $adminUser->password = Hash::make($data['admin_password']);
                    }
                    
                    $adminUser->save();
                } else {
                    // Create new admin user if none exists
                    $newUser = User::create([
                        'name' => $data['admin_name'],
                        'email' => $data['admin_email'],
                        'password' => Hash::make($data['admin_password'] ?? 'password123'),
                        'status' => 'active',
                        'email_verified_at' => now(),
                    ]);
                    
                    // Assign primary admin role
                    $tenantAdminRole = $tenant->resolvePrimaryAdminRole();
                    if ($tenantAdminRole) {
                        $newUser->assignRole($tenantAdminRole);
                    }
                }
            } finally {
                // Ensure context always returns to landlord
                $tenant->forgetCurrent();
            }
        }
    }
}
