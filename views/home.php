<?php
// /views/home.php
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero-section text-center d-flex align-items-center justify-content-center">
    <div class="hero-overlay"></div>
    <div class="container position-relative z-1">
        <h1 class="display-1 font-display mb-4">The Future of <br><span class="text-accent">Clinical Precision</span></h1>
        <div class="mb-5">
            <p class="font-body fs-4 mx-auto bg-white border-brutal p-3 d-inline-block shadow-brutal" style="max-width: 1000px; width: 90%;">Experience high-end medical care powered by intelligent diagnostics. Your health, curated.</p>
        </div>
        <div class="d-flex justify-content-center gap-3">
            <a href="/directory" class="btn-brutal btn-brutal-primary fs-5">Find a Specialist</a>
            <a href="/ai-matcher" class="btn-brutal fs-5">Use AI Matcher</a>
        </div>
    </div>
</section>

<section class="py-5 border-bottom-brutal">
    <div class="container py-5">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <h2 class="font-display mb-4">A Network of <br>Excellence</h2>
                <p class="font-body fs-4">Scott Jones Medical brings together the finest minds in healthcare. With state-of-the-art facilities across the district, we offer unparalleled medical services tailored to your unique needs.</p>
                <a href="/directory" class="btn-brutal mt-3">View Our Clinics</a>
            </div>
            <div class="col-lg-6">
                <div class="border-brutal shadow-brutal p-0 overflow-hidden" style="height: 400px;">
                    <img src="/images/large_clinic.jpg" alt="Central Clinic Interior" style="width:100%; height:100%; object-fit:cover;">
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
