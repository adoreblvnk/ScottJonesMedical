

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-4">
                <h1 class="font-display page-title-responsive mb-0">My <span class="text-accent">Profile</span></h1>
                <a href="/patient/dashboard" class="btn-brutal text-decoration-none w-100 w-sm-auto text-center">Back to Dashboard</a>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success border-brutal" role="alert">
                    <?= htmlspecialchars($_SESSION['success_message']) ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger border-brutal text-white" style="background-color: #E63946;" role="alert">
                    <?= htmlspecialchars($_SESSION['error_message']) ?>
                    <?php unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <!-- Profile Update Form -->
            <div class="card border-brutal mb-5" style="border: 2px solid #121212; box-shadow: 4px 4px 0 #121212; border-radius: 0;">
                <div class="card-body p-4 p-md-5">
                    <h2 class="h4 mb-4 font-body fw-bold">Update Information</h2>
                    <form action="/patient/profile/update" method="POST">
                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-bold">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" autocomplete="name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required style="border: 2px solid #121212; border-radius: 0;">
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" autocomplete="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required style="border: 2px solid #121212; border-radius: 0;">
                        </div>

                        <hr class="my-4" style="border-top: 2px solid #121212;">
                        <h3 class="h5 mb-3 font-body fw-bold">Medical Profile</h3>

                        <div class="mb-3">
                            <label for="blood_type" class="form-label fw-bold">Blood Type</label>
                            <select class="form-select" id="blood_type" name="blood_type" style="border: 2px solid #121212; border-radius: 0;">
                                <?php 
                                    $bt = $medicalRecord['blood_type'] ?? '';
                                    $types = ['Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                    foreach ($types as $type) {
                                        $selected = ($bt === $type) ? 'selected' : '';
                                        echo "<option value=\"$type\" $selected>$type</option>";
                                    }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="allergies" class="form-label fw-bold">Allergies</label>
                            <textarea class="form-control" id="allergies" name="allergies" rows="2" style="border: 2px solid #121212; border-radius: 0;"><?= htmlspecialchars($medicalRecord['allergies'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label for="past_medical_history" class="form-label fw-bold">Past Medical History</label>
                            <textarea class="form-control" id="past_medical_history" name="past_medical_history" rows="3" style="border: 2px solid #121212; border-radius: 0;"><?= htmlspecialchars($medicalRecord['past_medical_history'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="mb-4">
                            <a href="/patient/profile/export-pdf" target="_blank" class="btn-brutal text-decoration-none d-inline-block text-center w-100" style="background-color: var(--color-alabaster); color: var(--color-obsidian); border-color: var(--color-obsidian);">
                                <i class="bi bi-file-earmark-pdf me-2"></i> Export Medical Dossier (PDF)
                            </a>
                        </div>

                        <hr class="my-4" style="border-top: 2px solid #121212;">
                        <h3 class="h5 mb-3 font-body fw-bold">Change Password</h3>
                        <p class="text-muted small">Leave blank to keep your current password.</p>

                        <div class="mb-4">
                            <label for="new_password" class="form-label fw-bold">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" autocomplete="new-password" style="border: 2px solid #121212; border-radius: 0;">
                        </div>

                        <button type="submit" class="btn-brutal btn-brutal-primary w-100">Save Changes</button>
                    </form>
                </div>
            </div>

            <!-- Danger Zone -->
            <div class="card border-brutal border-danger" style="border: 2px solid #E63946 !important; box-shadow: 4px 4px 0 rgba(230, 57, 70, 0.2); border-radius: 0;">
                <div class="card-body p-4 p-md-5">
                    <h2 class="h4 mb-3 text-danger font-body fw-bold">Danger Zone</h2>
                    <p>Permanently delete your account. For compliance with medical retention laws, your past records will be anonymized, but all future appointments will be cancelled and your login access revoked.</p>
                    
                    <form action="/patient/profile/delete" method="POST" id="delete-profile-form">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="confirm_delete" name="confirm_delete" required style="border: 2px solid #121212; border-radius: 0;">
                            <label class="form-check-label fw-bold text-danger" for="confirm_delete">
                                I confirm that I want to delete my account.
                            </label>
                        </div>
                        <button type="submit" class="btn-brutal btn-brutal-danger">Delete Account</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script type="module">
    import { modals } from '@components/Modals.js';

    const deleteForm = document.getElementById('delete-profile-form');
    if (deleteForm) {
        deleteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            modals.confirm('Are you absolutely sure you want to delete your account? This action cannot be undone.', () => {
                deleteForm.submit();
            });
        });
    }
</script>


