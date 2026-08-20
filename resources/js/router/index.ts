import { createRouter, createWebHistory, RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth-store'
import { useSettingStore } from '@/stores/setting-store'
import { guestRoutes } from './guest.routes'
import { adminRoutes } from './admin.routes'

const routes: RouteRecordRaw[] = [
  {
    path: '/',
    meta: { layout: 'GuestLayout' },
    children: guestRoutes
  },
  {
    path: '/admin',
    meta: { requiresAuth: true, layout: 'AppLayout' },
    children: adminRoutes
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue'),
    meta: { title: '404 Not Found', layout: 'GuestLayout' }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0 }
  }
})

router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  const settingStore = useSettingStore()

  console.log('========================================')
  console.log('🔄 ROUTE GUARD')
  console.log('========================================')
  console.log('📍 From:', from.fullPath || 'N/A')
  console.log('📍 To:', to.fullPath)
  console.log('📍 To Name:', to.name)
  console.log('📍 To Path:', to.path)

  const appName = settingStore.appName || 'Laravel API'
  document.title = to.meta.title ? `${to.meta.title} - ${appName}` : appName

  const requiresAuth = to.matched.some((record) => record.meta.requiresAuth)
  const isGuestOnly = to.matched.some((record) => record.meta.guest)

  console.log('📋 requiresAuth:', requiresAuth)
  console.log('📋 isGuestOnly:', isGuestOnly)

  // ============================================
  // Protected Routes
  // ============================================
  if (requiresAuth) {
    const token = localStorage.getItem('token')

    console.log('🔑 Token:', token ? token.substring(0, 20) + '...' : 'TIDAK ADA')

    // Tidak ada token, redirect ke login
    if (!token) {
      console.log('❌ Tidak ada token → redirect ke login')
      next({ name: 'login', query: { redirect: to.fullPath } })
      return
    }

    // Token ada tapi user belum di-load
    if (!authStore.user) {
      console.log('👤 User belum di-load, fetch user...')
      const success = await authStore.fetchUser()
      console.log('👤 Fetch user result:', success ? 'SUKSES' : 'GAGAL')

      if (!success) {
        console.log('❌ Fetch user gagal → redirect ke login')
        authStore.clearAuth()
        next({ name: 'login', query: { redirect: to.fullPath } })
        return
      }
    }

    console.log('👤 User:', authStore.user?.name)
    console.log('👤 Role:', authStore.user?.role)
    console.log('👤 isSuperAdmin:', authStore.isSuperAdmin)

    // ============================================
    // 🔥 Cek Context (Institution & Academic Year)
    // ============================================
    const isSuperAdmin = authStore.isSuperAdmin
    const needSelectContext = authStore.loginContext?.need_select_context
    const hasActiveContext = !!authStore.activeInstitutionNpsn
    const institutionCount = authStore.user?.institutions?.length || 0

    console.log('🏫 needSelectContext:', needSelectContext)
    console.log('🏫 hasActiveContext:', hasActiveContext)
    console.log('🏫 institutionCount:', institutionCount)

    // Skip context check untuk super-admin
    if (!isSuperAdmin) {
      // Akses ke /admin/* tapi belum punya context
      if (to.path.startsWith('/admin') && !hasActiveContext) {
        console.log('🚫 Akses /admin tanpa context!')

        // 🔥 Fallback: Jika loginContext null tapi institutionCount > 1
        if ((needSelectContext || institutionCount > 1) && to.name !== 'select-context') {
          console.log('🔄 Perlu pilih context → redirect ke select-context')
          next({ name: 'select-context', query: { redirect: to.fullPath } })
          return
        }

        // Jika 1 lembaga, auto set
        if (institutionCount === 1 && authStore.user?.institutions) {
          console.log('✅ 1 lembaga → auto set context')
          const institution = authStore.user.institutions[0]
          authStore.setActiveInstitution(institution.npsn)
          console.log('✅ Set active institution:', institution.npsn)

          next()
          return
        }

        // Jika 0 lembaga
        if (institutionCount === 0) {
          console.log('❌ 0 lembaga → alert + logout')
          alert('Anda belum memiliki lembaga. Hubungi administrator.')
          authStore.clearAuth()
          next({ name: 'login' })
          return
        }
      }

      // Sudah pilih context tapi mencoba akses select-context lagi
      if (to.name === 'select-context' && hasActiveContext) {
        console.log('✅ Sudah punya context → redirect ke dashboard')
        next({ name: 'dashboard' })
        return
      }
    }
  }

  // ============================================
  // Guest Only Routes (Login, Register)
  // ============================================
  if (isGuestOnly && authStore.isAuthenticated) {
    console.log('👋 Guest route tapi sudah login')
    console.log('👋 isSuperAdmin:', authStore.isSuperAdmin)
    console.log('👋 needSelectContext:', authStore.loginContext?.need_select_context)
    console.log('👋 hasActiveContext:', !!authStore.activeInstitutionNpsn)

    // Jika sudah login, redirect sesuai kondisi
    if (authStore.isSuperAdmin) {
      console.log('🔄 Super-admin → redirect ke dashboard')
      next({ name: 'dashboard' })
      return
    }

    if (authStore.loginContext?.need_select_context && !authStore.activeInstitutionNpsn) {
      console.log('🔄 Perlu pilih context → redirect ke select-context')
      next({ name: 'select-context' })
      return
    }

    console.log('🔄 Sudah login → redirect ke dashboard')
    next({ name: 'dashboard' })
    return
  }

  // ============================================
  // Permission Check
  // ============================================
  if (to.meta.permission && !authStore.hasPermission(to.meta.permission as string)) {
    console.log('❌ Tidak punya permission:', to.meta.permission)
    next({ name: 'dashboard' })
    return
  }

  // ============================================
  // Role Check
  // ============================================
  if (to.meta.role && !authStore.hasRole(to.meta.role as string)) {
    console.log('❌ Tidak punya role:', to.meta.role)
    next({ name: 'dashboard' })
    return
  }

  console.log('✅ Lanjutkan navigasi')
  console.log('========================================')
  next()
})

export default router
