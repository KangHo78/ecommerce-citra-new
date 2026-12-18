<?php

namespace Tests\Feature;

use App\Models\ProjectSector;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectSectorManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_sectors_are_seeded_and_shown_on_homepage(): void
    {
        $this->assertSame(9, ProjectSector::query()->count());

        $this->get(route('frontend.index'))
            ->assertOk()
            ->assertSee('Minyak &amp; Gas', false)
            ->assertSee('Sirkulasi HVAC')
            ->assertSee('ri-oil-line', false);
    }

    public function test_admin_can_manage_sectors_and_homepage_follows_master_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->get(route('project-sectors.index'))
            ->assertOk()
            ->assertSee('Pertambangan');
        $this->get(route('project-sectors.create'))
            ->assertOk()
            ->assertSee('ri-building-4-line', false);
        $this->get(route('project-sectors.edit', ProjectSector::query()->firstOrFail()))
            ->assertOk()
            ->assertSee('Minyak &amp; Gas', false);

        $this->post(route('project-sectors.store'), [
            'name' => 'Konstruksi Gedung',
            'name_en' => 'Building Construction',
            'icon' => 'ri-building-2-line',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('project-sectors.index'));

        $sector = ProjectSector::query()->where('slug', 'konstruksi-gedung')->firstOrFail();
        $this->assertTrue($sector->is_active);

        $hydrant = ProjectSector::query()->where('slug', 'hidran')->firstOrFail();
        $this->put(route('project-sectors.update', $hydrant), [
            'name' => 'Hidran',
            'name_en' => 'Hydrant',
            'icon' => 'ri-fire-line',
            'sort_order' => 9,
        ])->assertRedirect(route('project-sectors.index'));
        $this->assertFalse($hydrant->fresh()->is_active);

        $this->post(route('project-sectors.store'), [
            'name' => 'Tidak Valid',
            'icon' => 'ri-skull-line',
        ])->assertSessionHasErrors('icon');

        $this->post(route('project-sectors.store'), [
            'name' => 'Pertambangan',
            'icon' => 'ri-hammer-line',
        ])->assertSessionHasErrors('name');

        $this->get(route('frontend.index'))
            ->assertOk()
            ->assertSee('Konstruksi Gedung')
            ->assertDontSee('proyek Hidran');

        $this->delete(route('project-sectors.destroy', $sector))->assertRedirect(route('project-sectors.index'));
        $this->assertDatabaseMissing('project_sectors', ['id' => $sector->id]);
    }

    public function test_admin_without_permission_cannot_open_sector_master(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get(route('project-sectors.index'))
            ->assertRedirect();
    }

    public function test_english_name_is_used_for_english_locale(): void
    {
        $sector = ProjectSector::query()->where('slug', 'minyak-gas')->firstOrFail();

        $this->assertSame('Oil & Gas', $sector->localizedName('en'));
        $this->assertSame('Minyak & Gas', $sector->localizedName('id'));
    }
}
