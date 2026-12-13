<?php

namespace App\Support;

use App\Models\OrderMaterial;
use App\Models\Payment;
use App\Models\User;

/**
 * Susunan menu sidebar per role. Setiap item: label, route, icon, match (pola routeIs), badge (opsional).
 */
class Menu
{
    public static function untuk(User $user): array
    {
        return match (true) {
            $user->isOwner() => self::owner(),
            $user->isAdmin() => self::admin(),
            default => self::pelanggan(),
        };
    }

    protected static function item(string $label, string $route, string $icon, ?string $match = null, ?int $badge = null): array
    {
        return compact('label', 'route', 'icon') + ['match' => $match ?? $route, 'badge' => $badge];
    }

    protected static function pelanggan(): array
    {
        return [
            ['judul' => 'Beranda', 'items' => [
                self::item('Overview', 'customer.dashboard', 'home'),
            ]],
            ['judul' => 'Pesanan', 'items' => [
                self::item('Pesanan Saya', 'customer.orders.index', 'package', 'customer.orders.index|customer.orders.show|customer.designs.*|customer.appointments.*|customer.samples.*|customer.payments.*'),
                self::item('Buat Pesanan', 'customer.orders.create', 'plus', 'customer.orders.create|customer.orders.edit'),
            ]],
            ['judul' => 'Akun', 'items' => [
                self::item('Profil', 'profile.edit', 'user'),
            ]],
        ];
    }

    protected static function admin(): array
    {
        $verifikasi = Payment::where('status_verifikasi', 'menunggu_cek')->count();
        $belanja = OrderMaterial::where('status_pengadaan', 'perlu_dibeli')
            ->whereHas('order', fn ($q) => $q->sudahDp()->aktif())->count();

        return [
            ['judul' => 'Beranda', 'items' => [
                self::item('Overview', 'admin.dashboard', 'home'),
            ]],
            ['judul' => 'Pesanan', 'items' => [
                self::item('Kelola Pesanan', 'admin.orders.index', 'package', 'admin.orders.*|admin.designs.*|admin.order-materials.*|admin.damage.*'),
                self::item('Appointment & Deal', 'admin.appointments.index', 'calendar', 'admin.appointments.*'),
                self::item('Sample & Produksi', 'admin.production.index', 'scissors', 'admin.production.*|admin.qc.*'),
                self::item('Pembayaran & Pengiriman', 'admin.payments.index', 'wallet', 'admin.payments.*|admin.shipping.*', $verifikasi ?: null),
            ]],
            ['judul' => 'Bahan Baku', 'items' => [
                self::item('Belanja Bahan', 'admin.shopping.index', 'cart', 'admin.shopping.*', $belanja ?: null),
                self::item('Katalog Bahan', 'admin.materials.index', 'layers', 'admin.materials.*'),
                self::item('Standar Ukuran', 'admin.sizes.index', 'ruler', 'admin.sizes.*'),
            ]],
            ['judul' => 'Laporan', 'items' => [
                self::item('Laporan', 'reports.index', 'chart'),
            ]],
            ['judul' => 'Akun', 'items' => [
                self::item('Profil', 'profile.edit', 'user'),
            ]],
        ];
    }

    protected static function owner(): array
    {
        return [
            ['judul' => 'Beranda', 'items' => [
                self::item('Dashboard Eksekutif', 'owner.dashboard', 'home'),
            ]],
            ['judul' => 'Pemantauan', 'items' => [
                self::item('Monitoring Pesanan', 'owner.monitoring.index', 'package', 'owner.monitoring.*'),
                self::item('Laporan Keuangan', 'reports.index', 'chart'),
            ]],
            ['judul' => 'Pengaturan', 'items' => [
                self::item('Akun Staf', 'owner.staff.index', 'users', 'owner.staff.*'),
                self::item('Profil', 'profile.edit', 'user'),
            ]],
        ];
    }
}