<?php

use Carbon\Carbon;
use Backend\Models\User;

/**
 * BackendUserPasswordExpiryTest covers when a password is old enough that the
 * password policy asks for a new one.
 */
class BackendUserPasswordExpiryTest extends TestCase
{
    /**
     * setUp fixes the clock
     */
    public function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 11, 18, 10, 0, 0));
    }

    /**
     * tearDown restores the clock
     */
    public function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function testPasswordExpiresAfterTheExpireDays()
    {
        Config::set('backend.password_policy.expire_days', 90);

        $this->assertFalse($this->makeUser(Carbon::now()->subDays(89))->hasPasswordExpired());
        $this->assertTrue($this->makeUser(Carbon::now()->subDays(91))->hasPasswordExpired());
    }

    public function testExpiryCountsFromCreationWhenThePasswordWasNeverChanged()
    {
        Config::set('backend.password_policy.expire_days', 90);

        $this->assertTrue($this->makeUser(null, Carbon::now()->subDays(91))->hasPasswordExpired());
        $this->assertFalse($this->makeUser(null, Carbon::now()->subDays(89))->hasPasswordExpired());
    }

    public function testPasswordNeverExpiresWhenExpireDaysIsOff()
    {
        Config::set('backend.password_policy.expire_days', false);

        $this->assertFalse($this->makeUser(Carbon::now()->subDays(1000))->hasPasswordExpired());
    }

    /**
     * makeUser returns a user whose password was changed and who was created at the given times
     */
    protected function makeUser(?Carbon $changedAt, ?Carbon $createdAt = null): User
    {
        $user = new User;
        $user->password_changed_at = $changedAt;
        $user->created_at = $createdAt;

        return $user;
    }
}
