<?php

namespace App\Services;

class CombinationService
{
    /**
     * Generate the cartesian product of the given option arrays.
     * Mirrors ProofSell's AizPackages\CombinationGenerate\Services\CombinationService.
     */
    public function generateCombination(array $arrays, int $i = 0): array
    {
        if (! isset($arrays[$i])) {
            return [];
        }

        if ($i == count($arrays) - 1) {
            $result = [];

            foreach ($arrays[$i] as $v) {
                $result[][] = $v;
            }

            return $result;
        }

        // get combinations from subsequent arrays
        $tmp = $this->generateCombination($arrays, $i + 1);

        $result = [];

        // concat each array from tmp with each element from $arrays[$i]
        foreach ($arrays[$i] as $v) {
            foreach ($tmp as $t) {
                $result[] = is_array($t) ? array_merge([$v], $t) : [$v, $t];
            }
        }

        return $result;
    }
}
