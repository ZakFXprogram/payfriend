<?php

use Slim\Factory\AppFactory;
use Slim\Views\PhpRenderer;
use App\Database;

require __DIR__ . '/../vendor/autoload.php';

// Start session
session_start();

// Initialize database
$db = Database::getInstance();

// Create Slim App
$app = AppFactory::create();

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Add body parsing middleware
$app->addBodyParsingMiddleware();

// Helper: render template
function render(string $template, array $data = []): string
{
    $data['user'] = $_SESSION['user'] ?? null;
    $data['flash'] = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    // Count unread notifications
    if ($data['user']) {
        $db = Database::getInstance();
        $stmt = $db->prepare('SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$data['user']['id']]);
        $data['notif_count'] = $stmt->fetch()['count'];
    }

    ob_start();
    extract($data);
    require __DIR__ . '/../templates/' . $template . '.php';
    $content = ob_get_clean();

    ob_start();
    require __DIR__ . '/../templates/layout.php';
    return ob_get_clean();
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function requireAuth(): array
{
    if (empty($_SESSION['user'])) {
        flash('error', 'Connecte-toi pour accéder à cette page.');
        header('Location: /login');
        exit;
    }
    return $_SESSION['user'];
}

// ============================
// ROUTES
// ============================

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

// --- HOME ---
$app->get('/', function (Request $request, Response $response) {
    if (!empty($_SESSION['user'])) {
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }
    $html = render('home');
    $response->getBody()->write($html);
    return $response;
});

// --- AUTH ---
$app->get('/register', function (Request $request, Response $response) {
    $html = render('auth/register');
    $response->getBody()->write($html);
    return $response;
});

$app->post('/register', function (Request $request, Response $response) {
    $data = $request->getParsedBody();
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    $password2 = $data['password_confirm'] ?? '';

    if (strlen($username) < 3 || strlen($username) > 30) {
        flash('error', 'Le pseudo doit faire entre 3 et 30 caractères.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        flash('error', 'Le pseudo ne peut contenir que lettres, chiffres et underscores.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    if (strlen($password) < 8) {
        flash('error', 'Le mot de passe doit faire au moins 8 caractères.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    if ($password !== $password2) {
        flash('error', 'Les mots de passe ne correspondent pas.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        flash('error', 'Ce pseudo est déjà pris.');
        return $response->withHeader('Location', '/register')->withStatus(302);
    }

    // Hash with Argon2id, high cost factors
    $hash = password_hash($password, PASSWORD_ARGON2ID, [
        'memory_cost' => 65536,  // 64 MB
        'time_cost'   => 4,
        'threads'     => 1,
    ]);

    // Random avatar color
    $colors = ['#f97316','#ef4444','#8b5cf6','#06b6d4','#10b981','#f59e0b','#ec4899','#6366f1'];
    $color = $colors[array_rand($colors)];

    $stmt = $db->prepare('INSERT INTO users (username, password_hash, avatar_color) VALUES (?, ?, ?)');
    $stmt->execute([$username, $hash, $color]);

    $userId = $db->lastInsertId();
    $_SESSION['user'] = ['id' => $userId, 'username' => $username, 'avatar_color' => $color];

    flash('success', "Bienvenue $username ! 🎉");
    return $response->withHeader('Location', '/dashboard')->withStatus(302);
});

$app->get('/login', function (Request $request, Response $response) {
    $html = render('auth/login');
    $response->getBody()->write($html);
    return $response;
});

$app->post('/login', function (Request $request, Response $response) {
    $data = $request->getParsedBody();
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';

    $db = Database::getInstance();
    $stmt = $db->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        flash('error', 'Pseudo ou mot de passe incorrect.');
        return $response->withHeader('Location', '/login')->withStatus(302);
    }

    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'avatar_color' => $user['avatar_color']
    ];

    flash('success', "Content de te revoir, {$user['username']} ! 👋");
    return $response->withHeader('Location', '/dashboard')->withStatus(302);
});

$app->get('/logout', function (Request $request, Response $response) {
    session_destroy();
    return $response->withHeader('Location', '/')->withStatus(302);
});

// --- DASHBOARD ---
$app->get('/dashboard', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Get user projects
    $stmt = $db->prepare('
        SELECT p.*, pm.is_admin,
            (SELECT COUNT(*) FROM project_members WHERE project_id = p.id) as member_count,
            (SELECT COUNT(*) FROM expenses WHERE project_id = p.id) as expense_count,
            (SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE project_id = p.id) as total_expenses
        FROM projects p
        JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
        ORDER BY p.created_at DESC
    ');
    $stmt->execute([$user['id']]);
    $projects = $stmt->fetchAll();

    // Get pending friend requests count
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM friendships WHERE addressee_id = ? AND status = ?');
    $stmt->execute([$user['id'], 'pending']);
    $pendingRequests = $stmt->fetch()['count'];

    // Friends count
    $stmt = $db->prepare('
        SELECT COUNT(*) as count FROM friendships
        WHERE (requester_id = ? OR addressee_id = ?) AND status = ?
    ');
    $stmt->execute([$user['id'], $user['id'], 'accepted']);
    $friendsCount = $stmt->fetch()['count'];

    $html = render('dashboard', compact('projects', 'pendingRequests', 'friendsCount'));
    $response->getBody()->write($html);
    return $response;
});

// --- FRIENDS ---
$app->get('/friends', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Accepted friends
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON (u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END)
        WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = ?
        ORDER BY u.username
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id'], 'accepted']);
    $friends = $stmt->fetchAll();

    // Pending received
    $stmt = $db->prepare('
        SELECT f.id as friendship_id, u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON u.id = f.requester_id
        WHERE f.addressee_id = ? AND f.status = ?
        ORDER BY f.created_at DESC
    ');
    $stmt->execute([$user['id'], 'pending']);
    $pendingReceived = $stmt->fetchAll();

    // Pending sent
    $stmt = $db->prepare('
        SELECT f.id as friendship_id, u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON u.id = f.addressee_id
        WHERE f.requester_id = ? AND f.status = ?
        ORDER BY f.created_at DESC
    ');
    $stmt->execute([$user['id'], 'pending']);
    $pendingSent = $stmt->fetchAll();

    $html = render('friends/index', compact('friends', 'pendingReceived', 'pendingSent'));
    $response->getBody()->write($html);
    return $response;
});

$app->get('/friends/search', function (Request $request, Response $response) {
    $user = requireAuth();
    $q = trim($request->getQueryParams()['q'] ?? '');
    $results = [];

    if (strlen($q) >= 2) {
        $db = Database::getInstance();
        $stmt = $db->prepare('
            SELECT id, username, avatar_color FROM users
            WHERE username LIKE ? AND id != ?
            LIMIT 20
        ');
        $stmt->execute(["%$q%", $user['id']]);
        $results = $stmt->fetchAll();

        // Mark existing friendship status
        foreach ($results as &$r) {
            $stmt2 = $db->prepare('
                SELECT status FROM friendships
                WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)
            ');
            $stmt2->execute([$user['id'], $r['id'], $r['id'], $user['id']]);
            $friendship = $stmt2->fetch();
            $r['friendship_status'] = $friendship ? $friendship['status'] : null;
        }
    }

    $html = render('friends/search', compact('q', 'results'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/friends/add/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $targetId = (int) $args['id'];
    $db = Database::getInstance();

    // Check user exists
    $stmt = $db->prepare('SELECT id, username FROM users WHERE id = ?');
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();
    if (!$target || $targetId === (int)$user['id']) {
        flash('error', 'Utilisateur invalide.');
        return $response->withHeader('Location', '/friends/search')->withStatus(302);
    }

    // Check existing friendship
    $stmt = $db->prepare('
        SELECT id FROM friendships
        WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)
    ');
    $stmt->execute([$user['id'], $targetId, $targetId, $user['id']]);
    if ($stmt->fetch()) {
        flash('error', 'Une demande existe déjà.');
        return $response->withHeader('Location', '/friends/search')->withStatus(302);
    }

    $stmt = $db->prepare('INSERT INTO friendships (requester_id, addressee_id) VALUES (?, ?)');
    $stmt->execute([$user['id'], $targetId]);

    // Notification
    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$targetId, 'friend_request', "{$user['username']} veut être ton ami !", '/friends']);

    flash('success', "Demande d'ami envoyée à {$target['username']} !");
    return $response->withHeader('Location', '/friends/search')->withStatus(302);
});

$app->post('/friends/accept/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $friendshipId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('UPDATE friendships SET status = ? WHERE id = ? AND addressee_id = ?');
    $stmt->execute(['accepted', $friendshipId, $user['id']]);

    // Get requester for notification
    $stmt = $db->prepare('SELECT requester_id FROM friendships WHERE id = ?');
    $stmt->execute([$friendshipId]);
    $f = $stmt->fetch();
    if ($f) {
        $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
        $stmt->execute([$f['requester_id'], 'friend_accepted', "{$user['username']} a accepté ta demande d'ami !", '/friends']);
    }

    flash('success', 'Ami ajouté ! 🤝');
    return $response->withHeader('Location', '/friends')->withStatus(302);
});

$app->post('/friends/reject/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $friendshipId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('DELETE FROM friendships WHERE id = ? AND addressee_id = ?');
    $stmt->execute([$friendshipId, $user['id']]);

    flash('success', 'Demande refusée.');
    return $response->withHeader('Location', '/friends')->withStatus(302);
});

$app->post('/friends/remove/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $friendId = (int) $args['id'];
    $db = Database::getInstance();

    $stmt = $db->prepare('
        DELETE FROM friendships
        WHERE ((requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)) AND status = ?
    ');
    $stmt->execute([$user['id'], $friendId, $friendId, $user['id'], 'accepted']);

    flash('success', 'Ami retiré.');
    return $response->withHeader('Location', '/friends')->withStatus(302);
});

// --- NOTIFICATIONS ---
$app->get('/notifications', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    $stmt = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
    $stmt->execute([$user['id']]);
    $notifications = $stmt->fetchAll();

    // Mark all read
    $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$user['id']]);

    $html = render('notifications', compact('notifications'));
    $response->getBody()->write($html);
    return $response;
});

// --- PROJECTS ---
$app->get('/projects/create', function (Request $request, Response $response) {
    $user = requireAuth();
    $db = Database::getInstance();

    // Get friends list for member selection
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON (u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END)
        WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = ?
        ORDER BY u.username
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id'], 'accepted']);
    $friends = $stmt->fetchAll();

    $html = render('projects/create', compact('friends'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/projects/create', function (Request $request, Response $response) {
    $user = requireAuth();
    $data = $request->getParsedBody();
    $name = trim($data['name'] ?? '');
    $description = trim($data['description'] ?? '');
    $currency = $data['currency'] ?? 'EUR';
    $members = $data['members'] ?? [];

    if (strlen($name) < 1 || strlen($name) > 100) {
        flash('error', 'Le nom du projet doit faire entre 1 et 100 caractères.');
        return $response->withHeader('Location', '/projects/create')->withStatus(302);
    }

    $db = Database::getInstance();

    $stmt = $db->prepare('INSERT INTO projects (name, description, currency, created_by) VALUES (?, ?, ?, ?)');
    $stmt->execute([$name, $description, $currency, $user['id']]);
    $projectId = $db->lastInsertId();

    // Add creator as admin
    $stmt = $db->prepare('INSERT INTO project_members (project_id, user_id, is_admin) VALUES (?, ?, 1)');
    $stmt->execute([$projectId, $user['id']]);

    // Add selected members
    foreach ($members as $memberId) {
        $memberId = (int) $memberId;
        if ($memberId !== (int)$user['id']) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, is_admin) VALUES (?, ?, 0)');
            $stmt->execute([$projectId, $memberId]);

            // Notify
            $stmt2 = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
            $stmt2->execute([$memberId, 'project_invite', "{$user['username']} t'a ajouté au projet \"$name\"", "/projects/$projectId"]);
        }
    }

    flash('success', "Projet \"$name\" créé ! 🚀");
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

$app->get('/projects/{id}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check membership
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $membership = $stmt->fetch();
    if (!$membership) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    // Project info
    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    // Members
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color, pm.is_admin
        FROM project_members pm
        JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ?
        ORDER BY pm.is_admin DESC, u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    // Expenses
    $stmt = $db->prepare('
        SELECT e.*, u.username as paid_by_name, u.avatar_color as paid_by_color
        FROM expenses e
        JOIN users u ON u.id = e.paid_by
        WHERE e.project_id = ?
        ORDER BY e.created_at DESC
    ');
    $stmt->execute([$projectId]);
    $expenses = $stmt->fetchAll();

    // Calculate balances using DebtSimplifier
    $balances = \App\Services\DebtSimplifier::calculateBalances($db, $projectId);
    $settlements = \App\Services\DebtSimplifier::simplifyDebts($balances);

    // Map user IDs to names
    $memberMap = [];
    foreach ($members as $m) {
        $memberMap[$m['id']] = $m;
    }

    $totalExpenses = array_sum(array_column($expenses, 'amount'));
    $isAdmin = (bool) $membership['is_admin'];

    $html = render('projects/show', compact(
        'project', 'members', 'expenses', 'settlements',
        'memberMap', 'totalExpenses', 'isAdmin', 'membership'
    ));
    $response->getBody()->write($html);
    return $response;
});

$app->get('/projects/{id}/settings', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ? AND is_admin = 1');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'es pas admin de ce projet.");
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color, pm.is_admin
        FROM project_members pm JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ? ORDER BY pm.is_admin DESC, u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    // Friends not in project
    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color FROM friendships f
        JOIN users u ON (u.id = CASE WHEN f.requester_id = ? THEN f.addressee_id ELSE f.requester_id END)
        WHERE (f.requester_id = ? OR f.addressee_id = ?) AND f.status = ?
        AND u.id NOT IN (SELECT user_id FROM project_members WHERE project_id = ?)
        ORDER BY u.username
    ');
    $stmt->execute([$user['id'], $user['id'], $user['id'], 'accepted', $projectId]);
    $availableFriends = $stmt->fetchAll();

    $html = render('projects/settings', compact('project', 'members', 'availableFriends'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/projects/{id}/add-member', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $data = $request->getParsedBody();
    $memberId = (int) ($data['user_id'] ?? 0);
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('INSERT OR IGNORE INTO project_members (project_id, user_id, is_admin) VALUES (?, ?, 0)');
    $stmt->execute([$projectId, $memberId]);

    // Get project name for notification
    $stmt = $db->prepare('SELECT name FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $proj = $stmt->fetch();

    $stmt = $db->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$memberId, 'project_invite', "{$user['username']} t'a ajouté au projet \"{$proj['name']}\"", "/projects/$projectId"]);

    flash('success', 'Membre ajouté !');
    return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
});

$app->post('/projects/{id}/toggle-admin/{userId}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $targetId = (int) $args['userId'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $targetId]);
    $target = $stmt->fetch();
    if ($target) {
        $newAdmin = $target['is_admin'] ? 0 : 1;
        $stmt = $db->prepare('UPDATE project_members SET is_admin = ? WHERE project_id = ? AND user_id = ?');
        $stmt->execute([$newAdmin, $projectId, $targetId]);
    }

    flash('success', 'Rôle mis à jour !');
    return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
});

$app->post('/projects/{id}/remove-member/{userId}', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $targetId = (int) $args['userId'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    // Can't remove yourself if you're the only admin
    if ($targetId === (int)$user['id']) {
        $stmt = $db->prepare('SELECT COUNT(*) as c FROM project_members WHERE project_id = ? AND is_admin = 1');
        $stmt->execute([$projectId]);
        if ($stmt->fetch()['c'] <= 1) {
            flash('error', "Tu es le seul admin, tu ne peux pas te retirer.");
            return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
        }
    }

    $stmt = $db->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $targetId]);

    flash('success', 'Membre retiré.');
    return $response->withHeader('Location', "/projects/$projectId/settings")->withStatus(302);
});

$app->post('/projects/{id}/delete', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check admin
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || !$m['is_admin']) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('DELETE FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);

    flash('success', 'Projet supprimé.');
    return $response->withHeader('Location', '/dashboard')->withStatus(302);
});

// --- EXPENSES ---
$app->get('/projects/{id}/expenses/add', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $db = Database::getInstance();

    // Check membership
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $stmt = $db->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([$projectId]);
    $project = $stmt->fetch();

    $stmt = $db->prepare('
        SELECT u.id, u.username, u.avatar_color
        FROM project_members pm JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ? ORDER BY u.username
    ');
    $stmt->execute([$projectId]);
    $members = $stmt->fetchAll();

    $html = render('expenses/create', compact('project', 'members'));
    $response->getBody()->write($html);
    return $response;
});

$app->post('/projects/{id}/expenses/add', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $projectId = (int) $args['id'];
    $data = $request->getParsedBody();
    $db = Database::getInstance();

    // Check membership
    $stmt = $db->prepare('SELECT * FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    if (!$stmt->fetch()) {
        flash('error', "Tu n'as pas accès à ce projet.");
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $title = trim($data['title'] ?? '');
    $amount = floatval($data['amount'] ?? 0);
    $paidBy = (int) ($data['paid_by'] ?? $user['id']);
    $splitAmong = $data['split_among'] ?? [];

    if (empty($title) || $amount <= 0) {
        flash('error', 'Titre et montant requis.');
        return $response->withHeader('Location', "/projects/$projectId/expenses/add")->withStatus(302);
    }

    if (empty($splitAmong)) {
        // Default: split among all members
        $stmt = $db->prepare('SELECT user_id FROM project_members WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $splitAmong = array_column($stmt->fetchAll(), 'user_id');
    }

    $splitCount = count($splitAmong);
    $splitAmount = round($amount / $splitCount, 2);

    $stmt = $db->prepare('INSERT INTO expenses (project_id, paid_by, title, amount) VALUES (?, ?, ?, ?)');
    $stmt->execute([$projectId, $paidBy, $title, $amount]);
    $expenseId = $db->lastInsertId();

    foreach ($splitAmong as $memberId) {
        $stmt = $db->prepare('INSERT INTO expense_splits (expense_id, user_id, amount) VALUES (?, ?, ?)');
        $stmt->execute([$expenseId, (int)$memberId, $splitAmount]);
    }

    flash('success', "Dépense \"$title\" ajoutée ! 💰");
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

$app->post('/expenses/{id}/delete', function (Request $request, Response $response, array $args) {
    $user = requireAuth();
    $expenseId = (int) $args['id'];
    $db = Database::getInstance();

    // Get expense & check project membership
    $stmt = $db->prepare('SELECT * FROM expenses WHERE id = ?');
    $stmt->execute([$expenseId]);
    $expense = $stmt->fetch();
    if (!$expense) {
        flash('error', 'Dépense introuvable.');
        return $response->withHeader('Location', '/dashboard')->withStatus(302);
    }

    $projectId = $expense['project_id'];

    // Check admin or expense owner
    $stmt = $db->prepare('SELECT is_admin FROM project_members WHERE project_id = ? AND user_id = ?');
    $stmt->execute([$projectId, $user['id']]);
    $m = $stmt->fetch();
    if (!$m || (!$m['is_admin'] && $expense['paid_by'] !== (int)$user['id'])) {
        flash('error', 'Action non autorisée.');
        return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
    }

    $stmt = $db->prepare('DELETE FROM expenses WHERE id = ?');
    $stmt->execute([$expenseId]);

    flash('success', 'Dépense supprimée.');
    return $response->withHeader('Location', "/projects/$projectId")->withStatus(302);
});

// Run app
$app->run();
