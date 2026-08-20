<template>
  <div class="animate-in fade-in zoom-in-95 mx-auto w-full max-w-[380px] space-y-6 duration-300">
    <!-- Header Brand & Back to Home -->
    <div class="space-y-4 text-center">
      <router-link
        to="/"
        class="text-muted-foreground hover:text-foreground inline-flex items-center gap-1.5 text-xs transition-colors"
      >
        <ArrowLeft class="h-3.5 w-3.5" />
        Kembali ke Halaman Depan
      </router-link>

      <div class="flex flex-col items-center justify-center gap-2">
        <router-link to="/" class="group">
          <div
            class="border-primary/20 bg-primary/10 flex h-12 w-12 items-center justify-center rounded-2xl border p-2 shadow-xs transition-transform group-hover:scale-105"
          >
            <img
              v-if="settingStore.appLogo"
              :src="settingStore.appLogo"
              :alt="settingStore.appName"
              class="h-full w-full object-contain"
            />
            <ShieldCheck v-else class="text-primary h-6 w-6" />
          </div>
        </router-link>

        <div>
          <h1 class="text-foreground text-xl font-bold tracking-tight">
            {{ settingStore.appName }}
          </h1>
          <p class="text-muted-foreground text-xs">
            {{
              settingStore.companyInfo.tagline ||
              settingStore.appSlogan ||
              'Enterprise System Portal'
            }}
          </p>
        </div>
      </div>
    </div>

    <!-- Login Card -->
    <Card class="border-border/60 bg-card/80 shadow-md backdrop-blur-md">
      <CardHeader class="space-y-1 pb-4">
        <CardTitle class="text-foreground text-base font-semibold">Masuk ke Akun</CardTitle>
        <CardDescription class="text-xs">
          Masukkan email dan password terdaftar untuk mengakses dashboard.
        </CardDescription>
      </CardHeader>

      <form @submit="onSubmit">
        <CardContent class="space-y-4">
          <!-- Backend Error Banner -->
          <div
            v-if="auth.error"
            class="border-destructive/20 bg-destructive/10 text-destructive flex items-start gap-2.5 rounded-lg border p-3 text-xs"
          >
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
            <span>{{ auth.error }}</span>
          </div>

          <!-- Email Input -->
          <FormField v-slot="{ componentField }" name="email">
            <FormItem class="space-y-1.5">
              <FormLabel class="text-xs font-medium opacity-90">Email</FormLabel>
              <FormControl>
                <div class="relative">
                  <Mail class="text-muted-foreground/50 absolute top-2.5 left-3 h-4 w-4" />
                  <Input
                    v-bind="componentField"
                    type="email"
                    placeholder="nama@perusahaan.com"
                    class="bg-background/50 focus:bg-background h-9 pl-9 text-xs transition-all"
                    :class="
                      emailError
                        ? 'border-destructive focus-visible:ring-destructive/20'
                        : 'border-border/60'
                    "
                    :disabled="auth.loading"
                  />
                </div>
              </FormControl>
              <FormMessage class="text-destructive text-[11px]" />
            </FormItem>
          </FormField>

          <!-- Password Input -->
          <FormField v-slot="{ componentField }" name="password">
            <FormItem class="space-y-1.5">
              <div class="flex items-center justify-between">
                <FormLabel class="text-xs font-medium opacity-90">Password</FormLabel>
              </div>
              <FormControl>
                <div class="relative">
                  <Lock class="text-muted-foreground/50 absolute top-2.5 left-3 h-4 w-4" />
                  <Input
                    v-bind="componentField"
                    :type="showPassword ? 'text' : 'password'"
                    placeholder="••••••••"
                    class="bg-background/50 focus:bg-background h-9 px-9 text-xs transition-all"
                    :class="
                      passwordError
                        ? 'border-destructive focus-visible:ring-destructive/20'
                        : 'border-border/60'
                    "
                    :disabled="auth.loading"
                  />
                  <button
                    type="button"
                    tabindex="-1"
                    class="text-muted-foreground/50 hover:text-foreground absolute top-2.5 right-3 transition-colors"
                    @click="showPassword = !showPassword"
                  >
                    <Eye v-if="!showPassword" class="h-4 w-4" />
                    <EyeOff v-else class="h-4 w-4" />
                  </button>
                </div>
              </FormControl>
              <FormMessage class="text-destructive text-[11px]" />
            </FormItem>
          </FormField>
        </CardContent>

        <CardFooter class="flex flex-col gap-4 pt-6 pb-6">
          <Button
            type="submit"
            class="h-9 w-full text-xs font-semibold shadow-sm transition-all active:scale-[0.98]"
            :disabled="auth.loading"
          >
            <Loader2 v-if="auth.loading" class="mr-2 h-3.5 w-3.5 animate-spin" />
            {{ auth.loading ? 'Memverifikasi...' : 'Masuk Sekarang' }}
          </Button>

          <p class="text-muted-foreground text-center text-xs">
            Belum memiliki akun?
            <router-link to="/register" class="text-primary font-semibold hover:underline">
              Daftar di sini
            </router-link>
          </p>
        </CardFooter>
      </form>
    </Card>

    <!-- Footer Simple Copyright -->
    <p class="text-muted-foreground/70 text-center text-[11px]">
      {{ settingStore.footerText }}
    </p>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useForm, useField } from 'vee-validate'
import { toTypedSchema } from '@vee-validate/zod'
import * as z from 'zod'

import { useAuthStore } from '@/stores/auth-store'
import { useSettingStore } from '@/stores/setting-store'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle
} from '@/components/ui/card'
import { FormControl, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import {
  Eye,
  EyeOff,
  Loader2,
  Lock,
  Mail,
  ShieldCheck,
  ArrowLeft,
  AlertCircle
} from 'lucide-vue-next'
import type { LoginCredentials } from '@/types'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const settingStore = useSettingStore()
const showPassword = ref(false)

const formSchema = toTypedSchema(
  z.object({
    email: z.string().min(1, 'Email wajib diisi').email('Format email tidak valid'),
    password: z.string().min(8, 'Password minimal 8 karakter')
  })
)

const form = useForm({
  validationSchema: formSchema,
  initialValues: {
    email: '',
    password: ''
  }
})

const { errorMessage: emailError } = useField('email')
const { errorMessage: passwordError } = useField('password')

const onSubmit = form.handleSubmit(async (values: LoginCredentials) => {
  try {
    const success = await auth.login(values)

    if (success) {
      // Cek context dari login response
      const context = auth.loginContext

      // Super-admin: langsung ke admin
      if (auth.isSuperAdmin) {
        await router.push('/admin')
        return
      }

      // Perlu pilih context (> 1 lembaga)
      if (context?.need_select_context) {
        await router.push('/select-context')
        return
      }

      // 0 lembaga
      if (context?.institution_count === 0) {
        alert(context.message || 'Anda belum memiliki lembaga. Hubungi administrator.')
        return
      }

      // 1 lembaga: sudah auto set, langsung ke admin
      const redirect = route.query.redirect as string
      await router.push(redirect || '/admin')
    }
  } catch (error: any) {
    console.error('Login error:', error)
  }
})
</script>
