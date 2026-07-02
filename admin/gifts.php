<?php
session_start();
ini_set('display_errors', '1');
error_reporting(E_ALL);
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

require_once dirname(__DIR__) . '/config.php';

require_once dirname(__DIR__) . '/includes/db.php';

require_once dirname(__DIR__) . '/includes/functions.php';

ini_set('display_errors', '1');
error_reporting(E_ALL);

$db    = getDb();
$error = '';



const GIFT_UPLOAD_DIR = __DIR__ . '/../assets/uploads/gifts';
const GIFT_ADMIN_UPLOAD_URL = '../assets/uploads/gifts';
const GIFT_MAX_IMAGE_SIZE = 2097152;

function getGiftUploadErrorMessage(int $errorCode): string
{
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'A imagem excede o tamanho permitido pelo servidor.';

        case UPLOAD_ERR_PARTIAL:
            return 'O upload da imagem foi enviado apenas parcialmente. Tente novamente.';

        case UPLOAD_ERR_NO_TMP_DIR:
            return 'A pasta temporária de upload do servidor não está configurada.';

        case UPLOAD_ERR_CANT_WRITE:
            return 'O servidor não conseguiu gravar a imagem no disco.';

        case UPLOAD_ERR_EXTENSION:
            return 'Uma extensão do PHP interrompeu o upload da imagem.';

        default:
            return 'Falha ao enviar a imagem.';
    }
}

function deleteGiftImage(?string $filename): void
{
    if (!$filename) {
        return;
    }

    $path = GIFT_UPLOAD_DIR . '/' . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

function uploadGiftImage(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(getGiftUploadErrorMessage((int) $file['error']));
    }

    if (($file['size'] ?? 0) > GIFT_MAX_IMAGE_SIZE) {
        throw new RuntimeException('A imagem deve ter no máximo 2 MB.');
    }

    if (!is_dir(GIFT_UPLOAD_DIR) && !mkdir(GIFT_UPLOAD_DIR, 0775, true) && !is_dir(GIFT_UPLOAD_DIR)) {
        throw new RuntimeException('Não foi possível preparar a pasta de upload.');
    }

    if (!is_writable(GIFT_UPLOAD_DIR)) {
        throw new RuntimeException('A pasta de upload não tem permissão de escrita.');
    }

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('O arquivo enviado não foi recebido corretamente pelo servidor.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $allowedMimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimeTypes[$mime])) {
        throw new RuntimeException('Envie uma imagem JPG, PNG, GIF ou WEBP.');
    }

    $filename = sprintf('gift_%s.%s', bin2hex(random_bytes(16)), $allowedMimeTypes[$mime]);
    $destination = GIFT_UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Não foi possível salvar a imagem enviada.');
    }

    return $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrfToken)) {
        $error = 'Requisição inválida.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add') {
            $name  = trim($_POST['name'] ?? '');
            $value = (float)str_replace(',', '.', $_POST['value'] ?? '0');

            if (!$name || $value < 0) {
                $error = 'Preencha o nome e um valor válido.';
            } else {
                try {
                    $image = uploadGiftImage($_FILES['image'] ?? []);
                    $stmt = $db->prepare('INSERT INTO gifts (name, value, image) VALUES (?, ?, ?)');
                    $stmt->execute([$name, $value, $image]);
                    setFlash('success', "Presente \"{$name}\" adicionado.");
                    header('Location: gifts.php');
                    exit;
                } catch (Throwable $e) {
                    $error = $e->getMessage();
                }
            }

        } elseif ($action === 'edit') {
            $id    = (int)($_POST['id'] ?? 0);
            $name  = trim($_POST['name'] ?? '');
            $value = (float)str_replace(',', '.', $_POST['value'] ?? '0');

            if (!$id || !$name || $value < 0) {
                $error = 'Preencha todos os campos.';
            } else {
                $stmt = $db->prepare('SELECT image FROM gifts WHERE id = ?');
                $stmt->execute([$id]);
                $currentGift = $stmt->fetch();

                if (!$currentGift) {
                    $error = 'Presente não encontrado.';
                } else {
                    try {
                        $newImage = uploadGiftImage($_FILES['image'] ?? []);
                        $image = $currentGift['image'];

                        if ($newImage !== null) {
                            deleteGiftImage($currentGift['image']);
                            $image = $newImage;
                        }

                        $stmt = $db->prepare('UPDATE gifts SET name = ?, value = ?, image = ? WHERE id = ?');
                        $stmt->execute([$name, $value, $image, $id]);
                        setFlash('success', "Presente \"{$name}\" atualizado.");
                        header('Location: gifts.php');
                        exit;
                    } catch (Throwable $e) {
                        $error = $e->getMessage();
                    }
                }
            }

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id) {
                $stmt = $db->prepare('SELECT image FROM gifts WHERE id = ?');
                $stmt->execute([$id]);
                $giftToDelete = $stmt->fetch();

                $stmt = $db->prepare('DELETE FROM gifts WHERE id = ?');
                $stmt->execute([$id]);

                if ($giftToDelete) {
                    deleteGiftImage($giftToDelete['image']);
                }

                setFlash('success', 'Presente removido.');
                header('Location: gifts.php');
                exit;
            }
        }
    }
}

$flash  = getFlash();
$gifts  = $db->query('SELECT * FROM gifts ORDER BY value DESC, name ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Presentes — Admin <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/admin.css">
    <style>
        .gift-thumb {
            width: 64px;
            height: 64px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.04);
        }

        .gift-thumb-placeholder {
            width: 64px;
            height: 64px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            color: #adb5bd;
            border: 1px dashed rgba(255, 255, 255, 0.2);
        }

        .gift-preview-box {
            display: none;
        }

        .gift-preview-box.is-visible {
            display: block;
        }
    </style>
</head>
<body class="admin-body">

<?php include 'includes/sidebar.php'; ?>

<main class="admin-main">
    <div class="admin-topbar">
        <h1 class="admin-page-title"><i class="bi bi-gift me-2"></i>Lista de Presentes</h1>
        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-lg me-1"></i>Novo Presente
        </button>
    </div>

    <div class="admin-content">

        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
            <?= h($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= h($error) ?></div>
        <?php endif; ?>

        <!-- Resumo -->
        <?php if (!empty($gifts)):
            $totalValue = array_sum(array_column($gifts, 'value'));
        ?>
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="admin-stat-card">
                    <div class="stat-value"><?= count($gifts) ?></div>
                    <div class="stat-label">Itens</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="admin-stat-card">
                    <div class="stat-value">R$ <?= number_format($totalValue, 0, ',', '.') ?></div>
                    <div class="stat-label">Soma total</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabela -->
        <div class="card admin-card">
            <div class="card-header">
                <strong><?= count($gifts) ?></strong> presente(s) cadastrado(s)
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Imagem</th>
                            <th>Nome do Presente</th>
                            <th class="text-end">Valor sugerido</th>
                            <th class="text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gifts as $i => $g): ?>
                        <tr>
                            <td class="text-muted"><?= $i + 1 ?></td>
                            <td>
                                <?php if (!empty($g['image'])): ?>
                                <img
                                    src="<?= h(GIFT_ADMIN_UPLOAD_URL . '/' . $g['image']) ?>"
                                    alt="<?= h($g['name']) ?>"
                                    class="gift-thumb">
                                <?php else: ?>
                                <span class="gift-thumb-placeholder">
                                    <i class="bi bi-image"></i>
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-semibold"><?= h($g['name']) ?></td>
                            <td class="text-end">
                                <span class="text-warning fw-bold">
                                    R$ <?= number_format($g['value'], 2, ',', '.') ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button
                                    class="btn btn-outline-warning btn-sm me-1"
                                    onclick="openEditModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, 'UTF-8') ?>)"
                                    title="Editar">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button
                                    class="btn btn-outline-danger btn-sm"
                                    onclick="confirmDelete(<?= $g['id'] ?>, '<?= h(addslashes($g['name'])) ?>')"
                                    title="Excluir">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($gifts)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                Nenhum presente cadastrado ainda.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <p class="text-muted small mt-2">
            <i class="bi bi-info-circle me-1"></i>
            Os valores sugeridos serão exibidos para os convidados junto ao QR Code PIX.
        </p>

    </div>
</main>

<!-- ── Modal: Adicionar presente ─────────────────────────────────────── -->
<div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-light border-secondary">
            <form method="POST" action="gifts.php" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="add">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="addModalLabel"><i class="bi bi-gift me-2"></i>Novo Presente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome do presente <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control bg-dark text-light border-secondary"
                               placeholder="Ex: Jogo de panelas" required maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Valor sugerido (R$) <span class="text-danger">*</span></label>
                        <input type="number" name="value" class="form-control bg-dark text-light border-secondary"
                               placeholder="150.00" min="0" step="0.01" required>
                        <small class="text-muted">Use ponto como separador decimal.</small>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Imagem do presente</label>
                        <input
                            type="file"
                            name="image"
                            class="form-control bg-dark text-light border-secondary"
                            accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">Formatos aceitos: JPG, PNG, GIF e WEBP. Máximo de 2 MB.</small>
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

<!-- ── Modal: Editar presente ────────────────────────────────────────── -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-light border-secondary">
            <form method="POST" action="gifts.php" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Editar Presente</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nome do presente <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control bg-dark text-light border-secondary" required maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Valor sugerido (R$) <span class="text-danger">*</span></label>
                        <input type="number" name="value" id="edit_value" class="form-control bg-dark text-light border-secondary" min="0" step="0.01" required>
                    </div>
                    <div class="mb-3 gift-preview-box" id="edit_image_preview_box">
                        <label class="form-label d-block">Imagem atual</label>
                        <img src="" alt="Imagem atual do presente" id="edit_image_preview" class="gift-thumb">
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Trocar imagem</label>
                        <input
                            type="file"
                            name="image"
                            id="edit_image"
                            class="form-control bg-dark text-light border-secondary"
                            accept="image/jpeg,image/png,image/gif,image/webp">
                        <small class="text-muted">Envie uma nova imagem apenas se quiser substituir a atual.</small>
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
            <form method="POST" action="gifts.php">
                <input type="hidden" name="csrf_token" value="<?= h(generateCsrfToken()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-header border-danger">
                    <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar exclusão</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Excluir o presente <strong id="delete_name"></strong>?</p>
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
function openEditModal(gift) {
    const previewBox = document.getElementById('edit_image_preview_box');
    const preview = document.getElementById('edit_image_preview');

    document.getElementById('edit_id').value    = gift.id;
    document.getElementById('edit_name').value  = gift.name;
    document.getElementById('edit_value').value = gift.value;
    document.getElementById('edit_image').value = '';

    if (gift.image) {
        preview.src = '<?= h(GIFT_ADMIN_UPLOAD_URL) ?>/' + gift.image;
        previewBox.classList.add('is-visible');
    } else {
        preview.src = '';
        previewBox.classList.remove('is-visible');
    }

    new bootstrap.Modal(document.getElementById('editModal')).show();
}

function confirmDelete(id, name) {
    document.getElementById('delete_id').value           = id;
    document.getElementById('delete_name').textContent   = name;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>
</body>
</html>
