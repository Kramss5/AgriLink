<?php $layout = $layout ?? 'top'; ?>
<?php if ($layout === 'sidebar'): ?>
        </main>
    </div>
</div>
<?php elseif ($layout === 'auth'): ?>
    </div>
</main>
<?php else: ?>
</main>
<footer class="site-footer py-4">
    <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2">
        <span>AgriLink connects local harvests with local buyers.</span>
        <span class="small">Cash on Delivery label only · Educational prototype</span>
    </div>
</footer>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
