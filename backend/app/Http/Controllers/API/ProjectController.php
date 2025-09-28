<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    /**
     * Display a listing of projects based on user role
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Project::with(['client', 'manager', 'quotes', 'tasks', 'photos']);

        if ($user->isClient()) {
            $query->where('client_id', $user->id);
        } elseif ($user->isManager()) {
            $query->where('manager_id', $user->id);
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $projects = $query->latest()->paginate(15);

        return response()->json($projects);
    }

    /**
     * Store a newly created project
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'client_id' => 'required|exists:users,id',
            'estimated_start_date' => 'nullable|date',
            'estimated_end_date' => 'nullable|date|after:estimated_start_date',
            'total_budget' => 'nullable|numeric|min:0',
            'profit_margin' => 'nullable|numeric|min:0|max:100',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $project = Project::create([
            'name' => $request->name,
            'description' => $request->description,
            'client_id' => $request->client_id,
            'manager_id' => Auth::id(),
            'estimated_start_date' => $request->estimated_start_date,
            'estimated_end_date' => $request->estimated_end_date,
            'total_budget' => $request->total_budget ?? 0,
            'profit_margin' => $request->profit_margin ?? 0,
            'address' => $request->address,
            'notes' => $request->notes,
        ]);

        $project->load(['client', 'manager']);

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project
        ], 201);
    }

    /**
     * Display the specified project
     */
    public function show(string $id)
    {
        $user = Auth::user();
        $project = Project::with([
            'client', 
            'manager', 
            'quotes.items', 
            'changeOrders', 
            'tasks.assignedUser', 
            'expenses', 
            'photos',
            'workerAssignments.worker'
        ])->findOrFail($id);

        // Check authorization
        if (!$user->isManager() && $project->client_id !== $user->id && !$project->workerAssignments()->where('worker_id', $user->id)->exists()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'project' => $project,
            'progress_percentage' => $project->progress_percentage,
            'remaining_budget' => $project->remaining_budget,
            'is_over_budget' => $project->isOverBudget(),
        ]);
    }

    /**
     * Update the specified project
     */
    public function update(Request $request, string $id)
    {
        $project = Project::findOrFail($id);
        
        // Only manager can update project
        if (Auth::id() !== $project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'name' => 'string|max:255',
            'description' => 'nullable|string',
            'status' => 'in:planned,active,on_hold,completed,cancelled',
            'estimated_start_date' => 'nullable|date',
            'estimated_end_date' => 'nullable|date|after:estimated_start_date',
            'actual_start_date' => 'nullable|date',
            'actual_end_date' => 'nullable|date|after:actual_start_date',
            'total_budget' => 'nullable|numeric|min:0',
            'profit_margin' => 'nullable|numeric|min:0|max:100',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $project->update($request->only([
            'name', 'description', 'status', 'estimated_start_date', 'estimated_end_date',
            'actual_start_date', 'actual_end_date', 'total_budget', 'profit_margin',
            'address', 'notes'
        ]));

        return response()->json([
            'message' => 'Project updated successfully',
            'project' => $project->fresh(['client', 'manager'])
        ]);
    }

    /**
     * Remove the specified project
     */
    public function destroy(string $id)
    {
        $project = Project::findOrFail($id);
        
        // Only manager can delete project
        if (Auth::id() !== $project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully'
        ]);
    }

    /**
     * Get project dashboard stats
     */
    public function dashboard(string $id)
    {
        $user = Auth::user();
        $project = Project::with(['tasks', 'expenses', 'changeOrders'])->findOrFail($id);

        // Check authorization
        if (!$user->isManager() && $project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'total_tasks' => $project->tasks()->count(),
            'completed_tasks' => $project->tasks()->where('status', 'completed')->count(),
            'pending_change_orders' => $project->changeOrders()->where('status', 'pending')->count(),
            'total_expenses' => $project->expenses()->sum('amount'),
            'progress_percentage' => $project->progress_percentage,
            'remaining_budget' => $project->remaining_budget,
            'is_over_budget' => $project->isOverBudget(),
            'recent_activities' => $this->getRecentActivities($project),
        ]);
    }

    private function getRecentActivities($project)
    {
        $activities = collect();

        // Recent tasks
        $recentTasks = $project->tasks()->latest()->take(5)->get();
        foreach ($recentTasks as $task) {
            $activities->push([
                'type' => 'task',
                'description' => "Task: {$task->title}",
                'status' => $task->status,
                'created_at' => $task->created_at,
            ]);
        }

        // Recent expenses
        $recentExpenses = $project->expenses()->latest()->take(5)->get();
        foreach ($recentExpenses as $expense) {
            $activities->push([
                'type' => 'expense',
                'description' => "Expense: {$expense->description}",
                'amount' => $expense->amount,
                'created_at' => $expense->created_at,
            ]);
        }

        return $activities->sortByDesc('created_at')->take(10)->values();
    }
}
