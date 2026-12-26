<?php

namespace Tests\Feature;

use App\Filament\Resources\CatechesisSeasonResource;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Resources\ServiceResource;
use App\Filament\Resources\ServiceResource\Pages\EditService;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Widgets\PopularPagesTable;
use App\Filament\Widgets\VisitsChart;
use App\Filament\Widgets\VisitsOverview;
use App\Models\AgendaItem;
use App\Models\CatechesisRegistration;
use App\Models\CatechesisSeason;
use App\Models\CoinOrder;
use App\Models\Declaration;
use App\Models\News;
use App\Models\Page;
use App\Models\PageType;
use App\Models\PageView;
use App\Models\PickupMoment;
use App\Models\Room;
use App\Models\RoomReservation;
use App\Models\ScipioRegistration;
use App\Models\Service;
use App\Models\Setting;
use App\Models\TreatOrder;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function page(string $content = '<p>Tekst</p>'): Page
    {
        $type = PageType::create(['name' => 'Pagina', 'max_count' => 100]);

        return Page::create(['title' => 'Titel', 'slug' => 'titel', 'page_type_id' => $type->id, 'content' => $content, 'sort_order' => 0, 'is_active' => true]);
    }

    private function createRecords(User $user): void
    {
        $service = Service::factory()->create();
        Service::factory()->create(['agenda_item_id' => AgendaItem::factory()->create(['start_date' => now()->subDay(), 'end_date' => now()->subDay()])]);
        CatechesisRegistration::factory()->create();
        Declaration::create([
            'user_id' => $user->id, 'name' => 'Jan', 'email' => 'jan@example.com', 'street' => 'Straat', 'number' => '1',
            'zipcode' => '7461 AA', 'city' => 'Rijssen', 'bankaccountnumber' => 'NL00TEST0123456789', 'amount' => 10,
            'explanation' => 'Test', 'status' => 'pending',
        ]);
        News::create(['title' => 'Bericht', 'slug' => 'bericht', 'content' => '<p>Tekst</p>', 'description' => 'Tekst', 'is_published' => true]);
        $this->page();
        $moment = PickupMoment::create(['date' => now()->addWeek(), 'active' => true]);
        CoinOrder::create(['user_id' => $user->id, 'name' => 'Jan', 'email' => 'jan@example.com', 'silver_coins' => 1, 'gold_coins' => 0, 'total_amount' => 10, 'status' => 'paid', 'pickup_moment_id' => $moment->id]);
        $room = Room::create(['name' => 'Zaal', 'is_active' => true]);
        RoomReservation::create(['user_id' => $user->id, 'room_id' => $room->id, 'subject' => 'Kring', 'number_of_people' => 5, 'start_time' => now()->addDay(), 'end_time' => now()->addDay()->addHour()]);
        ScipioRegistration::forceCreate(['regnr' => '123', 'email' => 'jan@example.com']);
        Setting::forceCreate(['key' => 'test', 'value' => '1']);
        TreatOrder::create(['name' => 'Jan', 'email' => 'jan@example.com', 'phone' => '06', 'snoeprollen_quantity' => 1, 'stroopwafels_quantity' => 0, 'total_amount' => 7.35, 'status' => 'paid']);
    }

    public function test_admin_can_open_every_page(): void
    {
        $admin = $this->user('admin');
        $this->createRecords($admin);
        $this->actingAs($admin)->withoutExceptionHandling();

        $this->get('/admin')->assertOk();

        $opened = 0;

        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $record = $resource::getModel()::query()->first();
            $this->assertNotNull($record, "Geen testrecord voor {$resource}");

            foreach (array_keys($resource::getPages()) as $name) {
                $parameters = in_array($name, ['edit', 'view']) ? ['record' => $record] : [];
                $this->get($resource::getUrl($name, $parameters))->assertOk();
                $opened++;
            }
        }

        $this->assertGreaterThan(40, $opened);
    }

    public function test_roles_only_see_their_own_resources(): void
    {
        $allowed = [
            'koster' => ['rooms', 'room-reservations'],
            'muntenuitgifte' => ['pickup-moments'],
            'predikant' => ['services'],
        ];

        foreach ($allowed as $role => $slugs) {
            $this->actingAs($this->user($role));

            foreach (Filament::getPanel('admin')->getResources() as $resource) {
                $this->get($resource::getUrl('index'))
                    ->assertStatus(in_array($resource::getSlug(), $slugs) ? 200 : 403);
            }
        }

        $this->actingAs($this->user('user'))->get('/admin')->assertForbidden();
    }

    public function test_only_admin_can_delete_services(): void
    {
        $service = Service::factory()->create();

        $this->actingAs($this->user('predikant'));
        Livewire::test(EditService::class, ['record' => $service->id])->assertActionHidden('delete');
        $this->assertTrue(ServiceResource::getDeleteAnyAuthorizationResponse()->denied());

        $this->actingAs($this->user('admin'));
        Livewire::test(EditService::class, ['record' => $service->id])->assertActionVisible('delete');
        $this->assertTrue(ServiceResource::getDeleteAnyAuthorizationResponse()->allowed());
    }

    public function test_season_with_registrations_cannot_be_deleted(): void
    {
        $registration = CatechesisRegistration::factory()->create();

        $this->assertTrue(CatechesisSeasonResource::getDeleteAuthorizationResponse($registration->season)->denied());
        $this->assertTrue(CatechesisSeasonResource::getDeleteAuthorizationResponse(CatechesisSeason::factory()->create())->allowed());
    }

    public function test_saving_a_page_keeps_its_content(): void
    {
        $page = $this->page(
            '<p><strong>Kop</strong><br>Tekst met <em>nadruk</em> en <a href="/contact">een link</a>.</p>'
            .'<ul><li><p>Punt</p></li></ul>'
            .'<img src="/storage/images/kerk.png" width="800" height="400">'
            .'<table><tbody><tr><th><p>Naam</p></th></tr><tr><td><p>Jan</p></td></tr></tbody></table>'
        );

        $this->actingAs($this->user('admin'));
        Livewire::test(EditPage::class, ['record' => $page->id])
            ->fillForm(['title' => 'Nieuwe titel'])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('Nieuwe titel', $page->title);

        foreach (['<strong>Kop</strong><br>', '<em>nadruk</em>', 'href="/contact"', '<li><p>Punt</p></li>', 'src="/storage/images/kerk.png"', '<th', 'Naam', '<td', 'Jan'] as $part) {
            $this->assertStringContainsString($part, $page->content);
        }
    }

    public function test_tables_and_widgets_work(): void
    {
        $page = $this->page();
        PageView::forceCreate(['path' => '/contact', 'visitor_hash' => 'a', 'created_at' => now()]);

        $this->actingAs($admin = $this->user('admin'));

        Livewire::test(ListPages::class)->assertCanSeeTableRecords([$page])->searchTable('bestaat niet')->assertCanNotSeeTableRecords([$page]);
        Livewire::test(ListUsers::class)->filterTable('role', 'koster')->assertCanNotSeeTableRecords([$admin]);
        Livewire::test(PopularPagesTable::class)->assertSee('/contact');
        Livewire::test(VisitsChart::class)->assertOk();
        Livewire::test(VisitsOverview::class)->assertOk();
    }
}
