<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChangeOrderController extends Controller
{
    /**
     * Display change orders for a project
     */
    public function index(Request $request)
    {
        $projectId = $request->get('project_id');
        $query = ChangeOrder::with(['project']);

        if ($projectId) {
            $project = Project::findOrFail($projectId);
            
            // Check authorization
            $user = Auth::user();
            if ($user->role !== 'manager' && $project->client_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            $query->where('project_id', $projectId);
        } else {
            // Show change orders for user's projects only
            $user = Auth::user();
            if ($user->role === 'manager') {
                $projectIds = $user->managedProjects()->pluck('id');
            } else {
                $projectIds = $user->clientProjects()->pluck('id');
            }
            $query->whereIn('project_id', $projectIds);
        }

        $changeOrders = $query->latest()->paginate(15);
        return response()->json($changeOrders);
    }

    /**
     * Store a newly created change order
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'description' => 'required|string',
            'reason' => 'nullable|string',
            'cost_change' => 'required|numeric',
            'time_change_days' => 'required|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $project = Project::findOrFail($request->project_id);
        
        // Only manager can create change orders
        if (Auth::id() !== $project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $changeOrder = ChangeOrder::create([
            'project_id' => $request->project_id,
            'change_order_number' => ChangeOrder::generateChangeOrderNumber($request->project_id),
            'description' => $request->description,
            'reason' => $request->reason,
            'cost_change' => $request->cost_change,
            'time_change_days' => $request->time_change_days,
            'requested_at' => now(),
            'notes' => $request->notes,
        ]);

        return response()->json([
            'message' => 'Change order created successfully',
            'change_order' => $changeOrder->load('project')
        ], 201);
    }

    /**
     * Display the specified change order
     */
    public function show(string $id)
    {
        $changeOrder = ChangeOrder::with(['project.client', 'project.manager'])->findOrFail($id);
        $user = Auth::user();

        // Check authorization
        if ($user->role !== 'manager' && $changeOrder->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'change_order' => $changeOrder,
        ]);
    }

    /**
     * Update the specified change order (only pending change orders)
     */
    public function update(Request $request, string $id)
    {
        $changeOrder = ChangeOrder::with('project')->findOrFail($id);
        
        // Only manager can update change orders and only if pending
        if (Auth::id() !== $changeOrder->project->manager_id || $changeOrder->status !== 'pending') {
            return response()->json(['message' => 'Unauthorized or change order is not editable'], 403);
        }

        $request->validate([
            'description' => 'string',
            'reason' => 'nullable|string',
            'cost_change' => 'numeric',
            'time_change_days' => 'integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $changeOrder->update($request->only([
            'description', 'reason', 'cost_change', 'time_change_days', 'notes'
        ]));

        return response()->json([
            'message' => 'Change order updated successfully',
            'change_order' => $changeOrder->fresh(['project'])
        ]);
    }

    /**
     * Approve change order (client action)
     */
    public function approve(string $id)
    {
        $changeOrder = ChangeOrder::with('project')->findOrFail($id);
        $user = Auth::user();
        
        // Only client can approve change orders
        if ($changeOrder->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($changeOrder->status !== 'pending') {
            return response()->json(['message' => 'Change order is not available for approval'], 400);
        }

        $changeOrder->approve();

        return response()->json([
            'message' => 'Change order approved successfully',
            'change_order' => $changeOrder->fresh('project')
        ]);
    }

    /**
     * Reject change order (client action)
     */
    public function reject(Request $request, string $id)
    {
        $changeOrder = ChangeOrder::with('project')->findOrFail($id);
        $user = Auth::user();
        
        // Only client can reject change orders
        if ($changeOrder->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($changeOrder->status !== 'pending') {
            return response()->json(['message' => 'Change order is not available for rejection'], 400);
        }

        $changeOrder->update([
            'status' => 'rejected',
            'rejected_at' => now(),
        ]);

        return response()->json([
            'message' => 'Change order rejected',
            'change_order' => $changeOrder
        ]);
    }

    /**
     * Delete change order (only pending change orders)
     */
    public function destroy(string $id)
    {
        $changeOrder = ChangeOrder::with('project')->findOrFail($id);
        
        // Only manager can delete change orders and only if pending
        if (Auth::id() !== $changeOrder->project->manager_id || $changeOrder->status !== 'pending') {
            return response()->json(['message' => 'Unauthorized or change order is not deletable'], 403);
        }

        $changeOrder->delete();

        return response()->json([
            'message' => 'Change order deleted successfully'
        ]);
    }
}
