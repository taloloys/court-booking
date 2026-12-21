<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerSystemManualVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_owner_can_view_system_manual_video_page_and_sees_top_nav_link(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->businessOwner($business)->create();

        $this->actingAs($owner)
            ->get('/owner')
            ->assertOk()
            ->assertSee('System Manual')
            ->assertSee(route('owner.system-manual'), false);

        $this->actingAs($owner)
            ->get('/owner/system-manual')
            ->assertOk()
            ->assertSee('Business Owner System Manual')
            ->assertSee('System Manual')
            ->assertSee('business-owner-guide.mp4', false)
            ->assertSee('business-owner-guide-poster.jpg', false)
            ->assertSee('Play Tutorial Video')
            ->assertSee('Welcome &amp; Owner Portal Tour', false)
            ->assertSee('Adding Rooms, Courts &amp; Spaces', false)
            ->assertSee('Setting Prices &amp; Rates', false)
            ->assertSee('Payment Setup &amp; Verification', false)
            ->assertSee('Showroom Pictures &amp; Daily Ops', false)
            ->assertSee('Quick Recap &amp; Support', false)
            ->assertSee('How to Add Rooms / Spaces')
            ->assertSee('How to Set &amp; Update Prices', false)
            ->assertSee('How to Upload Showroom Pictures');
    }

    public function test_guest_is_redirected_to_login_when_visiting_system_manual(): void
    {
        $this->get('/owner/system-manual')
            ->assertRedirect('/login');
    }
}
