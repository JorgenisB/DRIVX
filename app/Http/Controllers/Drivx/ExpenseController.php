<?php

namespace App\Http\Controllers\Drivx;

use App\Http\Controllers\Controller;
use App\Http\Requests\Drivx\StoreExpenseRequest;
use App\Http\Requests\Drivx\UpdateExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        $vehicle = $request->user()->currentVehicle()->first(['id', 'name', 'preferred_currency']);

        $expenses = Expense::query()
            ->when($vehicle, fn ($query) => $query->where('vehicle_id', $vehicle->id), fn ($query) => $query->whereRaw('1 = 0'))
            ->with('vehicle:id,name')
            ->latest('occurred_at')
            ->latest('id')
            ->get();

        return Inertia::render('drivx/Expenses', [
            'vehicle' => $vehicle,
            'expenses' => $expenses->map(fn (Expense $expense) => [
                'id' => $expense->id,
                'vehicleId' => $expense->vehicle_id,
                'vehicle' => $expense->vehicle?->name,
                'title' => $expense->title,
                'category' => $expense->category,
                'amount' => (float) $expense->amount,
                'occurredAt' => optional($expense->occurred_at)->toDateString(),
                'notes' => $expense->notes,
                'editHref' => route('expenses.edit', $expense->id),
            ])->values(),
        ]);
    }

    public function edit(Request $request, Expense $expense): Response
    {
        abort_if($expense->vehicle?->user_id !== $request->user()->id, 403);

        return Inertia::render('drivx/EditExpense', [
            'expense' => [
                'id' => $expense->id,
                'title' => $expense->title,
                'category' => $expense->category,
                'amount' => (float) $expense->amount,
                'occurredAt' => optional($expense->occurred_at)->toDateString(),
                'notes' => $expense->notes,
            ],
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $vehicle = $request->user()->currentVehicle()->firstOrFail();

        $validated['vehicle_id'] = $vehicle->id;

        $vehicle->expenses()->create($validated);

        return to_route('expenses.index')->with('status', 'expense-created');
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): RedirectResponse
    {
        abort_if($expense->vehicle?->user_id !== $request->user()->id, 403);

        $expense->update($request->validated());

        return to_route('expenses.index')->with('status', 'expense-updated');
    }
}