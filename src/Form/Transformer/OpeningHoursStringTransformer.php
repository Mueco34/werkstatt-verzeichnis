<?php
namespace App\Form\Transformer;

use Symfony\Component\Form\CallbackTransformer;

/**
 * Wandelt zwischen Array (in der Entity/DB als JSON) und
 * einem mehrzeiligen Text im Textarea-Feld des Formulars.
 *
 * Beispiel-Textarea-Inhalt:
 *   Mo–Fr: 08:00–18:00
 *   Sa: 09:00–13:00
 *   Hinweis: Nachtbriefkasten vorhanden
 */
final class OpeningHoursStringTransformer extends CallbackTransformer
{
    public function __construct()
    {
        parent::__construct(
        // model -> view (Entity/DB -> Formularanzeige)
            function (?array $value): string {
                if (!$value) {
                    return '';
                }

                // assoziativ? (key:value je Zeile) oder numerisch? (eine Zeile je Eintrag)
                $isAssoc = array_keys($value) !== range(0, count($value) - 1);
                if ($isAssoc) {
                    $lines = [];
                    foreach ($value as $k => $v) {
                        $vv = is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE);
                        $lines[] = sprintf('%s: %s', (string)$k, $vv);
                    }
                    return implode("\n", $lines);
                }

                return implode("\n", array_map(
                    fn($v) => is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE),
                    $value
                ));
            },

            // view -> model (Textarea -> Array/JSON)
            function (?string $value): ?array {
                $value = trim((string)$value);
                if ($value === '') {
                    return null;
                }

                $out = [];
                foreach (preg_split('/\r?\n/', $value) as $line) {
                    $line = trim($line);
                    if ($line === '') continue;

                    // „Key: Value“ oder „Key - Value“ akzeptieren
                    if (preg_match('/^\s*([A-Za-zÄÖÜäöü0-9.,\-\/() ]+)\s*[:\-]\s*(.+)\s*$/u', $line, $m)) {
                        $out[trim($m[1])] = trim($m[2]);
                    } else {
                        $out[] = $line; // reine Zeile ohne Key
                    }
                }

                return $out ?: null;
            }
        );
    }
}
