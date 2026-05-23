<template>
  <div>
    <VSnackbar
      v-model="OrderModel.ShowSuccessMsg"
      :timeout="2000"
      location="top"
      color="success"
    >
      عملیه په بریا سره اجرا سول
    </VSnackbar>
    <VSnackbar
      v-model="OrderModel.ShowErrorMsg"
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
              max-width="600"
            >
              <!-- Dialog Activator -->
              <template #activator="{ props }">
                <VBtn v-bind="props">
                  نوی ارډر جنس
                  <VIcon icon="tabler-circle-plus" />
                </VBtn>
              </template>

              <!-- Dialog close btn -->
              <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

              <!-- Dialog Content -->
              <VCard title="نوی ارډر جنس ">
                <VForm
                  ref="refForm"
                  v-model="isFormValid"
                  @submit.prevent="onSubmit"
                >
                  <VCardText>
                    <VRow>
                      <VCol cols="9">
                        <VAutocomplete
                          v-model="OrderModel.supplier"
                          placeholder="خریدار"
                          return-object
                          class="mb-6"
                          :readonly="OrderModel.is_update"
                          filled
                          :items="Suppliers"
                          item-title="name"
                          item-value="id"
                          :rules="[requiredValidator]"
                          density="compact"
                          variant="filled"
                        />
                      </VCol>
                      <VCol cols="3">
                        <VTextField
                          v-model="OrderModel.bill_no"
                          type="number"
                          :readonly="OrderModel.is_update"
                          :rules="[requiredValidator]"

                          label="بیل نمبر"
                        />
                      </VCol>
                      <VCol cols="6">
                        <VSelect
                          v-model="OrderModel.item"
                          item-title="name"
                          item-value="id"
                          return-object=""
                          :items="Items"
                          label="جنس انتخاب"
                          :readonly="OrderModel.is_update"
                          :rules="[requiredValidator]"

                          class="mb-3"
                          @update:model-value="( OrderModel.stock = Stocks.filter(s => s.is_default == 1 && s.type == injectStockType($event) )[0] ), ( OrderModel.unit = $event.unit )"
                        />
                      </VCol> 
                      <VCol cols="6">
                        <VSelect
                          v-model="OrderModel.stock"
                          type="number"
                          item-title="name"
                          item-value="id"
                          :readonly="OrderModel.is_update"
                          return-object=""
                          :rules="[requiredValidator]"

                          :items="Stocks"
                          label="ګدام انتخاب"
                        />
                      </VCol>
                      <VCol cols="6">
                        <VTextField
                          v-model="OrderModel.quantity"
                          type="number"
                          step="0.001"
                          :rules="[requiredValidator]"

                          label="تعداد"
                          :readonly="OrderModel.is_holded"
                        >
                          <template #details>
                            <VMenu
                              v-model="OrderModel.UnitMenu"
                              :close-on-content-click="false"
                              location="middle"
                            >
                              <template #activator="{ props }">
                                <VBtn
                                  color="dark"
                                  class="mr-10 secondary"
                                  height="20px"
                                  style="font-size: 12px;"
                                  :disabled="OrderModel.is_holded"
                                  v-bind="props"
                                >
                                  {{ OrderModel.unit?.name }}
                                </VBtn>
                              </template>

                              <VCard min-width="300">
                                <VCardText class="pa-md">
                                  <VSelect 
                                    v-model="OrderModel.unit"
                                    label="واحد"
                                    :items="Units?.filter(u => (u.id == OrderModel.item?.unit_id) || (OrderModel.item?.units.some(e => e.unit_id == u.id)) )"
                                    item-value="id"
                                    return-object
                                    item-title="name"
                                  />
                                </VCardText>
                              </VCard>
                            </VMenu>
                          </template>
                        </VTextField>
                      </VCol>
                      <VCol cols="6">
                        <VTextField 
                          v-model="OrderModel.price"
                          label="قیمت"
                          type="number"
                          :rules="[requiredValidator]"
                          step="0.01"
                        />
                      </VCol>
                      <VCol cols="12">
                        <VTextField 
                          v-model="OrderModel.remarks"
                          label="تفصیل"
                          type="text"
                        />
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
                      v-if="OrderModel.is_update"
                      type="submit"
                      color="secondary"
                      :loading="OrderModel.StoreLoading"
                    >
                      تغیر
                    </VBtn>
                    <VBtn
                      v-else
                      type="submit"
                      :loading="OrderModel.StoreLoading"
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
            {{ item.raw.supplier.name }}
          </template>
          <template #item.stock=" { item } ">
            {{ item.raw.stock.name }}
          </template>
          <template #item.order_quantity=" { item } ">
            {{ item.raw.order_quantity }} {{ item.raw.unit.name }}
          </template>

          <template #item.purchase_quantity="{ item }">
            <VMenu
              v-model="item.raw.menu2"
              :close-on-content-click="false"
              location-strategy="connected"
              location="middle"
            />
            <VTextField
              v-if="item.raw.menu2"
              v-model="item.raw.purchase_quantity"
              type="number"
              step="0.0l"
              autofocus
              style="width: 200px;"
              @keyup.enter="UpdateItemPurchaseQty(item.raw,'purchase_quantity')"
            >
              <template #append>
                <IconBtn
                  :loading="item.raw.loading"
                  @click="UpdateItemPurchaseQty(item.raw,'purchase_quantity')"
                >
                  <VIcon icon="tabler-device-floppy" />
                </IconBtn>
              </template>
            </VTextField>
            <span v-if="!item.raw.menu2">{{ item.raw.purchase_quantity }} {{ item.raw.unit.name }}
              &nbsp;&nbsp;&nbsp;&nbsp;
              <IconBtn
                v-if="!item.raw.menu2"
                @click="item.raw.menu2 = true"
              >
                <VIcon icon="tabler-edit" />
              </IconBtn>
            </span>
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
                <span>جمله ارډر اندازه :-</span>
                <code>
                  {{
                    Number(
                      rows?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.order_quantity), 0)
                    ).toFixed(2)
                  }}</code>
                <br>
                <span>جمله خریداري اندازه :-</span>
                <code>
                  {{
                    Number(
                      rows?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.purchase_quantity), 0)
                    ).toFixed(2)
                  }}</code>
                <br>
                <span>جمله پاته اندازه :-</span>
                <code>
                  {{
                    Number(
                      rows?.filter(i => SearchFilterFn(i)).reduce((p, c) => p + (+c.order_quantity - c.purchase_quantity), 0)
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
import { requiredValidator } from '@/@core/utils/validators'
import axiosIns from '@/plugins/axios'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const totalRows = ref(0)
const rows = ref([])
const Suppliers = ref(undefined)
const Items = ref(undefined)
const Stocks = ref(undefined)
const Units = ref(undefined)
const isDialogVisible = ref(false)
const isFormValid = ref(false)
const refForm = ref()


const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
})

const UpdateItemPurchaseQty = (item, column) => {
  item.loading  = true
  axiosIns.post(`/general/actions`, Object.assign({}, {
    _class: 'StockActions',
    _method_name: 'update_purchase_order_'+column,
  }, {
    ...item,
  }))
    .then(res=>{
      item.loading = false
      item.menu2 = false
      FetchData()
    })
}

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

const OrderModel  = reactive({
  supplier: null,
  bill_no: null,
  remarks: null,
  quantity: null,
  item: null,
  stock: null,
  price: null,
  unit: null,
  is_update: false,
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  StoreLoading: false,
  ClearForm: function(){
    this.supplier = null
    this.bill_no = null
    this.remarks = null
    this.quantity = null
    this.item = null
    this.stock = null
    this.price = null
    this.unit = null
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
    title: 'خریدار',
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
    title: 'ارډر اندازه',
    key: 'order_quantity',
  },
  {
    title: 'خرید سوي اندازه',
    key: 'purchase_quantity',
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
      _method_name: 'get_purchase_orders',
    }))
  }`)
    .then(res=>{
      rows.value = res.data.data
    })
}

const onSubmit = () =>{
  refForm.value?.validate().then(({ valid })=>{
    if(valid)
    {
      OrderModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'create_new_purchase_order',
      }, OrderModel))
        .then(Response=>{
          OrderModel.StoreLoading = false
          OrderModel.ShowSuccessMsg = true
          isDialogVisible.value = false
          OrderModel.ClearForm()
          FetchData()
          TillRows.value = Response.data.data
        })
        .catch(Error=>{
          OrderModel.StoreLoading = false
          OrderModel.ShowErrorMsg = true
        })
    }
  })
}

const SearchFilterFn  = i => {
  
  return (i.item.name.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.supplier.name.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.stock.name.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.bill_no.toString().toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 || 
  i.created_at.toLowerCase().indexOf(ReportModels.filter.toLowerCase()) > -1 )
}

onBeforeMount(async () => {
  FetchData()
  if(!Suppliers.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Supplier',
      }))
    }`)
      .then(Response=>{
        Suppliers.value = Response.data.data
      })
  }
  if(!Items.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_items_as_items',
      })))
    }`)
      .then(Response=>{
        Items.value = Response.data.data.filter(item =>  item.is_raw == 1 || item.is_packaging == 1)
      })
  }
  if(!Stocks.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_stocks_as_items',
      })))
    }`)
      .then(Response=>{
        Stocks.value = Response.data.data.filter(s => s.type == 'raw-item' || s.type =='packaging-item')
      })
  }
  if(!Units.value){
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_unit_resource',
      }))
    }`)
      .then(res=>{
        Units.value = res.data.data
      })
  }
})

const injectStockType = item => {
  if(item.is_raw) return 'raw-item'
  else if(item.is_packaging) return 'packaging-item'
  else if(item.is_product) return 'product-item'
  else if(item.is_semi_raw) return 'semi-raw-item'
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
