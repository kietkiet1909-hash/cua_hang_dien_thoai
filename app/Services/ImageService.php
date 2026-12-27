<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Exceptions\BusinessException;

final class ImageService
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const DIR = 'uploads/products/';

    /** Kiểm tra nội dung thật của file, đặt tên ngẫu nhiên, trả về đường dẫn tính từ public/. */
    public static function store(?array $file): string
    {
        $max = Config::get('security.upload_max_bytes');
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new BusinessException('messages.upload_missing', status: 422);
        }
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > $max) {
            throw new BusinessException('messages.upload_too_big', ['n' => intdiv($max, 1024 * 1024)], 422);
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new BusinessException('messages.upload_failed', status: 422);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $size = @getimagesize($file['tmp_name']);
        if (!isset(self::TYPES[$mime]) || !$size || $size['mime'] !== $mime) {
            throw new BusinessException('messages.upload_type', status: 422);
        }
        if (min($size[0], $size[1]) < 200 || max($size[0], $size[1]) > 6000) {
            throw new BusinessException('messages.upload_dimensions', status: 422);
        }
        $path = self::DIR . bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], BASE_PATH . '/public/' . $path)) {
            throw new \RuntimeException('Cannot move uploaded file');
        }
        return $path;
    }

    /** Chỉ xóa file do chính hàm store() tạo ra; ảnh minh họa đi kèm mã nguồn được giữ nguyên. */
    public static function delete(string $path): void
    {
        if (preg_match('#^uploads/products/[0-9a-f]{32}\.(jpg|png|webp)$#D', $path)) {
            $file = BASE_PATH . '/public/' . $path;
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
