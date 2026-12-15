<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Trivia extends Model
{
    use HasFactory;

    // Indicamos explícitamente el nombre de la tabla porque 'trivia' es incontable en inglés
    protected $table = 'trivias';

    /**
     * Catálogo canónico de temporadas (hemisferio sur / Argentina).
     */
    public const SEASONS = [
        'summer' => [
            'label' => 'Verano',
            'months' => 'Dic – Feb',
            'tagline' => 'Fotoprotección, hidratación y cuidado frente al calor',
        ],
        'autumn' => [
            'label' => 'Otoño',
            'months' => 'Mar – May',
            'tagline' => 'Caída capilar estacional y prevención de cambio de clima',
        ],
        'winter' => [
            'label' => 'Invierno',
            'months' => 'Jun – Ago',
            'tagline' => 'Defensas, cuidados respiratorios y piel frente al frío',
        ],
        'spring' => [
            'label' => 'Primavera',
            'months' => 'Sep – Nov',
            'tagline' => 'Alergias estacionales y vuelta al sol',
        ],
        'all_year' => [
            'label' => 'Todo el año',
            'months' => 'Permanente',
            'tagline' => 'Hábitos esenciales de salud preventiva y uso responsable',
        ],
    ];

    protected $fillable = [
        'category',
        'season',
        'question',
        'options',
        'correct_option_index',
        'explanation',
        'points_reward',
        'is_active',
    ];

    /**
     * Ocultamos la respuesta correcta al serializar la lista pública de trivias.
     * Solo se revela en la respuesta del endpoint cuando el cliente contesta.
     */
    protected $hidden = [
        'correct_option_index',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'correct_option_index' => 'integer',
            'points_reward' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Determina la temporada vigente según el calendario del hemisferio sur.
     */
    public static function currentSeason(): string
    {
        $month = (int) now('America/Argentina/Buenos_Aires')->month;

        return match (true) {
            in_array($month, [12, 1, 2], true) => 'summer',
            in_array($month, [3, 4, 5], true) => 'autumn',
            in_array($month, [6, 7, 8], true) => 'winter',
            default => 'spring',
        };
    }

    /**
     * Indica si una temporada está habilitada para responder en la fecha actual.
     */
    public static function isSeasonAvailable(?string $season): bool
    {
        $key = array_key_exists((string) $season, self::SEASONS) ? (string) $season : 'all_year';

        return $key === 'all_year' || $key === self::currentSeason();
    }

    /**
     * Indica si esta instancia de trivia puede responderse hoy.
     */
    public function isAvailableNow(): bool
    {
        return self::isSeasonAvailable($this->season);
    }

    /**
     * Devuelve los metadatos legibles de una temporada.
     */
    public static function seasonMeta(?string $season): array
    {
        $key = array_key_exists((string) $season, self::SEASONS) ? (string) $season : 'all_year';

        return array_merge(['key' => $key], self::SEASONS[$key]);
    }

    public function completedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'trivia_user')
            ->withPivot('answered_correctly', 'completed_at');
    }
}