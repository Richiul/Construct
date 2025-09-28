<template>
  <div class="max-w-7xl mx-auto p-6">
    <div v-if="loading" class="flex justify-center items-center h-64">
      <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
    </div>
    
    <div v-else-if="project" class="space-y-6">
      <!-- Header -->
      <div class="bg-white rounded-lg shadow-sm p-6">
        <div class="flex justify-between items-start">
          <div>
            <h1 class="text-3xl font-bold text-gray-900">{{ project.name }}</h1>
            <p class="text-gray-600 mt-2">{{ project.description }}</p>
            <div class="flex items-center space-x-4 mt-4">
              <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                    :class="statusClasses[project.status]">
                {{ project.status.replace('_', ' ').toUpperCase() }}
              </span>
              <span class="text-sm text-gray-500">
                Created {{ formatDate(project.created_at) }}
              </span>
            </div>
          </div>
          <div class="text-right">
            <div class="text-2xl font-bold text-gray-900">
              ${{ formatCurrency(project.budget) }}
            </div>
            <div class="text-sm text-gray-500">Budget</div>
          </div>
        </div>
      </div>

      <!-- Quick Stats -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow-sm p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <DocumentTextIcon class="h-6 w-6 text-blue-600" />
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Total Quotes</p>
              <p class="text-lg font-semibold text-gray-900">{{ stats.quotes }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <ClipboardDocumentListIcon class="h-6 w-6 text-green-600" />
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Active Tasks</p>
              <p class="text-lg font-semibold text-gray-900">{{ stats.tasks }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <CurrencyDollarIcon class="h-6 w-6 text-yellow-600" />
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Total Expenses</p>
              <p class="text-lg font-semibold text-gray-900">${{ formatCurrency(stats.expenses) }}</p>
            </div>
          </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <CameraIcon class="h-6 w-6 text-purple-600" />
            </div>
            <div class="ml-3">
              <p class="text-sm font-medium text-gray-500">Photos</p>
              <p class="text-lg font-semibold text-gray-900">{{ stats.photos }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Navigation Tabs -->
      <div class="bg-white rounded-lg shadow-sm">
        <div class="border-b border-gray-200">
          <nav class="-mb-px flex space-x-8 px-6" aria-label="Tabs">
            <button
              v-for="tab in tabs"
              :key="tab.name"
              @click="activeTab = tab.name"
              :class="[
                activeTab === tab.name
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300',
                'whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm'
              ]"
            >
              {{ tab.label }}
            </button>
          </nav>
        </div>
        
        <div class="p-6">
          <!-- Quotes Tab -->
          <div v-if="activeTab === 'quotes'">
            <div class="flex justify-between items-center mb-6">
              <h3 class="text-lg font-medium text-gray-900">Quotes</h3>
              <router-link
                :to="`/projects/${project.id}/quotes/create`"
                class="btn-primary"
              >
                <PlusIcon class="h-4 w-4 mr-2" />
                New Quote
              </router-link>
            </div>
            
            <div class="space-y-4">
              <div v-for="quote in quotes" :key="quote.id"
                   class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                  <div>
                    <h4 class="font-medium text-gray-900">{{ quote.title }}</h4>
                    <p class="text-sm text-gray-600 mt-1">{{ quote.description }}</p>
                    <div class="flex items-center space-x-4 mt-2">
                      <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                            :class="quoteStatusClasses[quote.status]">
                        {{ quote.status.replace('_', ' ').toUpperCase() }}
                      </span>
                      <span class="text-sm text-gray-500">
                        Created {{ formatDate(quote.created_at) }}
                      </span>
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="text-lg font-semibold text-gray-900">
                      ${{ formatCurrency(quote.total_price) }}
                    </div>
                    <router-link
                      :to="`/projects/${project.id}/quotes/${quote.id}`"
                      class="text-sm text-blue-600 hover:text-blue-800"
                    >
                      View Details
                    </router-link>
                  </div>
                </div>
              </div>
              
              <div v-if="quotes.length === 0" class="text-center py-8 text-gray-500">
                No quotes found for this project.
              </div>
            </div>
          </div>
          
          <!-- Tasks Tab -->
          <div v-else-if="activeTab === 'tasks'">
            <div class="flex justify-between items-center mb-6">
              <h3 class="text-lg font-medium text-gray-900">Tasks</h3>
              <router-link
                :to="`/projects/${project.id}/tasks/create`"
                class="btn-primary"
              >
                <PlusIcon class="h-4 w-4 mr-2" />
                New Task
              </router-link>
            </div>
            
            <div class="space-y-4">
              <div v-for="task in tasks" :key="task.id"
                   class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                  <div class="flex-1">
                    <h4 class="font-medium text-gray-900">{{ task.title }}</h4>
                    <p class="text-sm text-gray-600 mt-1">{{ task.description }}</p>
                    <div class="flex items-center space-x-4 mt-2">
                      <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium"
                            :class="taskStatusClasses[task.status]">
                        {{ task.status.replace('_', ' ').toUpperCase() }}
                      </span>
                      <span class="text-sm text-gray-500">
                        Due {{ formatDate(task.due_date) }}
                      </span>
                      <span v-if="task.assigned_worker" class="text-sm text-gray-500">
                        Assigned to {{ task.assigned_worker.name }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>
              
              <div v-if="tasks.length === 0" class="text-center py-8 text-gray-500">
                No tasks found for this project.
              </div>
            </div>
          </div>
          
          <!-- Expenses Tab -->
          <div v-else-if="activeTab === 'expenses'">
            <div class="flex justify-between items-center mb-6">
              <h3 class="text-lg font-medium text-gray-900">Expenses</h3>
              <router-link
                :to="`/projects/${project.id}/expenses/create`"
                class="btn-primary"
              >
                <PlusIcon class="h-4 w-4 mr-2" />
                New Expense
              </router-link>
            </div>
            
            <div class="space-y-4">
              <div v-for="expense in expenses" :key="expense.id"
                   class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                <div class="flex justify-between items-start">
                  <div>
                    <h4 class="font-medium text-gray-900">{{ expense.description }}</h4>
                    <p class="text-sm text-gray-600 mt-1">{{ expense.category }}</p>
                    <div class="flex items-center space-x-4 mt-2">
                      <span class="text-sm text-gray-500">
                        {{ formatDate(expense.date) }}
                      </span>
                      <span v-if="expense.receipt_path" class="text-sm text-green-600">
                        Receipt attached
                      </span>
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="text-lg font-semibold text-gray-900">
                      ${{ formatCurrency(expense.amount) }}
                    </div>
                  </div>
                </div>
              </div>
              
              <div v-if="expenses.length === 0" class="text-center py-8 text-gray-500">
                No expenses found for this project.
              </div>
            </div>
          </div>
          
          <!-- Photos Tab -->
          <div v-else-if="activeTab === 'photos'">
            <div class="flex justify-between items-center mb-6">
              <h3 class="text-lg font-medium text-gray-900">Photos</h3>
              <button class="btn-primary">
                <PlusIcon class="h-4 w-4 mr-2" />
                Upload Photos
              </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
              <div v-for="photo in photos" :key="photo.id"
                   class="relative group rounded-lg overflow-hidden bg-gray-100 aspect-square">
                <img
                  :src="photo.path"
                  :alt="photo.description"
                  class="w-full h-full object-cover"
                >
                <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-opacity flex items-center justify-center">
                  <button class="text-white opacity-0 group-hover:opacity-100 transition-opacity">
                    View Full Size
                  </button>
                </div>
              </div>
            </div>
            
            <div v-if="photos.length === 0" class="text-center py-8 text-gray-500">
              No photos uploaded for this project.
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <div v-else class="text-center py-8 text-gray-500">
      Project not found.
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'
import {
  DocumentTextIcon,
  ClipboardDocumentListIcon,
  CurrencyDollarIcon,
  CameraIcon,
  PlusIcon
} from '@heroicons/vue/24/outline'

const route = useRoute()
const loading = ref(true)
const project = ref(null)
const activeTab = ref('quotes')
const quotes = ref([])
const tasks = ref([])
const expenses = ref([])
const photos = ref([])
const stats = ref({
  quotes: 0,
  tasks: 0,
  expenses: 0,
  photos: 0
})

const tabs = [
  { name: 'quotes', label: 'Quotes' },
  { name: 'tasks', label: 'Tasks' },
  { name: 'expenses', label: 'Expenses' },
  { name: 'photos', label: 'Photos' }
]

const statusClasses = {
  planning: 'bg-gray-100 text-gray-800',
  in_progress: 'bg-blue-100 text-blue-800',
  on_hold: 'bg-yellow-100 text-yellow-800',
  completed: 'bg-green-100 text-green-800',
  cancelled: 'bg-red-100 text-red-800'
}

const quoteStatusClasses = {
  draft: 'bg-gray-100 text-gray-800',
  pending: 'bg-yellow-100 text-yellow-800',
  approved: 'bg-green-100 text-green-800',
  rejected: 'bg-red-100 text-red-800'
}

const taskStatusClasses = {
  pending: 'bg-gray-100 text-gray-800',
  in_progress: 'bg-blue-100 text-blue-800',
  completed: 'bg-green-100 text-green-800',
  cancelled: 'bg-red-100 text-red-800'
}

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

const fetchProject = async () => {
  try {
    const response = await api.get(`/api/projects/${route.params.id}`)
    project.value = response.data
  } catch (error) {
    console.error('Error fetching project:', error)
  }
}

const fetchQuotes = async () => {
  try {
    const response = await api.get(`/api/projects/${route.params.id}/quotes`)
    quotes.value = response.data
    stats.value.quotes = response.data.length
  } catch (error) {
    console.error('Error fetching quotes:', error)
  }
}

const fetchTasks = async () => {
  try {
    const response = await api.get(`/api/projects/${route.params.id}/tasks`)
    tasks.value = response.data
    stats.value.tasks = response.data.filter(task => task.status !== 'completed').length
  } catch (error) {
    console.error('Error fetching tasks:', error)
  }
}

const fetchExpenses = async () => {
  try {
    const response = await api.get(`/api/projects/${route.params.id}/expenses`)
    expenses.value = response.data
    stats.value.expenses = response.data.reduce((total, expense) => total + parseFloat(expense.amount), 0)
  } catch (error) {
    console.error('Error fetching expenses:', error)
  }
}

const fetchPhotos = async () => {
  try {
    const response = await api.get(`/api/projects/${route.params.id}/photos`)
    photos.value = response.data
    stats.value.photos = response.data.length
  } catch (error) {
    console.error('Error fetching photos:', error)
  }
}

onMounted(async () => {
  await Promise.all([
    fetchProject(),
    fetchQuotes(),
    fetchTasks(),
    fetchExpenses(),
    fetchPhotos()
  ])
  loading.value = false
})
</script>