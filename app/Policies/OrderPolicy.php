<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** Admin & Owner melihat semua pesanan; pelanggan hanya miliknya sendiri. */
    public function view(User $user, Order $order): bool
    {
        return $user->isAdmin() || $user->isOwner() || $order->customer_id === $user->id;
    }

    /** Ubah rincian pesanan: hanya sebelum Deal. Pelanggan hanya pesanan miliknya; Admin boleh semua. */
    public function update(User $user, Order $order): bool
    {
        if (! $order->bisaDiubah()) {
            return false;
        }

        return $user->isAdmin() || ($user->isPelanggan() && $order->customer_id === $user->id);
    }

    /** Aksi pelanggan pada pesanan miliknya (ACC desain, bayar, review sample, konfirmasi penerimaan). */
    public function act(User $user, Order $order): bool
    {
        return $user->isPelanggan() && $order->customer_id === $user->id;
    }
}