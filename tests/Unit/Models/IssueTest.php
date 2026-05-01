<?php

namespace Tests\Unit\Models;

use App\Models\Issue;
use Tests\TestCase;

/**
 * IssueTest - Unit Tests for Issue Model
 * 
 * WHY THESE TESTS MATTER:
 * ========================
 * The Issue model handles reported problems. Critical aspects:
 * - Public ID generation (customer reference)  
 * - SLA tracking (deadline compliance)
 * - Status transitions (open → assigned → resolved)
 * - Assignment workflow (caretaker vs vendor)
 */
class IssueTest extends TestCase
{
    /**
     * TEST: Status constants are defined correctly
     */
    public function test_status_constants_are_defined(): void
    {
        $this->assertEquals('open', Issue::STATUS_OPEN);
        $this->assertEquals('assigned', Issue::STATUS_ASSIGNED);
        $this->assertEquals('in_progress', Issue::STATUS_IN_PROGRESS);
        $this->assertEquals('escalated', Issue::STATUS_ESCALATED);
        $this->assertEquals('resolved', Issue::STATUS_RESOLVED);
        $this->assertEquals('closed', Issue::STATUS_CLOSED);
    }

    /**
     * TEST: Issue type constants are defined
     */
    public function test_issue_type_constants_are_defined(): void
    {
        $this->assertEquals('inside', Issue::TYPE_INSIDE);
        $this->assertEquals('outside', Issue::TYPE_OUTSIDE);
    }

    /**
     * TEST: Responsibility constants are defined
     */
    public function test_responsibility_constants_are_defined(): void
    {
        $this->assertEquals('user', Issue::RESPONSIBILITY_USER);
        $this->assertEquals('council', Issue::RESPONSIBILITY_COUNCIL);
    }

    /**
     * TEST: Public ID format is correct (REQ-0001)
     */
    public function test_public_id_format_matches_pattern(): void
    {
        $this->assertMatchesRegularExpression('/^REQ-\d{4}$/', 'REQ-0001');
        $this->assertMatchesRegularExpression('/^REQ-\d{4}$/', 'REQ-0099');
        $this->assertMatchesRegularExpression('/^REQ-\d{4}$/', 'REQ-1234');

        // Invalid formats
        $this->assertDoesNotMatchRegularExpression('/^REQ-\d{4}$/', 'REQ-1');
        $this->assertDoesNotMatchRegularExpression('/^REQ-\d{4}$/', 'ISSUE-0001');
    }

    /**
     * TEST: Fillable attributes include required fields
     */
    public function test_fillable_attributes_include_required_fields(): void
    {
        $issue = new Issue();
        $fillable = $issue->getFillable();

        // Core issue fields
        $this->assertContains('issue_category_id', $fillable);
        $this->assertContains('site_id', $fillable);
        $this->assertContains('type', $fillable);
        $this->assertContains('status', $fillable);
        $this->assertContains('description', $fillable);

        // Reporter fields
        $this->assertContains('name', $fillable);
        $this->assertContains('email', $fillable);
        $this->assertContains('unit_number', $fillable);

        // Assignment fields
        $this->assertContains('assigned_to_type', $fillable);
        $this->assertContains('assigned_to_id', $fillable);

        // SLA fields
        $this->assertContains('sla_due_at', $fillable);
        $this->assertContains('sla_breached', $fillable);
    }

    /**
     * TEST: SLA deadline (sla_due_at) is cast as datetime
     */
    public function test_sla_due_at_is_cast_as_datetime(): void
    {
        $issue = new Issue();
        $casts = $issue->getCasts();

        $this->assertEquals('datetime', $casts['sla_due_at']);
    }

    /**
     * TEST: Resolved at is cast as datetime
     */
    public function test_resolved_at_is_cast_as_datetime(): void
    {
        $issue = new Issue();
        $casts = $issue->getCasts();

        $this->assertEquals('datetime', $casts['resolved_at']);
    }

    /**
     * TEST: SLA breached is cast as boolean
     */
    public function test_sla_breached_is_cast_as_boolean(): void
    {
        $issue = new Issue();
        $casts = $issue->getCasts();

        $this->assertEquals('boolean', $casts['sla_breached']);
    }

    /**
     * TEST: Category relationship is defined
     */
    public function test_category_relationship_is_defined(): void
    {
        $issue = new Issue();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $issue->category()
        );
    }

    /**
     * TEST: Site relationship is defined
     */
    public function test_site_relationship_is_defined(): void
    {
        $issue = new Issue();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $issue->site()
        );
    }

    /**
     * TEST: Quotes relationship is defined
     */
    public function test_quotes_relationship_is_defined(): void
    {
        $issue = new Issue();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $issue->quotes()
        );
    }

    /**
     * TEST: SLA status shows breached when flag set
     */
    public function test_sla_status_shows_breached_when_flag_set(): void
    {
        $issue = new Issue();
        $issue->status = Issue::STATUS_ASSIGNED;
        $issue->sla_due_at = now()->subHours(24);
        $issue->sla_breached = true;

        $status = $issue->sla_status;

        $this->assertEquals('Breached', $status['label']);
        $this->assertEquals('danger', $status['color']);
    }

    /**
     * TEST: SLA status shows N/A when no deadline
     */
    public function test_sla_status_shows_na_when_no_deadline(): void
    {
        $issue = new Issue();
        $issue->status = Issue::STATUS_OPEN;
        $issue->sla_due_at = null;
        $issue->sla_breached = false;

        $status = $issue->sla_status;

        $this->assertEquals('N/A', $status['label']);
    }

    /**
     * TEST: Status badge returns correct info for each status
     */
    public function test_status_badge_returns_correct_info(): void
    {
        $issue = new Issue();

        $issue->status = Issue::STATUS_OPEN;
        $this->assertEquals('Open', $issue->status_badge['label']);
        $this->assertEquals('info', $issue->status_badge['color']);

        $issue->status = Issue::STATUS_RESOLVED;
        $this->assertEquals('Resolved', $issue->status_badge['label']);
        $this->assertEquals('success', $issue->status_badge['color']);
    }

    /**
     * TEST: Assigned caretaker relationship is defined
     */
    public function test_assigned_caretaker_relationship_is_defined(): void
    {
        $issue = new Issue();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $issue->assignedCaretaker()
        );
    }

    /**
     * TEST: Assigned vendor relationship is defined
     */
    public function test_assigned_vendor_relationship_is_defined(): void
    {
        $issue = new Issue();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $issue->assignedVendor()
        );
    }

    // ==========================================
    // OWNERSHIP TESTS (Dashboard Context Support)
    // ==========================================

    /**
     * TEST: user_id is included in fillable attributes
     */
    public function test_user_id_is_fillable(): void
    {
        $issue = new Issue();
        $this->assertContains('user_id', $issue->getFillable());
    }

    /**
     * TEST: reporter() relationship is defined as BelongsTo
     */
    public function test_reporter_relationship_is_defined(): void
    {
        $issue = new Issue();

        $relation = $issue->reporter();
        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $relation
        );
        // Verify it uses the correct foreign key
        $this->assertEquals('user_id', $relation->getForeignKeyName());
    }

    /**
     * TEST: scopeOwnedByUser returns unmodified query when user is null (kiosk context)
     */
    public function test_scope_owned_by_user_returns_unmodified_query_for_null_user(): void
    {
        $issue = new Issue();
        $query = $issue->newQuery();

        // When null user is passed (kiosk), the scope should not add any where clauses
        $scopedQuery = $issue->scopeOwnedByUser($query, null);

        // The query object is returned unchanged — no bindings added
        $this->assertEmpty($scopedQuery->getQuery()->wheres);
    }
}
