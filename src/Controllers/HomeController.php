<?php
declare(strict_types=1);

namespace Sjm\Controllers;

class HomeController extends BaseController {
    public function home(): void {
        $this->render('home');
    }

    public function aiMatcher(): void {
        $this->render('ai-matcher');
    }
    public function slides(): void {
        $this->render('slides');
    }
    public function about(): void {
        $this->render('about');
    }
}
