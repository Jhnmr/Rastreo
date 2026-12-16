<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;

class ActivityController extends Controller
{
    public function __invoke(): View
    {
        return view('panel.activity', ['logs' => ActivityLog::query()->with('user:id,name')->latest('id')->paginate(50)]);
    }
}
