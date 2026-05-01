<?php

namespace Tests\Unit\Models;

use App\Models\RequestTypeConfig;
use Tests\TestCase;

/**
 * RequestTypeConfigTest - Unit Tests for RequestTypeConfig Model
 *
 * WHY THESE TESTS MATTER:
 * ========================
 * RequestTypeConfig controls what request types are available per site
 * and their rules (pricing, limits). If casts or relationships break,
 * residents see wrong pricing or can't submit requests.
 */
class RequestTypeConfigTest extends TestCase
{
    /**
     * TEST: Settings is cast as array (JSON column)
     *
     * WHY: Settings stores pricing, limits, and field config as JSON.
     * Without casting, code would get a raw string instead of an array.
     */
    public function test_settings_cast_as_array(): void
    {
        $config = new RequestTypeConfig();
        $casts = $config->getCasts();

        $this->assertEquals('array', $casts['settings']);
    }

    /**
     * TEST: is_enabled is cast as boolean
     *
     * WHY: Database stores 0/1, but code expects true/false.
     * Without casting, `$config->is_enabled === true` would fail.
     */
    public function test_is_enabled_cast_as_boolean(): void
    {
        $config = new RequestTypeConfig();
        $casts = $config->getCasts();

        $this->assertEquals('boolean', $casts['is_enabled']);
    }

    /**
     * TEST: Fillable attributes include required fields
     */
    public function test_fillable_attributes_include_required_fields(): void
    {
        $config = new RequestTypeConfig();
        $fillable = $config->getFillable();

        $this->assertContains('site_id', $fillable);
        $this->assertContains('type', $fillable);
        $this->assertContains('is_enabled', $fillable);
        $this->assertContains('settings', $fillable);
    }

    /**
     * TEST: Site relationship is defined
     */
    public function test_site_relationship_is_defined(): void
    {
        $config = new RequestTypeConfig();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\BelongsTo::class,
            $config->site()
        );
    }

    /**
     * TEST: Requests relationship is defined
     */
    public function test_requests_relationship_is_defined(): void
    {
        $config = new RequestTypeConfig();

        $this->assertInstanceOf(
            \Illuminate\Database\Eloquent\Relations\HasMany::class,
            $config->requests()
        );
    }
}
