<template>
  <div>
    <VRow>
      <VCol
        cols="6"
        md="2"
        sm="12"
      >
        <VCard>
          <VCardItem>
            <VCardTitle> خریداري</VCardTitle>
            
            <template #append>
              <div class="mt-n4 me-n2">
                <VMenu location="start">
                  <template #activator="{ props }">
                    <IconBtn v-bind="props">
                      <VIcon icon="tabler-dots" />
                    </IconBtn>
                  </template>

                  <VList>
                    <VListItem
                      v-for="(item, index) in RangeList"
                      :key="index"
                    >
                      <VListItemTitle>
                        <VBtn
                          variant="flat"
                          :color="item.value == TotalAmounts.TotalPurchases.range? 'primary': 'dark' "
                          width="100"
                          @click="TotalAmounts.TotalPurchases.range = item.value ,LoadData('total_purchases','TotalPurchases',TotalAmounts.TotalPurchases.range)"
                        >
                          {{ item.title }}
                        </VBtn>
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>
            </template>
          </VCardItem>
          <VCardText>
            <VList class="card-list">
              <VListItem
                v-for="(currency,index) in TotalAmounts.TotalPurchases.data"
                :key="index"
              >
                <template #prepend>
                  <VAvatar
                    variant="tonal"
                    size="34"
                    rounded
                  >
                    {{ currency.symbol }}
                  </VAvatar>
                </template>
                <template #append>
                  <span class="text-primary">{{ new Intl.NumberFormat('ps-AF').format(currency.amount) }} {{ currency.symbol }}</span>
                </template>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>
    
      <VCol
        cols="6"
        md="2"
        sm="12"
      >
        <VCard>
          <VCardItem>
            <VCardTitle> داخلي فروش</VCardTitle>
            
            <template #append>
              <div class="mt-n4 me-n2">
                <VMenu location="start">
                  <template #activator="{ props }">
                    <IconBtn v-bind="props">
                      <VIcon icon="tabler-dots" />
                    </IconBtn>
                  </template>

                  <VList>
                    <VListItem
                      v-for="(item, index) in RangeList"
                      :key="index"
                    >
                      <VListItemTitle>
                        <VBtn
                          variant="flat"
                          :color="item.value == TotalAmounts.TotalInternalSales.range? 'primary': 'dark' "
                          width="100"
                          @click="TotalAmounts.TotalInternalSales.range = item.value ,LoadData('total_internal_sales','TotalInternalSales',TotalAmounts.TotalInternalSales.range)"
                        >
                          {{ item.title }}
                        </VBtn>
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>
            </template>
          </VCardItem>
          <VCardText>
            <VList class="card-list">
              <VListItem
                v-for="(currency,index) in TotalAmounts.TotalInternalSales.data"
                :key="index"
              >
                <template #prepend>
                  <VAvatar
                    variant="tonal"
                    size="34"
                    rounded
                  >
                    {{ currency.symbol }}
                  </VAvatar>
                </template>
                <template #append>
                  <span class="text-success">{{ new Intl.NumberFormat('ps-AF').format(currency.amount) }} {{ currency.symbol }}</span>
                </template>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>
      <VCol
        cols="6"
        md="2"
        sm="12"
      >
        <VCard>
          <VCardItem>
            <VCardTitle> مصارف</VCardTitle>
            
            <template #append>
              <div class="mt-n4 me-n2">
                <VMenu location="start">
                  <template #activator="{ props }">
                    <IconBtn v-bind="props">
                      <VIcon icon="tabler-dots" />
                    </IconBtn>
                  </template>

                  <VList>
                    <VListItem
                      v-for="(item, index) in RangeList"
                      :key="index"
                    >
                      <VListItemTitle>
                        <VBtn
                          variant="flat"
                          :color="item.value == TotalAmounts.TotalExpenses.range? 'primary': 'dark' "
                          width="100"
                          @click="TotalAmounts.TotalExpenses.range = item.value ,LoadData('total_expenses','TotalExpenses',TotalAmounts.TotalExpenses.range)"
                        >
                          {{ item.title }}
                        </VBtn>
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>
            </template>
          </VCardItem>
          <VCardText>
            <VList class="card-list">
              <VListItem
                v-for="(currency,index) in TotalAmounts.TotalExpenses.data"
                :key="index"
              >
                <template #prepend>
                  <VAvatar
                    variant="tonal"
                    size="34"
                    rounded
                  >
                    {{ currency.symbol }}
                  </VAvatar>
                </template>
                <template #append>
                  <span class="text-primary">{{ new Intl.NumberFormat('ps-AF').format(currency.amount) }} {{ currency.symbol }}</span>
                </template>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>
      <VCol
        cols="6"
        md="2"
        sm="12"
      >
        <VCard>
          <VCardItem>
            <VCardTitle> عایدات</VCardTitle>
            
            <template #append>
              <div class="mt-n4 me-n2">
                <VMenu location="start">
                  <template #activator="{ props }">
                    <IconBtn v-bind="props">
                      <VIcon icon="tabler-dots" />
                    </IconBtn>
                  </template>

                  <VList>
                    <VListItem
                      v-for="(item, index) in RangeList"
                      :key="index"
                    >
                      <VListItemTitle>
                        <VBtn
                          variant="flat"
                          :color="item.value == TotalAmounts.TotalIncome.range? 'primary': 'dark' "
                          width="100"
                          @click="TotalAmounts.TotalIncome.range = item.value ,LoadData('total_incomes','TotalIncome',TotalAmounts.TotalIncome.range)"
                        >
                          {{ item.title }}
                        </VBtn>
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>
            </template>
          </VCardItem>
          <VCardText>
            <VList class="card-list">
              <VListItem
                v-for="(currency,index) in TotalAmounts.TotalIncome.data"
                :key="index"
              >
                <template #prepend>
                  <VAvatar
                    variant="tonal"
                    size="34"
                    rounded
                  >
                    {{ currency.symbol }}
                  </VAvatar>
                </template>
                <template #append>
                  <span class="text-success">{{ new Intl.NumberFormat('ps-AF').format(currency.amount) }} {{ currency.symbol }}</span>
                </template>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>
      <VCol
        cols="6"
        md="2"
        sm="12"
      >
        <VCard>
          <VCardItem>
            <VCardTitle> فروش ګټه</VCardTitle>
            
            <template #append>
              <div class="mt-n4 me-n2">
                <VMenu location="start">
                  <template #activator="{ props }">
                    <IconBtn v-bind="props">
                      <VIcon icon="tabler-dots" />
                    </IconBtn>
                  </template>

                  <VList>
                    <VListItem
                      v-for="(item, index) in RangeList"
                      :key="index"
                    >
                      <VListItemTitle>
                        <VBtn
                          variant="flat"
                          :color="item.value == TotalAmounts.TotalProfits.range? 'primary': 'dark' "
                          width="100"
                          @click="TotalAmounts.TotalProfits.range = item.value ,LoadData('total_sale_profits','TotalProfits',TotalAmounts.TotalProfits.range)"
                        >
                          {{ item.title }}
                        </VBtn>
                      </VListItemTitle>
                    </VListItem>
                  </VList>
                </VMenu>
              </div>
            </template>
          </VCardItem>
          <VCardText>
            <VList class="card-list">
              <VListItem
                v-for="(currency,index) in TotalAmounts.TotalProfits.data"
                :key="index"
              >
                <template #prepend>
                  <VAvatar
                    variant="tonal"
                    size="34"
                    rounded
                  >
                    {{ currency.symbol }}
                  </VAvatar>
                </template>
                <template #append>
                  <span class="text-success">{{ new Intl.NumberFormat('ps-AF').format(currency.amount) }} {{ currency.symbol }}</span>
                </template>
              </VListItem>
            </VList>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { onBeforeMount, ref } from 'vue'

const RangeList = [
  {
    title: 'تیري میاشتي',
    value: 'this_month',
  },
  {
    title: 'تیر کال',
    value: 'this_year',
  },
  {
    title: 'جمله',
    value: 'all',
  },
]


const TotalAmounts = ref({
  TotalPurchases: {
    data: [],
    range: 'all',
    loading: false,
  },
  TotalInternalSales: {
    data: [],
    range: 'all',
    loading: false,
  },
  TotalExternalSales: {
    data: [],
    range: 'all',
    loading: false,
  },
  TotalExpenses: {
    data: [],
    range: 'all',
    loading: false,
  },
  TotalIncome: {
    data: [],
    range: 'all',
    loading: false,
  },
  TotalProfits: {
    data: [],
    range: 'all',
    loading: false,
  },
})

const LoadData = (type, obj, range) => {
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: `get_${type}`,
      range: range,
    }))
  }`)
    .then(Response=>{
      TotalAmounts.value[obj].data = Response.data.data
    })
}

onBeforeMount(async() => {
  if(!TotalAmounts.value.TotalPurchases.data.length){
    LoadData('total_purchases', 'TotalPurchases', TotalAmounts.value.TotalPurchases.range)
  }
  if(!TotalAmounts.value.TotalExternalSales.data.length){
    LoadData('total_external_sales', 'TotalExternalSales', TotalAmounts.value.TotalExternalSales.range)
  }
  if(!TotalAmounts.value.TotalInternalSales.data.length){
    LoadData('total_internal_sales', 'TotalInternalSales', TotalAmounts.value.TotalInternalSales.range)
  }
  if(!TotalAmounts.value.TotalExpenses.data.length){
    LoadData('total_expenses', 'TotalExpenses', TotalAmounts.value.TotalExpenses.range)
  }
  if(!TotalAmounts.value.TotalIncome.data.length){
    LoadData('total_incomes', 'TotalIncome', TotalAmounts.value.TotalIncome.range)
  }
  if(!TotalAmounts.value.TotalProfits.data.length){
    LoadData('total_sale_profits', 'TotalProfits', TotalAmounts.value.TotalProfits.range)
  }
})
</script>
