<?php
// /views/forgot-password.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5 d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="border-brutal shadow-brutal bg-white p-5" style="max-width: 500px; width: 100%;">
        <div class="text-center mb-4">
            <h1 class="font-display h2">Reset <span class="text-accent">Password</span></h1>
            <p class="font-body">Enter your email to receive a reset link.</p>
        </div>

        <?php if(isset($success)): ?>
            <div class="alert border-brutal bg-success text-white rounded-0 mb-4" role="alert">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if(isset($error)): ?>
            <div class="alert border-brutal bg-danger text-white rounded-0 mb-4" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="/forgot-pwd" method="POST">
            <div class="mb-4">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" class="form-control form-control-brutal w-100" autocomplete="email" required autofocus>
            </div>
            <button type="submit" class="btn-brutal btn-brutal-primary w-100 text-center">Send Reset Link</button>
        </form>

        <div class="mt-4 text-center border-top-brutal pt-3">
            <p class="font-body mb-0">Remembered your password? <a href="/login" class="text-accent fw-bold text-decoration-none">Login here</a></p>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
