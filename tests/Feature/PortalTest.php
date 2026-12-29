<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
}
