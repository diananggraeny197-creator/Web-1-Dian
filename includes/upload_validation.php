<?php
function validate_uploaded_image(array $file, array $allowedMimeByExtension, $maxBytes)
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        if (
            isset($file['error']) &&
            in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ) {
            throw new RuntimeException('Ukuran gambar melebihi batas yang diizinkan.');
        }
        throw new RuntimeException('Upload gambar gagal. Pilih file gambar yang valid.');
    }

    if (!isset($file['size']) || !is_numeric($file['size']) || (int)$file['size'] <= 0 || (int)$file['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran gambar tidak valid atau melebihi batas yang diizinkan.');
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!isset($allowedMimeByExtension[$extension])) {
        throw new RuntimeException('Format gambar tidak diizinkan.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('File unggahan tidak valid.');
    }

    $imageInfo = @getimagesize($temporaryPath);
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        throw new RuntimeException('Validasi tipe file tidak tersedia pada server.');
    }

    $detectedMime = finfo_file($finfo, $temporaryPath);
    finfo_close($finfo);

    $expectedMime = $allowedMimeByExtension[$extension];
    if (
        $imageInfo === false ||
        !isset($imageInfo['mime']) ||
        $imageInfo['mime'] !== $expectedMime ||
        $detectedMime !== $expectedMime
    ) {
        throw new RuntimeException('Isi file tidak cocok dengan format gambar yang dipilih.');
    }

    return $extension;
}
