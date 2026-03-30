<?php
// /views/register.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="border-brutal shadow-brutal bg-white p-5" style="max-width: 500px; width: 100%;">
        <div class="text-center mb-4">
            <h1 class="font-display h2">Join <span class="text-accent">SJM</span></h1>
            <p class="font-body">Create your patient account to start booking.</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert border-brutal bg-danger text-white rounded-0 mb-4" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="/register" method="POST">
            <div class="mb-4">
                <label for="full_name">Full Name</label>
                <input type="text" name="full_name" id="full_name" class="form-control form-control-brutal w-100" autocomplete="name" value="<?= $full_name ?? '' ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control form-control-brutal w-100" autocomplete="email" value="<?= $email ?? '' ?>" required>
            </div>
            <div class="mb-4">
                <label for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password" class="form-control form-control-brutal w-100" autocomplete="new-password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('password')">Show</button>
                </div>
                <small class="font-body text-muted mt-1 d-block">Min 8 chars, 1 uppercase, 1 number, 1 symbol.</small>
            </div>
            <button type="submit" class="btn-brutal btn-brutal-primary w-100 text-center">Create Account</button>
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
            <p class="font-body mb-0">Already have an account? <a href="/login" class="text-accent fw-bold text-decoration-none">Login here</a></p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
