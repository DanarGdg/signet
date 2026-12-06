<?php

declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class ResponsivePrimitivesTest
{
    private string $responsiveCss;

    public function __construct()
    {
        $root = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $content = file_get_contents($root . '/public/css/responsive.css');
        if ($content === false) {
            throw new RuntimeException('public/css/responsive.css harus dapat dibaca');
        }
        $this->responsiveCss = $content;
    }

    public function runAll(): array
    {
        $results = [];
        $methods = [
            'testTableResponsiveAndTouchSafeTooltips',
            'testModalAndDrawerViewportBounds',
            'testPinInputScalesOnSmallScreens',
            'testSharedMetricAndLayoutUtilities',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testTableResponsiveAndTouchSafeTooltips(): void
    {
        $this->assertTrue(
            strpos($this->responsiveCss, '.table-responsive') !== false,
            'responsive.css harus mendefinisikan .table-responsive'
        );
        $this->assertTrue(
            strpos($this->responsiveCss, 'max-width: 100%') !== false
            && strpos($this->responsiveCss, 'overflow-x: auto') !== false,
            'responsive.css harus mengisolasi gulir horizontal tabel dengan max-width: 100% dan overflow-x: auto'
        );
        $this->assertTrue(
            strpos($this->responsiveCss, 'hover: none') !== false
            || strpos($this->responsiveCss, 'pointer: coarse') !== false,
            'responsive.css harus menonaktifkan tooltip hover pada perangkat sentuh'
        );
    }

    public function testModalAndDrawerViewportBounds(): void
    {
        $this->assertTrue(
            strpos($this->responsiveCss, '100dvh') !== false,
            'responsive.css harus membatasi modal/drawer menggunakan 100dvh'
        );
        $this->assertTrue(
            strpos($this->responsiveCss, '.modal-dialog') !== false
            && strpos($this->responsiveCss, '.modal-body') !== false,
            'responsive.css harus mengatur .modal-dialog dan .modal-body agar isi dapat digulir secara internal'
        );
        $this->assertTrue(
            strpos($this->responsiveCss, '.drawer') !== false,
            'responsive.css harus membatasi lebar/tinggi .drawer'
        );
    }

    public function testPinInputScalesOnSmallScreens(): void
    {
        $this->assertTrue(
            strpos($this->responsiveCss, '.pin-boxes-container') !== false
            || strpos($this->responsiveCss, '.pin-boxes-wrapper') !== false,
            'responsive.css harus mengatur container kotak PIN pada layar kecil'
        );
        $this->assertTrue(
            strpos($this->responsiveCss, '.pin-digit-box') !== false
            || strpos($this->responsiveCss, '.pin-digit-cell') !== false,
            'responsive.css harus menskalakan .pin-digit-box / .pin-digit-cell pada <= 576px'
        );
    }

    public function testSharedMetricAndLayoutUtilities(): void
    {
        $this->assertTrue(
            strpos($this->responsiveCss, '.metric-grid') !== false,
            'responsive.css harus mendefinisikan kelas utilitas .metric-grid'
        );
        $this->assertTrue(
            strpos($this->responsiveCss, '.layout-two-col') !== false,
            'responsive.css harus mendefinisikan kelas utilitas .layout-two-col'
        );
    }
}
