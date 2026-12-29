<?php

use Cms\Classes\Page;
use Cms\Classes\Theme;
use Cms\Classes\PageCode;
use Cms\Classes\Controller;
use Tailor\Models\SubmissionRecord;
use Tailor\Components\SubmissionComponent;
use October\Rain\Database\ModelException;
use Illuminate\Support\Facades\Facade;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Http\UploadedFile;

class SubmissionComponentTest extends PluginTestCase
{
    /**
     * @var bool autoMigrateTailor migrates the tailor blueprints once for the reused database
     */
    protected $autoMigrateTailor = true;

    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    /**
     * testFormGetFieldsFilterByTag
     */
    public function testFormGetFieldsFilterByTag()
    {
        $component = $this->makeComponent();

        $allFields = $component->formGetFields();
        $this->assertCount(4, $allFields);
        $this->assertEquals(['step1'], $allFields[0]['tags']);

        $step1Fields = $component->formGetFields('step1');
        $this->assertEquals(['name', 'email', 'phone'], array_column($step1Fields, 'name'));

        $step3Fields = $component->formGetFields('step3');
        $this->assertEquals(['email'], array_column($step3Fields, 'name'));

        $this->assertCount(0, $component->formGetFields('bogus'));
    }

    /**
     * testFormGetFieldConfigByTagThrowsForUnknownTag
     */
    public function testFormGetFieldConfigByTagThrowsForUnknownTag()
    {
        $this->expectException(ApplicationException::class);
        $this->expectExceptionMessage('Unknown form tag');

        $this->makeComponent()->formGetFieldConfigByTag('bogus');
    }

    /**
     * testDeferRequiresWizardProperty
     */
    public function testDeferRequiresWizardProperty()
    {
        $component = $this->makeComponent(wizard: false);

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $this->expectException(ApplicationException::class);
        $this->expectExceptionMessage('not enabled');

        $component->onFormStep();
    }

    /**
     * testNonWizardSubmitIgnoresPartialRecords
     */
    public function testNonWizardSubmitIgnoresPartialRecords()
    {
        $wizard = $this->makeComponent();

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $wizard->onFormStep();
        $partialId = Session::get($wizard->formGetSessionKey());

        // A plain form sharing the blueprint must not complete the partial
        $plain = $this->makeComponent(wizard: false);
        $this->setPostData([
            'name' => 'Sam',
            'email' => 'sam@example.tld',
        ]);

        $plain->onFormSubmit();

        $partial = SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->find($partialId);
        $this->assertTrue((bool) $partial->is_partial_submission);
        $this->assertEquals('Jeff', $partial->name);
        $this->assertEquals(2, SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->count());

        // The in-flight wizard session survives the unrelated submit
        $this->assertEquals($partialId, Session::get($wizard->formGetSessionKey()));
    }

    /**
     * testStepRequiresFormStep
     */
    public function testStepRequiresFormStep()
    {
        $component = $this->makeComponent();
        $this->setPostData(['name' => 'Jeff']);

        $this->expectException(ApplicationException::class);
        $this->expectExceptionMessage('Missing step');

        $component->onFormStep();
    }

    /**
     * testGotoEmptyReturnsToStart
     */
    public function testGotoEmptyReturnsToStart()
    {
        $component = $this->makeComponent();
        $this->setPostData(['_form_goto' => '']);

        $component->onFormGoto();

        $this->assertEquals('', $component->getController()->vars['formTag']);
    }

    /**
     * testDeferCreatesPartialSubmission
     */
    public function testDeferCreatesPartialSubmission()
    {
        $component = $this->makeComponent();

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
            'phone' => '555-0100',
        ]);

        $component->onFormStep();

        $record = $this->findLastSubmission();
        $this->assertNotNull($record);
        $this->assertTrue((bool) $record->is_partial_submission);
        $this->assertEquals('partial', $record->status_code);
        $this->assertEquals('Jeff', $record->name);
        $this->assertEquals($record->getKey(), Session::get($component->formGetSessionKey()));
    }

    /**
     * testDeferValidatesOnlyTaggedFields
     */
    public function testDeferValidatesOnlyTaggedFields()
    {
        $component = $this->makeComponent();

        // Rules for step2+ fields must not block a step1 save
        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $component->onFormStep();
        $this->assertNotNull($this->findLastSubmission());

        // Rules for tagged fields still apply
        Session::forget($component->formGetSessionKey());
        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'not-an-email',
        ]);

        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('email');

        $component->onFormStep();
    }

    /**
     * testDeferIgnoresUntaggedFields
     */
    public function testDeferIgnoresUntaggedFields()
    {
        $component = $this->makeComponent();

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
            'needs' => 'Smuggled step2 value',
        ]);

        $component->onFormStep();

        $record = $this->findLastSubmission();
        $this->assertEmpty($record->needs);
    }

    /**
     * testMultiStepFlowCompletesSubmission
     */
    public function testMultiStepFlowCompletesSubmission()
    {
        $component = $this->makeComponent();

        // Step 1: capture the lead
        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
            'phone' => '555-0100',
        ]);

        $component->onFormStep();

        $lead = $this->findLastSubmission();
        $this->assertEquals('partial', $lead->status_code);

        // Step 2: add client needs to the same record
        $this->setPostData([
            '_form_step' => 'step2',
            'needs' => 'A new website please',
        ]);

        $component->onFormStep();

        // Final step: complete the submission
        $this->setPostData([
            'email' => 'jeff@example.tld',
        ]);

        $component->onFormSubmit();

        $record = $this->findLastSubmission();
        $this->assertEquals(1, SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->count());
        $this->assertEquals($lead->getKey(), $record->getKey());
        $this->assertFalse((bool) $record->is_partial_submission);
        $this->assertEquals('pending', $record->status_code);
        $this->assertEquals('Jeff', $record->name);
        $this->assertEquals('A new website please', $record->needs);
        $this->assertNull(Session::get($component->formGetSessionKey()));
    }

    /**
     * testGotoNavigatesWithoutSaving
     */
    public function testGotoNavigatesWithoutSaving()
    {
        $component = $this->makeComponent();

        // Advance to step 2 saving the lead
        $this->setPostData([
            '_form_step' => 'step1',
            '_form_goto' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $component->onFormStep();
        $lead = $this->findLastSubmission();
        $updatedAt = $lead->updated_at;

        // Go back to the start, no save, no new record
        $this->setPostData([
            '_form_goto' => '',
        ]);

        $component->onFormGoto();

        $this->assertEquals('', $component->getController()->vars['formTag']);

        $record = $this->findLastSubmission();
        $this->assertEquals($lead->getKey(), $record->getKey());
        $this->assertEquals(1, SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->count());
        $this->assertEquals('Jeff', $record->name);
        $this->assertEquals($updatedAt, $record->updated_at);
    }

    /**
     * testGotoSkipsValidationWithStrayFormStep
     */
    public function testGotoSkipsValidationWithStrayFormStep()
    {
        $component = $this->makeComponent();

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $component->onFormStep();

        // A Back button inside a step form serializes the hidden _form_step
        // input, but onFormGoto must not validate or save the current step
        $this->setPostData([
            '_form_step' => 'step1',
            '_form_goto' => '',
            'email' => 'not-an-email',
        ]);

        $component->onFormGoto();

        $this->assertEquals('', $component->getController()->vars['formTag']);
        $this->assertEquals('jeff@example.tld', $this->findLastSubmission()->email);
    }

    /**
     * testUpdatingExistingPartialIsNotThrottled
     */
    public function testUpdatingExistingPartialIsNotThrottled()
    {
        $component = $this->makeComponent();

        // Create the partial, then re-save the same record past the
        // throttle rate. Updates to an owned record must never be limited.
        $attempts = $component->formGetThrottleRate() + 2;
        for ($i = 0; $i < $attempts; $i++) {
            $this->setPostData([
                '_form_step' => 'step1',
                '_form_goto' => 'step1',
                'name' => 'Jeff ' . $i,
                'email' => 'jeff@example.tld',
            ]);

            $component->onFormStep();
        }

        $this->assertEquals(1, SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->count());
        $this->assertEquals('Jeff ' . ($attempts - 1), $this->findLastSubmission()->name);
    }

    /**
     * testFinalSubmitValidatesAllRules
     */
    public function testFinalSubmitValidatesAllRules()
    {
        $component = $this->makeComponent();

        // Step 2 alone captures needs without a name or email
        $this->setPostData([
            '_form_step' => 'step2',
            'needs' => 'A new website please',
        ]);

        $component->onFormStep();

        // The final submit enforces the full rule set
        $this->setPostData([]);

        $this->expectException(ModelException::class);

        $component->onFormSubmit();
    }

    /**
     * testCompletedSubmissionCannotBeReopened
     */
    public function testCompletedSubmissionCannotBeReopened()
    {
        $component = $this->makeComponent();

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $component->onFormStep();
        $recordId = Session::get($component->formGetSessionKey());

        $this->setPostData(['email' => 'jeff@example.tld']);
        $component->onFormSubmit();

        // A stale session value must not resolve the completed record
        Session::put($component->formGetSessionKey(), $recordId);
        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Mallory',
            'email' => 'mallory@example.tld',
        ]);

        $component->onFormStep();

        $original = SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->find($recordId);
        $this->assertEquals('Jeff', $original->name);
        $this->assertEquals(2, SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->count());
    }

    /**
     * testRequiredFileUploadFailsWithoutFile
     */
    public function testRequiredFileUploadFailsWithoutFile()
    {
        $component = $this->makeComponent(wizard: false, handle: 'UnitTest\Upload');

        $this->setPostData(['name' => 'Jeff']);

        try {
            $component->onFormSubmit();
            $this->fail('Expected validation to fail without a file');
        }
        catch (ModelException $ex) {
            $this->assertArrayHasKey('files', $ex->getErrors()->messages());
        }
    }

    /**
     * testRequiredFileUploadPassesWithFile
     */
    public function testRequiredFileUploadPassesWithFile()
    {
        $component = $this->makeComponent(wizard: false, handle: 'UnitTest\Upload');

        $this->setPostData(['name' => 'Jeff'], [
            'files' => [$this->makeUploadedFile('sample.txt')],
        ]);

        $component->onFormSubmit();

        $record = SubmissionRecord::inSection('UnitTest\Upload')->newQuery()->orderBy('id', 'desc')->first();
        $this->assertNotNull($record);
        $this->assertEquals('Jeff', $record->name);
        $this->assertEquals(1, $record->files()->count());

        // Remove the stored attachment from disk
        foreach ($record->files as $file) {
            $file->delete();
        }
    }

    /**
     * testRejectedPartialFollowsStandardRetention
     */
    public function testRejectedPartialFollowsStandardRetention()
    {
        $component = $this->makeComponent();

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'email' => 'jeff@example.tld',
        ]);

        $component->onFormStep();

        $record = $this->findLastSubmission();
        $uuid = $record->blueprint_uuid;

        // An admin rejects the abandoned partial
        $record->delete();

        // Backdate the rejection past the retention period
        Db::table($record->getTable())->where('id', $record->getKey())->update([
            'deleted_at' => now()->subDays(60),
        ]);

        $count = SubmissionRecord::purgeRejectedRecords($uuid);

        $this->assertEquals(1, $count);
        $this->assertNull($this->findLastSubmission());
    }

    /**
     * testHiddenFieldsAreNotRendered
     */
    public function testHiddenFieldsAreNotRendered()
    {
        $fields = $this->makeComponent(wizard: false, handle: 'UnitTest\Competition')->formGetFields();

        $this->assertEquals(['name', 'competition'], array_column($fields, 'name'));
        $this->assertEquals('hidden', $fields[1]['htmlType']);
        $this->assertEquals('Summer Draw', $fields[1]['default']);
    }

    /**
     * testHiddenFieldsIgnorePostback
     */
    public function testHiddenFieldsIgnorePostback()
    {
        $component = $this->makeComponent(wizard: false, handle: 'UnitTest\Competition');

        $this->setPostData([
            'name' => 'Jeff',
            'competition' => 'Summer Draw',
            'reviewer_notes' => 'Winner',
        ]);

        $component->onFormSubmit();

        $record = SubmissionRecord::inSection('UnitTest\Competition')->newQuery()->orderBy('id', 'desc')->first();
        $this->assertEquals('Jeff', $record->name);
        $this->assertEquals('Summer Draw', $record->competition);
        $this->assertNull($record->reviewer_notes);
    }

    /**
     * testHiddenFieldsIgnoreStepPostback
     */
    public function testHiddenFieldsIgnoreStepPostback()
    {
        $component = $this->makeComponent(handle: 'UnitTest\Competition');

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'reviewer_notes' => 'Winner',
        ]);

        $component->onFormStep();

        $record = SubmissionRecord::inSection('UnitTest\Competition')->newQuery()->orderBy('id', 'desc')->first();
        $this->assertEquals('Jeff', $record->name);
        $this->assertNull($record->reviewer_notes);
    }

    /**
     * testDefaultPartialRendersHiddenInput
     */
    public function testDefaultPartialRendersHiddenInput()
    {
        $html = $this->makeComponent(wizard: false, handle: 'UnitTest\Competition')->renderPartial('@default');

        $this->assertStringContainsString('type="hidden"', $html);
        $this->assertStringContainsString('value="Summer Draw"', $html);
        $this->assertStringNotContainsString('formField_competition', $html);
        $this->assertStringNotContainsString('reviewer_notes', $html);
    }

    /**
     * testDefaultPartialRendersSuccessMessage
     */
    public function testDefaultPartialRendersSuccessMessage()
    {
        $component = $this->makeComponent(wizard: false);

        $this->assertStringContainsString('Submit', $component->renderPartial('@default'));

        $component->getController()->vars['formSubmitted'] = true;

        $this->assertStringContainsString('Thank you for your submission!', $component->renderPartial('@default'));
    }

    /**
     * testStepIgnoresRejectedFieldTypes confirms a step drops the same field types as a full submit
     */
    public function testStepIgnoresRejectedFieldTypes()
    {
        $component = $this->makeComponent(true, 'UnitTest\Survey');

        $this->setPostData([
            '_form_step' => 'step1',
            'name' => 'Jeff',
            'banner' => '/private/secret.jpg',
        ]);

        $component->onFormStep();

        $record = SubmissionRecord::inSection('UnitTest\Survey')->newQuery()->orderBy('id', 'desc')->first();
        $this->assertNotNull($record);
        $this->assertEquals('Jeff', $record->name);
        $this->assertEmpty($record->banner);
    }

    /**
     * testSubmissionArrivesPending confirms submissions wait for moderation by default
     */
    public function testSubmissionArrivesPending()
    {
        $component = $this->makeComponent(wizard: false);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $component->onFormSubmit();

        $record = $this->findLastSubmission();
        $this->assertFalse((bool) $record->is_enabled);
        $this->assertEquals('pending', $record->status_code);
    }

    /**
     * testAutoApproveSubmissionArrivesApproved confirms the autoApprove option skips moderation
     */
    public function testAutoApproveSubmissionArrivesApproved()
    {
        $component = $this->makeComponent(wizard: false, handle: 'UnitTest\Competition');
        $this->setPostData(['name' => 'Jeff', 'is_enabled' => '0']);

        $component->onFormSubmit();

        $record = SubmissionRecord::inSection('UnitTest\Competition')->newQuery()->orderBy('id', 'desc')->first();
        $this->assertTrue((bool) $record->is_enabled);
        $this->assertEquals('approved', $record->status_code);
    }

    /**
     * testAutoApproveWaitsForWizardToComplete confirms a partial submission is never approved before it completes
     */
    public function testAutoApproveWaitsForWizardToComplete()
    {
        $component = $this->makeComponent(handle: 'UnitTest\Competition');
        $this->setPostData(['_form_step' => 'step1', 'name' => 'Jeff']);

        $component->onFormStep();

        $record = SubmissionRecord::inSection('UnitTest\Competition')->newQuery()->orderBy('id', 'desc')->first();
        $this->assertEquals('partial', $record->status_code);
        $this->assertFalse((bool) $record->is_enabled);

        $this->setPostData(['name' => 'Jeff']);

        $component->onFormSubmit();

        $record = SubmissionRecord::inSection('UnitTest\Competition')->newQuery()->find($record->getKey());
        $this->assertEquals('approved', $record->status_code);
        $this->assertTrue((bool) $record->is_enabled);
    }

    /**
     * testSpamSweepSkipsApprovedSubmissions confirms a moderator approval survives the spam sweep
     */
    public function testSpamSweepSkipsApprovedSubmissions()
    {
        $spam = $this->makeSubmissionFromIp('UnitTest\Contact', '10.0.0.1');
        $pending = $this->makeSubmissionFromIp('UnitTest\Contact', '10.0.0.1');
        $approved = $this->makeSubmissionFromIp('UnitTest\Contact', '10.0.0.1', true);

        $spam->rejectOtherSpamSubmissions();

        $query = SubmissionRecord::inSection('UnitTest\Contact')->newQuery();
        $this->assertNull((clone $query)->find($pending->getKey()));
        $this->assertNotNull((clone $query)->find($approved->getKey()));
    }

    /**
     * testSpamSweepIncludesAutoApprovedSubmissions confirms automatic approval does not protect spam
     */
    public function testSpamSweepIncludesAutoApprovedSubmissions()
    {
        $spam = $this->makeSubmissionFromIp('UnitTest\Competition', '10.0.0.1');
        $other = $this->makeSubmissionFromIp('UnitTest\Competition', '10.0.0.1');
        $elsewhere = $this->makeSubmissionFromIp('UnitTest\Competition', '10.0.0.2');

        $this->assertTrue((bool) $other->is_enabled);

        $spam->rejectOtherSpamSubmissions();

        $query = SubmissionRecord::inSection('UnitTest\Competition')->newQuery();
        $this->assertNull((clone $query)->find($other->getKey()));
        $this->assertNotNull((clone $query)->find($elsewhere->getKey()));
    }

    /**
     * testNotifyEmailSendsToConfiguredAddresses confirms notifyEmail sends without an admin group
     */
    public function testNotifyEmailSendsToConfiguredAddresses()
    {
        $recipients = $this->captureMailRecipients();

        $component = $this->makeComponent(wizard: false, handle: 'UnitTest\Competition');
        $this->setPostData(['name' => 'Jeff']);

        $component->onFormSubmit();

        $this->assertEquals([['draws@example.tld']], $recipients->getArrayCopy());
    }

    /**
     * testNoNotificationWithoutRecipients confirms nothing is sent when no recipients are configured
     */
    public function testNoNotificationWithoutRecipients()
    {
        $recipients = $this->captureMailRecipients();

        $component = $this->makeComponent(wizard: false);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $component->onFormSubmit();

        $this->assertCount(0, $recipients);
    }

    /**
     * testSubmitWithoutRedirectUpdatesInPlace confirms the default behavior keeps the visitor on the page
     */
    public function testSubmitWithoutRedirectUpdatesInPlace()
    {
        $component = $this->makeComponent(wizard: false);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $this->assertNull($component->onFormSubmit());
        $this->assertTrue($component->getController()->vars['formSubmitted']);
        $this->assertNull(Session::get($component->formGetSubmittedSessionKey()));
    }

    /**
     * testRedirectRestoresRecordOnTargetPage confirms the redirect page can display the submitted record
     */
    public function testRedirectRestoresRecordOnTargetPage()
    {
        $component = $this->makeComponent(wizard: false, properties: ['redirect' => 'index']);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $response = $component->onFormSubmit();

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);
        $this->assertEquals(url('/'), $response->getTargetUrl());

        $record = $this->findLastSubmission();
        $this->assertEquals($record->getKey(), Session::get($component->formGetSubmittedSessionKey()));

        // The target page restores the record for its own submission component
        $target = $this->makeComponent(wizard: false);
        $target->onRun();

        $this->assertTrue($target->getController()->vars['formSubmitted']);
        $this->assertEquals($record->getKey(), $target->getController()->vars['formModel']->getKey());
        $this->assertEquals('Jeff', $target->getController()->vars['formModel']->name);
    }

    /**
     * testRedirectFillsBaseIdentifierParam confirms the redirect page URL carries the record base identifier
     */
    public function testRedirectFillsBaseIdentifierParam()
    {
        $component = $this->makeComponent(wizard: false, properties: ['redirect' => 'submission-thanks']);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $response = $component->onFormSubmit();

        $record = $this->findLastSubmission();
        $this->assertNotEmpty($record->baseid);
        $this->assertEquals(url('/submission/thanks/'.$record->baseid), $response->getTargetUrl());
    }

    /**
     * testRedirectRecordIsScopedToBlueprint confirms another blueprint never restores the record
     */
    public function testRedirectRecordIsScopedToBlueprint()
    {
        $component = $this->makeComponent(wizard: false, properties: ['redirect' => 'index']);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $component->onFormSubmit();

        $other = $this->makeComponent(wizard: false, handle: 'UnitTest\Competition');
        $other->onRun();

        $this->assertArrayNotHasKey('formModel', $other->getController()->vars);
    }

    /**
     * testRedirectToUnknownPageUpdatesInPlace confirms a missing page never loses the submission
     */
    public function testRedirectToUnknownPageUpdatesInPlace()
    {
        $component = $this->makeComponent(wizard: false, properties: ['redirect' => 'missing-page']);
        $this->setPostData(['name' => 'Jeff', 'email' => 'jeff@example.tld']);

        $this->assertNull($component->onFormSubmit());
        $this->assertTrue($component->getController()->vars['formSubmitted']);
        $this->assertNotNull($this->findLastSubmission());
        $this->assertNull(Session::get($component->formGetSubmittedSessionKey()));
    }

    /**
     * makeComponent builds a submission component wired to a CMS controller
     */
    protected function makeComponent(bool $wizard = true, string $handle = 'UnitTest\Contact', array $properties = []): SubmissionComponent
    {
        $theme = Theme::load('test');
        $controller = new Controller($theme);
        $page = Page::load($theme, 'ajax-test.htm');
        $pageCode = new PageCode($page, null, $controller);

        $component = new SubmissionComponent($pageCode, [
            'handle' => $handle,
            'wizard' => $wizard,
        ] + $properties);

        $component->name = $component->alias = 'submission';
        $component->init();

        return $component;
    }

    /**
     * setPostData swaps the request for a POST containing the given data and files
     */
    protected function setPostData(array $data, array $files = []): void
    {
        $this->app->instance('request', HttpRequest::create('/', 'POST', $data, [], $files));
        Facade::clearResolvedInstance('request');
    }

    /**
     * makeUploadedFile builds a test upload from a generated temp file
     */
    protected function makeUploadedFile(string $fileName): UploadedFile
    {
        $path = temp_path($fileName);
        file_put_contents($path, 'Sample upload content');

        return new UploadedFile($path, $fileName, 'text/plain', null, true);
    }

    /**
     * makeSubmissionFromIp saves a submission from a visitor IP address, optionally approved by a moderator
     */
    protected function makeSubmissionFromIp(string $handle, string $ip, bool $approve = false): SubmissionRecord
    {
        $record = SubmissionRecord::inSection($handle);
        $record->name = 'Jeff';
        $record->submitted_ip = $ip;
        if ($handle === 'UnitTest\Contact') {
            $record->email = 'jeff@example.tld';
        }
        $record->save();

        if ($approve) {
            $record->is_enabled = true;
            $record->save();
        }

        return $record;
    }

    /**
     * captureMailRecipients collects the recipient addresses of each mail sent, without sending it
     */
    protected function captureMailRecipients(): ArrayObject
    {
        $recipients = new ArrayObject;

        Event::listen('mailer.prepareSend', function ($mailer, $view, $message) use ($recipients) {
            $recipients[] = array_map(static fn ($address) => $address->getAddress(), $message->getTo());
            return false;
        });

        return $recipients;
    }

    /**
     * findLastSubmission returns the most recently created contact submission
     */
    protected function findLastSubmission(): ?SubmissionRecord
    {
        return SubmissionRecord::inSection('UnitTest\Contact')->newQuery()->orderBy('id', 'desc')->first();
    }
}
