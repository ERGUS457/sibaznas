<script>
(function () {
    function getIndonesianMessage(el) {
        const v = el.validity;
        if (!v) return '';
        if (v.valueMissing) {
            return el.tagName === 'SELECT' ? 'Silakan pilih salah satu opsi.' : 'Kolom ini wajib diisi.';
        }
        if (v.typeMismatch && el.type === 'email') return 'Format alamat email tidak valid.';
        if (v.typeMismatch && el.type === 'url') return 'Format tautan (URL) tidak valid.';
        if (v.tooShort) return 'Minimal ' + el.minLength + ' karakter.';
        if (v.tooLong) return 'Maksimal ' + el.maxLength + ' karakter.';
        if (v.rangeUnderflow) return 'Nilai minimal adalah ' + el.min + '.';
        if (v.rangeOverflow) return 'Nilai maksimal adalah ' + el.max + '.';
        if (v.stepMismatch) return 'Nilai tidak sesuai kelipatan yang diperbolehkan.';
        if (v.patternMismatch) return 'Format isian tidak sesuai.';
        if (v.badInput) return 'Format angka atau isian tidak valid.';
        return 'Isian tidak valid.';
    }

    document.addEventListener('invalid', function (e) {
        const el = e.target;
        if (!el || typeof el.setCustomValidity !== 'function') return;
        el.setCustomValidity('');
        if (!el.validity.valid) {
            el.setCustomValidity(getIndonesianMessage(el));
        }
    }, true);

    ['input', 'change'].forEach(function (evt) {
        document.addEventListener(evt, function (e) {
            const el = e.target;
            if (el && typeof el.setCustomValidity === 'function') {
                el.setCustomValidity('');
            }
        }, true);
    });
})();
</script>
