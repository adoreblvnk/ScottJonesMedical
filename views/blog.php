<?php
require_once __DIR__ . '/../includes/header.php';
?>

<main class="container py-5" aria-labelledby="blog-heading">
    <h1 id="blog-heading" class="mb-4 display-4" style="font-family: 'Cabinet Grotesk', sans-serif;">Health & Wellness Insights</h1>
    <div class="row">
        <div class="col-md-8 mx-auto">
            <?php if (empty($blogs)): ?>
                <p>No insights published yet.</p>
            <?php else: ?>
                <?php foreach ($blogs as $index => $blog): ?>
                <article class="mb-5 p-4 border" aria-labelledby="post<?= $blog['id'] ?>-heading" style="border: 2px solid #121212 !important; box-shadow: 4px 4px 0 #121212; background: #F4F4F0;">
                    <header>
                        <h2 id="post<?= $blog['id'] ?>-heading" class="h3" style="font-family: 'Cabinet Grotesk', sans-serif;"><?= htmlspecialchars($blog['title']) ?></h2>
                        <p class="text-muted"><time datetime="<?= htmlspecialchars(date('Y-m-d', strtotime($blog['created_at']))) ?>"><?= htmlspecialchars(date('F j, Y', strtotime($blog['created_at']))) ?></time> &mdash; By Dr. <?= htmlspecialchars($blog['doctor_name']) ?></p>
                    </header>
                    <div class="content mt-3" style="font-family: 'Instrument Serif', serif; font-size: 1.25rem; line-height: 1.6;">
                        <?= $blog['content'] // Content might have HTML tags like <p> from the editor ?>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<style>
    @media (prefers-reduced-motion: reduce) {
        * {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }
    article a { text-decoration: underline; color: #E63946; font-weight: bold; }
    article a:focus-visible { outline: 3px solid #121212; outline-offset: 2px; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
