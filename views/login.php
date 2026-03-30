<?php
// /views/login.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="border-brutal shadow-brutal bg-white p-5" style="max-width: 500px; width: 100%;">
        <div class="text-center mb-4">
            <h1 class="font-display h2">Welcome <span class="text-accent">Back</span></h1>
            <p class="font-body">Secure access to your health portal.</p>
        </div>

        <?php if(isset($_GET['registered'])): ?>
            <div class="alert border-brutal bg-success text-white rounded-0 mb-4" role="alert">
                Account created! Please login.
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert border-brutal bg-danger text-white rounded-0 mb-4" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="/login" method="POST">
            <div class="mb-4">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control form-control-brutal w-100" autocomplete="email" required autofocus>
            </div>
            <div class="mb-4">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password" class="form-control form-control-brutal w-100" autocomplete="current-password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">Show</button>
                </div>
            </div>
            <button type="submit" class="btn-brutal btn-brutal-primary w-100 text-center">Login</button>
        </form>

        <script>
            function togglePassword(id) {
                const input = document.getElementById(id);
                const btn = input.nextElementSibling;
                if (input.type === 'password') {
                    input.type = 'text';
                    btn.textContent = 'Hide';
                } else {
                    input.type = 'password';
                    btn.textContent = 'Show';
                }
            }
        </script>
        
        <div class="mt-4 text-center border-top-brutal pt-3">
            <p class="font-body mb-0"><a href="/forgot-pwd" class="text-accent fw-bold text-decoration-none">Forgot your password?</a></p>
            <p class="font-body mb-0 mt-2">Don't have an account? <a href="/register" class="text-accent fw-bold text-decoration-none">Register here</a></p>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
