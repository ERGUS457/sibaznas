<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ $heading }}</h1>
            <p class="text-xs text-slate-500">{{ $subheading }}</p>
        </div>
        <a href="{{ route('accounts.index') }}" class="clay-btn-white px-3.5 py-2 text-xs font-semibold inline-flex items-center gap-2 text-slate-700 w-fit">
            <i class="fa-solid fa-arrow-left text-[11px]"></i> Kembali ke Daftar Akun
        </a>
    </div>

    @if($errors->any())
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs shadow-sm">
        <div class="flex items-center gap-2 font-bold mb-1">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span>Periksa kembali isian berikut:</span>
        </div>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ $action }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 space-y-5">
        @csrf
        @if($method !== 'POST')
        @method($method)
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Akun <span class="text-rose-500">*</span></label>
                <input type="text" name="code" value="{{ old('code', $account->code) }}" placeholder="Contoh: 1-1101" required
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 font-mono focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
                <p class="text-[10px] text-slate-400 mt-1">Harus unik. Ikuti pola kode akun yang sudah ada (mis. 1-xxxx untuk aset).</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Akun <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $account->name) }}" placeholder="Contoh: Kas di Bank Syariah" required
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori <span class="text-rose-500">*</span></label>
                <select name="category" id="account-category" required
                        class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
                    @foreach($categories as $value => $label)
                    <option value="{{ $value }}" {{ old('category', $account->category) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Sub Kategori <span class="text-rose-500">*</span></label>
                <select name="sub_category" id="account-sub-category" required
                        class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
                    @foreach($subCategories as $value => $label)
                    <option value="{{ $value }}" {{ old('sub_category', $account->sub_category) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-[10px] text-slate-400 mt-1">Menentukan pos akun pada laporan DE ISAK 35.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Saldo Normal <span class="text-rose-500">*</span></label>
                <select name="normal_balance" required
                        class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-sky-200 focus:border-sky-400">
                    @foreach($normalBalances as $value => $label)
                    <option value="{{ $value }}" {{ old('normal_balance', $account->normal_balance) === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-[10px] text-slate-400 mt-1">Aset &amp; beban biasanya Debit, liabilitas/pendapatan/aset neto biasanya Kredit.</p>
            </div>
        </div>

        <div class="p-3.5 rounded-xl bg-sky-50 border border-sky-200 text-[11px] text-sky-900 flex items-start gap-2">
            <i class="fa-solid fa-circle-info text-sky-600 mt-0.5"></i>
            <span>Akun yang disimpan langsung tersedia pada pilihan akun di Jurnal Umum, Buku Besar, Neraca Saldo, dan laporan DE ISAK 35 sesuai sub kategorinya.</span>
        </div>

        <div class="flex items-center justify-end gap-2 pt-1">
            <a href="{{ route('accounts.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3 py-2">Batal</a>
            <button type="submit" class="clay-btn-sky text-xs font-semibold px-4 py-2 rounded-xl flex items-center gap-1.5">
                <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                <span>{{ $submitLabel }}</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    (function () {
        const map = @json($subCategoryMap);
        const labels = @json($subCategories);
        const category = document.getElementById('account-category');
        const subCategory = document.getElementById('account-sub-category');

        function refreshSubCategories() {
            const current = subCategory.value;
            const allowed = map[category.value] || [];
            subCategory.innerHTML = '';

            allowed.forEach(function (value) {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = labels[value] || value;
                subCategory.appendChild(option);
            });

            if (allowed.includes(current)) {
                subCategory.value = current;
            } else if (allowed.length > 0) {
                subCategory.value = allowed[0];
            }
        }

        category.addEventListener('change', refreshSubCategories);
        refreshSubCategories();
    })();
</script>
@endpush
