<?php
// /views/reset-password.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="border-brutal shadow-brutal bg-white p-5" style="max-width: 500px; width: 100%;">
        <div class="text-center mb-4">
            <h1 class="font-display h2">Create <span class="text-accent">New Password</span></h1>
            <p class="font-body">Enter your new password below.</p>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert border-brutal bg-success text-white rounded-0 mb-4" role="alert">
                <?= htmlspecialchars($success) ?>
            </div>
            <div class="text-center mt-4">
                <a href="/login" class="btn-brutal btn-brutal-primary d-inline-block text-decoration-none">Go to Login</a>
            </div>
        <?php else: ?>

            <?php if(isset($error)): ?>
                <div class="alert border-brutal bg-danger text-white rounded-0 mb-4" role="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if(isset($invalid_token) && $invalid_token): ?>
                <div class="text-center mt-4">
                    <a href="/forgot-pwd" class="btn-brutal btn-brutal-secondary d-inline-block text-decoration-none">Request New Link</a>
                </div>
            <?php else: ?>
                <form action="/reset-pwd?token=<?= htmlspecialchars($_GET['token'] ?? '') ?>" method="POST">
                    <div class="mb-4">
                        <label for="password">New Password</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="password" class="form-control form-control-brutal w-100" autocomplete="new-password" required autofocus>
                            <button type="button" class="password-toggle" onclick="togglePassword('password')">Show</button>
                        </div>
                        <small class="form-text text-muted">Minimum 8 characters, must contain at least one uppercase letter, one lowercase letter, one number, and one special character.</small>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password">Confirm New Password</label>
                        <div class="password-wrapper">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-brutal w-100" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">Show</button>
                        </div>
                    </div>
                    <button type="submit" class="btn-brutal btn-brutal-primary w-100 text-center">Reset Password</button>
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
            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
