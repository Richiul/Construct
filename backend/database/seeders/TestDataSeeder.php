<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Project;
use App\Models\Quote;
use App\Models\Task;
use App\Models\Expense;
use Illuminate\Support\Facades\Hash;

class TestDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create test users
        $manager = User::create([
            'name' => 'John Manager',
            'email' => 'manager@construct.pm',
            'password' => Hash::make('password123'),
            'role' => 'manager',
            'phone' => '+1-555-0101',
            'company_name' => 'ConstructPM Solutions',
        ]);

        $client = User::create([
            'name' => 'Jane Client',
            'email' => 'client@test.com',
            'password' => Hash::make('password123'),
            'role' => 'client',
            'phone' => '+1-555-0102',
            'company_name' => 'Home Renovations Inc',
        ]);

        $worker = User::create([
            'name' => 'Mike Worker',
            'email' => 'worker@test.com',
            'password' => Hash::make('password123'),
            'role' => 'worker',
            'phone' => '+1-555-0103',
        ]);

        // Create test project
        $project = Project::create([
            'name' => 'Kitchen Renovation Project',
            'description' => 'Complete kitchen renovation including new cabinets, countertops, and appliances.',
            'client_id' => $client->id,
            'manager_id' => $manager->id,
            'status' => 'active',
            'estimated_start_date' => now()->addDays(7),
            'estimated_end_date' => now()->addDays(37),
            'total_budget' => 25000.00,
            'total_spent' => 5000.00,
            'profit_margin' => 20.00,
            'address' => '123 Main St, Anytown, USA',
            'notes' => 'Client wants modern design with white cabinets and quartz countertops.',
        ]);

        // Create test quote
        $quote = Quote::create([
            'project_id' => $project->id,
            'quote_number' => Quote::generateQuoteNumber(),
            'status' => 'approved',
            'total_amount' => 25000.00,
            'labor_cost' => 15000.00,
            'material_cost' => 8333.33,
            'profit_margin' => 20.00,
            'notes' => 'Includes all materials, labor, and cleanup.',
            'valid_until' => now()->addDays(30),
            'approved_at' => now()->subDays(5),
        ]);

        // Create quote items
        $quote->items()->createMany([
            [
                'description' => 'Kitchen Cabinet Installation',
                'quantity' => 12,
                'unit' => 'linear feet',
                'unit_price' => 150.00,
                'total_price' => 1800.00,
                'category' => 'Cabinetry',
            ],
            [
                'description' => 'Quartz Countertop',
                'quantity' => 35,
                'unit' => 'sq ft',
                'unit_price' => 80.00,
                'total_price' => 2800.00,
                'category' => 'Countertops',
            ],
            [
                'description' => 'Labor - Installation',
                'quantity' => 100,
                'unit' => 'hours',
                'unit_price' => 75.00,
                'total_price' => 7500.00,
                'category' => 'Labor',
            ],
        ]);

        // Create test tasks
        Task::create([
            'project_id' => $project->id,
            'title' => 'Remove old cabinets',
            'description' => 'Carefully remove existing kitchen cabinets and dispose of properly.',
            'status' => 'completed',
            'priority' => 'high',
            'estimated_hours' => 8,
            'actual_hours' => 6,
            'start_date' => now()->subDays(10),
            'due_date' => now()->subDays(9),
            'completed_at' => now()->subDays(9),
            'assigned_to' => $worker->id,
        ]);

        Task::create([
            'project_id' => $project->id,
            'title' => 'Install new cabinets',
            'description' => 'Install new kitchen cabinets according to design specifications.',
            'status' => 'in_progress',
            'priority' => 'high',
            'estimated_hours' => 16,
            'actual_hours' => 8,
            'start_date' => now()->subDays(2),
            'due_date' => now()->addDays(3),
            'assigned_to' => $worker->id,
        ]);

        Task::create([
            'project_id' => $project->id,
            'title' => 'Install countertops',
            'description' => 'Measure, cut, and install quartz countertops.',
            'status' => 'pending',
            'priority' => 'medium',
            'estimated_hours' => 12,
            'start_date' => now()->addDays(4),
            'due_date' => now()->addDays(6),
            'assigned_to' => $worker->id,
        ]);

        // Create test expenses
        Expense::create([
            'project_id' => $project->id,
            'description' => 'Kitchen cabinet materials',
            'amount' => 2500.00,
            'category' => 'materials',
            'expense_date' => now()->subDays(3),
            'vendor' => 'Cabinet Supply Co.',
            'payment_method' => 'Credit Card',
            'is_billable' => true,
        ]);

        Expense::create([
            'project_id' => $project->id,
            'description' => 'Quartz countertop slab',
            'amount' => 2000.00,
            'category' => 'materials',
            'expense_date' => now()->subDays(1),
            'vendor' => 'Stone Works Inc.',
            'payment_method' => 'Check',
            'is_billable' => true,
        ]);

        Expense::create([
            'project_id' => $project->id,
            'description' => 'Tools and supplies',
            'amount' => 500.00,
            'category' => 'equipment',
            'expense_date' => now()->subDays(5),
            'vendor' => 'Hardware Store',
            'payment_method' => 'Cash',
            'is_billable' => false,
        ]);
    }
}
