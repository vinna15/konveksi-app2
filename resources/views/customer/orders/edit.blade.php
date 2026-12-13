<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="'Ubah Pesanan '.$order->kode_order" subtitle="Perubahan hanya dapat dilakukan sebelum Deal disimpan." />
    </x-slot>

    @include('partials.order-form', [
        'action' => route('customer.orders.update', $order),
        'batal' => route('customer.orders.show', $order),
    ])
</x-app-layout>