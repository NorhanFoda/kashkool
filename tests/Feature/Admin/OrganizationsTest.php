<?php

use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Guardian;
use App\Models\Organization;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A center with an owner, one assistant, two groups and two students (one still enrolled in a group).
 */
function orgOverviewCenter(string $name, string $ownerName = 'Owner'): Organization
{
    $owner = User::factory()->create(['name' => $ownerName]);
    $organization = $owner->organization;
    $organization->update(['name' => $name]);
    User::factory()->assistant()->create(['organization_id' => $organization->id]);

    // Rows are stamped with the signed-in user's center, so they are created as the owner.
    test()->actingAs($owner);
    $first = Group::factory()->create(['organization_id' => $organization->id]);
    Group::factory()->create(['organization_id' => $organization->id]);
    $student = Student::factory()->create(['organization_id' => $organization->id]);
    Student::factory()->create(['organization_id' => $organization->id]);
    Enrollment::create(['student_id' => $student->id, 'group_id' => $first->id, 'started_at' => today()->toDateString()]);

    return $organization;
}

test('the super admin sees every center with its owner and counts', function () {
    $first = orgOverviewCenter('Alpha Center', 'Mona Owner');
    $second = orgOverviewCenter('Beta Center');
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.index'))->assertInertia(fn (Assert $page) => $page
        ->component('admin/organizations/Index')
        ->has('organizations.data', 2)
        ->where('organizations.data.0.name', 'Beta Center')
        ->where('organizations.data.1.name', 'Alpha Center')
        ->where('organizations.data.1.owner.name', 'Mona Owner')
        ->where('organizations.data.1.groups_count', 2)
        ->where('organizations.data.1.students_count', 2)
        ->where('organizations.data.1.assistants_count', 1));

    expect($first->id)->not->toBe($second->id);
});

test('the list is searched by center name and by owner name, email or phone', function () {
    orgOverviewCenter('Alpha Center', 'Mona Owner');
    $beta = orgOverviewCenter('Beta Center', 'Karim Owner');
    $beta->owner->update(['email' => 'karim@example.com', 'phone' => '+201012345678']);
    $this->actingAs(User::factory()->superAdmin()->create());

    foreach (['Alpha', 'Mona', 'karim@example', '01012345678', '1012345678'] as $term) {
        $expected = in_array($term, ['Alpha', 'Mona'], true) ? 'Alpha Center' : 'Beta Center';

        $this->get(route('admin.organizations.index', ['q' => $term]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('organizations.data', 1)
                ->where('organizations.data.0.name', $expected));
    }

    $this->get(route('admin.organizations.index', ['q' => 'nothing-matches']))
        ->assertInertia(fn (Assert $page) => $page->has('organizations.data', 0));
});

test('a percent sign in the search is literal', function () {
    orgOverviewCenter('Alpha Center');
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.index', ['q' => '%']))
        ->assertInertia(fn (Assert $page) => $page->has('organizations.data', 0));
});

test('the list is paginated by twenty', function () {
    Organization::factory()->count(21)->create();
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.index'))->assertInertia(fn (Assert $page) => $page
        ->has('organizations.data', 20)
        ->where('organizations.meta.total', 21));
});

test('the super admin opens one center and sees its team, groups and students', function () {
    $organization = orgOverviewCenter('Alpha Center', 'Mona Owner');
    orgOverviewCenter('Beta Center');
    $guardian = Guardian::factory()->create(['organization_id' => $organization->id]);
    $student = Student::query()->withoutGlobalScopes()->where('organization_id', $organization->id)->orderBy('id')->firstOrFail();
    $student->guardians()->attach($guardian->id, ['organization_id' => $organization->id, 'is_primary' => true]);
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.show', $organization))->assertInertia(fn (Assert $page) => $page
        ->component('admin/organizations/Show')
        ->where('organization.name', 'Alpha Center')
        ->where('organization.students_count', 2)
        ->where('organization.groups_count', 2)
        ->where('organization.assistants_count', 1)
        ->has('organization.members', 2)
        ->where('organization.members.0.name', 'Mona Owner')
        ->has('groups', 2)
        ->where('groups.0.students_count', fn ($count) => in_array($count, [0, 1], true))
        ->has('students.data', 2)
        ->where('students.data', fn ($students) => collect($students)->sum('guardians_count') === 1));
});

test('the groups and students of another center never leak into the view', function () {
    $alpha = orgOverviewCenter('Alpha Center');
    orgOverviewCenter('Beta Center');
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.show', $alpha))->assertInertia(fn (Assert $page) => $page
        ->has('groups', 2)
        ->has('students.data', 2));
});

test('only the group with a current enrollment counts a student', function () {
    $organization = orgOverviewCenter('Alpha Center');
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.show', $organization))->assertInertia(fn (Assert $page) => $page
        ->where('groups', fn ($groups) => collect($groups)->sum('students_count') === 1));

    Enrollment::query()->withoutGlobalScopes()->where('organization_id', $organization->id)->update(['ended_at' => today()->toDateString()]);

    $this->get(route('admin.organizations.show', $organization))->assertInertia(fn (Assert $page) => $page
        ->where('groups', fn ($groups) => collect($groups)->sum('students_count') === 0));
});

test('the view is read only: no route changes a center from the administration', function () {
    $organization = orgOverviewCenter('Alpha Center');
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->put(route('admin.organizations.show', $organization), ['name' => 'Hacked'])->assertStatus(405);
    $this->delete(route('admin.organizations.show', $organization))->assertStatus(405);

    expect($organization->fresh()->name)->toBe('Alpha Center');
});

test('owners, assistants and guests cannot open the centers', function () {
    $owner = User::factory()->create();
    $other = Organization::factory()->create();

    $this->actingAs($owner)->get(route('admin.organizations.index'))->assertForbidden();
    $this->actingAs($owner)->get(route('admin.organizations.show', $other))->assertForbidden();
    $this->actingAs(User::factory()->assistant()->create(['organization_id' => $owner->organization_id]))
        ->get(route('admin.organizations.index'))->assertForbidden();

    app('auth')->forgetGuards();
    $this->get(route('admin.organizations.index'))->assertRedirect(route('login'));
});

test('an unknown center is a 404', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(route('admin.organizations.show', 999999))->assertNotFound();
});
