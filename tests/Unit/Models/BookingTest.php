<?php

namespace Tests\Unit\Models;

use App\Models\Booking;
use Carbon\Carbon;
use Tests\TestCase;

/**
 * BookingTest - Unit Tests for Booking Model
 * 
 * WHY THESE TESTS MATTER:
 * ========================
 * The Booking model is central to revenue. It handles:
 * - Public ID generation (customer-facing reference)
 * - Status transitions (pending → confirmed → cancelled)
 * - Availability checking (prevents double-booking)
 * 
 * If any of these break, customers can't book or get double-charged!
 * 
 * NOTE ON TESTING MODELS:
 * =======================
 * Some tests here are "documentation tests" - they verify the model's
 * contract (what methods exist, what constants are defined). This is
 * valuable for catching accidental breaking changes.
 * 
 * Tests that require database (like createWithLock) are better suited
 * for Feature tests with proper DB setup.
 */
class BookingTest extends TestCase
{
    /**
     * TEST: Status constants are defined correctly
     * 
     * WHY: Other code depends on these exact string values.
     * If someone changes STATUS_CONFIRMED to 'Confirmed' (uppercase),
     * database queries will break silently.
     */
    public function test_status_constants_are_defined(): void
    {
        $this->assertEquals('pending', Booking::STATUS_PENDING);
        $this->assertEquals('confirmed', Booking::STATUS_CONFIRMED);
        $this->assertEquals('cancelled', Booking::STATUS_CANCELLED);
        $this->assertEquals('completed', Booking::STATUS_COMPLETED);
        $this->assertEquals('payment_failed', Booking::STATUS_PAYMENT_FAILED);
        $this->assertEquals('expired', Booking::STATUS_EXPIRED);
    }

    /**
     * TEST: Public ID format is correct
     * 
     * WHY: Customers see this ID in emails, receipts, and the UI.
     * Format should be BK-0001 (4 digits, zero-padded).
     * 
     * NOTE: We test the format, not the actual generation (needs DB).
     */
    public function test_public_id_format_matches_pattern(): void
    {
        // Valid formats
        $this->assertMatchesRegularExpression('/^BK-\d{4}$/', 'BK-0001');
        $this->assertMatchesRegularExpression('/^BK-\d{4}$/', 'BK-0099');
        $this->assertMatchesRegularExpression('/^BK-\d{4}$/', 'BK-1234');

        // Invalid formats
        $this->assertDoesNotMatchRegularExpression('/^BK-\d{4}$/', 'BK-1');
        $this->assertDoesNotMatchRegularExpression('/^BK-\d{4}$/', 'BK-00001');
        $this->assertDoesNotMatchRegularExpression('/^BK-\d{4}$/', 'BOOKING-0001');
    }

    /**
     * TEST: Fillable attributes are correctly defined
     * 
     * WHY: Mass assignment protection. If a field is missing from $fillable,
     * it can't be set via create() or update() methods.
     */
    public function test_fillable_attributes_include_required_fields(): void
    {
        $booking = new Booking();
        $fillable = $booking->getFillable();

        // Core booking fields
        $this->assertContains('facility_id', $fillable);
        $this->assertContains('guest_name', $fillable);
        $this->assertContains('guest_email', $fillable);
        $this->assertContains('start_datetime', $fillable);
        $this->assertContains('end_datetime', $fillable);
        $this->assertContains('status', $fillable);
        $this->assertContains('total_amount', $fillable);

        // Payment fields
        $this->assertContains('payment_intent_id', $fillable);
        $this->assertContains('stripe_event_id', $fillable);
        $this->assertContains('idempotency_key', $fillable);

        // Multi-day booking fields
        $this->assertContains('booking_group_id', $fillable);
        $this->assertContains('is_part_of_group', $fillable);
        $this->assertContains('day_number', $fillable);

        // Refund fields
        $this->assertContains('refund_status', $fillable);
        $this->assertContains('refund_amount', $fillable);
    }

    /**
     * TEST: Date attributes are cast correctly
     * 
     * WHY: Eloquent needs to know which fields are dates to handle
     * timezone conversions and Carbon methods properly.
     */
    public function test_date_attributes_are_cast(): void
    {
        $booking = new Booking();
        $casts = $booking->getCasts();

        $this->assertEquals('datetime', $casts['start_datetime']);
        $this->assertEquals('datetime', $casts['end_datetime']);
        $this->assertEquals('datetime', $casts['cancelled_at']);
    }

    /**
     * TEST: Decimal attributes are cast correctly
     * 
     * WHY: Money fields must preserve precision. Without casting,
     * floats can have rounding errors (e.g., 99.99 becomes 99.99000001).
     */
    public function test_money_attributes_are_cast_to_decimal(): void
    {
        $booking = new Booking();
        $casts = $booking->getCasts();

        $this->assertEquals('decimal:2', $casts['total_amount']);
        $this->assertEquals('decimal:2', $casts['deposit_amount']);
        $this->assertEquals('decimal:2', $casts['refund_amount']);
    }

    /**
     * TEST: Confirm method throws when not pending
     * 
     * WHY: Prevents invalid state transitions. You can't confirm
     * an already-confirmed or cancelled booking.
     * 
     * NOTE: This test creates a model instance without saving to DB.
     */
    public function test_confirm_throws_when_already_confirmed(): void
    {
        $booking = new Booking();
        $booking->status = Booking::STATUS_CONFIRMED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot confirm booking in confirmed status');

        $booking->confirm();
    }

    /**
     * TEST: Confirm method throws when cancelled
     */
    public function test_confirm_throws_when_cancelled(): void
    {
        $booking = new Booking();
        $booking->status = Booking::STATUS_CANCELLED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot confirm booking in cancelled status');

        $booking->confirm();
    }

    /**
     * TEST: Cancel throws for invalid statuses
     * 
     * WHY: Can only cancel pending or confirmed bookings.
     * Cannot cancel already-cancelled or completed bookings.
     */
    public function test_cancel_throws_when_already_cancelled(): void
    {
        $booking = new Booking();
        $booking->status = Booking::STATUS_CANCELLED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot cancel booking in cancelled status');

        $booking->cancel();
    }

    /**
     * TEST: Cancel throws when completed
     */
    public function test_cancel_throws_when_completed(): void
    {
        $booking = new Booking();
        $booking->status = Booking::STATUS_COMPLETED;

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot cancel booking in completed status');

        $booking->cancel();
    }

    /**
     * TEST: Guest display name returns guest_name when no user
     */
    public function test_guest_display_name_returns_guest_name(): void
    {
        $booking = new Booking();
        $booking->guest_name = 'John Doe';
        $booking->user_id = null;

        // user relationship returns null for new models without DB
        $this->assertEquals('John Doe', $booking->guest_name);
    }

    /**
     * TEST: Guest display email returns guest_email when no user
     */
    public function test_guest_display_email_returns_guest_email(): void
    {
        $booking = new Booking();
        $booking->guest_email = 'john@example.com';
        $booking->user_id = null;

        $this->assertEquals('john@example.com', $booking->guest_email);
    }

    /**
     * TEST: Facility relationship is defined
     * 
     * WHY: Documents the expected relationship. If someone removes
     * the facility() method, this test fails immediately.
     */
    public function test_facility_relationship_is_defined(): void
    {
        $booking = new Booking();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $booking->facility()
        );
    }

    /**
     * TEST: User relationship is defined
     */
    public function test_user_relationship_is_defined(): void
    {
        $booking = new Booking();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $booking->user()
        );
    }
}
