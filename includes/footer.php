    </main>
    <footer class="border-top-brutal py-5 mt-5">
        <div class="container text-center">
            <h2 class="font-display text-uppercase h3 mb-4">Scott Jones Medical</h2>
            <p class="font-body fs-5">&copy; <?= date('Y') ?> Scott Jones Medical Group. All rights reserved.</p>
        </div>
    </footer>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module">
        import { togglePassword } from '/js/utils.js';
        window.togglePassword = togglePassword;
    </script>
</body>
</html>
