<?php
require 'config.php';
require 'header.php';

$group_id = $_GET['id'] ?? 0;
$error = '';   // Variabel penampung pesan error
$success = ''; // Variabel penampung pesan sukses

// Ambil info Group Induk
$stmt = $pdo->prepare("SELECT * FROM cost_groups WHERE id = ?");
$stmt->execute([$group_id]);
$group = $stmt->fetch();

if(!$group) {
    echo "<div class='alert alert-danger'>Group tidak ditemukan! <a href='groups.php'>Kembali</a></div>";
    exit;
}

// --- 1. LOGIC SIMPAN (ADD / UPDATE) DENGAN VALIDASI NAMA ---
if(isset($_POST['save_param'])){
    $param_name = trim($_POST['param_name']);
    $edit_id    = $_POST['edit_id'] ?? 0; // 0 berarti Mode Add
    
    if(empty($param_name)) {
        $error = "Nama parameter tidak boleh kosong.";
    } else {
        // VALIDASI: Cek apakah nama sudah ada di group ini (Kecuali dirinya sendiri saat edit)
        $check = $pdo->prepare("SELECT id FROM cost_parameters WHERE group_id = ? AND parameter_name = ? AND id != ?");
        $check->execute([$group_id, $param_name, $edit_id]);
        
        if($check->rowCount() > 0){
            // GAGAL: Nama sudah terpakai
            $error = "Gagal! Nama parameter '<strong>$param_name</strong>' sudah ada di group ini. Silakan pilih nama lain.";
        } else {
            // BERHASIL: Lanjut Simpan
            if(!empty($edit_id)){
                // Mode UPDATE
                $stmt = $pdo->prepare("UPDATE cost_parameters SET parameter_name = ? WHERE id = ?");
                $stmt->execute([$param_name, $edit_id]);
                $success = "Parameter berhasil di-rename!";
            } else {
                // Mode INSERT
                $stmt = $pdo->prepare("INSERT INTO cost_parameters (group_id, parameter_name) VALUES (?, ?)");
                $stmt->execute([$group_id, $param_name]);
                $success = "Parameter baru berhasil ditambahkan!";
            }
        }
    }
}

// --- 2. LOGIC DELETE ---
if(isset($_GET['del_param'])){
    $stmt = $pdo->prepare("DELETE FROM cost_parameters WHERE id = ?");
    $stmt->execute([$_GET['del_param']]);
    // Redirect agar URL bersih
    header("Location: group_detail.php?id=$group_id&status=deleted");
    exit;
}

// --- 3. LOGIC DUPLICATE (SILENT MODE) ---
if(isset($_GET['dup_param'])){
    try {
        $pdo->beginTransaction();

        // A. Ambil Data Parameter Asli
        $src_id = $_GET['dup_param'];
        $stmtSrc = $pdo->prepare("SELECT * FROM cost_parameters WHERE id = ?");
        $stmtSrc->execute([$src_id]);
        $srcParam = $stmtSrc->fetch();

        if($srcParam) {
            // B. Buat Parameter Baru (Nama + Copy)
            // Cek dulu apakah nama (Copy) sudah ada, jika ada tambah angka acak biar unik
            $newName = $srcParam['parameter_name'] . " (Copy)";
            
            // Insert Parameter Baru
            $stmtNew = $pdo->prepare("INSERT INTO cost_parameters (group_id, parameter_name) VALUES (?, ?)");
            $stmtNew->execute([$group_id, $newName]);
            $newParamId = $pdo->lastInsertId();

            // C. Copy Fields (Level 3)
            $stmtFields = $pdo->prepare("SELECT * FROM parameter_fields WHERE parameter_id = ?");
            $stmtFields->execute([$src_id]);
            $srcFields = $stmtFields->fetchAll();

            $sqlInsertField = "INSERT INTO parameter_fields (parameter_id, field_label, field_type) VALUES (?, ?, ?)";
            $stmtInsertField = $pdo->prepare($sqlInsertField);

            foreach($srcFields as $f) {
                $stmtInsertField->execute([$newParamId, $f['field_label'], $f['field_type']]);
            }

            $pdo->commit();
            // Redirect dengan status sukses (TANPA POPUP)
            header("Location: group_detail.php?id=$group_id&status=dup_success");
            exit;
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Gagal duplicate: " . $e->getMessage();
    }
}

// --- 4. MENANGKAP PESAN DARI REDIRECT (GET) ---
if(isset($_GET['status'])){
    if($_GET['status'] == 'dup_success') $success = "Duplikasi sukses! Silakan rename parameter hasil copy.";
    if($_GET['status'] == 'deleted') $success = "Parameter berhasil dihapus.";
}

// --- 5. AMBIL DATA EDIT (JIKA ADA) ---
$editData = null;
if(isset($_GET['edit_param'])){
    $stmt = $pdo->prepare("SELECT * FROM cost_parameters WHERE id = ?");
    $stmt->execute([$_GET['edit_param']]);
    $editData = $stmt->fetch();
}

// --- 6. LIST DATA ---
$params = $pdo->prepare("SELECT * FROM cost_parameters WHERE group_id = ? ORDER BY id ASC");
$params->execute([$group_id]);
$paramList = $params->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="fas fa-folder-open text-warning"></i> <?= htmlspecialchars($group['group_name']) ?></h3>
    <a href="groups.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali ke List Group</a>
</div>

<?php if($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>


<div class="card mb-4 border-primary shadow-sm">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <span>Level 2: Manage Parameters</span>
        <?php if($editData): ?>
            <span class="badge bg-warning text-dark">Mode Edit: <?= htmlspecialchars($editData['parameter_name']) ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST" class="d-flex gap-2">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            
            <input type="text" name="param_name" class="form-control" 
                   placeholder="Nama Parameter (ex: Rental Mobil)" 
                   value="<?= htmlspecialchars($editData['parameter_name'] ?? '') ?>" required>
            
            <button type="submit" name="save_param" class="btn <?= $editData ? 'btn-warning' : 'btn-success' ?>">
                <i class="fas <?= $editData ? 'fa-save' : 'fa-plus' ?>"></i> 
                <?= $editData ? 'Update Name' : 'Add Parameter' ?>
            </button>

            <?php if($editData): ?>
                <a href="group_detail.php?id=<?= $group_id ?>" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover table-bordered align-middle shadow-sm">
        <thead class="table-light">
            <tr>
                <th>Nama Parameter / Item</th>
                <th class="text-center" width="220">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($paramList as $p): ?>
            <tr class="<?= ($editData && $editData['id'] == $p['id']) ? 'table-warning' : '' ?>">
                <td>
                    <a href="manage_fields.php?id=<?= $p['id'] ?>" class="fw-bold text-decoration-none text-primary fs-5">
                        <i class="fas fa-cube me-2"></i> <?= htmlspecialchars($p['parameter_name']) ?>
                    </a>
                    <div class="small text-muted ms-4">
                        <?php 
                            // Tampilkan sekilas info jumlah field
                            $stmtC = $pdo->prepare("SELECT count(*) FROM parameter_fields WHERE parameter_id = ?");
                            $stmtC->execute([$p['id']]);
                            $count = $stmtC->fetchColumn();
                            echo "$count Input Fields";
                        ?>
                    </div>
                </td>
                <td class="text-center">
                    
                    <a href="group_detail.php?id=<?= $group_id ?>&dup_param=<?= $p['id'] ?>" class="btn btn-sm btn-info text-white me-1" title="Duplicate (Copy)" onclick="return confirm('Duplicate parameter ini?')">
                        <i class="fas fa-copy"></i>
                    </a>

                    <a href="group_detail.php?id=<?= $group_id ?>&edit_param=<?= $p['id'] ?>" class="btn btn-sm btn-warning text-dark me-1" title="Rename">
                        <i class="fas fa-pencil-alt"></i>
                    </a>
                    
                    <a href="group_detail.php?id=<?= $group_id ?>&del_param=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus parameter ini selamanya?')" title="Hapus">
                        <i class="fas fa-trash"></i>
                    </a>

                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php if(count($paramList) === 0): ?>
                <tr><td colspan="2" class="text-center text-muted py-4">Belum ada parameter.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>