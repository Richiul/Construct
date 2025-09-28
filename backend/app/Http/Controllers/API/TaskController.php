<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\Project;
use App\Http\Resources\TaskResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    /**
     * Display tasks for a project
     */
    public function index(Request $request)
    {
        $projectId = $request->get('project_id');
        $query = Task::with(['project', 'assignedUser']);

        if ($projectId) {
            $project = Project::findOrFail($projectId);
            
            // Check authorization
            $user = Auth::user();
            if ($user->role !== 'manager' && $project->client_id !== $user->id && !$project->workerAssignments()->where('worker_id', $user->id)->exists()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            $query->where('project_id', $projectId);
        } else {
            // Show tasks for user's projects only
            $user = Auth::user();
            if ($user->role === 'manager') {
                $projectIds = Project::where('manager_id', $user->id)->pluck('id');
            } elseif ($user->role === 'client') {
                $projectIds = Project::where('client_id', $user->id)->pluck('id');
            } else {
                // Worker - show only assigned tasks
                $query->where('assigned_to', $user->id);
                $projectIds = null;
            }
            
            if ($projectIds) {
                $query->whereIn('project_id', $projectIds);
            }
        }

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by assigned user if provided
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        $tasks = $query->latest()->paginate(20);
        
        return TaskResource::collection($tasks);
    }

    /**
     * Store a newly created task
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,medium,high,urgent',
            'estimated_hours' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'assigned_to' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $project = Project::findOrFail($request->project_id);
        
        // Only manager can create tasks
        if (Auth::id() !== $project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $task = Task::create($request->all());

        return response()->json([
            'message' => 'Task created successfully',
            'task' => new TaskResource($task->load(['project', 'assignedUser']))
        ], 201);
    }

    /**
     * Display the specified task
     */
    public function show(string $id)
    {
        $task = Task::with(['project.client', 'project.manager', 'assignedUser'])->findOrFail($id);
        $user = Auth::user();

        // Check authorization
        if ($user->role !== 'manager' && $task->project->client_id !== $user->id && $task->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'task' => new TaskResource($task),
        ]);
    }

    /**
     * Update the specified task
     */
    public function update(Request $request, string $id)
    {
        $task = Task::with('project')->findOrFail($id);
        $user = Auth::user();
        
        // Only manager or assigned user can update tasks
        if (Auth::id() !== $task->project->manager_id && $task->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'string|max:255',
            'description' => 'nullable|string',
            'status' => 'in:pending,in_progress,completed,on_hold,cancelled',
            'priority' => 'in:low,medium,high,urgent',
            'estimated_hours' => 'nullable|numeric|min:0',
            'actual_hours' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'assigned_to' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $updateData = $request->only([
            'title', 'description', 'status', 'priority', 'estimated_hours', 
            'actual_hours', 'start_date', 'due_date', 'notes'
        ]);

        // Only managers can reassign tasks
        if ($user->id === $task->project->manager_id && $request->has('assigned_to')) {
            $updateData['assigned_to'] = $request->assigned_to;
        }

        $task->update($updateData);

        return response()->json([
            'message' => 'Task updated successfully',
            'task' => new TaskResource($task->fresh(['project', 'assignedUser']))
        ]);
    }

    /**
     * Mark task as completed
     */
    public function complete(string $id)
    {
        $task = Task::with('project')->findOrFail($id);
        $user = Auth::user();
        
        // Only manager or assigned user can complete tasks
        if (Auth::id() !== $task->project->manager_id && $task->assigned_to !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($task->status === 'completed') {
            return response()->json(['message' => 'Task is already completed'], 400);
        }

        $task->complete();

        return response()->json([
            'message' => 'Task completed successfully',
            'task' => new TaskResource($task->fresh(['project', 'assignedUser']))
        ]);
    }

    /**
     * Delete task
     */
    public function destroy(string $id)
    {
        $task = Task::with('project')->findOrFail($id);
        
        // Only manager can delete tasks
        if (Auth::id() !== $task->project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully'
        ]);
    }
}
