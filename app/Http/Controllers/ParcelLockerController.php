<?php
namespace App\Http\Controllers;

use App\Services\OmnivaParcelLockerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
// Kontrolieris, kas apstrādā Omniva pakomātu pieprasījumus
class ParcelLockerController extends Controller
{
    public function __construct(protected OmnivaParcelLockerService $service)
    {
    }
    /**
     * GET /api/parcel-lockers/cities
     * Visas Latvijas pilsētas, kurās ir Omniva pakomāts
     */
    public function cities(): JsonResponse
    {
// Mēģina saņemt pilsētu sarakstu no Omniva pakomātu servisa
        try {
            $cities = $this->service->getCities();
        } catch (\Throwable $e) {
            Log::error('Error fetching parcel locker cities: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Neizdevās ielādēt pilsētas. Lūdzu mēģiniet vēlreiz.',
            ], 503);
        }
// Ja dati ir saņemti, atgriež tos JSON formātā ar veiksmīgu statusu un pilsētu skaitu
        return response()->json([
            'success' => true,
            'data' => $cities,
            'count' => count($cities),
        ]);
    }
    /**
     * GET /api/parcel-lockers?city=Rīga
     * Izvēlētās pilsētas pakomāti
     */
    public function lockers(Request $request): JsonResponse
    {
// Saņem pilsētas nosaukumu no pieprasījuma parametriem, ja tas nav norādīts, atgriež kļūdu
        $city = trim((string) $request->query('city', ''));
        if ($city === '') {
            return response()->json([
                'success' => false,
                'message' => 'Pilsēta nav norādīta.',
            ], 422);
        }
        try {
            $lockers = $this->service->getLockersByCity($city);
        } catch (\Throwable $e) {
            Log::error('Error fetching parcel lockers: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Neizdevās ielādēt pakomātu sarakstu.',
            ], 503);
        }
// Ja pilsētā nav pakomātu, atgriež kļūdu ar paziņojumu
        if (empty($lockers)) {
            return response()->json([
                'success' => false,
                'message' => 'Šajā pilsētā nav paku automātu.',
                'city' => $city,
            ], 404);
        }
// Ja dati ir saņemti, atgriež tos JSON formātā ar veiksmīgu statusu, pilsētas nosaukumu un pakomātu skaitu
        return response()->json([
            'success' => true,
            'city' => $city,
            'data' => $lockers,
            'count' => count($lockers),
        ]);
    }
}
