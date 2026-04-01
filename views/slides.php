<div id="slides-app"></div>

<style>
    /* Fullscreen reset */
    html, body {
        margin: 0;
        padding: 0;
        width: 100vw;
        height: 100vh;
        overflow: hidden;
        background-color: #F4F4F0 !important; /* var(--color-alabaster) */
    }
    :root {
        --color-alabaster: #F4F4F0;
        --color-obsidian: #121212;
        --color-accent: #E63946;
        --slide-padding: 4rem;
    }
    main {
        padding: 0 !important;
    }
    header, footer {
        display: none !important; 
    }

    .bg-accent { background-color: #E63946 !important; }
    .text-accent { color: #E63946 !important; }
    .bg-obsidian { background-color: var(--color-obsidian) !important; }

    .slides-wrapper {
        position: relative;
        width: 100vw;
        height: 100vh;
        overflow: hidden;
    }

    .slide-container {
        position: absolute;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 4rem 10vw;
        background: var(--color-alabaster);
        transition: opacity 0.6s cubic-bezier(0.4, 0, 0.2, 1), transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        opacity: 0;
        transform: translateX(100px);
        pointer-events: none;
        z-index: 1;
    }

    .slide-container.active {
        opacity: 1;
        transform: translateX(0);
        pointer-events: all;
        z-index: 10;
    }

    .slide-container.past {
        transform: translateX(-100px);
    }

    .slide-number {
        position: absolute;
        bottom: 3rem;
        right: 4rem;
        font-family: var(--font-display);
        font-size: 3rem;
        opacity: 0.5;
        font-weight: 900;
    }

    .progress-bar {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 6px;
        background: #E63946;
        transition: width 0.3s ease;
        z-index: 20;
    }

    .slide-title {
        font-family: var(--font-display);
        font-size: clamp(3.5rem, 6vw, 6rem);
        text-transform: uppercase;
        line-height: 0.9;
        margin-bottom: 2.5rem;
        border-left: 16px solid #E63946;
        padding-left: 2rem;
        color: var(--color-obsidian);
    }

    .slide-content {
        font-family: var(--font-body);
        font-size: 1.8rem;
        max-width: 1200px;
        color: var(--color-obsidian);
    }

    .speaker-badge {
        display: inline-block;
        background: var(--color-obsidian);
        color: var(--color-alabaster);
        padding: 0.75rem 1.5rem;
        text-transform: uppercase;
        font-weight: 800;
        margin-bottom: 2rem;
        font-size: 1.2rem;
        letter-spacing: 2px;
        align-self: flex-start;
    }

    /* Diagram Styles */
    .diagram-box {
        border: 3px solid var(--color-obsidian);
        padding: 2.5rem;
        background: white;
        box-shadow: 12px 12px 0px var(--color-obsidian);
        margin-top: 2rem;
    }
    
    .grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 3rem;
    }

    .grid-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 2rem;
    }

    .flow-step {
        border: 3px solid var(--color-obsidian);
        padding: 1.5rem;
        text-align: center;
        background: white;
        position: relative;
        font-weight: bold;
        font-family: var(--font-display);
        font-size: 1.5rem;
    }

    .flow-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: #E63946;
        font-weight: bold;
    }

    .flow-arrow-down::after {
        content: '↓';
        display: block;
        text-align: center;
        font-size: 3rem;
        margin: 0.5rem 0;
        color: #E63946;
    }

    .highlight-card {
        background: #E63946;
        color: white;
        padding: 1.5rem 2rem;
        font-weight: 900;
        transform: rotate(-2deg);
        display: inline-block;
        margin: 1rem 0;
        font-family: var(--font-display);
        box-shadow: 8px 8px 0px var(--color-obsidian);
    }

    /* Bar Chart Styles */
    .bar-chart {
        display: flex;
        align-items: flex-end;
        justify-content: space-around;
        height: 250px;
        margin-top: 2rem;
        border-bottom: 4px solid var(--color-obsidian);
        border-left: 4px solid var(--color-obsidian);
        padding: 0 2rem;
    }
    .bar-group {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 120px;
        position: relative;
        height: 100%;
    }
    .bar {
        background: #E63946;
        width: 100%;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        padding-top: 1rem;
        color: white;
        font-weight: bold;
        font-size: 1.5rem;
        border: 3px solid var(--color-obsidian);
        border-bottom: none;
        position: absolute;
        bottom: 0;
    }
    .bar-label {
        margin-top: 1rem;
        font-weight: 900;
        font-family: var(--font-display);
        text-align: center;
        font-size: 1.2rem;
    }
    
    /* Code block styling */
    pre {
        background: var(--color-obsidian);
        color: var(--color-alabaster);
        padding: 1.5rem;
        font-size: 1.2rem;
        border-radius: 0;
        box-shadow: 8px 8px 0px #E63946;
    }
</style>

<script type="module">
    import { h, render, Component } from 'preact';
    import { useState, useEffect, useCallback } from 'preact/hooks';
    import htm from 'htm';

    const html = htm.bind(h);

    const SLIDES = [
        {
            title: "Scott Jones Medical",
            speaker: "Thanseer",
            content: html`
                <div class="highlight-card fs-1">PORTAL OF PRECISION</div>
                <p class="mt-5 fs-2 fw-bold text-uppercase">Team Presentation</p>
                <p class="fs-3">Joseph, Jay Ki, Thanseer, Boon Hean, Isa</p>
                <div class="diagram-box mt-5 border-brutal bg-white">
                    <p class="fw-bold fs-3 mb-0">Mission: Build a multi-clinic specialist portal with a zero-build frontend, AI-assisted triage, and enterprise-grade CI/CD.</p>
                </div>
                <p class="mt-4 fs-4 opacity-50">Use Arrow Keys (← →) or Spacebar to navigate.</p>
            `
        },
        {
            title: "1. Public Portal & Discovery",
            speaker: "Thanseer",
            content: html`
                <div class="grid-2">
                    <div>
                        <h2 class="fw-bold font-display fs-2 mb-4">Guest Experience</h2>
                        <ul class="fs-3 lh-lg">
                            <li>Multi-Clinic Discovery <code class="text-dark bg-light px-2 fs-5">Google Maps API</code></li>
                            <li>Real-time Specialist Filtering</li>
                            <li>Informational Pages (About)</li>
                            <li>Responsive Brutalist UI <code class="text-dark bg-light px-2 fs-5">Bootstrap 5</code></li>
                        </ul>
                    </div>
                    <div class="diagram-box bg-white">
                        <div class="highlight-card w-100 text-center mb-4" style="transform: none;">Neo-Swiss Brutalism</div>
                        <ul class="fs-4">
                            <li>High Contrast (WCAG Aware)</li>
                            <li>0px Border Radius</li>
                            <li>System Font Typography</li>
                            <li>"Reduce Motion" Support</li>
                        </ul>
                    </div>
                </div>
            `
        },
        {
            title: "2. Auth & Access Control",
            speaker: "Isa",
            content: html`
                <div class="grid-2">
                    <div>
                        <h2 class="fw-bold font-display fs-2 mb-4">Identity Management</h2>
                        <ul class="fs-3 lh-lg">
                            <li>Strict Password Complexity</li>
                            <li>Role-based Auth (Patient vs Doctor)</li>
                            <li>Secure Password Resets <code class="text-dark bg-light px-2 fs-5">PHPMailer</code></li>
                        </ul>
                    </div>
                    <div class="diagram-box bg-white text-center">
                        <h2 class="fw-bold font-display text-accent fs-3 mb-4">Session Architecture</h2>
                        <p class="fs-4">Sessions are backed by MySQL via the <code class="text-dark bg-light px-2">stefangabos/zebra_session</code> library, not local server files. This allows application nodes to remain completely stateless.</p>
                    </div>
                </div>
            `
        },
        {
            title: "3. Enterprise Security",
            speaker: "Isa",
            content: html`
                <div class="diagram-box bg-obsidian text-white p-5">
                    <h2 class="fw-bold font-display text-accent fs-1 mb-5">Security Primitives</h2>
                    <div class="grid-2">
                        <div class="border-end border-secondary pe-4">
                            <strong class="text-white fs-3">SQL Injection (SQLi)</strong><br/>
                            <p class="fs-4 mt-3" style="color: rgba(255,255,255,0.85);">All database queries route through the Database singleton using <strong>PDO Prepared Statements</strong> and parameterized bindings.</p>
                        </div>
                        <div class="ps-2">
                            <strong class="text-white fs-3">Cross-Site Scripting (XSS)</strong><br/>
                            <p class="fs-4 mt-3" style="color: rgba(255,255,255,0.85);">Rich-text input is scrubbed by our custom <code class="text-accent bg-transparent">SanitizerService</code> using native DOMDocument whitelisting (strips scripts, allows bold/italics).</p>
                        </div>
                    </div>
                </div>
            `
        },
        {
            title: "4. Patient Experience & Booking",
            speaker: "Boon Hean",
            content: html`
                <div class="grid-2">
                    <div>
                        <h2 class="fw-bold font-display fs-3 mb-4">The Booking Engine</h2>
                        <div class="diagram-box bg-white border-brutal border-3 border-danger mt-0 p-3">
                            <h4 class="fw-bold font-display text-danger fs-4 text-center mb-3">Concurrency Safe</h4>
                            <div class="d-flex justify-content-center align-items-center gap-2">
                                <div class="bg-dark text-white p-2 fw-bold">Patient A</div>
                                <div class="fs-4 font-display fw-bold">→</div>
                                <div class="bg-accent text-white p-2 fw-bold fs-6 text-center">SELECT ... FOR UPDATE</div>
                                <div class="fs-4 font-display fw-bold">←</div>
                                <div class="bg-dark text-white p-2 fw-bold">Patient B</div>
                            </div>
                            <p class="text-center mt-3 fs-6 fw-bold mb-0">Transaction locks the row to prevent double-booking.</p>
                        </div>
                        <p class="text-center mt-3 fs-5">UI Calendar via <code class="text-dark bg-light px-2">FullCalendar</code> library</p>
                    </div>
                    <div>
                        <h2 class="fw-bold font-display fs-3 mb-4">Medical Profiles</h2>
                        <ul class="fs-4 lh-lg">
                            <li>Manage Allergies & History</li>
                            <li>24-Hour Reschedule Policy</li>
                            <li>GDPR Account Anonymization</li>
                        </ul>
                        <div class="highlight-card mt-2 py-2 px-3" style="transform: rotate(2deg);">PDF Engine: <code class="text-white bg-transparent">dompdf/dompdf</code></div>
                        <p class="mt-2 fs-5">Generates downloadable, branded medical records.</p>
                    </div>
                </div>
            `
        },
        {
            title: "5. Doctor Operations",
            speaker: "Jay Ki",
            content: html`
                <div class="diagram-box bg-white p-4">
                    <h3 class="font-display fs-2 mb-4 text-center">Medical Operations Center</h3>
                    <div class="grid-2">
                        <div class="text-center border-end border-2 border-dark pe-3">
                            <h4 class="fw-bold mb-4">Schedule Management</h4>
                            <div class="flow-step mb-3 fs-5 p-2">UI: <code class="text-danger bg-transparent">FullCalendar</code></div>
                            <div class="flow-arrow-down" style="font-size: 2rem;"></div>
                            <div class="flow-step mb-3 border-danger text-danger fs-5 p-2">Leave Conflict Detection</div>
                        </div>
                        <div class="text-center ps-3">
                            <h4 class="fw-bold mb-4">Clinic Intelligence</h4>
                            <div class="flow-step mb-3 fs-5 p-2">Rich Text Blog Authoring</div>
                            <div class="flow-arrow-down" style="font-size: 2rem;"></div>
                            <div class="flow-step mb-3 border-success text-success fs-5 p-2">Analytics: <code class="text-dark bg-transparent">Chart.js</code></div>
                        </div>
                    </div>
                </div>
            `
        },
        {
            title: "6. Frontend Architecture",
            speaker: "Joseph",
            content: html`
                <div class="grid-2">
                    <div>
                        <h2 class="fw-bold font-display fs-2 mb-4">Buildless Preact</h2>
                        <p class="fs-3">We eliminated Node.js from the production stack.</p>
                        <ul class="fs-4 lh-lg mt-4">
                            <li>ES Modules via <code class="text-dark bg-light px-2">Import Maps</code></li>
                            <li>Libraries: <code class="text-dark bg-light px-2">Preact</code> & <code class="text-dark bg-light px-2">HTM</code></li>
                            <li>Loads instantly from CDN</li>
                        </ul>
                    </div>
                    <div>
                        <div class="bar-chart" style="margin-bottom: 3rem;">
                            <div class="bar-group">
                                <div class="bar" style="height: 100%; background: var(--color-obsidian);">45s</div>
                                <div class="bar-label text-nowrap" style="position: absolute; bottom: -3.5rem;">Webpack/Vite<br/>Build Step</div>
                            </div>
                            <div class="bar-group">
                                <div class="bar" style="height: 20%; padding-top: 0.5rem;">0s</div>
                                <div class="bar-label text-accent text-nowrap" style="position: absolute; bottom: -3.5rem;">Import Maps<br/>(Our App)</div>
                            </div>
                        </div>
                    </div>
                </div>
            `
        },
        {
            title: "7. AI Symptom Matcher",
            speaker: "Joseph",
            content: html`
                <div class="diagram-box bg-white">
                    <h2 class="fw-bold font-display fs-2 mb-5 text-center">Gemini 3 Flash Integration</h2>
                    <div class="d-flex align-items-center justify-content-between px-4 gap-3">
                        <div class="flow-step flex-fill bg-light">
                            Patient:<br/>"Sharp chest pain"
                        </div>
                        <div class="flow-arrow">→</div>
                        <div class="flow-step flex-fill bg-obsidian text-white">
                            <span class="text-accent fw-black fs-2">Gemini API</span><br/>
                            <small class="fw-normal" style="color: rgba(255,255,255,0.7);">Library: google-gemini-php/client</small>
                        </div>
                        <div class="flow-arrow">→</div>
                        <div class="flow-step flex-fill" style="border-color: var(--color-accent); border-width: 4px;">
                            {"specialty": "Cardiology"}
                        </div>
                    </div>
                    <div class="mt-5 text-center">
                        <span class="highlight-card fs-4">Graceful Fallback:</span>
                        <span class="fs-4 ms-3 fw-bold">If API fails/timeouts, system reverts to deterministic Regex algorithm.</span>
                    </div>
                </div>
            `
        },
        {
            title: "8. DevOps & Infrastructure",
            speaker: "Joseph",
            content: html`
                <div class="grid-2">
                    <div class="diagram-box bg-white p-4">
                        <h2 class="fw-bold font-display fs-4 text-center mb-4">Container Stack (Docker)</h2>
                        <div class="grid-3 text-center">
                            <div>
                                <div class="flow-step bg-obsidian text-white mb-2 fs-6 p-2">Web</div>
                                <span class="small fw-bold">PHP 8.2</span>
                            </div>
                            <div>
                                <div class="flow-step bg-accent text-white mb-2 fs-6 p-2">DB</div>
                                <span class="small fw-bold">MySQL 8.0</span>
                            </div>
                            <div>
                                <div class="flow-step bg-secondary text-white mb-2 fs-6 p-2">SMTP</div>
                                <span class="small fw-bold">Mailpit</span>
                            </div>
                        </div>
                    </div>
                    <div class="diagram-box bg-white p-4">
                        <h2 class="fw-bold font-display fs-4 text-center mb-4">CI/CD Pipeline (GH Actions)</h2>
                        <div class="d-flex align-items-center justify-content-between gap-2 text-center">
                            <div class="flow-step flex-fill fs-6 p-2">1. Git Push</div>
                            <div class="flow-step flex-fill bg-obsidian text-white fs-6 p-2">2. Build</div>
                            <div class="flow-step flex-fill bg-accent text-white fs-6 p-2">3. SSH to VM</div>
                        </div>
                    </div>
                </div>
            `
        },
        {
            title: "9. Architecture & Tradeoffs",
            speaker: "Joseph",
            content: html`
                <div class="grid-2">
                    <div class="diagram-box bg-white">
                        <h2 class="fw-bold font-display text-accent mb-3">Modularity & Velocity</h2>
                        <p class="fs-4">By enforcing strict 'one-feature-one-file' domain isolation (e.g., Bookings vs. Blogs), 5 engineers could code in parallel. This decentralized approach practically eliminated <strong>Git merge conflicts</strong>.</p>
                    </div>
                    <div class="diagram-box bg-white">
                        <h2 class="fw-bold font-display text-accent mb-3">Stateless App Nodes</h2>
                        <p class="fs-4">We traded fast local file I/O for database-backed sessions via <code class="text-dark bg-transparent fw-bold px-0">Zebra_Session</code>. Storing state in the <code class="text-dark bg-transparent fw-bold px-0">session_data</code> table adds a minor DB read but guarantees scalability.</p>
                    </div>
                </div>
                <div class="diagram-box bg-obsidian text-white text-center mt-4" style="box-shadow: 12px 12px 0px #E63946;">
                    <h2 class="text-accent mb-2">Final Verdict</h2>
                    <p class="fs-3 mb-0">A high-performance, secure, and fully automated clinical portal.</p>
                </div>
            `
        }
    ];

    function SlidesApp() {
        const [current, setCurrent] = useState(0);

        const handleKeyDown = useCallback((e) => {
            if (e.key === 'ArrowRight' || e.key === ' ' || e.key === 'Enter') {
                setCurrent(c => Math.min(c + 1, SLIDES.length - 1));
            } else if (e.key === 'ArrowLeft' || e.key === 'Backspace') {
                setCurrent(c => Math.max(c - 1, 0));
            }
        }, []);

        useEffect(() => {
            window.addEventListener('keydown', handleKeyDown);
            return () => window.removeEventListener('keydown', handleKeyDown);
        }, [handleKeyDown]);

        const progressPercent = ((current + 1) / SLIDES.length) * 100;

        return html`
            <div class="slides-wrapper">
                <div class="progress-bar" style="width: ${progressPercent}%"></div>
                
                ${SLIDES.map((slide, idx) => {
                    let className = 'slide-container';
                    if (idx === current) className += ' active';
                    else if (idx < current) className += ' past';

                    return html`
                        <section class="${className}" id="slide-${idx}" key=${idx}>
                            <div class="speaker-badge">${slide.speaker}</div>
                            <h1 class="slide-title">${slide.title}</h1>
                            <div class="slide-content">
                                ${slide.content}
                            </div>
                            <div class="slide-number" aria-hidden="true">${String(idx + 1).padStart(2, '0')}</div>
                        </section>
                    `;
                })}
            </div>
        `;
    }

    render(html`<${SlidesApp} />`, document.getElementById('slides-app'));
</script>
