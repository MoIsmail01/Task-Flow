<?php
/**
 * includes/footer.php
 * Loads JavaScript and closes the HTML document.
 * Optional: set $extraJs (array of file names) before including.
 */
$extraJs = $extraJs ?? [];
?>
<?php if (!empty($useLayout)): ?>
        </main>
        <footer class="app-footer">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.</footer>
    </div>
</div>
<?php endif; ?>
    <script src="<?= e(url('assets/js/main.js?v=3')) ?>"></script>
<?php foreach ($extraJs as $jsFile): ?>
    <script src="<?= e(url('assets/js/' . $jsFile)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
