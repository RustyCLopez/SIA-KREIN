<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\JobOrder;
use App\Models\Quotation;
use App\Models\InventoryItem;

class DashboardController extends Controller
{
    public function index()
    {
        return view('dashboard', [
            'customerCount' => Customer::count(),
            'jobCount' => JobOrder::count(),
            'activeJobs' => JobOrder::whereNotIn(
                'status',
                ['Completed', 'Cancelled']
            )->count(),
            'pendingQuotes' => Quotation::where(
                'status',
                'Pending'
            )->count(),
            'lowStock' => InventoryItem::whereColumn(
                'quantity_on_hand',
                '<=',
                'reorder_level'
            )->count(),

            'recentJobs' => JobOrder::with('customer')
                ->latest()->take(6)->get(),

            'lowItems' => InventoryItem::whereColumn(
                'quantity_on_hand',
                '<=',
                'reorder_level'
            )->take(6)->get(),
        ]);
    }
}