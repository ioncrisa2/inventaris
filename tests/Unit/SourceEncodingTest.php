<?php

/*
 * File PHP/Blade yang diawali BOM UTF-8 (EF BB BF) membuat PHP mengirim tiga
 * byte itu sebagai output sebelum `<?php`. Untuk kelas ber-namespace ini fatal
 * ("Namespace declaration statement has to be the very first statement"),
 * untuk view Blade BOM ikut tercetak sebelum <!DOCTYPE> dan halaman bisa
 * masuk quirks mode. Sudah dua kali lolos ke production (BackupController,
 * RunLocalBackupJob), jadi dijaga di sini. Penyebab umum: editor/PowerShell
 * Windows yang menyimpan "UTF-8 with BOM"; .editorconfig mewajibkan utf-8.
 */
test('tidak ada file sumber PHP atau Blade yang diawali BOM UTF-8', function () {
    $root = dirname(__DIR__, 2);
    $directories = ['app', 'bootstrap', 'config', 'database', 'lang', 'resources/views', 'routes', 'tests'];
    $withBom = [];

    foreach ($directories as $directory) {
        $path = $root.DIRECTORY_SEPARATOR.$directory;
        if (! is_dir($path)) {
            continue;
        }

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php' || str_contains($file->getPathname(), 'bootstrap'.DIRECTORY_SEPARATOR.'cache')) {
                continue;
            }

            $handle = fopen($file->getPathname(), 'rb');
            $head = fread($handle, 3);
            fclose($handle);

            if ($head === "\xEF\xBB\xBF") {
                $withBom[] = str_replace($root.DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }
    }

    foreach (['artisan', 'public/index.php'] as $entry) {
        if (is_file($root.'/'.$entry) && file_get_contents($root.'/'.$entry, false, null, 0, 3) === "\xEF\xBB\xBF") {
            $withBom[] = $entry;
        }
    }

    expect($withBom)->toBe([], 'Buang BOM dari file berikut: '.implode(', ', $withBom));
});
