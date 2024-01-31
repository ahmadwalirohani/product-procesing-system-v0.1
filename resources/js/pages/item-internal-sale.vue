

<template>
  <VRow>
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
    <!-- 👉 InvoiceEditable -->
    <VCol
      cols="12"
      md="10"
    >
      <VCard>
        <VDivider />

        <VCardText>
          <div
            class="ma-sm-4 v-row"
            style="justify-content: space-between;"
          >
            <div>
              <h2 class="text-base text-h3 ps-font font-weight-medium mb-6">
                اجناسو فروش
              </h2>
            </div>
            <div style="display:flex;margin-left: 200px;">
              <VMenu
                v-model="ReportModels.SaleMenu"
                :close-on-content-click="false"
                location="middle"
              >
                <template #activator="{ props }">
                  <VBtn
                    color="indigo"
                    v-bind="props"
                    block
                    class="mt-4"
                    title="Search Sale Bills"
                  >
                    <VIcon icon="tabler-list-search" />
                  </VBtn>
                </template>

                <VCard
                  min-width="300"
                  min-height="500"
                >
                  <VCardText>
                    <VTextField
                      v-model="ReportModels.bill_no"
                      label="پر فروش بیل  پلټنه"
                    >
                      <template #append>
                        <VBtn
                          :loading="ReportModels.StoreLoading"
                          @click="SearchBillFn"
                        >
                          <VIcon icon="tabler-search" />
                        </VBtn>
                      </template>
                    </VTextField>
                  </VCardText>
                  <VCardText>
                    <VList
                      lines="three"
                      select-strategy="single-leaf"
                      max-height="350"
                    >
                      <VListItem
                        v-for="(sale,index) in Sales"
                        :key="sale.id"
                        :value="sale.id"
                        ripple="wave"
                        @click="SetSale(sale,index)"
                      >
                        <VListItemTitle> #{{ sale.bill_no }} &nbsp;&nbsp;&nbsp; {{ new Date(sale.created_at).toDateString() }}  </VListItemTitle>
                      </VListItem>
                    </VList>
                  </VCardText>
                </VCard>
              </VMenu>
              <VMenu
                v-model="ReportModels.ExportMenu"
                :close-on-content-click="false"
                location="middle"
              >
                <template #activator="{ props }">
                  <VBtn
                    color="indigo"
                    v-bind="props"
                    block
                    class="mt-4 mr-10"
                    title="Search Exports"
                  >
                    <VIcon icon="tabler-report-search" />
                  </VBtn>
                </template>

                <VCard
                  min-width="300"
                  min-height="500"
                >
                  <VCardText>
                    <VTextField
                      v-model="ReportModels.export_no"
                      label="د صارداتو پلټنه"
                    >
                      <template #append>
                        <VBtn
                          :loading="ReportModels.StoreLoading"
                          color="asd"
                          @click="SearchExportFn"
                        >
                          <VIcon icon="tabler-search" />
                        </VBtn>
                      </template>
                    </VTextField>
                  </VCardText>
                  <VCardText>
                    <VList
                      lines="three"
                      select-strategy="single-leaf"
                      max-height="350"
                    >
                      <VListItem
                        v-for="(exp,index) in Exports"
                        :key="exp.id"
                        :value="exp.id"
                        ripple="wave"
                        @click="SetExport(exp,index)"
                      >
                        <VListItemTitle> #{{ exp.export_no }} &nbsp;&nbsp;&nbsp; {{ new Date(exp.created_at).toDateString() }}  </VListItemTitle>
                      </VListItem>
                    </VList>
                  </VCardText>
                </VCard>
              </VMenu>
            </div>
          </div>
          <VRow>
            <VCol cols="4">
              <VAutocomplete  
                v-model="SaleModel.customer"
                placeholder="مشتري"
                return-object
                :error="SaleModel.Validation.customer"
                class="mb-6"
                filled
                :items="Customers"
                item-title="name"
                item-value="id"
                density="compact"
                :readonly="SaleModel.is_update || SaleModel.is_export"
                variant="filled"
                @update:model-value="SaleModel.balance = $event.balancies.filter(b => b.currency_id == SaleModel.currency )[0]?.balance"
              />
            </VCol>
            <VCol cols="3">
              <VSelect
                v-model="SaleModel.currency"
                label="اسعار"
                :error="SaleModel.Validation.currency"
                :items="Currencies"
                item-title="label"
                item-value="value"
                variant="filled"
                :readonly="SaleModel.is_update"
                @update:model-value=" GetExpenseOfExport($event),SaleModel.balance = Customers.filter(s => s.id == SaleModel.customer?.id)[0]?.balancies.filter(b => b.currency_id == $event)[0]?.balance "
              />
            </VCol>
            <VCol cols="2">
              <VTextField
                v-model="SaleModel.bill_no"
                type="number"
                :error="SaleModel.Validation.bill_no"
                readonly
                label="بیل نمبر"
                variant="filled"
              />
            </VCol>
            <VCol cols="3">
              <VTextField
                v-model="SaleModel.date"
                type="date"
                label="تاریخ"
                variant="filled"
                :readonly="SaleModel.is_update"
              />
            </VCol>
          </VRow>
        </VCardText>

        <VDivider />

        <!-- 👉 Add purchased products -->
        <VCardText class="add-products-form">
          <div class="my-4 ma-sm-4">
            <div class="add-products-header mb-4 d-none d-md-flex ps-5 pe-16">
              <VRow class="font-weight-medium">
                <VCol
                  cols="12"
                  md="3"
                >
                  <span class="text-base">
                    جنس
                  </span>
                </VCol>

                <VCol
                  cols="12"
                  md="3"
                >
                  <span class="text-base">
                    ګدام
                  </span>
                </VCol>

                <VCol
                  cols="12"
                  md="2"
                >
                  <span class="text-base">
                    تعداد / وزن
                  </span>
                </VCol>

                <VCol
                  cols="12"
                  md="2"
                >
                  <span class="text-base">
                    قیمت
                  </span>
                </VCol>
                <VCol
                  cols="12"
                  md="2"
                >
                  <span class="text-base">
                    جمله
                  </span>
                </VCol>
              </VRow>
            </div>

            <VCard
              v-for="(item,index) in SaleModel.Items"
              :key="index"
              flat
              border
              class="d-flex flex-row"
            >
              <!-- 👉 Left Form -->
              <div class="pa-5 flex-grow-1">
                <VRow>
                  <VCol
                    cols="12"
                    md="3"
                  >
                    <VAutocomplete          
                      v-model="item.item"
                      label="جنس انتخاب"
                      class="mb-3"
                      :items="Items"
                      item-title="name"
                      item-value="id"
                      return-object=""
                      :readonly="SaleModel.is_export"
                      @update:model-value="item.stock = Stocks.filter(s => ($event.is_raw?s.is_default == 1 && s.type == 'raw-item':s.is_default == 1 && s.type == 'processed-item'))[0] , item.unit = $event.unit,GetPriceOfItemFn($event,item.stock,item.unit,item)"
                    />
                  </VCol>

                  <VCol
                    cols="12"
                    md="3"
                    sm="4"
                  >
                    <VSelect
                      v-model="item.stock"
                      type="number"
                      :items="Stocks?.filter(s => (item.item?.is_raw?s.is_default == 1 && s.type == 'raw-item':s.is_default == 1 && s.type == 'processed-item'))"
                      item-title="name"
                      item-value="id"
                      return-object=""
                      label="ګدام انتخاب"
                      :readonly="SaleModel.is_export"
                      @update:model-value="GetPriceOfItemFn(item.item,$event,item.unit,item)"
                    />
                  </VCol>

                  <VCol
                    cols="12"
                    md="2"
                    sm="4"
                  >
                    <VTextField
                      v-model="item.quantity"
                      label="تعداد"
                      type="number"
                      :readonly="SaleModel.is_export"
                    >
                      <template #details>
                        <VMenu
                          v-model="item.UnitMenu"
                          :close-on-content-click="false"
                          location="middle"
                        >
                          <template #activator="{ props }">
                            <VBtn
                              color="dark"
                              class="mr-10 secondary"
                              height="20px"
                              style="font-size: 12px;"
                              :disabled="SaleModel.is_export"

                              v-bind="props"
                            >
                              {{ item.item?.unit?.name }}
                            </VBtn>
                          </template>

                          <VCard min-width="300">
                            <VCardText class="pa-md">
                              <VSelect 
                                v-model="item.unit"
                                label="واحد"
                                :items="Units?.filter(u => (u.id == item.item?.unit_id) || (item.item?.units.some(e => e.unit_id == u.id)) )"
                                item-value="id"
                                return-object
                                item-title="name"
                                @update:model-value="GetPriceOfItemFn(item.item,item.stock,$event,item)"
                              />
                            </VCardText>
                          </VCard>
                        </VMenu>
                      </template>
                    </VTextField>
                  </VCol>

                  <VCol
                    cols="12"
                    md="2"
                    sm="4"
                  >
                    <VTextField
                      v-model="item.price"
                      type="number"
                      label="قیمت"
                    >
                      <template #details>
                        <div style="direction: rtl !important;">
                          <div>نرخ: <code class="text-md">{{ ((item.final_price)||0) +' '+ (Currencies?.filter(c => c.currency_id == SaleModel.currency)[0]?.symbol || '') }}</code> </div>
                          <div>ګټه: <code class="text-md">{{ ((item.price - item.final_price)||0) -(+Number(SaleModel.total_expense / SaleModel.Items.reduce((p,c) => p + (+c.quantity),0)).toFixed(2)) +' '+ (Currencies?.filter(c => c.currency_id == SaleModel.currency)[0]?.symbol || '') }}</code> </div>
                          <div v-if="SaleModel.is_export">
                            مصرف: <code class="text-md"> {{ Number(SaleModel.total_expense / SaleModel.Items.reduce((p,c) => p + (+c.quantity),0)).toFixed(2) }} {{ '' || '' }}</code>
                          </div>
                        </div>
                      </template>
                    </VTextField>
                  </VCol>
                  <VCol
                    cols="12"
                    md="2"
                  >
                    <VTextField
                      rows="2"
                      :model-value="(item.price * item.quantity)"
                      label="جمله مبلغ"
                    >
                      <template #details>
                        <div style="direction: rtl !important;">
                          <div>
                            ګټه: <code class="text-md">
                              {{ item.profit = ((item.price - item.final_price)||0) * item.quantity -(+Number(SaleModel.total_expense / SaleModel.Items.reduce((p,c) => p + (+c.quantity),0) * item.quantity).toFixed(2)) }} 
                              {{ (Currencies?.filter(c => c.currency_id == SaleModel.currency)[0]?.symbol || '') }}
                            </code>
                          </div>
                          <div v-if="SaleModel.is_export">
                            مصرف: <code class="text-md"> {{ Number(SaleModel.total_expense / SaleModel.Items.reduce((p,c) => p + (+c.quantity),0) * item.quantity).toFixed(2) }} {{ '' || '' }}</code>
                          </div>
                        </div>
                      </template>
                    </VTextField>
                  </VCol>
                </VRow>
              </div>

              <!-- 👉 Item Actions -->
              <div class="d-flex flex-column justify-space-between border-s pa-1">
                <IconBtn>
                  <VIcon
                    size="20"
                    icon="tabler-x"
                    :disabled="SaleModel.Items.length == 0 || SaleModel.is_export"
                    @click="SaleModel.Items.splice(index,1)"
                  />
                </IconBtn>
              </div>
            </VCard>
          </div>

          <div class="mt-4 ma-sm-4">
            <VBtn
              :disabled="SaleModel.is_export"
              @click="AddItemFn"
            >
              جنس اضافه
            </VBtn>
          </div>

          <div class="mt-4 ma-sm-4">
            <VMenu
              v-model="VisitorMenu"
              :close-on-content-click="false"
              location="top"
            >
              <template #activator="{ props }">
                <VBtn
                  color="dark"
                  v-bind="props"
                >
                  کمیشنکار حساب
                </VBtn>
              </template>

              <VCard min-width="300">
                <VCardTitle>
                  کمیشنکار برخه
                </VCardTitle>
                <VCardText class="mt-5">
                  <VAutocomplete
                    v-model="SaleModel.VisitorPartition.visitor"
                    :items="Visitors"
                    item-title="name"
                    item-value="id"
                    label="کمیشنکار انتخاب"
                  />
                  <VTextField
                    v-model="SaleModel.VisitorPartition.amount"
                    label="مبلغ"
                    class="mt-5"
                    type="number"
                  />
                  <VRadioGroup
                    v-model="SaleModel.VisitorPartition.is_on_quantity"
                    inline
                  >
                    <VRadio
                      label="پر مقدار مبلغ"
                      value="true"
                    />
                    <VRadio
                      label="جمله حساب"
                      value="false"
                    />
                  </VRadioGroup>
                </VCardText>
              </VCard>
            </VMenu>
          </div>
        </VCardText>
      </VCard>
    </VCol>

    <!-- 👉 Right Column: Invoice Action -->
    <VCol
      cols="12"
      md="2"
    >
      <!-- 👉 Select payment method -->
      <VTextField
        v-model="SaleModel.balance"
        label="مشتري بیلانس"
        readonly=""
      />
      <VTextField
        label="جمله مبلغ"
        class="mt-3"
        :model-value="SaleModel.Items.reduce((p,c) => p + ( c.price * c.quantity ),0)"
        readonly=""
      />
      <VTextField
        v-if="SaleModel.is_export"
        v-model="SaleModel.total_expense"
        label="جمله مصارف"
        class="mt-3"
        readonly=""
      />

      <VTextField
        v-model="SaleModel.discount_amount"
        label="جمله تخفیف"
        class="mt-3"
        type="number"
      />

      <VTextarea
        v-model="SaleModel.remarks"
        label="توضیحات"
        class="mt-5"
      />
     

      <VCard class="mb-8 mt-5">
        <VCardText>
          <!-- 👉 Send Invoice -->
          <VBtn
            block
            prepend-icon="tabler-send"
            class="mb-2"
            :loading="SaleModel.StoreLoading"
            @click="onSubmit"
          >
            ثبت
          </VBtn>

          <!-- 👉 Preview -->
          <VBtn
            block
            color="default"
            variant="tonal"
            class="mb-2"
            @click="SaleModel.ClearForm()"
          >
            <VIcon icon="tabler-refresh" />
          </VBtn>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import print from '@/plugins/print'

const Customers = ref(undefined)
const Currencies = ref(undefined)
const Items = ref(undefined)
const Stocks = ref(undefined)
const Units = ref(undefined)
const Sales = ref([])
const Exports = ref([])
const Visitors = ref([])
const VisitorMenu = ref(false)
let ExportExpenses = []

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
  search: '',
  StoreLoading: false,
  SaleMenu: false,
  ExportMenu: false,
  bill_no: null,
  export_no: null,
})

const SaleModel = reactive({
  customer: null,
  bill_no: null,
  remarks: null,
  date: new Date().toISOString().split('T')[0],
  currency: null,
  is_update: false,
  discount_amount: 0,
  sale_id: null,
  is_export: false,
  export_id: null,
  Items: [
    {
      item: null,
      stock: null,
      price: null,
      quantity: null,
    },
  ],
  StoreLoading: false,
  total_amount: null,
  total_expense: 0,
  balance: null,
  ClearForm: function()
  {
    this.discount_amount = 0
    this.customer = null
    this.bill_no = (JSON.parse(localStorage.getItem('_SYSTEM_INFOS'))).sale_no
    this.remarks = null
    this.date =  new Date().toISOString().split('T')[0]
    this.currency = null
    this.is_update = false
    this.is_export = false
    this.export_id = null
    this.total_expense = 0
    this.sale_id = null
    this.Items = [
      {
        item: null,
        stock: null,
        price: null,
        quantity: null,
      },
    ],
    this.StoreLoading = false
    this.total_amount = null
    this.balance = null 
  },
  Validation: {
    customer: false,
    currency: false,
    bill_no: false,
    date: false,
  },
  VisitorPartition: {
    visitor: null,
    amount: null,
    is_on_quantity: 'false',
  },
})

const onSubmit = () => {
  if(!SaleModel.customer){ SaleModel.Validation.customer = true }else{ SaleModel.Validation.customer = false }
  if(!SaleModel.currency){ SaleModel.Validation.currency = true }else{ SaleModel.Validation.currency = false }
  if(!SaleModel.bill_no){ SaleModel.Validation.bill_no = true }else{ SaleModel.Validation.bill_no = false }
  if(!SaleModel.date){ SaleModel.Validation.date = true }else{ SaleModel.Validation.date = false }
  const isValid = SaleModel.Items.some(i => (i.price || i.quantity))

  if(isValid&&!SaleModel.Validation.date&&!SaleModel.Validation.customer&&!SaleModel.Validation.bill_no&&!SaleModel.Validation.currency)
  {
    SaleModel.StoreLoading=  true
    SaleModel.total_amount = SaleModel.Items.reduce( (p, c) => p + (c.price * c.quantity ), 0)
    axiosIns.post('/general/actions', Object.assign({}, SaleModel, {
      _class: 'StockActions',
      _method_name: `${ SaleModel.is_update? 'update': SaleModel.is_export ? 'store_from_export' : 'store_new' }_internal_sale`,
    }))
      .then(res=>{
        const details = SaleModel.Items
        const symbol = Currencies.value.filter(c => c.currency_id == SaleModel.currency)[0].symbol
        const customer = SaleModel.customer
        const date = new Date(SaleModel.date).toLocaleDateString()
        const discount_amount = SaleModel.discount_amount

        ReportModels.ShowSuccessMsg = true
        localStorage.setItem('_SYSTEM_INFOS', JSON.stringify(res.data))
        print('/print/invoice_printout', {
          name: customer.sname,
          phone: customer.phone,
          code: customer.code,
          date: date,
          total_amount: details.reduce( (p, c) => p + (c.price * c.quantity ), 0) + ' '+symbol,
          discount_amount: discount_amount + ' '+symbol,
          net_amount: (details.reduce( (p, c) => p + (c.price * c.quantity ), 0) -  discount_amount) + ' '+symbol,
          data: function()
          {
            let _Rows = ''
            details.forEach(function(item, index){
              _Rows += `<tr>`
              _Rows += `<td> ${ index+1 } </td>`
              _Rows += `<td> ${ item.item.name } </td>`
              _Rows += `<td> ${ item.price } ${ symbol }</td>`
              _Rows += `<td> ${ item.quantity } ${ item.unit.name } </td>`
              _Rows += `<td> ${ item.price * item.quantity } ${ symbol }</td>`
              _Rows += `</tr>`
            })
            
            return _Rows
          },
        })
          .then(res=>{
            SaleModel.ClearForm()
          })
       
      })
      .catch(error=>{
        ReportModels.ErrorMsg = error.response.data.message
        ReportModels.ShowErrorMsg = true
        SaleModel.StoreLoading = false
      })
  }
}

const AddItemFn = () => {
  SaleModel.Items.push({
    item: null,
    stock: null,
    price: null,
    quantity: null,
  })
}

const GetPriceOfItemFn = (item, stock, unit, Item) => 
{
  if(
    stock?.inventory.some(i => i.item_id == item?.id)
  )
  {
    const inventory = stock?.inventory.filter(i => i.item_id == item?.id)[0]

    if(item?.unit_id ==unit?.id)
      Item.final_price =  Item.price = exchange_currency(Currencies.value?.filter(c => c.currency_id == SaleModel.currency)[0]?.currency_id, Number(item?.is_raw? inventory?.price:inventory?.final_price) )
    else
      Item.final_price = Item.price = exchange_currency(Currencies.value?.filter(c => c.currency_id == SaleModel.currency)[0]?.currency_id, Number(item?.is_raw? inventory?.price:inventory?.final_price) * item?.units.filter(u => u.unit_id == unit.id)[0]?.equivalent / item?.units.filter(u => u.unit_id == unit.id)[0]?.quantity)
  
  } 
}

onBeforeMount(async() => {
  SaleModel.bill_no = (JSON.parse(localStorage.getItem('_SYSTEM_INFOS'))).sale_no
  if(!Customers.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Customer',
      }))
    }`)
      .then(Response=>{
        Customers.value = Response.data.data
      })
  }

  if(!Currencies.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_currency_rates',
      }))
    }`)
      .then(res=>{
        Currencies.value = res.data.filter(c => c.status == 1)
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
        Items.value = Response.data.data//.filter(i => i.is_raw == 1)
      })
  }
  if(!Stocks.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_stocks_inventory_as_items',
      })))
    }`)
      .then(Response=>{
        Stocks.value = Response.data.data//.filter(s => s.type == 'raw-item')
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

  if(!Visitors.value.length)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Commissioner',
      }))
    }`)
      .then(Response=>{
        Visitors.value = Response.data.data
      })
  }
})

function exchange_currency(currency, amount)
{
  let exchanged = amount
  const default_currency = Currencies.value?.filter(c => c.is_default)[0]
  if(currency == default_currency.currency_id)
  {
    return +Number(exchanged).toFixed(2)
  }
  Currencies.value?.forEach(c=>{
    if(currency == c.currency_id)
    {
      exchanged = ((c.rate / c.amount) / 1) * amount
    }
  })

  return +Number(exchanged).toFixed(2)
}

const GetExpenseOfExport = currency => {
  if(SaleModel.is_export, currency)
  {
    SaleModel.total_expense = 0
    
    ExportExpenses.forEach(expense => {
      const exp_currency = Currencies.value?.filter(c => c.currency_id == expense.currency_id)[0]
      const default_currency = Currencies.value?.filter(c => c.currency_id == currency)[0]
      if(expense.currency_id == currency) 
      {
        SaleModel.total_expense += Number(expense.amount)
      }
      else {
        Currencies.value?.forEach(c=>{
          if(exp_currency.currency_id == c.currency_id)
          {
            SaleModel.total_expense += ((c.rate / c.amount) / ( default_currency.rate / default_currency.amount )) * expense.amount
          }
        })
      }
    })
  }
}

const SearchBillFn = () => {
  ReportModels.StoreLoading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'search_sale_by_bill',
      bill_no: ReportModels.bill_no,
    })))
  }`)
    .then(Response=>{
      ReportModels.StoreLoading = false
      Sales.value = Response.data.data
    })
}

const SearchExportFn = () => {
  ReportModels.StoreLoading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'search_export_by_no',
      export_no: ReportModels.export_no,
    })))
  }`)
    .then(Response=>{
      ReportModels.StoreLoading = false
      Exports.value = Response.data.data
    })
}

const SetSale  = (sale, index) => {
  SaleModel.ClearForm()

  SaleModel.customer = Customers.value.filter( s => s.id == sale.customer_id )[0]
  SaleModel.currency = sale.currency_id
  SaleModel.balance =  SaleModel.customer.balancies.filter(b => b.currency_id == SaleModel.currency )[0]?.balance
  SaleModel.bill_no = sale.bill_no
  SaleModel.remarks = sale.remarks
  SaleModel.is_update = true
  SaleModel.sale_id = sale.id
  SaleModel.Items = sale.details.map(item => item = {
    id: item.id,
    item: Items.value.filter(i => i.id == item.item_id)[0],
    stock: Stocks.value.filter(s => s.id == item.stock_id)[0],
    quantity: item.quantity,
    price: item.price,
    unit: Units.value.filter(u => u.id == item.unit_id)[0],
    is_update: true,
    remarks: item.remarks,
  })
}


const SetExport  = (exp, index) => {
  SaleModel.ClearForm()
  SaleModel.customer = Customers.value.filter( s => s.id == exp.customer_id )[0]
  SaleModel.bill_no = (JSON.parse(localStorage.getItem('_SYSTEM_INFOS'))).sale_no
  SaleModel.remarks = exp.remarks
  SaleModel.is_export = true
  SaleModel.export_id = exp.id
  ExportExpenses = exp.expenses
  SaleModel.Items = exp.details.map(item => item = {
    id: item.id,
    item: Items.value.filter(i => i.id == item.item_id)[0],
    stock: Stocks.value.filter(s => s.id == item.stock_id)[0],
    quantity: item.quantity,
    price: item.price,
    final_price: item.price,
    unit: Units.value.filter(u => u.id == item.unit_id)[0],
  })
}
</script>

<style lang="sass">
.ps-font
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
