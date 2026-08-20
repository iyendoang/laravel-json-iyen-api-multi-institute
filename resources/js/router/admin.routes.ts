import type { RouteRecordRaw } from 'vue-router'
import {
  LayoutDashboard,
  Users,
  Shield,
  Key,
  Settings,
  User,
  CalendarDays,
  GraduationCap,
  School,
  UserCircle
} from 'lucide-vue-next'

export const adminRoutes: RouteRecordRaw[] = [
  // ============================================
  // DASHBOARD
  // ============================================
  {
    path: '',
    name: 'dashboard',
    component: () => import('@/views/admin/DashboardView.vue'),
    meta: {
      title: 'Dashboard',
      requiresAuth: true,
      layout: 'AppLayout',
      icon: LayoutDashboard,
      menuGroup: 'Main',
      menuOrder: 1,
      exact: true
    }
  },

  // ============================================
  // USER MANAGEMENT (Khusus Super Admin)
  // ============================================
  {
    path: 'users',
    name: 'users',
    component: () => import('@/views/admin/users/UserListView.vue'),
    meta: {
      title: 'Users',
      requiresAuth: true,
      permission: 'view-users',
      layout: 'AppLayout',
      icon: Users,
      menuGroup: 'management',
      menuParent: 'user-management',
      menuOrder: 1
    }
  },
  {
    path: 'users/create',
    name: 'users-create',
    component: () => import('@/views/admin/users/UserCreateView.vue'),
    meta: {
      title: 'Tambah User',
      requiresAuth: true,
      permission: 'create-users',
      role: 'super-admin', // 🔥 Khusus super-admin
      layout: 'AppLayout',
      hidden: true,
      menuParent: 'user-management'
    }
  },
  {
    path: 'users/:id/edit',
    name: 'users-edit',
    component: () => import('@/views/admin/users/UserEditView.vue'),
    meta: {
      title: 'Edit User',
      requiresAuth: true,
      permission: 'edit-users',
      role: 'super-admin', // 🔥 Khusus super-admin
      layout: 'AppLayout',
      hidden: true,
      menuParent: 'user-management'
    }
  },

  // ============================================
  // ROLE MANAGEMENT (Khusus Super Admin)
  // ============================================
  {
    path: 'roles',
    name: 'roles',
    component: () => import('@/views/admin/roles/RoleListView.vue'),
    meta: {
      title: 'Roles',
      requiresAuth: true,
      permission: 'view-roles',
      role: 'super-admin', // 🔥 Khusus super-admin
      layout: 'AppLayout',
      icon: Shield,
      menuGroup: 'management',
      menuParent: 'user-management',
      menuOrder: 2
    }
  },

  // ============================================
  // PERMISSION MANAGEMENT (Khusus Super Admin)
  // ============================================
  {
    path: 'permissions',
    name: 'permissions',
    component: () => import('@/views/admin/permissions/PermissionListView.vue'),
    meta: {
      title: 'Permissions',
      requiresAuth: true,
      permission: 'view-permissions',
      role: 'super-admin', // 🔥 Khusus super-admin
      layout: 'AppLayout',
      icon: Key,
      menuGroup: 'management',
      menuParent: 'user-management',
      menuOrder: 3
    }
  },

  // ============================================
  // ACADEMIC YEAR (Khusus Super Admin untuk CRUD)
  // ============================================
  {
    path: 'academic-years',
    name: 'academic-years',
    component: () => import('@/views/admin/academic-years/AcademicYearListView.vue'),
    meta: {
      title: 'Tahun Akademik',
      requiresAuth: true,
      permission: 'view-academic-years',
      layout: 'AppLayout',
      icon: CalendarDays,
      menuGroup: 'master-data',
      menuParent: 'master-data',
      menuOrder: 1
    }
  },

  // ============================================
  // INSTITUTION LEVELS (Khusus Super Admin)
  // ============================================
  {
    path: 'institution-levels',
    name: 'institution-levels',
    component: () => import('@/views/admin/institution-levels/InstitutionLevelListView.vue'),
    meta: {
      title: 'Jenjang Lembaga',
      requiresAuth: true,
      role: 'super-admin', // 🔥 Khusus super-admin
      permission: 'view-institution-levels',
      layout: 'AppLayout',
      icon: GraduationCap,
      menuGroup: 'master-data',
      menuParent: 'master-data',
      menuOrder: 2
    }
  },

  // ============================================
  // INSTITUTIONS (Admin & Super Admin)
  // ============================================
  {
    path: 'institutions',
    name: 'institutions',
    component: () => import('@/views/admin/institutions/InstitutionListView.vue'),
    meta: {
      title: 'Institusi',
      requiresAuth: true,
      permission: 'view-institutions',
      layout: 'AppLayout',
      icon: School,
      menuGroup: 'master-data',
      menuParent: 'master-data',
      menuOrder: 3
    }
  },
  {
    path: 'institutions/create',
    name: 'institutions-create',
    component: () => import('@/views/admin/institutions/InstitutionCreateView.vue'),
    meta: {
      title: 'Tambah Institusi',
      requiresAuth: true,
      permission: 'create-institutions',
      layout: 'AppLayout',
      hidden: true,
      menuParent: 'master-data'
    }
  },
  {
    path: 'institutions/:npsn/edit',
    name: 'institutions-edit',
    component: () => import('@/views/admin/institutions/InstitutionEditView.vue'),
    meta: {
      title: 'Edit Institusi',
      requiresAuth: true,
      permission: 'edit-institutions',
      layout: 'AppLayout',
      hidden: true,
      menuParent: 'master-data'
    }
  },

  // ============================================
  // INSTITUTION HEADMASTERS (Admin & Super Admin)
  // ============================================
  {
    path: 'institution-headmasters',
    name: 'institution-headmasters',
    component: () =>
      import('@/views/admin/institution-headmasters/InstitutionHeadmasterListView.vue'),
    meta: {
      title: 'Kepala Sekolah',
      requiresAuth: true,
      permission: 'view-institution-headmasters',
      layout: 'AppLayout',
      icon: UserCircle,
      menuGroup: 'master-data',
      menuParent: 'master-data',
      menuOrder: 4
    }
  },

  // ============================================
  // PROFILE
  // ============================================
  {
    path: 'profile',
    name: 'profile',
    component: () => import('@/views/admin/ProfileView.vue'),
    meta: {
      title: 'Profile',
      requiresAuth: true,
      layout: 'AppLayout',
      icon: User,
      menuGroup: 'System',
      menuOrder: 99,
      exact: true
    }
  },

  // ============================================
  // SETTINGS (Khusus Super Admin)
  // ============================================
  {
    path: 'settings',
    name: 'settings',
    component: () => import('@/views/admin/settings/SettingView.vue'),
    meta: {
      title: 'Settings',
      requiresAuth: true,
      role: 'super-admin', // 🔥 Khusus super-admin
      layout: 'AppLayout',
      icon: Settings,
      menuGroup: 'System',
      menuOrder: 100,
      exact: true
    }
  }
]
