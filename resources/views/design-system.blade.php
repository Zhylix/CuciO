@extends('layouts.app')

@section('title', 'Design System')

@section('content')
<div class="space-y-8">
    <x-page-header
        title="CuciO Design System"
        subtitle="Referensi komponen UI, token warna, tipografi, dan pola tata letak standar.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" x-data @click="$dispatch('toast', { variant: 'success', message: 'Toast notification berhasil dipicu!' })">
                Test Toast
            </x-button>
            <x-button variant="primary" size="sm" x-data @click="$dispatch('open-modal', 'demo-modal')">
                Buka Modal
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- Colors -->
    <x-card title="Palet Warna Brand & Semantik">
        <div class="grid grid-cols-2 sm:grid-cols-6 gap-3 text-xs">
            @foreach([
                ['name' => 'brand-50', 'class' => 'bg-brand-50 border border-slate-200'],
                ['name' => 'brand-200', 'class' => 'bg-brand-200'],
                ['name' => 'brand-500', 'class' => 'bg-brand-500 text-white'],
                ['name' => 'brand-600', 'class' => 'bg-brand-600 text-white'],
                ['name' => 'brand-700', 'class' => 'bg-brand-700 text-white'],
                ['name' => 'slate-900', 'class' => 'bg-slate-900 text-white'],
            ] as $swatch)
                <div class="rounded-lg p-3 font-mono font-medium {{ $swatch['class'] }}">
                    {{ $swatch['name'] }}
                </div>
            @endforeach
        </div>
    </x-card>

    <!-- Stat Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-stat-card label="Pendapatan Hari Ini" value="Rp 2.450.000" icon="banknotes" accent="brand" hint="+12% dibanding kemarin" />
        <x-stat-card label="Kendaraan Dicuci" value="38 Unit" icon="truck" accent="indigo" hint="24 Mobil · 14 Motor" />
        <x-stat-card label="Profit Bersih" value="Rp 1.820.000" icon="sparkles" accent="emerald" hint="Margin 74,2%" />
    </div>

    <!-- Buttons & Badges -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-card title="Buttons">
            <div class="flex flex-wrap items-center gap-2.5">
                <x-button variant="primary">Primary</x-button>
                <x-button variant="secondary">Secondary</x-button>
                <x-button variant="dark">Dark</x-button>
                <x-button variant="warning">Warning</x-button>
                <x-button variant="danger">Danger</x-button>
                <x-button variant="ghost">Ghost</x-button>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 mt-4 pt-4 border-t border-slate-100">
                <x-button size="xs">Extra Small</x-button>
                <x-button size="sm">Small</x-button>
                <x-button size="md">Medium</x-button>
                <x-button size="lg">Large</x-button>
            </div>
        </x-card>

        <x-card title="Badges & Alerts">
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <x-badge variant="neutral" dot>Neutral</x-badge>
                <x-badge variant="brand" dot>Brand</x-badge>
                <x-badge variant="info" dot>Info</x-badge>
                <x-badge variant="success" dot>Lunas</x-badge>
                <x-badge variant="warning" dot>Menunggu</x-badge>
                <x-badge variant="danger" dot>Stok Kritis</x-badge>
            </div>
            <div class="space-y-2.5">
                <x-alert variant="info" title="Informasi">Pembaruan sistem tersedia.</x-alert>
                <x-alert variant="warning" title="Perhatian">Ada 3 permintaan harga menunggu persetujuan.</x-alert>
            </div>
        </x-card>
    </div>

    <!-- Table -->
    <x-table>
        <x-slot:header>
            <div class="text-sm font-semibold text-slate-900">Contoh Komponen Tabel</div>
            <x-badge variant="brand">3 Baris</x-badge>
        </x-slot:header>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Layanan</th>
                <th class="text-right">Harga</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="font-mono text-xs text-slate-500">INV-2026-001</td>
                <td class="font-medium text-slate-900">Cuci Salju + Wax</td>
                <td class="text-right font-semibold tabular-nums">Rp 65.000</td>
                <td><x-badge variant="success" size="sm" dot>Selesai</x-badge></td>
            </tr>
            <tr>
                <td class="font-mono text-xs text-slate-500">INV-2026-002</td>
                <td class="font-medium text-slate-900">Cuci Reguler Motor</td>
                <td class="text-right font-semibold tabular-nums">Rp 20.000</td>
                <td><x-badge variant="warning" size="sm" dot>Proses</x-badge></td>
            </tr>
        </tbody>
    </x-table>

    <!-- Demo Modal -->
    <x-modal name="demo-modal" title="Contoh Modal Dialog" maxWidth="md">
        <p class="text-sm text-slate-600">
            Komponen modal ini mendukung tombol Escape, klik backdrop, dan transisi halus dengan Alpine.js.
        </p>
        <x-slot:footer>
            <x-button variant="secondary" size="sm" x-data @click="$dispatch('close-modal', 'demo-modal')">Tutup</x-button>
            <x-button variant="primary" size="sm" x-data @click="$dispatch('close-modal', 'demo-modal'); $dispatch('toast', { variant: 'success', message: 'Aksi dikonfirmasi!' })">Konfirmasi</x-button>
        </x-slot:footer>
    </x-modal>
</div>
@endsection
