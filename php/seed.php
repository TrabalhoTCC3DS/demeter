<?php
// Cria o banco e carrega DADOS DE DEMONSTRAÇÃO (fictícios).
// Uso:  php php/seed.php           -> cria o banco se não existir e popula se estiver vazio
//       php php/seed.php --reset   -> apaga o banco e recria do zero
require_once __DIR__ . '/services.php';

if (in_array('--reset', $argv ?? [], true)) {
    $removed = false;
    foreach (['', '-wal', '-shm'] as $suffix) if (file_exists(DB_FILE . $suffix)) { unlink(DB_FILE . $suffix); $removed = true; }
    if ($removed) echo "Banco anterior removido.\n";
}
setup_database();

if ((int)fetch_one('SELECT COUNT(*) c FROM users')['c'] > 0) {
    echo "Banco já possui dados em " . realpath(DB_FILE) . " (use --reset para recriar).\n";
    exit(0);
}

const DEMO_PASSWORD = 'Demeter@2026';
$region = fn(string $name) => (int)fetch_one('SELECT id FROM regions WHERE name = ?', [$name])['id'];

// Cria a conta já ativa (dados fictícios para demonstração).
function seed_user(string $role, string $name, string $resp, string $email, string $phone, string $address, int $regionId, string $status = 'ATIVO', ?string $cnpj = null): array {
    db()->prepare('INSERT INTO users (uuid, code, name, responsible, email, password_hash, role, status, phone, document, address, region_id, privacy_accepted_at, good_practices_declared_at, created_at, updated_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([uuid4(), next_code('USR'), $name, $resp, $email, password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), $role, $status, $phone, $cnpj, $address,
            $regionId ?: null, now(), $role === 'ADMIN' ? null : now(), now(), now()]);
    $id = (int)db()->lastInsertId();
    audit(null, 'SEED_CONTA_DEMO', 'user', $id, null, ['perfil' => $role]);
    return find_user($id);
}

$admin = seed_user('ADMIN', 'Administração Deméter', 'Equipe TCC (demo)', 'admin@demeter.com', '(11) 3000-0000', 'Etec Prof. Camargo Aranha (demo)', $region('Mooca'));
$doador = seed_user('DOADOR', 'Restaurante Sabor da Vila (demo)', 'Marina Costa', 'doador@demeter.com', '(11) 98888-1001', 'Rua Exemplo das Flores, 120 - Vila Mariana (fictício)', $region('Vila Mariana'), 'ATIVO', '00.000.000/0001-01');
$doador2 = seed_user('DOADOR', 'Padaria Pão Nosso (demo)', 'Carlos Lima', 'doador2@demeter.com', '(11) 98888-1002', 'Av. Exemplo Paes de Barros, 300 - Mooca (fictício)', $region('Mooca'), 'ATIVO', '00.000.000/0002-02');
$ong = seed_user('ONG', 'Associação Mãos que Alimentam (demo)', 'Ana Souza', 'ong@demeter.com', '(11) 97777-2001', 'Rua Exemplo da Glória, 45 - Liberdade (fictício)', $region('Liberdade'), 'ATIVO', '00.000.000/0003-03');
$ong2 = seed_user('ONG', 'Instituto Semear (demo)', 'João Pereira', 'ong2@demeter.com', '(11) 97777-2002', 'Rua Exemplo Tuiuti, 800 - Tatuapé (fictício)', $region('Tatuapé'), 'ATIVO', '00.000.000/0004-04');
seed_user('ONG', 'Coletivo Prato Cheio (demo)', 'Beatriz Ramos', 'pendente@demeter.com', '(11) 97777-2003', 'Rua Exemplo, 10 - Penha (fictício)', $region('Penha'), 'PENDENTE', '00.000.000/0005-05');
notify_admins('CONTA_PENDENTE', 'Nova conta aguardando habilitação: Coletivo Prato Cheio (demo) (ONG receptora).', 'index.php?view=admin-users&status=PENDENTE');

$dt = fn(string $rel) => date('Y-m-d\TH:i', strtotime($rel));
$base = ['eligibility' => '1'];

// Ofertas disponíveis
$o1 = create_offer($doador, $base + ['title' => 'Marmitas de arroz, feijão e legumes', 'category' => 'Refeições prontas',
    'description' => 'Refeições do almoço preparadas hoje, porcionadas em embalagens descartáveis lacradas. Mantidas em refrigeração.',
    'quantity' => '40', 'unit' => 'porções', 'conservation' => 'REFRIGERADO', 'allergens' => 'Pode conter traços de glúten',
    'storage_instructions' => 'Manter refrigerado (0 °C a 5 °C) até o consumo; transportar em caixa térmica; reaquecer até ferver; consumir em até 24 h.',
    'prepared_at' => $dt('-2 hours'), 'expires_at' => $dt('+2 days'), 'pickup_start' => $dt('+10 minutes'), 'pickup_end' => $dt('+1 day 20:00'),
    'pickup_address' => 'Rua Exemplo das Flores, 120 - fundos (fictício)', 'region_id' => $region('Vila Mariana')]);
$o2 = create_offer($doador, $base + ['title' => 'Cestas de hortifrúti', 'category' => 'Hortifrúti',
    'description' => 'Frutas e verduras fora do padrão estético, em boas condições para consumo.',
    'quantity' => '15', 'unit' => 'cestas', 'conservation' => 'AMBIENTE', 'expires_at' => $dt('+5 days'),
    'pickup_start' => $dt('+10 minutes'), 'pickup_end' => $dt('+3 days 18:00'), 'pickup_address' => 'Rua Exemplo das Flores, 120 (fictício)', 'region_id' => $region('Vila Mariana')]);
create_offer($doador, $base + ['title' => 'Arroz tipo 1 (pacotes de 5 kg)', 'category' => 'Mercearia (não perecíveis)',
    'description' => 'Pacotes lacrados com embalagem levemente amassada.', 'quantity' => '20', 'unit' => 'pacotes', 'conservation' => 'AMBIENTE',
    'expires_at' => $dt('+60 days'), 'pickup_start' => $dt('+10 minutes'), 'pickup_end' => $dt('+7 days 17:00'),
    'pickup_address' => 'Rua Exemplo das Flores, 120 (fictício)', 'region_id' => $region('Vila Mariana')]);
create_offer($doador2, $base + ['title' => 'Pães franceses e de forma do dia', 'category' => 'Panificação',
    'description' => 'Produção do dia anterior, embalada em sacos plásticos.', 'quantity' => '25', 'unit' => 'kg', 'conservation' => 'AMBIENTE',
    'allergens' => 'Glúten', 'expires_at' => $dt('+2 days'), 'pickup_start' => $dt('+10 minutes'), 'pickup_end' => $dt('+1 day 12:00'),
    'pickup_address' => 'Av. Exemplo Paes de Barros, 300 (fictício)', 'region_id' => $region('Mooca')]);
create_offer($doador2, $base + ['title' => 'Iogurtes de morango (170 g)', 'category' => 'Laticínios',
    'description' => 'Iogurtes dentro da validade, mantidos em câmara fria.', 'quantity' => '60', 'unit' => 'unidades', 'conservation' => 'REFRIGERADO',
    'storage_instructions' => 'Manter refrigerado; não deixar fora da geladeira por mais de 30 minutos durante o transporte.',
    'allergens' => 'Lactose', 'expires_at' => $dt('+4 days'), 'pickup_start' => $dt('+10 minutes'), 'pickup_end' => $dt('+2 days 18:00'),
    'pickup_address' => 'Av. Exemplo Paes de Barros, 300 (fictício)', 'region_id' => $region('Mooca')]);

// Solicitação pendente (para demonstrar aprovação/recusa)
request_offer($ong2, $o2, 'Podemos retirar amanhã pela manhã.');

// Uma doação concluída de ponta a ponta, executada pelas mesmas regras do sistema
$o6 = create_offer($doador2, $base + ['title' => 'Bolos e salgados', 'category' => 'Panificação',
    'description' => 'Bolos simples e salgados assados do dia.', 'quantity' => '30', 'unit' => 'unidades', 'conservation' => 'AMBIENTE',
    'allergens' => 'Glúten, ovos, lactose', 'expires_at' => $dt('+1 day'), 'pickup_start' => $dt('+5 minutes'), 'pickup_end' => $dt('+20 hours'),
    'pickup_address' => 'Av. Exemplo Paes de Barros, 300 (fictício)', 'region_id' => $region('Mooca')]);
$r6 = request_offer($ong2, $o6, 'Retiramos hoje no fim da tarde.');
approve_request($doador2, $r6);
register_pickup($doador2, $o6);
confirm_receipt(find_user($ong2['id']), $o6, 30, 'Recebido em boas condições.', 'João Pereira', 'CONFORME');

// Uma oferta que expirou sem retirada (prazo deslocado para o passado e expiração automática aplicada)
$o7 = create_offer($doador, $base + ['title' => 'Sopa de legumes', 'category' => 'Refeições prontas',
    'description' => 'Sopa preparada no jantar, em potes de 500 ml.', 'quantity' => '12', 'unit' => 'porções', 'conservation' => 'REFRIGERADO', 'prepared_at' => $dt('-1 hour'),
    'storage_instructions' => 'Manter refrigerado e reaquecer até ferver antes de servir.',
    'expires_at' => $dt('+1 day'), 'pickup_start' => $dt('+5 minutes'), 'pickup_end' => $dt('+6 hours'),
    'pickup_address' => 'Rua Exemplo das Flores, 120 (fictício)', 'region_id' => $region('Vila Mariana')]);
db()->prepare('UPDATE offers SET created_at = ?, pickup_start = ?, pickup_end = ?, expires_at = ? WHERE id = ?')
    ->execute([date('Y-m-d H:i:s', strtotime('-2 days')), date('Y-m-d H:i:s', strtotime('-2 days')), date('Y-m-d H:i:s', strtotime('-1 day')), date('Y-m-d H:i:s', strtotime('-12 hours')), $o7]);
expire_offers();

echo "Banco criado em " . realpath(DB_FILE) . "\n";
echo "Contas de demonstração (senha " . DEMO_PASSWORD . "):\n";
foreach (fetch_all('SELECT email, role, status FROM users ORDER BY id') as $u) echo "  - {$u['email']} ({$u['role']}, {$u['status']})\n";
