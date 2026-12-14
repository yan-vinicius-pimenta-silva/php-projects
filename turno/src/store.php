<?php
declare(strict_types=1);

function openDatabase(): PDO
{
    $directory = dirname(__DIR__) . '/data';
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('O diretório de dados está indisponível.');
    }

    $database = new PDO('sqlite:' . $directory . '/turno.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $database->exec('PRAGMA foreign_keys = ON');
    $database->exec('PRAGMA busy_timeout = 4000');
    $database->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS tickets (
            id INTEGER PRIMARY KEY,
            owner_id INTEGER NOT NULL REFERENCES users(id),
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            priority TEXT NOT NULL CHECK (priority IN ('normal', 'high', 'urgent')),
            status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'working', 'closed')),
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );
        CREATE INDEX IF NOT EXISTS tickets_by_owner ON tickets(owner_id, status, id);
        SQL);
    return $database;
}

function ticketCounts(PDO $database, int $owner): array
{
    $query = $database->prepare('SELECT status, COUNT(*) AS total FROM tickets WHERE owner_id = ? GROUP BY status');
    $query->execute([$owner]);
    $counts = ['open' => 0, 'working' => 0, 'closed' => 0];
    foreach ($query as $row) {
        $counts[$row['status']] = (int) $row['total'];
    }
    return $counts;
}

function findTickets(PDO $database, int $owner, string $filter, string $search): array
{
    $conditions = ['owner_id = ?'];
    $parameters = [$owner];
    if ($filter !== 'all') {
        $conditions[] = 'status = ?';
        $parameters[] = $filter;
    }
    if ($search !== '') {
        $needle = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions[] = "(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')";
        array_push($parameters, $needle, $needle);
    }
    $where = implode(' AND ', $conditions);
    $query = $database->prepare(<<<SQL
        SELECT id, title, description, priority, status, created_at FROM tickets
        WHERE $where
        ORDER BY CASE status WHEN 'closed' THEN 1 ELSE 0 END,
                 CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 ELSE 2 END,
                 id DESC
        SQL);
    $query->execute($parameters);
    return $query->fetchAll();
}
