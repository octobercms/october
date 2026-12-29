<?php

use Tailor\Classes\Blueprint\SubmissionBlueprint;

class SubmissionBlueprintTest extends TestCase
{
    public function testNotifyDefaults()
    {
        $blueprint = new SubmissionBlueprint;

        $this->assertNull($blueprint->getNotifyGroup());
        $this->assertEquals([], $blueprint->getNotifyEmails());
        $this->assertEquals('tailor:submission', $blueprint->getNotifyTemplate());
        $this->assertEquals('email', $blueprint->getNotifyReplyTo());
    }

    public function testNotifyEmailAcceptsSingleAddress()
    {
        $blueprint = new SubmissionBlueprint([
            'submission' => ['notifyEmail' => ' sales@example.tld ']
        ]);

        $this->assertEquals(['sales@example.tld'], $blueprint->getNotifyEmails());
    }

    public function testNotifyEmailAcceptsListAndDropsInvalidAddresses()
    {
        $blueprint = new SubmissionBlueprint([
            'submission' => ['notifyEmail' => ['sales@example.tld', 'not-an-email', ['nested'], 'support@example.tld']]
        ]);

        $this->assertEquals(['sales@example.tld', 'support@example.tld'], $blueprint->getNotifyEmails());
    }

    public function testWorkflowDefaults()
    {
        $blueprint = new SubmissionBlueprint;

        $this->assertFalse($blueprint->isReadOnly());
        $this->assertFalse($blueprint->useAutoApprove());
        $this->assertFalse($blueprint->isEntryEnabledByDefault());
    }

    public function testWorkflowConfiguration()
    {
        $blueprint = new SubmissionBlueprint([
            'submission' => [
                'readOnly' => true,
                'autoApprove' => true,
            ]
        ]);

        $this->assertTrue($blueprint->isReadOnly());
        $this->assertTrue($blueprint->useAutoApprove());
        $this->assertTrue($blueprint->isEntryEnabledByDefault());
    }

    public function testNotifyConfiguration()
    {
        $blueprint = new SubmissionBlueprint([
            'submission' => [
                'notifyGroup' => 'contact-team',
                'notifyTemplate' => 'backend:contact-form',
                'notifyReplyTo' => 'author_email',
            ]
        ]);

        $this->assertEquals('contact-team', $blueprint->getNotifyGroup());
        $this->assertEquals('backend:contact-form', $blueprint->getNotifyTemplate());
        $this->assertEquals('author_email', $blueprint->getNotifyReplyTo());
    }
}
