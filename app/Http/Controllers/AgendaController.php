<?php

namespace App\Http\Controllers;

use App\Models\AgendaItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AgendaController extends Controller
{
    public function index()
    {
        return Inertia::render('Agenda/Index');
    }

    public function getItems(Request $request)
    {
        $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        // Include the full end day: a plain date would otherwise mean 00:00:00
        $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
        $endDate = Carbon::parse($request->input('end_date'))->endOfDay();

        // Get items that overlap with the requested date range
        $items = AgendaItem::where(function ($query) use ($startDate, $endDate) {
            // Items that start within the range
            $query->whereBetween('start_date', [$startDate, $endDate])
                // OR items that end within the range
                ->orWhereBetween('end_date', [$startDate, $endDate])
                // OR items that span across the range
                ->orWhere(function ($q) use ($startDate, $endDate) {
                    $q->where('start_date', '<=', $startDate)
                        ->where('end_date', '>=', $endDate);
                });
        })
            ->with('agenda:id,title')
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->get();

        return response()->json($items->map(fn (AgendaItem $item) => [
            ...$item->withoutRelations()->toArray(),
            'is_service' => $item->isChurchService(),
        ]));
    }
}
