# Construction PM API Documentation

## Overview
A comprehensive REST API for construction project management built with Laravel 12, featuring project tracking, quote management, task assignment, expense tracking, and worker management.

## Authentication
Uses Laravel Sanctum for token-based authentication.

### Register User
```
POST /api/register
{
  "name": "John Manager",
  "email": "manager@construct.pm",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "manager|client|worker",
  "phone": "+1-555-0101",
  "company_name": "ConstructPM Solutions"
}
```

### Login
```
POST /api/login
{
  "email": "manager@construct.pm",
  "password": "password123"
}
```

### Get Current User
```
GET /api/user
Authorization: Bearer {token}
```

### Logout
```
POST /api/logout
Authorization: Bearer {token}
```

## Projects

### List Projects
```
GET /api/projects
Authorization: Bearer {token}
Query Parameters:
  - status: planned|active|on_hold|completed|cancelled
```

### Create Project
```
POST /api/projects
Authorization: Bearer {token}
{
  "name": "Kitchen Renovation",
  "description": "Complete kitchen renovation",
  "client_id": 1,
  "estimated_start_date": "2025-10-01",
  "estimated_end_date": "2025-10-31",
  "total_budget": 25000,
  "profit_margin": 20,
  "address": "123 Main St",
  "notes": "Client requirements..."
}
```

### Get Project
```
GET /api/projects/{id}
Authorization: Bearer {token}
```

### Update Project
```
PUT /api/projects/{id}
Authorization: Bearer {token}
```

### Delete Project
```
DELETE /api/projects/{id}
Authorization: Bearer {token}
```

### Project Dashboard
```
GET /api/projects/{id}/dashboard
Authorization: Bearer {token}
```

## Quotes

### List Quotes
```
GET /api/quotes?project_id={id}
Authorization: Bearer {token}
```

### Create Quote
```
POST /api/quotes
Authorization: Bearer {token}
{
  "project_id": 1,
  "labor_cost": 15000,
  "material_cost": 8333.33,
  "profit_margin": 20,
  "valid_until": "2025-11-15",
  "notes": "Includes all materials and labor",
  "items": [
    {
      "description": "Kitchen Cabinet Installation",
      "quantity": 12,
      "unit": "linear feet",
      "unit_price": 150,
      "category": "Cabinetry"
    }
  ]
}
```

### Quote Actions
```
POST /api/quotes/{id}/send      # Send to client
POST /api/quotes/{id}/approve   # Client approves
POST /api/quotes/{id}/reject    # Client rejects
```

## Tasks

### List Tasks
```
GET /api/tasks?project_id={id}
Authorization: Bearer {token}
Query Parameters:
  - status: pending|in_progress|completed|on_hold|cancelled
  - assigned_to: {user_id}
```

### Create Task
```
POST /api/tasks
Authorization: Bearer {token}
{
  "project_id": 1,
  "title": "Install cabinets",
  "description": "Install new kitchen cabinets",
  "priority": "high",
  "estimated_hours": 16,
  "start_date": "2025-10-05",
  "due_date": "2025-10-07",
  "assigned_to": 3
}
```

### Complete Task
```
POST /api/tasks/{id}/complete
Authorization: Bearer {token}
```

## Expenses

### List Expenses
```
GET /api/expenses?project_id={id}
Authorization: Bearer {token}
Query Parameters:
  - category: materials|labor|equipment|permits|transportation|other
  - start_date: YYYY-MM-DD
  - end_date: YYYY-MM-DD
```

### Create Expense
```
POST /api/expenses
Authorization: Bearer {token}
{
  "project_id": 1,
  "description": "Kitchen cabinet materials",
  "amount": 2500,
  "category": "materials",
  "expense_date": "2025-09-25",
  "vendor": "Cabinet Supply Co.",
  "payment_method": "Credit Card",
  "is_billable": true
}
```

## Change Orders

### List Change Orders
```
GET /api/change-orders?project_id={id}
Authorization: Bearer {token}
```

### Create Change Order
```
POST /api/change-orders
Authorization: Bearer {token}
{
  "project_id": 1,
  "description": "Add LED under-cabinet lighting",
  "reason": "Client requested upgrade",
  "cost_change": 500,
  "time_change_days": 2
}
```

### Change Order Actions
```
POST /api/change-orders/{id}/approve  # Client approves
POST /api/change-orders/{id}/reject   # Client rejects
```

## File Uploads

### Upload Photos
```
POST /api/photos/upload
Authorization: Bearer {token}
Content-Type: multipart/form-data
{
  "project_id": 1,
  "task_id": 2 (optional),
  "photo": (file),
  "caption": "Before photo - old cabinets",
  "is_before": true
}
```

## Test Data
The API includes seeded test data:
- Manager: manager@construct.pm / password123
- Client: client@test.com / password123
- Worker: worker@test.com / password123
- Sample kitchen renovation project with tasks, quotes, and expenses

## User Roles & Permissions

### Manager (Project Manager/Subcontractor)
- Create and manage projects
- Create quotes and change orders
- Assign tasks to workers
- Track expenses
- View all project data

### Client
- View their projects
- Approve/reject quotes and change orders
- View progress photos and updates
- Cannot create or edit project data

### Worker
- View assigned tasks
- Update task status and hours
- Limited project visibility (only assigned work)

## Response Format
All API responses follow a consistent JSON format with appropriate HTTP status codes:

Success (200-201):
```json
{
  "message": "Operation successful",
  "data": {...}
}
```

Error (400-500):
```json
{
  "message": "Error description",
  "errors": {...} // Validation errors when applicable
}
```

## Database Schema
- users: Authentication and user management
- projects: Core project data
- quotes: Project estimates and quote items
- tasks: Work breakdown and assignment
- expenses: Cost tracking with receipt support
- photos: Progress documentation
- change_orders: Project modifications
- worker_assignments: Labor scheduling
- worker_time_logs: Time tracking

## Features Implemented
✅ User authentication with role-based access
✅ Project management with status tracking
✅ Quote generation with itemized breakdowns
✅ Task assignment and progress tracking
✅ Expense tracking with receipt uploads
✅ Change order workflow with approvals
✅ Photo documentation system
✅ Worker time logging
✅ API resources for consistent responses
✅ Database migrations with proper relationships
✅ Test data seeding

## Next Steps for Frontend Implementation
1. Web Portal (Vue 3/React):
   - Client dashboard for project overview
   - Quote approval interface
   - Progress timeline view
   - Photo gallery

2. Mobile App (Flutter/React Native):
   - Quick quote generation
   - Photo capture and upload
   - Task status updates
   - Expense logging with receipt scanning
   - Offline support for field work

3. Additional Features:
   - PDF generation for quotes/invoices
   - Push notifications
   - Email notifications
   - Advanced reporting and analytics