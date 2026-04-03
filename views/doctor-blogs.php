

<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4 mb-5">
        <h1 class="display-5 mb-0" style="font-family: 'Cabinet Grotesk', sans-serif;">Manage Blogs</h1>
        <div class="d-flex flex-column flex-sm-row gap-3">
            <a href="/doctor/dashboard" class="btn-brutal text-decoration-none text-center">Back to Dashboard</a>
            <a href="/doctor/blogs/add" class="btn-brutal btn-brutal-primary text-decoration-none text-center">Write New Post</a>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <?php if (empty($blogs)): ?>
                <div class="p-4 border text-center" style="border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212; background: #F4F4F0;">
                    <p class="mb-0 fw-bold">You haven't published any blogs yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive border" style="border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212;">
                    <table class="table table-bordered mb-0" style="border-color: #121212;">
                        <thead class="table-dark" style="background: #121212; color: #F4F4F0;">
                            <tr>
                                <th>Title</th>
                                <th>Published Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($blogs as $blog): ?>
                                <tr>
                                    <td class="fw-bold align-middle"><?= htmlspecialchars($blog['title']) ?></td>
                                    <td class="align-middle"><?= htmlspecialchars(date('M j, Y', strtotime($blog['created_at']))) ?></td>
                                    <td class="text-end align-middle">
                                        <a href="/doctor/blogs/edit/<?= $blog['id'] ?>" class="btn-brutal me-2 text-decoration-none p-1 border-0 shadow-none d-inline-block" style="border: 2px solid #121212 !important; font-size: 0.8rem;">Edit</a>
                                        <form action="/api/doctor/blogs/delete" method="POST" class="d-inline js-delete-blog-form">
                                            <input type="hidden" name="id" value="<?= $blog['id'] ?>">
                                            <button type="submit" class="btn-brutal btn-brutal-primary p-1 border-0 shadow-none d-inline-block" style="border: 2px solid #121212 !important; font-size: 0.8rem; color: #000000 !important;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script type="module">
    import { modals } from '@components/Modals.js';
    import { notifications } from '@components/Notifications.js';

    // Show success toast if redirecting from a deletion
    <?php if (isset($_SESSION['success_message'])): ?>
        notifications.success("<?= addslashes($_SESSION['success_message']) ?>");
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    const deleteForms = document.querySelectorAll('.js-delete-blog-form');
    deleteForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            modals.confirm('Are you sure you want to delete this post?', () => {
                form.submit();
            });
        });
    });
</script>


