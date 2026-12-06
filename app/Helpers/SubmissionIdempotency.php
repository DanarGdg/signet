<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Pengelola token idempotensi sekali pakai untuk mencegah duplikasi pengajuan
 * akibat klik ganda atau pengiriman form bersamaan.
 */
class SubmissionIdempotency {
    private const SESSION_KEY = '_submission_tokens';
    private const MAX_TOKENS_PER_SCOPE = 20;

    /**
     * Terbitkan token baru yang aktif untuk scope form tertentu ('mahasiswa' / 'staff').
     */
    public static function issue(string $scope): string {
        $token = bin2hex(random_bytes(16));
        $store = Session::get(self::SESSION_KEY, []);
        if (!is_array($store)) {
            $store = [];
        }

        $scoped = isset($store[$scope]) && is_array($store[$scope]) ? $store[$scope] : [];
        $scoped[$token] = 'active';

        if (count($scoped) > self::MAX_TOKENS_PER_SCOPE) {
            $scoped = array_slice($scoped, -self::MAX_TOKENS_PER_SCOPE, null, true);
        }

        $store[$scope] = $scoped;
        Session::set(self::SESSION_KEY, $store);

        return $token;
    }

    /**
     * Periksa status token tanpa mengonsumsinya: 'valid', 'duplicate', atau 'missing'.
     */
    public static function peekStatus(string $scope, ?string $token): string {
        $clean = trim((string) $token);
        if ($clean === '') {
            return 'missing';
        }

        $store = Session::get(self::SESSION_KEY, []);
        $scoped = (is_array($store) && isset($store[$scope]) && is_array($store[$scope]))
            ? $store[$scope]
            : [];

        $state = $scoped[$clean] ?? null;
        if ($state === 'active') {
            return 'valid';
        }
        if ($state === 'used') {
            return 'duplicate';
        }

        return 'missing';
    }

    /**
     * Konsumsi token sekali pakai: kembalikan 'valid' hanya pada pemanggilan pertama,
     * lalu tandai sebagai 'used' agar request berikutnya mengembalikan 'duplicate'.
     */
    public static function consume(string $scope, ?string $token): string {
        $clean = trim((string) $token);
        if ($clean === '') {
            return 'missing';
        }

        $store = Session::get(self::SESSION_KEY, []);
        if (!is_array($store)) {
            $store = [];
        }
        $scoped = isset($store[$scope]) && is_array($store[$scope]) ? $store[$scope] : [];

        $state = $scoped[$clean] ?? null;
        if ($state === 'used') {
            return 'duplicate';
        }
        if ($state !== 'active') {
            return 'missing';
        }

        $scoped[$clean] = 'used';
        $store[$scope] = $scoped;
        Session::set(self::SESSION_KEY, $store);

        return 'valid';
    }
}
