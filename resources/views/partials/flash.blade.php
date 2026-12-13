@if (session('success'))
    <div class="mb-4 flex items-start gap-3 rounded-lg border border-emerald-200 bg-[#DCFCE7] px-4 py-3 text-sm text-[#166534]" role="status">
        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
        <p>{{ session('success') }}</p>
    </div>
@endif

{{-- Galat tingkat aksi (aturan bisnis / guard rule) --}}
@php($galatAksi = collect(['aksi', 'order', 'sizes'])->flatMap(fn ($k) => $errors->get($k))->all())
@if (count($galatAksi))
    <div class="mb-4 flex items-start gap-3 rounded-lg border border-red-200 bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]" role="alert">
        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
        <div>
            @foreach ($galatAksi as $pesan)
                <p>{{ $pesan }}</p>
            @endforeach
        </div>
    </div>
@elseif ($errors->any())
    <div class="mb-4 flex items-start gap-3 rounded-lg border border-red-200 bg-[#FEE2E2] px-4 py-3 text-sm text-[#991B1B]" role="alert">
        <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
        <p>Terdapat isian yang perlu diperbaiki. Periksa pesan pada kolom yang bertanda merah.</p>
    </div>
@endif