<template>
  <div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Edit User</h2>
        <p class="text-muted-foreground text-xs">Perbarui data user secara lengkap</p>
      </div>
      <Button variant="outline" size="sm" @click="router.push('/admin/users')">
        <ArrowLeft class="mr-1.5 h-3.5 w-3.5" />
        Kembali
      </Button>
    </div>

    <div v-if="loading" class="flex items-center justify-center py-12">
      <Loader2 class="h-6 w-6 animate-spin text-primary" />
      <span class="ml-2 text-sm text-muted-foreground">Memuat data user...</span>
    </div>

    <div v-else-if="errorMessage" class="text-center py-12">
      <p class="text-destructive text-sm">{{ errorMessage }}</p>
      <Button variant="outline" size="sm" class="mt-4" @click="router.push('/admin/users')">
        Kembali ke Users
      </Button>
    </div>

    <Card v-else class="border-border/40">
      <CardContent class="p-6">
        <FormUser :user="userData" @saved="handleSaved" @cancel="router.push('/admin/users')" />
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import {onMounted, ref} from 'vue'
import {useRoute, useRouter} from 'vue-router'
import {ArrowLeft, Loader2} from 'lucide-vue-next'
import {Button} from '@/components/ui/button'
import {Card, CardContent} from '@/components/ui/card'
import {userService} from '@/services/admin/user.service'
import type {User as UserType} from '@/types'
import FormUser from '@/components/app/FormUser.vue'

const route = useRoute()
const router = useRouter()

const loading = ref(true)
const errorMessage = ref<string | null>(null)
const userData = ref<UserType | null>(null)

onMounted(async () => {
  try {
    const userId = route.params.id as string
    userData.value = await userService.getUser(userId)

    if (!userData.value) {
      errorMessage.value = 'User tidak ditemukan.'
    }
  } catch (error: any) {
    errorMessage.value = error?.response?.data?.message || 'Gagal memuat data user.'
  } finally {
    loading.value = false
  }
})

const handleSaved = () => {
  router.push('/admin/users')
}
</script>