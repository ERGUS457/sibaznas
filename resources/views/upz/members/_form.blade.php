<div class="space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ $heading }}</h1>
            <p class="text-xs text-slate-500">{{ $subheading }}</p>
        </div>
        <a href="{{ route('members.index') }}" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold px-3 py-2 rounded-xl transition inline-flex items-center gap-2 w-fit">
            <i class="fa-solid fa-arrow-left text-[11px]"></i> Kembali ke Daftar Anggota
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
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $member->name) }}" placeholder="Contoh: Ahmad Santoso" required
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jabatan <span class="text-rose-500">*</span></label>
                <input type="text" name="position" value="{{ old('position', $member->position) }}" placeholder="Contoh: Ketua, Sekretaris, Bendahara, Anggota" required list="position-suggestions"
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
                <datalist id="position-suggestions">
                    <option value="Ketua"></option>
                    <option value="Wakil Ketua"></option>
                    <option value="Sekretaris"></option>
                    <option value="Wakil Sekretaris"></option>
                    <option value="Bendahara"></option>
                    <option value="Wakil Bendahara"></option>
                    <option value="Anggota"></option>
                </datalist>
                <p class="text-[10px] text-slate-400 mt-1">Ketik bebas bila jabatan tidak ada di daftar usulan.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Handphone / WhatsApp</label>
                <input type="text" name="phone" value="{{ old('phone', $member->phone) }}" placeholder="08..."
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Email</label>
                <input type="email" name="email" value="{{ old('email', $member->email) }}" placeholder="email@domain.com"
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Awal Masa Jabatan</label>
                <input type="date" name="start_date" value="{{ old('start_date', $member->start_date?->format('Y-m-d')) }}"
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Akhir Masa Jabatan</label>
                <input type="date" name="end_date" value="{{ old('end_date', $member->end_date?->format('Y-m-d')) }}"
                       class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">
                <p class="text-[10px] text-slate-400 mt-1">Kosongkan bila masa jabatan belum ditentukan.</p>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat</label>
            <textarea name="address" rows="2" placeholder="Alamat domisili"
                      class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">{{ old('address', $member->address) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan</label>
            <textarea name="notes" rows="2" placeholder="Catatan tambahan kepengurusan (opsional)"
                      class="w-full text-xs rounded-xl border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-emerald-200 focus:border-emerald-400">{{ old('notes', $member->notes) }}</textarea>
        </div>

        <label class="flex items-center gap-2.5 text-xs font-semibold text-slate-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $member->exists ? $member->is_active : true) ? 'checked' : '' }}
                   class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
            <span>Status aktif sebagai pengurus/anggota</span>
        </label>

        <div class="flex items-center justify-end gap-2 pt-1">
            <a href="{{ route('members.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900 px-3 py-2">Batal</a>
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-xl flex items-center gap-1.5 shadow-xs">
                <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                <span>{{ $submitLabel }}</span>
            </button>
        </div>
    </form>
</div>
