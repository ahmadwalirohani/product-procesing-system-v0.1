<template>
  <div class="d-flex gap-6">
    <VTabs
      v-model="currentTab"
      direction="vertical"
      class="v-tabs-pill"
    >
      <VTab>
        <VIcon
          start
          icon="tabler-user"
        />
        یوزران
      </VTab>
      <VTab>
        <VIcon
          start
          icon="tabler-cash"
        />
        اسعار
      </VTab>
      <VTab>
        <VIcon
          start
          icon="tabler-device-imac"
        />
        سیسټم معلومات
      </VTab>
      <VTab>
        <VIcon
          start
          icon="tabler-device-imac"
        />
        عوایدو او مصارفو کودونه
      </VTab>
      <VTab>
        <VIcon
          start
          icon="tabler-device-imac"
        />
        Backup history
      </VTab>
      <VTab>
        <VIcon
          start
          icon="tabler-device-imac"
        />
        واحدات 
      </VTab>
    </VTabs>
    <VCard
      min-height="600"
      width="90%"
    >
      <VWindow v-model="currentTab">
        <VWindowItem><UsersTabPanel /></VWindowItem>
        <VWindowItem><CurrenciesTabPanel /></VWindowItem>
        <VWindowItem><SystemInfoTabPanel /></VWindowItem>
        <VWindowItem><ExpenseIncomeCodeTabPanel /></VWindowItem>
        <VWindowItem><BackupTabPanel /></VWindowItem>
        <VWindowItem><UnitTabPanel /></VWindowItem>
      </VWindow>
    </VCard>
  </div>
</template>

<script setup>
import BackupTabPanel from '@/components/settings/BackupTabPanel.vue'
import CurrenciesTabPanel from '@/components/settings/CurrenciesTabPanel.vue'
import ExpenseIncomeCodeTabPanel from '@/components/settings/ExpenseIncomeCodeTabPanel.vue'
import SystemInfoTabPanel from '@/components/settings/SystemInfoTabPanel.vue'
import UnitTabPanel from '@/components/settings/UnitTabPanel.vue'
import UsersTabPanel from '@/components/settings/UsersTabPanel.vue'
import { ref } from 'vue'

const currentTab = ref('')

const TabNames = {
  0: 'یوزران',
  1: 'اسعار',
  2: 'سیسټم معلومات',
}
</script>
