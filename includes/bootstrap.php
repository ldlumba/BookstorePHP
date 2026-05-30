<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $sessionDir = __DIR__ . '/../data/sessions';
    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0775, true);
    }
    session_save_path($sessionDir);

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => $isSecure ? 'None' : 'Lax',
    ]);
    session_start();
}

const DB_PATH = __DIR__ . '/../data/bookstore.sqlite';

function appConfig(): array
{
    $defaults = [
        'database' => [
            'driver' => 'sqlite',
            'path' => DB_PATH,
        ],
    ];

    $databaseUrl = getenv('DATABASE_URL');
    if ($databaseUrl) {
        $defaults['database'] = databaseConfigFromUrl($databaseUrl);
    }

    $configPath = __DIR__ . '/../config.php';
    if (!is_file($configPath)) {
        return $defaults;
    }

    $config = require $configPath;
    if (!is_array($config)) {
        return $defaults;
    }

    return array_replace_recursive($defaults, $config);
}

function databaseConfigFromUrl(string $url): array
{
    $parts = parse_url($url);
    if ($parts === false) {
        return [
            'driver' => 'sqlite',
            'path' => DB_PATH,
        ];
    }

    $scheme = $parts['scheme'] ?? 'postgres';
    $driver = str_starts_with($scheme, 'postgres') ? 'pgsql' : $scheme;

    return [
        'driver' => $driver,
        'host' => $parts['host'] ?? 'localhost',
        'port' => $parts['port'] ?? null,
        'database' => isset($parts['path']) ? ltrim($parts['path'], '/') : '',
        'username' => isset($parts['user']) ? urldecode($parts['user']) : '',
        'password' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
        'sslmode' => 'require',
    ];
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = appConfig()['database'];
    $driver = $config['driver'] ?? 'sqlite';

    if ($driver === 'mysql') {
        $host = $config['host'] ?? 'localhost';
        $database = $config['database'] ?? '';
        $charset = $config['charset'] ?? 'utf8mb4';
        $port = $config['port'] ?? null;
        $portSegment = $port ? ';port=' . $port : '';
        $dsn = "mysql:host={$host}{$portSegment};dbname={$database};charset={$charset}";
        $pdo = new PDO($dsn, $config['username'] ?? '', $config['password'] ?? '');
    } elseif ($driver === 'pgsql') {
        $host = $config['host'] ?? 'localhost';
        $database = $config['database'] ?? '';
        $port = $config['port'] ?? 5432;
        $sslmode = $config['sslmode'] ?? 'require';
        $dsn = "pgsql:host={$host};port={$port};dbname={$database};sslmode={$sslmode}";
        $pdo = new PDO($dsn, $config['username'] ?? '', $config['password'] ?? '');
    } else {
        $path = $config['path'] ?? DB_PATH;
        $dataDir = dirname($path);
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path);
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    if ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }

    initializeDatabase($pdo, $driver);

    return $pdo;
}

function initializeDatabase(PDO $pdo, string $driver): void
{
    if ($driver === 'mysql') {
        initializeMySqlDatabase($pdo);
    } elseif ($driver === 'pgsql') {
        initializePostgresDatabase($pdo);
    } else {
        initializeSqliteDatabase($pdo);
    }

    seedBooks($pdo);
    seedAdmin($pdo);
}

function initializeSqliteDatabase(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'customer',
            is_member INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS books (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category TEXT NOT NULL,
            title TEXT NOT NULL,
            author TEXT NOT NULL,
            price REAL NOT NULL,
            image_url TEXT NOT NULL,
            overview TEXT NOT NULL,
            is_new_release INTEGER NOT NULL DEFAULT 0,
            is_bestseller INTEGER NOT NULL DEFAULT 0
        );

        CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            subtotal REAL NOT NULL,
            discount_rate REAL NOT NULL,
            total REAL NOT NULL,
            payment REAL NOT NULL,
            change_due REAL NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id)
        );

        CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL,
            book_id INTEGER NOT NULL,
            title TEXT NOT NULL,
            quantity INTEGER NOT NULL,
            unit_price REAL NOT NULL,
            line_total REAL NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id),
            FOREIGN KEY (book_id) REFERENCES books(id)
        );
    ");
}

function initializeMySqlDatabase(PDO $pdo): void
{
    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(30) NOT NULL DEFAULT 'customer',
            is_member TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS books (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category VARCHAR(80) NOT NULL,
            title VARCHAR(190) NOT NULL,
            author VARCHAR(160) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            image_url TEXT NOT NULL,
            overview TEXT NOT NULL,
            is_new_release TINYINT(1) NOT NULL DEFAULT 0,
            is_bestseller TINYINT(1) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            subtotal DECIMAL(10,2) NOT NULL,
            discount_rate DECIMAL(5,4) NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            payment DECIMAL(10,2) NOT NULL,
            change_due DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX orders_user_id_index (user_id),
            CONSTRAINT orders_user_id_foreign
                FOREIGN KEY (user_id) REFERENCES users(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            book_id INT UNSIGNED NOT NULL,
            title VARCHAR(190) NOT NULL,
            quantity INT UNSIGNED NOT NULL,
            unit_price DECIMAL(10,2) NOT NULL,
            line_total DECIMAL(10,2) NOT NULL,
            INDEX order_items_order_id_index (order_id),
            INDEX order_items_book_id_index (book_id),
            CONSTRAINT order_items_order_id_foreign
                FOREIGN KEY (order_id) REFERENCES orders(id)
                ON DELETE CASCADE,
            CONSTRAINT order_items_book_id_foreign
                FOREIGN KEY (book_id) REFERENCES books(id)
                ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
}

function initializePostgresDatabase(PDO $pdo): void
{
    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(30) NOT NULL DEFAULT 'customer',
            is_member SMALLINT NOT NULL DEFAULT 1,
            created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",

        "CREATE TABLE IF NOT EXISTS books (
            id SERIAL PRIMARY KEY,
            category VARCHAR(80) NOT NULL,
            title VARCHAR(190) NOT NULL,
            author VARCHAR(160) NOT NULL,
            price NUMERIC(10,2) NOT NULL,
            image_url TEXT NOT NULL,
            overview TEXT NOT NULL,
            is_new_release SMALLINT NOT NULL DEFAULT 0,
            is_bestseller SMALLINT NOT NULL DEFAULT 0
        )",

        "CREATE TABLE IF NOT EXISTS orders (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            subtotal NUMERIC(10,2) NOT NULL,
            discount_rate NUMERIC(5,4) NOT NULL,
            total NUMERIC(10,2) NOT NULL,
            payment NUMERIC(10,2) NOT NULL,
            change_due NUMERIC(10,2) NOT NULL,
            created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",

        "CREATE INDEX IF NOT EXISTS orders_user_id_index ON orders(user_id)",

        "CREATE TABLE IF NOT EXISTS order_items (
            id SERIAL PRIMARY KEY,
            order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
            book_id INTEGER NOT NULL REFERENCES books(id) ON DELETE RESTRICT,
            title VARCHAR(190) NOT NULL,
            quantity INTEGER NOT NULL,
            unit_price NUMERIC(10,2) NOT NULL,
            line_total NUMERIC(10,2) NOT NULL
        )",

        "CREATE INDEX IF NOT EXISTS order_items_order_id_index ON order_items(order_id)",
        "CREATE INDEX IF NOT EXISTS order_items_book_id_index ON order_items(book_id)",
    ];

    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }
}

function seedAdmin(PDO $pdo): void
{
    $count = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    if ($count > 0) {
        return;
    }

    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password_hash, role, is_member)
        VALUES (:name, :email, :password_hash, 'admin', 1)
    ");
    $stmt->execute([
        'name' => 'Book Haven Admin',
        'email' => 'admin@bookhaven.test',
        'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
    ]);
}

function seedBooks(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $books = [
        ['Manga', 'One Piece', 'Eiichiro Oda', 250, 'https://upload.wikimedia.org/wikipedia/en/9/90/One_Piece%2C_Volume_61_Cover_%28Japanese%29.jpg', 'A grand pirate adventure about loyalty, freedom, and the pursuit of the legendary One Piece.', 1, 1],
        ['Manga', 'My Hero Academia', 'Kohei Horikoshi', 240, 'https://upload.wikimedia.org/wikipedia/en/5/5a/Boku_no_Hero_Academia_Volume_1.png', 'A superhero school story following Izuku Midoriya as he learns what true heroism costs.', 1, 1],
        ['Manga', 'Jujutsu Kaisen', 'Gege Akutami', 260, 'https://upload.wikimedia.org/wikipedia/en/4/46/Jujutsu_kaisen.jpg', 'Dark fantasy action where sorcerers battle curses born from human fear and regret.', 1, 1],
        ['Manga', 'Haikyu!!', 'Haruichi Furudate', 230, 'https://upload.wikimedia.org/wikipedia/en/6/6b/Haiky%C5%AB_Volume_1.jpg', 'A fast, funny, and heartfelt volleyball series about teamwork and stubborn ambition.', 0, 1],
        ['Manga', 'Dragon Ball', 'Akira Toriyama', 220, 'https://upload.wikimedia.org/wikipedia/en/c/c9/DB_Tank%C5%8Dbon.png', 'A martial arts classic packed with adventure, rivalry, and escalating world-saving battles.', 0, 1],
        ['Novel', 'Pride and Prejudice', 'Jane Austen', 300, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/17/PrideAndPrejudiceTitlePage.jpg/960px-PrideAndPrejudiceTitlePage.jpg', 'A sharp comedy of manners about first impressions, family pressure, and romantic pride.', 0, 1],
        ['Novel', 'A Tale of Two Cities', 'Charles Dickens', 280, 'https://upload.wikimedia.org/wikipedia/commons/3/3c/Tales_serial.jpg', 'A sweeping story of sacrifice and upheaval during the French Revolution.', 0, 0],
        ['Novel', 'To Kill a Mockingbird', 'Harper Lee', 350, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4f/To_Kill_a_Mockingbird_%28first_edition_cover%29.jpg/960px-To_Kill_a_Mockingbird_%28first_edition_cover%29.jpg', 'A coming-of-age classic about conscience, justice, and childhood in the American South.', 1, 1],
        ['Novel', '1984', 'George Orwell', 320, 'https://upload.wikimedia.org/wikipedia/commons/5/51/1984_first_edition_cover.jpg', 'A chilling dystopian novel about surveillance, truth, and political control.', 1, 1],
        ['Novel', 'The Great Gatsby', 'F. Scott Fitzgerald', 310, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7a/The_Great_Gatsby_Cover_1925_Retouched.jpg/960px-The_Great_Gatsby_Cover_1925_Retouched.jpg', 'A glittering tragedy of wealth, reinvention, longing, and illusion.', 0, 1],
        ['History', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 500, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6d/Sapiens-_A_Brief_History_of_Humankind.png/960px-Sapiens-_A_Brief_History_of_Humankind.png', 'A wide-angle history of humankind from early cognition to modern institutions.', 1, 1],
        ['History', 'Guns, Germs, and Steel', 'Jared Diamond', 450, 'https://upload.wikimedia.org/wikipedia/en/f/fc/Ggas_human_soc.jpg', 'An ambitious explanation of how geography shaped the development of civilizations.', 0, 1],
        ['History', 'The Silk Roads', 'Peter Frankopan', 480, 'https://upload.wikimedia.org/wikipedia/en/d/d8/The_cover_of_the_silk_roads_book.jpg', 'A global history told through the routes that connected empires, trade, and ideas.', 1, 0],
        ['History', 'The Wright Brothers', 'David McCullough', 430, 'https://upload.wikimedia.org/wikipedia/en/1/17/TheWrightBrothers.jpg', 'A biography of the brothers whose patience and engineering changed flight forever.', 0, 0],
        ['History', 'Team of Rivals', 'Doris Kearns Goodwin', 520, 'https://upload.wikimedia.org/wikipedia/commons/5/5a/Team_of_Rivals_cover.jpg', 'A study of Abraham Lincoln, leadership, and the cabinet he built from political rivals.', 0, 0],
        ['Fiction', 'The Catcher in the Rye', 'J. D. Salinger', 330, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/89/The_Catcher_in_the_Rye_%281951%2C_first_edition_cover%29.jpg/960px-The_Catcher_in_the_Rye_%281951%2C_first_edition_cover%29.jpg', 'A restless portrait of teenage alienation told through Holden Caulfield\'s voice.', 0, 0],
        ['Fiction', 'Brave New World', 'Aldous Huxley', 340, 'https://upload.wikimedia.org/wikipedia/en/6/62/BraveNewWorld_FirstEdition.jpg', 'A polished dystopia where comfort, consumption, and control blur together.', 1, 1],
        ['Fiction', 'The Road', 'Cormac McCarthy', 360, 'https://upload.wikimedia.org/wikipedia/commons/2/27/The-road.jpg', 'A spare post-apocalyptic journey about endurance, tenderness, and survival.', 0, 1],
        ['Fiction', 'The Kite Runner', 'Khaled Hosseini', 310, 'https://upload.wikimedia.org/wikipedia/en/6/62/Kite_runner.jpg', 'A story of friendship, betrayal, exile, and the long reach of guilt.', 0, 1],
        ['Fiction', 'The Alchemist', 'Paulo Coelho', 300, 'https://upload.wikimedia.org/wikipedia/commons/c/c4/TheAlchemist.jpg', 'A fable-like journey about purpose, omens, and following a personal legend.', 1, 1],
        ['Romance', 'Outlander', 'Diana Gabaldon', 290, 'https://upload.wikimedia.org/wikipedia/en/0/0b/Outlander-1991_1st_Edition_cover.jpg', 'A time-travel romance mixing history, danger, and sweeping emotional stakes.', 1, 0],
        ['Romance', 'Gone with the Wind', 'Margaret Mitchell', 300, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4a/Gone_with_the_Wind_%281936%2C_first_edition_cover%29.jpg/960px-Gone_with_the_Wind_%281936%2C_first_edition_cover%29.jpg', 'A sprawling historical romance set against the turmoil of the American Civil War.', 0, 1],
        ['Romance', 'The Thorn Birds', 'Colleen McCullough', 280, 'https://upload.wikimedia.org/wikipedia/en/5/53/Thorn_Birds-Colleen_McCullough.jpg', 'An intergenerational family saga shaped by forbidden love and sacrifice.', 0, 0],
        ['Romance', 'Fifty Shades of Grey', 'E. L. James', 270, 'https://upload.wikimedia.org/wikipedia/en/5/5e/50ShadesofGreyCoverArt.jpg', 'A contemporary romance centered on attraction, control, and complicated boundaries.', 0, 0],
        ['Romance', 'Twilight', 'Stephenie Meyer', 290, 'https://upload.wikimedia.org/wikipedia/en/1/1d/Twilightbook.jpg', 'A paranormal romance about first love, secrecy, and a dangerous immortal world.', 1, 1],
    ];

    $stmt = $pdo->prepare("
        INSERT INTO books (category, title, author, price, image_url, overview, is_new_release, is_bestseller)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($books as $book) {
        $stmt->execute($book);
    }
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        flash('Please log in before checking out or viewing your account.');
        redirect('login.php');
    }

    return $user;
}

function requireAdmin(): array
{
    $user = requireLogin();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Admin access required.');
    }

    return $user;
}

function cart(): array
{
    return $_SESSION['cart'] ?? [];
}

function cartCount(): int
{
    return array_sum(array_map('intval', cart()));
}

function cartDetails(): array
{
    $items = [];
    $subtotal = 0.0;
    $cart = cart();

    if (!$cart) {
        return ['items' => [], 'subtotal' => 0.0];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM books WHERE id IN ($placeholders)");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $book) {
        $quantity = max(1, (int) ($cart[$book['id']] ?? 1));
        $lineTotal = (float) $book['price'] * $quantity;
        $subtotal += $lineTotal;
        $items[] = [
            'book' => $book,
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }

    return ['items' => $items, 'subtotal' => $subtotal];
}

function money(float $amount): string
{
    return 'PHP ' . number_format($amount, 2);
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }

    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $message;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function safeRedirectTarget(?string $target, string $fallback = 'shop.php'): string
{
    if (!$target) {
        return $fallback;
    }

    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme'], $parts['host'])) {
        return $fallback;
    }

    $path = $parts['path'] ?? $fallback;
    if ($path === '' || str_starts_with($path, '/') || str_contains($path, '..')) {
        return $fallback;
    }

    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';

    return $path . $query . $fragment;
}

function discountOptions(): array
{
    return [
        '0.05' => '5% off',
        '0.10' => '10% off',
        '0.15' => '15% off',
    ];
}

function chosenDiscountRate(?array $user, ?string $postedRate = null): float
{
    if (!$user || (int) $user['is_member'] !== 1) {
        return 0.0;
    }

    $allowed = array_keys(discountOptions());
    $rate = $postedRate && in_array($postedRate, $allowed, true) ? $postedRate : '0.15';

    return (float) $rate;
}

function bookstoreDetailsFor(string $title): array
{
    $details = [
        'One Piece' => [
            'tagline' => 'A globe-spanning pirate adventure with huge heart and an even bigger sense of discovery.',
            'overview' => 'Monkey D. Luffy sets sail with a dream that sounds impossible: find the legendary treasure known as the One Piece and become King of the Pirates. What begins as a bright, energetic adventure grows into a sprawling story about friendship, chosen family, corrupt power, freedom, and the cost of chasing a dream across a dangerous sea.',
            'highlights' => ['Found-family adventure', 'Long-running shonen classic', 'Great for readers who love big worlds'],
            'details' => ['Format' => 'Manga volume', 'Mood' => 'Adventurous, funny, heartfelt', 'Audience' => 'Teen and adult manga readers'],
        ],
        'My Hero Academia' => [
            'tagline' => 'A superhero school story about courage, pressure, and learning what heroism really means.',
            'overview' => 'In a world where superpowers are common, Izuku Midoriya is born without one but refuses to let go of his dream of becoming a hero. The series follows his training at U.A. High School, where bright costumes and explosive battles sit beside questions about responsibility, rivalry, public expectation, and the fragile line between hero and villain.',
            'highlights' => ['Superhero action', 'School training arc energy', 'Strong ensemble cast'],
            'details' => ['Format' => 'Manga volume', 'Mood' => 'Energetic, emotional, heroic', 'Audience' => 'Teen and adult manga readers'],
        ],
        'Jujutsu Kaisen' => [
            'tagline' => 'A sharp dark-fantasy battle manga where curses, grief, and duty collide.',
            'overview' => 'Yuji Itadori is pulled into the hidden world of jujutsu sorcerers after swallowing a cursed object tied to a terrifying ancient power. Fast-paced fights and supernatural horror drive the story, but its real hook is the way it treats fear, death, and the emotional burden carried by people who protect others from what they cannot see.',
            'highlights' => ['Dark supernatural action', 'Stylish combat', 'High-stakes character drama'],
            'details' => ['Format' => 'Manga volume', 'Mood' => 'Intense, eerie, fast-moving', 'Audience' => 'Older teen and adult manga readers'],
        ],
        'Haikyu!!' => [
            'tagline' => 'A kinetic volleyball story that makes every rally feel personal.',
            'overview' => 'Shoyo Hinata may be short for volleyball, but his speed, stubbornness, and love for the game bring him to Karasuno High. Haikyu!! is beloved because it treats sports as both competition and craft: every player has a role, every mistake teaches something, and every match becomes a study in trust, rhythm, and growth.',
            'highlights' => ['Sports teamwork', 'Underdog energy', 'Excellent match pacing'],
            'details' => ['Format' => 'Manga volume', 'Mood' => 'Motivating, funny, competitive', 'Audience' => 'Teen and adult manga readers'],
        ],
        'Dragon Ball' => [
            'tagline' => 'A martial-arts adventure classic packed with training, rivalry, comedy, and escalating battles.',
            'overview' => 'Dragon Ball follows Goku from a strange, powerful boy into one of manga’s most iconic fighters. The story mixes quest adventure, tournament arcs, slapstick humor, and explosive combat, making it a foundational pick for readers who want to see where so much modern shonen action found its rhythm.',
            'highlights' => ['Classic shonen adventure', 'Martial arts tournaments', 'Fast, playful action'],
            'details' => ['Format' => 'Manga volume', 'Mood' => 'Playful, bold, action-heavy', 'Audience' => 'Teen and adult manga readers'],
        ],
        'Pride and Prejudice' => [
            'tagline' => 'A witty classic romance about judgment, class, family pressure, and self-knowledge.',
            'overview' => 'Elizabeth Bennet and Mr. Darcy begin with mutual misunderstanding, but Austen turns their friction into one of literature’s most satisfying studies of pride, reputation, and emotional growth. The novel is sharp, funny, and socially observant, with a romance that works because both characters must learn to see more clearly.',
            'highlights' => ['Classic romance', 'Witty social satire', 'Excellent character dialogue'],
            'details' => ['Format' => 'Classic novel', 'Mood' => 'Clever, romantic, observant', 'Audience' => 'Readers of classics and literary romance'],
        ],
        'A Tale of Two Cities' => [
            'tagline' => 'A dramatic historical novel of revolution, sacrifice, and lives remade by political violence.',
            'overview' => 'Set between London and Paris before and during the French Revolution, Dickens follows families, prisoners, aristocrats, and ordinary citizens caught in a time of fury. It is a sweeping story with mystery, melodrama, and one of literature’s most memorable arcs of redemption.',
            'highlights' => ['Historical drama', 'Revolutionary setting', 'Themes of sacrifice and justice'],
            'details' => ['Format' => 'Classic novel', 'Mood' => 'Dramatic, tense, sweeping', 'Audience' => 'Readers of historical classics'],
        ],
        'To Kill a Mockingbird' => [
            'tagline' => 'A coming-of-age classic about conscience, prejudice, and moral courage.',
            'overview' => 'Told through Scout Finch’s childhood perspective, the novel follows a small Southern town as her father, Atticus, defends a Black man wrongly accused of a crime. The book balances warmth, humor, and innocence with a serious look at racism, justice, and the painful lessons that come with growing up.',
            'highlights' => ['Coming-of-age classic', 'Courtroom drama', 'Strong moral themes'],
            'details' => ['Format' => 'Modern classic novel', 'Mood' => 'Reflective, humane, serious', 'Audience' => 'Readers of literary fiction and classics'],
        ],
        '1984' => [
            'tagline' => 'A landmark dystopian novel about surveillance, truth, language, and control.',
            'overview' => 'Winston Smith lives under a regime that monitors thought, rewrites history, and makes private loyalty nearly impossible. Orwell’s novel remains powerful because its terror is psychological as much as political: it asks what happens when power can shape not only what people do, but what they are allowed to believe.',
            'highlights' => ['Dystopian classic', 'Political and psychological tension', 'Essential modern literature'],
            'details' => ['Format' => 'Classic novel', 'Mood' => 'Bleak, tense, thought-provoking', 'Audience' => 'Readers of dystopian and political fiction'],
        ],
        'The Great Gatsby' => [
            'tagline' => 'A glittering tragedy of wealth, longing, reinvention, and illusion.',
            'overview' => 'Jay Gatsby’s lavish parties hide an obsessive hope: to reclaim a lost romance and reshape the past. Fitzgerald’s slim, elegant novel captures the shine and emptiness of the Jazz Age while exploring class, desire, performance, and the loneliness beneath spectacle.',
            'highlights' => ['Jazz Age setting', 'Literary classic', 'Short but richly layered'],
            'details' => ['Format' => 'Classic novel', 'Mood' => 'Elegant, melancholy, sharp', 'Audience' => 'Readers of literary fiction and classics'],
        ],
        'Sapiens: A Brief History of Humankind' => [
            'tagline' => 'A sweeping big-picture history of how humans became the dominant species on Earth.',
            'overview' => 'Sapiens moves from early human evolution to agriculture, empire, money, religion, science, and modern capitalism. Its appeal is the wide lens: rather than focusing on one civilization, it asks how shared stories and systems allowed humans to cooperate at enormous scale.',
            'highlights' => ['Big-picture history', 'Accessible nonfiction', 'Wide cultural scope'],
            'details' => ['Format' => 'Narrative nonfiction', 'Mood' => 'Expansive, provocative, readable', 'Audience' => 'General history and ideas readers'],
        ],
        'Guns, Germs, and Steel' => [
            'tagline' => 'A geography-driven explanation of why societies developed unevenly across the world.',
            'overview' => 'Jared Diamond examines agriculture, domesticated animals, disease, technology, and geography to explain large-scale patterns in human history. It is a broad, argument-driven book for readers interested in why some regions accumulated power and resources faster than others.',
            'highlights' => ['World history framework', 'Geography and civilization', 'Argument-driven nonfiction'],
            'details' => ['Format' => 'Historical nonfiction', 'Mood' => 'Analytical, ambitious, explanatory', 'Audience' => 'Readers of history, anthropology, and social science'],
        ],
        'The Silk Roads' => [
            'tagline' => 'A global history centered on the routes that connected empires, goods, faiths, and ideas.',
            'overview' => 'The Silk Roads reframes world history by looking eastward, following the networks that linked Asia, Europe, the Middle East, and beyond. Trade, conquest, religion, disease, and diplomacy all move through these routes, giving readers a broad view of how connected the world has always been.',
            'highlights' => ['Global history', 'Trade and empire', 'Fresh historical perspective'],
            'details' => ['Format' => 'Historical nonfiction', 'Mood' => 'Expansive, detailed, worldly', 'Audience' => 'Readers of global and ancient history'],
        ],
        'The Wright Brothers' => [
            'tagline' => 'A focused biography of the patient, practical minds that made powered flight real.',
            'overview' => 'David McCullough presents Wilbur and Orville Wright as disciplined problem-solvers rather than mythic inventors. Their story is one of experimentation, family support, mechanical intuition, and stubborn persistence, making it a strong pick for readers who enjoy biography with engineering at its center.',
            'highlights' => ['Inventor biography', 'Aviation history', 'Readable and focused'],
            'details' => ['Format' => 'Biography', 'Mood' => 'Measured, inspiring, practical', 'Audience' => 'Readers of biography, history, and invention'],
        ],
        'Team of Rivals' => [
            'tagline' => 'A major presidential history about leadership, conflict, and Abraham Lincoln’s cabinet.',
            'overview' => 'This book studies how Lincoln brought political opponents into his administration and used their strengths during the Civil War. It is both a biography and a leadership study, showing how patience, humility, strategy, and moral seriousness shaped one of America’s most consequential presidencies.',
            'highlights' => ['Political history', 'Leadership study', 'Civil War era'],
            'details' => ['Format' => 'Historical biography', 'Mood' => 'Detailed, thoughtful, substantial', 'Audience' => 'Readers of politics, history, and leadership'],
        ],
        'The Catcher in the Rye' => [
            'tagline' => 'A restless portrait of teenage alienation, grief, and the fear of growing up.',
            'overview' => 'Holden Caulfield wanders New York after leaving school, narrating the world with sarcasm, anger, and surprising tenderness. The novel endures because beneath Holden’s complaints is a vulnerable story about loss, innocence, and wanting human connection while not knowing how to ask for it.',
            'highlights' => ['Modern literary classic', 'Iconic first-person voice', 'Coming-of-age themes'],
            'details' => ['Format' => 'Modern classic novel', 'Mood' => 'Restless, funny, wounded', 'Audience' => 'Readers of literary coming-of-age fiction'],
        ],
        'Brave New World' => [
            'tagline' => 'A polished dystopia where comfort, consumption, and control blur together.',
            'overview' => 'Huxley imagines a future society engineered for stability through pleasure, conditioning, and distraction. Unlike dystopias built on obvious terror, Brave New World is unsettling because many of its chains feel comfortable. It is a sharp companion to any discussion of technology, happiness, freedom, and conformity.',
            'highlights' => ['Dystopian classic', 'Social satire', 'Philosophical science fiction'],
            'details' => ['Format' => 'Classic novel', 'Mood' => 'Cool, unsettling, satirical', 'Audience' => 'Readers of dystopian and idea-driven fiction'],
        ],
        'The Road' => [
            'tagline' => 'A spare, devastating journey through ruin, carried by a father and son’s love.',
            'overview' => 'In a burned and collapsing world, a father and his young son travel toward the coast with little more than each other. The prose is stripped down and intense, making the smallest acts of care feel enormous. It is bleak, but its emotional center is fierce tenderness.',
            'highlights' => ['Post-apocalyptic fiction', 'Minimalist prose', 'Deep emotional weight'],
            'details' => ['Format' => 'Literary novel', 'Mood' => 'Bleak, tender, haunting', 'Audience' => 'Readers of literary and post-apocalyptic fiction'],
        ],
        'The Kite Runner' => [
            'tagline' => 'A moving story of friendship, betrayal, exile, and the long search for redemption.',
            'overview' => 'Beginning in Kabul, The Kite Runner follows Amir and Hassan through childhood loyalty, devastating betrayal, and the political upheaval that changes Afghanistan and their lives. It is a page-turning, emotional novel about guilt, family, memory, and whether a person can make amends for the past.',
            'highlights' => ['Emotional historical fiction', 'Family and friendship', 'Redemption arc'],
            'details' => ['Format' => 'Contemporary literary novel', 'Mood' => 'Emotional, dramatic, reflective', 'Audience' => 'Readers of literary and historical fiction'],
        ],
        'The Alchemist' => [
            'tagline' => 'A fable-like journey about purpose, signs, and the courage to pursue a dream.',
            'overview' => 'Santiago, an Andalusian shepherd, follows a recurring dream toward the Egyptian pyramids and discovers that the journey itself is the real transformation. Simple, symbolic, and hopeful, The Alchemist reads like a modern parable about listening to desire and recognizing opportunity.',
            'highlights' => ['Inspirational fiction', 'Short and accessible', 'Spiritual adventure'],
            'details' => ['Format' => 'Philosophical novel', 'Mood' => 'Hopeful, reflective, fable-like', 'Audience' => 'Readers of inspirational and reflective fiction'],
        ],
        'Outlander' => [
            'tagline' => 'A sweeping time-travel romance with historical detail, danger, and high emotional stakes.',
            'overview' => 'Claire Randall, a former combat nurse, is pulled from postwar Scotland into the eighteenth century, where survival and love become tangled with clan politics and war. Outlander blends romance, adventure, historical fiction, and speculative elements into a large, immersive story.',
            'highlights' => ['Time-travel romance', 'Historical Scottish setting', 'Epic series starter'],
            'details' => ['Format' => 'Historical romance novel', 'Mood' => 'Sweeping, dramatic, immersive', 'Audience' => 'Readers of romance, historical fiction, and saga novels'],
        ],
        'Gone with the Wind' => [
            'tagline' => 'A sprawling historical romance centered on survival, pride, and a world in collapse.',
            'overview' => 'Scarlett O’Hara’s fierce will drives this long Southern saga through war, loss, wealth, and romantic obsession. The novel is large in scope and melodrama, best approached as a historical artifact as well as a sweeping character study of ambition and survival.',
            'highlights' => ['Historical epic', 'Complex heroine', 'Large romantic saga'],
            'details' => ['Format' => 'Historical novel', 'Mood' => 'Sweeping, dramatic, turbulent', 'Audience' => 'Readers of historical epics and classic romance'],
        ],
        'The Thorn Birds' => [
            'tagline' => 'An intergenerational family saga shaped by forbidden love, ambition, and sacrifice.',
            'overview' => 'Set largely in the Australian outback, The Thorn Birds follows the Cleary family across decades, with Meggie Cleary’s impossible love at the center. It is a rich, dramatic saga for readers who want romance tied to family history, place, and long consequences.',
            'highlights' => ['Family saga', 'Forbidden romance', 'Australian setting'],
            'details' => ['Format' => 'Romantic family saga', 'Mood' => 'Dramatic, emotional, sweeping', 'Audience' => 'Readers of romance and generational fiction'],
        ],
        'Fifty Shades of Grey' => [
            'tagline' => 'A contemporary erotic romance built around attraction, control, and emotional boundaries.',
            'overview' => 'Anastasia Steele’s relationship with Christian Grey pulls her into a world of wealth, intensity, and complicated desire. The book is a fit for readers looking for a provocative modern romance focused on chemistry, power dynamics, and personal limits.',
            'highlights' => ['Contemporary romance', 'High-intensity relationship drama', 'Adult themes'],
            'details' => ['Format' => 'Contemporary romance novel', 'Mood' => 'Provocative, dramatic, intense', 'Audience' => 'Adult romance readers'],
        ],
        'Twilight' => [
            'tagline' => 'A paranormal romance about first love, secrecy, danger, and impossible attraction.',
            'overview' => 'When Bella Swan moves to Forks, Washington, she is drawn to Edward Cullen, whose mystery hides a supernatural truth. Twilight combines high-school romance with vampire mythology, creating a moody, accessible story about obsession, restraint, and belonging.',
            'highlights' => ['Paranormal romance', 'Vampire mythology', 'Moody small-town setting'],
            'details' => ['Format' => 'Young adult romance novel', 'Mood' => 'Moody, romantic, suspenseful', 'Audience' => 'Teen and adult paranormal romance readers'],
        ],
    ];

    return $details[$title] ?? [
        'tagline' => 'A carefully selected Book Haven title for curious readers.',
        'overview' => 'This book is part of the Book Haven catalog and is recommended for readers browsing within its genre. Open the cart controls to reserve a copy and continue exploring related titles in the shop.',
        'highlights' => ['Curated catalog pick', 'Good for genre browsing', 'Available for checkout'],
        'details' => ['Format' => 'Book', 'Mood' => 'Genre-dependent', 'Audience' => 'General readers'],
    ];
}

function pageHeader(string $title, string $active = ''): void
{
    $user = currentUser();
    $flash = flash();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= e($title) ?> | Book Haven</title>
      <link rel="stylesheet" href="styles.css">
    </head>
    <body>
      <div class="navbar">
        <a class="nav-left" href="index.php">Book Haven</a>
        <div class="nav-right">
          <a href="shop.php" class="<?= $active === 'shop' ? 'active' : '' ?>">Shop</a>
          <a href="history.php" class="<?= $active === 'history' ? 'active' : '' ?>">My Transactions</a>
          <?php if ($user && $user['role'] === 'admin'): ?>
            <a href="admin.php" class="<?= $active === 'admin' ? 'active' : '' ?>">Admin</a>
          <?php endif; ?>
          <?php if ($user): ?>
            <span class="nav-user"><?= e($user['name']) ?></span>
            <a href="logout.php">Logout</a>
          <?php else: ?>
            <a href="login.php" class="<?= $active === 'login' ? 'active' : '' ?>">Login</a>
            <a href="register.php" class="<?= $active === 'register' ? 'active' : '' ?>">Register</a>
          <?php endif; ?>
          <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode">Dark</button>
        </div>
      </div>
      <?php if ($flash): ?>
        <div class="toast" data-toast><?= e($flash) ?></div>
      <?php endif; ?>
    <?php
}

function pageFooter(): void
{
    ?>
    <script src="theme.js"></script>
    </body>
    </html>
    <?php
}
