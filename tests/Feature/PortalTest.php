<?php

namespace Tests\Feature;

use App\Models\AddressSubmission;
use App\Models\Declaration;
use App\Models\SolidarityFundAuthorization;
use App\Models\User;
use App\Models\ZaaierAuthorization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public static function forms(): array
    {
        $address = ['name' => 'Test', 'street' => 'Voorbeeldstraat 1', 'zipcode' => '1234 AB', 'city' => 'Rijssen', 'submission_date' => '2026-01-01'];
        $authorization = $address + ['initials' => 'T.', 'iban' => 'x'];

        return [
            'zaaier' => ['zaaier-authorizations', 'zaaier_authorizations', $authorization],
            'solidarity fund' => ['solidarity-fund-authorizations', 'solidarity_fund_authorizations', $authorization],
            'privacy' => ['privacy-consents', 'privacy_consents', $address + ['birth_date' => '1980-01-01', 'place' => 'Rijssen']],
        ];
    }

    #[DataProvider('forms')]
    public function test_form_opens_once_and_redirects_after_it_was_submitted(string $route, string $table, array $row): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route("$route.create"))->assertOk();

        DB::table($table)->insert($row + ['user_id' => $user->id]);

        $this->actingAs($user)->get(route("$route.create"))
            ->assertRedirect(route("$route.index"))
            ->assertSessionHas('error');
    }

    public function test_address_submission_shows_the_submitted_details_instead_of_the_profile(): void
    {
        $user = User::factory()->create();
        $submission = AddressSubmission::create([
            'user_id' => $user->id, 'name' => 'Ingevulde Naam', 'email' => 'ingevuld@example.com',
            'date_of_birth' => '1980-02-03', 'phone_number' => '0600000000',
            'old_street' => 'A', 'old_number' => '1', 'old_zipcode' => '1234 AB', 'old_city' => 'Rijssen',
            'new_street' => 'B', 'new_number' => '2', 'new_zipcode' => '1234 CD', 'new_city' => 'Rijssen',
        ]);

        $this->actingAs($user)->get(route('address-submissions.show', $submission))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('submission.name', 'Ingevulde Naam')
                ->where('submission.phone_number', '0600000000')
                ->where('submission.date_of_birth', '1980-02-03')
                ->missing('submission.user'));
    }

    public function test_detail_pages_only_show_the_last_four_characters_of_the_iban(): void
    {
        $user = User::factory()->create();
        $iban = 'NL00 TEST 0123 4567 89';
        $address = ['user_id' => $user->id, 'name' => 'Test', 'street' => 'Voorbeeldstraat', 'zipcode' => '1234 AB', 'city' => 'Rijssen'];
        $authorization = $address + ['initials' => 'T.', 'iban' => $iban, 'submission_date' => '2026-01-01', 'agreed' => true];

        $urls = [
            route('declarations.show', Declaration::create($address + ['number' => '1', 'bankaccountnumber' => $iban, 'amount' => 10, 'explanation' => 'Test'])),
            route('zaaier-authorizations.show', ZaaierAuthorization::create($authorization)),
            route('solidarity-fund-authorizations.show', SolidarityFundAuthorization::create($authorization)),
        ];

        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)
                ->assertInertia(fn (AssertableInertia $page) => $page->where('maskedIban', '•••• 6789'))
                ->assertDontSee('TEST 0123');
        }
    }

    public function test_detail_page_still_opens_when_the_iban_cannot_be_decrypted(): void
    {
        $user = User::factory()->create();
        $declaration = Declaration::create(['user_id' => $user->id, 'name' => 'Test', 'street' => 'Voorbeeldstraat', 'number' => '1', 'zipcode' => '1234 AB', 'city' => 'Rijssen', 'bankaccountnumber' => 'x', 'amount' => 10, 'explanation' => 'Test']);
        DB::table('declarations')->update(['bankaccountnumber' => 'onleesbaar']);

        $this->actingAs($user)->get(route('declarations.show', $declaration))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('maskedIban', null));
    }
}
