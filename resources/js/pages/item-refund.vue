<template>
  <div>
    <VSnackbar
      v-model="RefundModel.ShowSuccessMsg"
      :timeout="2000"
      location="top"
      color="success"
    >
      عملیه په بریا سره اجرا سول
    </VSnackbar>
    <VSnackbar
      v-model="RefundModel.ShowErrorMsg"
      :timeout="2000"
      location="top"
      color="primary"
    >
      په عملیه کي مشکل سته
    </VSnackbar>
    <VCol cols="12">
      <VCard>
        <VCardText>
          <div class="demo-space-x">
            <VDialog
              v-model="isDialogVisible"
              max-width="1200"
              max-height="500"
              min-height="600"
            >
              <!-- Dialog Activator -->
              <template #activator="{ props }">
                <VBtn v-bind="props">
                  نوی واپسي جنس
                  <VIcon icon="tabler-circle-plus" />
                </VBtn>
              </template>

              <!-- Dialog close btn -->
              <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

              <!-- Dialog Content -->
              <VCard>
                <VForm
                  ref="refForm"
                  v-model="isFormValid"
                >
                  <VCardText>
                    <VRow>
                      <VCol cols="3">
                        <VTextField
                          v-model="RefundModel.bill_no"
                          type="number"
                          label="بیل نمبر"
                        />
                      </VCol>
                      <VCol cols="2">
                        <VBtn
                          :loading="RefundModel.SearchLoading"
                          @click="SearchSalesFn"
                        >
                          پلټنه
                        </VBtn>
                      </VCol>
                      <VCol cols="12">
                        <VTable
                          height="40dvh"
                          fixed-header
                          density="comfortable"
                        > 
                          <thead>
                            <tr>
                              <th>#</th>
                              <th>مشتري</th>
                              <th>بیل نمبر</th>
                              <th>جنس</th>
                              <th>تعداد</th>
                              <th>قیمت</th>
                              <th>
                                واپس تعداد
                              </th>
                              <th>واپس قیمت</th>
                              <th>تفصیل</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr
                              v-for="(item,index) in SaleBills"
                              :key="index"
                              :style="{...( item.is_selected? {
                                backgroundColor: '#7367f033'
                              }: {} )}"
                            >
                              <td style="display: flex; align-items: center;">
                                <VCheckbox v-model="item.is_selected" />  <div>{{ index +1 }}</div>
                              </td>
                              <td> {{ item.customer }} </td>
                              <td> {{ item.bill_no }} </td>
                              <td> {{ item.item }} </td>
                              <td> {{ item.quantity }} {{ item.unit }}</td>
                              <td> {{ item.price }} {{ item.symbol }} </td>
                              <td>
                                <input
                                  v-model="item.r_quantity"
                                  class="custom-input"
                                  type="number"
                                  :disabled="!item.is_selected"
                                  style="width: 100px !important;"
                                >
                              </td>
                              <td>
                                <input
                                  v-model="item.r_price"
                                  class="custom-input"
                                  type="number"
                                  :disabled="!item.is_selected"
                                  style="width: 100px !important;"
                                >
                              </td>
                              <td>
                                <input
                                  v-model="item.r_remarks"
                                  class="custom-input"
                                  :disabled="!item.is_selected"
                                  style="width: 100px !important;"
                                >
                              </td>
                            </tr>
                          </tbody>
                        </VTable>
                      </VCol>
                    </VRow>
                  </VCardText>

                  <VCardText class="d-flex justify-end flex-wrap gap-3">
                    <VBtn
                      variant="tonal"
                      color="secondary"
                      @click="isDialogVisible = false"
                    >
                      بندول
                    </VBtn>
                    <VBtn
                      v-if="RefundModel.is_update"
                      type="submit"
                      color="secondary"
                      :loading="RefundModel.StoreLoading"
                    >
                      تغیر
                    </VBtn>
                    <VBtn
                      v-else
                      :loading="RefundModel.StoreLoading"
                      @click="onSubmit"
                    >
                      ثبت
                    </VBtn>
                  </VCardText>
                </VForm>
              </VCard>
            </VDialog>
          
          
            <VTextField
              v-model="ReportModels.filter"
              append-icon="mdi-magnify"
              label="Search"
              single-line
              hide-details
            />
          </div>
        </VCardText>

        <VDivider />

        <!-- SECTION datatable -->
        <VDataTableServer
          v-model:items-per-page="options.itemsPerPage"
          v-model:page="options.page"
          :items="rows.filter(i => SearchFilterFn(i))"
          :items-length="totalRows"
          :headers="headers"
          class="text-no-wrap"
          height="500"
          fixed-header=""
          :search="ReportModels.filter"
          @update:options="options = $event"
        >
          <template #item.created_at=" { item } ">
            {{ new Date(item.raw.created_at).toDateString() }}
          </template>
          <template #item.item=" { item } ">
            {{ item.raw.item.name }}
          </template>
          <template #item.supplier=" { item } ">
            {{ item.raw.sale_details.sale.customer.name }}
          </template>
          <template #item.bill_no=" { item } ">
            {{ item.raw.sale_details.sale.bill_no }}
          </template>
          <template #item.stock=" { item } ">
            {{ item.raw.stock.name }}
          </template>
          <template #item.quantity=" { item } ">
            {{ item.raw.quantity }} {{ item.raw.unit.name }}
          </template>   

          <!-- pagination -->
          <template #bottom>
            <VDivider />
            <div class="d-flex align-center justify-sm-space-between justify-center flex-wrap gap-3 pa-5 pt-3">
              <p class="text-sm text-disabled mb-0">
                <!-- {{ paginationMeta(options, totalRows) }} -->
              </p>
              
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
              <div>
                <span>جمله واپسي اندازه :-</span>
                <code>
                  {{
                    Number(
                      rows?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.quantity), 0)
                    ).toFixed(2)
                  }}</code>
                <br>
                <span>جمله واپسي مبلغ :-</span>
                <code>
                  {{
                    Number(
                      rows?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.quantity * c.price), 0)
                    ).toFixed(2)
                  }}</code>
               
                <br>
              </div>
            </div>
          </template>
        </VDataTableServer>
        <!-- SECTION -->
      </VCard>
    </VCol>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const totalRows = ref(0)
const rows = ref([])
const isDialogVisible = ref(false)
const isFormValid = ref(false)
const SaleBills = ref([])
const refForm = ref()


const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})



const ReportModels = reactive({
  filter: '',
  SearchLoading: false,
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  currency: null,
  account: null,
  filterAccount: '',
  AccountMenu: false,
  type: '',
})

const RefundModel  = reactive({
  bill_no: null,
  is_update: false,
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  StoreLoading: false,
  SearchLoading: false,
  ClearForm: function(){
   
    this.is_update = false
  },
})

// Headers
const headers = [
  {
    title: '',
    key: 'actions',
    sortable: false,
  },
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'تاریخ',
    key: 'created_at',
  },
  {
    title: 'مشتري',
    key: 'supplier',
  },
  {
    title: 'بیل نمبر',
    key: 'bill_no',
  },
  {
    title: 'جنس',
    key: 'item',
  },
  {
    title: 'ګدام',
    key: 'stock',
  },
  {
    title: 'واپسي اندازه',
    key: 'quantity',
  },
  {
    title: 'قیمت',
    key: 'price',
  },
  {
    title: 'تفصیل',
    key: 'remarks',
  },

  
]

// 👉 Fetching rows
function FetchData()
{
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_refunded_items',
    }))
  }`)
    .then(res=>{
      rows.value = res.data.data
    })
}

const onSubmit = () =>{
  RefundModel.StoreLoading = true
  axiosIns.post('/general/actions', Object.assign({}, {
    _class: 'StockActions',
    _method_name: 'create_new_sale_refunds',
  }, {
    items: SaleBills.value.filter(i => i.is_selected && i.r_quantity > 0),
  }))
    .then(Response=>{
      RefundModel.StoreLoading = false
      RefundModel.ShowSuccessMsg = true
      isDialogVisible.value = false
      RefundModel.ClearForm()
      FetchData()
      TillRows.value = Response.data.data
    })
    .catch(Error=>{
      RefundModel.StoreLoading = false
      RefundModel.ShowErrorMsg = true
    })
}

const SearchFilterFn  = i => {
  
  return (i.item.name.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.sale_details.sale.customer.name.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.stock.name.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.sale_details.sale.bill_no.toString().toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1  )
}

onBeforeMount(async () => {
  FetchData()
})

const SearchSalesFn = () => {
  RefundModel.SearchLoading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_sale_details_items',
      bill_no: RefundModel.bill_no,
    })))
  }`)
    .then(Response=>{
      SaleBills.value = Response.data.data
    })
    .finally(()=>{
      RefundModel.SearchLoading = false
    })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
