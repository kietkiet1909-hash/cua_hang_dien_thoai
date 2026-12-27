<?php
declare(strict_types=1);

namespace App\Core;

use App\Exceptions\ValidationException;

final class Validator
{
    /**
     * Quy tắc dạng 'required|max:100|int|between:1,5'. Trả về dữ liệu đã chuẩn hóa hoặc ném ValidationException.
     * Tên trường hiển thị lấy từ lang/{locale}/fields.php.
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];
        $clean = [];
        foreach ($rules as $field => $spec) {
            $value = $data[$field] ?? '';
            foreach (explode('|', $spec) as $rule) {
                [$name, $arg] = explode(':', $rule, 2) + [1 => ''];
                if ($name === 'required') {
                    if ($value === '') {
                        $errors[$field] = self::message('required', $field);
                        break;
                    }
                    continue;
                }
                if ($value === '') {
                    break;
                }
                $error = self::check($name, $arg, $value, $field, $data);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
            $clean[$field] = $value;
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $clean;
    }

    private static function check(string $rule, string $arg, mixed &$value, string $field, array $data): ?string
    {
        switch ($rule) {
            case 'max':
                return mb_strlen((string) $value) > (int) $arg ? self::message('max', $field, ['n' => $arg]) : null;
            case 'min':
                return mb_strlen((string) $value) < (int) $arg ? self::message('min', $field, ['n' => $arg]) : null;
            case 'bytes':
                // bcrypt chỉ dùng 72 byte đầu, nên từ chối mật khẩu dài hơn thay vì cắt ngầm.
                return strlen((string) $value) > (int) $arg ? self::message('bytes', $field, ['n' => $arg]) : null;
            case 'email':
                $value = mb_strtolower((string) $value);
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : self::message('email', $field);
            case 'phone':
                // Di động Việt Nam: 0xxxxxxxxx hoặc +84xxxxxxxxx, lưu dạng 0xxxxxxxxx.
                $digits = preg_replace('/[\s.\-()]/', '', (string) $value);
                $digits = preg_replace('/^\+?84/', '0', $digits);
                if (!preg_match('/^0[35789]\d{8}$/D', $digits)) {
                    return self::message('phone', $field);
                }
                $value = $digits;
                return null;
            case 'int':
                $int = filter_var($value, FILTER_VALIDATE_INT);
                if ($int === false) {
                    return self::message('int', $field);
                }
                $value = $int;
                return null;
            case 'decimal':
                return preg_match('/^\d{1,2}(\.\d)?$/D', (string) $value) ? null : self::message('decimal', $field);
            case 'between':
                [$min, $max] = explode(',', $arg);
                return $value < (int) $min || $value > (int) $max
                    ? self::message('between', $field, ['min' => num((int) $min), 'max' => num((int) $max)]) : null;
            case 'in':
                return in_array((string) $value, explode(',', $arg), true) ? null : self::message('in', $field);
            case 'date':
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
                return $date && $date->format('Y-m-d') === $value && $date->format('Y') >= '2000' && $date->format('Y') <= '2100'
                    ? null : self::message('date', $field);
            case 'hex':
                $value = strtolower((string) $value);
                return preg_match('/^#[0-9a-f]{6}$/D', $value) ? null : self::message('hex', $field);
            case 'slug':
                return preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', (string) $value) ? null : self::message('slug', $field);
            case 'sku':
                $value = strtoupper((string) $value);
                return preg_match('/^[A-Z0-9][A-Z0-9-]*$/D', $value) ? null : self::message('sku', $field);
            case 'same':
                return hash_equals((string) ($data[$arg] ?? ''), (string) $value) ? null : self::message('same', $field);
        }
        throw new \LogicException("Unknown validation rule: {$rule}");
    }

    public static function message(string $rule, string $field, array $params = []): string
    {
        return Lang::get("validation.{$rule}", ['field' => Lang::get("fields.{$field}")] + $params);
    }
}
