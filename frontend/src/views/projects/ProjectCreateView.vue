<template>
  <div class="max-w-4xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Create New Project</h1>
      <router-link
        to="/projects"
        class="btn-secondary"
      >
        Cancel
      </router-link>
    </div>

    <form @submit.prevent="createProject" class="bg-white rounded-lg shadow-sm p-6">
      <div class="space-y-6">
        <!-- Basic Information -->
        <div>
          <h2 class="text-lg font-medium text-gray-900 mb-4">Basic Information</h2>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Project Name *
              </label>
              <input
                v-model="form.name"
                type="text"
                class="input-field"
                required
              />
            </div>
            
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Description
              </label>
              <textarea
                v-model="form.description"
                class="input-field"
                rows="3"
                placeholder="Describe the project..."
              ></textarea>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Client *
              </label>
              <select
                v-model="form.client_id"
                class="input-field"
                required
              >
                <option value="">Select a client...</option>
                <option v-for="client in clients" :key="client.id" :value="client.id">
                  {{ client.name }} ({{ client.email }})
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Status
              </label>
              <select
                v-model="form.status"
                class="input-field"
              >
                <option value="planning">Planning</option>
                <option value="in_progress">In Progress</option>
                <option value="on_hold">On Hold</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
            </div>
          </div>
        </div>
        
        <!-- Financial Information -->
        <div>
          <h2 class="text-lg font-medium text-gray-900 mb-4">Financial Information</h2>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Budget
              </label>
              <div class="relative">
                <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500">$</span>
                <input
                  v-model="form.budget"
                  type="number"
                  step="0.01"
                  class="input-field pl-8"
                  placeholder="0.00"
                />
              </div>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Estimated Hours
              </label>
              <input
                v-model="form.estimated_hours"
                type="number"
                class="input-field"
                placeholder="0"
              />
            </div>
          </div>
        </div>
        
        <!-- Timeline -->
        <div>
          <h2 class="text-lg font-medium text-gray-900 mb-4">Timeline</h2>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Start Date
              </label>
              <input
                v-model="form.start_date"
                type="date"
                class="input-field"
              />
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                End Date
              </label>
              <input
                v-model="form.end_date"
                type="date"
                class="input-field"
              />
            </div>
          </div>
        </div>
        
        <!-- Location -->
        <div>
          <h2 class="text-lg font-medium text-gray-900 mb-4">Location</h2>
          
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Address
              </label>
              <input
                v-model="form.address"
                type="text"
                class="input-field"
                placeholder="Project address..."
              />
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  City
                </label>
                <input
                  v-model="form.city"
                  type="text"
                  class="input-field"
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  State
                </label>
                <input
                  v-model="form.state"
                  type="text"
                  class="input-field"
                />
              </div>
              
              <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                  ZIP Code
                </label>
                <input
                  v-model="form.zip_code"
                  type="text"
                  class="input-field"
                />
              </div>
            </div>
          </div>
        </div>
        
        <!-- Submit -->
        <div class="flex justify-end space-x-3 pt-6 border-t">
          <router-link
            to="/projects"
            class="btn-secondary"
          >
            Cancel
          </router-link>
          <button
            type="submit"
            :disabled="!form.name || !form.client_id"
            class="btn-primary"
          >
            Create Project
          </button>
        </div>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()
const clients = ref([])

const form = ref({
  name: '',
  description: '',
  client_id: '',
  status: 'planning',
  budget: '',
  estimated_hours: '',
  start_date: '',
  end_date: '',
  address: '',
  city: '',
  state: '',
  zip_code: ''
})

const fetchClients = async () => {
  try {
    const response = await api.get('/api/users?role=client')
    clients.value = response.data
  } catch (error) {
    console.error('Error fetching clients:', error)
  }
}

const createProject = async () => {
  try {
    // Clean up form data
    const projectData = { ...form.value }
    if (projectData.budget) projectData.budget = parseFloat(projectData.budget)
    if (projectData.estimated_hours) projectData.estimated_hours = parseInt(projectData.estimated_hours)
    
    const response = await api.post('/api/projects', projectData)
    router.push(`/projects/${response.data.id}`)
  } catch (error) {
    console.error('Error creating project:', error)
    alert('Error creating project')
  }
}

onMounted(() => {
  fetchClients()
})
</script>