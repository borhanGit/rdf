<?php

namespace App\Services;

use App\Models\AttributeValue;

class VariationService
{
    /**
     * Build the option arrays for the cartesian product.
     * Colours are pushed first (like ProofSell) so they appear
     * at the start of the variant string.
     */
    public function getAttributeOptions(array $choiceOptions = [], array $colors = []): array
    {
        $options = [];

        if (! empty($colors)) {
            $options[] = array_values($colors);
        }

        foreach ($choiceOptions as $choice) {
            $values = $choice['values'] ?? [];
            if (! empty($values)) {
                $options[] = array_values($values);
            }
        }

        return $options;
    }

    /**
     * Recursive cartesian product of the given option arrays.
     */
    public function generateCombinations(array $arrays): array
    {
        if (empty($arrays)) {
            return [];
        }

        $first = array_shift($arrays);

        $combinations = array_map(fn ($item) => [$item], $first);

        foreach ($arrays as $options) {
            $combinations = $this->cartesian($combinations, $options);
        }

        return $combinations;
    }

    protected function cartesian(array $left, array $right): array
    {
        $result = [];

        foreach ($left as $a) {
            foreach ($right as $b) {
                $result[] = array_merge((array) $a, [$b]);
            }
        }

        return $result;
    }

    /**
     * Build the human readable variant string, e.g. "Red-S-M".
     *
     * Mirrors ProofSell's ProductUtility::get_combination_string():
     * - parts joined with '-'
     * - spaces removed from each value (str_replace(' ', '', $item))
     * - the first option (colour) is resolved to its name if it matches
     *   a colour-code attribute value
     */
    public function combinationString(array $combination): string
    {
        if (empty($combination)) {
            return '';
        }

        $parts = [];

        foreach ($combination as $index => $item) {
            $value = (string) $item;

            if ($index === 0) {
                $color = AttributeValue::where('color_code', $value)->first();
                if ($color) {
                    $parts[] = str_replace(' ', '', $color->value);

                    continue;
                }
            }

            $parts[] = str_replace(' ', '', $value);
        }

        return implode('-', $parts);
    }
}
