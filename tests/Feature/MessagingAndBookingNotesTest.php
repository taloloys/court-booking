<?php

namespace Tests\Feature;

use App\Livewire\Admin\AdminChatWidget;
use App\Livewire\Admin\AdminMessages;
use App\Livewire\Owner\OwnerAgenda;
use App\Livewire\Owner\OwnerChatWidget;
use App\Livewire\Owner\OwnerMessages;
use App\Livewire\Public\BusinessChatWidget;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\BookableUnit;
use App\Models\Booking;
use App\Models\Business;
use App\Models\ChatThread;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MessagingAndBookingNotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_special_instructions_and_payment_proof_note_appear_in_owner_agenda(): void
    {
        Storage::fake();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-02 09:00:00', 'Asia/Manila'));

        $business = Business::factory()->create([
            'name' => 'Ormoc Court Hub',
            'auto_confirm_bookings' => false,
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'gcash_account_name' => 'Owner GCash',
            'gcash_account_number' => '09171234567',
            'accepted_payment_methods' => ['gcash'],
        ]);
        $unit = BookableUnit::factory()->create([
            'business_id' => $business->id,
            'name' => 'Court 1',
            'rate' => 300,
            'slot_duration_minutes' => 60,
            'is_active' => true,
        ]);
        $owner = User::factory()->businessOwner($business)->create();

        // 1. Customer books with Special Instructions
        Livewire::test(BusinessSlotBooking::class, ['business' => $business])
            ->set('date', '2027-01-02')
            ->call('toggleSlot', $unit->id, '16:00:00')
            ->set('customerName', 'Juan Dela Cruz')
            ->set('customerPhone', '09175550194')
            ->set('specialInstructions', 'Need 2 extra rackets please')
            ->call('confirmBooking')
            ->assertRedirect();

        $booking = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame('Need 2 extra rackets please', $booking->special_instructions);

        // 2. Customer uploads QR screenshot with Payment Note
        Livewire::test(DigitalBookingPass::class, ['booking' => $booking])
            ->set('selectedPaymentMethod', 'gcash')
            ->set('paymentProof', UploadedFile::fake()->image('receipt.png', 400, 600))
            ->set('paymentProofNote', 'This is a partial payment; I will pay the remaining balance upon arrival.')
            ->call('submitPaymentProof')
            ->assertHasNoErrors();

        $booking->refresh();
        $this->assertSame(
            'This is a partial payment; I will pay the remaining balance upon arrival.',
            $booking->payment_proof_note,
        );

        // 3. Owner sees both notes on Needs Attention AND when opening/inspecting the slot
        $this->actingAs($owner);
        Livewire::test(OwnerAgenda::class)
            ->set('date', '2027-01-02')
            ->assertSee('This is a partial payment; I will pay the remaining balance upon arrival.')
            ->assertSee('Need 2 extra rackets please')
            ->call('inspectSlot', "{$unit->id}|2027-01-02|16:00:00")
            ->assertSee('Special Instructions')
            ->assertSee('Payment Note');

        CarbonImmutable::setTestNow();
    }

    public function test_guest_and_owner_can_chat_in_real_time_with_strict_tenant_isolation(): void
    {
        $businessA = Business::factory()->create(['name' => 'Alpha Arena']);
        $ownerA = User::factory()->businessOwner($businessA)->create(['name' => 'Owner Alpha']);

        $businessB = Business::factory()->create(['name' => 'Beta Arena']);
        $ownerB = User::factory()->businessOwner($businessB)->create(['name' => 'Owner Beta']);

        // Guest sends message on Alpha Arena's public page
        Livewire::test(BusinessChatWidget::class, ['business' => $businessA])
            ->call('toggleChat')
            ->set('guestName', 'Maria Santos')
            ->set('guestPhone', '09171112233')
            ->set('messageBody', 'Hi, are extra paddles available?')
            ->call('sendMessage')
            ->assertHasNoErrors()
            ->assertSee('Hi, are extra paddles available?');

        $thread = ChatThread::query()->where('business_id', $businessA->id)->firstOrFail();

        // Owner A reads and replies
        $this->actingAs($ownerA);
        Livewire::test(OwnerMessages::class)
            ->assertSee('Maria Santos')
            ->assertSee('Hi, are extra paddles available?')
            ->set('replyBody', 'Yes! Paddles are ₱50 each at the counter.')
            ->call('sendReply')
            ->assertHasNoErrors()
            ->assertSee('Yes! Paddles are ₱50 each at the counter.');

        // Guest sees Owner A's reply
        auth()->logout();
        Livewire::withCookies(['myres_chat_guest_token' => $thread->guest_token])
            ->test(BusinessChatWidget::class, ['business' => $businessA])
            ->call('toggleChat')
            ->assertSee('Yes! Paddles are ₱50 each at the counter.');

        // Multi-tenant isolation: Owner B cannot see or select Alpha Arena's thread
        $this->actingAs($ownerB);
        Livewire::test(OwnerMessages::class)
            ->assertDontSee('Maria Santos')
            ->assertDontSee('Hi, are extra paddles available?');
    }

    public function test_business_owner_and_super_admin_can_chat_directly(): void
    {
        $business = Business::factory()->create(['name' => 'Gamma Court']);
        $owner = User::factory()->businessOwner($business)->create(['name' => 'Owner Gamma']);
        $admin = User::factory()->superAdmin()->create(['name' => 'Super Admin']);

        // Owner sends support message to Super Admin
        $this->actingAs($owner);
        Livewire::test(OwnerMessages::class)
            ->call('setTab', 'admin_support')
            ->set('replyBody', 'Hello Admin, please help verify our subscription.')
            ->call('sendReply')
            ->assertHasNoErrors()
            ->assertSee('Hello Admin, please help verify our subscription.');

        // Super Admin sees it and replies
        $this->actingAs($admin);
        Livewire::test(AdminMessages::class)
            ->assertSee('Gamma Court')
            ->assertSee('Hello Admin, please help verify our subscription.')
            ->set('replyBody', 'Checked and approved! Your account is active.')
            ->call('sendReply')
            ->assertHasNoErrors()
            ->assertSee('Checked and approved! Your account is active.');

        // Owner sees Super Admin's reply
        $this->actingAs($owner);
        Livewire::test(OwnerMessages::class)
            ->call('setTab', 'admin_support')
            ->assertSee('Checked and approved! Your account is active.');
    }

    public function test_floating_chat_widgets_show_unread_count_and_shake_class_when_unread_messages_exist(): void
    {
        $business = Business::factory()->create(['name' => 'Delta Court']);
        $owner = User::factory()->businessOwner($business)->create(['name' => 'Owner Delta']);
        $admin = User::factory()->superAdmin()->create(['name' => 'Super Admin']);

        // Guest sends 2 messages to Delta Court
        Livewire::test(BusinessChatWidget::class, ['business' => $business])
            ->call('toggleChat')
            ->set('guestName', 'Carlos Reyes')
            ->set('guestPhone', '09171239900')
            ->set('messageBody', 'Message 1')
            ->call('sendMessage')
            ->set('messageBody', 'Message 2')
            ->call('sendMessage');

        // Owner's floating widget shows 2 unread messages and the shake attention class
        $this->actingAs($owner);
        Livewire::test(OwnerChatWidget::class, ['business' => $business])
            ->assertSee('2')
            ->assertSeeHtml('myres-chat-attention')
            ->call('toggleChat')
            ->assertSee('Message 1')
            ->assertSee('Message 2');

        // Owner sends a message to Super Admin via the floating widget
        Livewire::test(OwnerChatWidget::class, ['business' => $business])
            ->call('toggleChat')
            ->call('setTab', 'admin_support')
            ->set('replyBody', 'Need admin help')
            ->call('sendReply');

        // Super Admin's floating widget shows 1 unread message and the shake attention class
        $this->actingAs($admin);
        Livewire::test(AdminChatWidget::class)
            ->assertSee('1')
            ->assertSeeHtml('myres-chat-attention')
            ->call('toggleChat')
            ->assertSee('Need admin help');
    }

    public function test_super_admin_portal_renders_admin_sidebar_partner_messages_and_floating_chat(): void
    {
        $admin = User::factory()->superAdmin()->create(['name' => 'Platform Super Admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Super Admin Console')
            ->assertSee('All Partner Businesses')
            ->assertSee('Partner Messages')
            ->assertSee('Partner Chat');

        $this->actingAs($admin)
            ->get(route('admin.messages'))
            ->assertOk()
            ->assertSee('Partner Messages')
            ->assertSee('All Partner Businesses');

        // Public booking page & digital pass both render the floating Chat with Us widget
        auth()->logout();
        $biz = Business::factory()->create([
            'name' => 'Public Chat Court',
            'contact_phone' => '09179998877',
        ]);
        $this->get(route('businesses.show', $biz))
            ->assertOk()
            ->assertSee('Chat with Us');

        // Browsing directory shows Contact Owner button, contact info, and inline Direct Chat modal
        Livewire::test(BusinessDirectory::class)
            ->assertSee('Contact Owner')
            ->call('openContactModal', $biz->id)
            ->assertSee('09179998877')
            ->assertSee('Direct Chat');
    }
}
