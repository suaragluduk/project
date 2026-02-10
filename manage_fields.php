<?php
require 'config.php';
require 'header.php';

$param_id = $_GET['id'] ?? 0;
// Ambil info parameter
$stmt = $pdo->prepare("SELECT cp.*, cg.group_name, cg.id as group_id FROM cost_parameters cp JOIN cost_groups cg ON cp.group_id = cg.id WHERE cp.id = ?");
$stmt->execute([$param_id]);
$param = $stmt->fetch();

if(!$param) die("Parameter not found");

// --- LOGIC SAVE ---
if(isset($_POST['save_field'])){
    $label = $_POST['label'];
    $type  = $_POST['type'];
    $role  = $_POST['role']; // Tangkap Role
    
    if(!empty($_POST['edit_id'])){
        $stmt = $pdo->prepare("UPDATE parameter_fields SET field_label=?, field_type=?, field_role=? WHERE id=?");
        $stmt->execute([$label, $type, $role, $_POST['edit_id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO parameter_fields (parameter_id, field_label, field_type, field_role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$param_id, $label, $type, $role]);
    }
    header("Location: manage_fields.php?id=$param_id");
    exit;
}

// Logic Delete
if(isset($_GET['del_field'])){
    $stmt = $pdo->prepare("DELETE FROM parameter_fields WHERE id = ?");
    $stmt->execute([$_GET['del_field']]);
    header("Location: manage_fields.php?id=$param_id");
}

// Logic Edit Data
$editData = null;
if(isset($_GET['edit_field'])){
    $stmt = $pdo->prepare("SELECT * FROM parameter_fields WHERE id = ?");
    $stmt->execute([$_GET['edit_field']]);
    $editData = $stmt->fetch();
}

$fields = $pdo->prepare("SELECT * FROM parameter_fields WHERE parameter_id = ?");
$fields->execute([$param_id]);
$fieldList = $fields->fetchAll();
?>

<a href="group_detail.php?id=<?= $param['group_id'] ?>" class="btn btn-sm btn-secondary mb-3"><i class="fas fa-arrow-left"></i> Kembali</a>

<div class="card border-success">
    <div class="card-header bg-success text-white">
        Level 3: Manage Values untuk "<strong><?= htmlspecialchars($param['parameter_name']) ?></strong>"
    </div>
    <div class="card-body">
        
        <form method="POST" class="row g-3 mb-4 align-items-end bg-light p-3 border rounded">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            
            <div class="col-md-4">
                <label class="form-label small fw-bold">Nama Label</label>
                <input type="text" name="label" class="form-control" placeholder="ex: Gaji Harian" 
                       value="<?= $editData['field_label'] ?? '' ?>" required>
            </div>
            
            <div class="col-md-3">
                <label class="form-label small fw-bold">Tipe Input</label>
                <select name="type" class="form-select">
                    <option value="number" <?= ($editData['field_type'] ?? '') == 'number' ? 'selected' : '' ?>>Angka (Numeric)</option>
                    <option value="text" <?= ($editData['field_type'] ?? '') == 'text' ? 'selected' : '' ?>>Teks (Huruf)</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-bold">Fungsi Rumus</label>
                <select name="role" class="form-select border-primary">
                    <option value="general" <?= ($editData['field_role'] ?? '') == 'general' ? 'selected' : '' ?>>Info Saja (No Calc)</option>
                    <option value="multiplier" <?= ($editData['field_role'] ?? '') == 'multiplier' ? 'selected' : '' ?>>Pengali (Qty/Durasi)</option>
                    <option value="price" <?= ($editData['field_role'] ?? '') == 'price' ? 'selected' : '' ?>>Nominal Utama (Gaji)</option>
                    <option value="extra" <?= ($editData['field_role'] ?? '') == 'extra' ? 'selected' : '' ?>>Extra/Bonus (Opsional)</option>
                </select>
            </div>

            <div class="col-md-2">
                <button type="submit" name="save_field" class="btn <?= $editData ? 'btn-warning' : 'btn-primary' ?> w-100">
                    <?= $editData ? 'Update' : 'Add' ?>
                </button>
            </div>
        </form>

        <h5 class="mt-4">List Komponen Input:</h5>
        <ul class="list-group">
            <?php foreach($fieldList as $f): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <strong><?= htmlspecialchars($f['field_label']) ?></strong>
                    <br>
                    <?php if($f['field_role'] == 'multiplier'): ?>
                        <span class="badge bg-danger">Pengali (x)</span>
                    <?php elseif($f['field_role'] == 'price'): ?>
                        <span class="badge bg-success">Nominal (+)</span>
                    <?php elseif($f['field_role'] == 'extra'): ?>
                        <span class="badge bg-info text-dark">Extra/Bonus (+checkbox)</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">Teks Info</span>
                    <?php endif; ?>
                </div>
                <div>
                    <a href="manage_fields.php?id=<?= $param_id ?>&edit_field=<?= $f['id'] ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                    <a href="manage_fields.php?id=<?= $param_id ?>&del_field=<?= $f['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="fas fa-times"></i></a>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        
        <div class="alert alert-info mt-3 small">
            <strong>Cara Kerja Rumus:</strong><br>
            Total = (Semua Pengali dikalikan) X (Nominal Utama + Nominal Extra)
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>