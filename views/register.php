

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
                <div id="password-requirements" class="mt-2 font-body" style="font-size: 0.9rem;">
                    <div id="req-length" class="requirement text-muted">● Min 8 characters</div>
                    <div id="req-uppercase" class="requirement text-muted">● At least 1 uppercase letter</div>
                    <div id="req-number" class="requirement text-muted">● At least 1 number</div>
                    <div id="req-symbol" class="requirement text-muted">● At least 1 symbol</div>
                </div>
            </div>
            <button type="submit" id="register-btn" class="btn-brutal btn-brutal-primary w-100 text-center">Create Account</button>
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
                    // Optional: highlight the password field or show an alert
                    passwordInput.focus();
                }
            });
        </script>


        
        <div class="mt-4 text-center border-top-brutal pt-3">
            <p class="font-body mb-0">Already have an account? <a href="/login" class="text-accent fw-bold text-decoration-none">Login here</a></p>
        </div>
    </div>
</div>


