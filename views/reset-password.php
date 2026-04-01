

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
                        <div id="password-requirements" class="mt-2 font-body" style="font-size: 0.9rem;">
                            <div id="req-length" class="requirement text-muted">● Min 8 characters</div>
                            <div id="req-uppercase" class="requirement text-muted">● At least 1 uppercase letter</div>
                            <div id="req-number" class="requirement text-muted">● At least 1 number</div>
                            <div id="req-symbol" class="requirement text-muted">● At least 1 symbol</div>
                        </div>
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

                <style>
                    .requirement.met {
                        color: #198754 !important; /* Bootstrap success green */
                        font-weight: 700;
                    }
                </style>

                <script type="module">
                    const passwordInput = document.getElementById('password');
                    const form = document.querySelector('form');
                    
                    const requirements = {
                        length: { el: document.getElementById('req-length'), regex: /.{8,}/ },
                        uppercase: { el: document.getElementById('req-uppercase'), regex: /[A-Z]/ },
                        number: { el: document.getElementById('req-number'), regex: /[0-9]/ },
                        symbol: { el: document.getElementById('req-symbol'), regex: /[^A-Za-z0-9_]/ }
                    };

                    function validatePassword() {
                        const val = passwordInput.value;
                        let allMet = true;

                        for (const key in requirements) {
                            const met = requirements[key].regex.test(val);
                            if (met) {
                                requirements[key].el.classList.add('met');
                            } else {
                                requirements[key].el.classList.remove('met');
                                allMet = false;
                            }
                        }
                        return allMet;
                    }

                    passwordInput.addEventListener('input', validatePassword);

                    form.addEventListener('submit', (e) => {
                        if (!validatePassword()) {
                            e.preventDefault();
                            passwordInput.focus();
                        }
                    });
                </script>


            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>


