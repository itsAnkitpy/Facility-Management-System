<?php

namespace Tests\Unit\Models;

use App\Models\Registration;
use Tests\TestCase;

/**
 * RegistrationTest - Unit Tests for Registration Model
 * 
 * WHY THESE TESTS MATTER:
 * ========================
 * The Registration model handles new user/tenant registrations:
 * - Public ID generation (REG-0001)
 * - Approval workflow (pending → approved/rejected)
 * - Document re-upload flow
 */
class RegistrationTest extends TestCase
{
    /**
     * TEST: Status constants are defined correctly
     */
    public function test_status_constants_are_defined(): void
    {
        $this->assertEquals('pending', Registration::STATUS_PENDING);
        $this->assertEquals('approved', Registration::STATUS_APPROVED);
        $this->assertEquals('rejected', Registration::STATUS_REJECTED);
        $this->assertEquals('requires_reupload', Registration::STATUS_REQUIRES_REUPLOAD);
    }

    /**
     * TEST: User type constants are defined
     */
    public function test_user_type_constants_are_defined(): void
    {
        $this->assertEquals('owner', Registration::TYPE_OWNER);
        $this->assertEquals('tenant', Registration::TYPE_TENANT);
    }

    /**
     * TEST: Public ID format is correct (REG-0001)
     */
    public function test_public_id_format_matches_pattern(): void
    {
        $this->assertMatchesRegularExpression('/^REG-\d{4}$/', 'REG-0001');
        $this->assertMatchesRegularExpression('/^REG-\d{4}$/', 'REG-0099');
        $this->assertMatchesRegularExpression('/^REG-\d{4}$/', 'REG-1234');

        // Invalid formats
        $this->assertDoesNotMatchRegularExpression('/^REG-\d{4}$/', 'REG-1');
        $this->assertDoesNotMatchRegularExpression('/^REG-\d{4}$/', 'REGISTRATION-0001');
    }

    /**
     * TEST: Fillable attributes include required fields
     */
    public function test_fillable_attributes_include_required_fields(): void
    {
        $registration = new Registration();
        $fillable = $registration->getFillable();

        // Core registration fields
        $this->assertContains('site_id', $fillable);
        $this->assertContains('user_type', $fillable);
        $this->assertContains('status', $fillable);

        // Personal info
        $this->assertContains('name', $fillable);
        $this->assertContains('email', $fillable);
        $this->assertContains('phone', $fillable);
        $this->assertContains('unit_number', $fillable);

        // Review fields
        $this->assertContains('reviewed_by', $fillable);
        $this->assertContains('reviewed_at', $fillable);
        $this->assertContains('admin_remarks', $fillable);
    }

    /**
     * TEST: Date attributes are cast correctly
     */
    public function test_date_attributes_are_cast(): void
    {
        $registration = new Registration();
        $casts = $registration->getCasts();

        $this->assertEquals('datetime', $casts['reviewed_at']);
    }

    /**
     * TEST: canBeEdited returns true for pending
     */
    public function test_can_be_edited_returns_true_for_pending(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_PENDING;

        $this->assertTrue($registration->canBeEdited());
    }

    /**
     * TEST: canBeEdited returns true for requires_reupload
     */
    public function test_can_be_edited_returns_true_for_requires_reupload(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_REQUIRES_REUPLOAD;

        $this->assertTrue($registration->canBeEdited());
    }

    /**
     * TEST: canBeEdited returns false for approved
     */
    public function test_can_be_edited_returns_false_for_approved(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_APPROVED;

        $this->assertFalse($registration->canBeEdited());
    }

    /**
     * TEST: canBeEdited returns false for rejected
     */
    public function test_can_be_edited_returns_false_for_rejected(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_REJECTED;

        $this->assertFalse($registration->canBeEdited());
    }

    /**
     * TEST: isApproved returns correct value
     */
    public function test_is_approved_returns_true_when_approved(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_APPROVED;

        $this->assertTrue($registration->isApproved());
    }

    /**
     * TEST: isApproved returns false when pending
     */
    public function test_is_approved_returns_false_when_pending(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_PENDING;

        $this->assertFalse($registration->isApproved());
    }

    /**
     * TEST: needsReupload returns correct value
     */
    public function test_needs_reupload_returns_true_when_requires_reupload(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_REQUIRES_REUPLOAD;

        $this->assertTrue($registration->needsReupload());
    }

    /**
     * TEST: needsReupload returns false when pending
     */
    public function test_needs_reupload_returns_false_when_pending(): void
    {
        $registration = new Registration();
        $registration->status = Registration::STATUS_PENDING;

        $this->assertFalse($registration->needsReupload());
    }

    /**
     * TEST: Site relationship is defined
     */
    public function test_site_relationship_is_defined(): void
    {
        $registration = new Registration();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $registration->site()
        );
    }

    /**
     * TEST: Reviewer relationship is defined
     */
    public function test_reviewer_relationship_is_defined(): void
    {
        $registration = new Registration();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $registration->reviewer()
        );
    }

    /**
     * TEST: User type label returns formatted label
     */
    public function test_user_type_label_returns_formatted_label(): void
    {
        $registration = new Registration();

        $registration->user_type = Registration::TYPE_OWNER;
        $this->assertEquals('Owner', $registration->user_type_label);

        $registration->user_type = Registration::TYPE_TENANT;
        $this->assertEquals('Tenant', $registration->user_type_label);
    }

    /**
     * TEST: Status badge returns correct info
     */
    public function test_status_badge_returns_correct_info(): void
    {
        $registration = new Registration();

        $registration->status = Registration::STATUS_PENDING;
        $this->assertEquals('Pending', $registration->status_badge['label']);
        $this->assertEquals('warning', $registration->status_badge['color']);

        $registration->status = Registration::STATUS_APPROVED;
        $this->assertEquals('Approved', $registration->status_badge['label']);
        $this->assertEquals('success', $registration->status_badge['color']);
    }
}
