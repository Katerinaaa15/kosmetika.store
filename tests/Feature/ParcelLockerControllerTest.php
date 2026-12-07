<?php
namespace Tests\Feature;
use App\Services\OmnivaParcelLockerService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
/**
 * Omniva pakomātu API testi. Ārējie HTTP pieprasījumi tiek aizstāti ar viltotu (fake) Omniva JSON.
 */
class ParcelLockerControllerTest extends TestCase
{
    // Testa dati: pakomāti Latvijā, viena pasta nodaļa (TYPE 1) un pakomāti Igaunijā un Lietuvā, kas jāfiltrē ārā
    public static function omnivaLocations(): array
    {
        $location = fn (array $data) => array_merge([
            'ZIP' => '1000', 'NAME' => '', 'TYPE' => '0', 'A0_NAME' => 'LV',
            'A1_NAME' => '', 'A2_NAME' => '', 'A3_NAME' => '', 'A5_NAME' => 'Iela', 'A7_NAME' => '1',
        ], $data);

        return [
            $location(['NAME' => 'Rīgas Akropoles pakomāts', 'A1_NAME' => 'Rīga']),
            $location(['NAME' => 'Rīgas Alfa pakomāts', 'A1_NAME' => 'Rīga']),
            $location(['NAME' => 'Ogres Rimi pakomāts', 'A1_NAME' => 'Ogres novads', 'A2_NAME' => 'Ogre']),
            $location(['NAME' => 'Piņķu pakomāts', 'A1_NAME' => 'Mārupes novads', 'A2_NAME' => 'Babītes pagasts', 'A3_NAME' => 'Piņķi']),
            $location(['NAME' => 'Ādažu pakomāts', 'A1_NAME' => 'Ādažu novads', 'A2_NAME' => 'Ādaži']),
            $location(['NAME' => 'Rīgas pasta nodaļa', 'A1_NAME' => 'Rīga', 'TYPE' => '1']),
            $location(['NAME' => 'Tallinna pakiautomaat', 'A0_NAME' => 'EE', 'A1_NAME' => 'Tallinn']),
            $location(['NAME' => 'Vilniaus paštomatas', 'A0_NAME' => 'LT', 'A1_NAME' => 'Vilnius']),
        ];
    }

    protected function setUp(): void
{
    parent::setUp();
    // Testi nedrīkst sūtīt īstus pieprasījumus uz Omniva
    Http::preventStrayRequests();
}
    // Palīgfunkcija: Omniva atbild ar testa datiem
    private function fakeOmniva(): void
    {
        Http::fake([OmnivaParcelLockerService::OMNIVA_JSON_URL => Http::response(self::omnivaLocations())]);
    }

    // Pilsētu saraksts: tikai Latvijas pakomātu pilsētas, alfabētiskā secībā
    public function test_cities_returns_only_latvian_cities_sorted(): void
    {
        $this->fakeOmniva();
        $response = $this->getJson(route('api.parcel-lockers.cities'));
        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['Ādaži', 'Ogre', 'Piņķi', 'Rīga'],
                'count' => 4,
            ]);
    }
    // Katrs pilsētu pieprasījums ielādē svaigus datus no Omniva (2 pieprasījumi = 2 HTTP izsaukumi)
    public function test_cities_fetches_fresh_data_on_every_request(): void
    {
        $this->fakeOmniva();
        $this->getJson(route('api.parcel-lockers.cities'))->assertOk();
        $this->getJson(route('api.parcel-lockers.cities'))->assertOk();
        Http::assertSentCount(2);
    }

    // Omniva nav pieejama un nav saglabāta saraksta: atbilde 503
    public function test_cities_returns_error_when_omniva_is_unavailable(): void
    {
        Http::fake([OmnivaParcelLockerService::OMNIVA_JSON_URL => Http::response('', 500)]);
        $this->getJson(route('api.parcel-lockers.cities'))
            ->assertStatus(503)
            ->assertJson(['success' => false]);
    }
    // Ja Omniva vēlāk nedarbojas, tiek izmantots pēdējais veiksmīgi saņemtais saraksts no keša
    public function test_cities_uses_last_successful_list_when_omniva_fails(): void
    {
        $this->fakeOmniva();
        $this->getJson(route('api.parcel-lockers.cities'))->assertOk();
        Http::fake([OmnivaParcelLockerService::OMNIVA_JSON_URL => Http::response('', 500)]);
        $this->getJson(route('api.parcel-lockers.cities'))
            ->assertOk()
            ->assertJsonPath('count', 4);
    }
    // Pakomāti tiek atgriezti pēc pilsētas; pasta nodaļas netiek iekļautas
    public function test_lockers_returns_parcel_lockers_of_city(): void
    {
        $this->fakeOmniva();
        $response = $this->getJson(route('api.parcel-lockers.index', ['city' => 'Rīga']));
        $response->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('data.0.name', 'Rīgas Akropoles pakomāts')
            ->assertJsonPath('data.1.name', 'Rīgas Alfa pakomāts')
            ->assertJsonMissing(['name' => 'Rīgas pasta nodaļa']);
    }

    // Bez pilsētas parametra: validācijas kļūda 422
    public function test_lockers_requires_city(): void
    {
        $this->getJson(route('api.parcel-lockers.index'))
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    // Pilsēta ārpus Latvijas: atbilde 404
    public function test_lockers_returns_404_for_city_outside_latvia(): void
    {
        $this->fakeOmniva();
        $this->getJson(route('api.parcel-lockers.index', ['city' => 'Tallinn']))
            ->assertNotFound()
            ->assertJson(['success' => false]);
    }

    // Pārbauda, vai pakomāts pieder izvēlētajai pilsētai: pareiza pilsēta (true), cita pilsēta (false)
    public function test_validate_checks_locker_belongs_to_city(): void
    {
        $this->fakeOmniva();
        $this->postJson(route('api.parcel-lockers.validate'), [
            'city' => 'Ogre',
            'locker_name' => 'Ogres Rimi pakomāts',
        ])->assertOk()->assertJson(['valid' => true]);

        $this->postJson(route('api.parcel-lockers.validate'), [
            'city' => 'Rīga',
            'locker_name' => 'Ogres Rimi pakomāts',
        ])->assertOk()->assertJson(['valid' => false]);
    }
}
