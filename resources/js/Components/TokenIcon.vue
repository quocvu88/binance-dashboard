<template>
  <div class="inline-flex items-center justify-center shrink-0 rounded-full overflow-hidden" :class="[sizeClasses]">
    <img 
      v-show="!imageError"
      :src="iconUrl" 
      @error="imageError = true" 
      class="w-full h-full object-contain"
      :alt="asset"
    />
    <div 
      v-show="imageError" 
      class="w-full h-full flex items-center justify-center bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300 font-medium"
      :class="[textClasses]"
    >
      {{ asset ? asset.charAt(0).toUpperCase() : '?' }}
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  asset: {
    type: String,
    required: true
  },
  size: {
    type: String,
    default: 'md' // sm, md, lg, xl
  }
});

const imageError = ref(false);

// Reset error state when asset changes
watch(() => props.asset, () => {
    imageError.value = false;
});

const iconUrl = computed(() => {
    if (!props.asset) return '';
    const symbol = props.asset.toLowerCase();
    // Use spothq repository for popular crypto icons
    return `https://raw.githubusercontent.com/spothq/cryptocurrency-icons/master/128/color/${symbol}.png`;
});

const sizeClasses = computed(() => {
    switch(props.size) {
        case 'sm': return 'w-5 h-5';
        case 'lg': return 'w-8 h-8';
        case 'xl': return 'w-10 h-10';
        case 'md': 
        default: return 'w-6 h-6';
    }
});

const textClasses = computed(() => {
    switch(props.size) {
        case 'sm': return 'text-[9px]';
        case 'lg': return 'text-sm';
        case 'xl': return 'text-base';
        case 'md': 
        default: return 'text-xs';
    }
});
</script>
