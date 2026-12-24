</main>

<footer class="footer">
    <div class="footer-inner">
        <span>Yusif Rashidli</span>
        <span>PHP 8, PDO, MySQL</span>
    </div>
</footer>

<script src="<?= e($baseUrl) ?>/assets/js/ui.js"></script>
<?php if (!empty($loadCharts)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
    <script src="<?= e($baseUrl) ?>/assets/js/charts.js"></script>
<?php endif; ?>
</body>
</html>
