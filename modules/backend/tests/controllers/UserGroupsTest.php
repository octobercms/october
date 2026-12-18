<?php

use Backend\Models\User;
use Backend\Models\UserRole;
use Backend\Models\UserGroup;
use Backend\Controllers\UserGroups;

require_once __DIR__.'/../fixtures/models/BackendUserFixture.php';

/**
 * UserGroupsTest covers the relation handlers available on the administrator groups controller.
 */
class UserGroupsTest extends PluginTestCase
{
    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * testRelationButtonDeleteKeepsGroupMembers ensures the delete button handler cannot delete the administrators in a group.
     */
    public function testRelationButtonDeleteKeepsGroupMembers()
    {
        $this->actingAsGroupManager();
        $group = $this->makeGroup();
        $member = $this->makeAdmin('member', true);
        $group->users()->add($member);

        $content = $this->runUpdateHandler($group, 'onRelationButtonDelete', ['checked' => [$member->id]]);

        $this->assertNotNull(User::find($member->id));
        $this->assertFalse($content['__ajax']['ok']);
    }

    /**
     * testRelationManageDeleteKeepsGroupMembers ensures the delete handler cannot delete the administrators in a group.
     */
    public function testRelationManageDeleteKeepsGroupMembers()
    {
        $this->actingAsGroupManager();
        $group = $this->makeGroup();
        $member = $this->makeAdmin('member');
        $group->users()->add($member);

        $content = $this->runUpdateHandler($group, 'onRelationManageDelete', ['checked' => [$member->id]]);

        $this->assertFalse($content['__ajax']['ok']);
        $this->assertNotNull(User::find($member->id));
    }

    /**
     * testRelationButtonRemoveDetachesGroupMember ensures a member can still be removed from the group without deleting the account.
     */
    public function testRelationButtonRemoveDetachesGroupMember()
    {
        $this->actingAsGroupManager();
        $group = $this->makeGroup();
        $member = $this->makeAdmin('member');
        $group->users()->add($member);

        $content = $this->runUpdateHandler($group, 'onRelationButtonRemove', ['checked' => [$member->id]]);

        $this->assertTrue($content['__ajax']['ok']);
        $this->assertNotNull(User::find($member->id));
        $this->assertEquals(0, $group->users()->count());
    }

    /**
     * runUpdateHandler runs an AJAX handler on the update page of a group and returns the response content.
     */
    protected function runUpdateHandler(UserGroup $group, string $handler, array $postback): array
    {
        $request = $this->getMockBuilder(\Illuminate\Http\Request::class)
            ->setConstructorArgs([[], ['_relation_field' => 'users'] + $postback, [], [], [], ['REQUEST_METHOD' => 'POST']])
            ->onlyMethods(['ajax', 'header'])
            ->getMock();

        $request->expects($this->any())->method('ajax')->willReturn(true);
        $request->expects($this->any())->method('header')->willReturnCallback(function ($key, $default = null) use ($handler) {
            return match ($key) {
                'X-AJAX-HANDLER' => $handler,
                'X-AJAX-PARTIALS' => '',
                'X-AJAX-FLASH' => null,
                'X-AJAX-PARTIAL' => null,
                default => $default,
            };
        });

        Request::swap($request);

        $controller = new UserGroups;
        self::setProtectedProperty($controller, 'action', 'update');
        self::setProtectedProperty($controller, 'params', [$group->id]);

        return self::callProtectedMethod($controller, 'execAjaxHandlers')
            ->toResponse(request())
            ->getOriginalContent();
    }

    /**
     * actingAsGroupManager signs in a non-superuser administrator holding admins.groups only.
     */
    protected function actingAsGroupManager(): void
    {
        $user = new BackendUserFixture;
        $user->withPermission(['general.backend' => 1, 'admins.groups' => 1]);

        $this->actingAs($user);
    }

    /**
     * makeGroup saves an empty administrator group.
     */
    protected function makeGroup(): UserGroup
    {
        $group = new UserGroup;
        $group->name = 'Notify Team';
        $group->code = 'notify-team';
        $group->save();

        return $group;
    }

    /**
     * makeAdmin saves an administrator to act as a group member.
     */
    protected function makeAdmin(string $login, bool $isSuperUser = false): User
    {
        $role = new UserRole;
        $role->name = $login.'-role';
        $role->permissions = ['general.backend' => 1];
        $role->save();

        $user = new User;
        $user->login = $login;
        $user->email = $login.'@test.com';
        $user->first_name = 'Test';
        $user->last_name = 'Admin';
        $user->password = 'secret99';
        $user->password_confirmation = 'secret99';
        $user->role_id = $role->id;
        $user->is_superuser = $isSuperUser;
        $user->save();

        return User::find($user->id);
    }
}
