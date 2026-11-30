<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonthlyClosing;
use App\Rules\WholeNumber;
use App\Services\MonthlyClosingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MonthlyClosingController extends Controller
{
    public function __construct(protected MonthlyClosingService $closings)
    {
        $this->middleware(['permission:view_closing'])->only(['index']);
        $this->middleware(['permission:close_closing'])->only(['close']);
    }

    public function index()
    {
        $nextMonth = $this->closings->nextMonthToClose();
        $liveData = null;

        if ($nextMonth) {
            $liveData = $this->closings->liveMonthData($nextMonth['start'], $nextMonth['end']);
        }

        return view('admin.closing.index', [
            'nextMonth' => $nextMonth,
            'liveData' => $liveData,
            'runningMonth' => $this->closings->runningMonthData(),
            'closings' => MonthlyClosing::where('status', MonthlyClosing::STATUS_CLOSED)
                ->latest('period_start')
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function close(Request $request)
    {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date'],
            'closing_stock_value' => ['required', 'numeric', 'min:0', new WholeNumber],
        ]);

        try {
            $this->closings->closeMonth(
                Carbon::parse($validated['period_start']),
                Carbon::parse($validated['period_end']),
                (float) $validated['closing_stock_value']
            );

            return back()->with('success', 'Month closed and locked.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
