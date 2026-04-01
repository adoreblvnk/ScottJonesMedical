<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scott Jones Medical</title>
    <meta property="og:title" content="Scott Jones Medical">
    <meta property="og:description" content="The Future of Clinical Precision">
    <meta property="og:image" content="http://35.212.195.195/images/large_clinic.jpg">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <!-- Bootstrap 5 for Grid only -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://api.fontshare.com/v2/css?f[]=cabinet-grotesk@800,900,500,700,400&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/css/style.css">

    <?php
        // csrf_field() and csrf_token() simply read from $_SESSION.
        // The token is always generated in index.php after Zebra_Session starts,
        // so $_SESSION['csrf_token'] is guaranteed to exist here.
        if (!function_exists('csrf_field')) {
            function csrf_field(): string {
                $token = htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8');



                return '<input type="hidden" name="csrf_token" value="' . $token . '">';
            }
        }
        if (!function_exists('csrf_token')) {
            function csrf_token(): string {
                return $_SESSION['csrf_token'] ?? '';



            }
        }
    ?>
    <!-- CSRF token in meta tag — read by utils.js api() for all fetch() calls -->
    <meta name="csrf-token" content="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    
    <!-- Preact Import Map -->
    <script type="importmap">
    {
      "imports": {
        "preact": "https://cdn.jsdelivr.net/npm/preact@10.24.3/dist/preact.module.js",
        "preact/hooks": "https://cdn.jsdelivr.net/npm/preact@10.24.3/hooks/dist/hooks.module.js",
        "htm": "https://cdn.jsdelivr.net/npm/htm@3.1.1/dist/htm.module.js",
        "@components/": "/js/"
      }
    }
    </script>
</head>
<body>
    <div class="noise-overlay"></div>
    <header class="border-bottom-brutal">
        <nav class="navbar navbar-expand-xl py-3">
            <div class="container">
                <a class="navbar-brand text-uppercase fw-bold d-flex align-items-center gap-2" href="/">
                    <img src="/images/logo.png" alt="Logo" height="32" class="d-inline-block align-top">
                    <span>Scott Jones <span class="text-accent">Medical</span></span>
                </a>
                <button class="navbar-toggler rounded-0 border-brutal" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item">
                            <a class="nav-link fw-bold text-uppercase" href="/about">About Us</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-bold text-uppercase" href="/clinics">Clinics</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-bold text-uppercase" href="/directory">Our Specialists</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-bold text-uppercase" href="/blog">Blog</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link fw-bold text-uppercase text-accent" href="/ai-matcher">AI Matcher</a>
                        </li>
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <?php if($_SESSION['role'] === 'patient'): ?>
                                <li class="nav-item">
                                    <a class="nav-link fw-bold text-uppercase" href="/patient/dashboard">Dashboard</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link fw-bold text-uppercase" href="/patient/profile">My Profile</a>
                                </li>
                            <?php elseif($_SESSION['role'] === 'doctor'): ?>
                                <li class="nav-item">
                                    <a class="nav-link fw-bold text-uppercase" href="/doctor/dashboard">Dashboard</a>
                                </li>
                            <?php endif; ?>
                            <li class="nav-item">
                                <a class="nav-link fw-bold text-uppercase" href="/logout">Logout</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link fw-bold text-uppercase" href="/login">Login</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main>
