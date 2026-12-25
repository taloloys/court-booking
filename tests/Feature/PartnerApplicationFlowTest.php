<?php

namespace Tests\Feature;

use App\Enums\PartnerApplicationStatus;
use App\Enums\SubscriptionStatus;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Public\PartnerApplicationForm;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Services\PartnerApplicationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerApplicationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_partner_application_submits_and_super_admin_can_approve_into_live_trial_business(): void
    {
        $admin = User::factory()->superAdmin()->create();

        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Ormoc Grand Pension & Events')
            ->set('category', 'events')
            ->assertSet('unitLabel', 'Space')
            ->set('unitLabel', 'Room')
            ->set('unitsCount', 3)
            ->set('startingRate', 1500)
            ->set('address', 'Real St., Ormoc City, Leyte')
            ->set('contactName', 'Elena Santos')
            ->set('contactPhone', '09178889900')
            ->set('contactEmail', 'elena@ormocgrand.ph')
            ->set('ownerPassword', 'PartnerPass123!')
            ->set('ownerPasswordConfirmation', 'PartnerPass123!')
            ->set('notes', 'Single, Family, and Function Hall options')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Application Received');

        $application = PartnerApplication::query()->firstOrFail();
        $this->assertSame(PartnerApplicationStatus::Pending, $application->status);
        $this->assertStringStartsWith('PA-', $application->reference_code);
        $this->assertSame(3, $application->units_count);

        $this->assertTrue(
            AuditLog::query()->where('action', 'partner_application.submitted')->exists()
        );

        // Super Admin sees alert on /admin and queue on /admin/businesses
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('1 new business partner application awaits review');

        $this->actingAs($admin)
            ->get('/admin/businesses')
            ->assertOk()
            ->assertSee('Pending Partner Applications')
            ->assertSee('Ormoc Grand Pension & Events')
            ->assertSee($application->reference_code);

        // Super Admin approves application with initial owner password
        $this->actingAs($admin);
        Livewire::test(BusinessManager::class)
            ->call('openApproveApplicationModal', $application->id)
            ->assertSet('showApproveAppModal', true)
            ->set('approveOwnerPassword', 'GrandPartner!2026')
            ->call('confirmApproveApplication')
            ->assertHasNoErrors()
            ->assertSet('showApproveAppModal', false);

        $application->refresh();
        $this->assertSame(PartnerApplicationStatus::Approved, $application->status);
        $this->assertSame($admin->id, $application->reviewed_by_user_id);
        $this->assertNotNull($application->approved_business_id);

        $business = Business::query()
            ->with(['bookableUnits', 'owners'])
            ->findOrFail($application->approved_business_id);

        $this->assertSame('Ormoc Grand Pension & Events', $business->name);
        $this->assertSame(SubscriptionStatus::Trial, $business->subscription_status);
        $this->assertCount(3, $business->bookableUnits);
        $this->assertSame(['Room 1', 'Room 2', 'Room 3'], $business->bookableUnits->pluck('name')->sort()->values()->all());
        $this->assertCount(1, $business->owners);
        $this->assertSame('elena@ormocgrand.ph', $business->owners->first()->email);

        $this->assertTrue(
            AuditLog::query()
                ->where('business_id', $business->id)
                ->where('action', 'partner_application.approved')
                ->exists()
        );

        // Newly approved business immediately shows on public directory
        $this->get('/')
            ->assertOk()
            ->assertSee('Ormoc Grand Pension & Events');
    }

    public function test_super_admin_can_decline_application_and_non_admin_is_blocked(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $existingBusiness = Business::factory()->create();
        $owner = User::factory()->businessOwner($existingBusiness)->create();

        $service = app(PartnerApplicationService::class);
        $application = $service->submitApplication([
            'business_name' => 'Duplicate Venue Entry',
            'category' => 'sports_court',
            'unit_label' => 'Court',
            'units_count' => 2,
            'starting_rate' => 300,
            'address' => 'Cogon, Ormoc City',
            'contact_name' => 'Test Contact',
            'contact_phone' => '09171234567',
            'contact_email' => 'dup@venue.ph',
        ]);

        // Business owner cannot approve or reject applications at service layer
        try {
            $service->approveApplication($owner, $application);
            $this->fail('Expected AuthorizationException when business owner approves application.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        try {
            $service->rejectApplication($owner, $application, 'Unauthorized attempt');
            $this->fail('Expected AuthorizationException when business owner rejects application.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Super Admin declines via BusinessManager
        $this->actingAs($admin);
        Livewire::test(BusinessManager::class)
            ->call('openRejectApplicationModal', $application->id)
            ->assertSet('showRejectAppModal', true)
            ->set('rejectAppReason', 'Duplicate listing')
            ->call('confirmRejectApplication')
            ->assertHasNoErrors()
            ->assertSet('showRejectAppModal', false);

        $application->refresh();
        $this->assertSame(PartnerApplicationStatus::Rejected, $application->status);
        $this->assertSame('Duplicate listing', $application->review_notes);
        $this->assertNull($application->approved_business_id);
        $this->assertDatabaseMissing('businesses', ['name' => 'Duplicate Venue Entry']);

        $this->assertTrue(
            AuditLog::query()->where('action', 'partner_application.rejected')->exists()
        );
    }

    public function test_partner_application_honeypot_discards_bots_and_cover_photo_renders_on_directory(): void
    {
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Spam Bot Venue')
            ->set('websiteHp', 'https://spam.example.com')
            ->call('submit');

        $this->assertDatabaseCount('partner_applications', 0);

        $venueWithPhoto = Business::factory()->create([
            'name' => 'Horizon Convention Hall',
            'cover_photo_path' => 'businesses/horizon-cover.jpg',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Horizon Convention Hall')
            ->assertSee('businesses/horizon-cover.jpg');
    }

    public function test_partner_application_enforces_required_fields_and_digits_only_numeric_inputs(): void
    {
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', '')
            ->set('unitLabel', '')
            ->set('unitsCount', '')
            ->set('startingRate', '')
            ->set('address', '')
            ->set('contactName', '')
            ->set('contactPhone', '')
            ->set('contactEmail', '')
            ->call('submit')
            ->assertHasErrors([
                'businessName' => 'required',
                'unitLabel' => 'required',
                'unitsCount' => 'required',
                'startingRate' => 'required',
                'address' => 'required',
                'contactName' => 'required',
                'contactPhone' => 'required',
                'contactEmail' => 'required',
            ]);

        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Valid Venue Name')
            ->set('unitLabel', 'Court')
            ->set('unitsCount', 'abc')
            ->set('startingRate', '350abc')
            ->set('address', 'Ormoc City, Leyte')
            ->set('contactName', 'Juan Dela Cruz')
            ->set('contactPhone', '0917-ABC-1234')
            ->set('contactEmail', 'juan@venue.ph')
            ->call('submit')
            ->assertHasErrors([
                'unitsCount',
                'startingRate',
                'contactPhone',
            ]);

        $this->assertDatabaseCount('partner_applications', 0);
    }

    public function test_duplicate_business_name_is_blocked_on_submission_and_approval_but_still_declinable(): void
    {
        $admin = User::factory()->superAdmin()->create();
        Business::factory()->create(['name' => 'Ormoc Pickleball Hub']);

        // 1. Public application matching an already-listed venue (case/whitespace-insensitive) is rejected
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', '  ormoc   pickleball hub  ')
            ->set('category', 'sports_court')
            ->set('unitLabel', 'Court')
            ->set('unitsCount', '2')
            ->set('startingRate', '350')
            ->set('address', 'Real St., Ormoc City')
            ->set('contactName', 'Maria Clara')
            ->set('contactPhone', '09175551111')
            ->set('contactEmail', 'maria@duplicate.ph')
            ->call('submit')
            ->assertHasErrors(['businessName']);

        $this->assertDatabaseCount('partner_applications', 0);

        // 2. First pending application succeeds; a second pending application with the same name is blocked
        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'Harbor Wellness Clinic')
            ->set('category', 'clinic')
            ->set('unitLabel', 'Room')
            ->set('unitsCount', '2')
            ->set('startingRate', '600')
            ->set('address', 'Aviles St., Ormoc City')
            ->set('contactName', 'Dr. Reyes')
            ->set('contactPhone', '09175552222')
            ->set('contactEmail', 'dr@harbor.ph')
            ->set('ownerPassword', 'HarborPass123!')
            ->set('ownerPasswordConfirmation', 'HarborPass123!')
            ->call('submit')
            ->assertHasNoErrors();

        Livewire::test(PartnerApplicationForm::class)
            ->set('businessName', 'HARBOR WELLNESS CLINIC')
            ->set('category', 'clinic')
            ->set('unitLabel', 'Room')
            ->set('unitsCount', '1')
            ->set('startingRate', '500')
            ->set('address', 'Aviles St., Ormoc City')
            ->set('contactName', 'Dr. Reyes Clone')
            ->set('contactPhone', '09175553333')
            ->set('contactEmail', 'clone@harbor.ph')
            ->call('submit')
            ->assertHasErrors(['businessName']);

        $pendingApp = PartnerApplication::query()->firstOrFail();

        // 3. If a business with that name becomes listed before review, approval is blocked while decline still works
        Business::factory()->create(['name' => 'Harbor Wellness Clinic']);

        $this->actingAs($admin);
        Livewire::test(BusinessManager::class)
            ->assertSee('Duplicate Name — Already Listed')
            ->call('openApproveApplicationModal', $pendingApp->id)
            ->assertSet('reviewingAppHasDuplicateName', true)
            ->call('confirmApproveApplication')
            ->assertSet('showApproveAppModal', true)
            ->assertSee('already listed');

        $this->assertSame(PartnerApplicationStatus::Pending, $pendingApp->fresh()->status);
        $this->assertSame(1, Business::query()->where('name', 'Harbor Wellness Clinic')->count());

        // Super Admin can still decline the duplicate application cleanly
        Livewire::test(BusinessManager::class)
            ->call('openRejectApplicationModal', $pendingApp->id)
            ->set('rejectAppReason', 'Already listed under the same name')
            ->call('confirmRejectApplication')
            ->assertHasNoErrors();

        $this->assertSame(PartnerApplicationStatus::Rejected, $pendingApp->fresh()->status);
    }
}
