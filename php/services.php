<?php
/**
 * REGRAS DE NEGÓCIO do Deméter (o "coração" do sistema).
 *
 * Seções: utilitários · expiração · contas · ofertas · solicitações e recebimento · incidentes ·
 * notificações · consultas e relatórios.
 */
// Regras de negócio do Deméter.
// Todas as operações que mudam estado passam por aqui (as telas apenas chamam
// estas funções). Cada função valida o perfil do usuário, o estado atual do
// registro e grava auditoria e notificações.

require_once __DIR__ . '/config.php';

/** Erro de regra de negócio: mensagem pode ser exibida ao usuário. */
class AppError extends RuntimeException {}

const CATEGORIES = ['Refeições prontas', 'Hortifrúti', 'Panificação', 'Laticínios', 'Carnes e proteínas',
    'Mercearia (não perecíveis)', 'Bebidas', 'Outros'];
const UNITS = ['kg', 'unidades', 'porções', 'litros', 'cestas', 'caixas', 'pacotes'];
const CONSERVATION = ['AMBIENTE' => 'Temperatura ambiente', 'REFRIGERADO' => 'Refrigerado', 'CONGELADO' => 'Congelado'];
const ROLES = ['DOADOR' => 'Doador', 'ONG' => 'ONG receptora', 'ADMIN' => 'Administrador'];
const CONDITION_CHECK = ['CONFORME' => 'Conforme: embalagem, temperatura e aparência adequadas', 'RESSALVA' => 'Com ressalvas (descritas nas observações)'];
// Categorias/conservações em que a data de produção e as instruções de armazenamento são exigidas
// (alimentos preparados e muito perecíveis — orientação de boas práticas levantada na entrevista com profissional da área).
const PERISHABLE_CATEGORIES = ['Refeições prontas', 'Laticínios', 'Carnes e proteínas'];
const INCIDENT_TYPES = ['SANITARIO' => 'Sanitário', 'LOGISTICO' => 'Logístico', 'CADASTRAL' => 'Cadastral',
    'DADOS_PESSOAIS' => 'Dados pessoais (LGPD)', 'OUTRO' => 'Outro'];

// ---------------------------------------------------------------- utilitários

/** Data e hora atuais no formato gravado no banco (fuso de São Paulo). */
function now(): string { return date('Y-m-d H:i:s'); }

/** Identificador único universal (UUID versão 4) gravado em cada registro, além do código público. */
function uuid4(): string {
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

/** Gera código público sequencial sem dados pessoais. Ex.: DOA-2026-000001 */
function next_code(string $prefix): string {
    $year = date('Y');
    $name = $prefix . '-' . $year;
    // Compatível com versões antigas do SQLite (sem UPSERT/RETURNING). Chamado dentro de transação.
    db()->prepare('INSERT OR IGNORE INTO counters (name, value) VALUES (?, 0)')->execute([$name]);
    db()->prepare('UPDATE counters SET value = value + 1 WHERE name = ?')->execute([$name]);
    $value = (int)fetch_one('SELECT value FROM counters WHERE name = ?', [$name])['value'];
    return sprintf('%s-%s-%06d', $prefix, $year, $value);
}

/** Converte data digitada (datetime-local ou date) para o formato do banco. */
function parse_dt(?string $value): ?string {
    $value = trim((string)$value);
    if ($value === '') return null;
    foreach (['Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i:s'] as $format) {
        $dt = DateTime::createFromFormat($format, $value);
        if ($dt && $dt->format($format) === $value) return $dt->format('Y-m-d H:i:s');
    }
    return null;
}

/** Executa $fn dentro de uma transação BEGIN IMMEDIATE (trava de escrita). */
function tx(callable $fn) {
    static $depth = 0;
    if ($depth > 0) { $depth++; try { return $fn(); } finally { $depth--; } }
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    $depth = 1;
    try {
        $result = $fn();
        $pdo->exec('COMMIT');
        return $result;
    } catch (Throwable $e) {
        try { $pdo->exec('ROLLBACK'); } catch (Throwable $ignored) {}
        throw $e;
    } finally {
        $depth = 0;
    }
}

/** Endereço IP de quem fez a requisição, registrado na auditoria ("cli" quando roda pelo terminal). */
function client_ip(): ?string { return $_SERVER['REMOTE_ADDR'] ?? 'cli'; }

/**
 * Grava um evento na auditoria (RN06). A tabela audit_log não aceita alteração nem exclusão:
 * gatilhos do banco bloqueiam UPDATE e DELETE.
 */
function audit(?int $actorId, string $action, string $entity, ?int $entityId = null, ?int $offerId = null,
               $details = null, string $result = 'SUCESSO'): void {
    $stmt = db()->prepare('INSERT INTO audit_log (actor_id, action, entity, entity_id, offer_id, result, details, ip, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$actorId, $action, $entity, $entityId, $offerId, $result,
        is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : $details, client_ip(), now()]);
}

/** Cria uma notificação interna para um usuário (aparece no sino e na tela de notificações). */
function notify(int $userId, string $type, string $message, ?string $link = null): void {
    db()->prepare('INSERT INTO notifications (user_id, type, message, link, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $type, $message, $link, now()]);
}

/** Envia a mesma notificação para todos os administradores ativos. */
function notify_admins(string $type, string $message, ?string $link = null): void {
    foreach (db()->query("SELECT id FROM users WHERE role = 'ADMIN' AND status = 'ATIVO'")->fetchAll() as $a) {
        notify((int)$a['id'], $type, $message, $link);
    }
}

/** Executa uma consulta com parâmetros (prepared statement) e devolve a primeira linha ou null. */
function fetch_one(string $sql, array $params = []): ?array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    $stmt->closeCursor();
    return $row ?: null;
}

/** Executa uma consulta com parâmetros (prepared statement) e devolve todas as linhas. */
function fetch_all(string $sql, array $params = []): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Busca um usuário pelo id. */
function find_user(int $id): ?array { return fetch_one('SELECT * FROM users WHERE id = ?', [$id]); }
/** Busca uma oferta pelo id. */
function find_offer(int $id): ?array { return fetch_one('SELECT * FROM offers WHERE id = ?', [$id]); }
/** Busca uma solicitação pelo id. */
function find_request(int $id): ?array { return fetch_one('SELECT * FROM requests WHERE id = ?', [$id]); }

/**
 * Autorização por perfil: a conta precisa estar ativa e ter um dos perfis permitidos.
 * Tentativas negadas ficam registradas na auditoria.
 */
function require_role(array $actor, array $roles): void {
    if ($actor['status'] !== 'ATIVO') throw new AppError('Sua conta não está ativa.');
    if (!in_array($actor['role'], $roles, true)) {
        audit((int)$actor['id'], 'ACESSO_NEGADO', 'perfil', null, null, ['perfis_permitidos' => $roles], 'NEGADO');
        throw new AppError('Seu perfil não tem permissão para esta ação.');
    }
}

/** Quantidade sem zeros desnecessários e com vírgula (ex.: 12,5 em vez de 12.50). */
function fmt_qty($value): string {
    $value = (float)$value;
    return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
}

/** Regiões ordenadas por zona (na ordem de REGIONS) e, dentro da zona, por nome (ignorando acentos). */
function region_options(): array {
    $order = array_flip(array_keys(REGIONS));
    $plain = fn(string $s) => strtr(mb_strtolower($s), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i',
        'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
    $rows = fetch_all('SELECT * FROM regions');
    usort($rows, fn($a, $b) => [$order[$a['zone'] ?? ''] ?? 99, $plain($a['name'])] <=> [$order[$b['zone'] ?? ''] ?? 99, $plain($b['name'])]);
    return $rows;
}

/**
 * Distância em linha reta entre dois pontos (fórmula de Haversine), em km.
 * Usada com o centro aproximado de cada bairro ou cidade: não há GPS nem mapa.
 */
function distance_km(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float {
    if ($lat1 === null || $lat2 === null) return null;
    $r = 6371;
    $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

// ---------------------------------------------------------------- expiração

/** RN10: ofertas cujo prazo de retirada terminou sem retirada passam a EXPIRADA. */
function expire_offers(): int {
    $due = fetch_all("SELECT * FROM offers WHERE status IN ('DISPONIVEL', 'RESERVADA') AND pickup_end <= ?", [now()]);
    $count = 0;
    foreach ($due as $offer) {
        $changed = tx(function () use ($offer) {
            $up = db()->prepare("UPDATE offers SET status = 'EXPIRADA', version = version + 1, updated_at = ?
                WHERE id = ? AND status IN ('DISPONIVEL', 'RESERVADA') AND pickup_end <= ?");
            $up->execute([now(), $offer['id'], now()]);
            if ($up->rowCount() !== 1) return false;
            $open = fetch_all("SELECT * FROM requests WHERE offer_id = ? AND status IN ('PENDENTE', 'APROVADA')", [$offer['id']]);
            foreach ($open as $req) {
                db()->prepare("UPDATE requests SET status = 'ENCERRADA', decision_reason = ?, decided_at = ?, updated_at = ? WHERE id = ?")
                    ->execute(['Prazo de retirada encerrado (oferta expirada).', now(), now(), $req['id']]);
                notify((int)$req['ngo_id'], 'OFERTA_EXPIRADA', "A oferta {$offer['code']} expirou e sua solicitação {$req['code']} foi encerrada.", 'index.php?view=offer&id=' . $offer['id']);
            }
            notify((int)$offer['donor_id'], 'OFERTA_EXPIRADA', "Sua oferta {$offer['code']} expirou sem retirada.", 'index.php?view=offer&id=' . $offer['id']);
            audit(null, 'OFERTA_EXPIRADA', 'offer', (int)$offer['id'], (int)$offer['id'], ['status_anterior' => $offer['status']]);
            return true;
        });
        if ($changed) $count++;
    }
    return $count;
}

// ---------------------------------------------------------------- contas

/** Avisa a ONG com reserva e o doador com oferta sem solicitação quando a janela de retirada termina em até 3 h (uma vez por oferta). */
function deadline_reminders(): int {
    $now = now(); $limit = date('Y-m-d H:i:s', time() + 3 * 3600); $sent = 0;
    $send = function (int $userId, string $type, string $message, string $link) use (&$sent): void {
        if (fetch_one('SELECT 1 FROM notifications WHERE user_id = ? AND type = ? AND link = ?', [$userId, $type, $link])) return;
        notify($userId, $type, $message, $link); $sent++;
    };
    foreach (fetch_all("SELECT o.id, o.code, o.title, o.pickup_end, q.ngo_id FROM offers o JOIN requests q ON q.offer_id = o.id AND q.status = 'APROVADA'
        WHERE o.status = 'RESERVADA' AND o.pickup_end > ? AND o.pickup_end <= ?", [$now, $limit]) as $r)
        $send((int)$r['ngo_id'], 'PRAZO_RETIRADA', "A janela de retirada da oferta {$r['code']} ({$r['title']}) termina às " . date('d/m H:i', strtotime($r['pickup_end'])) . '. Registre a retirada a tempo.', 'index.php?view=offer&id=' . $r['id']);
    foreach (fetch_all("SELECT o.id, o.code, o.title, o.pickup_end, o.donor_id FROM offers o WHERE o.status = 'DISPONIVEL' AND o.pickup_end > ? AND o.pickup_end <= ?
        AND NOT EXISTS (SELECT 1 FROM requests q WHERE q.offer_id = o.id AND q.status = 'PENDENTE')", [$now, $limit]) as $r)
        $send((int)$r['donor_id'], 'PRAZO_OFERTA', "A oferta {$r['code']} ({$r['title']}) ainda não tem solicitação e expira às " . date('d/m H:i', strtotime($r['pickup_end'])) . '.', 'index.php?view=offer&id=' . $r['id']);
    return $sent;
}

/** Regra de senha: no mínimo 8 caracteres, com pelo menos uma letra e um número. */
function validate_password(string $password): void {
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        throw new AppError('A senha precisa ter pelo menos 8 caracteres, com letras e números.');
    }
}

/** Valida e limpa os dados de perfil (nome, responsável, telefone, CNPJ, endereço e região). */
function validate_profile_data(array $d, bool $requireRegion = true): array {
    // $requireRegion = true para doador/ONG: exige endereço, bairro e CNPJ (organizações legalmente constituídas).
    $clean = [
        'name' => trim($d['name'] ?? ''),
        'responsible' => trim($d['responsible'] ?? ''),
        'phone' => trim($d['phone'] ?? ''),
        'document' => trim($d['document'] ?? ''),
        'address' => trim($d['address'] ?? ''),
        'region_id' => (int)($d['region_id'] ?? 0) ?: null,
    ];
    if (mb_strlen($clean['name']) < 3) throw new AppError('Informe o nome da instituição (mínimo 3 caracteres).');
    if (mb_strlen($clean['responsible']) < 3) throw new AppError('Informe o nome da pessoa responsável.');
    if (!preg_match('/^[0-9()+\-\s]{8,20}$/', $clean['phone'])) throw new AppError('Informe um telefone válido (somente números, espaços, parênteses e hífen).');
    if ($clean['document'] !== '') {
        $digits = preg_replace('/\D/', '', $clean['document']);
        if (strlen($digits) !== 14 || !preg_match('/^[0-9.\/\-]+$/', $clean['document'])) throw new AppError('CNPJ em formato inválido (14 dígitos).');
    }
    if ($requireRegion) {
        if ($clean['document'] === '') throw new AppError('Informe o CNPJ da organização.');
        if (mb_strlen($clean['address']) < 8) throw new AppError('Informe o endereço institucional.');
        if (!$clean['region_id'] || !fetch_one('SELECT id FROM regions WHERE id = ?', [$clean['region_id']])) throw new AppError('Selecione o bairro/região.');
    }
    return $clean;
}

/** Cria uma conta. Autocadastro fica PENDENTE até o administrador habilitar. */
function register_user(array $d, ?array $admin = null): int {
    $email = strtolower(trim($d['email'] ?? ''));
    $role = $d['role'] ?? '';
    $allowedRoles = $admin ? ['DOADOR', 'ONG', 'ADMIN'] : ['DOADOR', 'ONG'];
    if ($admin) require_role($admin, ['ADMIN']);
    if (!in_array($role, $allowedRoles, true)) throw new AppError('Perfil inválido.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new AppError('Informe um e-mail válido.');
    validate_password($d['password'] ?? '');
    $clean = validate_profile_data($d, $role !== 'ADMIN');
    if (!$admin && empty($d['privacy'])) throw new AppError('É necessário ler e aceitar a política de privacidade.');
    if ($role !== 'ADMIN' && empty($d['good_practices'])) throw new AppError('É necessária a declaração de que a organização é legalmente constituída e adota boas práticas para manipular, armazenar e transportar alimentos.');
    return tx(function () use ($email, $role, $clean, $d, $admin) {
        if (fetch_one('SELECT id FROM users WHERE email = ?', [$email])) throw new AppError('Não foi possível concluir o cadastro com este e-mail.');
        $status = $admin ? 'ATIVO' : 'PENDENTE';
        db()->prepare('INSERT INTO users (uuid, code, name, responsible, email, password_hash, role, status, phone, document, address,
            region_id, must_change_password, privacy_accepted_at, good_practices_declared_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([uuid4(), next_code('USR'), $clean['name'], $clean['responsible'], $email,
                password_hash($d['password'], PASSWORD_DEFAULT), $role, $status, $clean['phone'], $clean['document'] ?: null,
                $clean['address'] ?: null, $clean['region_id'], $admin ? 1 : 0, $admin ? null : now(), $role !== 'ADMIN' ? now() : null, now(), now()]);
        $id = (int)db()->lastInsertId();
        audit($admin ? (int)$admin['id'] : $id, $admin ? 'ADMIN_CRIOU_CONTA' : 'AUTOCADASTRO', 'user', $id, null, ['perfil' => $role, 'status' => $status]);
        if (!$admin) notify_admins('CONTA_PENDENTE', "Nova conta aguardando habilitação: {$clean['name']} (" . ROLES[$role] . ').', 'index.php?view=admin-users&status=PENDENTE');
        return $id;
    });
}

/** Login com bloqueio temporário após tentativas inválidas. Mensagem genérica (sem enumeração de contas). */
function authenticate(string $email, string $password): array {
    $email = strtolower(trim($email));
    $user = fetch_one('SELECT * FROM users WHERE email = ?', [$email]);
    $generic = 'E-mail ou senha incorretos.';
    if (!$user) { audit(null, 'LOGIN', 'user', null, null, ['email' => $email], 'FALHA'); throw new AppError($generic); }
    if ($user['locked_until'] && $user['locked_until'] > now()) {
        audit((int)$user['id'], 'LOGIN', 'user', (int)$user['id'], null, 'Conta temporariamente bloqueada', 'NEGADO');
        throw new AppError('Muitas tentativas inválidas. Tente novamente em alguns minutos.');
    }
    if (!password_verify($password, $user['password_hash'])) {
        $fails = (int)$user['failed_logins'] + 1;
        $lock = $fails >= MAX_LOGIN_ATTEMPTS ? date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60) : null;
        db()->prepare('UPDATE users SET failed_logins = ?, locked_until = ? WHERE id = ?')->execute([$lock ? 0 : $fails, $lock, $user['id']]);
        audit((int)$user['id'], 'LOGIN', 'user', (int)$user['id'], null, ['tentativa' => $fails], 'FALHA');
        throw new AppError($lock ? 'Muitas tentativas inválidas. Tente novamente em alguns minutos.' : $generic);
    }
    if ($user['status'] === 'PENDENTE') throw new AppError('Sua conta ainda aguarda habilitação pelo administrador.');
    if ($user['status'] === 'BLOQUEADO') {
        audit((int)$user['id'], 'LOGIN', 'user', (int)$user['id'], null, 'Conta bloqueada', 'NEGADO');
        throw new AppError('Esta conta está bloqueada. Procure o administrador.');
    }
    db()->prepare('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?')->execute([$user['id']]);
    audit((int)$user['id'], 'LOGIN', 'user', (int)$user['id']);
    return find_user((int)$user['id']);
}

/** Troca de senha pelo próprio usuário: confere a senha atual e aplica a regra de senha. */
function change_password(array $user, string $current, string $new): void {
    if (!password_verify($current, $user['password_hash'])) throw new AppError('A senha atual não confere.');
    validate_password($new);
    if ($current === $new) throw new AppError('A nova senha deve ser diferente da atual.');
    db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0, updated_at = ? WHERE id = ?')
        ->execute([password_hash($new, PASSWORD_DEFAULT), now(), $user['id']]);
    audit((int)$user['id'], 'SENHA_ALTERADA', 'user', (int)$user['id']);
}

/** "Esqueci minha senha": registra pedido para o administrador (resposta sempre genérica). */
function request_password_reset(string $email): void {
    $user = fetch_one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    if (!$user) return;
    if (fetch_one("SELECT id FROM password_reset_requests WHERE user_id = ? AND status = 'PENDENTE'", [$user['id']])) return;
    db()->prepare('INSERT INTO password_reset_requests (user_id, created_at) VALUES (?, ?)')->execute([$user['id'], now()]);
    audit((int)$user['id'], 'PEDIDO_REDEFINICAO_SENHA', 'user', (int)$user['id']);
    notify_admins('REDEFINICAO_SENHA', "Pedido de redefinição de senha: {$user['name']}.", 'index.php?view=admin-users&q=' . urlencode($user['email']));
}

/** Administrador gera senha temporária (troca obrigatória no próximo acesso). */
function admin_reset_password(array $admin, int $userId): string {
    require_role($admin, ['ADMIN']);
    $user = find_user($userId);
    if (!$user) throw new AppError('Conta não encontrada.');
    $temp = 'Tmp' . random_int(100000, 999999) . 'x';
    tx(function () use ($admin, $user, $temp) {
        db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 1, failed_logins = 0, locked_until = NULL, updated_at = ? WHERE id = ?')
            ->execute([password_hash($temp, PASSWORD_DEFAULT), now(), $user['id']]);
        db()->prepare("UPDATE password_reset_requests SET status = 'ATENDIDO', handled_at = ?, handled_by = ? WHERE user_id = ? AND status = 'PENDENTE'")
            ->execute([now(), $admin['id'], $user['id']]);
        audit((int)$admin['id'], 'ADMIN_REDEFINIU_SENHA', 'user', (int)$user['id']);
    });
    return $temp;
}

/**
 * Administrador habilita ou bloqueia uma conta. O bloqueio derruba a sessão na hora,
 * porque current_user() relê a conta do banco a cada página.
 */
function admin_set_user_status(array $admin, int $userId, string $status): void {
    require_role($admin, ['ADMIN']);
    if (!in_array($status, ['ATIVO', 'BLOQUEADO'], true)) throw new AppError('Situação inválida.');
    if ($userId === (int)$admin['id']) throw new AppError('Você não pode alterar a situação da sua própria conta.');
    $user = find_user($userId);
    if (!$user) throw new AppError('Conta não encontrada.');
    tx(function () use ($admin, $user, $status) {
        db()->prepare('UPDATE users SET status = ?, failed_logins = 0, locked_until = NULL, updated_at = ? WHERE id = ?')->execute([$status, now(), $user['id']]);
        audit((int)$admin['id'], $status === 'ATIVO' ? 'ADMIN_HABILITOU_CONTA' : 'ADMIN_BLOQUEOU_CONTA', 'user', (int)$user['id'], null,
            ['de' => $user['status'], 'para' => $status]);
        if ($status === 'ATIVO') notify((int)$user['id'], 'CONTA_ATIVA', 'Sua conta foi habilitada pelo administrador.', 'index.php');
    });
}

/** Atualiza os dados do próprio perfil (o e-mail e o perfil não mudam por aqui). */
function update_profile(array $user, array $d): void {
    $clean = validate_profile_data($d, $user['role'] !== 'ADMIN');
    db()->prepare('UPDATE users SET name = ?, responsible = ?, phone = ?, document = ?, address = ?, region_id = ?, updated_at = ? WHERE id = ?')
        ->execute([$clean['name'], $clean['responsible'], $clean['phone'], $clean['document'] ?: null, $clean['address'] ?: null,
            $clean['region_id'], now(), $user['id']]);
    audit((int)$user['id'], 'PERFIL_ATUALIZADO', 'user', (int)$user['id']);
}

// ---------------------------------------------------------------- ofertas

/**
 * Valida os dados de uma oferta (RN01, RN02, RN11): validade futura, janela de retirada antes do
 * vencimento, data de produção para refeições prontas, instruções de armazenamento para perecíveis
 * e declaração de elegibilidade obrigatória (Lei nº 15.224/2025).
 */
function validate_offer_data(array $d): array {
    $o = [
        'title' => trim($d['title'] ?? ''),
        'category' => $d['category'] ?? '',
        'description' => trim($d['description'] ?? ''),
        'quantity' => (float)str_replace(',', '.', (string)($d['quantity'] ?? '0')),
        'unit' => $d['unit'] ?? '',
        'conservation' => $d['conservation'] ?? '',
        'allergens' => trim($d['allergens'] ?? ''),
        'prepared_at' => parse_dt($d['prepared_at'] ?? ''),
        'storage_instructions' => trim($d['storage_instructions'] ?? ''),
        'expires_at' => parse_dt($d['expires_at'] ?? ''),
        'pickup_start' => parse_dt($d['pickup_start'] ?? ''),
        'pickup_end' => parse_dt($d['pickup_end'] ?? ''),
        'pickup_address' => trim($d['pickup_address'] ?? ''),
        'region_id' => (int)($d['region_id'] ?? 0),
    ];
    if (mb_strlen($o['title']) < 3) throw new AppError('Informe o nome do alimento (mínimo 3 caracteres).');
    if (!in_array($o['category'], CATEGORIES, true)) throw new AppError('Selecione uma categoria válida.');
    if (mb_strlen($o['description']) < 5) throw new AppError('Descreva o alimento e suas condições.');
    if ($o['quantity'] <= 0 || $o['quantity'] > 100000) throw new AppError('Informe uma quantidade maior que zero.');
    if (!in_array($o['unit'], UNITS, true)) throw new AppError('Selecione uma unidade válida.');
    if (!isset(CONSERVATION[$o['conservation']])) throw new AppError('Informe a condição de conservação.');
    if (!$o['expires_at']) throw new AppError('Informe a validade do alimento (data e hora).');
    if (!$o['pickup_start'] || !$o['pickup_end']) throw new AppError('Informe o início e o fim da janela de retirada.');
    if ($o['expires_at'] <= now()) throw new AppError('A validade informada já passou: alimento vencido não pode ser ofertado.');
    if ($o['pickup_end'] <= now()) throw new AppError('O fim da janela de retirada precisa estar no futuro.');
    if ($o['pickup_start'] >= $o['pickup_end']) throw new AppError('O início da retirada deve ser anterior ao fim.');
    if ($o['pickup_end'] > $o['expires_at']) throw new AppError('A retirada precisa terminar antes do vencimento do alimento.');
    if ($o['prepared_at'] && $o['prepared_at'] > now()) throw new AppError('A data de produção/fabricação não pode estar no futuro.');
    $sensitive = in_array($o['category'], PERISHABLE_CATEGORIES, true) || in_array($o['conservation'], ['REFRIGERADO', 'CONGELADO'], true);
    if ($o['category'] === 'Refeições prontas' && !$o['prepared_at']) throw new AppError('Para refeições preparadas, informe a data e a hora de produção.');
    if ($sensitive && mb_strlen($o['storage_instructions']) < 5) throw new AppError('Para alimentos refrigerados, congelados ou muito perecíveis, informe as instruções de armazenamento e manipulação.');
    if (mb_strlen($o['storage_instructions']) > 500) throw new AppError('As instruções de armazenamento podem ter no máximo 500 caracteres.');
    if (mb_strlen($o['pickup_address']) < 8) throw new AppError('Informe o endereço completo de retirada.');
    if (!fetch_one('SELECT id FROM regions WHERE id = ?', [$o['region_id']])) throw new AppError('Selecione o bairro/região de retirada.');
    if (empty($d['eligibility'])) throw new AppError('Confirme a declaração de que o alimento está próprio para consumo (Lei nº 15.224/2025).');
    return $o;
}

/** Doador publica uma oferta (RF02). Gera o código DOA-AAAA-NNNNNN e registra na auditoria. */
function create_offer(array $donor, array $d): int {
    require_role($donor, ['DOADOR']);
    $o = validate_offer_data($d);
    return tx(function () use ($donor, $o) {
        $code = next_code('DOA');
        db()->prepare('INSERT INTO offers (uuid, code, donor_id, title, category, description, quantity, unit, conservation, allergens,
            prepared_at, storage_instructions, expires_at, pickup_start, pickup_end, pickup_address, region_id, eligibility_declared, status, created_at, updated_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,\'DISPONIVEL\',?,?)')
            ->execute([uuid4(), $code, $donor['id'], $o['title'], $o['category'], $o['description'], $o['quantity'], $o['unit'],
                $o['conservation'], $o['allergens'] ?: null, $o['prepared_at'], $o['storage_instructions'] ?: null, $o['expires_at'], $o['pickup_start'], $o['pickup_end'],
                $o['pickup_address'], $o['region_id'], now(), now()]);
        $id = (int)db()->lastInsertId();
        audit((int)$donor['id'], 'OFERTA_CRIADA', 'offer', $id, $id, ['codigo' => $code, 'quantidade' => $o['quantity'], 'unidade' => $o['unit']]);
        return $id;
    });
}

/** RF08: edição permitida somente enquanto a oferta está DISPONIVEL (controle otimista por versão). */
function update_offer(array $donor, int $offerId, array $d): void {
    require_role($donor, ['DOADOR']);
    $o = validate_offer_data($d);
    tx(function () use ($donor, $offerId, $o, $d) {
        $offer = find_offer($offerId);
        if (!$offer || (int)$offer['donor_id'] !== (int)$donor['id']) throw new AppError('Oferta não encontrada.');
        if ($offer['status'] !== 'DISPONIVEL') throw new AppError('Só é possível editar ofertas disponíveis (antes da reserva).');
        if (isset($d['version']) && (int)$d['version'] !== (int)$offer['version']) throw new AppError('A oferta foi alterada por outra operação. Recarregue a página e tente novamente.');
        $changes = [];
        foreach ($o as $k => $v) {
            if ((string)$offer[$k] !== (string)$v && !(is_float($v) && (float)$offer[$k] === $v)) $changes[$k] = ['de' => $offer[$k], 'para' => $v];
        }
        if (!$changes) return;
        $up = db()->prepare('UPDATE offers SET title=?, category=?, description=?, quantity=?, unit=?, conservation=?, allergens=?, prepared_at=?,
            storage_instructions=?, expires_at=?, pickup_start=?, pickup_end=?, pickup_address=?, region_id=?, version = version + 1, updated_at=?
            WHERE id = ? AND status = \'DISPONIVEL\' AND version = ?');
        $up->execute([$o['title'], $o['category'], $o['description'], $o['quantity'], $o['unit'], $o['conservation'], $o['allergens'] ?: null,
            $o['prepared_at'], $o['storage_instructions'] ?: null, $o['expires_at'], $o['pickup_start'], $o['pickup_end'], $o['pickup_address'], $o['region_id'], now(),
            $offerId, $offer['version']]);
        if ($up->rowCount() !== 1) throw new AppError('A oferta foi alterada por outra operação. Recarregue a página.');
        unset($changes['pickup_address']['de'], $changes['pickup_address']['para']);
        if (isset($changes['pickup_address'])) $changes['pickup_address'] = 'alterado';
        audit((int)$donor['id'], 'OFERTA_EDITADA', 'offer', $offerId, $offerId, $changes);
        foreach (fetch_all("SELECT * FROM requests WHERE offer_id = ? AND status = 'PENDENTE'", [$offerId]) as $req) {
            notify((int)$req['ngo_id'], 'OFERTA_EDITADA', "A oferta {$offer['code']} que você solicitou foi alterada pelo doador. Confira os dados.", 'index.php?view=offer&id=' . $offerId);
        }
    });
}

/** Cancelamento: doador antes da retirada (DISPONIVEL/RESERVADA); administrador também em INCIDENTE. RN05. */
function cancel_offer(array $actor, int $offerId, string $reason): void {
    require_role($actor, ['DOADOR', 'ADMIN']);
    $reason = trim($reason);
    if (mb_strlen($reason) < 5) throw new AppError('Informe o motivo do cancelamento.');
    tx(function () use ($actor, $offerId, $reason) {
        $offer = find_offer($offerId);
        if (!$offer || ($actor['role'] === 'DOADOR' && (int)$offer['donor_id'] !== (int)$actor['id'])) throw new AppError('Oferta não encontrada.');
        $allowed = $actor['role'] === 'ADMIN' ? ['DISPONIVEL', 'RESERVADA', 'INCIDENTE'] : ['DISPONIVEL', 'RESERVADA'];
        if (!in_array($offer['status'], $allowed, true)) {
            throw new AppError($offer['status'] === 'EM_RETIRADA'
                ? 'Cancelamento após a retirada não é permitido. Registre um incidente.'
                : 'Esta oferta não pode mais ser cancelada.');
        }
        $up = db()->prepare("UPDATE offers SET status = 'CANCELADA', cancel_reason = ?, version = version + 1, updated_at = ? WHERE id = ? AND status = ?");
        $up->execute([$reason, now(), $offerId, $offer['status']]);
        if ($up->rowCount() !== 1) throw new AppError('A oferta mudou de situação. Recarregue a página.');
        foreach (fetch_all("SELECT * FROM requests WHERE offer_id = ? AND status IN ('PENDENTE', 'APROVADA')", [$offerId]) as $req) {
            db()->prepare("UPDATE requests SET status = 'ENCERRADA', decision_reason = ?, decided_at = ?, updated_at = ? WHERE id = ?")
                ->execute(['Oferta cancelada: ' . $reason, now(), now(), $req['id']]);
            notify((int)$req['ngo_id'], 'OFERTA_CANCELADA', "A oferta {$offer['code']} foi cancelada. Motivo: $reason", 'index.php?view=offer&id=' . $offerId);
        }
        if ($actor['role'] === 'ADMIN') notify((int)$offer['donor_id'], 'OFERTA_CANCELADA', "O administrador cancelou sua oferta {$offer['code']}. Motivo: $reason", 'index.php?view=offer&id=' . $offerId);
        audit((int)$actor['id'], 'OFERTA_CANCELADA', 'offer', $offerId, $offerId, ['status_anterior' => $offer['status'], 'motivo' => $reason]);
    });
}

// ---------------------------------------------------------------- solicitações

/**
 * ONG solicita a retirada de uma oferta disponível (RF05). Cada ONG só pode ter uma
 * solicitação pendente por oferta (índice único no banco).
 */
function request_offer(array $ngo, int $offerId, string $message = ''): int {
    require_role($ngo, ['ONG']);
    $message = trim($message);
    if (mb_strlen($message) > 500) throw new AppError('A mensagem pode ter no máximo 500 caracteres.');
    return tx(function () use ($ngo, $offerId, $message) {
        $offer = fetch_one('SELECT o.*, u.status AS donor_status FROM offers o JOIN users u ON u.id = o.donor_id WHERE o.id = ?', [$offerId]);
        if (!$offer || $offer['status'] !== 'DISPONIVEL' || $offer['pickup_end'] <= now() || $offer['donor_status'] !== 'ATIVO') {
            throw new AppError('Esta oferta não está mais disponível para solicitação.');
        }
        if (fetch_one("SELECT id FROM requests WHERE offer_id = ? AND ngo_id = ? AND status = 'PENDENTE'", [$offerId, $ngo['id']])) {
            throw new AppError('Você já possui uma solicitação pendente para esta oferta.');
        }
        $code = next_code('SOL');
        db()->prepare('INSERT INTO requests (uuid, code, offer_id, ngo_id, message, status, created_at, updated_at) VALUES (?,?,?,?,?,\'PENDENTE\',?,?)')
            ->execute([uuid4(), $code, $offerId, $ngo['id'], $message ?: null, now(), now()]);
        $id = (int)db()->lastInsertId();
        notify((int)$offer['donor_id'], 'NOVA_SOLICITACAO', "{$ngo['name']} solicitou a oferta {$offer['code']} ({$offer['title']}).", 'index.php?view=offer&id=' . $offerId);
        audit((int)$ngo['id'], 'SOLICITACAO_CRIADA', 'request', $id, $offerId, ['codigo' => $code]);
        return $id;
    });
}

/** RN03 / RNF03: aprovação reserva a oferta de forma atômica. Segunda aprovação falha de forma controlada. */
function approve_request(array $donor, int $requestId): void {
    require_role($donor, ['DOADOR']);
    try {
        tx(function () use ($donor, $requestId) {
            $req = find_request($requestId);
            $offer = $req ? find_offer((int)$req['offer_id']) : null;
            if (!$req || !$offer || (int)$offer['donor_id'] !== (int)$donor['id']) throw new AppError('Solicitação não encontrada.');
            if ($req['status'] !== 'PENDENTE') throw new AppError('Esta solicitação já foi decidida ou encerrada.');
            // Trava otimista + condição de estado: só um UPDATE consegue passar de DISPONIVEL para RESERVADA.
            $up = db()->prepare("UPDATE offers SET status = 'RESERVADA', version = version + 1, updated_at = ?
                WHERE id = ? AND status = 'DISPONIVEL' AND pickup_end > ?");
            $up->execute([now(), $offer['id'], now()]);
            if ($up->rowCount() !== 1) throw new AppError('Esta oferta já foi reservada para outra organização ou não está mais disponível.');
            $up = db()->prepare("UPDATE requests SET status = 'APROVADA', decided_at = ?, updated_at = ? WHERE id = ? AND status = 'PENDENTE'");
            $up->execute([now(), now(), $requestId]);
            if ($up->rowCount() !== 1) throw new AppError('Esta solicitação já foi decidida.');
            foreach (fetch_all("SELECT * FROM requests WHERE offer_id = ? AND status = 'PENDENTE' AND id <> ?", [$offer['id'], $requestId]) as $other) {
                db()->prepare("UPDATE requests SET status = 'ENCERRADA', decision_reason = ?, decided_at = ?, updated_at = ? WHERE id = ?")
                    ->execute(['A oferta foi reservada para outra organização.', now(), now(), $other['id']]);
                notify((int)$other['ngo_id'], 'SOLICITACAO_ENCERRADA', "A oferta {$offer['code']} foi reservada para outra organização. Sua solicitação {$other['code']} foi encerrada.", 'index.php?view=offer&id=' . $offer['id']);
            }
            notify((int)$req['ngo_id'], 'SOLICITACAO_APROVADA', "Sua solicitação {$req['code']} foi APROVADA. A oferta {$offer['code']} está reservada para você; o endereço e o contato de retirada já estão disponíveis.", 'index.php?view=offer&id=' . $offer['id']);
            audit((int)$donor['id'], 'SOLICITACAO_APROVADA', 'request', $requestId, (int)$offer['id'], ['oferta' => 'DISPONIVEL -> RESERVADA']);
        });
    } catch (AppError $e) {
        $req = find_request($requestId);
        audit((int)$donor['id'], 'SOLICITACAO_APROVADA', 'request', $requestId, $req ? (int)$req['offer_id'] : null, $e->getMessage(), 'FALHA');
        throw $e;
    } catch (PDOException $e) {
        // Defesa extra: índice único impede duas solicitações aprovadas para a mesma oferta.
        $req = find_request($requestId);
        audit((int)$donor['id'], 'SOLICITACAO_APROVADA', 'request', $requestId, $req ? (int)$req['offer_id'] : null, 'Conflito de reserva bloqueado pelo banco', 'FALHA');
        throw new AppError('Esta oferta já foi reservada para outra organização.');
    }
}

/** Doador recusa uma solicitação pendente; a ONG é notificada e a oferta continua disponível. */
function reject_request(array $donor, int $requestId, string $reason = ''): void {
    require_role($donor, ['DOADOR']);
    $reason = trim($reason);
    tx(function () use ($donor, $requestId, $reason) {
        $req = find_request($requestId);
        $offer = $req ? find_offer((int)$req['offer_id']) : null;
        if (!$req || !$offer || (int)$offer['donor_id'] !== (int)$donor['id']) throw new AppError('Solicitação não encontrada.');
        $up = db()->prepare("UPDATE requests SET status = 'RECUSADA', decision_reason = ?, decided_at = ?, updated_at = ? WHERE id = ? AND status = 'PENDENTE'");
        $up->execute([$reason ?: null, now(), now(), $requestId]);
        if ($up->rowCount() !== 1) throw new AppError('Esta solicitação já foi decidida ou encerrada.');
        notify((int)$req['ngo_id'], 'SOLICITACAO_RECUSADA', "Sua solicitação {$req['code']} para a oferta {$offer['code']} foi recusada." . ($reason ? " Motivo: $reason" : ''), 'index.php?view=offer&id=' . $offer['id']);
        audit((int)$donor['id'], 'SOLICITACAO_RECUSADA', 'request', $requestId, (int)$offer['id'], $reason ?: null);
    });
}

/** ONG desiste: pendente vira CANCELADA; se já aprovada (antes da retirada), a oferta volta a ficar disponível. */
function cancel_request(array $ngo, int $requestId, string $reason = ''): void {
    require_role($ngo, ['ONG']);
    $reason = trim($reason);
    tx(function () use ($ngo, $requestId, $reason) {
        $req = find_request($requestId);
        if (!$req || (int)$req['ngo_id'] !== (int)$ngo['id']) throw new AppError('Solicitação não encontrada.');
        $offer = find_offer((int)$req['offer_id']);
        if ($req['status'] === 'APROVADA') {
            if ($offer['status'] !== 'RESERVADA') throw new AppError('Após a retirada não é possível desistir. Registre um incidente se houver problema.');
            if (mb_strlen($reason) < 5) throw new AppError('Informe o motivo da desistência da reserva.');
            $newStatus = $offer['pickup_end'] > now() ? 'DISPONIVEL' : 'EXPIRADA';
            db()->prepare('UPDATE offers SET status = ?, version = version + 1, updated_at = ? WHERE id = ?')->execute([$newStatus, now(), $offer['id']]);
        } elseif ($req['status'] !== 'PENDENTE') {
            throw new AppError('Esta solicitação não pode mais ser cancelada.');
        }
        db()->prepare("UPDATE requests SET status = 'CANCELADA', decision_reason = ?, decided_at = ?, updated_at = ? WHERE id = ?")
            ->execute([$reason ?: 'Cancelada pela ONG.', now(), now(), $requestId]);
        $extra = $req['status'] === 'APROVADA' ? ' A reserva foi desfeita e a oferta voltou a ficar disponível.' : '';
        notify((int)$offer['donor_id'], 'SOLICITACAO_CANCELADA', "{$ngo['name']} cancelou a solicitação {$req['code']} da oferta {$offer['code']}.$extra" . ($reason ? " Motivo: $reason" : ''), 'index.php?view=offer&id=' . $offer['id']);
        audit((int)$ngo['id'], 'SOLICITACAO_CANCELADA', 'request', $requestId, (int)$offer['id'], ['status_anterior' => $req['status'], 'motivo' => $reason]);
    });
}

/** Solicitação aprovada (ou já concluída) de uma oferta, se houver: define qual ONG pode retirar. */
function approved_request_for(int $offerId): ?array {
    return fetch_one("SELECT * FROM requests WHERE offer_id = ? AND status IN ('APROVADA', 'CONCLUIDA')", [$offerId]);
}

/** Registro da retirada (pelo doador ou pela ONG aprovada): RESERVADA -> EM_RETIRADA. */
function register_pickup(array $actor, int $offerId): void {
    require_role($actor, ['DOADOR', 'ONG']);
    tx(function () use ($actor, $offerId) {
        $offer = find_offer($offerId);
        $req = $offer ? approved_request_for($offerId) : null;
        $isDonor = $offer && (int)$offer['donor_id'] === (int)$actor['id'];
        $isNgo = $req && (int)$req['ngo_id'] === (int)$actor['id'];
        if (!$offer || (!$isDonor && !$isNgo)) throw new AppError('Oferta não encontrada.');
        $up = db()->prepare("UPDATE offers SET status = 'EM_RETIRADA', picked_up_at = ?, picked_up_by = ?, version = version + 1, updated_at = ?
            WHERE id = ? AND status = 'RESERVADA'");
        $up->execute([now(), $actor['id'], now(), $offerId]);
        if ($up->rowCount() !== 1) throw new AppError('A retirada só pode ser registrada para ofertas reservadas.');
        $other = $isDonor ? (int)$req['ngo_id'] : (int)$offer['donor_id'];
        notify($other, 'RETIRADA_REGISTRADA', "A retirada da oferta {$offer['code']} foi registrada por {$actor['name']}." . ($isDonor ? ' Confirme o recebimento para concluir a doação.' : ''), 'index.php?view=offer&id=' . $offerId);
        audit((int)$actor['id'], 'RETIRADA_REGISTRADA', 'offer', $offerId, $offerId, ['por' => $isDonor ? 'doador' : 'ONG']);
    });
}

/** Conteúdo do comprovante usado no código de verificação (SHA-256). Campos opcionais entram só quando existem. */
function receipt_payload(array $r): array {
    $data = [
        'codigo' => $r['code'], 'oferta' => $r['offer_code'], 'solicitacao' => $r['request_code'],
        'doador' => $r['donor_code'], 'ong' => $r['ngo_code'], 'alimento' => $r['food_title'],
        'quantidade_ofertada' => (float)$r['quantity_offered'], 'quantidade_recebida' => (float)$r['quantity_received'], 'unidade' => $r['unit'],
        'publicada_em' => $r['published_at'], 'aprovada_em' => $r['approved_at'], 'retirada_em' => $r['picked_up_at'], 'recebida_em' => $r['received_at'],
    ];
    if (($r['received_by_name'] ?? null) !== null) $data['recebido_por'] = $r['received_by_name'];
    if (($r['condition_check'] ?? null) !== null) $data['condicao'] = $r['condition_check'];
    return $data;
}

/** Código de integridade do comprovante: SHA-256 do conteúdo de receipt_payload(). */
function receipt_hash(array $r): string { return hash('sha256', json_encode(receipt_payload($r), JSON_UNESCAPED_UNICODE)); }

/**
 * RN04 / RF09 / RF10: somente a ONG aprovada confirma o recebimento (quantidade, quem recebeu e
 * condições conferidas). Conclui a doação e gera o comprovante imutável com código SHA-256.
 */
function confirm_receipt(array $ngo, int $offerId, $quantityReceived, string $notes = '', string $receivedBy = '', string $condition = ''): string {
    require_role($ngo, ['ONG']);
    $qty = (float)str_replace(',', '.', (string)$quantityReceived);
    $notes = trim($notes);
    $receivedBy = trim($receivedBy);
    if (mb_strlen($receivedBy) < 3) throw new AppError('Informe o nome de quem recebeu o alimento.');
    if (!isset(CONDITION_CHECK[$condition])) throw new AppError('Informe as condições do alimento conferidas no recebimento.');
    if ($condition === 'RESSALVA' && mb_strlen($notes) < 5) throw new AppError('Recebimento com ressalvas: descreva o problema nas observações.');
    return tx(function () use ($ngo, $offerId, $qty, $notes, $receivedBy, $condition) {
        $offer = find_offer($offerId);
        $req = $offer ? approved_request_for($offerId) : null;
        if (!$offer || !$req || (int)$req['ngo_id'] !== (int)$ngo['id']) throw new AppError('Somente a ONG com a reserva aprovada pode confirmar o recebimento.');
        if ($offer['status'] !== 'EM_RETIRADA') throw new AppError('Registre a retirada antes de confirmar o recebimento.');
        if ($qty <= 0 || $qty > (float)$offer['quantity']) throw new AppError('A quantidade recebida deve ser maior que zero e no máximo ' . fmt_qty($offer['quantity']) . ' ' . $offer['unit'] . '.');
        if ($qty < (float)$offer['quantity'] && mb_strlen($notes) < 5) throw new AppError('Quantidade menor que a ofertada: descreva a divergência nas observações.');
        $up = db()->prepare("UPDATE offers SET status = 'CONCLUIDA', version = version + 1, updated_at = ? WHERE id = ? AND status = 'EM_RETIRADA'");
        $up->execute([now(), $offerId]);
        if ($up->rowCount() !== 1) throw new AppError('A oferta mudou de situação. Recarregue a página.');
        db()->prepare("UPDATE requests SET status = 'CONCLUIDA', updated_at = ? WHERE id = ?")->execute([now(), $req['id']]);
        $donor = find_user((int)$offer['donor_id']);
        $code = next_code('CMP');
        $r = ['code' => $code, 'offer_code' => $offer['code'], 'request_code' => $req['code'], 'donor_code' => $donor['code'], 'ngo_code' => $ngo['code'],
            'food_title' => $offer['title'], 'quantity_offered' => $offer['quantity'], 'quantity_received' => $qty, 'unit' => $offer['unit'],
            'published_at' => $offer['created_at'], 'approved_at' => $req['decided_at'], 'picked_up_at' => $offer['picked_up_at'], 'received_at' => now(),
            'received_by_name' => $receivedBy, 'condition_check' => $condition];
        $hash = receipt_hash($r);
        db()->prepare('INSERT INTO receipts (uuid, code, offer_id, request_id, donor_id, ngo_id, food_title, category, quantity_offered, quantity_received,
            unit, published_at, approved_at, picked_up_at, received_at, confirmed_by, received_by_name, condition_check, notes, hash, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([uuid4(), $code, $offerId, $req['id'], $donor['id'], $ngo['id'], $offer['title'], $offer['category'], $offer['quantity'], $qty,
                $offer['unit'], $offer['created_at'], $req['decided_at'], $offer['picked_up_at'], $r['received_at'], $ngo['id'], $receivedBy, $condition,
                $notes ?: null, $hash, now()]);
        notify((int)$donor['id'], 'DOACAO_CONCLUIDA', "{$ngo['name']} confirmou o recebimento da oferta {$offer['code']}. Comprovante $code emitido.", 'index.php?view=receipt&code=' . $code);
        notify((int)$ngo['id'], 'DOACAO_CONCLUIDA', "Recebimento confirmado. Comprovante $code emitido.", 'index.php?view=receipt&code=' . $code);
        audit((int)$ngo['id'], 'RECEBIMENTO_CONFIRMADO', 'receipt', (int)db()->lastInsertId(), $offerId,
            ['comprovante' => $code, 'quantidade_recebida' => $qty, 'recebido_por' => $receivedBy, 'condicao' => $condition, 'divergencia' => $qty < (float)$offer['quantity']]);
        return $code;
    });
}

/** Código curto de verificação impresso no comprovante e no QR Code (primeiros 16 caracteres do SHA-256). */
function receipt_short_code(string $hash): string { return strtoupper(implode('-', str_split(substr($hash, 0, 16), 4))); }

/**
 * Verificação pública do comprovante (sem login). Só responde se o código do comprovante E o código curto conferirem;
 * devolve apenas dados sem identificação pessoal (LGPD). Recalcula o SHA-256 para conferir a integridade.
 */
function verify_receipt(string $code, string $short): array {
    $code = strtoupper(trim($code));
    $short = strtolower(preg_replace('/[^0-9a-fA-F]/', '', $short));
    if (!preg_match('/^CMP-\d{4}-\d{6}$/', $code) || strlen($short) !== 16) {
        return ['ok' => false, 'reason' => 'Informe o código do comprovante (CMP-AAAA-NNNNNN) e o código de verificação de 16 caracteres.'];
    }
    $c = fetch_one('SELECT c.*, d.code AS donor_code, n.code AS ngo_code, o.code AS offer_code, q.code AS request_code
        FROM receipts c JOIN users d ON d.id = c.donor_id JOIN users n ON n.id = c.ngo_id JOIN offers o ON o.id = c.offer_id
        JOIN requests q ON q.id = c.request_id WHERE c.code = ?', [$code]);
    $match = $c && hash_equals(substr($c['hash'], 0, 16), $short);
    audit(null, 'COMPROVANTE_VERIFICADO', 'receipt', $match ? (int)$c['id'] : null, $match ? (int)$c['offer_id'] : null, ['codigo' => $code], $match ? 'SUCESSO' : 'FALHA');
    if (!$match) return ['ok' => false, 'reason' => 'Nenhum comprovante confere com esses códigos.'];
    $intact = hash_equals($c['hash'], receipt_hash($c));
    return ['ok' => true, 'intact' => $intact, 'data' => [
        'code' => $c['code'], 'offer_code' => $c['offer_code'], 'category' => $c['category'], 'quantity' => $c['quantity_received'],
        'unit' => $c['unit'], 'received_at' => $c['received_at'], 'condition' => $c['condition_check']]];
}

// ---------------------------------------------------------------- incidentes

/**
 * Quem pode ver uma oferta: admin, o doador dono, qualquer ONG enquanto está disponível e,
 * depois disso, só as ONGs que solicitaram.
 */
function can_view_offer(array $actor, array $offer): bool {
    if ($actor['role'] === 'ADMIN' || (int)$offer['donor_id'] === (int)$actor['id']) return true;
    if ($actor['role'] !== 'ONG') return false;
    if ($offer['status'] === 'DISPONIVEL') return true;
    return (bool)fetch_one('SELECT id FROM requests WHERE offer_id = ? AND ngo_id = ?', [$offer['id'], $actor['id']]);
}

/**
 * Abre um incidente (RF16). Se a oferta estava reservada ou em retirada, o fluxo fica suspenso
 * até a análise do administrador.
 */
function open_incident(array $actor, ?int $offerId, string $type, string $description): string {
    require_role($actor, ['DOADOR', 'ONG', 'ADMIN']);
    $description = trim($description);
    if (!isset(INCIDENT_TYPES[$type])) throw new AppError('Selecione o tipo de incidente.');
    if (mb_strlen($description) < 10) throw new AppError('Descreva o incidente (mínimo 10 caracteres).');
    return tx(function () use ($actor, $offerId, $type, $description) {
        $offer = null;
        if ($offerId) {
            $offer = find_offer($offerId);
            if (!$offer) throw new AppError('Oferta não encontrada.');
            $participant = $actor['role'] === 'ADMIN' || (int)$offer['donor_id'] === (int)$actor['id']
                || fetch_one('SELECT id FROM requests WHERE offer_id = ? AND ngo_id = ?', [$offerId, $actor['id']]);
            if (!$participant) throw new AppError('Você não participa desta doação.');
        }
        $code = next_code('INC');
        db()->prepare('INSERT INTO incidents (uuid, code, offer_id, reporter_id, type, description, status, created_at, updated_at) VALUES (?,?,?,?,?,?,\'ABERTO\',?,?)')
            ->execute([uuid4(), $code, $offerId, $actor['id'], $type, $description, now(), now()]);
        $id = (int)db()->lastInsertId();
        $details = ['codigo' => $code, 'tipo' => $type];
        if ($offer && in_array($offer['status'], ['RESERVADA', 'EM_RETIRADA'], true)) {
            db()->prepare("UPDATE offers SET status = 'INCIDENTE', status_before_incident = ?, version = version + 1, updated_at = ? WHERE id = ?")
                ->execute([$offer['status'], now(), $offer['id']]);
            $details['oferta'] = $offer['status'] . ' -> INCIDENTE';
            $req = approved_request_for((int)$offer['id']);
            foreach (array_unique([(int)$offer['donor_id'], $req ? (int)$req['ngo_id'] : 0]) as $uid) {
                if ($uid && $uid !== (int)$actor['id']) notify($uid, 'INCIDENTE_ABERTO', "Foi aberto o incidente $code na oferta {$offer['code']}. O fluxo fica suspenso até a análise do administrador.", 'index.php?view=offer&id=' . $offer['id']);
            }
        }
        notify_admins('INCIDENTE_ABERTO', "Novo incidente $code (" . INCIDENT_TYPES[$type] . ") aberto por {$actor['name']}.", 'index.php?view=incident&id=' . $id);
        audit((int)$actor['id'], 'INCIDENTE_ABERTO', 'incident', $id, $offerId, $details);
        return $code;
    });
}

/** Administrador analisa/resolve incidente. Resultado: RETOMAR fluxo, CANCELAR_OFERTA ou SEM_ALTERACAO. */
function admin_update_incident(array $admin, int $incidentId, string $status, string $resolution, string $outcome = 'SEM_ALTERACAO'): void {
    require_role($admin, ['ADMIN']);
    $resolution = trim($resolution);
    if (!in_array($status, ['EM_ANALISE', 'RESOLVIDO'], true)) throw new AppError('Situação inválida.');
    if (!in_array($outcome, ['RETOMAR', 'CANCELAR_OFERTA', 'SEM_ALTERACAO'], true)) throw new AppError('Resultado inválido.');
    if ($status === 'RESOLVIDO' && mb_strlen($resolution) < 5) throw new AppError('Descreva a resolução do incidente.');
    tx(function () use ($admin, $incidentId, $status, $resolution, $outcome) {
        $inc = fetch_one('SELECT * FROM incidents WHERE id = ?', [$incidentId]);
        if (!$inc) throw new AppError('Incidente não encontrado.');
        if ($inc['status'] === 'RESOLVIDO') throw new AppError('Este incidente já foi resolvido.');
        $offer = $inc['offer_id'] ? find_offer((int)$inc['offer_id']) : null;
        if ($status === 'RESOLVIDO' && $offer && $offer['status'] === 'INCIDENTE') {
            if ($outcome === 'SEM_ALTERACAO') throw new AppError('A oferta está suspensa: escolha retomar o fluxo ou cancelar a doação.');
            if ($outcome === 'RETOMAR') {
                db()->prepare('UPDATE offers SET status = status_before_incident, status_before_incident = NULL, version = version + 1, updated_at = ? WHERE id = ?')
                    ->execute([now(), $offer['id']]);
            } else {
                db()->prepare("UPDATE offers SET status = 'CANCELADA', cancel_reason = ?, version = version + 1, updated_at = ? WHERE id = ?")
                    ->execute(['Cancelada pelo administrador no incidente ' . $inc['code'] . ': ' . $resolution, now(), $offer['id']]);
                foreach (fetch_all("SELECT * FROM requests WHERE offer_id = ? AND status IN ('PENDENTE', 'APROVADA')", [$offer['id']]) as $req) {
                    db()->prepare("UPDATE requests SET status = 'ENCERRADA', decision_reason = ?, decided_at = ?, updated_at = ? WHERE id = ?")
                        ->execute(['Doação cancelada no incidente ' . $inc['code'], now(), now(), $req['id']]);
                }
            }
            $req = approved_request_for((int)$offer['id']) ?: fetch_one("SELECT * FROM requests WHERE offer_id = ? AND decision_reason LIKE ? ORDER BY id DESC", [$offer['id'], '%' . $inc['code'] . '%']);
            foreach (array_unique([(int)$offer['donor_id'], $req ? (int)$req['ngo_id'] : 0]) as $uid) {
                if ($uid) notify($uid, 'INCIDENTE_RESOLVIDO', "Incidente {$inc['code']} resolvido: " . ($outcome === 'RETOMAR' ? 'o fluxo da doação foi retomado.' : 'a doação foi cancelada.'), 'index.php?view=offer&id=' . $offer['id']);
            }
        } elseif ($status === 'RESOLVIDO' && $outcome !== 'SEM_ALTERACAO') {
            $outcome = 'SEM_ALTERACAO';
        }
        db()->prepare('UPDATE incidents SET status = ?, resolution = ?, outcome = ?, resolved_by = ?, resolved_at = ?, updated_at = ? WHERE id = ?')
            ->execute([$status, $resolution ?: $inc['resolution'], $status === 'RESOLVIDO' ? $outcome : null,
                $status === 'RESOLVIDO' ? $admin['id'] : null, $status === 'RESOLVIDO' ? now() : null, now(), $incidentId]);
        notify((int)$inc['reporter_id'], 'INCIDENTE_ATUALIZADO', "Seu incidente {$inc['code']} está " . ($status === 'RESOLVIDO' ? 'resolvido' : 'em análise') . '.' . ($resolution ? " $resolution" : ''), 'index.php?view=incident&id=' . $incidentId);
        audit((int)$admin['id'], $status === 'RESOLVIDO' ? 'INCIDENTE_RESOLVIDO' : 'INCIDENTE_EM_ANALISE', 'incident', $incidentId, $inc['offer_id'] ? (int)$inc['offer_id'] : null,
            ['resultado' => $outcome, 'resolucao' => $resolution]);
    });
}

// ---------------------------------------------------------------- notificações

/** Marca uma notificação do próprio usuário como lida. */
function mark_notification_read(array $user, int $id): void {
    db()->prepare('UPDATE notifications SET read_at = ? WHERE id = ? AND user_id = ? AND read_at IS NULL')->execute([now(), $id, $user['id']]);
}
/** Marca todas as notificações do usuário como lidas. */
function mark_all_notifications_read(array $user): void {
    db()->prepare('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL')->execute([now(), $user['id']]);
}
/** Quantidade de notificações não lidas (o número no sino do menu). */
function unread_count(array $user): int {
    return (int)fetch_one('SELECT COUNT(*) c FROM notifications WHERE user_id = ? AND read_at IS NULL', [$user['id']])['c'];
}

// ---------------------------------------------------------------- consultas

/** RF03/RF04: busca de ofertas disponíveis para ONG (sem endereço completo nem contato). */
function search_offers(array $ngo, array $f): array {
    $where = ["o.status = 'DISPONIVEL'", 'o.pickup_end > ?', "u.status = 'ATIVO'"];
    $params = [now()];
    if (($f['q'] ?? '') !== '') { $where[] = '(o.title LIKE ? OR o.description LIKE ? OR o.category LIKE ?)'; array_push($params, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%"); }
    if (($f['category'] ?? '') !== '') { $where[] = 'o.category = ?'; $params[] = $f['category']; }
    if (($f['conservation'] ?? '') !== '') { $where[] = 'o.conservation = ?'; $params[] = $f['conservation']; }
    if ((int)($f['region_id'] ?? 0) > 0) { $where[] = 'o.region_id = ?'; $params[] = (int)$f['region_id']; }
    if (($f['unit'] ?? '') !== '') { $where[] = 'o.unit = ?'; $params[] = $f['unit']; }
    if ((float)($f['min_qty'] ?? 0) > 0) { $where[] = 'o.quantity >= ?'; $params[] = (float)$f['min_qty']; }
    if (($d = parse_dt(($f['valid_until'] ?? '') ? $f['valid_until'] . ' 00:00' : '')) !== null) { $where[] = 'o.expires_at >= ?'; $params[] = $d; }
    $rows = fetch_all('SELECT o.id, o.code, o.title, o.category, o.description, o.quantity, o.unit, o.conservation, o.allergens, o.expires_at,
            o.pickup_start, o.pickup_end, o.created_at, r.name AS region, r.lat, r.lng, u.name AS donor_name,
            (SELECT status FROM requests q WHERE q.offer_id = o.id AND q.ngo_id = ? AND q.status = \'PENDENTE\') AS my_request
        FROM offers o JOIN users u ON u.id = o.donor_id JOIN regions r ON r.id = o.region_id
        WHERE ' . implode(' AND ', $where), array_merge([$ngo['id']], $params));
    $home = $ngo['region_id'] ? fetch_one('SELECT lat, lng FROM regions WHERE id = ?', [$ngo['region_id']]) : null;
    foreach ($rows as &$row) {
        $row['distance'] = $home ? distance_km((float)$home['lat'], (float)$home['lng'], (float)$row['lat'], (float)$row['lng']) : null;
        unset($row['lat'], $row['lng']);
    }
    unset($row);
    $max = (float)($f['max_km'] ?? 0);
    if ($max > 0 && $home) $rows = array_values(array_filter($rows, fn($r) => $r['distance'] <= $max));
    $sort = $f['sort'] ?? 'deadline';
    usort($rows, function ($a, $b) use ($sort) {
        if ($sort === 'distance' && $a['distance'] !== null) return $a['distance'] <=> $b['distance'];
        if ($sort === 'recent') return strcmp($b['created_at'], $a['created_at']);
        return strcmp($a['pickup_end'], $b['pickup_end']);
    });
    return $rows;
}

/** Linha do tempo de uma oferta, montada a partir dos eventos de sucesso da auditoria. */
function offer_timeline(int $offerId): array {
    return fetch_all('SELECT a.*, u.name AS actor_name, u.role AS actor_role FROM audit_log a LEFT JOIN users u ON u.id = a.actor_id
        WHERE a.offer_id = ? AND a.result = \'SUCESSO\' ORDER BY a.id', [$offerId]);
}

/**
 * RF15 / RN08: relatório calculado somente a partir do banco.
 * $scope: ADMIN (tudo), DOADOR (ofertas do doador) ou ONG (recebimentos da ONG).
 */
function build_report(array $actor, string $from, string $to): array {
    $start = $from . ' 00:00:00'; $end = $to . ' 23:59:59';
    $offerFilter = ''; $offerParams = [$start, $end];
    $receiptFilter = ''; $receiptParams = [$start, $end];
    if ($actor['role'] === 'DOADOR') { $offerFilter = ' AND o.donor_id = ?'; $offerParams[] = $actor['id']; $receiptFilter = ' AND c.donor_id = ?'; $receiptParams[] = $actor['id']; }
    if ($actor['role'] === 'ONG') { $receiptFilter = ' AND c.ngo_id = ?'; $receiptParams[] = $actor['id']; }

    $r = ['from' => $from, 'to' => $to, 'role' => $actor['role']];
    if ($actor['role'] !== 'ONG') {
        $byStatus = fetch_all("SELECT status, COUNT(*) n FROM offers o WHERE o.created_at BETWEEN ? AND ? $offerFilter GROUP BY status", $offerParams);
        $s = array_fill_keys(['DISPONIVEL', 'RESERVADA', 'EM_RETIRADA', 'CONCLUIDA', 'EXPIRADA', 'CANCELADA', 'INCIDENTE'], 0);
        foreach ($byStatus as $row) $s[$row['status']] = (int)$row['n'];
        $published = array_sum($s);
        $r['offers_by_status'] = $s;
        $r['published'] = $published;
        $r['completion_rate'] = $published ? $s['CONCLUIDA'] / $published * 100 : null;
        $r['expiration_rate'] = $published ? $s['EXPIRADA'] / $published * 100 : null;
        $r['cancel_rate'] = $published ? $s['CANCELADA'] / $published * 100 : null;
        $t = fetch_one("SELECT AVG((julianday(fr.first_at) - julianday(o.created_at)) * 24) h, COUNT(*) n FROM offers o
            JOIN (SELECT offer_id, MIN(created_at) first_at FROM requests GROUP BY offer_id) fr ON fr.offer_id = o.id
            WHERE o.created_at BETWEEN ? AND ? $offerFilter", $offerParams);
        $r['avg_hours_first_request'] = $t['n'] ? (float)$t['h'] : null;
        $r['by_category'] = fetch_all("SELECT category, COUNT(*) published, SUM(status = 'CONCLUIDA') concluded, SUM(status = 'EXPIRADA') expired,
            SUM(status = 'CANCELADA') cancelled FROM offers o WHERE o.created_at BETWEEN ? AND ? $offerFilter GROUP BY category ORDER BY published DESC", $offerParams);
    } else {
        $rq = fetch_all('SELECT status, COUNT(*) n FROM requests WHERE ngo_id = ? AND created_at BETWEEN ? AND ? GROUP BY status', [$actor['id'], $start, $end]);
        $s = array_fill_keys(['PENDENTE', 'APROVADA', 'RECUSADA', 'CANCELADA', 'ENCERRADA', 'CONCLUIDA'], 0);
        foreach ($rq as $row) $s[$row['status']] = (int)$row['n'];
        $r['requests_by_status'] = $s;
        $total = array_sum($s);
        $r['requests_total'] = $total;
        $r['approval_rate'] = $total ? ($s['APROVADA'] + $s['CONCLUIDA']) / $total * 100 : null;
    }
    $c = fetch_one("SELECT COUNT(*) n, AVG((julianday(c.received_at) - julianday(c.published_at)) * 24) h, COUNT(DISTINCT c.ngo_id) ngos
        FROM receipts c WHERE c.received_at BETWEEN ? AND ? $receiptFilter", $receiptParams);
    $r['concluded'] = (int)$c['n'];
    $r['avg_hours_conclusion'] = $c['n'] ? (float)$c['h'] : null;
    $r['active_ngos'] = (int)$c['ngos'];
    $r['quantity_by_unit'] = fetch_all("SELECT unit, SUM(quantity_received) total, COUNT(*) n FROM receipts c
        WHERE c.received_at BETWEEN ? AND ? $receiptFilter GROUP BY unit ORDER BY unit", $receiptParams);
    $r['by_partner'] = fetch_all("SELECT " . ($actor['role'] === 'ONG' ? 'd.name' : 'n.name') . " AS partner, COUNT(*) n, GROUP_CONCAT(DISTINCT c.unit) units
        FROM receipts c JOIN users d ON d.id = c.donor_id JOIN users n ON n.id = c.ngo_id
        WHERE c.received_at BETWEEN ? AND ? $receiptFilter GROUP BY partner ORDER BY n DESC", $receiptParams);
    $r['receipts'] = fetch_all("SELECT c.*, d.name AS donor_name, n.name AS ngo_name FROM receipts c JOIN users d ON d.id = c.donor_id JOIN users n ON n.id = c.ngo_id
        WHERE c.received_at BETWEEN ? AND ? $receiptFilter ORDER BY c.received_at DESC", $receiptParams);
    // Painel de impacto (somente comprovantes emitidos; nada é estimado).
    $monthEnd = date('Y-m', strtotime($to));
    $months = [];
    for ($i = 5; $i >= 0; $i--) $months[date('Y-m', strtotime("$monthEnd-01 -$i months"))] = 0;
    $mParams = $receiptParams; $mParams[0] = array_key_first($months) . '-01 00:00:00'; $mParams[1] = $end;
    foreach (fetch_all("SELECT strftime('%Y-%m', c.received_at) m, COUNT(*) n FROM receipts c WHERE c.received_at BETWEEN ? AND ? $receiptFilter GROUP BY m", $mParams) as $row)
        if (isset($months[$row['m']])) $months[$row['m']] = (int)$row['n'];
    $r['monthly_concluded'] = $months;
    $r['received_by_category'] = fetch_all("SELECT c.category, c.unit, COUNT(*) n, SUM(c.quantity_received) total FROM receipts c
        WHERE c.received_at BETWEEN ? AND ? $receiptFilter GROUP BY c.category, c.unit ORDER BY n DESC, total DESC", $receiptParams);
    return $r;
}
