<?php

namespace App\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

class CloudFormatter extends JsonFormatter
{
    public function format(LogRecord $record): string
    {
        // Las excepciones, URLs y mensajes arbitrarios pueden contener secretos.
        $data = ['timestamp' => $record->datetime->format(DATE_ATOM), 'level' => $record->level->getName()];
        if ($record->message === 'Error de la aplicación') {
            $data['event'] = 'application_error';
            $data['exception'] = $record->context['tipo'] ?? null;
            $data['file'] = $record->context['archivo'] ?? null;
            $data['line'] = $record->context['linea'] ?? null;
        } else {
            $data['event'] = 'application_log';
        }

        return json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;
    }
}
