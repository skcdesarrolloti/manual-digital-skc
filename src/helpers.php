<?php

declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Texto del manual: escapa HTML y convierte **negrita** y `código`. */
function txt(?string $s): string
{
    $h = e($s);
    $h = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $h) ?? $h;
    $h = preg_replace('/`([^`]+)`/', '<code>$1</code>', $h) ?? $h;

    return nl2br($h, false);
}

function url(array $params = []): string
{
    $params = array_filter($params, fn ($v) => $v !== null && $v !== '');

    return $params ? 'index.php?' . http_build_query($params) : 'index.php';
}

function icon(string $name, string $class = ''): string
{
    $name = preg_match('/^[a-z0-9_]+$/', $name) ? $name : 'article';

    return '<span class="material-symbols-outlined ' . e($class) . '" aria-hidden="true">' . $name . '</span>';
}

function fecha_larga(string $ymd): string
{
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($ymd);
    if ($t === false) {
        return $ymd;
    }

    return (int) date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . ' de ' . date('Y', $t);
}

/** "hace 3 días", "hoy"… para marcar lo nuevo. */
function hace(string $ymd): string
{
    $d = (int) floor((strtotime(date('Y-m-d')) - strtotime($ymd)) / 86400);

    return match (true) {
        $d <= 0 => 'hoy',
        $d === 1 => 'ayer',
        $d < 30 => "hace $d días",
        $d < 60 => 'hace un mes',
        default => 'hace ' . intdiv($d, 30) . ' meses',
    };
}

function es_reciente(?string $ymd, int $dias = 15): bool
{
    return $ymd !== null && strtotime($ymd) >= strtotime("-$dias days", strtotime(date('Y-m-d')));
}

const TIPOS_CAMBIO = [
    'nuevo' => ['Nuevo', 'new_releases'],
    'mejora' => ['Mejora', 'auto_awesome'],
    'correccion' => ['Corrección', 'build'],
];
