<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Ubah Pesanan '.$order->kode_order" subtitle="Hanya dapat diubah sebelum Deal disimpan." />
    </x-slot>

    @include('partials.order-form', [
        'action' => route('admin.orders.update', $order),
        'batal' => route('admin.orders.show', $order),
    ])
</x-app-layout>