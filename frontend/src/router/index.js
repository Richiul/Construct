import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

// Import views
import LoginView from '@/views/auth/LoginView.vue'
import RegisterView from '@/views/auth/RegisterView.vue'
import DashboardView from '@/views/DashboardView.vue'
import ProjectsView from '@/views/projects/ProjectsView.vue'
import ProjectDetailView from '@/views/projects/ProjectDetailView.vue'
// import ProjectCreateView from '@/views/projects/ProjectCreateView.vue'
import QuotesView from '@/views/quotes/QuotesView.vue'
// import QuoteDetailView from '@/views/quotes/QuoteDetailView.vue'
import TasksView from '@/views/tasks/TasksView.vue'
// import TaskDetailView from '@/views/tasks/TaskDetailView.vue'
import ExpensesView from '@/views/expenses/ExpensesView.vue'
import PhotosView from '@/views/photos/PhotosView.vue'
// import ChangeOrdersView from '@/views/change-orders/ChangeOrdersView.vue'
// import ProfileView from '@/views/ProfileView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { requiresAuth: false, guestOnly: true }
    },
    {
      path: '/register',
      name: 'register',
      component: RegisterView,
      meta: { requiresAuth: false, guestOnly: true }
    },
    {
      path: '/',
      name: 'dashboard',
      component: DashboardView,
      meta: { requiresAuth: true }
    },
    {
      path: '/projects',
      name: 'projects',
      component: ProjectsView,
      meta: { requiresAuth: true }
    },
    {
      path: '/projects/:id',
      name: 'project-detail',
      component: ProjectDetailView,
      meta: { requiresAuth: true }
    },
    {
      path: '/quotes',
      name: 'quotes',
      component: QuotesView,
      meta: { requiresAuth: true }
    },
    {
      path: '/tasks',
      name: 'tasks',
      component: TasksView,
      meta: { requiresAuth: true }
    },
    {
      path: '/expenses',
      name: 'expenses',
      component: ExpensesView,
      meta: { requiresAuth: true }
    },
    {
      path: '/photos',
      name: 'photos',
      component: PhotosView,
      meta: { requiresAuth: true }
    }
  ]
})

// Navigation guard
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  
  // Initialize auth state if not already done
  if (!authStore.initialized) {
    await authStore.initializeAuth()
  }
  
  const requiresAuth = to.meta.requiresAuth
  const guestOnly = to.meta.guestOnly
  const roles = to.meta.roles
  
  if (requiresAuth && !authStore.isAuthenticated) {
    next('/login')
  } else if (guestOnly && authStore.isAuthenticated) {
    next('/')
  } else if (roles && !roles.includes(authStore.user?.role)) {
    next('/') // Redirect to dashboard if user doesn't have required role
  } else {
    next()
  }
})

export default router