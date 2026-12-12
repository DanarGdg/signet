<?php
use App\Helpers\Session;
$formErrors = $formErrors ?? Session::get('form_errors', []);
$oldInput   = $oldInput ?? Session::get('old_input', []);
$oldVal = static function (string $key, mixed $default = '') use ($oldInput): mixed {
    return $oldInput[$key] ?? old($key, $default);
};
?>
<div class="auth-card" style="max-width: 520px;">
    <div class="auth-header">
        <h1 class="auth-brand">Daftar Mahasiswa</h1>
        <p class="auth-subtitle">Buat akun untuk mengajukan tanda tangan dan verifikasi dokumen</p>
    </div>

    <div class="auth-body">
        <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>

        <form action="<?= base_url('/register') ?>" method="POST">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="name">Nama Lengkap</label>
            <input 
                type="text" 
                id="name" 
                name="name" 
                class="form-control" 
                placeholder="Contoh: Danar Pradipta" 
                value="<?= e((string) $oldVal('name')) ?>" 
                required
            >
            <?php if (!empty($formErrors['name'])): ?>
                <div class="form-error"><?= e($formErrors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div class="auth-form-grid">
            <div class="form-group">
                <label class="form-label" for="nim">NIM</label>
                <input 
                    type="text" 
                    id="nim" 
                    name="nim" 
                    class="form-control" 
                    placeholder="4332301001" 
                    value="<?= e((string) $oldVal('nim')) ?>" 
                    required
                >
                <?php if (!empty($formErrors['nim'])): ?>
                    <div class="form-error"><?= e($formErrors['nim']) ?></div>
                <?php endif; ?>
            </div>

            <?php
                $selectedUnitId = (string) $oldVal('academic_unit_id');
                $selectedUnitLabel = '';
                foreach ($units ?? [] as $unit) {
                    if ((string) $unit['id'] === $selectedUnitId) {
                        $selectedUnitLabel = $unit['name'] . ' (' . $unit['code'] . ')';
                        break;
                    }
                }
            ?>
            <div class="form-group">
                <label class="form-label" for="academic_unit_search">Program Studi</label>
                <div class="auth-select-search" id="academicUnitCombobox">
                    <select id="academic_unit_id" name="academic_unit_id" class="auth-select-native" tabindex="-1" aria-hidden="true" required>
                        <option value="">Pilih Program Studi</option>
                        <?php foreach ($units ?? [] as $unit): ?>
                            <option value="<?= e((string) $unit['id']) ?>" <?= $selectedUnitId === (string) $unit['id'] ? 'selected' : '' ?>>
                                <?= e($unit['name']) ?> (<?= e($unit['code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input
                        type="text"
                        id="academic_unit_search"
                        class="form-control auth-select-input"
                        placeholder="Cari atau pilih Program Studi"
                        value="<?= e($selectedUnitLabel) ?>"
                        autocomplete="off"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="academic_unit_listbox"
                    >
                    <svg class="auth-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                    <ul id="academic_unit_listbox" class="auth-select-dropdown" role="listbox">
                        <?php foreach ($units ?? [] as $unit): ?>
                            <?php $unitLabel = $unit['name'] . ' (' . $unit['code'] . ')'; ?>
                            <li
                                class="auth-select-option<?= $selectedUnitId === (string) $unit['id'] ? ' is-selected' : '' ?>"
                                role="option"
                                data-value="<?= e((string) $unit['id']) ?>"
                                data-label="<?= e($unitLabel) ?>"
                                aria-selected="<?= $selectedUnitId === (string) $unit['id'] ? 'true' : 'false' ?>"
                            >
                                <?= e($unitLabel) ?>
                            </li>
                        <?php endforeach; ?>
                        <li class="auth-select-empty" hidden>Program studi tidak ditemukan</li>
                    </ul>
                </div>
                <?php if (!empty($formErrors['academic_unit_id'])): ?>
                    <div class="form-error"><?= e($formErrors['academic_unit_id']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="email">Alamat Email Kampus</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                class="form-control" 
                placeholder="nama@politeknik.ac.id" 
                value="<?= e((string) $oldVal('email')) ?>" 
                required
            >
            <?php if (!empty($formErrors['email'])): ?>
                <div class="form-error"><?= e($formErrors['email']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label class="form-label" for="phone">Nomor Telepon / WhatsApp (Opsional)</label>
            <input 
                type="text" 
                id="phone" 
                name="phone" 
                class="form-control" 
                placeholder="081234567890" 
                value="<?= e((string) $oldVal('phone')) ?>"
            >
        </div>

        <div class="auth-form-grid">
            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    placeholder="Minimal 6 karakter" 
                    required
                >
                <?php if (!empty($formErrors['password'])): ?>
                    <div class="form-error"><?= e($formErrors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirm">Konfirmasi Sandi</label>
                <input 
                    type="password" 
                    id="password_confirm" 
                    name="password_confirm" 
                    class="form-control" 
                    placeholder="Ulangi kata sandi" 
                    required
                >
                <?php if (!empty($formErrors['password_confirm'])): ?>
                    <div class="form-error"><?= e($formErrors['password_confirm']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 8px; font-size: 15px;">
            Daftar Sekarang
        </button>
    </form>
    </div>

    <div class="auth-card-footer">
        <span>Sudah memiliki akun?</span>
        <a href="<?= base_url('/login') ?>">Masuk di sini</a>
    </div>
</div>

<script>
(function () {
    const combobox = document.getElementById('academicUnitCombobox');
    const selectEl = document.getElementById('academic_unit_id');
    const searchInput = document.getElementById('academic_unit_search');
    const listbox = document.getElementById('academic_unit_listbox');
    if (!combobox || !selectEl || !searchInput || !listbox) return;

    const options = Array.from(listbox.querySelectorAll('.auth-select-option'));
    const emptyEl = listbox.querySelector('.auth-select-empty');
    let activeIndex = -1;

    function getVisibleOptions() {
        return options.filter((opt) => !opt.hidden);
    }

    function setActive(index) {
        const visible = getVisibleOptions();
        options.forEach((opt) => opt.classList.remove('is-active'));
        if (visible.length === 0 || index < 0) {
            activeIndex = -1;
            return;
        }
        activeIndex = (index + visible.length) % visible.length;
        const target = visible[activeIndex];
        target.classList.add('is-active');
        target.scrollIntoView({ block: 'nearest' });
    }

    function filterOptions(query) {
        const q = query.trim().toLowerCase();
        let visibleCount = 0;
        options.forEach((opt) => {
            const label = (opt.getAttribute('data-label') || '').toLowerCase();
            const match = !q || label.includes(q);
            opt.hidden = !match;
            if (match) visibleCount++;
        });
        if (emptyEl) emptyEl.hidden = visibleCount > 0;
        setActive(visibleCount > 0 ? 0 : -1);
    }

    function openDropdown(showAll = false) {
        if (showAll) filterOptions('');
        combobox.classList.add('is-open');
        searchInput.setAttribute('aria-expanded', 'true');
    }

    function closeDropdown(restoreSelected = true) {
        combobox.classList.remove('is-open');
        searchInput.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
        options.forEach((opt) => opt.classList.remove('is-active'));
        if (restoreSelected) {
            const selected = options.find((opt) => opt.getAttribute('data-value') === selectEl.value);
            searchInput.value = selected ? (selected.getAttribute('data-label') || '') : '';
        }
    }

    function selectOption(opt) {
        const val = opt.getAttribute('data-value') || '';
        const label = opt.getAttribute('data-label') || '';
        selectEl.value = val;
        searchInput.value = label;
        searchInput.setCustomValidity('');
        options.forEach((item) => {
            const isSel = item === opt;
            item.classList.toggle('is-selected', isSel);
            item.setAttribute('aria-selected', isSel ? 'true' : 'false');
        });
        closeDropdown(false);
    }

    searchInput.addEventListener('focus', () => openDropdown(true));
    searchInput.addEventListener('click', () => openDropdown(true));

    searchInput.addEventListener('input', () => {
        if (searchInput.value.trim() === '') {
            selectEl.value = '';
            options.forEach((item) => {
                item.classList.remove('is-selected');
                item.setAttribute('aria-selected', 'false');
            });
        }
        filterOptions(searchInput.value);
        openDropdown(false);
    });

    searchInput.addEventListener('keydown', (e) => {
        const visible = getVisibleOptions();
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!combobox.classList.contains('is-open')) openDropdown(false);
            setActive(activeIndex + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!combobox.classList.contains('is-open')) openDropdown(false);
            setActive(activeIndex - 1);
        } else if (e.key === 'Enter' && combobox.classList.contains('is-open')) {
            e.preventDefault();
            if (activeIndex >= 0 && visible[activeIndex]) {
                selectOption(visible[activeIndex]);
            }
        } else if (e.key === 'Escape') {
            closeDropdown(true);
        }
    });

    options.forEach((opt) => {
        opt.addEventListener('mousedown', (e) => {
            e.preventDefault();
            selectOption(opt);
        });
    });

    document.addEventListener('click', (e) => {
        if (!combobox.contains(e.target)) {
            closeDropdown(true);
        }
    });

    const form = combobox.closest('form');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (!selectEl.value) {
                e.preventDefault();
                searchInput.setCustomValidity('Silakan pilih Program Studi dari daftar.');
                searchInput.reportValidity();
                openDropdown(true);
            } else {
                searchInput.setCustomValidity('');
            }
        });
    }
})();
</script>
