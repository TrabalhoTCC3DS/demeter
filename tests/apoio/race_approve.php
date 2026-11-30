<?php
// Auxiliar do teste de concorrência (tests/e2e_test.py).
//   php tests/apoio/race_approve.php prepare            -> cria oferta + 2 solicitações; imprime "oferta req1 req2"
//   php tests/apoio/race_approve.php approve ID INSTANTE -> espera até INSTANTE (unix) e tenta aprovar; imprime OK ou FALHA
require __DIR__ . '/../../php/services.php';
setup_database();
$user = fn($email) => fetch_one('SELECT * FROM users WHERE email = ?', [$email]);
if ($argv[1] === 'prepare') {
    $f = fn($rel) => date('Y-m-d\TH:i', strtotime($rel));
    $id = create_offer($user('doador@demeter.com'), ['title' => 'Corrida ' . uniqid(), 'category' => 'Hortifrúti', 'description' => 'Teste de concorrência',
        'quantity' => 5, 'unit' => 'kg', 'conservation' => 'AMBIENTE', 'expires_at' => $f('+2 days'), 'pickup_start' => $f('+1 minute'),
        'pickup_end' => $f('+1 day'), 'pickup_address' => 'Rua Corrida, 1', 'region_id' => 1, 'eligibility' => 1]);
    echo $id, ' ', request_offer($user('ong@demeter.com'), $id), ' ', request_offer($user('ong2@demeter.com'), $id), "\n";
    exit;
}
$at = (float)$argv[3];
while (microtime(true) < $at) usleep(200);
try { approve_request($user('doador@demeter.com'), (int)$argv[2]); echo "OK\n"; }
catch (AppError $e) { echo "FALHA\n"; }
