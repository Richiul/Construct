<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QuoteController extends Controller
{
    /**
     * Display quotes for a project
     */
    public function index(Request $request)
    {
        $projectId = $request->get('project_id');
        $query = Quote::with(['project', 'items']);

        if ($projectId) {
            $project = Project::findOrFail($projectId);
            
            // Check authorization
            $user = Auth::user();
            if (!$user->isManager() && $project->client_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            $query->where('project_id', $projectId);
        } else {
            // Show quotes for user's projects only
            $user = Auth::user();
            if ($user->isManager()) {
                $projectIds = $user->managedProjects()->pluck('id');
            } else {
                $projectIds = $user->clientProjects()->pluck('id');
            }
            $query->whereIn('project_id', $projectIds);
        }

        $quotes = $query->latest()->paginate(15);
        return response()->json($quotes);
    }

    /**
     * Store a newly created quote
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'labor_cost' => 'required|numeric|min:0',
            'material_cost' => 'required|numeric|min:0',
            'profit_margin' => 'required|numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'valid_until' => 'required|date|after:today',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.category' => 'nullable|string',
        ]);

        $project = Project::findOrFail($request->project_id);
        
        // Only manager can create quotes
        if (Auth::id() !== $project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::transaction(function () use ($request, &$quote) {
            // Calculate total amount
            $totalAmount = $request->labor_cost + $request->material_cost + 
                          (($request->labor_cost + $request->material_cost) * $request->profit_margin / 100);

            $quote = Quote::create([
                'project_id' => $request->project_id,
                'quote_number' => Quote::generateQuoteNumber(),
                'total_amount' => $totalAmount,
                'labor_cost' => $request->labor_cost,
                'material_cost' => $request->material_cost,
                'profit_margin' => $request->profit_margin,
                'notes' => $request->notes,
                'valid_until' => $request->valid_until,
            ]);

            // Create quote items
            foreach ($request->items as $itemData) {
                $quote->items()->create($itemData);
            }
        });

        return response()->json([
            'message' => 'Quote created successfully',
            'quote' => $quote->load(['project', 'items'])
        ], 201);
    }

    /**
     * Display the specified quote
     */
    public function show(string $id)
    {
        $quote = Quote::with(['project.client', 'project.manager', 'items'])->findOrFail($id);
        $user = Auth::user();

        // Check authorization
        if (!$user->isManager() && $quote->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'quote' => $quote,
            'is_expired' => $quote->isExpired(),
        ]);
    }

    /**
     * Update the specified quote (only draft quotes)
     */
    public function update(Request $request, string $id)
    {
        $quote = Quote::with('project')->findOrFail($id);
        
        // Only manager can update quotes and only if draft
        if (Auth::id() !== $quote->project->manager_id || $quote->status !== 'draft') {
            return response()->json(['message' => 'Unauthorized or quote is not editable'], 403);
        }

        $request->validate([
            'labor_cost' => 'numeric|min:0',
            'material_cost' => 'numeric|min:0',
            'profit_margin' => 'numeric|min:0|max:100',
            'notes' => 'nullable|string',
            'valid_until' => 'date|after:today',
        ]);

        $updateData = $request->only(['labor_cost', 'material_cost', 'profit_margin', 'notes', 'valid_until']);
        
        // Recalculate total if cost components changed
        if (isset($updateData['labor_cost']) || isset($updateData['material_cost']) || isset($updateData['profit_margin'])) {
            $laborCost = $updateData['labor_cost'] ?? $quote->labor_cost;
            $materialCost = $updateData['material_cost'] ?? $quote->material_cost;
            $profitMargin = $updateData['profit_margin'] ?? $quote->profit_margin;
            
            $updateData['total_amount'] = $laborCost + $materialCost + (($laborCost + $materialCost) * $profitMargin / 100);
        }

        $quote->update($updateData);

        return response()->json([
            'message' => 'Quote updated successfully',
            'quote' => $quote->fresh(['project', 'items'])
        ]);
    }

    /**
     * Send quote to client
     */
    public function send(string $id)
    {
        $quote = Quote::with('project')->findOrFail($id);
        
        // Only manager can send quotes
        if (Auth::id() !== $quote->project->manager_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($quote->status !== 'draft') {
            return response()->json(['message' => 'Quote is not in draft status'], 400);
        }

        $quote->update(['status' => 'sent']);

        return response()->json([
            'message' => 'Quote sent successfully',
            'quote' => $quote
        ]);
    }

    /**
     * Approve quote (client action)
     */
    public function approve(string $id)
    {
        $quote = Quote::with('project')->findOrFail($id);
        $user = Auth::user();
        
        // Only client can approve quotes
        if ($quote->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($quote->status !== 'sent') {
            return response()->json(['message' => 'Quote is not available for approval'], 400);
        }

        if ($quote->isExpired()) {
            return response()->json(['message' => 'Quote has expired'], 400);
        }

        DB::transaction(function () use ($quote) {
            $quote->update([
                'status' => 'approved',
                'approved_at' => now(),
            ]);

            // Update project budget and status
            $quote->project->update([
                'total_budget' => $quote->total_amount,
                'status' => 'active',
            ]);
        });

        return response()->json([
            'message' => 'Quote approved successfully',
            'quote' => $quote
        ]);
    }

    /**
     * Reject quote (client action)
     */
    public function reject(Request $request, string $id)
    {
        $quote = Quote::with('project')->findOrFail($id);
        $user = Auth::user();
        
        // Only client can reject quotes
        if ($quote->project->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($quote->status !== 'sent') {
            return response()->json(['message' => 'Quote is not available for rejection'], 400);
        }

        $quote->update(['status' => 'rejected']);

        return response()->json([
            'message' => 'Quote rejected',
            'quote' => $quote
        ]);
    }

    /**
     * Delete quote (only draft quotes)
     */
    public function destroy(string $id)
    {
        $quote = Quote::with('project')->findOrFail($id);
        
        // Only manager can delete quotes and only if draft
        if (Auth::id() !== $quote->project->manager_id || $quote->status !== 'draft') {
            return response()->json(['message' => 'Unauthorized or quote is not deletable'], 403);
        }

        $quote->delete();

        return response()->json([
            'message' => 'Quote deleted successfully'
        ]);
    }
}
