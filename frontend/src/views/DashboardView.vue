<script setup>
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import {
  FolderIcon,
  DocumentTextIcon,
  ClipboardDocumentListIcon,
  CurrencyDollarIcon,
  ClockIcon,
  ExclamationTriangleIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const loading = ref(true)
const projects = ref([])
const stats = ref({})

// Computed properties based on user role
const dashboardTitle = computed(() => {
  switch (authStore.user?.role) {
    case 'manager':
      return 'Project Manager Dashboard'
    case 'client':
      return 'Client Dashboard'
    case 'worker':
      return 'Worker Dashboard'
    default:
      return 'Dashboard'
  }
})

const dashboardStats = computed(() => {
  if (authStore.isManager) {
    return [
      { name: 'Active Projects', value: stats.value.active_projects || 0, icon: FolderIcon, color: 'text-blue-600 bg-blue-100' },
      { name: 'Pending Quotes', value: stats.value.pending_quotes || 0, icon: DocumentTextIcon, color: 'text-yellow-600 bg-yellow-100' },
      { name: 'Active Tasks', value: stats.value.active_tasks || 0, icon: ClipboardDocumentListIcon, color: 'text-green-600 bg-green-100' },
      { name: 'Total Revenue', value: `$${(stats.value.total_revenue || 0).toLocaleString()}`, icon: CurrencyDollarIcon, color: 'text-purple-600 bg-purple-100' }
    ]
  } else if (authStore.isClient) {
    return [
      { name: 'My Projects', value: stats.value.my_projects || 0, icon: FolderIcon, color: 'text-blue-600 bg-blue-100' },
      { name: 'Pending Approvals', value: stats.value.pending_approvals || 0, icon: ClockIcon, color: 'text-yellow-600 bg-yellow-100' },
      { name: 'Completed Tasks', value: stats.value.completed_tasks || 0, icon: ClipboardDocumentListIcon, color: 'text-green-600 bg-green-100' },
      { name: 'Total Investment', value: `$${(stats.value.total_investment || 0).toLocaleString()}`, icon: CurrencyDollarIcon, color: 'text-purple-600 bg-purple-100' }
    ]
  } else {
    return [
      { name: 'Assigned Tasks', value: stats.value.assigned_tasks || 0, icon: ClipboardDocumentListIcon, color: 'text-blue-600 bg-blue-100' },
      { name: 'Completed Tasks', value: stats.value.completed_tasks || 0, icon: ClipboardDocumentListIcon, color: 'text-green-600 bg-green-100' },
      { name: 'Overdue Tasks', value: stats.value.overdue_tasks || 0, icon: ExclamationTriangleIcon, color: 'text-red-600 bg-red-100' },
      { name: 'Hours This Week', value: stats.value.hours_this_week || 0, icon: ClockIcon, color: 'text-purple-600 bg-purple-100' }
    ]
  }
})

onMounted(async () => {
  try {
    const [projectsRes, statsRes] = await Promise.all([
      api.get('/projects'),
      api.get('/dashboard-stats') // We'll need to create this endpoint
    ])
    
    projects.value = projectsRes.data.data || projectsRes.data
    stats.value = statsRes.data
  } catch (error) {
    console.error('Failed to load dashboard data:', error)
    // For now, just load projects
    try {
      const projectsRes = await api.get('/projects')
      projects.value = projectsRes.data.data || projectsRes.data
    } catch (err) {
      console.error('Failed to load projects:', err)
    }
  } finally {
    loading.value = false
  }
})

const getProjectStatusColor = (status) => {
  switch (status) {
    case 'active':
      return 'bg-green-100 text-green-800'
    case 'planned':
      return 'bg-blue-100 text-blue-800'
    case 'on_hold':
      return 'bg-yellow-100 text-yellow-800'
    case 'completed':
      return 'bg-gray-100 text-gray-800'
    case 'cancelled':
      return 'bg-red-100 text-red-800'
    default:
      return 'bg-gray-100 text-gray-800'
  }
}
</script>

<template>
  <div>
    <!-- Header -->
    <div class="mb-8">
      <h1 class="text-2xl font-bold text-gray-900">{{ dashboardTitle }}</h1>
      <p class="mt-1 text-sm text-gray-500">
        Welcome back, {{ authStore.user?.name }}
      </p>
    </div>

    <!-- Loading state -->
    <div v-if="loading" class="flex justify-center items-center py-12">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
    </div>

    <div v-else>
      <!-- Stats cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div
          v-for="stat in dashboardStats"
          :key="stat.name"
          class="card"
        >
          <div class="card-body">
            <div class="flex items-center">
              <div :class="['flex-shrink-0 p-3 rounded-lg', stat.color]">
                <component :is="stat.icon" class="h-6 w-6" />
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">
                    {{ stat.name }}
                  </dt>
                  <dd class="text-2xl font-bold text-gray-900">
                    {{ stat.value }}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Recent projects -->
      <div class="card">
        <div class="card-header">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-medium text-gray-900">
              Recent Projects
            </h2>
            <router-link
              to="/projects"
              class="text-sm text-primary-600 hover:text-primary-500"
            >
              View all
            </router-link>
          </div>
        </div>
        <div class="card-body p-0">
          <div v-if="projects.length === 0" class="p-6 text-center text-gray-500">
            No projects found
          </div>
          <ul v-else class="divide-y divide-gray-200">
            <li
              v-for="project in projects.slice(0, 5)"
              :key="project.id"
              class="p-6 hover:bg-gray-50 transition-colors"
            >
              <div class="flex items-center justify-between">
                <div class="flex items-center">
                  <div class="flex-shrink-0">
                    <FolderIcon class="h-10 w-10 text-gray-400" />
                  </div>
                  <div class="ml-4">
                    <div class="flex items-center">
                      <p class="text-sm font-medium text-gray-900">
                        {{ project.name }}
                      </p>
                      <span
                        :class="[
                          'ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                          getProjectStatusColor(project.status)
                        ]"
                      >
                        {{ project.status.replace('_', ' ') }}
                      </span>
                    </div>
                    <p class="text-sm text-gray-500">
                      {{ project.description }}
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                      Budget: ${{ project.total_budget?.toLocaleString() || 0 }}
                      • Progress: {{ project.progress_percentage || 0 }}%
                    </p>
                  </div>
                </div>
                <div class="flex-shrink-0">
                  <router-link
                    :to="`/projects/${project.id}`"
                    class="text-primary-600 hover:text-primary-500 text-sm font-medium"
                  >
                    View →
                  </router-link>
                </div>
              </div>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>