<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PricingModel;
use App\Enums\RoomType;
use App\Livewire\Admin\BusinessManager;
use App\Livewire\Owner\OwnerSettings;
use App\Livewire\Public\BusinessDirectory;
use App\Livewire\Public\BusinessSlotBooking;
use App\Livewire\Public\DigitalBookingPass;
use App\Models\AuditLog;
use App\Models\BookableUnit;
use App\Models\Business;
use App\Models\User;
use App\Services\BusinessAdminService;
use App\Services\SlotBookingService;
use App\Services\StayBookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StructuredRoomTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_type_enum_and_natural_language_search_parsing(): void
    {
        $values = RoomType::values();
        $this->assertCount(13, $values);
        $this->assertCount(13, array_unique($values));
        foreach ($values as $value) {
            $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $value);
        }

        $grouped = RoomType::groupedOptions();
        $this->assertCount(3, $grouped);
        $flattened = [];
        foreach ($grouped as $groupCases) {
            foreach ($groupCases as $case) {
                $flattened[] = $case->value;
            }
        }
        $this->assertCount(13, $flattened);
        $this->assertSame($values, $flattened);

        $this->assertSame(['good_for_2'], RoomType::matchingValuesForQuery('good for 2'));
        $this->assertSame('tomorrow', RoomType::stripMatchedPhrases('good for 2 tomorrow'));
        $this->assertSame(['family'], RoomType::matchingValuesForQuery('family room'));
        $this->assertSame(['function_hall'], RoomType::matchingValuesForQuery('function hall'));
    }

    public function test_owner_settings_crud_validation_staff_lockout_and_cross_tenant_isolation(): void
    {
        $businessA = Business::factory()->category('pension_house')->create([
            'unit_label' => 'Room',
        ]);
        $ownerA = User::factory()->businessOwner($businessA)->create();
        $staffA = User::factory()->businessStaff($businessA)->create();

        $businessB = Business::factory()->category('pension_house')->create([
            'unit_label' => 'Room',
        ]);
        $otherUnit = BookableUnit::factory()->for($businessB)->withRoomType(RoomType::Single)->create([
            'name' => 'Other Venue Room',
        ]);

        // business_staff cannot access OwnerSettings
        $this->actingAs($staffA)->get('/owner/settings')->assertForbidden();
        Livewire::actingAs($staffA)
            ->test(OwnerSettings::class)
            ->assertForbidden();

        // Owner A adds a unit with room_type = 'family'
        $this->actingAs($ownerA);
        $component = Livewire::test(OwnerSettings::class)
            ->set('newUnitName', 'Garden Family Suite')
            ->set('newUnitDescription', 'Queen beds with balcony')
            ->set('newUnitRoomType', 'family')
            ->set('newUnitPricingModel', PricingModel::PerHour->value)
            ->set('newUnitRate', 1200)
            ->set('newUnitCapacity', 6)
            ->call('addUnit')
            ->assertHasNoErrors();

        $createdUnit = BookableUnit::query()
            ->where('business_id', $businessA->id)
            ->where('name', 'Garden Family Suite')
            ->firstOrFail();
        $this->assertSame(RoomType::Family, $createdUnit->room_type);

        $createdLog = AuditLog::query()
            ->where('business_id', $businessA->id)
            ->where('action', 'unit.created')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('family', $createdLog->new_values['room_type'] ?? null);

        // Validation rejects invalid arbitrary room_type strings in addUnit()
        foreach (['penthouse_hacked', '<script>alert(1)</script>'] as $invalidType) {
            Livewire::test(OwnerSettings::class)
                ->set('newUnitName', 'Invalid Room')
                ->set('newUnitRoomType', $invalidType)
                ->set('newUnitRate', 500)
                ->set('newUnitCapacity', 2)
                ->call('addUnit')
                ->assertHasErrors(['newUnitRoomType']);
        }

        // Owner A updates room_type to 'good_for_2' via saveSettings()
        $unitsState = $component->get('unitsState');
        $index = collect($unitsState)->search(fn (array $row): bool => (int) $row['id'] === $createdUnit->id);
        $this->assertNotFalse($index);

        $unitsState[$index]['room_type'] = 'good_for_2';
        Livewire::test(OwnerSettings::class)
            ->set('unitsState', $unitsState)
            ->call('saveSettings')
            ->assertHasNoErrors();
        $this->assertSame(RoomType::GoodFor2, $createdUnit->fresh()->room_type);

        // Validation rejects invalid arbitrary room_type strings in saveSettings()
        foreach (['penthouse_hacked', '<script>alert(1)</script>'] as $invalidType) {
            $badState = $unitsState;
            $badState[$index]['room_type'] = $invalidType;
            Livewire::test(OwnerSettings::class)
                ->set('unitsState', $badState)
                ->call('saveSettings')
                ->assertHasErrors(["unitsState.{$index}.room_type"]);
        }

        // Owner A clears room_type back to '' (stored as null)
        $unitsState[$index]['room_type'] = '';
        Livewire::test(OwnerSettings::class)
            ->set('unitsState', $unitsState)
            ->call('saveSettings')
            ->assertHasNoErrors();
        $this->assertNull($createdUnit->fresh()->room_type);

        // Cross-tenant isolation: Owner A submitting Owner B's unit ID cannot mutate Owner B's room_type
        $tamperedState = $unitsState;
        $tamperedState[] = [
            'id' => $otherUnit->id,
            'name' => 'Hacked Room',
            'description' => '',
            'room_type' => 'function_hall',
            'rate' => 1,
            'pricing_model' => PricingModel::PerHour->value,
            'allow_half_hour' => false,
            'half_hour_rate' => null,
            'daily_rate' => null,
            'monthly_rate' => null,
            'capacity' => 10,
            'is_active' => true,
        ];

        Livewire::test(OwnerSettings::class)
            ->set('unitsState', $tamperedState)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertSame(RoomType::Single, $otherUnit->fresh()->room_type);
        $this->assertSame('Other Venue Room', $otherUnit->fresh()->name);
    }

    public function test_super_admin_unit_crud_normalizes_room_type_and_records_audit_logs(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $business = Business::factory()->category('pension_house')->create([
            'unit_label' => 'Room',
        ]);
        $service = app(BusinessAdminService::class);

        // Valid room_type persisted and audited
        $unit = $service->addUnit($admin, $business, [
            'name' => 'Executive Room 1',
            'room_type' => 'family',
            'rate' => 1800,
            'pricing_model' => PricingModel::PerHour->value,
            'slot_duration_minutes' => 60,
            'capacity' => 6,
        ]);
        $this->assertSame(RoomType::Family, $unit->room_type);
        $createdLog = AuditLog::query()
            ->where('business_id', $business->id)
            ->where('action', 'unit.created')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('family', $createdLog->new_values['room_type'] ?? null);

        // Invalid/empty strings normalized to null
        $invalidUnit = $service->addUnit($admin, $business, [
            'name' => 'Normalized Room',
            'room_type' => 'not_a_real_type',
            'rate' => 900,
            'pricing_model' => PricingModel::PerHour->value,
            'slot_duration_minutes' => 60,
            'capacity' => 2,
        ]);
        $this->assertNull($invalidUnit->room_type);

        $updated = $service->updateUnit($admin, $unit, [
            'room_type' => 'good_for_2',
        ]);
        $this->assertSame(RoomType::GoodFor2, $updated->room_type);
        $updatedLog = AuditLog::query()
            ->where('business_id', $business->id)
            ->where('action', 'unit.updated')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('family', $updatedLog->old_values['room_type'] ?? null);
        $this->assertSame('good_for_2', $updatedLog->new_values['room_type'] ?? null);

        $cleared = $service->updateUnit($admin, $updated, [
            'room_type' => '',
        ]);
        $this->assertNull($cleared->room_type);

        // BusinessManager::saveUnit() validates and saves unitRoomType
        Livewire::actingAs($admin)
            ->test(BusinessManager::class)
            ->call('openUnitModal', $business->id)
            ->set('unitName', 'Hall A')
            ->set('unitRoomType', 'penthouse_hacked')
            ->set('unitRate', 5000)
            ->set('unitCapacity', 50)
            ->call('saveUnit')
            ->assertHasErrors(['unitRoomType']);

        Livewire::actingAs($admin)
            ->test(BusinessManager::class)
            ->call('openUnitModal', $business->id)
            ->set('unitName', 'Hall A')
            ->set('unitRoomType', 'function_hall')
            ->set('unitRate', 5000)
            ->set('unitCapacity', 50)
            ->call('saveUnit')
            ->assertHasNoErrors();

        $savedHall = BookableUnit::query()
            ->where('business_id', $business->id)
            ->where('name', 'Hall A')
            ->firstOrFail();
        $this->assertSame(RoomType::FunctionHall, $savedHall->room_type);
    }

    public function test_public_storefront_room_type_filters_for_zero_one_and_multiple_types(): void
    {
        // 0 distinct room types (e.g., sports court) -> no room type filter bar
        $courtBiz = Business::factory()->category('sports_court')->create([
            'name' => 'Bayview Courts',
            'unit_label' => 'Court',
        ]);
        BookableUnit::factory()->for($courtBiz)->create(['name' => 'Court 1']);
        BookableUnit::factory()->for($courtBiz)->create(['name' => 'Court 2']);

        Livewire::test(BusinessSlotBooking::class, ['business' => $courtBiz])
            ->assertDontSee('Filter by room type')
            ->assertDontSee('All Types');

        // 1 distinct room type -> still hidden (no redundant filter bar)
        $singleTypeBiz = Business::factory()->category('pension_house')->create([
            'name' => 'Solo Suites',
            'unit_label' => 'Room',
        ]);
        BookableUnit::factory()->for($singleTypeBiz)->withRoomType(RoomType::Single)->create(['name' => 'Room 101']);
        BookableUnit::factory()->for($singleTypeBiz)->withRoomType(RoomType::Single)->create(['name' => 'Room 102']);

        Livewire::test(BusinessSlotBooking::class, ['business' => $singleTypeBiz])
            ->assertDontSee('Filter by room type')
            ->assertDontSee('All Types');

        // >= 2 distinct room types in hourly mode -> shows filter bar, filters units, shows badge, resets bogus URL param
        $multiHourlyBiz = Business::factory()->category('pension_house')->create([
            'name' => 'City Haven Spaces',
            'unit_label' => 'Room',
            'enabled_booking_modes' => ['per_hour'],
        ]);
        $familyRoom = BookableUnit::factory()->for($multiHourlyBiz)->withRoomType(RoomType::Family)->create([
            'name' => 'Cedar Room',
            'capacity' => 6,
            'rate' => 900,
        ]);
        $coupleRoom = BookableUnit::factory()->for($multiHourlyBiz)->withRoomType(RoomType::GoodFor2)->create([
            'name' => 'Maple Room',
            'capacity' => 2,
            'rate' => 500,
        ]);

        Livewire::withQueryParams(['room_type' => 'bogus'])
            ->test(BusinessSlotBooking::class, ['business' => $multiHourlyBiz])
            ->assertSet('roomTypeFilter', 'all')
            ->assertSee('All Types')
            ->assertSee('Family Room')
            ->assertSee('Good for 2')
            ->assertSee('Family Room · 6 pax')
            ->call('setRoomTypeFilter', 'family')
            ->assertSet('roomTypeFilter', 'family')
            ->assertSee('Cedar Room')
            ->assertViewHas('visibleUnits', fn (array $units): bool => count($units) === 1 && (int) $units[0]['id'] === $familyRoom->id);

        // >= 2 distinct room types in per_day stay mode -> filters $stayUnits & clears selectedStayUnitId
        $lodgeBiz = Business::factory()->category('pension_house')->create([
            'name' => 'Harbor Pension',
            'unit_label' => 'Room',
            'enabled_booking_modes' => ['per_day'],
            'check_in_time' => '14:00:00',
            'check_out_time' => '12:00:00',
            'max_advance_booking_days' => 90,
        ]);
        $stayFamily = BookableUnit::factory()->for($lodgeBiz)->withRoomType(RoomType::Family)->create([
            'name' => 'Vista Family',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 2500,
            'capacity' => 6,
        ]);
        $stayCouple = BookableUnit::factory()->for($lodgeBiz)->withRoomType(RoomType::GoodFor2)->create([
            'name' => 'Harbor Twin',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 1400,
            'capacity' => 2,
        ]);

        Livewire::test(BusinessSlotBooking::class, ['business' => $lodgeBiz])
            ->assertSet('activeBookingMode', 'per_day')
            ->call('selectStayUnit', $stayCouple->id)
            ->assertSet('selectedStayUnitId', $stayCouple->id)
            ->call('setRoomTypeFilter', 'family')
            ->assertSet('selectedStayUnitId', null)
            ->assertViewHas('stayUnits', fn (array $units): bool => count($units) === 1 && (int) $units[0]['id'] === $stayFamily->id);
    }

    public function test_public_directory_room_type_filter_natural_language_search_and_bogus_url_fallback(): void
    {
        // When no active business has tagged units, Space Type quick-filter bar is hidden
        $untaggedBiz = Business::factory()->category('sports_court')->create([
            'name' => 'Arena 2 Sports Hub',
            'address' => 'Building 2, Main Road',
        ]);
        BookableUnit::factory()->for($untaggedBiz)->create(['name' => 'Court 2']);

        Livewire::test(BusinessDirectory::class)
            ->assertDontSee('Filter by room or space type')
            ->assertDontSee('All Types');

        // Create tagged venues with neutral names (not containing the exact room-type label)
        $familyVenue = Business::factory()->category('pension_house')->create([
            'name' => 'Sunrise Rest House',
            'address' => 'Brgy. Central',
        ]);
        BookableUnit::factory()->for($familyVenue)->withRoomType(RoomType::Family)->create([
            'name' => 'Unit Alpha',
            'capacity' => 6,
        ]);

        $coupleVenue = Business::factory()->category('pension_house')->create([
            'name' => 'Calm Hideaway Suites',
            'address' => 'Avenue West',
        ]);
        BookableUnit::factory()->for($coupleVenue)->withRoomType(RoomType::GoodFor2)->create([
            'name' => 'Unit Beta',
            'capacity' => 2,
        ]);

        $hallVenue = Business::factory()->category('events')->create([
            'name' => 'Grand Pavilion Place',
            'address' => 'Park Boulevard',
        ]);
        BookableUnit::factory()->for($hallVenue)->withRoomType(RoomType::FunctionHall)->create([
            'name' => 'Main Space',
            'capacity' => 100,
        ]);

        // Quick-filter bar visible & selecting roomTypeFilter = 'family' filters list and appends room_type=family to link
        Livewire::test(BusinessDirectory::class)
            ->assertSee('All Types')
            ->assertSee('Family Room')
            ->assertSee('Good for 2')
            ->assertSee('Function Hall')
            ->set('roomTypeFilter', 'family')
            ->assertSee('Sunrise Rest House')
            ->assertDontSee('Calm Hideaway Suites')
            ->assertDontSee('Grand Pavilion Place')
            ->assertDontSee('Arena 2 Sports Hub')
            ->assertSeeHtml('room_type=family');

        // Natural-language search: "family room"
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'family room')
            ->assertSee('Sunrise Rest House')
            ->assertDontSee('Calm Hideaway Suites')
            ->assertDontSee('Grand Pavilion Place')
            ->assertDontSee('Arena 2 Sports Hub')
            ->assertSee('Room Type: Family Room');

        // Natural-language search: "good for 2" does NOT falsely match "Arena 2 Sports Hub" / "Building 2"
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'good for 2')
            ->assertSee('Calm Hideaway Suites')
            ->assertDontSee('Arena 2 Sports Hub')
            ->assertDontSee('Sunrise Rest House')
            ->assertDontSee('Grand Pavilion Place')
            ->assertSee('Room Type: Good for 2');

        // Natural-language search: "function hall"
        Livewire::test(BusinessDirectory::class)
            ->set('search', 'function hall')
            ->assertSee('Grand Pavilion Place')
            ->assertDontSee('Sunrise Rest House')
            ->assertDontSee('Calm Hideaway Suites')
            ->assertDontSee('Arena 2 Sports Hub')
            ->assertSee('Room Type: Function Hall');

        // Invalid ?room_type=bogus falls back safely to 'all'
        Livewire::withQueryParams(['room_type' => 'bogus'])
            ->test(BusinessDirectory::class)
            ->assertSet('roomTypeFilter', 'all')
            ->assertSee('Sunrise Rest House')
            ->assertSee('Calm Hideaway Suites')
            ->assertSee('Grand Pavilion Place');
    }

    public function test_digital_booking_pass_displays_room_type_label_alongside_unit_name(): void
    {
        // Hourly booking pass
        $hourlyBiz = Business::factory()->category('pension_house')->create([
            'unit_label' => 'Room',
            'operating_open_time' => '06:00:00',
            'operating_close_time' => '22:00:00',
            'auto_confirm_bookings' => true,
        ]);
        $coupleUnit = BookableUnit::factory()->for($hourlyBiz)->withRoomType(RoomType::GoodFor2)->create([
            'name' => 'Room 202',
            'rate' => 600,
            'capacity' => 2,
        ]);
        $tomorrow = CarbonImmutable::now('Asia/Manila')->addDay()->toDateString();

        $hourlyBooking = app(SlotBookingService::class)->bookAvailableSlots(
            business: $hourlyBiz,
            customerName: 'Maria Santos',
            phone: '09175550001',
            requestedSlots: [
                [
                    'bookable_unit_id' => $coupleUnit->id,
                    'date' => $tomorrow,
                    'start_time' => '10:00:00',
                ],
            ],
            paymentMethod: PaymentMethod::GCash,
        );

        Livewire::test(DigitalBookingPass::class, ['booking' => $hourlyBooking])
            ->assertSee('Room 202')
            ->assertSee('Good for 2');

        // Stay booking pass
        $stayBiz = Business::factory()->category('pension_house')->create([
            'unit_label' => 'Room',
            'enabled_booking_modes' => ['per_day'],
            'check_in_time' => '14:00:00',
            'check_out_time' => '12:00:00',
            'max_advance_booking_days' => 90,
            'auto_confirm_bookings' => true,
        ]);
        $familyUnit = BookableUnit::factory()->for($stayBiz)->withRoomType(RoomType::Family)->create([
            'name' => 'Suite 301',
            'pricing_model' => PricingModel::PerDay,
            'rate' => 2200,
            'capacity' => 6,
        ]);

        $checkOutDate = CarbonImmutable::now('Asia/Manila')->addDays(2)->toDateString();
        $stayBooking = app(StayBookingService::class)->bookPerDayStay(
            $stayBiz,
            $familyUnit,
            $tomorrow,
            $checkOutDate,
            'Carlos Reyes',
            '09175550002',
            PaymentMethod::GCash,
        );

        $this->assertSame(BookingStatus::PendingVerification, $stayBooking->status);

        Livewire::test(DigitalBookingPass::class, ['booking' => $stayBooking])
            ->assertSee('Suite 301')
            ->assertSee('Family Room');
    }
}
