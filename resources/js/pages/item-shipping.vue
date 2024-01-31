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
    <VCard>
      <VCardTitle>اجناسو صادرول</VCardTitle>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VRow class="pt-10">
              <VCol cols="12">
                <VAutocomplete
                  v-model="ExportModel.customer"
                  :items="Customers"
                  item-title="name"
                  item-value="id"
                  label="مشتري"
                  :error="ExportModel.Validation.customer"
                />
              </VCol>
              <VCol cols="12">
                <VAutocomplete
                  v-model="ExportModel.branch"
                  label="برانچ"
                  :items="Branches"
                  :error="ExportModel.Validation.branch"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="ExportModel.port_no"
                  label="فورټ نمبر"
                />
              </VCol>
              <VCol cols="12">
                <VTextField
                  v-model="ExportModel.route"
                  :error="ExportModel.Validation.route"
                  label=" راوټ"
                />
              </VCol>
              <VCol cols="6">
                <VTextField
                  v-model="ExportModel.date"
                  type="date"
                  :error="ExportModel.Validation.date"
                  label="تاریخ"
                />
              </VCol>
              <VCol cols="6">
                <VTextField
                  v-model="ExportModel.export_no"
                  type="text"
                  :error="ExportModel.Validation.export_no"
                  label="Export No"
                />
              </VCol>
              <VCol cols="12">
                <VTextarea
                  v-model="ExportModel.remarks"
                  label="تفصیل"
                />
              </VCol>
              <VCol cols="4">
                <VBtn
                  block
                  color="asd"
                  @click="detailsDialog = true"
                >
                  اجناس
                </VBtn>
              </VCol>
              <VCol cols="4">
                <VBtn
                  :loading="ExportModel.StoreLoading"
                  block
                  @click="onSubmit"
                >
                  ثبت
                </VBtn>
              </VCol>
              <VCol cols="4">
                <VBtn
                  color="secondary"
                  block
                >
                  <VIcon icon="tabler-refresh" />
                </VBtn>
              </VCol>
            </VRow>
          </VCol>
          <VCol cols="9">
            <VTable>
              <thead>
                <tr>
                  <th>.</th>
                  <th>#</th>
                  <th>مشتري</th>
                  <th>Export No</th>
                  <th>صادر تاریخ</th>
                  <th>برانچ</th>
                  <th>فورټ</th>
                  <th>راوټ</th>
                  <th>تفصیل</th>
                  <th>حالت</th>
                </tr>
              </thead>
              <tbody>
                <template
                  v-for="(ipackage,index) in ExportedItemPackages"
                  :key="index"
                >
                  <tr>
                    <td>
                      <div class="d-flex gap-1">
                        <IconBtn
                          @click="(ExpenseDialog = true,
                                   ExpenseModel.id = ipackage.id,
                                   ExternalExpenses = ipackage.expenses,
                                   ReportModels.status = ipackage.status
                          )"
                        >
                          <VIcon
                            color="primary"
                            icon="tabler-file-dollar"
                          />
                        </IconBtn>
                        <IconBtn
                          :disabled="ipackage.status==1"
                          @click="deleteDialog = true, ReportModels.id = ipackage.id"
                        >
                          <VIcon icon="tabler-checks" />
                        </IconBtn>
                        <IconBtn @click="ipackage.is_expand = !ipackage.is_expand">
                          <VIcon :icon="ipackage.is_expand ? 'tabler-circle-minus' : 'tabler-circle-plus'" />
                        </IconBtn>
                      </div>
                    </td>
                    <td>{{ index+1 }}</td>
                    <td>{{ ipackage.customer.name }}</td>
                    <td>{{ ipackage.export_no }}</td>
                    <td>{{ new Date(ipackage.created_at).toLocaleDateString('en-Za') }}</td>
                    <td>{{ ipackage.branch }}</td>
                    <td>{{ ipackage.port_no }}</td>
                    <td>{{ ipackage.route }}</td>
                    <td>{{ ipackage.remarks }}</td>
                    <td>
                      <VChip
                        v-if="ipackage.status ==0"
                        color="primary"
                      >
                        pending
                      </VChip>
                      <VChip
                        v-else
                        color="success"
                      >
                        Exported
                      </VChip>
                    </td>
                  </tr>
                  <tr
                    v-show="ipackage.is_expand"
                    style="background-color: rgb(255 196 118 / 29%) !important;"
                  >
                    <th
                      colspan="4"
                      style="text-align: center;"
                    >
                      اجناس
                    </th>
                  </tr>
                  <tr
                    v-show="ipackage.is_expand"
                    style="background-color: rgb(255 196 118 / 29%) !important;"
                  >
                    <th>جنس</th>
                    <th>تعداد / وزن</th>
                    <th>قیمت</th>
                    <th>جمله</th>
                  </tr>
                  <template
                    v-for="(item,i) in ipackage.details"
                    :key="i"
                  >
                    <tr
                      v-show="ipackage.is_expand "
                      v-if="ipackage.id == item.item_export_id"
                      style="background-color: rgb(255 146 0 / 7%) !important;"
                    >
                      <td>{{ item.item.name }}</td>
                      <td>{{ item.quantity }} {{ item.unit.name }}</td>
                      <td><code>{{ Number(item.price).toFixed(2) }}</code></td>
                      <td><code>{{ Number(item.price * item.quantity ).toFixed(2) }}</code></td>
                    </tr>
                  </template>
                </template>
              </tbody>
            </VTable>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- 👉 Delete Dialog  -->
    <VDialog
      v-model="deleteDialog"
      max-width="500px"
    >
      <VCard>
        <VCardTitle class="pa-10">
          ایا تاسي مطمین یاست
        </VCardTitle>

        <VCardActions>
          <VSpacer />

          <VBtn
            color="error"
            variant="outlined"
            @click="deleteDialog = false"
          >
            کنسل 
          </VBtn>

          <VBtn
            color="success"
            variant="elevated"
            @click="confirmExportFn"
          >
            تایید کول
          </VBtn>

          <VSpacer />
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog
      v-model="ExpenseDialog"
      scrollable
      max-width="750"
      max-height="600"
      min-height="800"
    >
      <!-- Dialog Activator -->
      <template #activator="" />

      <!-- Dialog close btn -->
      <DialogCloseBtn @click="ExpenseDialog = !ExpenseDialog" />

      <!-- Dialog Content -->
      <VCard>
        <VCardItem class="pb-5">
          <VCardTitle>خارجي مصارفات</VCardTitle>
        </VCardItem>

        <VDivider />
        <VCardText style="block-size: 650px;">
          <VRow>
            <VCol cols="4">
              <VRow>
                <VCol cols="12">
                  <VAutocomplete
                    v-model="ExpenseModel.expense"
                    :items="ExpenseCodes"
                    item-title="name"
                    :error="ExpenseModel.Validation.expense"
                    return-object=""
                    item-value="id"
                    label="مصرف کود انتخاب"
                    :readonly="ReportModels.status > 0"
                  />
                </VCol>
                <VCol cols="12">
                  <VSelect
                    v-model="ExpenseModel.currency"
                    label="اسعار"
                    :error="ExpenseModel.Validation.currency"
                    return-object=""
                    :items="Currencies"
                    item-title="label"
                    item-value="value"
                    :readonly="ReportModels.status > 0"
                  />
                </VCol>
                <VCol cols="12">
                  <VTextField
                    v-model="ExpenseModel.amount"
                    label="مبلغ"
                    type="number"
                    :error="ExpenseModel.Validation.amount"
                    :readonly="ReportModels.status > 0"
                  />
                </VCol>
                <VCol cols="12">
                  <VBtn
                    block
                    :loading="ExpenseModel.StoreLoading"
                    @click="onExpenseSubmit"
                  >
                    ثبت
                  </VBtn>
                </VCol>
              </VRow>
            </VCol>
            <VCol cols="8">
              <VTable
                title="خارجي مصارفات"
                fixed-header
              >
                <thead>
                  <tr>
                    <th>No.</th>
                    <th>مصرف کود</th>
                    <th>مبلغ</th>
                    <th>تاریخ</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(expense,index) in ExternalExpenses"
                    :key="index"
                  >
                    <td>{{ index + 1 }}</td>
                    <td>{{ expense.expense.name }}</td>
                    <td>{{ expense.amount }} {{ expense.currency.symbol }}</td>
                    <td>{{ new Date(expense.created_at).toLocaleDateString('en-ZA') }}</td>
                  </tr>
                </tbody>
              </VTable>
            </VCol>
          </VRow>
        </VCardText>

        <VDivider />

        <VCardText class="d-flex justify-end flex-wrap gap-3 pt-5" />
      </VCard>
    </VDialog>
    <VDialog
      v-model="detailsDialog"
      scrollable
      max-width="1150"
      max-height="600"
      min-height="800"
    >
      <!-- Dialog Activator -->
      <template #activator="" />

      <!-- Dialog close btn -->
      <DialogCloseBtn @click="detailsDialog = !detailsDialog" />

      <!-- Dialog Content -->
      <VCard>
        <VCardItem class="pb-5">
          <VCardTitle>د اجناسو لیست</VCardTitle>
        </VCardItem>

        <VDivider />
        <VCardText style="block-size: 350px;">
          <VBtn
            class="mb-5"
            @click="AddItemToExportFn"
          >
            جنس اضافه کول
          </VBtn>
          <VDivider />

          <VRow>
            <VCol cols="12">
              <VTable
                density="compact"
                fixed-footer
                fixed-header
                hover
              >
                <thead>
                  <tr>
                    <th>No.</th>
                    <th>جنس نوم</th>
                    <th>ګدام</th>
                    <th> تعداد</th>
                    <th>قیمت</th>
                    <th>جمله</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(item,i) in ExportModel.ExportItems"
                    :key="i"
                    style="background-color: #00000014;"
                  >
                    <td style="width: 20px;">
                      <div style="display: flex; align-items: center;">
                        <div>  {{ i+1 }}</div>
                        <IconBtn
                          :disabled="i == 0"
                          @click="ExportModel.ExportItems.splice(i,1)"
                        >
                          <VIcon
                            size="20"
                            icon="tabler-x"
                          />
                        </IconBtn>
                      </div>
                    </td>
                    <td style="width: 200px;padding-top: 15px;padding-bottom: 15px;"> 
                      <VAutocomplete
                        v-model="item.item"
                        item-title="name"
                        item-value="id"
                        return-object=""
                        :items="Items"
                        label="جنس انتخاب"
                        @update:model-value="( item.stock = Stocks.filter(s => s.is_default == 1 && s.type == injectStockType($event) )[0] ), ( item.unit = $event.unit ), GetPriceOfItemFn($event,item.stock,item.unit,item)"
                      />
                    </td>
                    <td style="width: 250px; padding-top: 15px;padding-bottom: 15px;"> 
                      <VSelect
                        v-model="item.stock"
                        type="number"
                        item-title="name"
                        item-value="id"
                        return-object=""
                        :items="Stocks"
                        label="ګدام انتخاب"
                        @update:model-value="GetPriceOfItemFn(item.item,item.stock,$event,item)"
                      />  
                    </td>
                    <td style="width: 300px;padding-top: 15px;padding-bottom: 15px;"> 
                      <VTextField
                        v-model="item.quantity"
                        type="number"
                        step="0.001"
                        label="تعداد"
                      >
                        <template #append>
                          <VMenu
                            v-model="item.UnitMenu"
                            :close-on-content-click="false"
                            location="middle"
                          >
                            <template #activator="{ props }">
                              <VBtn
                                color="dark"
                                height="20px"
                                style="font-size: 12px;"
                                v-bind="props"
                              >
                                {{ item.unit?.name }}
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
                    </td>
                    <td style="width: 200px;padding-top: 15px;padding-bottom: 15px;"> 
                      <VTextField 
                        v-model="item.price"
                        label="قیمت"
                        type="number"
                        step="0.01"
                      />  
                    </td>
                    <td>
                      {{ item.price * item.quantity }}
                    </td>
                  </tr>
                </tbody>
              </VTable>
            </VCol>
          </VRow>
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import print from '@/plugins/print'


const deleteDialog = ref(false)
const ExpenseDialog = ref(false)
const detailsDialog = ref(false)
const ItemPackages = ref([])
const Customers = ref(undefined)
const ExpenseCodes = ref(undefined)
const Currencies = ref(undefined)
const Items = ref(undefined)
const Stocks = ref(undefined)
const Units = ref(undefined)



const ExternalExpenses = ref([])
const ExportedItemPackages = ref(undefined)

const Branches = ref([
  "Afghanistan",
  "Armenia",
  "Azerbaijan",
  "Bahrain",
  "Bangladesh",
  "Bhutan",
  "Brunei",
  "Cambodia",
  "China",
  "Cyprus",
  "Georgia",
  "India",
  "Indonesia",
  "Iran",
  "Iraq",
  "Israel",
  "Japan",
  "Jordan",
  "Kazakhstan",
  "Kuwait",
  "Kyrgyzstan",
  "Laos",
  "Lebanon",
  "Malaysia",
  "Maldives",
  "Mongolia",
  "Myanmar (Burma)",
  "Nepal",
  "North Korea",
  "Oman",
  "Pakistan",
  "Palestine",
  "Philippines",
  "Qatar",
  "Russia",
  "Saudi Arabia",
  "Singapore",
  "South Korea",
  "Sri Lanka",
  "Syria",
  "Taiwan",
  "Tajikistan",
  "Thailand",
  "Timor-Leste (East Timor)",
  "Turkey",
  "Turkmenistan",
  "United Arab Emirates",
  "Uzbekistan",
  "Vietnam",
  "Yemen",
  "Badakhshan",
  "Badghis",
  "Baghlan",
  "Balkh",
  "Bamyan",
  "Daykundi",
  "Farah",
  "Faryab",
  "Ghazni",
  "Ghor",
  "Helmand",
  "Herat",
  "Jowzjan",
  "Kabul",
  "Kandahar",
  "Kapisa",
  "Khost",
  "Kunar",
  "Kunduz",
  "Laghman",
  "Logar",
  "Maidan Wardak",
  "Nangarhar",
  "Nimruz",
  "Nuristan",
  "Paktia",
  "Paktika",
  "Panjshir",
  "Parwan",
  "Samangan",
  "Sar-e Pol",
  "Takhar",
  "Urozgan",
  "Zabul",
],
)

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
  id: null,
  currency: null,
  status: 0,
})

const ExpenseModel = reactive({
  expense: null,
  currency: null,
  amount: null,
  StoreLoading: false,
  id: null,
  Validation: {
    expense: false,
    currency: false,
    amount: false,
  },
  ClearForm: function(){
    this.expense = null
    this.currency = null
    this.amount = null
    this.StoreLoading = false
  },
})

const ExportModel = reactive({
  package: null,
  customer: null,
  branch: null,
  port_no: null,
  export_no: `E-00-${ new Date().toLocaleDateString('en-Za').substr(0, 7).replace('/', '-') }`,
  route: null,
  date: new Date().toISOString().split('T')[0],
  remarks: null,
  StoreLoading: false,
  ExportItems: [
    {
      item: null,
      stock: null,
      quantity: null,
      price: null,
      total_amount: null,
      UnitMenu: false,
    },
  ],
  ClearForm: function()
  {
    this.package = null
    this.customer = null
    this.branch = null
    this.port_no = null
    this.export_no = null
    this.route = null
    this.date = new Date().toISOString().split('T')[0]
    this.remarks = null
    this.StoreLoading = false
    this.ExportItems = [
      {
        item: null,
        stock: null,
        quantity: null,
        price: null,
        total_amount: null,
        UnitMenu: false,
      },
    ]
  },
  Validation: {
    package: false,
    export_no: false,
    branch: false,
    date: false,
    port_no: false,
    customer: false,
  },
})

const onSubmit = () => {
  if(!ExportModel.branch){ ExportModel.Validation.branch = true } else { ExportModel.Validation.branch = false }
  if(!ExportModel.customer){ ExportModel.Validation.customer = true } else { ExportModel.Validation.customer = false }
  if(!ExportModel.date){ ExportModel.Validation.date = true } else { ExportModel.Validation.date = false }
  if(!ExportModel.export_no){ ExportModel.Validation.export_no = true } else { ExportModel.Validation.export_no = false }
  if(!ExportModel.Validation.customer&&!ExportModel.Validation.export_no&&!ExportModel.Validation.branch&&!ExportModel.Validation.date)
  {
    ExportModel.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'export_new_package',
      _validation_class: 'CreateExportRequest',
    }, ExportModel))
      .then(res=>{

        ExportModel.StoreLoading = false
        ReportModels.ShowSuccessMsg = true

        let items = ExportModel.ExportItems,
          customer = Customers.value.filter(c => c.id == ExportModel.customer)[0].name,
          branch = ExportModel.branch
        
        print('/print/gate_pass_printout', {
          items: function(){
            let itemRows = ''
            items.forEach(item=>{
              itemRows += `<li> <span> ${ item.item.name } |</span>&nbsp;&nbsp;<span><code>${ item.quantity }</code> ${ item.unit.name }</span> </li>`
            })
            
            return itemRows
          },
          customer: customer,
          branch: branch,
        })

        ExportModel.ClearForm()

      })
      .catch(error=>{
        ExportModel.StoreLoading = false
        ReportModels.ErrorMsg = error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}



const injectStockType = item => {
  if(item.is_raw) return 'raw-item'
  else if(item.is_packaging) return 'packaging-item'
  else if(item.is_product) return 'product-item'
  else if(item.is_semi_raw) return 'semi-raw-item'
}

const onExpenseSubmit = () => {
  if(!ExpenseModel.expense){ ExpenseModel.Validation.expense = true } else { ExpenseModel.Validation.expense }
  if(!ExpenseModel.currency){ ExpenseModel.Validation.currency = true } else { ExpenseModel.Validation.currency }
  if(!ExpenseModel.amount){ ExpenseModel.Validation.amount = true } else { ExpenseModel.Validation.amount }
  if(ExpenseModel.id&&!ExpenseModel.Validation.amount&&!ExpenseModel.Validation.currency&&!ExpenseModel.Validation.expense)
  {
    ExpenseModel.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'add_external_expense_to_export',
    },
    ExpenseModel,
    ))
      .then(res=>{
        ExpenseModel.ClearForm()
        ReportModels.ShowSuccessMsg = true
        ExportedItemPackages.value = res.data.data
        ExternalExpenses.value = res.data.data.filter(e => e.id == ExpenseModel.id)[0]?.expenses
      })
      .catch(error=>{
        ExpenseModel.StoreLoading = false
        ReportModels.ErrorMsg = error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}

const GetPriceOfItemFn = (item, stock, unit, Item) => 
{
  if(
    stock?.inventory.some(i => i.item_id == item?.id)
  )
  {
    const inventory = stock?.inventory.filter(i => i.item_id == item?.id)[0]

    if(item?.unit_id ==unit?.id)
      return Item.final_price =  Item.price =  Number( inventory?.price).toFixed(2) 

    else 
      return Item.final_price = Item.price =  Number(inventory?.price * item?.units.filter(u => u.unit_id == unit.id)[0]?.equivalent / item?.units.filter(u => u.unit_id == unit.id)[0]?.quantity).toFixed(2)
  } 
}


const confirmExportFn  = () => {
  if(ReportModels.id){
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'confirm_exporting',
      id: ReportModels.id,
    }))
      .then(res=>{
        deleteDialog.value = false
        ExportedItemPackages.value = res.data.data
      })
  }
}

const AddItemToExportFn = () => {
  ExportModel.ExportItems.push({
    item: null,
    stock: null,
    quantity: null,
    price: null,
    total_amount: null,
    UnitMenu: false,
  })
}

onBeforeMount(async () => {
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
  if(!ExportedItemPackages.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_exported_item_report',
      }))
    }`)
      .then(Response=>{
        ExportedItemPackages.value = Response.data.data
      })
  }
  if(!ExpenseCodes.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_expense_codes_as_items',
      }))
    }`)
      .then(Response=>{
        ExpenseCodes.value = Response.data.data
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
        Items.value = Response.data.data.filter(item =>  item.is_raw == 0 && item.is_packaging == 0)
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
        Stocks.value = Response.data.data.filter(s => s.type != 'raw-item' && s.type !='extra-item')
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
