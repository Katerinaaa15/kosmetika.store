<?php
namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
// Pakalpojumu sniedzējs, kas nodrošina Omniva pakomātu sarakstu un validāciju
class OmnivaParcelLockerService
{   /**
     * Omniva publiskais JSON ar visiem pakomātiem (LV, LT, EE)
     */
    public const OMNIVA_JSON_URL = 'https://www.omniva.lv/locations.json';
    /**
     * Kešā glabājas tikai jau atfiltrēti Latvijas pakomāti
     */
    protected const CACHE_KEY = 'omniva_lv_parcel_lockers';
    /**
     * Cik minūtes kešs der pakomātu sarakstam un validācijai
     */
    protected const CACHE_MINUTES = 30;
    /**
     * Omniva JSON: TYPE "0" = pakomāts, "1" = pasta nodaļa
     */
    protected const TYPE_PARCEL_LOCKER = '0';
    /**
     * Visu Latvijas pakomātu saraksts
     *
     * @param bool $fresh true — vienmēr pieprasīt svaigus datus no Omniva
     */
    public function getAllLatvianLockers(bool $fresh = false): array
    {
// Ja kešā jau ir dati un nav nepieciešami svaigi, atgriež kešā saglabātos datus
        if (! $fresh && Cache::has(self::CACHE_KEY)) {
            return Cache::get(self::CACHE_KEY);
        }
// Ja kešā nav dati vai nepieciešami svaigi, pieprasa Omniva JSON un saglabā kešā
        try {
            $lockers = $this->fetchLatvianLockers();
            Cache::put(self::CACHE_KEY, $lockers, now()->addMinutes(self::CACHE_MINUTES));
            return $lockers;
        } catch (\Throwable $e) {
            Log::error('Omniva JSON fetch error: ' . $e->getMessage());
// Ja Omniva nav pieejama, izmantojam pēdējo veiksmīgi saņemto sarakstu
            if (Cache::has(self::CACHE_KEY)) {
                return Cache::get(self::CACHE_KEY);
            }
// Ja kešā nav datu, atgriež kļūdu, jo nevar validēt pakomātus
            throw new RuntimeException('Omniva pakomātu saraksts nav pieejams.', 0, $e);
        }
    }
    /**
     * Unikālo Latvijas pilsētu saraksts, kurās ir Omniva pakomāts
     * Katru reizi (checkout lapas ielādē) pieprasa svaigus datus no Omniva
     */
    public function getCities(): array
    {
        $cities = array_unique(array_column($this->getAllLatvianLockers(fresh: true), 'city'));

        return $this->sortLatvian(array_values($cities)); // Kārto pilsētu sarakstu pēc latviešu alfabēta
    }
    /**
     * Konkrētas pilsētas pakomāti
     */
    public function getLockersByCity(string $city): array
    {
        $lockers = array_values(array_filter(
            $this->getAllLatvianLockers(),
            fn (array $locker) => $locker['city'] === $city // Filtrē tikai tos pakomātus, kas atrodas izvēlētajā pilsētā
        ));
// Kārto pakomātus pēc Latviešu alfabēta
        $names = $this->sortLatvian(array_column($lockers, 'name'));
        $byName = array_column($lockers, null, 'name'); // Pārvērš masīvu par asociatīvu masīvu ar pakomāta nosaukumu kā atslēgu
// Atgriež tikai nepieciešamos laukus: nosaukums un adrese
        return array_map(fn (string $name) => [
            'name' => $name,
            'address' => $byName[$name]['address'],
        ], $names);
    }
    /**
     * Pārbaudā vai pakomāts ar šādu nosaukumu eksistē norādītajā pilsētā
     */
    public function isValidLocker(string $city, string $lockerName): bool
    {
        return in_array($lockerName, array_column($this->getLockersByCity($city), 'name'), true);
    }
// Notīra kešu, lai nākamajā pieprasījumā tiktu pieprasīti svaigi dati no Omniva
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
    /**
     * Lejupielādē Omniva JSON un atstāj tikai Latvijas pakomātus
     */
    protected function fetchLatvianLockers(): array
    {
        $response = Http::timeout(15)->acceptJson()->get(self::OMNIVA_JSON_URL);
// Ja Omniva atgriež kļūdu, izmet izņēmumu ar statusa kodu
        if (! $response->successful()) {
            throw new RuntimeException('Omniva API atgrieza kļūdu ' . $response->status());
        }
// Pārbauda, vai Omniva atgriež derīgu JSON
        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('Omniva API atgrieža nederīgu JSON');
        }
        $lockers = [];
// Filtrē tikai tos pakomātus, kas atrodas Latvijā un ir pakomāti (TYPE = 0)
        foreach ($data as $location) {
            if (! is_array($location)
                || ($location['A0_NAME'] ?? null) !== 'LV'
                || (string) ($location['TYPE'] ?? '') !== self::TYPE_PARCEL_LOCKER) {
                continue;
            }
// Iegūst pakomāta nosaukumu un pilsētu, ja tie ir pieejami
            $name = trim($location['NAME'] ?? '');
            $city = $this->resolveCity($location);
            if ($name === '' || $city === '') {
                continue;
            }
// Saglabā tikai nepieciešamos laukus: nosaukums, pilsēta un adrese
            $lockers[] = [
                'name' => $name,
                'city' => $city,
                'address' => $this->formatAddress($location),
            ];
        }
// Ja Omniva JSON nesatur nevienu Latvijas pakomātu, izmet izņēmumu
        if (empty($lockers)) {
            throw new RuntimeException('Omniva JSON nesatur nevienu Latvijas pakomātu');
        }
        return $lockers;
    }
    /**
     * Omniva adreses līmeņi Latvijā:
     *   A1_NAME — novads vai republikas pilsēta (piem. "Rīga", "Ogres novads")
     *   A2_NAME — pilsēta vai pagasts (piem. "Ogre", "Babītes pagasts")
     *   A3_NAME — ciems (piem. "Piņķi"), lielajām pilsētām tukšs
     */
    protected function resolveCity(array $location): string
    {
        foreach (['A3_NAME', 'A2_NAME', 'A1_NAME'] as $key) {//
            $value = trim($location[$key] ?? '');
            if ($value !== '') {
                return $value;
            }
        }
        return '';
    }
    /**
     * Iela + mājas numurs + pilsēta, piemēram: "Brīvības iela 100, Rīga"
     * Ja iela nav pieejama, atgriež tikai pilsētu
     * Ja pilsēta nav pieejama, atgriež tikai ielu
     * Ja neviens no laukiem nav pieejams, atgriež tukšu
     */
    protected function formatAddress(array $location): string
    {
        $street = trim(($location['A5_NAME'] ?? '') . ' ' . ($location['A7_NAME'] ?? ''));
        return trim(implode(', ', array_filter([$street, $this->resolveCity($location)])));
    }
    /**
     * Kārto pēc latviešu alfabēta
     */
    protected function sortLatvian(array $values): array
    {
        $map = [
            'ā' => 'a~', 'č' => 'c~', 'ē' => 'e~', 'ģ' => 'g~', 'ī' => 'i~',
            'ķ' => 'k~', 'ļ' => 'l~', 'ņ' => 'n~', 'š' => 's~', 'ū' => 'u~', 'ž' => 'z~',
        ];
// Pārvērš visus burtus uz mazajiem burtiem un aizvieto latviešu garos burtus ar 'burts' ~, lai tos kārtotu pēc latviešu alfabēta
        usort($values, fn (string $a, string $b) => strcmp(
            strtr(mb_strtolower($a), $map),
            strtr(mb_strtolower($b), $map)
        ));
        return $values;
    }
}
