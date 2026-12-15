<?php

namespace Tests\Feature;

use App\Enums\ThemePreset;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Owner\OwnerShowroom;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\FacilityShowroom;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\ShowroomMediaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ShowroomAndThemeConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_manage_showroom_photos_and_public_booking_displays_and_preselects_spaces(): void
    {
        Storage::fake();

        $business = Business::factory()->create([
            'name' => 'Emerald Sanctuary Lounge',
            'theme_preset' => ThemePreset::Emerald->value,
        ]);
        $lounge = BookableUnit::factory()->for($business)->create([
            'name' => 'Main Lounge Suite',
            'capacity' => 8,
            'rate' => 1200,
        ]);
        $privateRoom = BookableUnit::factory()->for($business)->create([
            'name' => 'Private Villa Room',
            'capacity' => 4,
            'rate' => 950,
        ]);
        $owner = User::factory()->businessOwner($business)->create();

        // 1. Owner uploads two showroom photos via OwnerSettings CMS
        Livewire::actingAs($owner)
            ->test(OwnerSettings::class)
            ->set('showroomPhotoUpload', UploadedFile::fake()->image('lounge.jpg', 800, 600))
            ->set('showroomCaption', 'Sunlit Main Lounge with garden view')
            ->set('showroomCategory', 'Main Lounge')
            ->set('showroomUnitId', $lounge->id)
            ->set('showroomVisible', true)
            ->call('addShowroomPhoto')
            ->assertHasNoErrors()
            ->set('showroomPhotoUpload', UploadedFile::fake()->image('private-room.jpg', 800, 600))
            ->set('showroomCaption', 'Quiet Private Room for 4')
            ->set('showroomCategory', 'Private Rooms')
            ->set('showroomUnitId', $privateRoom->id)
            ->set('showroomVisible', true)
            ->call('addShowroomPhoto')
            ->assertHasNoErrors();

        $business->refresh();
        $photos = app(ShowroomMediaService::class)->allPhotos($business);
        $this->assertCount(2, $photos);
        Storage::disk()->assertExists($photos[0]['path']);
        Storage::disk()->assertExists($photos[1]['path']);

        // 2. Owner can reorder, edit caption, and toggle visibility
        $firstId = $photos[0]['id'];
        $secondId = $photos[1]['id'];

        Livewire::actingAs($owner)
            ->test(OwnerSettings::class)
            ->call('reorderShowroomPhoto', $secondId, 'up')
            ->call('startEditShowroomPhoto', $secondId)
            ->set('editShowroomCaption', 'Executive Private Room')
            ->call('saveShowroomPhoto')
            ->assertHasNoErrors()
            ->call('toggleShowroomPhotoVisibility', $firstId);

        $business->refresh();
        $updatedPhotos = app(ShowroomMediaService::class)->allPhotos($business);
        $this->assertSame($secondId, $updatedPhotos[0]['id']);
        $this->assertSame('Executive Private Room', $updatedPhotos[0]['caption']);
        $this->assertFalse($updatedPhotos[1]['is_visible']);

        // 3. Public endpoint serves visible photo, returns 404 for hidden photo to guest, allows owner preview
        auth()->logout();

        $this->get(route('businesses.showroom-photo', ['business' => $business->slug, 'photoId' => $secondId]))
            ->assertOk();

        $this->get(route('businesses.showroom-photo', ['business' => $business->slug, 'photoId' => $firstId]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('businesses.showroom-photo', ['business' => $business->slug, 'photoId' => $firstId]))
            ->assertOk();

        // 4. Public booking page renders visible showroom photo and "Book This Space" pre-selects unit
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->assertSee('Facility Showroom')
            ->assertSee('Executive Private Room')
            ->assertDontSee('Sunlit Main Lounge with garden view')
            ->call('bookShowroomSpace', $privateRoom->id)
            ->assertSet('unitFilter', (string) $privateRoom->id)
            ->assertSee('Private Villa Room')
            ->assertDispatched('scroll-to-booking-matrix');

        // 5. Owner deletes showroom photo and file is removed from storage
        $removedPath = $updatedPhotos[0]['path'];
        Livewire::actingAs($owner)
            ->test(OwnerSettings::class)
            ->call('deleteShowroomPhoto', $secondId);

        $this->assertCount(1, app(ShowroomMediaService::class)->allPhotos($business->fresh()));
        Storage::disk()->assertMissing($removedPath);
    }

    public function test_unauthorized_staff_cannot_modify_showroom_assets(): void
    {
        Storage::fake();

        $business = Business::factory()->create();
        $staff = User::factory()->businessStaff($business)->create();
        $otherBusiness = Business::factory()->create();
        $otherOwner = User::factory()->businessOwner($otherBusiness)->create();

        $service = app(ShowroomMediaService::class);
        $file = UploadedFile::fake()->image('unauthorized.jpg');

        $this->expectException(AuthorizationException::class);
        $service->addPhoto($staff, $business, $file, 'Attempt', 'Main Lounge');

        // Also ensure cross-tenant owner is blocked
        $this->assertFalse($otherOwner->canManageBusiness($business));
    }

    public function test_public_booking_views_contain_zero_violet_or_purple_utility_classes(): void
    {
        $views = [
            resource_path('views/livewire/public/business-slot-booking.blade.php'),
            resource_path('views/livewire/public/digital-booking-pass.blade.php'),
            resource_path('views/livewire/public/business-directory.blade.php'),
        ];

        foreach ($views as $viewPath) {
            $contents = file_get_contents($viewPath);
            $this->assertIsString($contents);
            $this->assertDoesNotMatchRegularExpression('/\b(violet|purple)-\d{2,3}\b/', $contents, "Found leftover violet/purple class in {$viewPath}");
        }
    }

    public function test_public_showroom_nav_animated_slideshow_and_owner_five_photo_limit(): void
    {
        Storage::fake();

        $business = Business::factory()->create(['name' => 'Bayview Courts & Lounge']);
        BookableUnit::factory()->for($business)->create(['name' => 'Court 1', 'rate' => 350]);
        $owner = User::factory()->businessOwner($business)->create();

        // Top navigation contains Showroom link
        $this->get(route('businesses.index'))
            ->assertOk()
            ->assertSee('Showroom')
            ->assertSee(route('showroom.index'));

        // Owner side navigation contains Showroom Pictures link & /owner/showroom renders
        $this->actingAs($owner)
            ->get(route('owner.showroom'))
            ->assertOk()
            ->assertSee('Showroom Pictures')
            ->assertSee('0 / 5 pictures used');

        // Upload 5 pictures via OwnerShowroom — all 5 succeed
        $component = Livewire::actingAs($owner)->test(OwnerShowroom::class);
        for ($i = 1; $i <= 5; $i++) {
            $component
                ->set('photoUpload', UploadedFile::fake()->image("facility-{$i}.jpg", 800, 500))
                ->set('caption', "Facility View {$i}")
                ->set('category', 'Main Lounge')
                ->call('uploadPhoto')
                ->assertHasNoErrors();
        }

        $this->assertCount(5, app(ShowroomMediaService::class)->allPhotos($business->fresh()));

        // Attempting to upload a 6th picture is blocked by the 5-photo limit
        $component
            ->set('photoUpload', UploadedFile::fake()->image('facility-6.jpg', 800, 500))
            ->set('caption', 'Sixth Photo')
            ->set('category', 'Amenities')
            ->call('uploadPhoto')
            ->assertSee('Maximum of 5 showroom photos reached');

        $this->assertCount(5, app(ShowroomMediaService::class)->allPhotos($business->fresh()));

        // Public /showroom displays the facility and its slideshow pictures
        auth()->logout();
        $this->get(route('showroom.index'))
            ->assertOk()
            ->assertSee('Bayview Courts & Lounge')
            ->assertSee('Facility View 1');

        Livewire::test(FacilityShowroom::class)
            ->assertSee('Bayview Courts & Lounge')
            ->assertSee('1 facility · 5 photos');
    }
}
