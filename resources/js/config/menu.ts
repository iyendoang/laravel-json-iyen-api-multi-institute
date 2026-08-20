import type { MenuGroup } from '@/types/menu'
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

export const appMenuGroups: MenuGroup[] = [
  // ============================================
  // MAIN
  // ============================================
  {
    heading: 'Main',
    items: [
      {
        type: 'item',
        title: 'Dashboard',
        icon: LayoutDashboard,
        routeName: 'dashboard',
        exact: true
      }
    ]
  },

  // ============================================
  // MANAGEMENT (Khusus Super Admin)
  // ============================================
  {
    heading: 'Management',
    items: [
      {
        type: 'group',
        title: 'User Management',
        icon: Users,
        roles: ['super-admin'], // 🔥 Khusus super-admin
        defaultOpen: true,
        children: [
          {
            type: 'item',
            title: 'Users',
            routeName: 'users',
            permissions: ['view-users'],
            roles: ['super-admin'], // 🔥 Khusus super-admin
            activeRules: ['users', 'users-create', 'users-edit']
          },
          {
            type: 'item',
            title: 'Roles',
            routeName: 'roles',
            permissions: ['view-roles'],
            roles: ['super-admin'], // 🔥 Khusus super-admin
            activeRules: ['roles', 'roles-create', 'roles-edit']
          },
          {
            type: 'item',
            title: 'Permissions',
            routeName: 'permissions',
            permissions: ['view-permissions'],
            roles: ['super-admin'], // 🔥 Khusus super-admin
            activeRules: ['permissions', 'permissions-create', 'permissions-edit']
          }
        ]
      }
    ]
  },

  // ============================================
  // MASTER DATA
  // ============================================
  {
    heading: 'Master Data',
    items: [
      {
        type: 'group',
        title: 'Master Data',
        icon: CalendarDays,
        defaultOpen: true,
        children: [
          {
            type: 'item',
            title: 'Tahun Akademik',
            routeName: 'academic-years',
            permissions: ['view-academic-years'],
            activeRules: ['academic-years']
          },
          {
            type: 'item',
            title: 'Jenjang Lembaga',
            routeName: 'institution-levels',
            roles: ['super-admin'], // 🔥 Khusus super-admin
            permissions: ['view-institution-levels'],
            activeRules: ['institution-levels']
          },
          {
            type: 'item',
            title: 'Institusi',
            routeName: 'institutions',
            permissions: ['view-institutions'],
            activeRules: ['institutions', 'institutions-create', 'institutions-edit']
          },
          {
            type: 'item',
            title: 'Kepala Sekolah',
            routeName: 'institution-headmasters',
            permissions: ['view-institution-headmasters'],
            activeRules: ['institution-headmasters']
          }
        ]
      }
    ]
  },

  // ============================================
  // SYSTEM
  // ============================================
  {
    heading: 'System',
    items: [
      {
        type: 'item',
        title: 'Profile',
        icon: User,
        routeName: 'profile',
        exact: true
      },
      {
        type: 'item',
        title: 'Settings',
        icon: Settings,
        routeName: 'settings',
        roles: ['super-admin'], // 🔥 Khusus super-admin
        exact: true
      }
    ]
  }
]
