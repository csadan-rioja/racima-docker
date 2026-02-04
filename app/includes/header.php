<?php
require_once __DIR__ . '/../classes/Auth.php';
$auth = new Auth();
$currentUser = $auth->getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'RACIMA Tracker' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <?php if (isset($extraCss)): ?>
        <?= $extraCss ?>
    <?php endif; ?>
</head>
<body>
    <?php if ($auth->isLoggedIn()): ?>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="index.php" class="sidebar-brand">
                    <i class="bi bi-kanban"></i>
                    <span>RACIMA</span>
                </a>
            </div>

            <nav class="sidebar-nav">
                <ul class="nav-list">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">
                            <i class="bi bi-speedometer2"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="comparar.php" class="nav-link <?= $currentPage === 'comparar' ? 'active' : '' ?>">
                            <i class="bi bi-bar-chart-line"></i>
                            <span>Comparador</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="informes.php" class="nav-link <?= $currentPage === 'informes' ? 'active' : '' ?>">
                            <i class="bi bi-file-earmark-text"></i>
                            <span>Informes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="chat.php" class="nav-link <?= $currentPage === 'chat' ? 'active' : '' ?>">
                            <i class="bi bi-chat-dots"></i>
                            <span>Consultas</span>
                        </a>
                    </li>
                    <?php if ($auth->isAdmin()): ?>
                    <li class="nav-item">
                        <a href="usuarios.php" class="nav-link <?= $currentPage === 'usuarios' ? 'active' : '' ?>">
                            <i class="bi bi-people"></i>
                            <span>Usuarios</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <?php if ($auth->isAdmin()): ?>
            <div class="sidebar-footer">
                <a href="subir.php" class="btn-upload <?= $currentPage === 'subir' ? 'active' : '' ?>">
                    <i class="bi bi-cloud-upload"></i>
                    <span>Subir Informe</span>
                </a>
            </div>
            <?php endif; ?>
        </aside>

        <!-- Main content area -->
        <div class="main-wrapper">
            <!-- Top header -->
            <header class="top-header">
                <button class="sidebar-toggle d-lg-none" type="button" id="sidebarToggle">
                    <i class="bi bi-list"></i>
                </button>

                <div class="header-title">
                    <h1><?= $pageTitle ?? 'RACIMA Tracker' ?></h1>
                </div>

                <div class="header-user">
                    <div class="dropdown">
                        <a class="user-dropdown" href="#" data-bs-toggle="dropdown">
                            <div class="user-avatar">
                                <i class="bi bi-person-circle"></i>
                            </div>
                            <div class="user-info d-none d-md-block">
                                <span class="user-name"><?= htmlspecialchars($currentUser['nombre']) ?></span>
                                <span class="user-role badge bg-<?= $currentUser['rol'] === 'admin' ? 'danger' : 'secondary' ?>">
                                    <?= ucfirst($currentUser['rol']) ?>
                                </span>
                            </div>
                            <i class="bi bi-chevron-down d-none d-md-block"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-gear me-2"></i>Mi perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesion</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="main-content">
    <?php else: ?>
    <main>
    <?php endif; ?>
