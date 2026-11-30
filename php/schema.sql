-- Deméter - esquema do banco SQLite (versão 4; a coluna regions.zone e as regiões vêm de config.php)
-- Executado automaticamente por setup_database() quando o banco é criado.
-- Datas são gravadas no horário de São Paulo, no formato 'AAAA-MM-DD HH:MM:SS'.

PRAGMA foreign_keys = ON;

-- Bairros/regiões com coordenadas aproximadas do centro do bairro.
-- Usado apenas para estimar distância em linha reta (sem mapa e sem GPS).
CREATE TABLE IF NOT EXISTS regions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  lat REAL NOT NULL,
  lng REAL NOT NULL,
  zone TEXT
);

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  uuid TEXT NOT NULL UNIQUE,
  code TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,                 -- nome institucional
  responsible TEXT NOT NULL,          -- pessoa responsável
  email TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL CHECK (role IN ('DOADOR', 'ONG', 'ADMIN')),
  status TEXT NOT NULL DEFAULT 'PENDENTE' CHECK (status IN ('PENDENTE', 'ATIVO', 'BLOQUEADO')),
  phone TEXT,
  document TEXT,                      -- CNPJ (obrigatório para doador e ONG)
  address TEXT,                       -- endereço institucional completo (dado restrito)
  region_id INTEGER REFERENCES regions(id),
  must_change_password INTEGER NOT NULL DEFAULT 0,
  failed_logins INTEGER NOT NULL DEFAULT 0,
  locked_until TEXT,
  privacy_accepted_at TEXT,
  good_practices_declared_at TEXT,    -- declaração de boas práticas/condições para participar
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS offers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  uuid TEXT NOT NULL UNIQUE,
  code TEXT NOT NULL UNIQUE,          -- código público, ex.: DOA-2026-000001
  donor_id INTEGER NOT NULL REFERENCES users(id),
  title TEXT NOT NULL,
  category TEXT NOT NULL,
  description TEXT NOT NULL,
  quantity REAL NOT NULL CHECK (quantity > 0),
  unit TEXT NOT NULL,
  conservation TEXT NOT NULL CHECK (conservation IN ('AMBIENTE', 'REFRIGERADO', 'CONGELADO')),
  allergens TEXT,
  prepared_at TEXT,                   -- data/hora de produção ou fabricação
  storage_instructions TEXT,          -- instruções de armazenamento/manipulação
  expires_at TEXT NOT NULL,           -- validade do alimento
  pickup_start TEXT NOT NULL,         -- janela de retirada
  pickup_end TEXT NOT NULL,
  pickup_address TEXT NOT NULL,       -- endereço completo: só para a ONG aprovada, doador e admin
  region_id INTEGER NOT NULL REFERENCES regions(id),
  eligibility_declared INTEGER NOT NULL DEFAULT 0 CHECK (eligibility_declared = 1),
  status TEXT NOT NULL DEFAULT 'DISPONIVEL' CHECK (status IN
    ('DISPONIVEL', 'RESERVADA', 'EM_RETIRADA', 'CONCLUIDA', 'EXPIRADA', 'CANCELADA', 'INCIDENTE')),
  status_before_incident TEXT,
  cancel_reason TEXT,
  version INTEGER NOT NULL DEFAULT 1,
  picked_up_at TEXT,
  picked_up_by INTEGER REFERENCES users(id),
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL,
  CHECK (pickup_start < pickup_end),
  CHECK (pickup_end <= expires_at)
);
CREATE INDEX IF NOT EXISTS idx_offers_status ON offers(status, pickup_end);
CREATE INDEX IF NOT EXISTS idx_offers_category ON offers(category);
CREATE INDEX IF NOT EXISTS idx_offers_region ON offers(region_id);
CREATE INDEX IF NOT EXISTS idx_offers_donor ON offers(donor_id);

CREATE TABLE IF NOT EXISTS requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  uuid TEXT NOT NULL UNIQUE,
  code TEXT NOT NULL UNIQUE,          -- ex.: SOL-2026-000001
  offer_id INTEGER NOT NULL REFERENCES offers(id),
  ngo_id INTEGER NOT NULL REFERENCES users(id),
  message TEXT,
  status TEXT NOT NULL DEFAULT 'PENDENTE' CHECK (status IN
    ('PENDENTE', 'APROVADA', 'RECUSADA', 'CANCELADA', 'ENCERRADA', 'CONCLUIDA')),
  decision_reason TEXT,
  decided_at TEXT,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);
-- Integridade (RNF03): no máximo UMA solicitação aprovada/concluída por oferta.
CREATE UNIQUE INDEX IF NOT EXISTS uq_requests_one_approved
  ON requests(offer_id) WHERE status IN ('APROVADA', 'CONCLUIDA');
-- Uma ONG não pode ter duas solicitações pendentes para a mesma oferta.
CREATE UNIQUE INDEX IF NOT EXISTS uq_requests_one_pending
  ON requests(offer_id, ngo_id) WHERE status = 'PENDENTE';
CREATE INDEX IF NOT EXISTS idx_requests_ngo ON requests(ngo_id, status);

CREATE TABLE IF NOT EXISTS receipts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  uuid TEXT NOT NULL UNIQUE,
  code TEXT NOT NULL UNIQUE,          -- ex.: CMP-2026-000001
  offer_id INTEGER NOT NULL UNIQUE REFERENCES offers(id),
  request_id INTEGER NOT NULL UNIQUE REFERENCES requests(id),
  donor_id INTEGER NOT NULL REFERENCES users(id),
  ngo_id INTEGER NOT NULL REFERENCES users(id),
  food_title TEXT NOT NULL,
  category TEXT NOT NULL,
  quantity_offered REAL NOT NULL,
  quantity_received REAL NOT NULL CHECK (quantity_received > 0),
  unit TEXT NOT NULL,
  published_at TEXT NOT NULL,
  approved_at TEXT NOT NULL,
  picked_up_at TEXT NOT NULL,
  received_at TEXT NOT NULL,
  confirmed_by INTEGER NOT NULL REFERENCES users(id),
  received_by_name TEXT,              -- pessoa que recebeu fisicamente o alimento
  condition_check TEXT,               -- CONFORME ou RESSALVA (condições conferidas no recebimento)
  notes TEXT,
  hash TEXT NOT NULL,                 -- SHA-256 do conteúdo, para conferência
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id),
  type TEXT NOT NULL,
  message TEXT NOT NULL,
  link TEXT,
  read_at TEXT,
  created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id, read_at);

CREATE TABLE IF NOT EXISTS incidents (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  uuid TEXT NOT NULL UNIQUE,
  code TEXT NOT NULL UNIQUE,          -- ex.: INC-2026-000001
  offer_id INTEGER REFERENCES offers(id),
  reporter_id INTEGER NOT NULL REFERENCES users(id),
  type TEXT NOT NULL CHECK (type IN ('SANITARIO', 'LOGISTICO', 'CADASTRAL', 'DADOS_PESSOAIS', 'OUTRO')),
  description TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'ABERTO' CHECK (status IN ('ABERTO', 'EM_ANALISE', 'RESOLVIDO')),
  resolution TEXT,
  outcome TEXT,                       -- RETOMAR, CANCELAR_OFERTA ou SEM_ALTERACAO
  resolved_by INTEGER REFERENCES users(id),
  resolved_at TEXT,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

-- Registro de auditoria: somente inclusão (RN06).
CREATE TABLE IF NOT EXISTS audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  actor_id INTEGER REFERENCES users(id),
  action TEXT NOT NULL,
  entity TEXT NOT NULL,
  entity_id INTEGER,
  offer_id INTEGER,
  result TEXT NOT NULL DEFAULT 'SUCESSO',
  details TEXT,
  ip TEXT,
  created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_audit_offer ON audit_log(offer_id);
CREATE INDEX IF NOT EXISTS idx_audit_created ON audit_log(created_at);

CREATE TRIGGER IF NOT EXISTS audit_log_no_update BEFORE UPDATE ON audit_log
BEGIN SELECT RAISE(ABORT, 'O registro de auditoria nao pode ser alterado.'); END;
CREATE TRIGGER IF NOT EXISTS audit_log_no_delete BEFORE DELETE ON audit_log
BEGIN SELECT RAISE(ABORT, 'O registro de auditoria nao pode ser apagado.'); END;

-- Comprovantes também são imutáveis depois de emitidos.
CREATE TRIGGER IF NOT EXISTS receipts_no_update BEFORE UPDATE ON receipts
BEGIN SELECT RAISE(ABORT, 'Comprovante emitido nao pode ser alterado.'); END;
CREATE TRIGGER IF NOT EXISTS receipts_no_delete BEFORE DELETE ON receipts
BEGIN SELECT RAISE(ABORT, 'Comprovante emitido nao pode ser apagado.'); END;

-- Pedidos de redefinição de senha (atendidos pelo administrador).
CREATE TABLE IF NOT EXISTS password_reset_requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id),
  status TEXT NOT NULL DEFAULT 'PENDENTE' CHECK (status IN ('PENDENTE', 'ATENDIDO')),
  created_at TEXT NOT NULL,
  handled_at TEXT,
  handled_by INTEGER REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS counters (
  name TEXT PRIMARY KEY,
  value INTEGER NOT NULL
);

PRAGMA user_version = 3;
