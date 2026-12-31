<?php

namespace Tests\Feature;

use App\Enums\SportType;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\PartnerApplicationForm;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Services\DirectorySearchParser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SportTypeSpecificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sport_type_enum_parses_distinct_sports_and_multi_word_phrases(): void
    {
        $this->assertSame(['table_tennis'], array_column(SportType::matchedPhrasesInQuery('table tennis 4pm-5pm'), 'value'));
        $this->assertSame(['tennis'], array_column(SportType::matchedPhrasesInQuery('tennis 4pm-5pm'), 'value'));
        $this->assertSame(['pickleball'], array_column(SportType::matchedPhrasesInQuery('pickleball 4pm-5pm'), 'value'));
        $this->assertSame(['badminton'], array_column(SportType::matchedPhrasesInQuery('shuttlecock 4pm-5pm'), 'value'));
        $this->assertSame(['pickleball', 'badminton'], SportType::inferFromText('Ormoc Pickleball & Badminton Hub'));

        $parser = app(DirectorySearchParser::class);
        $parsed = $parser->parse('table tennis 4pm-5pm Dec 30, 2026', CarbonImmutable::parse('2026-12-20', 'Asia/Manila'));
        $this->assertSame(['table_tennis'], $parsed['detected_sport_types']);
        $this->assertSame('16:00:00', $parsed['detected_time']);
        $this->assertSame('17:00:00', $parsed['detected_end_time']);
        $this->assertSame('2026-12-30', $parsed['detected_date']);
        $this->assertSame([], $parsed['keywords']);
    }

    public function test_partner_application_requires_sport_for_sports_category_and_carries_it_through_approval(): void
    {
        $admin = User::factory()->superAdmin()->create();

        // Submitting a sports_court partner application without selecting any sport fails validation
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Cogon Indoor Arena')
            ->set('category', 'sports_court')
            ->set('sportTypes', [])
            ->set('unitLabel', 'Court')
            ->set('unitsCount', '3')
            ->set('startingRate', '350')
            ->set('address', 'Cogon, Ormoc City')
            ->set('contactName', 'Rico Lim')
            ->set('contactPhone', '09171239988')
            ->set('contactEmail', 'rico@cogonarena.ph')
            ->set('ownerPassword', 'ArenaPass123!')
            ->set('ownerPasswordConfirmation', 'ArenaPass123!')
            ->call('submit')
            ->assertHasErrors(['sportTypes']);

        $this->assertDatabaseCount('partner_applications', 0);

        // Selecting Badminton & Pickleball succeeds and preserves sport_types on approval
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Cogon Indoor Arena')
            ->set('category', 'sports_court')
            ->set('sportTypes', ['badminton', 'pickleball'])
            ->set('unitLabel', 'Court')
            ->set('unitsCount', '3')
            ->set('startingRate', '350')
            ->set('address', 'Cogon, Ormoc City')
            ->set('contactName', 'Rico Lim')
            ->set('contactPhone', '09171239988')
            ->set('contactEmail', 'rico@cogonarena.ph')
            ->set('ownerPassword', 'ArenaPass123!')
            ->set('ownerPasswordConfirmation', 'ArenaPass123!')
            ->call('submit')
            ->assertHasNoErrors();

        $app = PartnerApplication::query()->where('business_name', 'Cogon Indoor Arena')->firstOrFail();
        $this->assertSame(['pickleball', 'badminton'], $app->sportTypeValues());
        $this->assertSame('Pickleball · Badminton', $app->sportTypesLabel());

        $this->actingAs($admin);
        Livewire::test(BusinessManager::class)
            ->assertSee('Pickleball · Badminton')
            ->call('openApproveApplicationModal', $app->id)
            ->call('confirmApproveApplication')
            ->assertHasNoErrors();

        $approved = Business::query()->where('name', 'Cogon Indoor Arena')->firstOrFail();
        $this->assertSame(['pickleball', 'badminton'], $approved->sportTypeValues());
        $this->assertSame('Sports & Courts · Pickleball · Badminton', $approved->categoryWithSportsLabel());
    }

    public function test_super_admin_requires_sport_selection_for_sports_venues_and_clears_when_switching_category(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        // Creating a sports_court venue without specifying a sport fails
        Livewire::test(BusinessManager::class)
            ->call('openOnboardModal')
            ->set('newName', 'Central City Dome')
            ->set('newCategory', 'sports_court')
            ->set('newSportTypes', [])
            ->set('newAddress', 'Ormoc City, Leyte')
            ->set('newContactPhone', '09174445566')
            ->set('newUnitLabel', 'Court')
            ->set('newUnitName', 'Court 1')
            ->set('newUnitRate', 400)
            ->call('createBusiness')
            ->assertHasErrors(['newSportTypes']);

        // Selecting Basketball succeeds
        Livewire::test(BusinessManager::class)
            ->call('openOnboardModal')
            ->set('newName', 'Central City Dome')
            ->set('newCategory', 'sports_court')
            ->set('newSportTypes', ['basketball'])
            ->set('newAddress', 'Ormoc City, Leyte')
            ->set('newContactPhone', '09174445566')
            ->set('newUnitLabel', 'Court')
            ->set('newUnitName', 'Court 1')
            ->set('newUnitRate', 400)
            ->call('createBusiness')
            ->assertHasNoErrors();

        $venue = Business::query()->where('name', 'Central City Dome')->firstOrFail();
        $this->assertSame(['basketball'], $venue->sportTypeValues());

        // Switching category to events clears sport_types cleanly
        Livewire::test(BusinessManager::class)
            ->call('openEditModal', $venue->id)
            ->assertSet('editSportTypes', ['basketball'])
            ->set('editCategory', 'events')
            ->assertSet('editSportTypes', [])
            ->call('saveBusiness')
            ->assertHasNoErrors();

        $this->assertSame([], $venue->fresh()->sportTypeValues());
    }

    public function test_owner_settings_updates_sport_types_and_prevents_clearing_all_sports(): void
    {
        $venue = Business::factory()->sportsCourt(['badminton'])->create([
            'name' => 'Eastside Sports Center',
        ]);
        BookableUnit::factory()->for($venue)->create(['name' => 'Court 1', 'rate' => 300]);
        $owner = User::factory()->businessOwner($venue)->create();

        $this->actingAs($owner);

        // Clearing all sports on a tagged sports_court business is blocked
        Livewire::test(OwnerSettings::class)
            ->assertSet('sportTypes', ['badminton'])
            ->set('sportTypes', [])
            ->call('saveSettings')
            ->assertHasErrors(['sportTypes']);

        // Updating to Badminton + Pickleball saves and records audit log
        Livewire::test(OwnerSettings::class)
            ->set('sportTypes', ['badminton', 'pickleball'])
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame(['pickleball', 'badminton'], $venue->fresh()->sportTypeValues());
        $this->assertDatabaseHas('audit_logs', [
            'business_id' => $venue->id,
            'action' => 'business.settings_updated',
        ]);
    }

    public function test_sport_search_and_filter_strictly_isolate_generic_named_sports_venues(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00', 'Asia/Manila'));

        // Generic venue names that do NOT include the sport word — isolation must rely on structured sport_types
        $badmintonArena = Business::factory()->sportsCourt(['badminton'])->create([
            'name' => 'Ormoc City Arena',
            'slug' => 'ormoc-city-arena',
            'description' => 'Covered indoor facility with rubber flooring.',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->for($badmintonArena)->create(['name' => 'Court 1', 'rate' => 300]);

        $pickleballHub = Business::factory()->sportsCourt(['pickleball'])->create([
            'name' => 'Cogon Indoor Hub',
            'slug' => 'cogon-indoor-hub',
            'description' => 'Air-conditioned indoor space.',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->for($pickleballHub)->create(['name' => 'Court 1', 'rate' => 350]);

        $multiSportClub = Business::factory()->sportsCourt(['pickleball', 'badminton'])->create([
            'name' => 'Harbor Multisport Complex',
            'slug' => 'harbor-multisport-complex',
            'description' => 'Multi-purpose courts for clubs.',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
        ]);
        BookableUnit::factory()->for($multiSportClub)->create(['name' => 'Court A', 'rate' => 400]);

        // 1. Search "Badminton 4pm-5pm" -> shows Badminton Arena & Multi-Sport Club ONLY; NEVER Pickleball Hub
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'Badminton 4pm-5pm')
            ->assertSee('Ormoc City Arena')
            ->assertSee('Harbor Multisport Complex')
            ->assertSee('Sport: Badminton')
            ->assertDontSee('Cogon Indoor Hub');

        // 2. Search "Pickleball 4pm-5pm" -> shows Pickleball Hub & Multi-Sport Club ONLY; NEVER Badminton Arena
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'Pickleball 4pm-5pm')
            ->assertSee('Cogon Indoor Hub')
            ->assertSee('Harbor Multisport Complex')
            ->assertSee('Sport: Pickleball')
            ->assertDontSee('Ormoc City Arena');

        // 3. Search "Tennis 4pm-5pm" -> matches NONE of the three venues
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'Tennis 4pm-5pm')
            ->assertDontSee('Ormoc City Arena')
            ->assertDontSee('Cogon Indoor Hub')
            ->assertDontSee('Harbor Multisport Complex');

        // 4. Explicit sport filter pill (?category=sports_court&sport=badminton)
        Livewire::test(BusinessDirectory::class)
            ->call('setCategory', 'sports_court')
            ->call('setSportFilter', 'badminton')
            ->assertSet('sportFilter', 'badminton')
            ->assertSee('Ormoc City Arena')
            ->assertSee('Harbor Multisport Complex')
            ->assertSee('Sports & Courts · Badminton')
            ->assertDontSee('Cogon Indoor Hub');

        // 5. Public storefront hero displays the specified sport alongside category
        $this->get('/b/ormoc-city-arena')
            ->assertOk()
            ->assertSee('Sports & Courts · Badminton');
    }
}
