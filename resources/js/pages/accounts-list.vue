<template>
  <div>
    <VTabs
      v-model="currentTab"
      class="v-tabs-pill"
      align-tabs="center"
    >
      <VTab>مشتري</VTab>
      <VTab>خریدار</VTab>
      <VTab>کمیشنکار</VTab>
      <VTab>شریکان</VTab>
      <VTab>کارمندان</VTab>
    </VTabs>
    <VCard class="mt-5">
      <VCardText>
        <VWindow v-model="currentTab">
          <VWindowItem> <CustomerList /> </VWindowItem>
          <VWindowItem> <SupplierList /> </VWindowItem>
          <VWindowItem> <CommissionerList /> </VWindowItem>
          <VWindowItem> <ShareHolderList /> </VWindowItem>
          <VWindowItem> <EmployeeList /> </VWindowItem>
        </VWindow>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import CommissionerList from '@/components/accounts/CommissionerList.vue'
import CustomerList from '@/components/accounts/CustomerList.vue'
import EmployeeList from '@/components/accounts/EmployeeList.vue'
import ShareHolderList from '@/components/accounts/ShareHolderList.vue'
import SupplierList from '@/components/accounts/SupplierList.vue'
import { ref } from 'vue'

const currentTab = ref(0)
</script>
