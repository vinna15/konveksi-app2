{{--
  Formulir pesanan satu pintu (PO Penuh & Makloon), dipakai Pelanggan dan Admin.
  Variabel: $order (null saat buat baru), $action, $materials, $kategoriList, $dimensiConfig, $modelPerKategori, $warnaList, $varianList, $customers (opsional, Admin), $batal (URL tombol batal)
--}}
@php
    $edit = $order !== null;
    $kelolaOlehAdmin = isset($customers);

    $bahanPilihan = old('bahan_pilihan', $edit ? ($order->preferensi_material_id ?? 'custom') : '');
    $bahanCustom = old('bahan_custom', $edit && ! $order->preferensi_material_id ? $order->preferensi_nama_bahan : '');
    $merek = old('preferensi_merek_bahan', $edit && $order->preferensi_merek_bahan !== 'Rekomendasi Konveksi' ? $order->preferensi_merek_bahan : '');

    $petakanWarna = fn (?string $w) => $w === null || $w === '' ? '' : (in_array($w, $warnaList, true) ? $w : '__manual');
    $wUtama = old('warna_utama', $edit ? $petakanWarna($order->warna_utama) : '');
    $wUtamaManual = old('warna_utama_manual', $edit && $wUtama === '__manual' ? $order->warna_utama : '');
    $wKomb = old('warna_kombinasi', $edit ? $petakanWarna($order->warna_kombinasi) : '');
    $wKombManual = old('warna_kombinasi_manual', $edit && $wKomb === '__manual' ? $order->warna_kombinasi : '');

    $barisUkuran = old('sizes', $edit
        ? $order->sizes->map(fn ($s) => [
            'kategori_produk' => $s->kategori_produk, 'model_pakaian' => $s->model_pakaian,
            'standar_ukuran' => $s->standar_ukuran, 'ukuran' => $s->ukuran, 'varian' => $s->varian,
            'lingkar_dada' => $s->lingkar_dada, 'panjang_baju' => $s->panjang_baju, 'panjang_lengan' => $s->panjang_lengan,
            'lingkar_pinggang' => $s->lingkar_pinggang, 'lingkar_pinggul' => $s->lingkar_pinggul, 'panjang_bawahan' => $s->panjang_bawahan,
            'jumlah_awal' => $s->jumlah_awal,
        ])->all()
        : []);

    $jenisPesanan = old('jenis_pesanan', $edit ? $order->jenis_pesanan : 'po_penuh');

    $cfg = [
        'url' => route('size-options'),
        'dimensi' => $dimensiConfig,
        'models' => $modelPerKategori,
        'varian' => $varianList,
        'bahan' => (string) $bahanPilihan,
        'warnaUtama' => (string) $wUtama,
        'warnaKombinasi' => (string) $wKomb,
        'jenisPesanan' => $jenisPesanan,
        'sizes' => array_values($barisUkuran),
    ];
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" x-data='orderForm(@json($cfg))' class="space-y-6">
    @csrf
    @if ($edit) @method('PUT') @endif

    {{-- 1. Jenis pesanan & pelanggan --}}
    <x-card>
        <x-slot name="title">1. Jenis Pesanan</x-slot>
        <div class="grid gap-5 md:grid-cols-2">
            @if ($kelolaOlehAdmin)
                <x-form.select name="customer_id" label="Pelanggan" placeholder="Pilih pelanggan" required
                    :options="$customers->mapWithKeys(fn ($c) => [$c->id => $c->nama.' — '.$c->no_hp])->all()"
                    class="md:col-span-2" />
            @endif

            <div class="md:col-span-2">
                <p class="label">Jalur pesanan <span class="text-red-500">*</span></p>
                @if ($edit)
                    <input type="hidden" name="jenis_pesanan" value="{{ $order->jenis_pesanan }}">
                    <p class="text-sm font-medium text-brand-ink">{{ $order->jenisLabel() }} <span class="font-normal text-slate-500">(tidak dapat diubah setelah dibuat)</span></p>
                @else
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer gap-3 rounded-lg border p-4 transition" :class="jenisPesanan === 'po_penuh' ? 'border-brand-navy bg-brand-mist/40' : 'border-brand-line'">
                            <input type="radio" name="jenis_pesanan" value="po_penuh" x-model="jenisPesanan" class="mt-1 text-brand-navy focus:ring-brand-steel/40">
                            <span><span class="block text-sm font-medium text-brand-ink">PO Penuh</span>
                                <span class="text-xs text-slate-500">Desain & bahan dari konveksi. Unggah gambar referensi/inspirasi.</span></span>
                        </label>
                        <label class="flex cursor-pointer gap-3 rounded-lg border p-4 transition" :class="jenisPesanan === 'makloon' ? 'border-brand-navy bg-brand-mist/40' : 'border-brand-line'">
                            <input type="radio" name="jenis_pesanan" value="makloon" x-model="jenisPesanan" class="mt-1 text-brand-navy focus:ring-brand-steel/40">
                            <span><span class="block text-sm font-medium text-brand-ink">Makloon</span>
                                <span class="text-xs text-slate-500">Desain dari pelanggan (CDR, AI, PDF, PNG, atau tautan Google Drive).</span></span>
                        </label>
                    </div>
                    @error('jenis_pesanan')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            </div>
        </div>
    </x-card>

    {{-- 2. Produk, bahan & warna --}}
    <x-card>
        <x-slot name="title">2. Bahan & Warna</x-slot>
        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="bahan_pilihan" class="label">Jenis bahan <span class="text-red-500">*</span></label>
                <select id="bahan_pilihan" name="bahan_pilihan" x-model="bahan" class="field" required>
                    <option value="">Pilih bahan</option>
                    @foreach ($materials as $m)
                        <option value="{{ $m->id }}">{{ $m->nama_bahan }}{{ $m->merek_default ? ' — '.$m->merek_default : '' }}</option>
                    @endforeach
                    <option value="custom">Bahan Custom (ketik manual)</option>
                </select>
                @error('bahan_pilihan')<p class="field-error">{{ $message }}</p>@enderror
            </div>

            <div x-show="bahan === 'custom'" x-cloak>
                <x-form.input name="bahan_custom" label="Nama bahan custom" :value="$bahanCustom" maxlength="150" />
            </div>

            <x-form.input name="preferensi_merek_bahan" label="Merek bahan (opsional)" :value="$merek"
                hint="Kosongkan jika mengikuti rekomendasi konveksi." maxlength="100" />

            <div class="hidden md:block"></div>

            <div>
                <label for="warna_utama" class="label">Warna utama <span class="text-red-500">*</span></label>
                <select id="warna_utama" name="warna_utama" x-model="warnaUtama" class="field" required>
                    <option value="">Pilih warna</option>
                    @foreach ($warnaList as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach
                    <option value="__manual">Lainnya (Ketik Manual)</option>
                </select>
                @error('warna_utama')<p class="field-error">{{ $message }}</p>@enderror
                <div x-show="warnaUtama === '__manual'" x-cloak class="mt-2">
                    <x-form.input name="warna_utama_manual" :value="$wUtamaManual" placeholder="Ketik nama warna" maxlength="50" />
                </div>
            </div>

            <div>
                <label for="warna_kombinasi" class="label">Warna kombinasi (opsional)</label>
                <select id="warna_kombinasi" name="warna_kombinasi" x-model="warnaKombinasi" class="field">
                    <option value="">Tanpa kombinasi</option>
                    @foreach ($warnaList as $w)<option value="{{ $w }}">{{ $w }}</option>@endforeach
                    <option value="__manual">Lainnya (Ketik Manual)</option>
                </select>
                @error('warna_kombinasi')<p class="field-error">{{ $message }}</p>@enderror
                <div x-show="warnaKombinasi === '__manual'" x-cloak class="mt-2">
                    <x-form.input name="warna_kombinasi_manual" :value="$wKombManual" placeholder="Ketik nama warna" maxlength="50" />
                </div>
                <p class="hint">Maksimal 2 warna per pesanan.</p>
            </div>

            <x-form.checkbox name="butuh_sample" label="Buat 1 pcs sample sebelum produksi massal"
                :checked="$edit ? $order->butuh_sample : false"
                hint="Maksimal 2x revisi gratis. Biaya sample disepakati saat Deal." class="md:col-span-2" />
        </div>
    </x-card>

    {{-- 3. Rincian multi-ukuran --}}
    <x-card flush>
        <x-slot name="title">3. Rincian Ukuran & Jumlah</x-slot>
        <x-slot name="actions">
            <button type="button" @click="addBawahan()" class="btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Tambah bawahan (setelan)</button>
            <button type="button" @click="add()" class="btn-secondary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Tambah ukuran</button>
        </x-slot>

        @if ($errors->has('sizes') || $errors->has('sizes.*'))
            <div class="border-b border-brand-line bg-[#FEE2E2] px-5 py-3 text-xs text-[#991B1B]">
                @foreach (collect($errors->get('sizes'))->merge(collect($errors->get('sizes.*'))->flatten())->unique() as $pesan)
                    <p>{{ $pesan }}</p>
                @endforeach
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="tbl min-w-[1100px]">
                <thead>
                    <tr>
                        <th>Kategori</th><th>Model pakaian</th><th>Standar</th><th>Ukuran</th><th>Varian</th>
                        <th>Dimensi (cm)</th><th class="num">Jumlah (pcs)</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, i) in rows" :key="i">
                        <tr class="align-top">
                            <td>
                                <select :name="`sizes[${i}][kategori_produk]`" x-model="row.kategori_produk" @change="changeKategori(row)" class="field">
                                    @foreach ($kategoriList as $kode => $label)<option value="{{ $kode }}">{{ $label }}</option>@endforeach
                                </select>
                            </td>
                            <td>
                                <select x-model="row.model_sel" @change="onModel(row)" class="field" :required="row.model_sel !== '__manual'">
                                    <option value="">Pilih model</option>
                                    <template x-for="m in modelList(row)" :key="m">
                                        <option :value="m" :selected="m === row.model_sel" x-text="m"></option>
                                    </template>
                                    <option value="__manual" :selected="row.model_sel === '__manual'">Lainnya (ketik manual)</option>
                                </select>
                                <input type="text" x-show="row.model_sel === '__manual'" x-cloak x-model="row.model_pakaian" maxlength="100"
                                       placeholder="Ketik model pakaian" class="field mt-2" :required="row.model_sel === '__manual'">
                                <input type="hidden" :name="`sizes[${i}][model_pakaian]`" :value="row.model_pakaian">
                            </td>
                            <td>
                                <select :name="`sizes[${i}][standar_ukuran]`" x-model="row.standar_ukuran" @change="changeStandar(row)" class="field">
                                    <option value="indo">Indonesia</option>
                                    <option value="luar_negeri">US / EU</option>
                                    <option value="custom">Custom</option>
                                </select>
                                <p x-show="isManualModel(row)" x-cloak class="mt-1 text-[11px] text-slate-500">Model manual memakai ukuran Custom.</p>
                            </td>
                            <td>
                                <template x-if="row.standar_ukuran !== 'custom'">
                                    <select :name="`sizes[${i}][ukuran]`" @change="row.ukuran = $event.target.value; pick(row)" class="field">
                                        <option value="">Pilih</option>
                                        <template x-for="o in row.options" :key="o.nama_ukuran">
                                            <option :value="o.nama_ukuran" :selected="o.nama_ukuran === row.ukuran" x-text="o.nama_ukuran"></option>
                                        </template>
                                    </select>
                                </template>
                                <template x-if="row.standar_ukuran === 'custom'">
                                    <input type="text" :name="`sizes[${i}][ukuran]`" x-model="row.ukuran" maxlength="20" class="field" placeholder="Custom">
                                </template>
                            </td>
                            <td>
                                <select x-model="row.varian_sel" @change="onVarian(row)" class="field">
                                    <option value="">Tanpa varian</option>
                                    <template x-for="v in varianList(row)" :key="v">
                                        <option :value="v" :selected="v === row.varian_sel" x-text="v"></option>
                                    </template>
                                    <option value="__manual" :selected="row.varian_sel === '__manual'">Lainnya (ketik manual)</option>
                                </select>
                                <input type="text" x-show="row.varian_sel === '__manual'" x-cloak x-model="row.varian" maxlength="50"
                                       placeholder="Ketik varian" class="field mt-2" :required="row.varian_sel === '__manual'">
                                <input type="hidden" :name="`sizes[${i}][varian]`" :value="row.varian">
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="f in fields(row)" :key="f.kolom">
                                        <label class="block w-28">
                                            <span class="block text-[11px] text-slate-500" x-text="f.label"></span>
                                            <input type="number" step="0.01" min="0" :name="`sizes[${i}][${f.kolom}]`" x-model="row[f.kolom]"
                                                   :readonly="row.standar_ukuran !== 'custom'"
                                                   :class="row.standar_ukuran !== 'custom' ? 'bg-slate-50' : ''" class="field num">
                                        </label>
                                    </template>
                                </div>
                            </td>
                            <td><input type="number" min="1" :name="`sizes[${i}][jumlah_awal]`" x-model="row.jumlah_awal" class="field num w-24" required></td>
                            <td class="text-right">
                                <button type="button" @click="remove(i)" class="rounded-lg p-2 text-slate-400 hover:bg-red-50 hover:text-red-700" title="Hapus baris"><x-icon name="trash" class="h-4 w-4" /></button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="px-4 py-2.5 text-right text-xs font-medium text-brand-ink">Total</td>
                        <td class="num px-4 py-2.5 font-semibold text-brand-ink"><span x-text="total"></span> pcs</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="border-t border-brand-line px-5 py-3 text-xs text-slate-500">
            Kolom dimensi menyesuaikan kategori (Atasan, Bawahan, Terusan). Untuk <strong>Setelan</strong>, tambahkan baris Atasan dan baris Bawahan dalam satu pesanan.
            Dimensi standar terisi otomatis dari Standar Ukuran dan disimpan sebagai snapshot; pilih <strong>Custom</strong> untuk mengisi manual. Harga per ukuran ditetapkan saat Deal.
        </p>
    </x-card>

    {{-- 4. Berkas desain (hanya saat membuat pesanan baru) --}}
    @unless ($edit)
        <x-card>
            <x-slot name="title">4. Berkas Desain</x-slot>
            <div class="grid gap-5 md:grid-cols-2">
                <div>
                    <label for="design_file" class="label">
                        <span x-show="jenisPesanan === 'po_penuh'">Gambar referensi / inspirasi desain (JPG, PNG, PDF)</span>
                        <span x-show="jenisPesanan === 'makloon'" x-cloak>File desain siap produksi (CDR, AI, PDF, PNG, JPG)</span>
                    </label>
                    <input id="design_file" name="design_file" type="file" class="field !p-2 text-xs"
                           :accept="jenisPesanan === 'po_penuh' ? '.jpg,.jpeg,.png,.pdf' : '.jpg,.jpeg,.png,.pdf,.cdr,.ai'">
                    <p class="hint">Maksimal 10 MB.</p>
                    @error('design_file')<p class="field-error">{{ $message }}</p>@enderror
                </div>

                <div x-show="jenisPesanan === 'makloon'" x-cloak>
                    <x-form.input name="link_eksternal" label="Atau tautan Google Drive" type="url" placeholder="https://drive.google.com/..."
                        hint="Untuk file mentah berukuran besar." />
                </div>

                <x-form.textarea name="catatan" label="Catatan model pakaian / teknis" class="md:col-span-2" rows="3"
                    hint="Ceritakan model, detail, atau hal yang perlu diperhatikan." />
            </div>
        </x-card>
    @endunless

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $batal }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary">{{ $edit ? 'Simpan Perubahan' : 'Buat Pesanan' }}</button>
    </div>
</form>