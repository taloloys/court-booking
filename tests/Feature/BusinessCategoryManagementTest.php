<?php

namespace Tests\Feature;

use App\Enums\PartnerApplicationStatus;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\PartnerApplicationForm;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BusinessCategoryService;
use App\Services\PartnerApplicationService;
use Database\Seeders\BusinessCategorySeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_seeds_baseline_categories_and_blocks_non_super_admins(): void
    {
        $this->assertGreaterThanOrEqual(10, BusinessCategory::query()->count());
        $this->assertDatabaseHas('business_categories', ['slug' => 'sports_court', 'default_group_sessions_enabled' => true]);
        $this->assertDatabaseHas('business_categories', ['slug' => 'pension_house']);
        $this->assertDatabaseHas('business_categories', ['slug' => 'coffee_shop']);
        $this->assertDatabaseHas('business_categories', ['slug' => 'study_hub']);
        $this->assertDatabaseMissing('business_categories', ['slug' => 'apartment_boarding']);

        BusinessCategorySeeder::seedBaselineRows();
        $this->assertDatabaseMissing('business_categories', ['slug' => 'apartment_boarding']);

        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create();
        $staff = User::factory()->businessStaff($business)->create();

        $this->get('/admin/categories')->assertRedirect('/login');
        $this->actingAs($owner)->get('/admin/categories')->assertForbidden();
        $this->actingAs($staff)->get('/admin/categories')->assertForbidden();

        $service = app(BusinessCategoryService::class);
        try {
            $service->createCategory($owner, [
                'name' => 'Unauthorized Industry',
                'slug' => 'unauthorized_industry',
            ]);
            $this->fail('Expected AuthorizationException for non-super-admin createCategory.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }

    public function test_super_admin_can_create_edit_reorder_archive_and_surface_dynamic_category_in_public_directory_and_search(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->get('/admin/categories')
            ->assertOk()
            ->assertSee('Business Categories')
            ->assertSee('Sports & Courts')
            ->assertSee('Stays, Rooms & Boarding');

        // 1. Create a new dynamic category via Livewire
        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('openCreateModal')
            ->set('formName', 'Pet Grooming & Boarding')
            ->assertSet('formSlug', 'pet_grooming_boarding')
            ->set('formSummary', 'Grooming tables · Overnight kennels · Vet spa')
            ->set('formDefaultUnitLabel', 'Kennel')
            ->set('formDefaultSessionLabel', 'Playgroup')
            ->set('formDefaultGroupSessions', true)
            ->set('formSearchKeywords', 'dog, cat, puppy, grooming, vet')
            ->set('formShowInShowcase', true)
            ->call('saveCategory')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $created = BusinessCategory::query()->where('slug', 'pet_grooming_boarding')->firstOrFail();
        $this->assertSame('Pet Grooming & Boarding', $created->name);
        $this->assertSame('Kennel', $created->default_unit_label);
        $this->assertTrue($created->default_group_sessions_enabled);
        $this->assertTrue(AuditLog::query()->where('action', 'business_category.created')->exists());

        // 2. Immediately available in PartnerApplicationForm (auto-filling unit label) and BusinessManager onboarding
        Livewire::test(PartnerApplicationForm::class)
            ->assertSee('Pet Grooming & Boarding')
            ->set('category', 'pet_grooming_boarding')
            ->assertSet('unitLabel', 'Kennel');

        Livewire::actingAs($admin)
            ->test(BusinessManager::class)
            ->call('openOnboardModal')
            ->set('newCategory', 'pet_grooming_boarding')
            ->assertSet('newUnitLabel', 'Kennel')
            ->assertSet('newUnitName', 'Kennel 1')
            ->assertSet('newGroupSessionsEnabled', true);

        // 3. Create a business in the new category and verify public directory pill, showcase, and keyword search
        $petBiz = Business::factory()->category($created)->create([
            'name' => 'Paws & Bubbles Haven',
        ]);

        Livewire::test(BusinessDirectory::class)
            ->assertSee('Pet Grooming & Boarding')
            ->assertSee('Grooming tables · Overnight kennels · Vet spa')
            ->call('setCategory', 'pet_grooming_boarding')
            ->assertSet('category', 'pet_grooming_boarding')
            ->assertSee('Paws & Bubbles Haven');

        // Search by custom dynamic keyword synonym ("puppy")
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'puppy')
            ->assertSee('Paws & Bubbles Haven')
            ->assertSee('Category: Pet Grooming & Boarding');

        // 4. Edit display name (slug stays locked) and verify live update everywhere
        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('openEditModal', $created->id)
            ->set('formName', 'Pet Care & Grooming')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $created->refresh();
        $this->assertSame('Pet Care & Grooming', $created->name);
        $this->assertSame('pet_grooming_boarding', $created->slug);
        $this->assertSame('Pet Care & Grooming', $petBiz->fresh('businessCategory')->categoryLabel());
        $this->assertTrue(AuditLog::query()->where('action', 'business_category.updated')->exists());

        // 5. Reorder category upward
        $initialSort = $created->sort_order;
        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('moveUp', $created->id);

        $this->assertLessThan($initialSort, $created->fresh()->sort_order);

        // 6. Archive hides from public directory filters & partner application form, while preserving existing business
        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('toggleActive', $created->id);

        $this->assertFalse($created->fresh()->is_active);

        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Another Pet Venue')
            ->set('category', 'pet_grooming_boarding')
            ->set('unitLabel', 'Kennel')
            ->set('unitsCount', '2')
            ->set('startingRate', '300')
            ->set('address', 'Ormoc City, Leyte')
            ->set('contactName', 'Jane Doe')
            ->set('contactPhone', '09171112233')
            ->set('contactEmail', 'jane@petvenue.ph')
            ->call('submit')
            ->assertHasErrors(['category']);

        // Storefront of existing business in archived category still renders cleanly
        $this->get('/b/'.$petBiz->slug)
            ->assertOk()
            ->assertSee('Pet Care & Grooming');
    }

    public function test_category_invariants_block_reserved_slug_duplicates_last_active_and_unreassigned_deletes(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $service = app(BusinessCategoryService::class);

        // Reserved slug "all" is blocked
        try {
            $service->createCategory($admin, ['name' => 'All', 'slug' => 'all']);
            $this->fail('Expected DomainException for reserved slug "all".');
        } catch (DomainException $e) {
            $this->assertStringContainsString('reserved', mb_strtolower($e->getMessage()));
        }

        // Duplicate name (case-insensitive) is blocked
        try {
            $service->createCategory($admin, ['name' => '  sports & courts ', 'slug' => 'sports_courts_dup']);
            $this->fail('Expected DomainException for duplicate category name.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('already exists', $e->getMessage());
        }

        // Delete unused category succeeds cleanly
        $unused = $service->createCategory($admin, ['name' => 'Temporary Vertical', 'slug' => 'temp_vertical']);
        $service->deleteCategory($admin, $unused);
        $this->assertDatabaseMissing('business_categories', ['id' => $unused->id]);

        // Deleting an in-use category without reassignment is blocked
        $custom = $service->createCategory($admin, ['name' => 'Gaming Lounge', 'slug' => 'gaming_lounge']);
        $target = BusinessCategory::query()->where('slug', 'studio')->firstOrFail();

        $biz = Business::factory()->category($custom)->create(['name' => 'Arena Esports Hub']);
        $app = app(PartnerApplicationService::class)->submitApplication([
            'business_name' => 'Next Level Cyber Cafe',
            'category' => 'gaming_lounge',
            'unit_label' => 'Rig',
            'units_count' => 5,
            'starting_rate' => 120,
            'address' => 'Real St., Ormoc City',
            'contact_name' => 'Mark Tan',
            'contact_phone' => '09172223344',
            'contact_email' => 'mark@nextlevel.ph',
        ]);

        try {
            $service->deleteCategory($admin, $custom);
            $this->fail('Expected DomainException when deleting an in-use category without reassignment.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('replacement category', $e->getMessage());
        }

        // Reassign & Delete via Livewire atomically moves businesses + applications and deletes category
        Livewire::actingAs($admin)
            ->test(CategoryManager::class)
            ->call('openDeleteModal', $custom->id)
            ->assertSet('deletingBusinessesCount', 1)
            ->assertSet('deletingApplicationsCount', 1)
            ->set('reassignToCategoryId', (string) $target->id)
            ->call('confirmDelete')
            ->assertHasNoErrors()
            ->assertSet('showDeleteModal', false);

        $this->assertDatabaseMissing('business_categories', ['id' => $custom->id]);
        $this->assertSame($target->id, $biz->fresh()->business_category_id);
        $this->assertSame($target->id, PartnerApplication::query()->findOrFail($app->id)->business_category_id);
        $this->assertTrue(AuditLog::query()->where('action', 'business_category.deleted')->exists());

        // Archiving the last active category is blocked
        $all = BusinessCategory::query()->active()->get();
        $last = $all->pop();
        foreach ($all as $otherCat) {
            $service->toggleActive($admin, $otherCat);
        }

        try {
            $service->toggleActive($admin, $last);
            $this->fail('Expected DomainException when archiving the last active category.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('At least one active category', $e->getMessage());
        }
    }

    public function test_category_cache_works_with_serializing_database_cache_and_serializable_classes_disabled(): void
    {
        config()->set('cache.default', 'database');
        config()->set('cache.serializable_classes', false);
        Cache::purge('database');

        // First call populates the database cache store with plain scalar arrays
        $firstRead = (new BusinessCategoryService(app(AuditLogger::class)))->all();
        $this->assertGreaterThanOrEqual(10, $firstRead->count());

        // Second call with a fresh service instance unserializes from database cache
        $secondRead = (new BusinessCategoryService(app(AuditLogger::class)))->all();
        $this->assertSame($firstRead->pluck('slug')->all(), $secondRead->pluck('slug')->all());
        $this->assertInstanceOf(BusinessCategory::class, $secondRead->first());
        $this->assertTrue($secondRead->first()->exists);
        $this->assertIsBool($secondRead->first()->is_active);
    }

    public function test_unified_lodging_category_aliases_keyword_search_and_merge_migration_safety(): void
    {
        // a. Unified category definition & lodging helper contracts
        $unified = BusinessCategory::query()->where('slug', 'pension_house')->firstOrFail();
        $this->assertSame('Stays, Rooms & Boarding', $unified->name);
        $this->assertSame('Room', $unified->default_unit_label);
        $this->assertSame(['short_time', 'per_day', 'per_month'], $unified->defaultBookingModes());
        $this->assertTrue($unified->hasLodgingDefaultModes());
        $this->assertSame(365, $unified->defaultMaxAdvanceBookingDays());

        // b. Legacy slug alias resolution in BusinessCategoryService & BusinessDirectory URL canonicalization
        $service = app(BusinessCategoryService::class);
        $resolved = $service->findBySlug('apartment_boarding');
        $resolvedActive = $service->findActiveBySlug('apartment_boarding');
        $this->assertNotNull($resolved);
        $this->assertNotNull($resolvedActive);
        $this->assertSame('pension_house', $resolved->slug);
        $this->assertSame($unified->id, $resolved->id);
        $this->assertSame($unified->id, $resolvedActive->id);

        Business::factory()->category($unified)->create([
            'name' => 'Palm Vista Place',
            'address' => 'Brgy. Cogon, Ormoc City',
            'description' => 'Clean private spaces near downtown.',
        ]);
        Business::factory()->category('sports_court')->create([
            'name' => 'Bayview Pickleball Arena',
            'address' => 'Real St., Ormoc City',
            'description' => 'Dedicated tournament courts.',
        ]);

        Livewire::withQueryParams(['category' => 'apartment_boarding'])
            ->test(BusinessDirectory::class)
            ->assertSet('category', 'pension_house')
            ->assertSee('Palm Vista Place')
            ->assertDontSee('Bayview Pickleball Arena');

        // c. Public natural-language keyword searches match unified Stays, Rooms & Boarding businesses
        foreach (['boarding house', 'bedspace', 'pension', 'mini hotel'] as $query) {
            Livewire::test(BusinessDirectory::class)
                ->set('search', $query)
                ->assertSee('Palm Vista Place')
                ->assertDontSee('Bayview Pickleball Arena');
        }

        // d. Data migration safety: pre-merge apartment_boarding + inactive pension_house merges cleanly & audits
        $unified->update([
            'name' => 'Pension House & Stays',
            'summary' => 'Rooms by type · Short-time & overnight stays',
            'default_booking_modes' => ['short_time', 'per_day'],
            'search_keywords' => 'pension, hotel, inn, lodge, motel, stay, room, overnight',
            'is_active' => false,
            'show_in_showcase' => false,
        ]);

        $legacyApartmentCategory = BusinessCategory::query()->create([
            'name' => 'Apartment & Boarding House',
            'slug' => 'apartment_boarding',
            'summary' => 'Monthly rooms · Bedspaces · Transient & long-term stays',
            'default_unit_label' => 'Unit',
            'default_session_label' => 'Tenant Check-In',
            'default_group_sessions_enabled' => false,
            'default_booking_modes' => ['per_month', 'per_day'],
            'search_keywords' => 'apartment, boarding house, bedspace, dorm, dormitory, pad, room for rent, monthly, condo',
            'sort_order' => 110,
            'is_active' => true,
            'show_in_showcase' => true,
        ]);

        $legacyBusiness = Business::factory()->category($legacyApartmentCategory)->create([
            'name' => 'Legacy Boarding Haven',
        ]);

        $legacyApplication = PartnerApplication::query()->create([
            'reference_code' => 'PA-20261228-MRG1',
            'business_name' => 'Legacy Dormitory Applicant',
            'business_category_id' => $legacyApartmentCategory->id,
            'unit_label' => 'Unit',
            'preferred_booking_modes' => ['per_month', 'per_day'],
            'is_open_24_hours' => true,
            'operating_open_time' => '00:00:00',
            'operating_close_time' => '23:59:59',
            'units_count' => 4,
            'starting_rate' => 5000,
            'address' => 'Real St., Ormoc City',
            'contact_name' => 'Ana Reyes',
            'contact_phone' => '09173334455',
            'contact_email' => 'ana@legacydorm.test',
            'status' => PartnerApplicationStatus::Pending,
        ]);

        AuditLog::query()->where('action', 'business_category.merged')->delete();
        $service->clearCache();

        $migration = require database_path('migrations/2026_12_28_000001_merge_lodging_categories.php');
        $migration->up();

        $this->assertDatabaseMissing('business_categories', ['slug' => 'apartment_boarding']);
        $this->assertSame($unified->id, $legacyBusiness->fresh()->business_category_id);
        $this->assertSame($unified->id, $legacyApplication->fresh()->business_category_id);

        $unified->refresh();
        $this->assertTrue($unified->is_active);
        $this->assertSame('Stays, Rooms & Boarding', $unified->name);
        $this->assertSame(['short_time', 'per_day', 'per_month'], $unified->defaultBookingModes());
        $this->assertDatabaseHas('audit_logs', ['action' => 'business_category.merged']);
    }
}
