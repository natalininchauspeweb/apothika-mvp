<?php

namespace App\Http\Controllers;

use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PwaManifestController extends Controller
{
    public function manifest(): JsonResponse
    {
        $pharmacy = Pharmacy::first();

        $name = $pharmacy?->name ?: 'APOTHIKA';
        $shortName = mb_strlen($name) > 15 ? mb_substr($name, 0, 15) : $name;
        $themeColor = $pharmacy?->primary_color ?? '#0F4C5C';
        $version = $pharmacy?->updated_at?->timestamp ?? 1;

        $hasDynamicIcon = extension_loaded('gd')
            && $pharmacy?->logo_path
            && Storage::disk('public')->exists($pharmacy->logo_path);

        $icons = $hasDynamicIcon
            ? [
                [
                    'src' => "/pwa-icon/192?v={$version}",
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => "/pwa-icon/512?v={$version}",
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ]
            : [
                [
                    'src' => '/icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => '/icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
            ];

        return response()
            ->json([
                'id' => '/paciente',
                'name' => "{$name} — Club de Beneficios",
                'short_name' => $shortName,
                'description' => "Club de beneficios y salud preventiva de {$name}.",
                'start_url' => '/',
                'scope' => '/',
                'display' => 'standalone',
                'orientation' => 'portrait',
                'background_color' => '#FFFFFF',
                'theme_color' => $themeColor,
                'icons' => $icons,
            ])
            ->header('Content-Type', 'application/manifest+json; charset=utf-8')
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }

    public function icon(int $size): Response
    {
        abort_unless(in_array($size, [192, 512], true), 404);

        $pharmacy = Pharmacy::first();
        if (!extension_loaded('gd') || !$pharmacy?->logo_path || !Storage::disk('public')->exists($pharmacy->logo_path)) {
            abort(404);
        }

        $raw = Storage::disk('public')->get($pharmacy->logo_path);
        $src = @imagecreatefromstring($raw);

        if (!$src && function_exists('imagecreatefromwebp')) {
            $fullPath = Storage::disk('public')->path($pharmacy->logo_path);
            $src = @imagecreatefromwebp($fullPath);
        }

        abort_unless($src !== false, 404);

        // Lienzo cuadrado blanco con margen seguro (14%) para que Android no recorte el logo
        $canvas = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);

        $padding = (int) round($size * 0.14);
        $maxBox = $size - ($padding * 2);
        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $scale = min($maxBox / $srcW, $maxBox / $srcH);
        $dstW = (int) round($srcW * $scale);
        $dstH = (int) round($srcH * $scale);
        $dstX = (int) round(($size - $dstW) / 2);
        $dstY = (int) round(($size - $dstH) / 2);

        imagecopyresampled($canvas, $src, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);

        ob_start();
        imagepng($canvas);
        $png = ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        return response($png, 200)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'public, max-age=86400');
    }
}