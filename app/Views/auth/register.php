<?php
use App\Helpers\Session;
$formErrors = Session::get('form_errors', []);
?>
<div class="auth-card" style="max-width: 520px;">
    <div class="auth-header">
        <h1 class="auth-brand">Daftar Mahasiswa</h1>
        <p class="auth-subtitle">Buat akun untuk mengajukan tanda tangan dan verifikasi dokumen</p>
    </div>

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
                value="<?= e(old('name')) ?>" 
                required
            >
            <?php if (!empty($formErrors['name'])): ?>
                <div class="form-error"><?= e($formErrors['name']) ?></div>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div class="form-group">
                <label class="form-label" for="nim">NIM</label>
                <input 
                    type="text" 
                    id="nim" 
                    name="nim" 
                    class="form-control" 
                    placeholder="4332301001" 
                    value="<?= e(old('nim')) ?>" 
                    required
                >
                <?php if (!empty($formErrors['nim'])): ?>
                    <div class="form-error"><?= e($formErrors['nim']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="academic_unit_id">Program Studi</label>
                <select id="academic_unit_id" name="academic_unit_id" class="form-control" required>
                    <option value="">Pilih Program Studi</option>
                    <?php foreach ($units ?? [] as $unit): ?>
                        <option value="<?= e((string) $unit['id']) ?>" <?= old('academic_unit_id') == $unit['id'] ? 'selected' : '' ?>>
                            <?= e($unit['name']) ?> (<?= e($unit['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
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
                value="<?= e(old('email')) ?>" 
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
                value="<?= e(old('phone')) ?>"
            >
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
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

    <div class="auth-footer">
        Sudah memiliki akun? <a href="<?= base_url('/login') ?>">Masuk di sini</a>
    </div>
</div>
