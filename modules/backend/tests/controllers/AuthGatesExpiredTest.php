<?php

use Backend\Models\User;
use Backend\Controllers\AuthGates;
use October\Rain\Auth\AuthException;

/**
 * AuthGatesExpiredTest covers the page that asks a user whose password has expired
 * to choose a new one.
 */
class AuthGatesExpiredTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * tearDown clears the postback between tests
     */
    public function tearDown(): void
    {
        request()->setMethod('GET');
        request()->request->replace();

        parent::tearDown();
    }

    public function testWrongCurrentPasswordsCountTowardsTheSigninLock()
    {
        $alice = $this->actingAsExpiredUser();

        for ($i = 0; $i < 5; $i++) {
            try {
                $this->submitExpired('wrong-password', 'new-password1');
                $this->fail('Expected the wrong password to be refused');
            }
            catch (ApplicationException) {
            }
        }

        // The right password is refused as well while the lock lasts
        try {
            $this->submitExpired('secret99', 'new-password1');
            $this->fail('Expected the locked out attempt to be refused');
        }
        catch (AuthException $ex) {
            $this->assertEquals(301, $ex->getCode());
        }

        $this->assertTrue(User::find($alice->id)->checkPassword('secret99'));
    }

    //
    // Helpers
    //

    /**
     * actingAsExpiredUser signs in a saved administrator whose password must be changed
     */
    protected function actingAsExpiredUser(): User
    {
        $user = new User;
        $user->login = 'alice';
        $user->email = 'alice@test.com';
        $user->first_name = 'Test';
        $user->last_name = 'Admin';
        $user->password = 'secret99';
        $user->password_confirmation = 'secret99';
        $user->is_superuser = true;
        $user->save();

        User::where('id', $user->id)->update(['is_password_expired' => true]);

        $user = User::find($user->id);
        $this->actingAs($user);

        return $user;
    }

    /**
     * submitExpired posts the expired password form
     */
    protected function submitExpired(string $currentPassword, string $newPassword)
    {
        request()->setMethod('POST');
        request()->request->replace([
            'current_password' => $currentPassword,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ]);

        return self::callProtectedMethod(new AuthGates, 'expired_onSubmit');
    }
}
