<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!is_post()) {
    http_response_code(405);
    exit('{}');
}
require_csrf();

$game = isset($_SESSION['game_id']) ? Repo::game(db(), (int) $_SESSION['game_id']) : null;
if ($game === null) {
    http_response_code(409);
    exit(json_encode(['status' => 'gone']));
}

$action = (string) ($_POST['action'] ?? '');
$result = ['outcome' => 'ignored'];

if ($action === 'flip') {
    [$game, $result] = Repo::flip(db(), $game, (int) ($_POST['pos'] ?? -1));
} elseif ($action === 'timeout') {
    $game = Repo::timeOut(db(), $game);
} elseif ($action === 'abandon') {
    Repo::abandon(db(), $game);
    exit(json_encode(['status' => 'abandoned']));
}

$response = [
    'outcome'   => $result['outcome'],
    'positions' => $result['positions'] ?? [],
    'status'    => $game['status'],
    'errors'    => $game['state']['errors'],
    'found'     => count($game['state']['matched']),
    'streak'    => $game['state']['streak'] ?? 0,
];
if (isset($result['pair'])) {
    $card = Repo::cardsByIds(db(), [$result['pair']])[$result['pair']];
    $response['card'] = [
        'title' => $card['title'],
        'fact'  => $card['fact'],
        'face'  => card_face_html($card),
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
