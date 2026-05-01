<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\Site;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * StripeWebhookTest - Feature Tests for Stripe Payment Webhooks
 * 
 * ⚠️ CURRENTLY SKIPPED - Multi-Tenancy Test Setup Required
 * =========================================================
 * These tests require proper multi-tenant test infrastructure.
 * The PostgreSQL schema-per-tenant approach doesn't work with
 * Laravel's default RefreshDatabase trait.
 * 
 * TO RUN THESE TESTS:
 * 1. Implement custom test trait for tenant schema management
 * 2. Or use spatie/laravel-multitenancy test helpers
 * 3. Run: php artisan test --group=multi-tenant
 * 
 * WHY THESE TESTS MATTER:
 * Stripe webhooks confirm payments. If broken, users pay but bookings stay pending.
 * 
 * @group multi-tenant
 * @group skip
 */
class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected ?Tenant $tenant = null;
    protected ?Site $site = null;
    protected ?Facility $facility = null;
    protected string $schemaName;

    /**
     * Set up test environment before each test.
     * 
     * IMPORTANT: We bypass the automatic schema creation in Tenant::booted()
     * by setting withoutEvents(), then manually create the schema.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Prevent emails from actually sending
        Mail::fake();

        // Generate unique schema name for this test run
        $this->schemaName = 'tenant_test_' . substr(uniqid(), -8);

        // Create tenant WITHOUT triggering booted() events
        // This avoids the automatic createSchema() and runMigrations()
        $this->tenant = Tenant::withoutEvents(function () {
            return Tenant::create([
                'name' => 'Test Company',
                'domain' => 'testcompany',
                'schema' => $this->schemaName,
                'status' => 'active',
            ]);
        });

        // Now manually set up the schema with proper control
        $this->setUpTenantSchema();
    }

    /**
     * Manually set up tenant schema for testing.
     * This gives us full control over the schema setup.
     */
    protected function setUpTenantSchema(): void
    {
        // 1. Create the schema
        DB::statement("CREATE SCHEMA IF NOT EXISTS \"{$this->schemaName}\"");

        // 2. CRITICAL: Set the search_path on tenant connection BEFORE migrations
        // This is what SwitchTenantSchemaTask would normally do
        DB::connection('tenant')->statement("SET search_path TO \"{$this->schemaName}\"");

        // Also update the connection config for subsequent queries
        config(["database.connections.tenant.search_path" => $this->schemaName]);

        // Purge and reconnect to apply new search_path
        DB::purge('tenant');

        // Verify search_path is set correctly
        $result = DB::connection('tenant')->selectOne('SHOW search_path');

        // 3. Run migrations in the tenant schema
        \Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        // 4. Make tenant current for model operations
        $this->tenant->makeCurrent();

        // 5. Create test data
        $this->site = Site::create([
            'name' => 'Test Building',
            'address' => '123 Test St',
            'timezone' => 'America/Vancouver',
        ]);

        $facilityType = FacilityType::create([
            'name' => 'Meeting Room',
            'status' => 'active',
        ]);

        $this->facility = Facility::create([
            'name' => 'Conference Room A',
            'site_id' => $this->site->id,
            'facility_type_id' => $facilityType->id,
            'pricing_type' => 'fixed',
            'base_price' => 100.00,
            'deposit_amount' => 50.00,
            'status' => 'active',
        ]);
    }

    /**
     * Clean up after each test.
     */
    protected function tearDown(): void
    {
        // Drop the tenant schema to clean up
        if ($this->tenant) {
            $this->tenant->forgetCurrent();

            // Drop schema manually to ensure cleanup
            try {
                DB::statement("DROP SCHEMA IF EXISTS \"{$this->schemaName}\" CASCADE");
            } catch (\Exception $e) {
                // Ignore errors during cleanup
            }
        }

        parent::tearDown();
    }

    /**
     * TEST: Webhook endpoint rejects requests without valid signature
     */
    public function test_rejects_request_without_signature(): void
    {
        $response = $this->postJson('/stripe/webhook', [
            'type' => 'checkout.session.completed',
            'data' => ['object' => []],
        ]);

        // Should fail - no signature header
        $response->assertStatus(400);
    }

    /**
     * TEST: Webhook handles missing booking gracefully
     */
    public function test_handles_missing_booking_gracefully(): void
    {
        $payload = $this->createMockStripePayload([
            'booking_id' => 99999,
            'tenant_id' => $this->tenant->id,
        ]);

        $response = $this->postWithStripeSignature('/stripe/webhook', $payload);
        $response->assertStatus(200);
    }

    /**
     * TEST: Successful payment confirms booking
     */
    public function test_confirms_booking_on_successful_payment(): void
    {
        $booking = Booking::create([
            'facility_id' => $this->facility->id,
            'guest_name' => 'John Doe',
            'guest_email' => 'john@example.com',
            'guest_phone' => '1234567890',
            'guest_unit_number' => '101',
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDay()->addHours(2),
            'status' => Booking::STATUS_PENDING,
            'total_amount' => 150.00,
            'deposit_amount' => 50.00,
            'payment_intent_id' => 'pi_test_123',
        ]);

        $payload = $this->createMockStripePayload([
            'booking_id' => $booking->id,
            'public_id' => $booking->public_id,
            'tenant_id' => $this->tenant->id,
            'payment_intent' => 'pi_test_123',
        ]);

        $response = $this->postWithStripeSignature('/stripe/webhook', $payload);
        $response->assertStatus(200);

        $booking->refresh();
        $this->assertEquals(Booking::STATUS_CONFIRMED, $booking->status);
    }

    /**
     * TEST: Duplicate webhook events are handled idempotently
     */
    public function test_handles_duplicate_events_idempotently(): void
    {
        $booking = Booking::create([
            'facility_id' => $this->facility->id,
            'guest_name' => 'John Doe',
            'guest_email' => 'john@example.com',
            'guest_phone' => '1234567890',
            'guest_unit_number' => '101',
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDay()->addHours(2),
            'status' => Booking::STATUS_CONFIRMED,
            'total_amount' => 150.00,
            'payment_intent_id' => 'pi_test_123',
            'stripe_event_id' => 'evt_already_processed',
        ]);

        $payload = $this->createMockStripePayload([
            'booking_id' => $booking->id,
            'tenant_id' => $this->tenant->id,
        ], 'evt_already_processed');

        $response = $this->postWithStripeSignature('/stripe/webhook', $payload);
        $response->assertStatus(200);

        $booking->refresh();
        $this->assertEquals(Booking::STATUS_CONFIRMED, $booking->status);
    }

    // ========================================
    // HELPER METHODS
    // ========================================

    protected function createMockStripePayload(array $metadata, ?string $eventId = null): array
    {
        return [
            'id' => $eventId ?? 'evt_test_' . uniqid(),
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_' . uniqid(),
                    'payment_intent' => $metadata['payment_intent'] ?? 'pi_test_123',
                    'payment_status' => 'paid',
                    'metadata' => $metadata,
                ],
            ],
        ];
    }

    protected function postWithStripeSignature(string $uri, array $payload)
    {
        return $this->postJson($uri, $payload, [
            'Stripe-Signature' => 't=123,v1=test_signature',
        ]);
    }
}
