<x-app-layout>
    <x-slot name="header">
        <x-page-header title="Order Manual" subtitle="Input pesanan atas nama pelanggan yang datang langsung atau memesan lewat chat." />
    </x-slot>

    @include('partials.order-form', [
        'order' => null,
        'action' => route('admin.orders.store'),
        'batal' => route('admin.orders.index'),
    ])
</x-app-layout>