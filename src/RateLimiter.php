<?php

declare(strict_types=1);

/** Límite de intentos fallidos de inicio de sesión, guardado en archivos (como en los paneles). */
final class RateLimiter
{
    public function __construct(private readonly string $dir)
    {
    }

    /** Segundos que faltan para poder intentar de nuevo (0 = puede intentar). */
    public function retryAfter(string $key, int $max, int $window): int
    {
        $hits = $this->hits($key, $window);

        return count($hits) >= $max ? max(1, $hits[0] + $window - time()) : 0;
    }

    public function consume(string $key, int $window): void
    {
        $hits = $this->hits($key, $window);
        $hits[] = time();
        if (is_dir($this->dir) || @mkdir($this->dir, 0750, true)) {
            @file_put_contents($this->file($key), json_encode($hits), LOCK_EX);
        }
    }

    public function clear(string $key): void
    {
        @unlink($this->file($key));
    }

    /** @return list<int> */
    private function hits(string $key, int $window): array
    {
        $raw = @file_get_contents($this->file($key));
        $list = is_string($raw) ? json_decode($raw, true) : [];
        $since = time() - $window;

        return array_values(array_filter(is_array($list) ? array_map('intval', $list) : [], fn (int $t) => $t > $since));
    }

    private function file(string $key): string
    {
        return $this->dir . '/' . hash('sha256', $key) . '.json';
    }
}
