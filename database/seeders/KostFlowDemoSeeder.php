<?php

namespace Database\Seeders;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\MaintenanceTicket;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KostFlowDemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Organisasi (Tenant SaaS)
        $org = Organization::firstOrCreate(
            ['slug' => 'harmoni-kost-group'],
            [
                'name' => 'Harmoni Kost Group',
                'phone' => '081234567890',
                'email' => 'owner@kostflow.test',
                'plan' => 'pro',
                'max_rooms' => 30,
                'is_active' => true,
            ]
        );

        // 2. Akun Owner & Staff
        $owner = User::firstOrCreate(
            ['email' => 'owner@kostflow.test'],
            ['name' => 'Raka Pratama', 'password' => $password, 'email_verified_at' => now()]
        );
        $owner->syncRoles(['owner']);

        $staff = User::firstOrCreate(
            ['email' => 'staff@kostflow.test'],
            ['name' => 'Asep Hidayat', 'password' => $password, 'email_verified_at' => now()]
        );
        $staff->syncRoles(['staff']);

        $org->users()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner'],
            $staff->id => ['role' => 'staff'],
        ]);

        // 3. Akun Penyewa
        $tenants = collect([
            ['name' => 'Budi Santoso', 'email' => 'budi@kostflow.test'],
            ['name' => 'Sari Wulandari', 'email' => 'sari@kostflow.test'],
            ['name' => 'Dimas Saputra', 'email' => 'dimas@kostflow.test'],
            ['name' => 'Nadia Maharani', 'email' => 'nadia@kostflow.test'],
        ])->map(function (array $data) use ($password) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => $password, 'email_verified_at' => now()]
            );
            $user->syncRoles(['tenant']);

            return $user;
        });

        // 4. Properti (2 Cabang)
        $dago = Property::firstOrCreate(
            ['slug' => 'harmoni-residence-dago'],
            [
                'organization_id' => $org->id,
                'name' => 'Harmoni Residence Dago',
                'type' => 'campur',
                'city' => 'Bandung',
                'address' => 'Jl. Ir. H. Juanda No. 120, Coblong, Bandung',
                'latitude' => -6.8856000,
                'longitude' => 107.6138000,
                'description' => 'Kost eksklusif dekat kampus dan kafe, lingkungan tenang dengan akses gerbang 24 jam.',
                'rules' => ['Jam malam tamu pukul 22.00', 'Dilarang merokok di dalam kamar', 'Jaga kebersihan area bersama'],
                'is_published' => true,
            ]
        );

        $dipatiukur = Property::firstOrCreate(
            ['slug' => 'harmoni-putri-dipatiukur'],
            [
                'organization_id' => $org->id,
                'name' => 'Harmoni Putri Dipatiukur',
                'type' => 'putri',
                'city' => 'Bandung',
                'address' => 'Jl. Dipati Ukur No. 45, Coblong, Bandung',
                'latitude' => -6.8902000,
                'longitude' => 107.6164000,
                'description' => 'Kost khusus putri nyaman dengan dapur bersama, area jemur luas, dan CCTV 24 jam.',
                'rules' => ['Khusus putri', 'Tamu pria hanya di ruang tamu', 'Wajib menjaga ketenangan setelah pukul 22.00'],
                'is_published' => true,
            ]
        );

        // 5. Kamar (10 Unit dengan Status Beragam)
        $roomsData = [
            ['property' => $dago, 'room_number' => '101', 'floor' => 1, 'size' => '3x4 m', 'monthly_price' => 1750000, 'deposit_amount' => 500000, 'status' => 'occupied', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Kasur Queen', 'Meja Kerja']],
            ['property' => $dago, 'room_number' => '102', 'floor' => 1, 'size' => '3x4 m', 'monthly_price' => 1750000, 'deposit_amount' => 500000, 'status' => 'occupied', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Kasur Queen']],
            ['property' => $dago, 'room_number' => '103', 'floor' => 1, 'size' => '3x3.5 m', 'monthly_price' => 1500000, 'deposit_amount' => 500000, 'status' => 'available', 'facilities' => ['WiFi', 'KM Dalam', 'Kasur Single', 'Lemari']],
            ['property' => $dago, 'room_number' => '201', 'floor' => 2, 'size' => '4x4 m', 'monthly_price' => 2100000, 'deposit_amount' => 750000, 'status' => 'booked', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Water Heater', 'Balkon']],
            ['property' => $dago, 'room_number' => '202', 'floor' => 2, 'size' => '3x4 m', 'monthly_price' => 1800000, 'deposit_amount' => 500000, 'status' => 'maintenance', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Meja Kerja']],
            ['property' => $dago, 'room_number' => '203', 'floor' => 2, 'size' => '3x4 m', 'monthly_price' => 1800000, 'deposit_amount' => 500000, 'status' => 'available', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Lemari']],
            ['property' => $dipatiukur, 'room_number' => 'A1', 'floor' => 1, 'size' => '3x4 m', 'monthly_price' => 1650000, 'deposit_amount' => 500000, 'status' => 'occupied', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Meja Belajar']],
            ['property' => $dipatiukur, 'room_number' => 'A2', 'floor' => 1, 'size' => '3x3 m', 'monthly_price' => 1350000, 'deposit_amount' => 400000, 'status' => 'available', 'facilities' => ['WiFi', 'Kipas Angin', 'KM Dalam', 'Kasur Single']],
            ['property' => $dipatiukur, 'room_number' => 'B1', 'floor' => 2, 'size' => '3.5x4 m', 'monthly_price' => 1900000, 'deposit_amount' => 500000, 'status' => 'available', 'facilities' => ['AC', 'WiFi', 'KM Dalam', 'Water Heater']],
            ['property' => $dipatiukur, 'room_number' => 'B2', 'floor' => 2, 'size' => '3x4 m', 'monthly_price' => 1650000, 'deposit_amount' => 500000, 'status' => 'available', 'facilities' => ['AC', 'WiFi', 'KM Dalam']],
        ];

        $rooms = collect($roomsData)->mapWithKeys(function (array $item) {
            $room = Room::firstOrCreate(
                ['property_id' => $item['property']->id, 'room_number' => $item['room_number']],
                [
                    'floor' => $item['floor'],
                    'size' => $item['size'],
                    'monthly_price' => $item['monthly_price'],
                    'deposit_amount' => $item['deposit_amount'],
                    'status' => $item['status'],
                    'facilities' => $item['facilities'],
                ]
            );

            return [$item['room_number'] => $room];
        });

        // 6. Kontrak Sewa (3 Aktif, 1 Pending Booking)
        $lease1 = Lease::firstOrCreate(
            ['room_id' => $rooms['101']->id, 'tenant_id' => $tenants[0]->id],
            [
                'organization_id' => $org->id,
                'start_date' => now()->subMonths(3)->startOfMonth(),
                'end_date' => now()->addMonths(9)->endOfMonth(),
                'monthly_rent' => 1750000,
                'deposit_amount' => 500000,
                'billing_day' => 1,
                'status' => 'active',
                'signed_at' => now()->subMonths(3),
            ]
        );

        $lease2 = Lease::firstOrCreate(
            ['room_id' => $rooms['102']->id, 'tenant_id' => $tenants[1]->id],
            [
                'organization_id' => $org->id,
                'start_date' => now()->subMonths(2)->startOfMonth(),
                'end_date' => now()->addMonths(10)->endOfMonth(),
                'monthly_rent' => 1750000,
                'deposit_amount' => 500000,
                'billing_day' => 1,
                'status' => 'active',
                'signed_at' => now()->subMonths(2),
            ]
        );

        $lease3 = Lease::firstOrCreate(
            ['room_id' => $rooms['A1']->id, 'tenant_id' => $tenants[2]->id],
            [
                'organization_id' => $org->id,
                'start_date' => now()->subMonth()->startOfMonth(),
                'end_date' => now()->addMonths(11)->endOfMonth(),
                'monthly_rent' => 1650000,
                'deposit_amount' => 500000,
                'billing_day' => 5,
                'status' => 'active',
                'signed_at' => now()->subMonth(),
            ]
        );

        Lease::firstOrCreate(
            ['room_id' => $rooms['201']->id, 'tenant_id' => $tenants[3]->id],
            [
                'organization_id' => $org->id,
                'start_date' => now()->addDays(5),
                'end_date' => now()->addYear(),
                'monthly_rent' => 2100000,
                'deposit_amount' => 750000,
                'billing_day' => 5,
                'status' => 'pending',
                'booking_expires_at' => now()->addMinutes(30),
            ]
        );

        // 7. Invoice & Pembayaran
        $month = now()->month;
        $year = now()->year;

        $inv1 = Invoice::firstOrCreate(
            ['invoice_number' => sprintf('INV-%d%02d-101', $year, $month)],
            [
                'organization_id' => $org->id,
                'lease_id' => $lease1->id,
                'period_month' => $month,
                'period_year' => $year,
                'base_amount' => 1750000,
                'utility_amount' => 125000,
                'late_fee' => 0,
                'discount_amount' => 0,
                'total_amount' => 1875000,
                'due_date' => now()->startOfMonth()->addDays(4),
                'status' => 'paid',
                'paid_at' => now()->startOfMonth()->addDays(2),
            ]
        );

        Payment::firstOrCreate(
            ['external_ref' => 'DEMO-QRIS-'.$inv1->invoice_number],
            [
                'invoice_id' => $inv1->id,
                'method' => 'qris',
                'amount' => 1875000,
                'status' => 'settled',
                'paid_at' => $inv1->paid_at,
            ]
        );

        Invoice::firstOrCreate(
            ['invoice_number' => sprintf('INV-%d%02d-102', $year, $month)],
            [
                'organization_id' => $org->id,
                'lease_id' => $lease2->id,
                'period_month' => $month,
                'period_year' => $year,
                'base_amount' => 1750000,
                'utility_amount' => 95000,
                'late_fee' => 40000,
                'discount_amount' => 0,
                'total_amount' => 1885000,
                'due_date' => now()->subDays(2),
                'status' => 'overdue',
            ]
        );

        Invoice::firstOrCreate(
            ['invoice_number' => sprintf('INV-%d%02d-A1', $year, $month)],
            [
                'organization_id' => $org->id,
                'lease_id' => $lease3->id,
                'period_month' => $month,
                'period_year' => $year,
                'base_amount' => 1650000,
                'utility_amount' => 0,
                'late_fee' => 0,
                'discount_amount' => 50000,
                'total_amount' => 1600000,
                'due_date' => now()->addDays(5),
                'status' => 'unpaid',
            ]
        );

        // 8. Tiket Kerusakan
        MaintenanceTicket::firstOrCreate(
            ['room_id' => $rooms['202']->id, 'title' => 'AC kurang dingin dan menetes'],
            [
                'organization_id' => $org->id,
                'reported_by' => $staff->id,
                'assigned_to' => $staff->id,
                'category' => 'ac',
                'description' => 'AC perlu cuci dan pengecekan saluran pembuangan air sebelum kamar disewakan lagi.',
                'priority' => 'urgent',
                'status' => 'in_progress',
                'repair_cost' => 150000,
            ]
        );

        MaintenanceTicket::firstOrCreate(
            ['room_id' => $rooms['101']->id, 'title' => 'Lampu kamar mandi berkedip'],
            [
                'organization_id' => $org->id,
                'reported_by' => $tenants[0]->id,
                'assigned_to' => $staff->id,
                'category' => 'listrik',
                'description' => 'Lampu mulai berkedip sejak semalam, mohon diganti.',
                'priority' => 'low',
                'status' => 'open',
                'repair_cost' => 0,
            ]
        );
    }
}