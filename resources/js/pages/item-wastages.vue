<template>
  <div>
    <VSnackbar
      v-model="ReportModels.ShowSuccessMsg"
      :timeout="2000"
      location="top"
      color="success"
    >
      عملیه په بریا سره اجرا سول
    </VSnackbar>
    <VSnackbar
      v-model="ReportModels.ShowErrorMsg"
      :timeout="2000"
      location="top"
      color="primary"
    >
      {{ ReportModels.ErrorMsg }}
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
                نوی ضایعات
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </template>
            <!-- Dialog close btn -->
            <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

            <!-- Dialog Content -->
            <VCard title="نوي ضایعات زیاتول">
              <VCardText>
                <VRow>
                  <VCol
                    cols="12"
                    sm="6"
                    md="4"
                  >
                    <AppSelect
                      v-model="ItemFormModel.stock"
                      :items="Stocks"
                      item-title="name"
                      item-value="id"
                      label="ګدام"
                      return-object
                      :error="ItemFormModel.Validation.stock"
                      class="ps-font"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    md="4"
                  >
                    <AppSelect
                      v-model="ItemFormModel.item"
                      label="جنس"
                      :items="Items"
                      item-title="name"
                      :error="ItemFormModel.Validation.item"
                      return-object
                      item-value="id"
                      class="ps-font"
                    />
                  </VCol>
                  <VCol
                    cols="12"
                    sm="6"
                    md="4"
                  >
                    <AppTextField
                      v-model="ItemFormModel.quantity"
                      type="number"
                      step="0.002"
                      class="ps-font"
                      label="تعداد"
                      :error="ItemFormModel.Validation.quantity"

                      persistent-hint
                    />
                  </VCol>
                  
                  <VCol cols="12">
                    <AppTextarea
                      v-model="ItemFormModel.remarks"
                      label="توضیحات"
                    />
                  </VCol>
                </VRow>
              </VCardText>

              <VCardText class="d-flex justify-end flex-wrap gap-3">
                <VCheckbox
                  v-model="ItemFormModel.is_expense"
                  label="په تاوان کي اضافه"
                />

                <VBtn
                  variant="tonal"
                  color="secondary"
                  
                  @click="ItemFormModel.ClearForm() , isDialogVisible = false"
                >
                  بندول
                </VBtn>
                <VBtn
                  :loading="ItemFormModel.Storeloading"
                  @click="onSubmit"
                >
                  ثبت
                </VBtn>
              </VCardText>
            </VCard>
          </VDialog>
          
          <VTextField
            v-model="search"
            append-icon="mdi-magnify"
            label="Search"
            single-line
            hide-details
          />
          <VRow>
            <VCol cols="4">
              <VAutocomplete
                v-model="ReportModels.items"
                multiple
                :items="Items"
                item-value="id"
                item-title="name"
                label="جنس انتخاب"
              />
            </VCol>
            <VCol cols="3">
              <VTextField
                v-model="ReportModels.start_date"
                type="date"
                label="شروع تاریخ"
              />
            </VCol>
            <VCol cols="3">
              <VTextField
                v-model="ReportModels.end_date"
                type="date"
                label="ختم تاریخ"
              />
            </VCol>
            <VCol cols="2">
              <VBtn
                :loading="ReportModels.Loading"
                @click=" ReportModels.is_filter = true, LoadData()"
              >
                <VIcon icon="tabler-search" />
              </VBtn>
              <VBtn
                color="default"
                class="mr-5"
                @click="PrintReportFn"
              >
                <VIcon icon="tabler-printer" />
              </VBtn>
            </VCol>
            
          <!--
            <VCol>
            <VBtn
            :loading="ReportModels.Loading"
            color="secondary"
            >
            <VIcon icon="tabler-printer" />
            </VBtn>
            </VCol> 
          -->
          </VRow>
        </div>
      </VCardTitle>
      <VDataTable
        :headers="headers"
        :items="DataRows"
        :search="search"
      >
        <template #item.item="{ item }">
          {{ item.raw.item.name }}
        </template>
        <template #item.stock="{ item }">
          {{ item.raw.stock.name }}
        </template>
        <template #item.quantity="{ item }">
          {{ item.raw.quantity }} {{ item.raw.item.unit.name }}
        </template>
        <template #item.price="{ item }">
          {{ item.raw.price }} {{ item.raw.currency.symbol }}
        </template>
        <template #item.created_at="{ item }">
          {{ new Date(item.raw.created_at).toDateString() }} 
        </template>
        <template #item.total_amount="{ item }">
          {{ item.raw.quantity * item.raw.price }} {{ item.raw.currency.symbol }}
        </template>
      </VDataTable>
      <div><span>جمله ضایعات :-</span> <code>{{ DataRows.reduce((p,c)=> p + +( c.price * c.quantity ),0) }}</code></div>
      <div><span>جمله ضایعات اندازه :-</span> <code>{{ DataRows.reduce((p,c)=> p + +( c.quantity ),0) }}</code></div>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import print from '@/plugins/print'
import { VDataTable } from 'vuetify/labs/VDataTable'

const isDialogVisible = ref(false)

const ItemFormModel = reactive({
  item: null,
  stock: null,
  quantity: null,
  remarks: null,
  Storeloading: false,
  is_expense: false,
  ClearForm: function()
  {
    this.item = null
    this.stock = null
    this.quantity = null
    this.remarks = null
    this.Storeloading = false
    this.is_expense = false
  },
  Validation: {
    item: false,
    stock: false,
    quantity: false,
  },
})

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
  search: '',
  start_date: new Date().toISOString().split('T')[0],
  end_date: new Date().toISOString().split('T')[0],
  filter: null,
  items: [],
  currency: null,
  is_filter: false,
  Loading: false,
})

const DataRows = ref([])
const Stocks = ref(undefined)
const Items = ref(undefined)
const search = ref('')


const headers = ref([
  {
    align: 'start',
    key: 'id',
    sortable: true,
    title: 'ID',
  },
  {
    align: 'start',
    key: 'stock',
    sortable: true,
    title: 'ګدام',
  },
  {
    align: 'start',
    key: 'item',
    sortable: true,
    title: 'جنس',
  },
  {
    align: 'start',
    key: 'quantity',
    sortable: true,
    title: 'تعداد',
  },
  {
    align: 'start',
    key: 'price',
    sortable: true,
    title: 'قیمت',
  },
  {
    align: 'start',
    key: 'total_amount',
    sortable: true,
    title: 'جمله مبلغ',
  },
  {
    align: 'start',
    key: 'created_at',
    sortable: true,
    title: 'تاریخ',
  },
  {
    align: 'start',
    key: 'remarks',
    sortable: true,
    title: 'تفصیل',
  },
])

const onSubmit = () => {
  if(!ItemFormModel.item) { ItemFormModel.Validation.item = true } else { ItemFormModel.Validation.item = false }
  if(!ItemFormModel.stock) { ItemFormModel.Validation.stock = true } else { ItemFormModel.Validation.stock = false }
  if(!ItemFormModel.quantity) { ItemFormModel.Validation.quantity = true } else { ItemFormModel.Validation.quantity = false }
  if(! ItemFormModel.Validation.quantity && ! ItemFormModel.Validation.item && ! ItemFormModel.Validation.stock)
  {
    ItemFormModel.Storeloading=  true
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'store_new_item_wastage',
    }, ItemFormModel))
      .then(res=>{
        ReportModels.ShowSuccessMsg = true
        ItemFormModel.ClearForm()
        isDialogVisible.value = false

        //DataRows.value = res.data.data
      })
      .catch(error=>{
        ReportModels.ErrorMsg = error.response.data.message
        ReportModels.ShowErrorMsg = true
        ItemFormModel.Storeloading = false
      })
  }
}

onBeforeMount(async() => {
  if(!Items.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_items_as_items',
      })))
    }`)
      .then(Response=>{
        Items.value = Response.data.data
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
        Stocks.value = Response.data.data
      })
  }
  
})

const LoadData = () => {
  ReportModels.Loading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify(Object.assign({},
      {
        _class: 'StockReports',
        _method_name: 'get_item_wastages',
      }, ReportModels))))
  }`)
    .then(Response=>{
      DataRows.value = Response.data.data
    })
    .finally(()=> ReportModels.Loading = false)
}

const PrintReportFn = () => {
  print('/print/report_printout', {
    info: '',
    title: 'ضایعاتو راپور',
    header: function (){
      let Header = ''

      Header += `
      <tr>
        <th>No</th>
        <th>ګدام</th>
        <th>جنس</th>
        <th>تعداد</th>
        <th>قیمت</th>
        <th>جمله مبلغ</th>
        <th>تفصیل</th>
        </tr>
      `
      
      return Header
    },
    data: function(){
      let Rows = ''

      DataRows.value.forEach(function(item, index){
        Rows +=` <tr> `
        Rows +=` <td> ${ index +1 } </td> `
        Rows +=` <td> ${ item.stock.name } </td> `
        Rows +=` <td> ${ item.item.name } </td> `
        Rows +=` <td> ${ item.quantity } ${ item.item.unit.name } </td> `
        Rows +=` <td> ${ item.price } ${ item.currency.symbol }</td> `
        Rows +=` <td> ${ item.price * item.quantity } ${ item.currency.symbol }</td> `
        Rows +=` <td> ${ item.remarks || '' } </td> `
        Rows +=` </tr> `
      })

      return Rows
    },
  })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
