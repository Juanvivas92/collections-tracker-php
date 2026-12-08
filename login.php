<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['col_user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['demo_login'])) {
        $stmt = $pdo->query("SELECT id, name, email FROM users ORDER BY id ASC LIMIT 1");
        $user = $stmt->fetch();
        if ($user) {
            $_SESSION['col_user_id'] = (int)$user['id'];
            $_SESSION['col_user_name'] = $user['name'];
            redirect('index.php', 'Sesión demo iniciada.');
        }
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Ingresa tu correo y contraseña.';
    } else {
        $stmt = $pdo->prepare("SELECT id, name, password_hash FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['col_user_id'] = (int)$user['id'];
            $_SESSION['col_user_name'] = $user['name'];
            redirect('index.php', 'Bienvenido, ' . $user['name'] . '.');
        } else {
            $error = 'Credenciales inválidas.';
        }
    }
}

$pageTitle = 'Acceso Cobranza';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h4 class="fw-bold mb-1">Cobranza &amp; Cartera — Acceso</h4>
        <p class="text-muted small mb-4">Seguimiento de facturas, vencimientos, promesas de pago y abonos.</p>

        <?php if ($error !== ''): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="mb-3">
          <div class="mb-3">
            <label class="form-label">Correo electrónico</label>
            <input type="email" name="email" class="form-control" placeholder="cobranza@ops-portfolio.local" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Contraseña</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button type="submit" class="btn btn-dark w-100">Iniciar Sesión</button>
        </form>

        <hr>

        <form method="POST">
          <input type="hidden" name="demo_login" value="1">
          <button type="submit" class="btn btn-outline-primary w-100">⚡ Acceso Demo con 1 Clic</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>