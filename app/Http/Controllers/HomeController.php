<?php

namespace App\Http\Controllers;

use App\Models\PropertyPhoto;
use App\Models\Room;
use App\Models\User;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $hasInventory = Room::exists();
        $activeTenants = User::where('role', 'tenant')->where('is_active', true)->count();
        $hasTenantRecords = User::where('role', 'tenant')->exists();
        $typePhotos = Room::whereNotNull('photo_path')->latest('id')->get(['type', 'photo_path'])->groupBy('type');

        return view('home', [
            'address' => config('kost.address'),
            'vacancies' => $hasInventory
                ? Room::where('status', 'vacant')->count()
                : config('kost.initial_vacancies', 8),
            'activeTenants' => $hasTenantRecords ? $activeTenants : config('kost.initial_active_tenants', 25),
            'tenantCountIsEstimate' => ! $hasTenantRecords,
            'roomTypes' => [
                ['name' => 'Tipe 1 — Standard', 'type' => 'Standard', 'size' => '3 × 3 m', 'price' => 700000, 'detail' => 'Kamar berukuran 3 × 3 m dan berada di area luar.', 'available' => $this->availabilityLabel('Standard', $hasInventory)],
                ['name' => 'Tipe 2 — Ekonomis', 'type' => 'Ekonomis', 'size' => '2 × 2 m', 'price' => 575000, 'detail' => 'Kamar berukuran 2 × 2 m dengan konsep ringkas.', 'available' => $this->availabilityLabel('Ekonomis', $hasInventory)],
                ['name' => 'Kamar mandi dalam', 'type' => 'Kamar mandi dalam', 'size' => 'Kamar mandi pribadi', 'price' => 700000, 'detail' => 'Kenyamanan kamar mandi pribadi dan fasilitas kamar lengkap.', 'available' => $this->availabilityLabel('Kamar mandi dalam', $hasInventory)],
            ],
            'typePhotos' => $typePhotos,
            'propertyPhotos' => PropertyPhoto::latest()->limit(6)->get(),
            'whatsappUrl' => $this->whatsappUrl(),
            'roomWhatsappUrls' => [
                'Standard' => $this->whatsappUrl('Tipe 1 - Standard'),
                'Ekonomis' => $this->whatsappUrl('Tipe 2 - Ekonomis'),
                'Kamar mandi dalam' => $this->whatsappUrl('Kamar mandi dalam'),
            ],
            'mapUrl' => $this->mapUrl(),
        ]);
    }

    private function whatsappUrl(?string $roomType = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) config('kost.whatsapp_number'));

        $message = $roomType
            ? 'Halo Pak Prayit, saya tertarik dengan '.$roomType.' di Kos Griya Widya 2. Apakah kamar tersebut masih tersedia?'
            : 'Halo Pak Prayit, saya ingin bertanya tentang Kos Griya Widya 2.';

        return $number ? 'https://wa.me/'.$number.'?text='.urlencode($message) : null;
    }

    private function mapUrl(): ?string
    {
        $latitude = config('kost.map_latitude');
        $longitude = config('kost.map_longitude');

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $latitude = (float) $latitude;
        $longitude = (float) $longitude;
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        $bbox = implode(',', [$longitude - 0.01, $latitude - 0.01, $longitude + 0.01, $latitude + 0.01]);

        return 'https://www.openstreetmap.org/export/embed.html?bbox='.urlencode($bbox).'&layer=mapnik&marker='.urlencode($latitude.','.$longitude);
    }

    private function availabilityLabel(string $type, bool $hasInventory): string
    {
        if (! $hasInventory) {
            return 'Tanya ketersediaan';
        }

        return Room::where('type', $type)->where('status', 'vacant')->count().' kamar tersedia';
    }
}
