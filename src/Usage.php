<?php
declare(strict_types=1);

namespace Net2ftp;

/**
 * Consumption per day, per IP address (n2f_usage_ip) and per FTP/SSH/S3 server (n2f_usage_server),
 * and the daily limits checked against them before every action.
 *
 * Each request adds its numbers with one "insert or add" statement per table at the end of the request,
 * so checking a limit is a single primary-key lookup however big the access log grows.
 * Without a database (or before sql/upgrade-2.3.sql has been run) consumption is not counted and the daily
 * limits are not applied; the file-based rate limiter (Limiter) still protects the server.
 */
final class Usage
{
    public const SHARES = '(share links)';

    /** @var array{ip:string,server:string,requests:int,logins:int,bytes:int,ms:int,errors:int,refused:int}|null */
    private static ?array $pending = null;
    private static float $t0 = 0.0;
    private static bool $tablesMissing = false;

    private static function limit(string $key, int $default): int
    {
        return (int)(((array)App::cfg('daily_limits', []))[$key] ?? $default);
    }

    /** Start counting a request. $server may be set later with server(). */
    public static function begin(string $server = ''): void
    {
        self::$t0 = microtime(true);
        self::$pending = ['ip' => App::clientIp(), 'server' => $server, 'requests' => 1, 'logins' => 0,
            'bytes' => 0, 'ms' => 0, 'errors' => 0, 'refused' => 0];
        register_shutdown_function([self::class, 'flush']);
    }

    public static function server(string $server): void
    {
        if (self::$pending !== null) {
            self::$pending['server'] = strtolower($server);
        }
    }

    public static function add(string $what, int $n = 1): void
    {
        if (self::$pending !== null && isset(self::$pending[$what])) {
            self::$pending[$what] += max(0, $n);
        }
    }

    /** Write the request's numbers (called automatically at the end of the request). */
    public static function flush(): void
    {
        if (self::$pending === null || self::$tablesMissing) {
            return;
        }
        $p = self::$pending;
        self::$pending = null;
        $p['ms'] = (int)round((microtime(true) - self::$t0) * 1000);
        $pdo = Db::get();
        if (!$pdo || !App::cfg('log_enabled', true)) {
            return;
        }
        $day = date('Y-m-d');
        $cols = ['requests', 'logins', 'bytes', 'ms', 'errors', 'refused'];
        try {
            foreach (['n2f_usage_ip' => ['ip', $p['ip']], 'n2f_usage_server' => ['server', $p['server']]] as $table => [$col, $key]) {
                if ($key === '') {
                    continue;
                }
                $vals = array_map(static fn($c) => $p[$c], $cols);
                if (Db::isMysql()) {
                    $sql = "INSERT INTO $table (day, $col, " . implode(', ', $cols) . ') VALUES (?, ?' . str_repeat(', ?', count($cols)) . ')'
                        . ' ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(static fn($c) => "$c = $c + VALUES($c)", $cols));
                } else {
                    $sql = "INSERT INTO $table (day, $col, " . implode(', ', $cols) . ') VALUES (?, ?' . str_repeat(', ?', count($cols)) . ')'
                        . " ON CONFLICT(day, $col) DO UPDATE SET " . implode(', ', array_map(static fn($c) => "$c = $c + excluded.$c", $cols));
                }
                $pdo->prepare($sql)->execute(array_merge([$day, mb_substr($key, 0, $col === 'ip' ? 45 : 255)], $vals));
            }
        } catch (\Throwable $e) {
            self::missing($e);
        }
    }

    /**
     * Refuse the request when today's consumption of this IP or server is over the daily limit.
     * Throws UserError 429 (and records a security event once per day and key).
     */
    public static function check(string $server = ''): void
    {
        $pdo = Db::get();
        if (!$pdo || self::$tablesMissing) {
            return;
        }
        $day = date('Y-m-d');
        $checks = [
            ['n2f_usage_ip', 'ip', App::clientIp(), self::limit('ip_bytes', 2 << 30), self::limit('ip_seconds', 3600), 'your address'],
            ['n2f_usage_server', 'server', strtolower($server), self::limit('server_bytes', 10 << 30), self::limit('server_seconds', 14400), 'this server'],
        ];
        try {
            foreach ($checks as [$table, $col, $key, $maxBytes, $maxSeconds, $who]) {
                if ($key === '' || ($maxBytes <= 0 && $maxSeconds <= 0)) {
                    continue;
                }
                $st = $pdo->prepare("SELECT bytes, ms FROM $table WHERE day = ? AND $col = ?");
                $st->execute([$day, $key]);
                $row = $st->fetch();
                if (!$row) {
                    continue;
                }
                $overBytes = $maxBytes > 0 && (int)$row['bytes'] >= $maxBytes;
                $overTime = $maxSeconds > 0 && (int)$row['ms'] >= $maxSeconds * 1000;
                if ($overBytes || $overTime) {
                    if (Limiter::hit('daily-limit-event:' . $col . ':' . $key . ':' . $day, 86400, 1)) {
                        SecurityLog::event('daily-limit', 'warning', ($col === 'ip' ? 'IP' : 'Server') . " $key reached the daily limit: "
                            . FileOps::human((int)$row['bytes']) . ', ' . round($row['ms'] / 60000) . ' min server time', $col === 'server' ? $key : '');
                    }
                    $what = $overBytes ? I18n::t('data transfer ({size})', ['size' => FileOps::human($maxBytes)])
                        : I18n::t('server time ({min} minutes)', ['min' => (int)round($maxSeconds / 60)]);
                    if ($col === 'ip') {
                        throw new UserError('Your address has reached today’s limit for {what}. The limit is reset at midnight (server time).', 429, ['what' => $what]);
                    }
                    throw new UserError('This server has reached today’s limit for {what} on this site. The limit is reset at midnight (server time).', 429, ['what' => $what]);
                }
            }
        } catch (UserError $e) {
            throw $e;
        } catch (\Throwable $e) {
            self::missing($e);
        }
    }

    /** Today's consumption of one IP (for the admin page and tests). */
    public static function today(string $col, string $key): array
    {
        $pdo = Db::get();
        if (!$pdo) {
            return [];
        }
        try {
            $table = $col === 'ip' ? 'n2f_usage_ip' : 'n2f_usage_server';
            $st = $pdo->prepare("SELECT * FROM $table WHERE day = ? AND " . ($col === 'ip' ? 'ip' : 'server') . ' = ?');
            $st->execute([date('Y-m-d'), $key]);
            return $st->fetch() ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    public static function limits(): array
    {
        return ['ip_bytes' => self::limit('ip_bytes', 2 << 30), 'ip_seconds' => self::limit('ip_seconds', 3600),
            'server_bytes' => self::limit('server_bytes', 10 << 30), 'server_seconds' => self::limit('server_seconds', 14400)];
    }

    /** A missing table (database not upgraded yet) disables the feature for this request, logged once. */
    private static function missing(\Throwable $e): void
    {
        self::$tablesMissing = true;
        static $logged = false;
        if (!$logged) {
            $logged = true;
            error_log('net2ftp: consumption log unavailable (run sql/upgrade-2.3.sql and sql/schema.sql?): ' . $e->getMessage());
        }
    }
}
