<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Project;
use App\Http\Resources\ExpenseResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    /**
     * Display expenses for a project
     */
    public function index(Request $request)
    {
        $projectId = $request->get('project_id');
        $query = Expense::with(['project']);

        if ($projectId) {
            $project = Project::findOrFail($projectId);
            
            // Check authorization
            $user = Auth::user();
            if ($user->role !== 'manager' && $project->client_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            $query->where('project_id', $projectId);
        } else {
            // Show expenses for user's projects only
            $user = Auth::user();
            if ($user->role === 'manager') {
                $projectIds = Project::where('manager_id', $user->id)->pluck('id');
            } else {
                $projectIds = Project::where('client_id', $user->id)->pluck('id');
            }
            $query->whereIn('project_id', $projectIds);
        }

        // Filter by category if provided
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // Filter by date range if provided
        if ($request->has('start_date')) {
            $query->where('expense_date', '>=', $request->start_date);
        }
        
        if ($request->has('end_date')) {
            $query->where('expense_date', '<=', $request->end_date);
        }

        $expenses = $query->latest('expense_date')->paginate(20);
        
        return ExpenseResource::collection($expenses);
    }

    /**
     * Store a newly created expense
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'description' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'category' => 'required|in:materials,labor,equipment,permits,transportation,other',
            'expense_date' => 'required|date',
            'vendor' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'is_billable' => 'boolean',
            'receipt' => 'nullable|image|max:5120', // 5MB max
        ]);

        $project = Project::findOrFail($request->project_id);
        
        // Only manager can create expenses
        if (Auth::id() !== $project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $expenseData = $request->except('receipt');
        $expenseData['is_billable'] = $request->boolean('is_billable', true);

        // Handle receipt upload
        if ($request->hasFile('receipt')) {
            $file = $request->file('receipt');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('receipts', $filename, 'public');
            $expenseData['receipt_path'] = $path;
        }

        $expense = Expense::create($expenseData);

        return response()->json([
            'message' => 'Expense created successfully',
            'expense' => new ExpenseResource($expense->load('project'))
        ], 201);
    }

    /**
     * Display the specified expense
     */
    public function show(string $id)
    {
        $expense = Expense::with(['project.client', 'project.manager'])->findOrFail($id);
        $user = Auth::user();

        // Check authorization
        if ($user->role !== 'manager' && $expense->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'expense' => new ExpenseResource($expense),
        ]);
    }

    /**
     * Update the specified expense
     */
    public function update(Request $request, string $id)
    {
        $expense = Expense::with('project')->findOrFail($id);
        
        // Only manager can update expenses
        if (Auth::id() !== $expense->project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'description' => 'string',
            'amount' => 'numeric|min:0',
            'category' => 'in:materials,labor,equipment,permits,transportation,other',
            'expense_date' => 'date',
            'vendor' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'is_billable' => 'boolean',
            'receipt' => 'nullable|image|max:5120',
        ]);

        $updateData = $request->except('receipt');

        // Handle receipt upload
        if ($request->hasFile('receipt')) {
            // Delete old receipt if exists
            if ($expense->receipt_path) {
                Storage::disk('public')->delete($expense->receipt_path);
            }
            
            $file = $request->file('receipt');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('receipts', $filename, 'public');
            $updateData['receipt_path'] = $path;
        }

        $expense->update($updateData);

        return response()->json([
            'message' => 'Expense updated successfully',
            'expense' => new ExpenseResource($expense->fresh(['project']))
        ]);
    }

    /**
     * Delete expense
     */
    public function destroy(string $id)
    {
        $expense = Expense::with('project')->findOrFail($id);
        
        // Only manager can delete expenses
        if (Auth::id() !== $expense->project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Delete receipt file if exists
        if ($expense->receipt_path) {
            Storage::disk('public')->delete($expense->receipt_path);
        }

        $expense->delete();

        return response()->json([
            'message' => 'Expense deleted successfully'
        ]);
    }
}
