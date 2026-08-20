<template>
  <div class="space-y-4">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold">Tambah Institusi</h2>
        <p class="text-muted-foreground text-xs">Buat data institusi pendidikan baru</p>
      </div>
      <Button variant="outline" size="sm" @click="router.push('/admin/institutions')">
        <ArrowLeft class="mr-1.5 h-3.5 w-3.5" />
        Kembali
      </Button>
    </div>

    <!-- Form -->
    <Card class="border-border/40">
      <CardContent class="p-6">
        <FormInstitution @saved="handleSaved" @cancel="router.push('/admin/institutions')" />
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { useRouter } from 'vue-router'
import { ArrowLeft } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import FormInstitution from '@/components/app/FormInstitution.vue'

const router = useRouter()

const handleSaved = () => {
  router.push('/admin/institutions')
}
</script>
