<?php
require_once __DIR__ . '/includes/auth.php';
requireColLogin();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1")->fetch();
$rate = (float)($settings['exchange_rate'] ?? 50.00);
$secCurrency = $settings['secondary_currency'] ?? 'VES';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoiceNumber = strtoupper(trim($_POST['invoice_number'] ?? ''));
    $clientName = trim($_POST['client_name'] ?? '');
    $contactPerson = trim($_POST['contact_person'] ?? '');
    $contactPhone = trim($_POST['contact_phone'] ?? '');
    $contactEmail = trim($_POST['contact_email'] ?? '');
    $issueDate = $_POST['issue_date'] ?? date('Y-m-d');
    $dueDate = $_POST['due_date'] ?? date('Y-m-d', strtotime('+15 days'));
    $totalUsd = (float)($_POST['total_usd'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    if ($invoiceNumber === '') {
        $invoiceNumber = 'FAC-' . date('Y') . '-' . random_int(100, 999);
    }

    if ($clientName === '' || $contactPerson === '' || $totalUsd <= 0) {
        $error = 'Completa el cliente, la persona de contacto y un monto mayor que cero.';
    } else {
        try {
            $pdo->beginTransaction();

            $initialStage = (strtotime($dueDate) < strtotime('today')) ? 'En Mora' : 'Al día';

            $ins = $pdo->prepare("INSERT INTO invoices (invoice_number, client_name, contact_person, contact_phone, contact_email, issue_date, due_date, total_usd, paid_usd, collection_stage, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0.00, ?, ?)");
            $ins->execute([
                $invoiceNumber,
                $clientName,
                $contactPerson,
                $contactPhone !== '' ? $contactPhone : null,
                $contactEmail !== '' ? $contactEmail : null,
                $issueDate,
                $dueDate,
                round($totalUsd, 2),
                $initialStage,
                $notes !== '' ? $notes : null,
            ]);
            $invoiceId = (int)$pdo->lastInsertId();

            $log = $pdo->prepare("INSERT INTO collection_logs (invoice_id, action_type, amount_paid_usd, note) VALUES (?, 'Factura registrada', 0.00, ?)");
            $log->execute([$invoiceId, "Factura {$invoiceNumber} ingresada a cartera por " . formatUsd($totalUsd) . "."]);

            $pdo->commit();
            redirect("invoice_view.php?id={$invoiceId}", "Factura {$invoiceNumber} registrada en cartera.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            $error = 'No se pudo guardar la factura. Verifica que el número de factura no esté repetido.';
        }
    }
}

$pageTitle = 'Nueva Factura por Cobrar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <h4 class="fw-bold mb-1">Registrar Factura en Cartera</h4>
    <p class="text-muted small mb-4">Tasa activa de referencia: <strong>1 USD = <?= e((string)$rate) ?> <?= e($secCurrency) ?></strong></p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Número de Factura</label>
          <input type="text" name="invoice_number" class="form-control" placeholder="FAC-2026-045 (o dejar vacío)">
        </div>
        <div class="col-md-8">
          <label class="form-label">Cliente / Razón Social *</label>
          <input type="text" name="client_name" class="form-control" placeholder="Ej. Distribuidora Central C.A." required>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Persona de Contacto / Pagos *</label>
          <input type="text" name="contact_person" class="form-control" placeholder="Nombre del encargado" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Teléfono / WhatsApp</label>
          <input type="text" name="contact_phone" class="form-control" placeholder="+58 414-0000000">
        </div>
        <div class="col-md-4">
          <label class="form-label">Correo electrónico</label>
          <input type="email" name="contact_email" class="form-control" placeholder="pagos@cliente.com">
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label">Fecha de Emisión</label>
          <input type="date" name="issue_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Fecha de Vencimiento</label>
          <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" class="form-control" required>
        </div>
        <div class="col-md-4">
          <label class="form-label">Monto Total (USD) *</label>
          <input type="number" step="0.01" min="0.01" name="total_usd" id="totalUsdInput" class="form-control" placeholder="0.00" required>
          <div class="form-text">Equivalente: <span id="secPreview">0,00</span> <?= e($secCurrency) ?></div>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label">Notas / Condiciones</label>
        <textarea name="notes" rows="2" class="form-control" placeholder="Orden de compra asociada, acuerdos de pago, observaciones..."></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success">Guardar Factura</button>
        <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<script>
const rate = <?= json_encode($rate) ?>;
const totalInput = document.getElementById('totalUsdInput');
const secPreview = document.getElementById('secPreview');

totalInput.addEventListener('input', () => {
  const val = parseFloat(totalInput.value) || 0;
  secPreview.textContent = (val * rate).toLocaleString('es-VE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>