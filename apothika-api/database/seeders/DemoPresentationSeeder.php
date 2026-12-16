<?php

namespace Database\Seeders;

use App\Models\FamilyLink;
use App\Models\Pharmacy;
use App\Models\RedeemedCoupon;
use App\Models\Reward;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoPresentationSeeder extends Seeder
{
    public function run(): void
    {
        $pharmacy = Pharmacy::where('slug', 'farmacia-dalton')->first()
            ?? Pharmacy::first();

        if (!$pharmacy) {
            return;
        }

        // Aseguramos que Beatriz Sosa exista
        $beatriz = User::where('dni', '12456789')->first();
        if (!$beatriz) {
            $this->call(DemoKeychainSeeder::class);
            $beatriz = User::where('dni', '12456789')->first();
        }

        // Buscamos la cuenta principal de Camila (o el primer cliente con app de la farmacia)
        $camila = User::where('pharmacy_id', $pharmacy->id)
            ->where('role', 'patient')
            ->whereNotNull('email')
            ->where('name', 'like', '%Camila%')
            ->first()
            ?? User::where('pharmacy_id', $pharmacy->id)
                ->where('role', 'patient')
                ->whereNotNull('email')
                ->orderBy('id')
                ->first();

        // 1. Dejar vinculada a Beatriz Sosa dentro del Grupo Familiar de Camila (idempotente)
        if ($camila && $beatriz && $camila->id !== $beatriz->id) {
            $existingLink = FamilyLink::where('caretaker_id', $camila->id)
                ->where('dependent_id', $beatriz->id)
                ->first();

            if (!$existingLink) {
                $link = new FamilyLink(['relationship' => 'Madre']);
                $link->caretaker_id = $camila->id;
                $link->dependent_id = $beatriz->id;
                $link->consent_confirmed_at = now()->subDays(5);
                $link->save();
            }
        }

        // 2. Evitar duplicación si el bloque comercial de presentación ya fue cargado
        if (RedeemedCoupon::where('redeem_code', 'CUP-DEM001')->exists()) {
            return;
        }

        // 3. Clientes adicionales realistas (1 con app + 1 con llavero físico QR)
        $lucas = User::firstOrNew(['dni' => '36912458']);
        if (!$lucas->exists) {
            $lucas->pharmacy_id = $pharmacy->id;
            $lucas->name = 'Lucas Fernández';
            $lucas->email = 'lucas.fernandez@demo.apothika.app';
            $lucas->phone = '221 555-0148';
            $lucas->password = Hash::make('Apothika2026!');
            $lucas->role = 'patient';
            $lucas->qr_code = 'APO-DAL-36912458';
            $lucas->has_physical_keychain = false;
            $lucas->points_balance = 0;
            $lucas->save();
        }

        $roberto = User::firstOrNew(['dni' => '10845321']);
        if (!$roberto->exists) {
            $roberto->pharmacy_id = $pharmacy->id;
            $roberto->name = 'Roberto Gómez';
            $roberto->email = null;
            $roberto->phone = '221 555-0174';
            $roberto->password = null;
            $roberto->role = 'patient';
            $roberto->qr_code = 'APO-DAL-10845321';
            $roberto->has_physical_keychain = true;
            $roberto->keychain_issued_at = now()->subDays(18);
            $roberto->points_balance = 0;
            $roberto->save();
        }

        $primaryClient = $camila ?? $lucas;

        // 4. Compras OTC distribuidas en 7d, 30d y >30d para lucir el filtro de períodos y rankings
        $demoSales = [
            // --- Últimos 7 días ---
            [
                'client' => $beatriz,
                'category' => 'dermocosmetica',
                'amount_ars' => 24000,
                'points' => 240,
                'description' => 'Compra OTC — Dermocosmética ($24.000 ARS) · Crema hidratante facial',
                'days_ago' => 1,
            ],
            [
                'client' => $primaryClient,
                'category' => 'proteccion_solar',
                'amount_ars' => 28500,
                'points' => 285,
                'description' => 'Compra OTC — Protección solar ($28.500 ARS) · Protector FPS 50+',
                'days_ago' => 2,
            ],
            [
                'client' => $lucas,
                'category' => 'suplementos',
                'amount_ars' => 19500,
                'points' => 195,
                'description' => 'Compra OTC — Suplementos y vitaminas ($19.500 ARS) · Magnesio y vitamina D',
                'days_ago' => 4,
            ],
            [
                'client' => $roberto,
                'category' => 'dermocosmetica',
                'amount_ars' => 21000,
                'points' => 210,
                'description' => 'Compra OTC — Dermocosmética ($21.000 ARS) · Emulsión reparadora',
                'days_ago' => 6,
            ],
            // --- Entre 8 y 30 días ---
            [
                'client' => $beatriz,
                'category' => 'proteccion_solar',
                'amount_ars' => 16000,
                'points' => 160,
                'description' => 'Compra OTC — Protección solar ($16.000 ARS) · Post solar refrescante',
                'days_ago' => 11,
            ],
            [
                'client' => $primaryClient,
                'category' => 'dermocosmetica',
                'amount_ars' => 32000,
                'points' => 320,
                'description' => 'Compra OTC — Dermocosmética ($32.000 ARS) · Sérum antioxidante',
                'days_ago' => 15,
            ],
            [
                'client' => $lucas,
                'category' => 'perfumeria',
                'amount_ars' => 26000,
                'points' => 260,
                'description' => 'Compra OTC — Perfumería ($26.000 ARS) · Fragancia línea bienestar',
                'days_ago' => 21,
            ],
            // --- Más de 30 días (se nota al cambiar entre 30d y Todo) ---
            [
                'client' => $roberto,
                'category' => 'cuidado_personal',
                'amount_ars' => 14500,
                'points' => 145,
                'description' => 'Compra OTC — Cuidado personal ($14.500 ARS) · Higiene bucal y capilar',
                'days_ago' => 36,
            ],
            [
                'client' => $primaryClient,
                'category' => 'infantil',
                'amount_ars' => 18000,
                'points' => 180,
                'description' => 'Compra OTC — Infantil y bebé ($18.000 ARS) · Línea pediátrica piel sensible',
                'days_ago' => 44,
            ],
        ];

        $touchedUsers = collect();

        foreach ($demoSales as $sale) {
            if (!$sale['client']) {
                continue;
            }

            $timestamp = now()->subDays($sale['days_ago'])->setTime(11, 30);

            $tx = new Transaction([
                'patient_id' => $sale['client']->id,
                'pharmacy_id' => $pharmacy->id,
                'type' => 'purchase',
                'points' => $sale['points'],
                'description' => $sale['description'],
            ]);
            $tx->otc_category = $sale['category'];
            $tx->amount_ars = $sale['amount_ars'];
            $tx->created_at = $timestamp;
            $tx->updated_at = $timestamp;
            $tx->save();

            $touchedUsers->push($sale['client']);
        }

        // 5. Canjes realistas sobre los beneficios existentes de Farmacia Dalton
        $rewards = Reward::where('pharmacy_id', $pharmacy->id)
            ->orderBy('points_cost')
            ->get()
            ->values();

        if ($rewards->isNotEmpty()) {
            $r1 = $rewards->get(0);
            $r2 = $rewards->get(1) ?? $r1;
            $r3 = $rewards->get(2) ?? $r1;

            $demoCoupons = [
                ['code' => 'CUP-DEM001', 'client' => $primaryClient, 'reward' => $r1, 'status' => 'used', 'days_ago' => 2, 'in_counter' => false],
                ['code' => 'CUP-DEM002', 'client' => $lucas, 'reward' => $r1, 'status' => 'used', 'days_ago' => 5, 'in_counter' => false],
                ['code' => 'CUP-DEM003', 'client' => $roberto, 'reward' => $r2, 'status' => 'used', 'days_ago' => 9, 'in_counter' => true],
                ['code' => 'CUP-DEM004', 'client' => $primaryClient, 'reward' => $r2, 'status' => 'available', 'days_ago' => 3, 'in_counter' => false],
                ['code' => 'CUP-DEM005', 'client' => $lucas, 'reward' => $r3, 'status' => 'available', 'days_ago' => 14, 'in_counter' => false],
            ];

            foreach ($demoCoupons as $item) {
                if (!$item['client'] || !$item['reward']) {
                    continue;
                }

                $timestamp = now()->subDays($item['days_ago'])->setTime(16, 15);

                $coupon = new RedeemedCoupon([
                    'patient_id' => $item['client']->id,
                    'pharmacy_id' => $pharmacy->id,
                    'reward_id' => $item['reward']->id,
                    'redeem_code' => $item['code'],
                ]);
                $coupon->status = $item['status'];
                $coupon->used_at = $item['status'] === 'used' ? $timestamp->copy()->addMinutes(20) : null;
                $coupon->created_at = $timestamp;
                $coupon->updated_at = $timestamp;
                $coupon->save();

                $prefix = $item['in_counter'] ? 'Canje presencial en mostrador' : 'Canje de beneficio';
                $tx = new Transaction([
                    'patient_id' => $item['client']->id,
                    'pharmacy_id' => $pharmacy->id,
                    'type' => 'redemption',
                    'points' => -$item['reward']->points_cost,
                    'description' => "{$prefix}: {$item['reward']->title}",
                    'reference_id' => $coupon->id,
                ]);
                $tx->created_at = $timestamp;
                $tx->updated_at = $timestamp;
                $tx->save();

                $touchedUsers->push($item['client']);
            }
        }

        // 6. Sincronizar saldo real (users.points_balance) con la suma auditable de transactions
        foreach ($touchedUsers->unique('id') as $client) {
            $sum = (int) Transaction::where('patient_id', $client->id)->sum('points');
            $client->points_balance = max(0, $sum);
            $client->save();
        }
    }
}