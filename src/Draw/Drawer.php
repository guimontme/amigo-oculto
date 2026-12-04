<?php
declare(strict_types=1);

namespace App\Draw;

/**
 * Algoritmo puro do sorteio (sem banco, sem I/O).
 *
 * Cada pessoa dá e recebe exatamente um presente, ninguém tira a si mesmo e
 * as restrições são respeitadas. Usa emparelhamento bipartido (Kuhn) com
 * ordem aleatória (CSPRNG), então acha solução sempre que existir uma.
 */
final class Drawer
{
    /**
     * @param int[] $ids
     * @param array<int,int[]> $forbidden  quem dá => quem não pode receber
     * @return array<int,int>|null  quem dá => quem recebe; null se impossível
     */
    public static function draw(array $ids, array $forbidden = []): ?array
    {
        $ids = array_values(array_unique($ids));
        if (count($ids) < 2) return null;

        $candidates = [];
        foreach ($ids as $g) {
            $c = array_values(array_diff($ids, [$g], $forbidden[$g] ?? []));
            $candidates[$g] = self::shuffle($c);
        }

        $match = []; // receptor => doador
        foreach (self::shuffle($ids) as $giver) {
            $seen = [];
            if (!self::augment($giver, $candidates, $match, $seen)) return null;
        }

        $result = [];
        foreach ($match as $receiver => $giver) $result[$giver] = $receiver;
        return $result;
    }

    private static function augment(int $g, array $cand, array &$match, array &$seen): bool
    {
        foreach ($cand[$g] as $r) {
            if (isset($seen[$r])) continue;
            $seen[$r] = true;
            if (!isset($match[$r]) || self::augment($match[$r], $cand, $match, $seen)) {
                $match[$r] = $g;
                return true;
            }
        }
        return false;
    }

    /** Fisher-Yates com random_int. */
    private static function shuffle(array $a): array
    {
        for ($i = count($a) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
        }
        return $a;
    }
}
