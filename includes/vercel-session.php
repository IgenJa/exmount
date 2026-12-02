<?php
if (!defined('EXMOUNT_VERCEL')) { http_response_code(404); exit; }

final class VercelSession implements SessionHandlerInterface
{
    private ?string $lock = null;

    public function __construct(private PDO $pdo) {}
    public function open(string $path, string $name): bool { return true; }

    public function close(): bool
    {
        if ($this->lock !== null) {
            $this->pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$this->lock]);
            $this->lock = null;
        }
        return true;
    }

    public function read(string $id): string|false
    {
        $key = hash('sha256', cfg('db_name') . ':' . $id);
        $lock = $this->pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lock->execute([$key]);
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('A munkamenet éppen foglalt.');
        }
        $this->lock = $key;
        $query = $this->pdo->prepare('SELECT data FROM vercel_sessions WHERE id = ? AND expires_at > UNIX_TIMESTAMP()');
        $query->execute([$id]);
        return (string) $query->fetchColumn();
    }

    public function write(string $id, string $data): bool
    {
        $sql = 'INSERT INTO vercel_sessions (id, data, expires_at) VALUES (?, ?, UNIX_TIMESTAMP() + 28800)
                ON DUPLICATE KEY UPDATE data = VALUES(data), expires_at = VALUES(expires_at)';
        return $this->pdo->prepare($sql)->execute([$id, $data]);
    }

    public function destroy(string $id): bool
    {
        return $this->pdo->prepare('DELETE FROM vercel_sessions WHERE id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        return $this->pdo->exec('DELETE FROM vercel_sessions WHERE expires_at <= UNIX_TIMESTAMP()');
    }
}
