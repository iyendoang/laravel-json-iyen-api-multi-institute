<!--resources/js/components/shared/input/switch-control.vue-->
<script setup lang="ts">
import { cn } from '@/lib/utils'
import { Label } from '@/components/ui/label'
import { Switch } from '@/components/ui/switch'

interface Props {
  modelValue: boolean
  label?: string
  error?: string
  hint?: string
  containerClass?: string
  disabled?: boolean
  /** Jika true, switch tampil tanpa border container */
  bare?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  label: '',
  error: '',
  hint: '',
  containerClass: '',
  disabled: false,
  bare: false
})

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
}>()

const handleUpdate = (value: boolean) => {
  emit('update:modelValue', value)
}
</script>

<template>
  <div :class="cn('flex flex-col gap-2', props.containerClass)">
    <!-- Bare mode: hanya switch tanpa container -->
    <div v-if="props.bare" class="flex items-center gap-2">
      <Switch
        :id="label"
        :disabled="disabled"
        :model-value="props.modelValue"
        @update:model-value="handleUpdate"
      />
      <Label v-if="label" :for="label" class="cursor-pointer text-sm font-medium">
        {{ label }}
      </Label>
      <p v-if="hint && !error" class="text-xs text-slate-500">
        {{ hint }}
      </p>
      <p v-if="error" class="text-destructive text-xs font-medium">
        {{ error }}
      </p>
    </div>

    <!-- Default mode: dengan container border -->
    <div
      v-else
      class="flex items-center justify-between rounded-lg border p-4 shadow-sm transition-colors hover:bg-slate-50/50"
    >
      <div class="space-y-0.5">
        <Label
          v-if="label"
          :for="label"
          class="cursor-pointer text-sm font-semibold text-slate-700"
        >
          {{ label }}
        </Label>

        <p v-if="hint && !error" class="text-[0.8rem] leading-snug text-slate-500">
          {{ hint }}
        </p>

        <p v-if="error" class="text-destructive animate-in fade-in text-[0.8rem] font-medium">
          {{ error }}
        </p>
      </div>

      <Switch
        :id="label"
        :disabled="disabled"
        :model-value="props.modelValue"
        @update:model-value="handleUpdate"
      />
    </div>
  </div>
</template>
