<?php
// header.php
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}
// Ambil role dari session untuk pengecekan menu
$userRole = $_SESSION['role'] ?? 'karyawan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Mario Project Cost</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">Project Cost App</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="groups.php">Cost Groups</a></li>
      </ul>
      
      <ul class="navbar-nav ms-auto">
        <?php if($userRole === 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link text-warning fw-bold" href="manage_users.php">
                    <i class="fas fa-users-cog"></i> Manage Users
                </a>
            </li>
        <?php endif; ?>
        
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                Hi, <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?> (<?= $userRole ?>)
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container">