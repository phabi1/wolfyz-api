<?php

namespace App\Core\Mvc\View\Renderer;

use App\Core\Mvc\View\View;

interface RendererInterface
{
    public function setView(View $view);
    public function render($template, $data = []);

    /** Whether the template exists, e.g. "mails/membership/request-paid.text". */
    public function exists(string $template): bool;
}