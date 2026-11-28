<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\Reward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Publica los assets optimizados (.webp) versionados en database/seeders/assets/
 * hacia el disco público de Laravel y los vincula con la farmacia piloto y sus beneficios.
 */
class AssetSeeder extends Seeder
{
    public function run(): void
    {
        // Limpieza previa para evitar archivos huérfanos entre reinicios de base de datos
        Storage::disk('public')->deleteDirectory('logos');
        Storage::disk('public')->deleteDirectory('rewards');

        // 1. Logo White-Label de Farmacia Dalton
        $pharmacy = Pharmacy::where('slug', 'farmacia-dalton')->first() ?? Pharmacy::first();

        if ($pharmacy) {
            $logoPath = $this->publishSeedAsset(
                'logos/farmacia-dalton.webp',
                'logos/farmacia-dalton.webp'
            );

            if ($logoPath) {
                $pharmacy->update(['logo_path' => $logoPath]);
            }
        }

        // 2. Imágenes del catálogo de beneficios
        $rewardAssets = [
            'Control de presión arterial sin cargo' => 'rewards/gabinete-presion-arterial.webp',
            '15 % de descuento en dermocosmética seleccionada' => 'rewards/dermo-cuidado-facial.webp',
            '20 % de descuento en protectores solares FPS 50+' => 'rewards/solar-proteccion-uv.webp',
            '25 % de descuento en suplementos y vitaminas' => 'rewards/bienestar-suplementos-otc.webp',
            'Cupón de $5.000 ARS en perfumería y cuidado personal' => 'rewards/perfumeria-higiene.webp',
        ];

        foreach ($rewardAssets as $title => $relativePath) {
            $publishedPath = $this->publishSeedAsset($relativePath, $relativePath);

            if (!$publishedPath) {
                continue;
            }

            Reward::where('title', $title)->update([
                'image_path' => $publishedPath,
            ]);
        }
    }

    /**
     * Copia un archivo desde database/seeders/assets/ hacia storage/app/public/.
     */
    private function publishSeedAsset(string $sourceRelativePath, string $targetRelativePath): ?string
    {
        $fullSourcePath = database_path("seeders/assets/{$sourceRelativePath}");

        if (!File::exists($fullSourcePath)) {
            return null;
        }

        Storage::disk('public')->put($targetRelativePath, File::get($fullSourcePath));

        return $targetRelativePath;
    }
}