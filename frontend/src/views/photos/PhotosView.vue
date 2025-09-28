<template>
  <div class="max-w-6xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-2xl font-bold text-gray-900">Photos</h1>
      <div class="flex space-x-3">
        <button
          @click="openUploadModal"
          class="btn-primary"
        >
          <PlusIcon class="h-4 w-4 mr-2" />
          Upload Photos
        </button>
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
              placeholder="Search photos..."
              class="input-field pl-10"
            />
          </div>
        </div>
        
        <select v-model="selectedProject" class="input-field min-w-48">
          <option value="">All Projects</option>
          <option v-for="project in projects" :key="project.id" :value="project.id">
            {{ project.name }}
          </option>
        </select>
        
        <select v-model="selectedCategory" class="input-field min-w-32">
          <option value="">All Categories</option>
          <option value="progress">Progress</option>
          <option value="materials">Materials</option>
          <option value="issues">Issues</option>
          <option value="completion">Completion</option>
          <option value="other">Other</option>
        </select>
        
        <select v-model="sortBy" class="input-field min-w-32">
          <option value="date_desc">Newest First</option>
          <option value="date_asc">Oldest First</option>
          <option value="project">By Project</option>
        </select>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center items-center h-32">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
    </div>

    <!-- Photos Grid -->
    <div v-else class="space-y-6">
      <div v-for="group in groupedPhotos" :key="group.key" class="bg-white rounded-lg shadow-sm p-6">
        <h3 class="text-lg font-medium text-gray-900 mb-4">{{ group.title }}</h3>
        
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
          <div
            v-for="photo in group.photos"
            :key="photo.id"
            class="relative group cursor-pointer rounded-lg overflow-hidden bg-gray-100 aspect-square"
            @click="openPhotoModal(photo)"
          >
            <img
              :src="photo.thumbnail_path || photo.path"
              :alt="photo.description"
              class="w-full h-full object-cover"
              loading="lazy"
            >
            
            <!-- Overlay -->
            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-opacity flex items-center justify-center">
              <div class="text-white opacity-0 group-hover:opacity-100 transition-opacity text-center p-2">
                <CameraIcon class="h-6 w-6 mx-auto mb-1" />
                <p class="text-xs truncate">{{ photo.description || 'View photo' }}</p>
              </div>
            </div>

            <!-- Category Badge -->
            <div class="absolute top-2 left-2">
              <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-black bg-opacity-50 text-white">
                {{ photo.category || 'other' }}
              </span>
            </div>

            <!-- Date -->
            <div class="absolute bottom-2 right-2">
              <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-black bg-opacity-50 text-white">
                {{ formatDate(photo.created_at) }}
              </span>
            </div>
          </div>
        </div>
        
        <div v-if="group.photos.length === 0" class="text-center py-8 text-gray-500">
          No photos in this category.
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="filteredPhotos.length === 0" class="text-center py-12 text-gray-500">
        <CameraIcon class="h-12 w-12 mx-auto text-gray-300 mb-4" />
        <p class="text-lg">No photos found</p>
        <p class="text-sm">
          {{ searchTerm || selectedProject || selectedCategory ? 'Try adjusting your filters' : 'Upload your first photo to get started' }}
        </p>
      </div>
    </div>

    <!-- Photo Modal -->
    <div
      v-if="selectedPhoto"
      class="fixed inset-0 bg-black bg-opacity-75 flex items-center justify-center z-50"
      @click="closePhotoModal"
    >
      <div class="max-w-4xl max-h-full p-4" @click.stop>
        <div class="bg-white rounded-lg overflow-hidden">
          <div class="flex justify-between items-center p-4 border-b">
            <div>
              <h3 class="text-lg font-medium text-gray-900">
                {{ selectedPhoto.description || 'Photo' }}
              </h3>
              <p class="text-sm text-gray-500">
                {{ selectedPhoto.project?.name }} • {{ formatDate(selectedPhoto.created_at) }}
              </p>
            </div>
            <button
              @click="closePhotoModal"
              class="text-gray-400 hover:text-gray-600"
            >
              <XMarkIcon class="h-6 w-6" />
            </button>
          </div>
          
          <div class="p-4">
            <img
              :src="selectedPhoto.path"
              :alt="selectedPhoto.description"
              class="max-w-full max-h-96 mx-auto"
            >
          </div>
          
          <div class="flex justify-end space-x-3 p-4 border-t bg-gray-50">
            <button
              @click="downloadPhoto(selectedPhoto)"
              class="btn-secondary"
            >
              Download
            </button>
            <button
              v-if="canEdit"
              @click="editPhoto(selectedPhoto)"
              class="btn-primary"
            >
              Edit
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Upload Modal -->
    <div
      v-if="showUploadModal"
      class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50"
    >
      <div class="bg-white rounded-lg max-w-md w-full mx-4" @click.stop>
        <div class="flex justify-between items-center p-4 border-b">
          <h3 class="text-lg font-medium text-gray-900">Upload Photos</h3>
          <button
            @click="closeUploadModal"
            class="text-gray-400 hover:text-gray-600"
          >
            <XMarkIcon class="h-6 w-6" />
          </button>
        </div>
        
        <div class="p-4">
          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Select Project
              </label>
              <select v-model="uploadForm.project_id" class="input-field" required>
                <option value="">Choose a project...</option>
                <option v-for="project in projects" :key="project.id" :value="project.id">
                  {{ project.name }}
                </option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Category
              </label>
              <select v-model="uploadForm.category" class="input-field">
                <option value="progress">Progress</option>
                <option value="materials">Materials</option>
                <option value="issues">Issues</option>
                <option value="completion">Completion</option>
                <option value="other">Other</option>
              </select>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Description
              </label>
              <textarea
                v-model="uploadForm.description"
                class="input-field"
                rows="3"
                placeholder="Add a description..."
              ></textarea>
            </div>
            
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                Photos
              </label>
              <input
                type="file"
                multiple
                accept="image/*"
                @change="handleFileSelect"
                class="input-field"
              >
            </div>
          </div>
        </div>
        
        <div class="flex justify-end space-x-3 p-4 border-t bg-gray-50">
          <button
            @click="closeUploadModal"
            class="btn-secondary"
          >
            Cancel
          </button>
          <button
            @click="uploadPhotos"
            :disabled="!uploadForm.project_id || uploadForm.files.length === 0"
            class="btn-primary"
          >
            Upload
          </button>
        </div>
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
  CameraIcon,
  XMarkIcon
} from '@heroicons/vue/24/outline'

const authStore = useAuthStore()
const loading = ref(true)
const photos = ref([])
const projects = ref([])
const searchTerm = ref('')
const selectedProject = ref('')
const selectedCategory = ref('')
const sortBy = ref('date_desc')
const selectedPhoto = ref(null)
const showUploadModal = ref(false)

const uploadForm = ref({
  project_id: '',
  category: 'progress',
  description: '',
  files: []
})

const canEdit = computed(() => {
  return authStore.user?.role === 'manager' || authStore.user?.role === 'worker'
})

const filteredPhotos = computed(() => {
  let filtered = photos.value

  if (searchTerm.value) {
    const term = searchTerm.value.toLowerCase()
    filtered = filtered.filter(photo =>
      photo.description?.toLowerCase().includes(term) ||
      photo.project?.name.toLowerCase().includes(term) ||
      photo.category?.toLowerCase().includes(term)
    )
  }

  if (selectedProject.value) {
    filtered = filtered.filter(photo => photo.project_id == selectedProject.value)
  }

  if (selectedCategory.value) {
    filtered = filtered.filter(photo => photo.category === selectedCategory.value)
  }

  // Sort photos
  filtered.sort((a, b) => {
    switch (sortBy.value) {
      case 'date_asc':
        return new Date(a.created_at) - new Date(b.created_at)
      case 'date_desc':
        return new Date(b.created_at) - new Date(a.created_at)
      case 'project':
        return a.project.name.localeCompare(b.project.name)
      default:
        return new Date(b.created_at) - new Date(a.created_at)
    }
  })

  return filtered
})

const groupedPhotos = computed(() => {
  if (sortBy.value === 'project') {
    const grouped = {}
    filteredPhotos.value.forEach(photo => {
      const projectName = photo.project.name
      if (!grouped[projectName]) {
        grouped[projectName] = []
      }
      grouped[projectName].push(photo)
    })
    
    return Object.entries(grouped).map(([projectName, photos]) => ({
      key: projectName,
      title: projectName,
      photos
    }))
  } else {
    // Group by date
    const grouped = {}
    filteredPhotos.value.forEach(photo => {
      const date = new Date(photo.created_at).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
      })
      if (!grouped[date]) {
        grouped[date] = []
      }
      grouped[date].push(photo)
    })
    
    return Object.entries(grouped).map(([date, photos]) => ({
      key: date,
      title: date,
      photos
    }))
  }
})

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric'
  })
}

const fetchPhotos = async () => {
  try {
    loading.value = true
    const response = await api.get('/api/photos')
    photos.value = response.data
  } catch (error) {
    console.error('Error fetching photos:', error)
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

const openPhotoModal = (photo) => {
  selectedPhoto.value = photo
}

const closePhotoModal = () => {
  selectedPhoto.value = null
}

const openUploadModal = () => {
  showUploadModal.value = true
}

const closeUploadModal = () => {
  showUploadModal.value = false
  uploadForm.value = {
    project_id: '',
    category: 'progress',
    description: '',
    files: []
  }
}

const handleFileSelect = (event) => {
  uploadForm.value.files = Array.from(event.target.files)
}

const uploadPhotos = async () => {
  try {
    const formData = new FormData()
    formData.append('project_id', uploadForm.value.project_id)
    formData.append('category', uploadForm.value.category)
    formData.append('description', uploadForm.value.description)
    
    uploadForm.value.files.forEach((file, index) => {
      formData.append(`photos[${index}]`, file)
    })
    
    await api.post('/api/photos', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    
    closeUploadModal()
    await fetchPhotos()
  } catch (error) {
    console.error('Error uploading photos:', error)
  }
}

const downloadPhoto = (photo) => {
  const link = document.createElement('a')
  link.href = photo.path
  link.download = `photo-${photo.id}.jpg`
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
}

const editPhoto = (photo) => {
  // Implement photo editing functionality
  console.log('Edit photo:', photo)
}

onMounted(async () => {
  await Promise.all([
    fetchPhotos(),
    fetchProjects()
  ])
})
</script>