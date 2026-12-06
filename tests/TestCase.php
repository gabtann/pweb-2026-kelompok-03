<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    /**
     * Unggahan dengan isi nyata. Berbeda dengan UploadedFile::fake(), MIME
     * dideteksi dari isi file sehingga pemeriksaan fileinfo benar-benar diuji.
     */
    protected function uploadNyata(string $nama, string $isi): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pweb-test-');
        file_put_contents($path, $isi);

        $this->beforeApplicationDestroyed(static fn () => @unlink($path));

        return new UploadedFile($path, $nama, null, null, true);
    }

    /**
     * Byte PNG minimal dengan dimensi tertentu. Dibuat manual supaya tidak
     * bergantung pada ekstensi GD, cukup agar fileinfo dan getimagesize()
     * membaca header IHDR dengan benar.
     */
    protected function pngNyata(int $lebar, int $tinggi): string
    {
        $chunk = static function (string $tipe, string $data): string {
            return pack('N', strlen($data)).$tipe.$data.pack('N', crc32($tipe.$data) & 0xffffffff);
        };

        $ihdr = pack('NN', $lebar, $tinggi)."\x08\x06\x00\x00\x00";
        $idat = gzcompress("\x00".str_repeat("\x00", $lebar * 4));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', $ihdr)
            .$chunk('IDAT', $idat)
            .$chunk('IEND', '');
    }
}
