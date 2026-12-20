<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class AnalyticsAdminController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics)
    {
        $days = in_array((int) $request->input('days'), [7, 30, 90], true)
            ? (int) $request->input('days')
            : 30;

        $data = $analytics->overview($days);

        return view('admin.analytics.index', $data + ['days' => $days]);
    }
}
