<template>
  <HorizontalNavLayout :nav-items="navItems">
    <!-- 👉 navbar -->
    <template #navbar>
      <span>My custom content</span>
    </template>

    <!-- Other content -->
  </HorizontalNavLayout>
</template>

<script>
import HorizontalNavLayout from '@/@layouts/components/HorizontalNavLayout.vue'

export default {
  components: {
    HorizontalNavLayout,
  },
  
}
</script>
