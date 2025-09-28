<template>
  <div class="max-w-4xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Expenses</h1>
      <div class="flex space-x-3">
        <router-link
          to="/expenses/create"
          class="btn-primary"
        >
          <PlusIcon class="h-4 w-4 mr-2" />
          New Expense
        </router-link>
      </div>
    </div>

    <!-- Filters and Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-6">
      <!-- Summary Cards -->
      <div class="lg:col-span-1 space-y-4">
        <div class="bg-white rounded-lg shadow-sm p-4">
          <div class="text-2xl font-bold text-gray-900">
            ${{ formatCurrency(totalExpenses) }}
          </div>
          <div class="text-sm text-gray-500">Total Expenses</div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4">
          <div class="text-2xl font-bold text-gray-900">
            ${{ formatCurrency(monthlyExpenses) }}
          </div>
          <div class="text-sm text-gray-500">This Month</div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-4">
          <div class="text-2xl font-bold text-gray-900">
            {{ expensesByCategory.length }}
          </div>
          <div class="text-sm text-gray-500">Categories</div>
        </div>
      </div>

      <!-- Filters -->
      <div class="lg:col-span-3">
        <div class="bg-white rounded-lg shadow-sm p-4">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="relative">
              <MagnifyingGlassIcon class="h-5 w-5 absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400" />
              <input
                v-model="searchTerm"
                type="text"
                placeholder="Search expenses..."
                class="input-field pl-10"
              />
            </div>
            
            <select v-model="selectedCategory" class="input-field">
              <option value="">All Categories</option>
              <option v-for="category in categories" :key="category" :value="category">
                {{ category }}
              </option>
            </select>
            
            <select v-model="selectedProject" class="input-field">
              <option value="">All Projects</option>
              <option v-for="project in projects" :key="project.id" :value="project.id">
                {{ project.name }}
              </option>
            </select>
            
            <select v-model="dateRange" class="input-field">
              <option value="">All Time</option>
              <option value="today">Today</option>
              <option value="week">This Week</option>
              <option value="month">This Month</option>
              <option value="quarter">This Quarter</option>
              <option value="year">This Year</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center h-32">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
    </div>

    <!-- Expenses List -->
    <div v-else class="bg-white rounded-lg shadow-sm">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Description
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Category
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Project
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Date
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Amount
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Receipt
              </th>
              <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                Actions
              </th>
            </tr>
          </thead>
          <tbody class="bg-white divide-y divide-gray-200">
            <tr v-for="expense in paginatedExpenses" :key="expense.id" class="hover:bg-gray-50">
              <td class="px-6 py-4 whitespace-nowrap">
                <div>
                  <div class="text-sm font-medium text-gray-900">
                    {{ expense.description }}
                  </div>
                  <div v-if="expense.notes" class="text-sm text-gray-500">
                    {{ expense.notes }}
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                  {{ expense.category }}
                </span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                <router-link
                  :to="`/projects/${expense.project.id}`"
                  class="text-blue-600 hover:text-blue-800"
                >
                  {{ expense.project.name }}
                </router-link>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                {{ formatDate(expense.date) }}
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">
                  ${{ formatCurrency(expense.amount) }}
                </div>
              </td>
              <td class="px-6 py-4 whitespace-nowrap">
                <div v-if="expense.receipt_path" class="flex items-center">
                  <DocumentIcon class="h-4 w-4 text-green-500 mr-1" />
                  <button
                    @click="viewReceipt(expense.receipt_path)"
                    class="text-sm text-green-600 hover:text-green-800"
                  >
                    View
                  </button>
                </div>
                <span v-else class="text-sm text-gray-400">No receipt</span>
              </td>
              <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                <div class="flex space-x-2">
                  <router-link
                    :to="`/expenses/${expense.id}/edit`"
                    class="text-blue-600 hover:text-blue-900"
                  >
                    Edit
                  </router-link>
                  <button
                    @click="deleteExpense(expense.id)"
                    class="text-red-600 hover:text-red-900"
                  >
                    Delete
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Empty State -->
      <div v-if="filteredExpenses.length === 0" class="text-center py-12 text-gray-500">
        <CurrencyDollarIcon class="h-12 w-12 mx-auto text-gray-300 mb-4" />
        <p class="text-lg">No expenses found</p>
        <p class="text-sm">
          {{ searchTerm || selectedCategory || selectedProject || dateRange ? 'Try adjusting your filters' : 'Record your first expense to get started' }}
        </p>
      </div>

      <!-- Pagination -->
      <div v-if="totalPages > 1" class="flex justify-between items-center px-6 py-4 border-t border-gray-200">
        <div class="text-sm text-gray-500">
          Showing {{ (currentPage - 1) * itemsPerPage + 1 }} to {{ Math.min(currentPage * itemsPerPage, filteredExpenses.length) }} of {{ filteredExpenses.length }} expenses
        </div>
        <nav class="flex space-x-1">
          <button
            @click="currentPage > 1 && (currentPage--)"
            :disabled="currentPage === 1"
            class="px-3 py-2 rounded-lg text-sm font-medium border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Previous
          </button>
          
          <button
            v-for="page in visiblePages"
            :key="page"
            @click="currentPage = page"
            :class="[
              'px-3 py-2 rounded-lg text-sm font-medium border',
              currentPage === page
                ? 'bg-blue-600 text-white border-blue-600'
                : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
            ]"
          >
            {{ page }}
          </button>
          
          <button
            @click="currentPage < totalPages && (currentPage++)"
            :disabled="currentPage === totalPages"
            class="px-3 py-2 rounded-lg text-sm font-medium border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
          >
            Next
          </button>
        </nav>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import {
  PlusIcon,
  MagnifyingGlassIcon,
  CurrencyDollarIcon,
  DocumentIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const loading = ref(true)
const expenses = ref([])
const projects = ref([])
const searchTerm = ref('')
const selectedCategory = ref('')
const selectedProject = ref('')
const dateRange = ref('')
const currentPage = ref(1)
const itemsPerPage = 20

const categories = computed(() => {
  const cats = new Set(expenses.value.map(expense => expense.category))
  return Array.from(cats).sort()
})

const expensesByCategory = computed(() => {
  const grouped = {}
  expenses.value.forEach(expense => {
    if (!grouped[expense.category]) {
      grouped[expense.category] = 0
    }
    grouped[expense.category] += parseFloat(expense.amount)
  })
  return Object.entries(grouped).map(([category, total]) => ({
    category,
    total
  }))
})

const totalExpenses = computed(() => {
  return expenses.value.reduce((total, expense) => total + parseFloat(expense.amount), 0)
})

const monthlyExpenses = computed(() => {
  const currentMonth = new Date().getMonth()
  const currentYear = new Date().getFullYear()
  return expenses.value
    .filter(expense => {
      const expenseDate = new Date(expense.date)
      return expenseDate.getMonth() === currentMonth && expenseDate.getFullYear() === currentYear
    })
    .reduce((total, expense) => total + parseFloat(expense.amount), 0)
})

const filteredExpenses = computed(() => {
  let filtered = expenses.value

  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase()
    filtered = filtered.filter(expense =>
      expense.description.toLowerCase().includes(term) ||
      expense.category.toLowerCase().includes(term) ||
      expense.notes?.toLowerCase().includes(term) ||
      expense.project.name.toLowerCase().includes(term)
    )
  }

  if (selectedCategory.value) {
    filtered = filtered.filter(expense => expense.category === selectedCategory.value)
  }

  if (selectedProject.value) {
    filtered = filtered.filter(expense => expense.project_id == selectedProject.value)
  }

  if (dateRange.value) {
    const now = new Date()
    const startDate = new Date()
    
    switch (dateRange.value) {
      case 'today':
        startDate.setHours(0, 0, 0, 0)
        break
      case 'week':
        startDate.setDate(now.getDate() - 7)
        break
      case 'month':
        startDate.setMonth(now.getMonth() - 1)
        break
      case 'quarter':
        startDate.setMonth(now.getMonth() - 3)
        break
      case 'year':
        startDate.setFullYear(now.getFullYear() - 1)
        break
    }
    
    if (startDate) {
      filtered = filtered.filter(expense => new Date(expense.date) >= startDate)
    }
  }

  return filtered.sort((a, b) => new Date(b.date) - new Date(a.date))
})

const totalPages = computed(() => Math.ceil(filteredExpenses.value.length / itemsPerPage))

const visiblePages = computed(() => {
  const pages = []
  const start = Math.max(1, currentPage.value - 2)
  const end = Math.min(totalPages.value, start + 4)
  
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  
  return pages
})

const paginatedExpenses = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage
  const end = start + itemsPerPage
  return filteredExpenses.value.slice(start, end)
})

const formatCurrency = (amount) => {
  if (!amount) return '0.00'
  return parseFloat(amount).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  })
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

const fetchExpenses = async () => {
  try {
    loading.value = true
    const response = await api.get('/api/expenses')
    expenses.value = response.data
  } catch (error) {
    console.error('Error fetching expenses:', error)
  } finally {
    loading.value = false
  }
}

const fetchProjects = async () => {
  try {
    const response = await api.get('/api/projects')
    projects.value = response.data
  } catch (error) {
    console.error('Error fetching projects:', error)
  }
}

const viewReceipt = (receiptPath) => {
  // Open receipt in new window/tab
  window.open(receiptPath, '_blank')
}

const deleteExpense = async (expenseId) => {
  if (!confirm('Are you sure you want to delete this expense?')) return
  
  try {
    await api.delete(`/api/expenses/${expenseId}`)
    await fetchExpenses()
  } catch (error) {
    console.error('Error deleting expense:', error)
  }
}

// Reset page when filters change
watch([searchTerm, selectedCategory, selectedProject, dateRange], () => {
  currentPage.value = 1
})

onMounted(async () => {
  await Promise.all([
    fetchExpenses(),
    fetchProjects()
  ])
})
</script>