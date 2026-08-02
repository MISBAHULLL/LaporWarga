<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

$currentYear = date('Y');
?>
        <footer class="app-footer">
            <small>
                &copy;
                <?= htmlspecialchars($currentYear, ENT_QUOTES, 'UTF-8') ?>
                <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>
            </small>
        </footer>
    </div>

    <button
        type="button"
        class="sidebar-overlay"
        id="sidebar-overlay"
        aria-label="Tutup menu navigasi"
        tabindex="-1"
    ></button>
</div>
</body>
</html>