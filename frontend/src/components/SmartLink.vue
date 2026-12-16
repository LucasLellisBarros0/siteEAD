<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ href?: string }>()
// Caminhos internos ("/manuals") navegam pelo roteador; âncoras, tel:, mailto: e externos são <a> comuns.
const internal = computed(() => !!props.href && props.href.startsWith('/') && !props.href.startsWith('//'))
</script>

<template>
  <RouterLink v-if="internal" :to="href!"><slot /></RouterLink>
  <a v-else :href="href || '#'"><slot /></a>
</template>
