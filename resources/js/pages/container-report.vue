<template>
  <div>
    <VCard>
      <VCardText>
        asd
      </VCardText>
      <VCardText>
        <VTable
          height="65vh"
          fixed-header=""
        >
          <thead>
            <tr>
              <th>#</th>
              <th>No.</th>
              <th>کود</th>
              <th>پیکینګ تاریخ</th>
              <th>حالت</th>
              <th>صادر تاریخ</th>
              <th>تمام شد</th>
              <th>جمله مصارف</th>
              <th>جمله پیک</th>
              <th>جمله کیلو</th>
              <th>في کیلو</th>
              <th>جمله فروش</th>
              <th>جمله ګټه</th>
              <th>تفصیل</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(container,index) in Containers"
              :key="index"
            >
              <tr>
                <td>
                  <IconBtn @click="container.is_expand = !container.is_expand">
                    <VIcon :icon="container.is_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                  </IconBtn>
                </td>
                <td>{{ index+1 }}</td>
                <td><VChip>{{ container.code }}</VChip></td>
                <td>{{ new Date(container.created_at).toDateString() }}</td>
                <td>
                  <VChip :color="container.status?'success': 'primary'">
                    {{ container.status ? 'صادر' : 'ناصادر' }}
                  </VChip>&nbsp;&nbsp;
                  <VChip
                    v-show="container.status"
                    :color="container.export?.status?'success': 'primary'"
                  >
                    {{ container.export?.status ? 'رسیدلی' : 'پر لاري' }}
                  </VChip>
                </td>
                <td>{{ new Date(container.export?.created_at).toDateString() }}</td>
                <td><code>{{ Number(container.container_final).toFixed(2) }} {{ container.currency.symbol }}</code></td>
                <td><code>{{ Number(container.total_expenses + container.total_ext_expenses).toFixed(2) }} {{ container.currency.symbol }}</code></td>
                <td>{{ Number(container.total_pick) }} پیک</td>
                <td>{{ Number(container.total_quantity ) }} کیلو</td>
                <td><code>{{ Number(container.pe_kelo_final ).toFixed(2) }} {{ container.currency.symbol }}</code></td>
                <td><code>{{ Number(container.sold_amount ).toFixed(2) }} {{ container.currency.symbol }}</code></td>
                <td><code>{{ Number(container.profit_amount ).toFixed(2) }} {{ container.currency.symbol }}</code></td>
                <td>{{ container.remarks }}</td>
              </tr>

              <template v-if="container.is_expand">
                <tr>
                  <td colspan="11">
                    <VCard style="background-color: rgba(248, 196, 100, 0.232);">
                      <VCardTitle>لاټونه</VCardTitle>
                      <VCardText>
                        <VTable>
                          <thead>
                            <tr style="background-color: rgba(175, 131, 50, 0.426);">
                              <th>#</th>
                              <th>No.</th>
                              <th>لاټ نوم</th>
                              <th>لاټ کوډ</th>
                              <th>جنس نوم</th>
                              <th>کارټن تعداد</th>
                              <th>في کارټن وزن</th>
                              <th>في کیلو تمام</th>
                              <th>خرڅ سوي</th>
                              <th>پاته</th>
                              <th>ګټه</th>
                              <th>د خریداري کود</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr
                              v-for="(lot,i) in container.details"
                              :key="i"
                            >
                              <td>
                                <IconBtn
                                  :loading="lot.loading"
                                  @click="LoadLotDetailsFn(lot)"
                                >
                                  <VIcon icon="tabler-list" />
                                </IconBtn>
                              </td>
                              <td>{{ i+1 }}</td>
                              <td>{{ lot.lot.lot_name }}</td>
                              <td>{{ lot.lot.lot_code }}</td>
                              <td>{{ lot.lot.item.name }}</td>
                              <td>{{ lot.quantity }}</td>
                              <td>{{ lot.lot.pick.capacity }} کیلو</td>
                              <td>{{ lot.price }} {{ container?.currency?.symbol }}</td>
                              <td>
                                <VChip color="info">
                                  {{ lot.sold_quantity }} پیک
                                </VChip>
                              </td>
                              <td>
                                <VChip color="primary">
                                  {{ lot.quantity - lot.sold_quantity }} پیک
                                </VChip>
                              </td>
                              <td>
                                <VChip color="success">
                                  <VIcon icon="tabler-square-rounded-plus-filled" /> {{ lot.profit }} {{ container?.currency?.symbol }}
                                </VChip>
                              </td>
                              <td>{{ lot.lot.purchase_container?.code }}</td>
                            </tr>
                          </tbody>
                        </VTable>
                      </VCardText>
                    </VCard>
                  </td>
                  <td colspan="" />
                </tr>
              </template>
            </template>
          </tbody>
        </VTable>
        <VPagination
          v-model="options.page"
          :length="Math.ceil(totalRows / options.itemsPerPage)"
          :total-visible="$vuetify.display.xs ? 1 : Math.ceil(totalRows / options.itemsPerPage)"
          @update:model-value="OnPaginateFn"
        >
          <template #prev="slotProps">
            <VBtn
              variant="tonal"
              color="default"
              v-bind="slotProps"
              :icon="false"
            >
              شاته
            </VBtn>
          </template>

          <template #next="slotProps">
            <VBtn
              variant="tonal"
              color="default"
              v-bind="slotProps"
              :icon="false"
            >
              مخته
            </VBtn>
          </template>
        </VPagination>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { reactive, ref, watchEffect } from 'vue'

const Containers = ref([])
const totalPage = ref(null)
const totalRows = ref(null)
let PageLink = []
const detailsDialog  = ref(false)

const ReportModels = reactive({
  
})

const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const fetchModelData = route => {
  axiosIns.get(route)
    .then(response =>{
      Containers.value = response.data.data
      totalPage.value = Math.ceil(response.data.total / response.data.per_page)
      totalRows.value = response.data.total
      options.value.page = response.data.current_page
      PageLink = response.data.links
    })
  
  return true
}

watchEffect(fetchModelData(
  `/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_container_wise_report',
      options: options.value,
    }))
  }`,
))



const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}

const LoadLotDetailsFn = lot => {

}
</script>

<style lang="sass">
.v-table__wrapper table
  overflow-x: auto
  white-space: nowrap
.v-field__field input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button 
  -webkit-appearance: none
  -moz-appearance: none
  appearance: none
  margin: 0

.v-label
  font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>

