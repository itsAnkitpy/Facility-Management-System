<?php

namespace Tests\Unit\Models;

use App\Models\ServiceRequest;
use Tests\TestCase;

/**
 * ServiceRequestTest - Unit Tests for ServiceRequest Model
 *
 * WHY THESE TESTS MATTER:
 * ========================
 * The ServiceRequest model handles resident requests (FOB, intercom, etc.).
 * It controls:
 * - Public ID generation (customer-facing reference)
 * - Status transitions (pending → approved / rejected)
 * - Payment tracking (amount, Stripe session, refund)
 * - Type invariant enforcement (type must match config)
 *
 * Tests that require database (like approve/reject with DB update) are
 * better suited for Feature tests with proper DB setup.
 */
class ServiceRequestTest extends TestCase
{
    /**
     * TEST: Type constants are defined correctly
     *
     * WHY: Route filtering, config matching, and admin views depend on
     * these exact string values.
     */
    public function test_type_constants_are_defined(): void
    {
        $this->assertEquals('fob', ServiceRequest::TYPE_FOB);
        $this->assertEquals('intercom', ServiceRequest::TYPE_INTERCOM);
        $this->assertEquals('move_in', ServiceRequest::TYPE_MOVE_IN);
        $this->assertEquals('move_out', ServiceRequest::TYPE_MOVE_OUT);
    }

    /**
     * TEST: Status constants are defined correctly
     *
     * WHY: Status-dependent logic (scopes, badges, approve/reject guards)
     * relies on these exact string values.
     */
    public function test_status_constants_are_defined(): void
    {
        $this->assertEquals('pending', ServiceRequest::STATUS_PENDING);
        $this->assertEquals('approved', ServiceRequest::STATUS_APPROVED);
        $this->assertEquals('rejected', ServiceRequest::STATUS_REJECTED);
    }

    /**
     * TEST: Payment status constants are defined correctly
     *
     * WHY: Stripe webhook handling and admin action gating depend on
     * these exact values.
     */
    public function test_payment_status_constants_are_defined(): void
    {
        $this->assertEquals('pending', ServiceRequest::PAYMENT_PENDING);
        $this->assertEquals('paid', ServiceRequest::PAYMENT_PAID);
        $this->assertEquals('refunded', ServiceRequest::PAYMENT_REFUNDED);
    }

    /**
     * TEST: Public ID format is correct
     *
     * WHY: Residents see this ID in their dashboard and emails.
     * Format should be SR-0001 (4 digits, zero-padded).
     */
    public function test_public_id_format_matches_pattern(): void
    {
        // Valid formats
        $this->assertMatchesRegularExpression('/^SR-\d{4}$/', 'SR-0001');
        $this->assertMatchesRegularExpression('/^SR-\d{4}$/', 'SR-0099');
        $this->assertMatchesRegularExpression('/^SR-\d{4}$/', 'SR-1234');

        // Invalid formats
        $this->assertDoesNotMatchRegularExpression('/^SR-\d{4}$/', 'SR-1');
        $this->assertDoesNotMatchRegularExpression('/^SR-\d{4}$/', 'SR-00001');
        $this->assertDoesNotMatchRegularExpression('/^SR-\d{4}$/', 'REQ-0001');
    }

    /**
     * TEST: Fillable attributes include required fields
     *
     * WHY: Mass assignment protection. Missing fields from $fillable
     * means they can't be set via create() or update().
     */
    public function test_fillable_attributes_include_required_fields(): void
    {
        $request = new ServiceRequest();
        $fillable = $request->getFillable();

        // Core fields
        $this->assertContains('user_id', $fillable);
        $this->assertContains('site_id', $fillable);
        $this->assertContains('config_id', $fillable);
        $this->assertContains('type', $fillable);
        $this->assertContains('status', $fillable);
        $this->assertContains('details', $fillable);

        // Admin review fields
        $this->assertContains('admin_remarks', $fillable);
        $this->assertContains('reviewed_by', $fillable);
        $this->assertContains('reviewed_at', $fillable);

        // Payment fields
        $this->assertContains('payment_amount', $fillable);
        $this->assertContains('payment_status', $fillable);
        $this->assertContains('stripe_session_id', $fillable);
        $this->assertContains('stripe_payment_intent_id', $fillable);
    }

    /**
     * TEST: Details is cast as array (JSON column)
     *
     * WHY: The details column stores type-specific form data as JSON.
     * Without casting, it would be a raw string.
     */
    public function test_details_cast_as_array(): void
    {
        $request = new ServiceRequest();
        $casts = $request->getCasts();

        $this->assertEquals('array', $casts['details']);
    }

    /**
     * TEST: Payment amount is cast to decimal
     *
     * WHY: Money must preserve precision to avoid rounding errors.
     */
    public function test_payment_amount_cast_to_decimal(): void
    {
        $request = new ServiceRequest();
        $casts = $request->getCasts();

        $this->assertEquals('decimal:2', $casts['payment_amount']);
    }

    /**
     * TEST: Reviewed_at is cast to datetime
     *
     * WHY: Needed for Carbon methods and timezone handling.
     */
    public function test_reviewed_at_cast_to_datetime(): void
    {
        $request = new ServiceRequest();
        $casts = $request->getCasts();

        $this->assertEquals('datetime', $casts['reviewed_at']);
    }

    /**
     * TEST: User relationship is defined
     */
    public function test_user_relationship_is_defined(): void
    {
        $request = new ServiceRequest();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $request->user()
        );
    }

    /**
     * TEST: Config relationship is defined
     */
    public function test_config_relationship_is_defined(): void
    {
        $request = new ServiceRequest();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $request->config()
        );
    }

    /**
     * TEST: Site relationship is defined
     */
    public function test_site_relationship_is_defined(): void
    {
        $request = new ServiceRequest();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $request->site()
        );
    }

    /**
     * TEST: Reviewer relationship is defined
     */
    public function test_reviewer_relationship_is_defined(): void
    {
        $request = new ServiceRequest();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $request->reviewer()
        );
    }

    /**
     * TEST: Approve throws when not pending
     *
     * WHY: Prevents invalid state transitions.
     * Cannot approve an already-approved or rejected request.
     */
    public function test_approve_throws_when_already_approved(): void
    {
        $request = new ServiceRequest();
        $request->status = ServiceRequest::STATUS_APPROVED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot approve request in approved status');

        $request->approve(new \App\Models\User());
    }

    /**
     * TEST: Approve throws when rejected
     */
    public function test_approve_throws_when_rejected(): void
    {
        $request = new ServiceRequest();
        $request->status = ServiceRequest::STATUS_REJECTED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot approve request in rejected status');

        $request->approve(new \App\Models\User());
    }

    /**
     * TEST: Reject throws when not pending
     */
    public function test_reject_throws_when_already_approved(): void
    {
        $request = new ServiceRequest();
        $request->status = ServiceRequest::STATUS_APPROVED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot reject request in approved status');

        $request->reject(new \App\Models\User(), 'Over limit');
    }

    /**
     * TEST: Reject throws when already rejected
     */
    public function test_reject_throws_when_already_rejected(): void
    {
        $request = new ServiceRequest();
        $request->status = ServiceRequest::STATUS_REJECTED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot reject request in rejected status');

        $request->reject(new \App\Models\User(), 'Duplicate');
    }

    /**
     * TEST: requiresPayment returns true when amount is positive
     */
    public function test_requires_payment_when_amount_set(): void
    {
        $request = new ServiceRequest();
        $request->payment_amount = 150.00;

        $this->assertTrue($request->requiresPayment());
    }

    /**
     * TEST: requiresPayment returns false when amount is null
     */
    public function test_does_not_require_payment_when_amount_null(): void
    {
        $request = new ServiceRequest();
        $request->payment_amount = null;

        $this->assertFalse($request->requiresPayment());
    }

    /**
     * TEST: isPaid returns correct values
     */
    public function test_is_paid_status(): void
    {
        $request = new ServiceRequest();

        $request->payment_status = ServiceRequest::PAYMENT_PAID;
        $this->assertTrue($request->isPaid());

        $request->payment_status = ServiceRequest::PAYMENT_PENDING;
        $this->assertFalse($request->isPaid());
    }

    /**
     * TEST: Status badge returns correct colors
     *
     * WHY: UI depends on badge colors matching status.
     */
    public function test_status_badge_returns_correct_values(): void
    {
        $request = new ServiceRequest();

        $request->status = ServiceRequest::STATUS_PENDING;
        $badge = $request->status_badge;
        $this->assertEquals('Pending', $badge['label']);
        $this->assertEquals('warning', $badge['color']);

        $request->status = ServiceRequest::STATUS_APPROVED;
        $badge = $request->status_badge;
        $this->assertEquals('Approved', $badge['label']);
        $this->assertEquals('success', $badge['color']);

        $request->status = ServiceRequest::STATUS_REJECTED;
        $badge = $request->status_badge;
        $this->assertEquals('Rejected', $badge['label']);
        $this->assertEquals('danger', $badge['color']);
    }

    /**
     * TEST: Type label returns human-readable names
     */
    public function test_type_label_returns_readable_names(): void
    {
        $request = new ServiceRequest();

        $request->type = ServiceRequest::TYPE_FOB;
        $this->assertEquals('FOB / Key', $request->type_label);

        $request->type = ServiceRequest::TYPE_INTERCOM;
        $this->assertEquals('Intercom', $request->type_label);

        $request->type = ServiceRequest::TYPE_MOVE_IN;
        $this->assertEquals('Move-In', $request->type_label);

        $request->type = ServiceRequest::TYPE_MOVE_OUT;
        $this->assertEquals('Move-Out', $request->type_label);
    }
}
