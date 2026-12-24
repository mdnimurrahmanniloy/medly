<?php

namespace Tests\Feature;

use App\Models\FamilyMember;
use App\Models\MedicalDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseFileStorageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private FamilyMember $member;

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.default' => 'database']);

        $this->user = User::factory()->create();
        $this->member = FamilyMember::forceCreate([
            'user_id' => $this->user->id, 'name' => 'Test Person', 'relationship' => 'Self', 'date_of_birth' => '1990-01-01',
        ]);
    }

    private function upload(string $contents): MedicalDocument
    {
        $this->actingAs($this->user)->post(route('documents.store'), [
            'family_member_id' => $this->member->id,
            'title' => 'Blood test',
            'type' => MedicalDocument::TYPES[0],
            'document_date' => today()->toDateString(),
            'file' => UploadedFile::fake()->createWithContent('report.pdf', $contents),
        ])->assertSessionHasNoErrors();

        return MedicalDocument::latest('id')->firstOrFail();
    }

    public function test_an_uploaded_file_is_kept_in_the_database_and_comes_back_unchanged(): void
    {
        // Every possible byte, up to almost 5 MB, to be sure nothing is changed on the way.
        $contents = "%PDF-1.4\n" . str_repeat(implode('', array_map('chr', range(0, 255))), 19000);
        $document = $this->upload($contents);

        $this->assertSame(1, DB::table('stored_files')->count());
        $view = $this->get(route('documents.view', $document))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertTrue($view->streamedContent() === $contents);
        $this->assertTrue($this->get(route('documents.download', $document))->assertOk()->streamedContent() === $contents);
    }

    public function test_deleting_the_document_or_the_family_member_removes_the_file(): void
    {
        $first = $this->upload("%PDF-1.4\nfirst");
        $this->upload("%PDF-1.4\nsecond");
        Storage::put('documents/999/other.pdf', 'other person');

        $this->delete(route('documents.destroy', $first));
        $this->assertSame(2, DB::table('stored_files')->count());

        $this->delete(route('family.destroy', $this->member));
        $this->assertSame(['documents/999/other.pdf'], DB::table('stored_files')->pluck('path')->all());
    }

    public function test_another_user_cannot_open_the_file(): void
    {
        $document = $this->upload("%PDF-1.4\nprivate");

        $this->actingAs(User::factory()->create())->get(route('documents.view', $document))->assertForbidden();
    }
}
