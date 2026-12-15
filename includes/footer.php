<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
?>
    </main>
    <footer class="footer mt-auto py-3 px-4 text-center">
        <span>&copy; <?php echo date('Y'); ?> <strong><?php echo function_exists('e') ? e($schoolName ?? 'EduManage') : 'EduManage'; ?></strong> Academic Management Suite. All Rights Reserved.</span>
    </footer>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js?v=2.1"></script>
</body>
</html>