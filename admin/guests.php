<?php
session_start();
// Verificar autenticação
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$db = getDb();

// ── Ações POST ────────────────────────────────────────────────────────────────
$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrfToken)) {
        $error = 'Requisição inválida.';
    } else {
        $action = $_POST['action'] ?? '';

        // ─── Adicionar convidado ───────────────────────────────────────────
        if ($action === 'add') {
            $name           = trim($_POST['name'] ?? '');
            $phone          = normalizePhone($_POST['phone'] ?? '');
            $maxCompanions  = max(0, (int)($_POST['max_companions'] ?? 0));
            $deadline       = $_POST['deadline'] ?? '';

            if (!$name || strlen($phone) < 10 || !$deadline) {
                $error = 'Preencha todos os campos obrigatórios.';
            } else {
                try {
                    $stmt = $db->prepare(
                        'INSERT INTO guests (name, phone, max_companions, deadline) VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$name, $phone, $maxCompanions, $deadline]);
                    $success = "Convidado \"{$name}\" adicionado com sucesso.";
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $error = 'Já existe um convidado com esse telefone.';
                    } else {
                        $error = 'Erro ao salvar convidado.';
                    }
                }
            }

        // ─── Editar convidado ──────────────────────────────────────────────
        } elseif ($action === 'edit') {
            $id             = (int)($_POST['id'] ?? 0);
            $name           = trim($_POST['name'] ?? '');
            $phone          = normalizePhone($_POST['phone'] ?? '');
            $maxCompanions  = max(0, (int)($_POST['max_companions'] ?? 0));
            $deadline       = $_POST['deadline'] ?? '';

            if (!$id || !$name || strlen($phone) < 10 || !$deadline) {
                $error = 'Preencha todos os campos obrigatórios.';
            } else {
                try {
                    $stmt = $db->prepare(
                        'UPDATE guests SET name = ?, phone = ?, max_companions = ?, deadline = ? WHERE id = ?'
                    );
                    $stmt->execute([$name, $phone, $maxCompanions, $deadline, $id]);
                    $success = "Convidado \"{$name}\" atualizado.";
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $error = 'Já existe outro convidado com esse telefone.';
                    } else {
                        $error = 'Erro ao atualizar convidado.';
                    }
                }
            }

        // ─── Excluir convidado ─────────────────────────────────────────────
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                $stmt = $db->prepare('DELETE FROM guests WHERE id = ?');
                $stmt->execute([$id]);
                $success = 'Convidado removido.';
            }
        }
    }
    // PRG: redireciona para evitar reenvio do formulário
    if ($success) {
        setFlash('success', $success);
        header('Location: guests.php');
        exit;
    }
}

$flash = getFlash();

// ── Buscar convidados com status RSVP ─────────────────────────────────────────
$guests = $db->query(
    'SELECT g.*, r.status, r.companions_count, r.updated_at AS rsvp_updated
     FROM guests g
     LEFT JOIN rsvps r ON r.guest_id = g.id
     ORDER BY g.name ASC'
)->fetchAll();

// Convidado para editar (quando vem via ?edit=ID)
$editGuest = null;
if (isset($_GET['edit'])) {
    $editId    = (int)$_GET['edit'];
    $editStmt  = $db->prepare('SELECT * FROM guests WHERE id = ?');
    $editStmt->execute([$editId]);
    $editGuest = $editStmt->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convidados — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-body">

<?php include 'includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-topbar">
        <h1 class="admin-page-title"><i class="bi bi-people me-2"></i>Convidados</h1>
        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-person-plus me-1"></i>Novo Convidado
        </button>
    </div>

    <div class="admin-content">

        <!-- Flash -->
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
            <?= h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
        <?php endif; ?>

        <!-- Tabela de convidados -->
        <div class="card admin-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><strong><?= count($guests) ?></strong> convidado(s)</span>
                <input
                    type="search"
                    id="searchGuests"
                    class="form-control form-control-sm w-auto"
                    placeholder="Buscar nome ou telefone…">
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="guestsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>Nome</th>
                            <th>Telefone</th>
                            <th class="text-center">Máx. acomp.</th>
                            <th>Prazo</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Confirmados</th>
                            <th class="text-center">Convite Enviado</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($guests as $g): ?>
                        <tr>
                            <td class="fw-semibold"><?= h($g['name']) ?></td>
                            <td><code><?= h(formatPhone($g['phone'])) ?></code></td>
                            <td class="text-center"><?= $g['max_companions'] ?></td>
                            <td>
                                <?php
                                $dp = isDeadlinePassed($g['deadline']);
                                $color = $dp ? 'text-danger' : 'text-success';
                                echo '<span class="' . $color . '">' . h(date('d/m/Y', strtotime($g['deadline']))) . '</span>';
                                if ($dp) echo ' <small class="text-muted">(encerrado)</small>';
                                ?>
                            </td>
                            <td class="text-center">
                                <?php if ($g['status'] === 'confirmed'): ?>
                                    <span class="badge bg-success"><i class="bi bi-check2"></i> Confirmado</span>
                                <?php elseif ($g['status'] === 'declined'): ?>
                                    <span class="badge bg-danger"><i class="bi bi-x"></i> Recusado</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Aguardando</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?= $g['status'] === 'confirmed'
                                    ? (1 + (int)$g['companions_count']) . ' pess.'
                                    : '—' ?>
                            </td>
                            <td class="text-center">
                                <button
                                    class="btn btn-sm invitation-toggle"
                                    data-id="<?= $g['id'] ?>"
                                    data-status="<?= $g['invitation_sent'] ?>"
                                    title="Marcar convite enviado">
                                    <i class="bi <?= $g['invitation_sent'] ? 'bi-check-circle-fill text-success' : 'bi-circle text-secondary' ?>"></i>
                                </button>
                            </td>
                            <td class="text-center">
                                <button
                                    class="btn btn-outline-warning btn-sm me-1"
                                    onclick="openEditModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, 'UTF-8') ?>)"
                                    title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="https://wa.me/<?= $g['phone'] ?>"
                                    class="btn btn-outline-success btn-sm me-1"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title="WhatsApp">
                                    <i class="bi bi-whatsapp"></i>
                                </a>
                                <button
                                    class="btn btn-outline-danger btn-sm"
                                    onclick="confirmDelete(<?= $g['id'] ?>, '<?= h(addslashes($g['name'])) ?>')"
                                    title="Excluir">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($guests)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">Nenhum convidado cadastrado.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /.admin-content -->
</main>

<!-- ── Modal: Adicionar convidado ─────────────────────────────────────── -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-light border-secondary">
            <form method="POST" action="guests.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="add">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="addModalLabel"><i class="bi bi-person-plus me-2"></i>Novo Convidado</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control bg-dark text-light border-secondary" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefone (com DDD) <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" class="form-control bg-dark text-light border-secondary" placeholder="(21) 99999-9999" required>
                        <small class="text-muted">Apenas dígitos serão salvos.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Máximo de acompanhantes</label>
                        <input type="number" name="max_companions" class="form-control bg-dark text-light border-secondary" value="0" min="0" max="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Prazo para confirmar <span class="text-danger">*</span></label>
                        <input type="date" name="deadline" class="form-control bg-dark text-light border-secondary" required
                               value="2026-05-31" min="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">Adicionar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal: Editar convidado ────────────────────────────────────────── -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-light border-secondary">
            <form method="POST" action="guests.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="editModalLabel"><i class="bi bi-pencil me-2"></i>Editar Convidado</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control bg-dark text-light border-secondary" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefone (com DDD) <span class="text-danger">*</span></label>
                        <input type="tel" name="phone" id="edit_phone" class="form-control bg-dark text-light border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Máximo de acompanhantes</label>
                        <input type="number" name="max_companions" id="edit_max_companions" class="form-control bg-dark text-light border-secondary" min="0" max="10">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Prazo para confirmar <span class="text-danger">*</span></label>
                        <input type="date" name="deadline" id="edit_deadline" class="form-control bg-dark text-light border-secondary" required>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning">Salvar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── Modal: Confirmar exclusão ─────────────────────────────────────── -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content bg-dark text-light border-danger">
            <form method="POST" action="guests.php">
                <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-header border-danger">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar exclusão</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Excluir o convidado <strong id="delete_name"></strong>?</p>
                    <p class="text-muted small">A confirmação de presença também será removida.</p>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger btn-sm">Excluir</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// ── Filtro por texto ─────────────────────────────────────────────────────────
document.getElementById('searchGuests').addEventListener('input', function () {
    const q = this.value.toLowerCase();
    document.querySelectorAll('#guestsTable tbody tr').forEach(function (row) {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
});

// ── Abrir modal de edição ────────────────────────────────────────────────────
function openEditModal(guest) {
    document.getElementById('edit_id').value            = guest.id;
    document.getElementById('edit_name').value          = guest.name;
    document.getElementById('edit_phone').value         = guest.phone;
    document.getElementById('edit_max_companions').value = guest.max_companions;
    document.getElementById('edit_deadline').value      = guest.deadline;
    new bootstrap.Modal(document.getElementById('editModal')).show();
}

// ── Confirmar exclusão ────────────────────────────────────────────────────────
function confirmDelete(id, name) {
    document.getElementById('delete_id').value  = id;
    document.getElementById('delete_name').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}

// ── Toggle de Convite Enviado ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const toggleButtons = document.querySelectorAll('.invitation-toggle');
    
    toggleButtons.forEach(button => {
        button.addEventListener('click', async function(e) {
            e.preventDefault();
            const id = this.dataset.id;
            const currentStatus = parseInt(this.dataset.status);
            const newStatus = currentStatus ? 0 : 1;
            
            try {
                const response = await fetch('/40anos-herminio/api/update-invitation-status.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        id: id, 
                        invitation_sent: newStatus 
                    })
                });
                
                if (response.ok) {
                    const data = await response.json();
                    if (data.success) {
                        // Atualizar estado do botão
                        this.dataset.status = newStatus;
                        const icon = this.querySelector('i');
                        
                        if (newStatus) {
                            icon.className = 'bi bi-check-circle-fill text-success';
                        } else {
                            icon.className = 'bi bi-circle text-secondary';
                        }
                    } else {
                        alert('Erro ao atualizar status do convite');
                    }
                } else {
                    alert('Erro ao atualizar status do convite');
                }
            } catch (error) {
                console.error('Erro ao atualizar convite:', error);
                alert('Erro ao atualizar status do convite');
            }
        });
    });
});
</script>
</body>
</html>
