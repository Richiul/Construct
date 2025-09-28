<template>
  <div class="max-w-6xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Change Orders</h1>
      <div class="flex space-x-3">
        <router-link
          to="/change-orders/create"
          class="btn-primary"
        >
          <PlusIcon class="h-4 w-4 mr-2" />
          New Change Order
        </router-link>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
      <div class="flex flex-wrap gap-4">
        <div class="flex-1 min-w-64">
          <div class="relative">
            <MagnifyingGlassIcon class="h-5 w-5 absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400" />
            <input
              v-model="searchTerm"
              type="text"
              placeholder="Search change orders..."
              class="input-field pl-10"
            />
          </div>
        </div>
        
        <select v-model="selectedStatus" class="input-field min-w-32">
          <option value="">All Status</option>
          <option value="draft">Draft</option>
          <option value="pending">Pending</option>
          <option value="approved">Approved</option>
          <option value="rejected">Rejected</option>
        </select>
        
        <select v-model="selectedProject" class="input-field min-w-48">
          <option value="">All Projects</option>
          <option v-for="project in projects" :key="project.id" :value="project.id">
            {{ project.name }}
          </option>
        </select>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center h-32">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
    </div>

    <!-- Change Orders List -->
    <div v-else class="space-y-4">
      <div v-for="changeOrder in filteredChangeOrders" :key="changeOrder.id"
           class="bg-white rounded-lg shadow-sm border border-gray-200 hover:shadow-md transition-shadow">
        <div class="p-6">
          <div class="flex justify-between items-start">
            <div class="flex-1">
              <h3 class="text-lg font-medium text-gray-900">
                <router-link
                  :to="`/change-orders/${changeOrder.id}`"
                  class="hover:text-blue-600"
                >
                  {{ changeOrder.title }}
                </router-link>
              </h3>
              <p class="text-gray-600 mt-1">{{ changeOrder.description }}</p>
              
              <div class="flex items-center space-x-4 mt-3">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium"
                      :class="statusClasses[changeOrder.status]">
                  {{ changeOrder.status.replace('_', ' ').toUpperCase() }}
                </span>
                
                <span class="text-sm text-gray-500">
                  {{ changeOrder.project.name }}
                </span>
                
                <span class="text-sm text-gray-500">
                  Created {{ formatDate(changeOrder.created_at) }}
                </span>
                
                <span class="text-sm text-gray-500">
                  CO #{{ changeOrder.id }}
                </span>
              </div>
              
              <div class="mt-3">
                <div class="text-sm text-gray-700">
                  <span class="font-medium">Original Cost:</span>
                  ${{ formatCurrency(changeOrder.original_amount) }}
                </div>
                <div class="text-sm text-gray-700">
                  <span class="font-medium">Change Amount:</span>
                  <span :class="changeOrder.change_amount >= 0 ? 'text-green-600' : 'text-red-600'">
                    {{ changeOrder.change_amount >= 0 ? '+' : '' }}${{ formatCurrency(changeOrder.change_amount) }}
                  </span>
                </div>
                <div class="text-sm font-medium text-gray-900">
                  <span class="font-medium">New Total:</span>
                  ${{ formatCurrency(changeOrder.new_amount) }}
                </div>
              </div>
            </div>
            
            <div class="text-right ml-6">
              <div class="text-2xl font-bold"
                   :class="changeOrder.change_amount >= 0 ? 'text-green-600' : 'text-red-600'">
                {{ changeOrder.change_amount >= 0 ? '+' : '' }}${{ formatCurrency(Math.abs(changeOrder.change_amount)) }}
              </div>
              <div class="text-sm text-gray-500 mt-1">
                Change Amount
              </div>
              
              <div class="flex space-x-2 mt-3">
                <router-link
                  :to="`/change-orders/${changeOrder.id}`"
                  class="btn-secondary text-sm"
                >
                  View
                </router-link>
                
                <router-link
                  v-if="changeOrder.status === 'draft'"
                  :to="`/change-orders/${changeOrder.id}/edit`"
                  class="btn-primary text-sm"
                >
                  Edit
                </router-link>
                
                <button
                  v-if="changeOrder.status === 'pending' && authStore.user?.role === 'client'"
                  @click="approveChangeOrder(changeOrder.id)"
                  class="btn-success text-sm"
                >
                  Approve
                </button>
                
                <button
                  v-if="changeOrder.status === 'pending' && authStore.user?.role === 'client'"
                  @click="rejectChangeOrder(changeOrder.id)"
                  class="btn-danger text-sm"
                >
                  Reject
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div v-if="filteredChangeOrders.length === 0" class="text-center py-12 text-gray-500">
        <DocumentTextIcon class="h-12 w-12 mx-auto text-gray-300 mb-4" />
        <p class="text-lg">No change orders found</p>
        <p class="text-sm">
          {{ searchTerm || selectedStatus || selectedProject ? 'Try adjusting your filters' : 'Create your first change order to get started' }}
        </p>
      </div>
    </div>

    <!-- Pagination -->
    <div v-if="totalPages > 1" class="flex justify-center mt-8">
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
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import {
  PlusIcon,
  MagnifyingGlassIcon,
  DocumentTextIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const loading = ref(true)
const changeOrders = ref([])
const projects = ref([])
const searchTerm = ref('')
const selectedStatus = ref('')
const selectedProject = ref('')
const currentPage = ref(1)
const itemsPerPage = 10

const statusClasses = {
  draft: 'bg-gray-100 text-gray-800',
  pending: 'bg-yellow-100 text-yellow-800',
  approved: 'bg-green-100 text-green-800',
  rejected: 'bg-red-100 text-red-800'
}

const filteredChangeOrders = computed(() => {
  let filtered = changeOrders.value

  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase()
    filtered = filtered.filter(changeOrder =>
      changeOrder.title.toLowerCase().includes(term) ||
      changeOrder.description?.toLowerCase().includes(term) ||
      changeOrder.project.name.toLowerCase().includes(term)
    )
  }

  if (selectedStatus.value) {
    filtered = filtered.filter(changeOrder => changeOrder.status === selectedStatus.value)
  }

  if (selectedProject.value) {
    filtered = filtered.filter(changeOrder => changeOrder.project_id == selectedProject.value)
  }

  return filtered
})

const totalPages = computed(() => Math.ceil(filteredChangeOrders.value.length / itemsPerPage))

const visiblePages = computed(() => {
  const pages = []
  const start = Math.max(1, currentPage.value - 2)
  const end = Math.min(totalPages.value, start + 4)
  
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  
  return pages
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

const fetchChangeOrders = async () => {
  try {
    loading.value = true
    const response = await api.get('/api/change-orders')
    changeOrders.value = response.data
  } catch (error) {
    console.error('Error fetching change orders:', error)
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

const approveChangeOrder = async (changeOrderId) => {
  try {
    await api.put(`/api/change-orders/${changeOrderId}`, { status: 'approved' })
    await fetchChangeOrders()
  } catch (error) {
    console.error('Error approving change order:', error)
  }
}

const rejectChangeOrder = async (changeOrderId) => {
  try {
    await api.put(`/api/change-orders/${changeOrderId}`, { status: 'rejected' })
    await fetchChangeOrders()
  } catch (error) {
    console.error('Error rejecting change order:', error)
  }
}

// Reset page when filters change
watch([searchTerm, selectedStatus, selectedProject], () => {
  currentPage.value = 1
})

onMounted(async () => {
  await Promise.all([
    fetchChangeOrders(),
    fetchProjects()
  ])
})
</script>