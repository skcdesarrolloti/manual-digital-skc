<?php

declare(strict_types=1);

/** Buscador del manual: sin tildes ni mayúsculas, puntúa título > tareas > resumen > texto. */
final class Search
{
    public function __construct(private readonly Manual $manual)
    {
    }

    public static function norm(string $s): string
    {
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return preg_replace('/\s+/', ' ', $s) ?? $s;
    }

    /** @return list<array<string, mixed>> */
    public function run(string $q, int $limit = 30): array
    {
        $q = trim(self::norm($q));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $stop = ['de', 'la', 'el', 'los', 'las', 'un', 'una', 'y', 'o', 'a', 'en', 'para', 'por', 'como', 'con', 'que', 'se', 'mi', 'mis', 'del', 'al', 'lo', 'su', 'sus', 'es', 'hago', 'hacer', 'puedo'];
        $words = array_values(array_filter(explode(' ', $q), fn ($w) => mb_strlen($w) > 1 && !in_array($w, $stop, true)));
        if (!$words) {
            $words = [$q];
        }

        $results = [];
        foreach ($this->manual->searchIndex() as $row) {
            $titulo = self::norm($row['titulo']);
            $tareas = self::norm(preg_replace('/ #(paso|pregunta)-\d+/', '', $row['tareas']) ?? '');
            $resumen = self::norm($row['resumen'] . ' ' . $row['ruta']);
            $texto = self::norm($row['texto']);
            $score = 0;
            $hits = 0;
            foreach ($words as $w) {
                $stem = mb_strlen($w) > 5 ? mb_substr($w, 0, -2) : $w;
                $s = 0;
                if (str_contains($titulo, $stem)) {
                    $s += 30;
                }
                if (str_contains($tareas, $stem)) {
                    $s += 12;
                }
                if (str_contains($resumen, $stem)) {
                    $s += 6;
                }
                $s += min(10, substr_count($texto, $stem));
                if ($s > 0) {
                    $hits++;
                }
                $score += $s;
            }
            if ($hits === 0) {
                continue;
            }
            if (str_contains($titulo, $q)) {
                $score += 40;
            }
            if (str_contains($texto, $q)) {
                $score += 15;
            }
            $score *= $hits / count($words);
            $row['score'] = $score;
            [$row['tareaCoincide'], $row['ancla']] = $this->bestTask($row['tareas'], $words);
            unset($row['tareas']);
            unset($row['texto']);
            $results[] = $row;
        }
        usort($results, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($results, 0, $limit);
    }

    /**
     * Gestión o pregunta del módulo que más coincide con la búsqueda.
     *
     * @param list<string> $words
     * @return array{0: string, 1: string} [título, ancla sin #]
     */
    private function bestTask(string $tareas, array $words): array
    {
        $best = ['', ''];
        $bestN = 0;
        foreach (explode(' | ', $tareas) as $item) {
            if (!preg_match('/^(.*) #((?:paso|pregunta)-\d+)$/s', $item, $mm) || $mm[1] === '') {
                continue;
            }
            [, $t, $ancla] = $mm;
            $n = 0;
            $nt = self::norm($t);
            foreach ($words as $w) {
                if (str_contains($nt, mb_strlen($w) > 5 ? mb_substr($w, 0, -2) : $w)) {
                    $n++;
                }
            }
            // A igual coincidencia gana la primera (las gestiones van antes que las preguntas).
            if ($n > $bestN) {
                $best = [$t, $ancla];
                $bestN = $n;
            }
        }

        return $best;
    }
}
