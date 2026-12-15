<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Trivia;
use App\Services\PointsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TriviaController extends Controller
{
    public function __construct(
        private PointsService $pointsService
    ) {}

    /**
     * [B2C] Lista las trivias activas con clasificación estacional e indica cuáles completó el cliente.
     * La respuesta correcta permanece oculta ($hidden en el modelo) hasta que responda.
     */
    public function index(Request $request): JsonResponse
    {
        $client = $request->user();
        $currentSeason = Trivia::currentSeason();
        $requestedSeason = $request->query('season');

        $completedMap = $client->completedTrivias()
            ->get()
            ->keyBy('id');

        $query = Trivia::where('is_active', true);

        if (is_string($requestedSeason) && array_key_exists($requestedSeason, Trivia::SEASONS)) {
            $query->where('season', $requestedSeason);
        }

        // Priorizamos la temporada vigente primero, manteniendo orden estable por id
        $trivias = $query
            ->orderByRaw('CASE WHEN season = ? THEN 0 ELSE 1 END', [$currentSeason])
            ->orderBy('id')
            ->get()
            ->map(function (Trivia $trivia) use ($completedMap, $currentSeason) {
                $record = $completedMap->get($trivia->id);
                $seasonMeta = Trivia::seasonMeta($trivia->season);

                return [
                    'id' => $trivia->id,
                    'category' => $trivia->category,
                    'season' => $seasonMeta['key'],
                    'season_label' => $seasonMeta['label'],
                    'season_months' => $seasonMeta['months'],
                    'is_current_season' => $seasonMeta['key'] === $currentSeason,
                    'question' => $trivia->question,
                    'options' => $trivia->options,
                    'points_reward' => $trivia->points_reward,
                    'completed' => $record !== null,
                    'answered_correctly' => $record ? (bool) $record->pivot->answered_correctly : null,
                    'explanation' => $record ? $trivia->explanation : null,
                ];
            });

        $seasons = collect(Trivia::SEASONS)
            ->map(fn (array $meta, string $key) => [
                'key' => $key,
                'label' => $meta['label'],
                'months' => $meta['months'],
                'tagline' => $meta['tagline'],
                'is_current' => $key === $currentSeason,
            ])
            ->values();

        return response()->json([
            'current_season' => $currentSeason,
            'seasons' => $seasons,
            'trivias' => $trivias,
            'completed_count' => $trivias->where('completed', true)->count(),
            'total_count' => $trivias->count(),
        ], 200);
    }

    /**
     * [B2C] Valida la respuesta en el servidor, evita duplicados y acredita puntos al acertar.
     */
    public function answer(Request $request, Trivia $trivia): JsonResponse
    {
        $client = $request->user()->load('pharmacy');

        if (!$trivia->is_active) {
            return response()->json(['message' => 'Esta trivia no está disponible.'], 404);
        }

        $maxIndex = count($trivia->options) - 1;
        $validated = $request->validate([
            'selected_option_index' => ['required', 'integer', 'min:0', "max:{$maxIndex}"],
        ], [
            'selected_option_index.required' => 'Seleccioná una opción antes de responder.',
        ]);

        // Verificamos en la tabla pivot si el cliente ya respondió esta trivia
        $alreadyCompleted = $client->completedTrivias()
            ->where('trivia_id', $trivia->id)
            ->exists();

        if ($alreadyCompleted) {
            return response()->json([
                'message' => 'Ya completaste esta trivia anteriormente.',
            ], 422);
        }

        $isCorrect = (int) $validated['selected_option_index'] === $trivia->correct_option_index;
        $pointsAwarded = 0;

        $newBalance = DB::transaction(function () use ($client, $trivia, $isCorrect, &$pointsAwarded) {
            // Registramos la participación en la tabla pivot trivia_user
            $client->completedTrivias()->attach($trivia->id, [
                'answered_correctly' => $isCorrect,
                'completed_at' => now(),
            ]);

            if ($isCorrect) {
                $pointsAwarded = $trivia->points_reward;
                $movement = $this->pointsService->creditTriviaReward(
                    pharmacy: $client->pharmacy,
                    patient: $client,
                    points: $pointsAwarded,
                    triviaId: $trivia->id,
                    category: $trivia->category
                );

                return $movement['patient']->points_balance;
            }

            return $client->points_balance;
        });

        return response()->json([
            'correct' => $isCorrect,
            'correct_option_index' => $trivia->correct_option_index,
            'explanation' => $trivia->explanation,
            'points_awarded' => $pointsAwarded,
            'points_balance' => $newBalance,
            'message' => $isCorrect
                ? "¡Excelente! Sumaste +{$pointsAwarded} puntos."
                : 'No pasa nada, ¡lo importante es aprender! Revisá el dato educativo.',
        ], 200);
    }
}