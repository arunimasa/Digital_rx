<?php

namespace App\Support;

use Throwable;

/**
 * RX-20: QR code images. Uses chillerlan/php-qrcode when installed
 * (composer require chillerlan/php-qrcode). When it is not installed the
 * print page draws the QR code in the browser instead (resources/js/print.js).
 */
class QrCode
{
    public static function available(): bool
    {
        return class_exists(\chillerlan\QRCode\QRCode::class);
    }

    /** data:image/svg+xml;base64,... for web pages, or null. */
    public static function svg(string $data): ?string
    {
        return self::render($data, ['outputType' => 'svg', 'outputBase64' => true]);
    }

    /** data:image/png;base64,... for the PDF (needs the GD extension), or null. */
    public static function png(string $data): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        return self::render($data, ['outputType' => 'png', 'outputBase64' => true, 'scale' => 6]);
    }

    private static function render(string $data, array $options): ?string
    {
        if (! self::available()) {
            return null;
        }

        try {
            return (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions($options)))->render($data);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
