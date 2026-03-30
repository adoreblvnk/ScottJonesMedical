<?php require_once __DIR__ . '/../includes/header.php'; ?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <h1 class="display-5 mb-4" style="font-family: 'Cabinet Grotesk', sans-serif;">
                <?= isset($blog) ? 'Edit Post' : 'Write New Post' ?>
            </h1>
            
            <form action="<?= isset($blog) ? '/doctor/blogs/edit/' . $blog['id'] : '/doctor/blogs/add' ?>" method="POST" class="p-4 border" style="border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212; background: #F4F4F0;">
                <div class="mb-4">
                    <label for="title" class="form-label fw-bold">Post Title</label>
                    <input type="text" class="form-control" id="title" name="title" required 
                           value="<?= isset($blog) ? htmlspecialchars($blog['title']) : '' ?>"
                           style="border: 2px solid #121212; border-radius: 0; padding: 0.75rem;">
                </div>
                
                <div class="mb-4">
                    <label for="content" class="form-label fw-bold">Content (HTML allowed)</label>
                    <textarea class="form-control" id="content" name="content" rows="10" required 
                              style="border: 2px solid #121212; border-radius: 0; padding: 0.75rem; font-family: monospace;"><?= isset($blog) ? htmlspecialchars($blog['content']) : '' ?></textarea>
                    <div class="form-text mt-2">You can use basic HTML tags like &lt;p&gt;, &lt;strong&gt;, &lt;em&gt; to format your post.</div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="/doctor/blogs" class="btn-brutal text-decoration-none">Cancel</a>
                    <button type="submit" class="btn-brutal btn-brutal-primary">
                        <?= isset($blog) ? 'Update Post' : 'Publish Post' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
