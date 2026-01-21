<?php

namespace App\Form\Transformer;

use Symfony\Component\Form\DataTransformerInterface;

final class OpeningHoursTransformer implements DataTransformerInterface
{
    // array (db/json) -> string (textarea)
    public function transform($value): string
    {
        if (!is_array($value) || empty($value)) {
            return '';
        }
        // Wir speichern einfach jede Zeile als Eintrag
        return implode("\n", array_map('strval', $value));
    }

    // string (textarea) -> array (db/json)
    public function reverseTransform($value): ?array
    {
        $value = (string) $value;
        if (trim($value) === '') {
            return null;
        }
        $lines = preg_split('/\r\n|\r|\n/', $value);
        $lines = array_values(array_filter(array_map('trim', $lines), fn($l) => $l !== ''));
        return $lines ?: null;
    }
}
