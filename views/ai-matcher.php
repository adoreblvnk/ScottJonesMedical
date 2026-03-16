<?php
// /views/ai-matcher.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row align-items-center mb-5 border-bottom-brutal pb-5">
        <div class="col-lg-6">
            <h1 class="display-3 font-display mb-3">AI Symptom <br><span class="text-accent">Matcher</span></h1>
            <p class="font-body fs-4">Not sure which specialist to see? Describe your symptoms, and our intelligent triage system will guide you to the right expert in seconds.</p>
        </div>
        <div class="col-lg-6">
            <div class="border-brutal shadow-brutal p-0 overflow-hidden" style="height: 300px;">
                <img src="/images/AI_symptom_matcher.jpg" alt="AI diagnostic visualization" style="width:100%; height:100%; object-fit:cover;">
            </div>
        </div>
    </div>

    <!-- Preact Mount Point -->
    <div id="ai-matcher-app"></div>
</div>

<script type="module">
    import { h, render } from 'https://unpkg.com/preact?module';
    import htm from 'https://unpkg.com/htm?module';
    import SymptomMatcher from '/js/SymptomMatcher.js';

    const html = htm.bind(h);
    render(html`<${SymptomMatcher} />`, document.getElementById('ai-matcher-app'));
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
