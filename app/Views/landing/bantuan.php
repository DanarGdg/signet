<?php
$faqs = [
    [
        'q' => 'Apakah saya perlu masuk untuk verifikasi?',
        'a' => 'Tidak. Buka Verifikasi Dokumen dan masukkan nomor dokumen untuk memeriksa statusnya.',
    ],
    [
        'q' => 'Di mana saya bisa melihat status pengajuan?',
        'a' => 'Masuk ke SIGNET, lalu buka Pengajuan Saya. Periksa status di bagian Dalam Proses, Perlu Revisi, atau Selesai.',
    ],
    [
        'q' => 'Apa yang harus dilakukan jika nomor tidak ditemukan?',
        'a' => 'Cocokkan nomor dengan dokumen asli, termasuk garis miring, tanda hubung, dan spasi. Jika masih tidak ditemukan, hubungi unit penerbit dokumen.',
    ],
    [
        'q' => 'Bagaimana jika saya tidak bisa masuk?',
        'a' => 'Pastikan NIM atau NIP sudah benar. Jika lupa kata sandi, gunakan opsi Lupa password? di halaman Masuk.',
    ],
];
?>

<section class="landing-page-header">
    <div class="public-container landing-page-header-inner">
        <div class="landing-breadcrumb">
            <a href="<?= base_url('/') ?>">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Bantuan</span>
        </div>
        <h1 class="landing-page-title">Bantuan SIGNET</h1>
        <p class="landing-page-subtitle">Temukan jawaban untuk kendala masuk, pengajuan, dan verifikasi dokumen.</p>
    </div>
</section>

<section class="landing-section landing-section-muted">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">FAQ</div>
            <h2 class="landing-section-title">Pertanyaan yang sering diajukan</h2>
            <p class="landing-section-desc">Klik pertanyaan untuk melihat jawabannya.</p>
        </div>

        <div class="landing-faq-list" id="landingFaqList">
            <?php foreach ($faqs as $idx => $faq): ?>
                <div class="landing-faq-item" data-faq-item>
                    <button type="button" class="landing-faq-trigger" aria-expanded="false" aria-controls="faq-answer-<?= $idx ?>">
                        <span class="landing-faq-question"><?= e($faq['q']) ?></span>
                        <span class="landing-faq-symbol" aria-hidden="true">+</span>
                    </button>
                    <div class="landing-faq-answer" id="faq-answer-<?= $idx ?>">
                        <?= e($faq['a']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">AKSES CEPAT</div>
            <h2 class="landing-section-title">Belum menemukan jawaban?</h2>
            <p class="landing-section-desc">Buka panduan, periksa dokumen, atau kembali ke halaman masuk.</p>
        </div>

        <div class="landing-quick-actions">
            <a href="<?= base_url('/panduan') ?>" class="btn-signet btn-signet-navy">Buka Panduan</a>
            <a href="<?= base_url('/verifikasi') ?>" class="btn-signet btn-signet-terang">Verifikasi Dokumen</a>
            <a href="<?= base_url('/login') ?>" class="btn-signet btn-signet-terang">Masuk</a>
        </div>

        <div class="landing-contact-card">
            <div class="landing-contact-body">
                <div class="landing-eyebrow">KONTAK UMUM PNJ</div>
                <h3 class="landing-contact-title">Hubungi Admin Signet</h3>
                <div class="landing-contact-email">muhammad.ikhwan.adimas.sunjani.tik25@stu.pnj.ac.id</div>
                <p class="landing-contact-desc">Untuk menanyakan kanal bantuan SIGNET, sebutkan nama dan jelaskan kendala secara singkat. Jangan sertakan kata sandi atau data sensitif.</p>
            </div>
            <a href="mailto:muhammad.ikhwan.adimas.sunjani.tik25@stu.pnj.ac.id?subject=Bantuan%20SIGNET%20PNJ" class="btn-signet btn-signet-navy">Kirim Email ↗</a>
        </div>
    </div>
</section>

<script>
    (function () {
        var items = document.querySelectorAll('[data-faq-item]');
        items.forEach(function (item) {
            var trigger = item.querySelector('.landing-faq-trigger');
            var symbol = item.querySelector('.landing-faq-symbol');
            if (!trigger || !symbol) return;

            trigger.addEventListener('click', function () {
                var willOpen = !item.classList.contains('is-open');
                item.classList.toggle('is-open', willOpen);
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                symbol.textContent = willOpen ? '−' : '+';
            });
        });
    })();
</script>
