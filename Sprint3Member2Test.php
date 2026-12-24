<?php

namespace Tests\Feature;

use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\TestRequest;
use App\Models\Visit;
use Tests\MedlyTestCase;

// Sprint 3, Member 2: F9 Pending Test Reports, F10 Health Summary Export, F7 close rule.
class Sprint3Member2Test extends MedlyTestCase
{
    private function visitFor($user, ?FamilyMember $member = null): Visit
    {
        $member ??= $this->makeMember($user);

        return Visit::create([
            'family_member_id' => $member->id, 'doctor_name' => 'Dr Rahman',
            'visit_date' => now()->subDays(3)->toDateString(), 'diagnosis' => 'Fever',
        ]);
    }

    private function testFor(Visit $visit, array $overrides = []): TestRequest
    {
        return TestRequest::create($overrides + [
            'visit_id' => $visit->id, 'family_member_id' => $visit->family_member_id, 'test_name' => 'Blood test',
            'ordered_date' => now()->subDays(3)->toDateString(), 'expected_date' => now()->addDays(2)->toDateString(),
        ]);
    }

    // ---------- F9 Pending Test Report Tracker ----------

    public function test_f9_a_test_can_be_added_to_an_open_visit(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);

        $this->actingAs($user)->post(route('tests.store'), [
            'visit_id' => $visit->id, 'test_name' => 'Chest X-ray',
            'ordered_date' => now()->toDateString(), 'expected_date' => now()->addDays(3)->toDateString(),
        ])->assertRedirect(route('tests.index'));

        $this->assertDatabaseHas('test_requests', [
            'test_name' => 'Chest X-ray', 'status' => 'pending',
            'visit_id' => $visit->id, 'family_member_id' => $visit->family_member_id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'test.ordered']);
        $this->actingAs($user)->get(route('tests.index'))->assertOk()->assertSee('Chest X-ray');
    }

    public function test_f9_dates_are_validated(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);

        $this->actingAs($user)->post(route('tests.store'), [
            'visit_id' => $visit->id, 'test_name' => 'Blood test',
            'ordered_date' => now()->toDateString(), 'expected_date' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('expected_date');

        $this->actingAs($user)->post(route('tests.store'), [
            'visit_id' => $visit->id, 'test_name' => '', 'ordered_date' => now()->addDay()->toDateString(), 'expected_date' => now()->addDays(5)->toDateString(),
        ])->assertSessionHasErrors(['test_name', 'ordered_date']);

        $this->assertSame(0, TestRequest::count());
    }

    public function test_f9_late_tests_show_as_overdue_and_can_be_filtered(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);
        $late = $this->testFor($visit, ['test_name' => 'Late urine test', 'expected_date' => now()->subDays(2)->toDateString()]);
        $fine = $this->testFor($visit, ['test_name' => 'Fresh lipid test']);

        $this->assertTrue($late->isOverdue());
        $this->assertFalse($fine->isOverdue());

        $response = $this->actingAs($user)->get(route('tests.index'))->assertOk();
        $this->assertSame(1, $response->viewData('counts')['overdue']);
        $this->assertSame(2, $response->viewData('counts')['pending']);

        $this->actingAs($user)->get(route('tests.index', ['status' => 'overdue']))
            ->assertOk()->assertSee('Late urine test')->assertDontSee('Fresh lipid test');
    }

    public function test_f9_a_report_can_be_marked_received_and_linked_to_a_document(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);
        $test = $this->testFor($visit);
        $document = MedicalDocument::create([
            'family_member_id' => $visit->family_member_id, 'title' => 'Blood report', 'type' => 'Test report',
            'document_date' => now()->toDateString(), 'file_path' => 'documents/x.pdf', 'original_name' => 'x.pdf', 'size' => 100,
        ]);

        $this->actingAs($user)->get(route('tests.receive', $test))->assertOk()->assertSee('Blood report');

        $this->actingAs($user)->patch(route('tests.markReceived', $test), ['medical_document_id' => $document->id])
            ->assertRedirect(route('tests.index'));

        $test->refresh();
        $this->assertSame('received', $test->status);
        $this->assertSame($document->id, $test->medical_document_id);
        $this->assertNotNull($test->received_at);
        $this->assertFalse($test->isOverdue());
        $this->assertDatabaseHas('audit_logs', ['action' => 'test.received']);

        // It cannot be received twice.
        $this->actingAs($user)->patch(route('tests.markReceived', $test))->assertStatus(422);
    }

    public function test_f9_a_document_of_someone_else_cannot_be_linked(): void
    {
        $user = $this->makeUser();
        $test = $this->testFor($this->visitFor($user));

        $otherMember = $this->makeMember($user, 'Other person');
        $wrongDocument = MedicalDocument::create([
            'family_member_id' => $otherMember->id, 'title' => 'Not theirs', 'type' => 'Other',
            'document_date' => now()->toDateString(), 'file_path' => 'documents/y.pdf', 'original_name' => 'y.pdf', 'size' => 100,
        ]);

        $this->actingAs($user)->patch(route('tests.markReceived', $test), ['medical_document_id' => $wrongDocument->id])->assertNotFound();
        $this->assertSame('pending', $test->fresh()->status);
    }

    public function test_f9_a_test_can_be_dismissed_and_privacy_is_kept(): void
    {
        $user = $this->makeUser();
        $test = $this->testFor($this->visitFor($user));
        $stranger = $this->makeUser();

        $this->actingAs($stranger)->get(route('tests.receive', $test))->assertForbidden();
        $this->actingAs($stranger)->patch(route('tests.dismiss', $test))->assertForbidden();
        $this->actingAs($stranger)->delete(route('tests.destroy', $test))->assertForbidden();
        $this->actingAs($stranger)->get(route('tests.index'))->assertOk()->assertDontSee('Blood test');

        $this->actingAs($user)->patch(route('tests.dismiss', $test))->assertRedirect(route('tests.index'));
        $this->assertSame('dismissed', $test->fresh()->status);
    }

    // ---------- F7 finish: the close rule ----------

    public function test_f7_a_visit_with_pending_tests_cannot_be_closed(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);
        $test = $this->testFor($visit, ['test_name' => 'Thyroid panel']);

        $this->assertFalse($visit->canBeClosed());

        $this->actingAs($user)->patch(route('visits.close', $visit))
            ->assertRedirect(route('visits.index'))
            ->assertSessionHas('error');
        $this->assertStringContainsString('Thyroid panel', session('error'));
        $this->assertSame('open', $visit->fresh()->status);

        // Once the test is dismissed (or received), the visit can be closed.
        $this->actingAs($user)->patch(route('tests.dismiss', $test));
        $this->actingAs($user)->patch(route('visits.close', $visit))->assertSessionHas('status');

        $visit->refresh();
        $this->assertTrue($visit->isClosed());
        $this->assertNotNull($visit->closed_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'visit.closed']);
    }

    public function test_f7_closed_visits_take_no_new_tests_until_reopened(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);
        $data = [
            'visit_id' => $visit->id, 'test_name' => 'Late addition',
            'ordered_date' => now()->toDateString(), 'expected_date' => now()->addDays(2)->toDateString(),
        ];

        $this->actingAs($user)->patch(route('visits.close', $visit));
        $this->actingAs($user)->post(route('tests.store'), $data)->assertSessionHasErrors('visit_id');

        $this->actingAs($user)->patch(route('visits.reopen', $visit));
        $this->assertSame('open', $visit->fresh()->status);
        $this->actingAs($user)->post(route('tests.store'), $data)->assertSessionHasNoErrors();
    }

    public function test_f7_the_visits_page_shows_status_and_pending_tests(): void
    {
        $user = $this->makeUser();
        $visit = $this->visitFor($user);
        $this->testFor($visit);

        $this->actingAs($user)->get(route('visits.index'))
            ->assertOk()->assertSee('Open')->assertSee('1 test pending')->assertSee('Close visit');

        $this->actingAs($this->makeUser())->patch(route('visits.close', $visit))->assertForbidden();
    }

    // ---------- F10 Health Summary Export ----------

    private function requireDompdf(): void
    {
        if (! class_exists(\Dompdf\Dompdf::class)) {
            $this->markTestSkipped('Install the PDF library first: composer require dompdf/dompdf');
        }
    }

    public function test_f10_the_export_page_loads(): void
    {
        $user = $this->makeUser();
        $this->makeMember($user);

        $this->actingAs($user)->get(route('export.create'))->assertOk()->assertSee('Download PDF')->assertSee('Doctor visits');
    }

    public function test_f10_a_pdf_is_downloaded_and_logged(): void
    {
        $this->requireDompdf();
        $user = $this->makeUser();
        $visit = $this->visitFor($user);

        $response = $this->actingAs($user)->post(route('export.generate'), [
            'family_member_id' => $visit->family_member_id,
            'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString(),
            'sections' => ['profile', 'visits', 'tests', 'medicines'],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'summary.exported', 'family_member_id' => $visit->family_member_id]);
    }

    public function test_f10_validation_and_privacy(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $base = ['family_member_id' => $member->id, 'from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString(), 'sections' => ['visits']];

        $this->actingAs($user)->post(route('export.generate'), array_merge($base, ['sections' => []]))->assertSessionHasErrors('sections');
        $this->actingAs($user)->post(route('export.generate'), array_merge($base, ['sections' => ['secrets']]))->assertSessionHasErrors('sections.0');
        $this->actingAs($user)->post(route('export.generate'), array_merge($base, ['from' => now()->toDateString(), 'to' => now()->subMonth()->toDateString()]))
            ->assertSessionHasErrors('to');

        $this->actingAs($this->makeUser())->post(route('export.generate'), $base)->assertForbidden();
    }

    public function test_f10_the_builder_returns_only_the_chosen_sections_for_the_period(): void
    {
        $user = $this->makeUser();
        $member = $this->makeMember($user);
        $inside = Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Inside', 'visit_date' => now()->subDays(5)->toDateString()]);
        Visit::create(['family_member_id' => $member->id, 'doctor_name' => 'Outside', 'visit_date' => now()->subYears(2)->toDateString()]);

        $summary = \App\Services\HealthSummaryBuilder::build($member, now()->subMonth(), now(), ['visits']);

        $this->assertSame(['visits'], $summary['sections']);
        $this->assertCount(1, $summary['visits']);
        $this->assertSame($inside->id, $summary['visits']->first()->id);
        $this->assertArrayNotHasKey('medicines', $summary);
    }
}
