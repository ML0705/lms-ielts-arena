<?php

namespace App\Http\Controllers;

// [KHUNG - Người 3 dựng; M1 - Người 1 gắn vào đăng nhập] Chuyển closure /captcha-image trong routes/web.php vào Controller
// (giữ nguyên session key 'captcha_code' mà form đăng nhập đang dùng)
class CaptchaController extends Controller
{
    public function image()
    {
        $length = 7;
        $charset = 'aeiouDT';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $charset[random_int(0, strlen($charset) - 1)];
        }
        session(['captcha_code' => $code]);

        $w = 220; $h = 70;
        $img = imagecreatetruecolor($w, $h);
        imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocate($img, 245, 245, 245));
        for ($i = 0; $i < 50; $i++) { // đường nhiễu
            $c = imagecolorallocate($img, random_int(150, 220), random_int(150, 220), random_int(150, 220));
            imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
        }
        $ink = imagecolorallocate($img, 35, 65, 120);
        $space = (int) ($w / $length);
        foreach (str_split($code) as $i => $ch) {
            imagestring($img, 5, 16 + $i * $space, (int) ($h / 4) + random_int(-5, 5), $ch, $ink);
        }

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        return response($png, 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']);
    }
}
