<?php

namespace App\Support;

class CamposFormulario
{
    public static function texto(string $campo, mixed $actual = ''): string
    {
        $valor = old($campo, $actual);

        return is_scalar($valor) ? (string) $valor : '';
    }
}
