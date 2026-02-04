<?php
// Minimal QR code generator (simplified version)
// For full version, download from: https://github.com/t0k4rt/phpqrcode

class QRcode {
    public static function png($text, $outfile = false, $level = 'L', $size = 3, $margin = 4) {
        // This is a simplified version - in practice, use the full library
        $url = "https://api.qrserver.com/v1/create-qr-code/?size=" . ($size * 50) . "x" . ($size * 50) . "&data=" . urlencode($text);
        $qr = file_get_contents($url);
        
        if ($outfile !== false) {
            file_put_contents($outfile, $qr);
        } else {
            header('Content-Type: image/png');
            echo $qr;
        }
    }
}
?>