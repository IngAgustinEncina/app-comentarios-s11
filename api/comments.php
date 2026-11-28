<?php

declare(strict_types=1);

require __DIR__ . '/../config/db.php';
require __DIR__ . '/../config/sanitize.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'] ?? '';

try {
    $pdo = createPdo();

    if ($method === 'GET') {
        $postId = filter_input(INPUT_GET, 'post_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($postId === false || $postId === null) {
            http_response_code(400);
            echo json_encode(['error' => 'post_id debe ser un entero positivo']);
            return;
        }

        $statement = $pdo->prepare(
            'SELECT id, post_id, author, body, created_at FROM comments WHERE post_id = :post_id ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([':post_id' => $postId]);

        $comments = [];
        foreach ($statement->fetchAll() as $row) {
            $comments[] = [
                'id' => (int) $row['id'],
                'post_id' => (int) $row['post_id'],
                'author' => sanitize_output((string) $row['author']),
                'body' => sanitize_output((string) $row['body']),
                'created_at' => $row['created_at'],
            ];
        }

        echo json_encode(['comments' => $comments], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return;
    }

    if ($method === 'POST') {
        $postId = filter_var($_POST['post_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        $author = trim((string) ($_POST['author'] ?? ''));
        $body = trim((string) ($_POST['body'] ?? ''));

        if ($postId === false || $author === '' || $body === '') {
            http_response_code(400);
            echo json_encode(['error' => 'post_id, author y body son obligatorios y post_id debe ser positivo']);
            return;
        }

        $statement = $pdo->prepare(
            'INSERT INTO comments (post_id, author, body) VALUES (:post_id, :author, :body)'
        );
        $statement->execute([
            ':post_id' => $postId,
            ':author' => $author,
            ':body' => $body,
        ]);

        http_response_code(201);
        echo json_encode(['id' => (int) $pdo->lastInsertId()]);
        return;
    }

    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'Metodo no permitido']);
} catch (PDOException $exception) {
    http_response_code(500);
    echo json_encode(['error' => 'Error de base de datos']);
}
