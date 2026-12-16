<script setup lang="ts">
import { useRoute } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'

const route = useRoute()
</script>

<template>
  <RouterView v-if="route.meta.admin" />
  <PublicLayout v-else>
    <RouterView />
  </PublicLayout>
</template>
