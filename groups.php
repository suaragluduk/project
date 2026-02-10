<?php
require 'config.php';
require 'header.php';

// --- 1. LOGIC ADD GROUP ---
if(isset($_POST['add_group'])){
    $group_name = trim($_POST['group_name']);
    if(!empty($group_name)){
        $stmt = $pdo->prepare("INSERT INTO cost_groups (group_name) VALUES (?)");
        $stmt->execute([$group_name]);
        echo "<script>window.location='groups.php';</script>";
    }
}

// --- 2. LOGIC DELETE GROUP (YANG DIPERBAIKI) ---
if(isset($_GET['del'])){
    $id = $_GET['del'];
    try {
        $pdo->beginTransaction();

        // TAHAP 1: Ambil semua ID Parameter yang ada di dalam Group ini
        $stmt = $pdo->prepare("SELECT id FROM cost_parameters WHERE group_id = ?");
        $stmt->execute([$id]);
        $paramIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if(!empty($paramIds)){
            // Buat string placeholder (?,?,?) sesuai jumlah parameter
            $placeholders = implode(',', array_fill(0, count($paramIds), '?'));

            // TAHAP 2: Hapus data Transaksi (project_costs) yang menggunakan parameter ini
            // Ini yang sebelumnya bikin ERROR 1451
            $stmt = $pdo->prepare("DELETE FROM project_costs WHERE parameter_id IN ($placeholders)");
            $stmt->execute($paramIds);

            // TAHAP 3: Hapus definisi Field (Level 3)
            $stmt = $pdo->prepare("DELETE FROM parameter_fields WHERE parameter_id IN ($placeholders)");
            $stmt->execute($paramIds);

            // TAHAP 4: Hapus Parameter itu sendiri (Level 2)
            $stmt = $pdo->prepare("DELETE FROM cost_parameters WHERE group_id = ?");
            $stmt->execute([$id]);
        }

        // TAHAP 5: Akhirnya, Hapus Group (Level 1)
        $stmt = $pdo->prepare("DELETE FROM cost_groups WHERE id = ?");
        $stmt->execute([$id]);

        $pdo->commit();
        echo "<script>window.location='groups.php';</script>";
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<div class='alert alert-danger'>Gagal menghapus group: " . $e->getMessage() . "</div>";
    }
}

$groups = $pdo->query("SELECT * FROM cost_groups ORDER BY id DESC")->fetchAll();
?>

<div class="row">
    <div class="col-md-12">
        <h3><i class="fas fa-layer-group"></i> Level 1: Manage Cost Groups</h3>
        <p class="text-muted">Buat Kategori Besar (Contoh: Transport, Manpower, Akomodasi).</p>
        
        <form method="POST" class="d-flex gap-2 mb-4 p-3 bg-light border rounded shadow-sm">
            <input type="text" name="group_name" class="form-control" placeholder="Nama Group Baru..." required style="max-width: 400px;">
            <button type="submit" name="add_group" class="btn btn-primary"><i class="fas fa-plus"></i> Add Group</button>
        </form>

        <div class="list-group shadow-sm">
            <?php foreach($groups as $g): ?>
                <div class="list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3">
                    <div>
                        <a href="group_detail.php?id=<?= $g['id'] ?>" class="fw-bold text-decoration-none fs-5 text-dark">
                            <i class="fas fa-folder me-2 text-warning"></i> <?= htmlspecialchars($g['group_name']) ?>
                        </a>
                        
                        <?php 
                            $stmtC = $pdo->prepare("SELECT count(*) FROM cost_parameters WHERE group_id = ?");
                            $stmtC->execute([$g['id']]);
                            $count = $stmtC->fetchColumn();
                        ?>
                        <small class="d-block text-muted mt-1 ms-4">
                            Berisi <?= $count ?> Parameter. Klik nama untuk kelola.
                        </small>
                    </div>
                    
                    <a href="groups.php?del=<?= $g['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('PERINGATAN KERAS:\n\nMenghapus Group ini akan MENGHAPUS SEMUA DATA BIAYA yang terkait di dalam Project.\n\nApakah Anda yakin ingin melanjutkan?')">
                        <i class="fas fa-trash"></i> Hapus
                    </a>
                </div>
            <?php endforeach; ?>
            
            <?php if(count($groups) == 0): ?>
                <div class="alert alert-info text-center mt-3">Belum ada Group Biaya. Silakan buat baru.</div>
            <?php endif; ?>
        </div>
    </div>
</div>