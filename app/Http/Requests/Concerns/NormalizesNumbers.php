<?php

namespace App\Http\Requests\Concerns;

/**
 * Accepte la saisie des nombres « à la française » : « 12 500 » et « 40,5 ».
 */
trait NormalizesNumbers
{
    /**
     * @param  list<string>  $fields
     */
    protected function normalizeNumbers(array $fields): void
    {
        $data = [];
        foreach ($fields as $field) {
            if ($this->filled($field)) {
                $data[$field] = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim((string) $this->input($field)));
            }
        }
        $this->merge($data);
    }
}
