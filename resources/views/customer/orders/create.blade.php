<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Buat Pesanan Baru" subtitle="Isi spesifikasi bahan, warna, ukuran, dan unggah desain. Rincian masih dapat diubah sampai Deal." />
    </x-slot>

    @include('partials.order-form', [
        'order' => null,
        'action' => route('customer.orders.store'),
        'batal' => route('customer.orders.index'),
    ])
</x-app-layout>