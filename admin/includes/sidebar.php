<?php
// admin/includes/sidebar.php
// Determines active link from current filename
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">

    <!-- Brand -->
    <a href="dashboard.php" class="sidebar-brand">
        <i class="bi bi-stars"></i>
        <?= h(ADMIN_BRAND) ?>
    </a>

    <!-- Navigation -->
    <ul class="sidebar-nav">

        <li>
            <a href="dashboard.php"
               class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>
        </li>

        <li>
            <a href="guests.php"
               class="<?= $currentPage === 'guests.php' ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                Convidados
            </a>
        </li>

        <li>
            <a href="gifts.php"
               class="<?= $currentPage === 'gifts.php' ? 'active' : '' ?>">
                <i class="bi bi-gift"></i>
                Presentes
            </a>
        </li>

    </ul>

    <!-- Footer / Logout -->
    <div class="sidebar-footer">
        <a href="../index.php" target="_blank" title="Ver site público">
            <i class="bi bi-box-arrow-up-right"></i>
            Ver Site
        </a>
        <a href="../logout.php" class="mt-2" style="display:flex;align-items:center;gap:.6rem;color:var(--muted);font-size:.85rem;text-decoration:none;transition:color .2s;"
           onmouseover="this.style.color='var(--declined)'" onmouseout="this.style.color='var(--muted)'">
            <i class="bi bi-box-arrow-right"></i>
            Sair
        </a>
    </div>

</aside>
