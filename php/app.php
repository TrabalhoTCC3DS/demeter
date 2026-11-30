<?php
/**
 * INICIALIZAÇÃO E CAMADA WEB.
 *
 * - Prepara o banco (setup_database), a sessão segura (cookie HttpOnly e SameSite) e os cabeçalhos
 *   de segurança.
 * - Roda as rotinas automáticas a cada acesso: expiração de ofertas vencidas (RN10) e avisos de prazo.
 * - Funções auxiliares das telas: escape de HTML, mensagens, formatação de datas e números, ícones.
 * - handle_action(): recebe os formulários (POST), valida o token CSRF e chama a regra de negócio
 *   em services.php. As telas nunca alteram o banco diretamente.
 */
require_once __DIR__ . '/services.php';
require_once __DIR__ . '/lib/icons.php';
setup_database();

if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_name('DEMETERSESS');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
    session_start();
}
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Expira automaticamente ofertas vencidas a cada acesso (RN10).
expire_offers();
// Avisos de prazo (janela de retirada terminando em até 3 h), sem duplicar.
deadline_reminders();

// ---------------------------------------------------------------- helpers de tela

/** Escapa texto para HTML (evita XSS). Use em TODO dado vindo do usuário ou do banco antes de exibir. */
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
/** Redireciona o navegador para outra página e encerra o script (padrão POST → redirect → GET). */
function go(string $url = 'index.php'): never { header('Location: ' . $url); exit; }
/** Guarda uma mensagem (sucesso ou erro) na sessão para ser exibida uma única vez na próxima página. */
function flash(string $message, string $type = 'ok'): void { $_SESSION['flash'] = [$message, $type]; }
/** Devolve o valor que o usuário tinha digitado no formulário, para não perder o que foi preenchido após um erro. */
function old(string $key, $default = '') { return $_SESSION['old'][$key] ?? $default; }
/** Token aleatório da sessão usado contra CSRF: todo formulário POST precisa devolver este valor. */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
/** Campo oculto com o token CSRF, para colocar dentro dos formulários. */
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
/** Campos ocultos de um formulário de ação: token CSRF + nome da ação tratada em handle_action(). */
function form_action(string $action): string { return csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '">'; }

/** Usuário logado, sempre recarregado do banco (bloqueio vale imediatamente). */
function current_user(): ?array {
    static $cache = false;
    if ($cache !== false) return $cache;
    $id = $_SESSION['user_id'] ?? null;
    $user = $id ? find_user((int)$id) : null;
    if ($user && $user['status'] !== 'ATIVO') { $user = null; unset($_SESSION['user_id']); }
    if ($user && isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) { $user = null; unset($_SESSION['user_id']); }
    $_SESSION['last_seen'] = time();
    return $cache = $user;
}
/** Exige usuário logado; sem login, manda para a tela de entrada com uma mensagem. */
function require_login(): array {
    $u = current_user();
    if (!$u) { flash('Faça login para continuar.', 'error'); go('index.php?view=login'); }
    return $u;
}

/** Data e hora no formato brasileiro (dd/mm/aaaa hh:mm); "—" quando vazio. */
function fmt_dt(?string $v): string { return $v ? date('d/m/Y H:i', strtotime($v)) : '—'; }
/** Somente a data no formato brasileiro (dd/mm/aaaa); "—" quando vazio. */
function fmt_date(?string $v): string { return $v ? date('d/m/Y', strtotime($v)) : '—'; }
/** Converte data do banco para o formato do campo <input type="datetime-local">. */
function dt_input(?string $v): string { return $v ? date('Y-m-d\TH:i', strtotime($v)) : ''; }
/** Percentual com uma casa decimal e vírgula (ex.: 25,0%); "—" quando não há base de cálculo. */
function fmt_pct(?float $v): string { return $v === null ? '—' : number_format($v, 1, ',', '.') . '%'; }
/** Duração em horas (até 48 h) ou em dias, para os indicadores de tempo dos relatórios. */
function fmt_hours(?float $v): string {
    if ($v === null) return '—';
    return $v < 48 ? number_format($v, 1, ',', '.') . ' h' : number_format($v / 24, 1, ',', '.') . ' dias';
}

const OFFER_STATUS = ['DISPONIVEL' => 'Disponível', 'RESERVADA' => 'Reservada', 'EM_RETIRADA' => 'Em retirada', 'CONCLUIDA' => 'Concluída',
    'EXPIRADA' => 'Expirada', 'CANCELADA' => 'Cancelada', 'INCIDENTE' => 'Incidente'];
const REQUEST_STATUS = ['PENDENTE' => 'Aguardando decisão', 'APROVADA' => 'Aprovada', 'RECUSADA' => 'Recusada', 'CANCELADA' => 'Cancelada',
    'ENCERRADA' => 'Encerrada', 'CONCLUIDA' => 'Concluída'];
const INCIDENT_STATUS = ['ABERTO' => 'Aberto', 'EM_ANALISE' => 'Em análise', 'RESOLVIDO' => 'Resolvido'];
const USER_STATUS = ['PENDENTE' => 'Pendente', 'ATIVO' => 'Ativo', 'BLOQUEADO' => 'Bloqueado'];

/** Selo de status com texto (cor não é o único indicador). */
/** Alerta de prazo (ofertas disponíveis ou reservadas): fim da janela de retirada em até 24 h, ou validade vencendo hoje. */
function deadline_alert(array $o): string {
    if (!in_array($o['status'] ?? '', ['DISPONIVEL', 'RESERVADA'], true) || empty($o['pickup_end'])) return '';
    $left = strtotime($o['pickup_end']) - time();
    if ($left > 0 && $left <= 86400) {
        $h = intdiv($left, 3600); $m = intdiv($left % 3600, 60);
        $txt = $h >= 1 ? ($h . ' h' . ($m && $h < 3 ? ' ' . $m . ' min' : '')) : max(1, $m) . ' min';
        return '<span class="deadline' . ($left <= 3 * 3600 ? ' urgent' : '') . '">' . icon('timer') . ' Retirada termina em ' . $txt . '</span>';
    }
    if (!empty($o['expires_at']) && date('Y-m-d', strtotime($o['expires_at'])) === date('Y-m-d') && strtotime($o['expires_at']) > time())
        return '<span class="deadline urgent">' . icon('timer') . ' Vence hoje às ' . date('H:i', strtotime($o['expires_at'])) . '</span>';
    return '';
}

/** Etiqueta colorida de situação (ex.: Disponível, Reservada), com o texto vindo da lista de rótulos. */
function badge(string $status, array $labels, string $extra = ''): string {
    return '<span class="status status-' . strtolower(e($status)) . ($extra ? ' ' . $extra : '') . '">' . e($labels[$status] ?? $status) . '</span>';
}

/** Mensagem de retorno (sucesso ou erro) exibida após cada ação. */
function render_flash(?array $flash): string {
    if (!$flash) return '';
    $error = $flash[1] === 'error';
    return '<div class="notice' . ($error ? ' error' : '') . '" role="' . ($error ? 'alert' : 'status') . '"><span aria-hidden="true">' . ($error ? icon('triangle-alert') : icon('check')) . '</span><p>' . e($flash[0]) . '</p></div>';
}

/** Opções do campo de região agrupadas por zona (<optgroup>), com a região escolhida marcada. */
function region_select_options($selected): string {
    $html = ''; $zone = null;
    foreach (region_options() as $r) {
        $z = $r['zone'] ?: 'Outras regiões';
        if ($z !== $zone) { $html .= ($zone !== null ? '</optgroup>' : '') . '<optgroup label="' . e($z) . '">'; $zone = $z; }
        $html .= '<option value="' . (int)$r['id'] . '"' . ((string)$selected === (string)$r['id'] ? ' selected' : '') . '>' . e($r['name']) . '</option>';
    }
    return $html . ($zone !== null ? '</optgroup>' : '');
}

/** Ícone ilustrativo por categoria de alimento. */
function food_icon(string $category): string {
    $name = ['Refeições prontas' => 'soup', 'Hortifrúti' => 'carrot', 'Panificação' => 'croissant', 'Laticínios' => 'milk', 'Carnes e proteínas' => 'drumstick',
        'Mercearia (não perecíveis)' => 'package-open', 'Bebidas' => 'cup-soda', 'Outros' => 'shopping-basket'][$category] ?? 'shopping-basket';
    return icon($name, 'food-ic');
}

/** Texto amigável de cada ação da auditoria, usado na linha do tempo da oferta. */
function event_label(string $action): string {
    return [
        'OFERTA_CRIADA' => 'Oferta publicada', 'OFERTA_EDITADA' => 'Oferta editada', 'OFERTA_CANCELADA' => 'Oferta cancelada',
        'OFERTA_EXPIRADA' => 'Oferta expirada automaticamente', 'SOLICITACAO_CRIADA' => 'Solicitação enviada',
        'SOLICITACAO_APROVADA' => 'Solicitação aprovada — oferta reservada', 'SOLICITACAO_RECUSADA' => 'Solicitação recusada',
        'SOLICITACAO_CANCELADA' => 'Solicitação cancelada pela ONG', 'RETIRADA_REGISTRADA' => 'Retirada registrada',
        'RECEBIMENTO_CONFIRMADO' => 'Recebimento confirmado — doação concluída', 'INCIDENTE_ABERTO' => 'Incidente aberto',
        'INCIDENTE_RESOLVIDO' => 'Incidente resolvido', 'INCIDENTE_EM_ANALISE' => 'Incidente em análise',
        'ADMIN_VISUALIZOU_DADOS_RESTRITOS' => 'Administrador consultou dados restritos',
    ][$action] ?? $action;
}

// ---------------------------------------------------------------- ações (POST)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    // Volta para a página de origem (somente do próprio site, evitando redirecionamento aberto).
    $ref = parse_url($_SERVER['HTTP_REFERER'] ?? '');
    $back = (($ref['host'] ?? '') === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) && isset($ref['query']))
        ? 'index.php?' . $ref['query'] : 'index.php';
    $publicBack = ['login' => 'index.php?view=login', 'register' => ALLOW_PUBLIC_REGISTRATION ? 'index.php?view=register' : 'index.php?view=login', 'forgot' => 'index.php?view=forgot'];
    if (isset($publicBack[$action])) $back = $publicBack[$action];
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        audit($_SESSION['user_id'] ?? null, 'CSRF_INVALIDO', 'request', null, null, $action, 'NEGADO');
        flash('Sessão expirada ou formulário inválido. Tente novamente.', 'error');
        go('index.php');
    }
    $_SESSION['old'] = $_POST;
    unset($_SESSION['old']['password'], $_SESSION['old']['new_password'], $_SESSION['old']['current_password'], $_SESSION['old']['csrf']);
    try {
        handle_action($action);
    } catch (AppError $err) {
        flash($err->getMessage(), 'error');
        go($back);
    } catch (Throwable $err) {
        error_log('[Deméter] ' . $err);
        flash('Não foi possível concluir a operação. Nenhum dado foi alterado.', 'error');
        go($back);
    }
}

/** Finaliza uma ação com sucesso: limpa o formulário guardado, mostra a mensagem e redireciona. */
function done(string $message, string $url): never {
    unset($_SESSION['old']);
    flash($message);
    go($url);
}

/**
 * Despacha a ação enviada por formulário (campo "action") para a regra de negócio correspondente.
 * Ações públicas (login, cadastro, esqueci a senha) não exigem login; as demais exigem.
 */
function handle_action(string $action): void {
    $public = ['login', 'register', 'forgot'];
    if (in_array($action, $public, true)) {
        if ($action === 'login') {
            if (trim($_POST['email'] ?? '') === '' || ($_POST['password'] ?? '') === '') throw new AppError('Informe o e-mail e a senha.');
            $user = authenticate($_POST['email'] ?? '', $_POST['password'] ?? '');
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['last_seen'] = time();
            unset($_SESSION['old']);
            if ($user['must_change_password']) { flash('Defina uma nova senha para continuar.', 'error'); go('index.php?view=profile'); }
            go('index.php');
        }
        if ($action === 'register') {
            if (!ALLOW_PUBLIC_REGISTRATION) throw new AppError('O cadastro é feito pelo administrador da plataforma.');
            register_user($_POST);
            done('Cadastro enviado! O administrador precisa habilitar sua conta antes do primeiro acesso.', 'index.php?view=login');
        }
        request_password_reset($_POST['email'] ?? '');
        done('Se o e-mail estiver cadastrado, o pedido foi enviado ao administrador, que fornecerá uma senha temporária.', 'index.php?view=login');
    }

    $me = require_login();
    $id = (int)($_POST['id'] ?? 0);
    switch ($action) {
        case 'logout':
            audit((int)$me['id'], 'LOGOUT', 'user', (int)$me['id']);
            session_destroy();
            session_start();
            flash('Você saiu do sistema.');
            go('index.php?view=login');
        case 'create_offer':
            $newId = create_offer($me, $_POST);
            done('Oferta publicada com sucesso.', 'index.php?view=offer&id=' . $newId);
        case 'update_offer':
            update_offer($me, $id, $_POST);
            done('Oferta atualizada.', 'index.php?view=offer&id=' . $id);
        case 'cancel_offer':
            cancel_offer($me, $id, $_POST['reason'] ?? '');
            done('Oferta cancelada. Os envolvidos foram notificados.', 'index.php?view=offer&id=' . $id);
        case 'request_offer':
            request_offer($me, $id, $_POST['message'] ?? '');
            done('Solicitação enviada. Você será notificado quando o doador decidir.', 'index.php?view=offer&id=' . $id);
        case 'approve_request':
            $req = find_request($id);
            approve_request($me, $id);
            done('Solicitação aprovada. A oferta está reservada para esta ONG.', 'index.php?view=offer&id=' . $req['offer_id']);
        case 'reject_request':
            $req = find_request($id);
            reject_request($me, $id, $_POST['reason'] ?? '');
            done('Solicitação recusada. A ONG foi notificada.', 'index.php?view=offer&id=' . $req['offer_id']);
        case 'cancel_request':
            $req = find_request($id);
            cancel_request($me, $id, $_POST['reason'] ?? '');
            done('Solicitação cancelada.', 'index.php?view=offer&id=' . ($req['offer_id'] ?? 0));
        case 'register_pickup':
            register_pickup($me, $id);
            done('Retirada registrada.', 'index.php?view=offer&id=' . $id);
        case 'confirm_receipt':
            $code = confirm_receipt($me, $id, $_POST['quantity_received'] ?? 0, $_POST['notes'] ?? '', $_POST['received_by_name'] ?? '', $_POST['condition_check'] ?? '');
            done("Recebimento confirmado. Comprovante $code emitido.", 'index.php?view=receipt&code=' . $code);
        case 'open_incident':
            $offerId = (int)($_POST['offer_id'] ?? 0) ?: null;
            $code = open_incident($me, $offerId, $_POST['type'] ?? '', $_POST['description'] ?? '');
            done("Incidente $code registrado. O administrador foi notificado.", $offerId ? 'index.php?view=offer&id=' . $offerId : 'index.php?view=incidents');
        case 'update_incident':
            admin_update_incident($me, $id, $_POST['status'] ?? '', $_POST['resolution'] ?? '', $_POST['outcome'] ?? 'SEM_ALTERACAO');
            done('Incidente atualizado.', 'index.php?view=incident&id=' . $id);
        case 'read_notification':
            mark_notification_read($me, $id);
            $n = fetch_one('SELECT link FROM notifications WHERE id = ? AND user_id = ?', [$id, $me['id']]);
            unset($_SESSION['old']);
            go($n['link'] ?? 'index.php?view=notifications');
        case 'read_all_notifications':
            mark_all_notifications_read($me);
            done('Todas as notificações foram marcadas como lidas.', 'index.php?view=notifications');
        case 'update_profile':
            update_profile($me, $_POST);
            done('Dados atualizados.', 'index.php?view=profile');
        case 'change_password':
            change_password($me, $_POST['current_password'] ?? '', $_POST['new_password'] ?? '');
            done('Senha alterada com sucesso.', 'index.php');
        case 'admin_create_user':
            register_user($_POST, $me);
            done('Conta criada e ativa. Informe a senha inicial ao usuário; a troca será exigida no primeiro acesso.', 'index.php?view=admin-users');
        case 'admin_user_status':
            admin_set_user_status($me, $id, $_POST['status'] ?? '');
            done('Situação da conta atualizada.', 'index.php?view=admin-users');
        case 'admin_reset_password':
            $temp = admin_reset_password($me, $id);
            $u = find_user($id);
            done("Senha temporária de {$u['email']}: $temp (comunique ao usuário por canal seguro; a troca será exigida no próximo acesso).", 'index.php?view=admin-users');
        default:
            throw new AppError('Ação desconhecida.');
    }
}
