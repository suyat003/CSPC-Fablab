<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\SalesReport;
use Illuminate\Http\Request;

/**
 * The staff Daily Sales page: sales from completed orders over a chosen
 * date range.
 *
 * The figures come from Services\SalesReport::build(), as on
 * Admin\SalesController's page. Staff's page has no preview, PDF or Word
 * export: those are admin only.
 */
class SalesController extends Controller
{
    public function index(Request $request, SalesReport $report)
    {
        return view('staff.sales.sales', $report->build($request));
    }
}
