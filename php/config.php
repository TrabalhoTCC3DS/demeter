<?php
/**
 * CONFIGURAÇÃO: nome do sistema, versão do banco, listas fixas (perfis, categorias, unidades,
 * situações), as 130 regiões com coordenadas e a criação/migração automática do banco.
 */
// Configuração central do Deméter.
// O caminho do banco pode ser trocado pela variável de ambiente DEMETER_DB
// (usado pelos testes automatizados para não tocar no banco de demonstração).
define('DB_FILE', getenv('DEMETER_DB') ?: __DIR__ . '/../database/demeter.sqlite');
const APP_NAME = 'Deméter';
const APP_TAGLINE = 'Doação planejada de alimentos entre comércios e ONGs';
const SCHEMA_VERSION = 4;
// Coordenadas aproximadas do centro de cada bairro ou cidade (graus decimais), agrupadas por zona/região.
// A ordem das zonas é a ordem em que aparecem nas listas de seleção.
const REGIONS = [
    'Centro' => [
        ['Sé / Centro', -23.5503, -46.6340], ['Bela Vista', -23.5614, -46.6476], ['Liberdade', -23.5587, -46.6350],
        ['Brás', -23.5440, -46.6160], ['República', -23.5440, -46.6420], ['Consolação', -23.5530, -46.6600],
        ['Santa Cecília', -23.5370, -46.6530], ['Bom Retiro', -23.5270, -46.6380], ['Cambuci', -23.5660, -46.6200],
        ['Pari', -23.5290, -46.6170],
    ],
    'Zona Leste' => [
        ['Mooca', -23.5590, -46.5990], ['Tatuapé', -23.5400, -46.5760], ['Penha', -23.5260, -46.5440],
        ['Itaquera', -23.5390, -46.4550], ['São Miguel Paulista', -23.4980, -46.4440], ['Belém', -23.5420, -46.5950],
        ['Água Rasa', -23.5580, -46.5760], ['Carrão', -23.5520, -46.5420], ['Vila Formosa', -23.5650, -46.5450],
        ['Aricanduva', -23.5770, -46.5100], ['Vila Matilde', -23.5320, -46.5280], ['Vila Prudente', -23.5830, -46.5800],
        ['São Lucas', -23.5970, -46.5530], ['Sapopemba', -23.6050, -46.5160], ['Cangaíba', -23.5040, -46.5260],
        ['Ponte Rasa', -23.5100, -46.5000], ['Ermelino Matarazzo', -23.4920, -46.4800], ['Artur Alvim', -23.5400, -46.4840],
        ['Cidade Líder', -23.5600, -46.4880], ['Parque do Carmo', -23.5780, -46.4680], ['Vila Jacuí', -23.5040, -46.4540],
        ['Jardim Helena', -23.4840, -46.4210], ['Vila Curuçá', -23.5100, -46.4170], ['Itaim Paulista', -23.4990, -46.3990],
        ['Guaianases', -23.5410, -46.4120], ['Lajeado', -23.5370, -46.3970], ['José Bonifácio', -23.5540, -46.4390],
        ['Cidade Tiradentes', -23.5820, -46.4060], ['Iguatemi', -23.6000, -46.4380], ['São Mateus', -23.6090, -46.4780],
        ['São Rafael', -23.6300, -46.4580],
    ],
    'Zona Norte' => [
        ['Santana', -23.5020, -46.6250], ['Freguesia do Ó', -23.4990, -46.6980], ['Tucuruvi', -23.4800, -46.6040],
        ['Mandaqui', -23.4880, -46.6330], ['Vila Guilherme', -23.5090, -46.6060], ['Vila Maria', -23.5130, -46.5870],
        ['Vila Medeiros', -23.4920, -46.5860], ['Jaçanã', -23.4630, -46.5810], ['Tremembé', -23.4520, -46.6080],
        ['Casa Verde', -23.5080, -46.6560], ['Limão', -23.5010, -46.6720], ['Cachoeirinha', -23.4720, -46.6610],
        ['Brasilândia', -23.4630, -46.6870], ['Pirituba', -23.4870, -46.7250], ['Jaraguá', -23.4560, -46.7380],
        ['Perus', -23.4040, -46.7540],
    ],
    'Zona Sul' => [
        ['Vila Mariana', -23.5890, -46.6340], ['Ipiranga', -23.5890, -46.6060], ['Jabaquara', -23.6460, -46.6410],
        ['Santo Amaro', -23.6540, -46.7090], ['Campo Limpo', -23.6400, -46.7600], ['Capão Redondo', -23.6720, -46.7790],
        ['Moema', -23.6010, -46.6640], ['Saúde', -23.6180, -46.6370], ['Cursino', -23.6250, -46.6150],
        ['Sacomã', -23.6010, -46.6020], ['Campo Belo', -23.6230, -46.6680], ['Cidade Ademar', -23.6680, -46.6480],
        ['Pedreira', -23.6970, -46.6630], ['Socorro', -23.6780, -46.7050], ['Vila Andrade', -23.6280, -46.7350],
        ['Jardim São Luís', -23.6600, -46.7420], ['Jardim Ângela', -23.7000, -46.7740], ['Cidade Dutra', -23.7100, -46.7010],
        ['Grajaú', -23.7680, -46.6950], ['Parelheiros', -23.8270, -46.7270],
    ],
    'Zona Oeste' => [
        ['Pinheiros', -23.5670, -46.7020], ['Lapa', -23.5270, -46.7040], ['Butantã', -23.5710, -46.7080],
        ['Perdizes', -23.5360, -46.6780], ['Barra Funda', -23.5258, -46.6667], ['Jardim Paulista', -23.5700, -46.6620],
        ['Itaim Bibi', -23.5850, -46.6800], ['Alto de Pinheiros', -23.5500, -46.7110], ['Vila Leopoldina', -23.5280, -46.7310],
        ['Jaguaré', -23.5480, -46.7520], ['Rio Pequeno', -23.5650, -46.7550], ['Morumbi', -23.6000, -46.7200],
        ['Vila Sônia', -23.5970, -46.7400], ['Raposo Tavares', -23.5900, -46.7800],
    ],
    'Grande SP — Leste e Alto Tietê' => [
        ['Guarulhos', -23.4630, -46.5330], ['Arujá', -23.3960, -46.3210], ['Itaquaquecetuba', -23.4860, -46.3480],
        ['Poá', -23.5280, -46.3450], ['Ferraz de Vasconcelos', -23.5410, -46.3690], ['Suzano', -23.5420, -46.3110],
        ['Mogi das Cruzes', -23.5230, -46.1880],
    ],
    'Grande SP — ABC' => [
        ['Santo André', -23.6640, -46.5380], ['São Bernardo do Campo', -23.6940, -46.5650], ['São Caetano do Sul', -23.6230, -46.5510],
        ['Diadema', -23.6860, -46.6200], ['Mauá', -23.6680, -46.4610], ['Ribeirão Pires', -23.7110, -46.4130],
        ['Rio Grande da Serra', -23.7440, -46.3980],
    ],
    'Grande SP — Oeste' => [
        ['Osasco', -23.5330, -46.7920], ['Carapicuíba', -23.5230, -46.8360], ['Barueri', -23.5110, -46.8760],
        ['Jandira', -23.5280, -46.9020], ['Itapevi', -23.5490, -46.9340], ['Santana de Parnaíba', -23.4440, -46.9170],
        ['Cotia', -23.6040, -46.9190], ['Taboão da Serra', -23.6260, -46.7910], ['Embu das Artes', -23.6490, -46.8520],
        ['Itapecerica da Serra', -23.7170, -46.8490],
    ],
    'Grande SP — Norte' => [
        ['Caieiras', -23.3640, -46.7400], ['Franco da Rocha', -23.3220, -46.7290], ['Francisco Morato', -23.2810, -46.7450],
        ['Mairiporã', -23.3190, -46.5870],
    ],
    'Baixada Santista' => [
        ['Santos', -23.9600, -46.3330], ['São Vicente', -23.9630, -46.3920], ['Guarujá', -23.9930, -46.2560],
        ['Praia Grande', -24.0060, -46.4030], ['Cubatão', -23.8950, -46.4250],
    ],
    'Interior' => [
        ['Campinas', -22.9060, -47.0610], ['Jundiaí', -23.1860, -46.8840], ['Sorocaba', -23.5020, -47.4580],
        ['São José dos Campos', -23.1790, -45.8870], ['Piracicaba', -22.7250, -47.6490], ['Ribeirão Preto', -21.1770, -47.8100],
    ],
];
const MAX_LOGIN_ATTEMPTS = 5;
const LOCK_MINUTES = 15;
// Solicitação pública de cadastro (sempre sujeita à aprovação do administrador).
// Se a orientação decidir que não haverá tela pública de cadastro, troque true por false na linha abaixo:
// as contas passam a ser criadas apenas pelo administrador. (Os testes também podem desligar com
// a variável de ambiente DEMETER_PUBLIC_REGISTRATION=0.)
define('ALLOW_PUBLIC_REGISTRATION', getenv('DEMETER_PUBLIC_REGISTRATION') === '0' ? false : true);

date_default_timezone_set('America/Sao_Paulo');

/**
 * Conexão única com o SQLite (criada na primeira chamada): erros como exceção, chaves estrangeiras
 * ativas, modo WAL e espera de até 10 s quando o banco está ocupado.
 */
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $folder = dirname(DB_FILE);
        if (!is_dir($folder)) mkdir($folder, 0777, true);
        $pdo = new PDO('sqlite:' . DB_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, 10);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 10000');
        $pdo->exec('PRAGMA journal_mode = WAL');
    }
    return $pdo;
}

/** Cria as tabelas (se ainda não existirem) e a lista de regiões. */
function setup_database(): void {
    $pdo = db();
    $version = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version >= SCHEMA_VERSION) return;
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    // Migração da versão 2 -> 3 (bancos criados antes da revisão final): adiciona colunas novas.
    $add = ['users' => ['good_practices_declared_at TEXT'], 'offers' => ['storage_instructions TEXT'],
        'receipts' => ['received_by_name TEXT', 'condition_check TEXT']];
    foreach ($add as $table => $columns) {
        $existing = array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(), 'name');
        foreach ($columns as $def) {
            if (!in_array(strtok($def, ' '), $existing, true)) $pdo->exec("ALTER TABLE $table ADD COLUMN $def");
        }
    }
    // Regiões (bairros da capital por zona, cidades da Grande SP, Baixada Santista e interior).
    // Versão 4: coluna "zone"; a lista é mesclada sem apagar nem renumerar as regiões já existentes.
    $existing = array_column($pdo->query('PRAGMA table_info(regions)')->fetchAll(), 'name');
    if (!in_array('zone', $existing, true)) $pdo->exec('ALTER TABLE regions ADD COLUMN zone TEXT');
    $stmt = $pdo->prepare('INSERT INTO regions (name, lat, lng, zone) VALUES (?, ?, ?, ?)
        ON CONFLICT(name) DO UPDATE SET zone = excluded.zone');
    $pdo->beginTransaction();
    foreach (REGIONS as $zone => $list) foreach ($list as [$name, $lat, $lng]) $stmt->execute([$name, $lat, $lng, $zone]);
    $pdo->commit();
    $pdo->exec('PRAGMA user_version = ' . SCHEMA_VERSION);
}
