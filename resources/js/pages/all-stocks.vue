<template>
  <div>
    <VSnackbar
      v-model="StockFormModel.ShowSuccessMsg"
      :timeout="2000"
      location="top"
      color="success"
    >
      عملیه په بریا سره اجرا سول
    </VSnackbar>
    <VSnackbar
      v-model="StockFormModel.ShowErrorMsg"
      :timeout="2000"
      location="top"
      color="primary"
    >
      په عملیه کي مشکل سته
    </VSnackbar>
    <VCard class="pa-5">
      <VCardTitle>
        <div class="demo-space-x">
          <VDialog
            v-model="isDialogVisible"
            max-width="600"
          >
            <!-- Dialog Activator -->
            <template #activator="{ props }">
              <VBtn v-bind="props">
                نوی ګدام
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </template>

            <!-- Dialog close btn -->
            <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

            <!-- Dialog Content -->
            <VCard title="نوي ګدام زیاتول">
              <VForm
                ref="refForm"
                v-model="isFormValid"
                @submit.prevent="onSubmit"
              >
                <VCardText>
                  <VRow>
                    <VCol
                      cols="12"
                      sm="6"
                      md="12"
                    >
                      <AppTextField
                        v-model="StockFormModel.name"
                        label="نوم"
                        :rules="[requiredValidator]"
                        class="ps-font"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="12"
                    >
                      <AppTextField
                        v-model="StockFormModel.owner"
                        label="مسؤل"
                        :rules="[requiredValidator]"
                        class="ps-font"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="12"
                    >
                      <AppSelect
                        v-model="StockFormModel.type"
                        class="ps-font"
                        item-title="label"
                        item-value="value"
                        :rules="[requiredValidator]"
                        label="ډول"
                        :items="[
                          {
                            label: 'خامو اجناس',
                            value: 'raw-item'
                          },
                          {
                            label: 'تولیدي اجناس',
                            value: 'processed-item'
                          },
                          {
                            label: 'نیمه خام اجناس',
                            value: 'semi-raw-item'
                          },
                          {
                            label: 'فکیجینګ اجناس',
                            value: 'packaging-item'
                          }
                        ]"
                      />
                    </VCol>
                  
                    <VCol cols="12">
                      <AppTextField
                        v-model="StockFormModel.address"
                        class="ps-font"
                        label="ادرس"
                        :rules="[requiredValidator]"
                        persistent-hint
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
                    v-if="StockFormModel.is_update"
                    type="submit"
                    color="secondary"
                    :loading="StockFormModel.StoreLoading"
                  >
                    تغیر
                  </VBtn>
                  <VBtn
                    v-else
                    type="submit"
                    :loading="StockFormModel.StoreLoading"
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
      </VCardTitle>
      <VDataTable
        :headers="headers"
        :items="StockRows"
        :search="ReportModels.filter"
      >
        <!-- Status  -->
        <template #item.status="{ item }">
          <div style="display: flex;">
            <div>
              <VChip
                :color="resolveUserStatusVariant(item.raw.status).color"
                size="small"
                label
                class="text-capitalize"
              >
                {{ resolveUserStatusVariant(item.raw.status).value }}
              </VChip>
            </div>
            <div title="Stock is selected as a default">
              <VIcon
                v-if="item.raw.is_default"
                icon="tabler-check"
                color="green"
                class="mr-5"
              />
            </div>
          </div>
        </template> 

        <!-- Actions  -->
        <template #item.actions="{ item }">
          <VBtn
            color="indigo"
            :loading="ReportModels.loading"
            @click="LoadStockInventoryFn(item.raw)"
          >
            موجودي
          </VBtn>
       
          <IconBtn
            v-show="false"
            @click="deleteDialog = true, UserForm.id = item.raw.id"
          >
            <VIcon icon="tabler-trash" />
          </IconBtn>
          <IconBtn>
            <VIcon
              icon="tabler-edit"
              @click="UpdateModelFn(item.raw)"
            />
          </IconBtn>
          <IconBtn @click="ActivateModelFn(item.raw)">
            <VIcon :icon="resolveUserStatusVariant(item.raw.status).icon" />
          </IconBtn>
          <IconBtn
            v-if="!item.raw.is_default"
            @click="SetDefaultStock(item.raw)"
          >
            <VIcon icon="tabler-checkbox" />
          </IconBtn>
        </template>
      </VDataTable>
    </VCard>
    <VDialog
      v-model="isInventoryDialog"
      max-width="1050"
      height="600"
    >
      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isInventoryDialog = !isInventoryDialog" />

      <!-- Dialog Content -->
      <VCard
        title="اجناسو موجودي"
        height="600"
      >
        <VCardText>
          <VTextField
            v-model="ReportModels.search"
            label="پلټنه"
          />
        </VCardText>
        <VCardText>
          <VTable
            fixed-header
            height="400"
          >
            <thead>
              <tr>
                <th class="text-center">
                  ID
                </th>
                <th class="text-center">
                  جنس نوم
                </th>
                <th class="text-center">
                  جنس ډول
                </th>
                <th class="text-center">
                  کود
                </th>
                <th class="text-center">
                  تمام نرخ
                </th>
                <th class="text-center">
                  فروش نرخ
                </th>
                <th class="text-center">
                  ارډر تعداد
                </th>
                <th class="text-center">
                  موجودي
                </th>
                <th class="text-center">
                  جمله 
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(i,index) in StockInventory?.filter(i => i.item.name.toLowerCase().indexOf(ReportModels.search.toLowerCase()) > -1 || i.item.code.toLowerCase().indexOf(ReportModels.search.toLowerCase()) > -1 )"
                      
                :key="index"
              >
                <td>{{ i.item_id }}</td>
                <td>{{ i.item.name }}</td>
                <td>{{ i.item.category.name }}</td>
                <td>
                  <VChip v-if="i.batch_no">
                    {{ i.batch_no }}-#
                  </VChip>
                </td>
                <td @click="i.menu2 = true">
                  <VMenu
                    v-model="i.menu2"
                    :close-on-content-click="false"
                    location-strategy="connected"
                    location="middle"
                  />
                  <VTextField
                    v-if="i.menu2"
                    v-model="i.price"
                    type="number"
                    step="0.0l"
                    autofocus
                    style="width: 200px;"
                    @keyup.enter="UpdateItemPrice(i)"
                  >
                    <template #append>
                      <IconBtn
                        :loading="i.loading"
                        @click="UpdateItemPrice(i)"
                      >
                        <VIcon icon="tabler-device-floppy" />
                      </IconBtn>
                    </template>
                  </VTextField>
                  <code v-if="!i.menu2">{{ (i.total_amount / i.quantity).toFixed(2) }} {{ i.symbol }}</code>
                </td>
                <td @click="i.menu = true">
                  <VMenu
                    v-model="i.menu"
                    :close-on-content-click="false"
                    location-strategy="connected"
                    location="middle"
                  />
                  <VTextField
                    v-if="i.menu"
                    v-model="i.final_price"
                    type="number"
                    step="0.0l"
                    autofocus
                    style="width: 200px;"
                    @keyup.enter="UpdateItemPrice(i)"
                  >
                    <template #append>
                      <IconBtn
                        :loading="i.loading"
                        @click="UpdateItemPrice(i)"
                      >
                        <VIcon icon="tabler-device-floppy" />
                      </IconBtn>
                    </template>
                  </VTextField>
                  <code v-if="!i.menu"> {{ Number(i.final_price).toFixed(2) }} {{ i.symbol }}</code>
                </td>
                <td>
                  <VChip color="danger">
                    <code>{{ i.pending_quantity }}</code> {{ i.item.unit.name }}
                  </VChip>
                </td>
                <td @click="i.menu1 = true">
                  <VMenu
                    v-model="i.menu1"
                    :close-on-content-click="false"
                    location-strategy="connected"
                    location="middle"
                  />
                  <VTextField
                    v-if="i.menu1"
                    v-model="i.quantity"
                    type="number"
                    step="0.0l"
                    autofocus
                    style="width: 200px;"
                    @keyup.enter="UpdateItemQty(i)"
                  >
                    <template #append>
                      <IconBtn
                        :loading="i.loading"
                        @click="UpdateItemQty(i)"
                      >
                        <VIcon icon="tabler-device-floppy" />
                      </IconBtn>
                    </template>
                  </VTextField>
                  <span v-if="!i.menu1"><code>{{ i.quantity }}</code> {{ i.item.unit.name }}</span>
                </td>
                <td><code>{{ Number( i.total_amount ).toFixed(3) }} {{ i.symbol }}</code></td>
              </tr>
            </tbody>
          </VTable>
        </VCardText>

        <VCardText class="d-flex justify-end flex-wrap gap-3" />
      </VCard>
    </VDialog>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import axiosIns from '@/plugins/axios'
import { VDataTable } from 'vuetify/labs/VDataTable'

const isDialogVisible = ref(false)
const isInventoryDialog = ref(false)
const refForm = ref()
const isFormValid = ref(false)
const StockRows = ref(undefined)
const StockInventory = ref([])

const ReportModels = reactive({
  filter: '',
  loading: false,
  type: '',
  search: '',
})

const UpdateModelFn = row => {
  StockFormModel.name = row.name
  StockFormModel.id = row.id
  StockFormModel.address = row.address
  StockFormModel.owner = row.owner
  StockFormModel.type = row.type
  StockFormModel.is_update = true
  isDialogVisible.value = true
}

const resolveUserStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const ActivateModelFn = row => {
  axiosIns.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'Stock',
    status: row.status,
  }))}`)
    .then(res=>{
      FetchData()
    })
}

const LoadStockInventoryFn = stock => {
  stock.loading = true
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_stock_inventory',
      id: stock.id,
      type: stock.type,
    }))
  }`)
    .then(res=>{
      stock.loading = false
      ReportModels.type = stock.type
      isInventoryDialog.value = true
      StockInventory.value = res.data.data
    })
}

const UpdateItemPrice = item => {
  item.loading = true
  axiosIns.post(`/general/actions`, Object.assign({}, {
    _class: 'StockActions',
    _method_name: 'update_item_price',
  }, {
    item: item,
  }))
    .then(res=>{
      item.loading = false
      item.menu= true
      StockInventory.value = res.data.data
    })
}


const UpdateItemQty = item => {
  item.loading = true
  axiosIns.post(`/general/actions`, Object.assign({}, {
    _class: 'StockActions',
    _method_name: 'update_item_inventory_qty',
  }, {
    item: item,
  }))
    .then(res=>{
      item.loading = false
      item.menu1 = true
      StockInventory.value = res.data.data
    })
}

const StockFormModel = reactive({
  name: null,
  type: 'raw-item',
  address: null,
  owner: null,
  is_update: false,
  id: null,
  StoreLoading: false,
  ShowSuccessMsg: false,
  ShowErrorMsg: false,
  ClearForm: function(){
    this.name = null
    this.type = 'raw-item'
    this.address = null
    this.owner = null
    this.is_update = false
    this.id = null
    this.StoreLoading = false
  },
})

const headers = ref([
  {
    align: 'start',
    key: 'id',
    sortable: true,
    title: 'ID',
  },
  {
    align: 'start',
    key: 'name',
    sortable: true,
    title: 'نوم',
  },
  {
    align: 'start',
    key: 'owner',
    sortable: true,
    title: 'مسؤل',
  },
  {
    align: 'start',
    key: 'f_type',
    sortable: true,
    title: 'ډول',
  },
  {
    align: 'start',
    key: 'address',
    sortable: true,
    title: 'ادرس',
  },
  {
    align: 'start',
    key: 'status',
    sortable: true,
    title: 'حالت',
  },
  {
    key: 'actions',
    title: 'عملیي',
  },
])

const onSubmit = ()=>{
  refForm?.value.validate().then(({ valid })=>{
    if(valid)
    {
      StockFormModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'store_stock',
        _validation_class: 'CreateStockRequest',
      }, StockFormModel))
        .then(Response=>{
          StockFormModel.ShowSuccessMsg = true
          StockFormModel.ClearForm()
          StockRows.value = Response.data.data
        })
        .catch(Error=>{
          StockFormModel.StoreLoading = false
          StockFormModel.ShowErrorMsg = true
        })
    }
  })
}

onBeforeMount(async() => {
  if(!StockRows.value) FetchData()
})
function FetchData()
{
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_stock_resource',
    }))
  }`)
    .then(res=>{
      StockRows.value = res.data.data
    })
}

const SetDefaultStock = raw =>{
  axiosIns.post('/general/actions', Object.assign({}, {
    _class: 'StockActions',
    _method_name: 'set_default_stock',
    id: raw.id,
    type: raw.type,
  }))
    .then(res=>{
      StockRows.value = res.data.data
    })
}
</script>

<style lang="sass">
.v-table__wrapper table
  overflow-x: auto
  white-space: nowrap
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
