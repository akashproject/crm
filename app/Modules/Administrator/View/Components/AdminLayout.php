<?php

namespace App\Modules\Administrator\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class AdminLayout extends Component
{
    public function render(): View|Closure|string
    {
        return view('administrator::layouts.admin');
    }
}
