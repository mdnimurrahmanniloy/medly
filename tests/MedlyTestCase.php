<?php

namespace Tests;

use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Shared set-up for the Medly tests.
abstract class MedlyTestCase extends TestCase
{
    use RefreshDatabase;

    // SAFETY: RefreshDatabase wipes the database it runs on.
    // Refuse to run unless the tests use the in-memory SQLite database,
    // so your real MySQL data can never be erased by a test.
    protected function beforeRefreshingDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            throw new \RuntimeException(
                'Refusing to run: tests must use sqlite in memory, not your real database. '
                . 'Open phpunit.xml and make sure these two lines are NOT commented out: '
                . '<env name="DB_CONNECTION" value="sqlite"/> and <env name="DB_DATABASE" value=":memory:"/>'
            );
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The pages load compiled CSS and JS, which do not exist while testing.
        $this->withoutVite();
    }

    protected function makeUser(string $role = 'patient'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function makeMember(User $user, string $name = 'Rahim'): FamilyMember
    {
        return FamilyMember::create([
            'user_id' => $user->id,
            'name' => $name,
            'relationship' => 'Father',
            'date_of_birth' => '1970-05-10',
        ]);
    }
}
