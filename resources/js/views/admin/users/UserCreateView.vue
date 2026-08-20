<template>
  <div class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Tambah User</h2>
        <p class="text-muted-foreground text-xs">Buat user baru untuk sistem</p>
      </div>
      <Button variant="outline" size="sm" @click="router.push('/admin/users')">
        <ArrowLeft class="mr-1.5 h-3.5 w-3.5" />
        Kembali
      </Button>
    </div>

    <Card class="border-border/40">
      <CardContent class="p-6">
        <FormUser @saved="handleSaved" @cancel="router.push('/admin/users')" />
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import {useRouter} from 'vue-router'
import {ArrowLeft} from 'lucide-vue-next'
import {Button} from '@/components/ui/button'
import {Card, CardContent} from '@/components/ui/card'
import FormUser from '@/components/app/FormUser.vue'

const router = useRouter()

const handleSaved = () => {
  router.push('/admin/users')
}
</script>