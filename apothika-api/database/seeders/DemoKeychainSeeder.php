<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoKeychainSeeder extends Seeder
{
    public function run(): void
    {
        $pharmacy = Pharmacy::where('slug', 'farmacia-dalton')->first()
            ?? Pharmacy::first();

        if (!$pharmacy) {
            return;
        }

        $pharmacyAdmin = User::where('pharmacy_id', $pharmacy->id)
            ->where('role', 'pharmacy')
            ->first();

        $client = User::firstOrNew(['dni' => '12456789']);

        $client->pharmacy_id = $pharmacy->id;
        $client->name = 'Beatriz Sosa';
        $client->phone = '221 555-0192';
        $client->email = null;
        $client->password = null;
        $client->role = 'patient';
        $client->qr_code = 'APO-DAL-12456789';
        $client->has_physical_keychain = true;
        $client->keychain_issued_at = $client->keychain_issued_at ?? now();
        $client->profile_updated_by = $pharmacyAdmin?->id;
        $client->profile_updated_at = $client->profile_updated_at ?? now();
        $client->profile_update_reason = 'Alta presencial en mostrador con emisión de llavero físico QR';

        if (!$client->exists) {
            $client->points_balance = 0;
        }

        $client->save();
    }
}