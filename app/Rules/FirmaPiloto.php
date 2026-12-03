<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class FirmaPiloto implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $prefix = 'data:image/png;base64,';
        if (!is_string($value) || strlen($value) > 700000 || !str_starts_with($value, $prefix)) {
            $fail('La firma del piloto debe ser una imagen PNG válida.');
            return;
        }

        $bytes = base64_decode(substr($value, strlen($prefix)), true);
        $size = $bytes === false ? false : @getimagesizefromstring($bytes);
        if (!$size || $size[2] !== IMAGETYPE_PNG || $size[0] !== 900 || $size[1] !== 300) {
            $fail('La firma del piloto debe ser una imagen PNG válida.');
            return;
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            $fail('La firma del piloto debe ser una imagen PNG válida.');
            return;
        }

        for ($y = 0; $y < $size[1]; $y++) {
            for ($x = 0; $x < $size[0]; $x++) {
                $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                if ($color['alpha'] < 127 && min($color['red'], $color['green'], $color['blue']) < 250) {
                    imagedestroy($image);
                    return;
                }
            }
        }

        imagedestroy($image);
        $fail('Debe dibujar la firma del piloto.');
    }
}
