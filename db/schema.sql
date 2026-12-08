DROP TABLE IF EXISTS notifications, claims, payments, beneficiaries, dependants, policies, products, users CASCADE;

CREATE TABLE users (
    id            SERIAL PRIMARY KEY,
    full_name     TEXT NOT NULL,
    email         TEXT NOT NULL UNIQUE,
    phone         TEXT NOT NULL,
    dob           DATE NOT NULL,
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'customer' CHECK (role IN ('customer','admin')),
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE products (
    id           SERIAL PRIMARY KEY,
    code         TEXT NOT NULL UNIQUE,
    name         TEXT NOT NULL,
    category     TEXT NOT NULL,
    description  TEXT NOT NULL,
    kind         TEXT NOT NULL CHECK (kind IN ('rate','flat','savings')),
    base         NUMERIC(12,4) NOT NULL,   -- rate: % of sum insured; flat: yearly premium; savings: minimum monthly
    min_premium  NUMERIC(12,2) NOT NULL DEFAULT 0,
    min_sum      NUMERIC(14,2) NOT NULL DEFAULT 0,
    max_sum      NUMERIC(14,2) NOT NULL DEFAULT 0,
    min_age      INT NOT NULL DEFAULT 18,
    max_age      INT NOT NULL DEFAULT 75,
    waiting_days INT NOT NULL DEFAULT 0,
    age_rated    BOOLEAN NOT NULL DEFAULT false,
    smoker_rated BOOLEAN NOT NULL DEFAULT false,
    family_rated BOOLEAN NOT NULL DEFAULT false,
    active       BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE policies (
    id          SERIAL PRIMARY KEY,
    user_id     INT NOT NULL REFERENCES users(id),
    product_id  INT NOT NULL REFERENCES products(id),
    sum_insured NUMERIC(14,2) NOT NULL,
    premium     NUMERIC(12,2) NOT NULL,     -- per instalment, before levies
    frequency   TEXT NOT NULL CHECK (frequency IN ('monthly','annual')),
    smoker      BOOLEAN NOT NULL DEFAULT false,
    dependants  INT NOT NULL DEFAULT 0,
    subject     TEXT NOT NULL DEFAULT '',   -- number plate, property address, destination ...
    status      TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','active','lapsed','cancelled')),
    start_date  DATE,
    paid_until  DATE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE payments (
    id           SERIAL PRIMARY KEY,
    policy_id    INT NOT NULL REFERENCES policies(id),
    amount       NUMERIC(12,2) NOT NULL,
    levies       NUMERIC(12,2) NOT NULL,
    reference    TEXT NOT NULL UNIQUE,
    period_start DATE NOT NULL,
    period_end   DATE NOT NULL,
    paid_at      TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE beneficiaries (
    id        SERIAL PRIMARY KEY,
    policy_id INT NOT NULL REFERENCES policies(id) ON DELETE CASCADE,
    full_name TEXT NOT NULL,
    relation  TEXT NOT NULL,
    share     INT NOT NULL CHECK (share BETWEEN 1 AND 100)
);

CREATE TABLE dependants (
    id        SERIAL PRIMARY KEY,
    user_id   INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    full_name TEXT NOT NULL,
    relation  TEXT NOT NULL,
    dob       DATE NOT NULL
);

CREATE TABLE claims (
    id            SERIAL PRIMARY KEY,
    policy_id     INT NOT NULL REFERENCES policies(id),
    incident_date DATE NOT NULL,
    description   TEXT NOT NULL,
    amount        NUMERIC(14,2) NOT NULL CHECK (amount > 0),
    approved      NUMERIC(14,2),
    status        TEXT NOT NULL DEFAULT 'submitted' CHECK (status IN ('submitted','approved','rejected','paid')),
    note          TEXT NOT NULL DEFAULT '',
    document      TEXT,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE notifications (
    id         SERIAL PRIMARY KEY,
    user_id    INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message    TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (user_id, message)
);
