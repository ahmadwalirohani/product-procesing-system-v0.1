

<template>
  <div>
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
                  خریداري
                </h2>
              </div>
              <div style="display:flex;margin-left: 200px;">
                <VMenu
                  v-model="ReportModels.PurchaseMenu"
                  :close-on-content-click="false"
                  location="middle"
                >
                  <template #activator="{ props }">
                    <VBtn
                      color="indigo"
                      v-bind="props"
                      block
                      class="mt-4"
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
                        label="پر خریداري بیل  پلټنه"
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
                          v-for="(purchase,index) in Purchases"
                          :key="purchase.id"
                          :value="purchase.id"
                          ripple="wave"
                          @click="SetPurchase(purchase,index,'update')"
                        >
                          <VListItemTitle> #{{ purchase.bill_no }} &nbsp;&nbsp;&nbsp; {{ new Date(purchase.created_at).toDateString() }}  </VListItemTitle>
                        </VListItem>
                      </VList>
                    </VCardText>
                  </VCard>
                </VMenu>
                <VMenu
                  v-model="ReportModels.HoldPurchaseMenu"
                  :close-on-content-click="false"
                  location="middle"
                >
                  <template #activator="{ props }">
                    <VBtn
                      color="secondary"
                      title="Search Hold Purchases"
                      v-bind="props"
                      block
                    
                      class="mt-4 mr-10"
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
                        label="پر خریداري بیل  پلټنه"
                      >
                        <template #append>
                          <VBtn
                            :loading="ReportModels.StoreLoading"
                            @click="SearchHoldFn"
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
                          v-for="(purchase,index) in HoldPurchases"
                          :key="purchase.id"
                          :value="purchase.id"
                          ripple="wave"
                          @click="SetPurchase(purchase,index,'holded')"
                        >
                          <VListItemTitle> #{{ purchase.bill_no }} &nbsp;&nbsp;&nbsp; {{ new Date(purchase.created_at).toDateString() }}  </VListItemTitle>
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
                  v-model="PurchaseModel.supplier"
                  placeholder="خریدار"
                  return-object
                  :error="PurchaseModel.Validation.supplier"
                  class="mb-6"
                  :readonly="PurchaseModel.is_update"
                  filled
                  :items="Suppliers"
                  item-title="name"
                  item-value="id"
                  density="compact"
                  variant="filled"
                  @update:model-value="PurchaseModel.balance = $event.balancies.filter(b => b.currency_id == PurchaseModel.currency )[0]?.balance"
                />
              </VCol>
              <VCol cols="3">
                <VSelect
                  v-model="PurchaseModel.currency"
                  :readonly="PurchaseModel.is_update"
                  label="اسعار"
                  :error="PurchaseModel.Validation.currency"
                  :items="Currencies"
                  item-title="name"
                  item-value="id"
                  variant="filled"
                  @update:model-value="PurchaseModel.balance = Suppliers.filter(s => s.id == PurchaseModel.supplier?.id)[0]?.balancies.filter(b => b.currency_id == $event)[0]?.balance "
                />
              </VCol>
              <VCol cols="2">
                <VTextField
                  v-model="PurchaseModel.bill_no"
                  type="number"
                  :error="PurchaseModel.Validation.bill_no"
                  :readonly="PurchaseModel.is_update"
                  label="بیل نمبر"
                  variant="filled"
                />
              </VCol>
              <VCol cols="3">
                <VTextField
                  v-model="PurchaseModel.date"
                  :readonly="PurchaseModel.is_update"
                  type="date"
                  label="تاریخ"
                  variant="filled"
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
                v-for="(item,index) in PurchaseModel.Details"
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
                      <VSelect
                        v-model="PurchaseModel.Details[index].item"
                        item-title="name"
                        item-value="id"
                        return-object=""
                        :items="Items"
                        label="جنس انتخاب"
                        :readonly="item.is_update"
                        class="mb-3"
                        @update:model-value="( PurchaseModel.Details[index].stock = Stocks.filter(s => s.is_default == 1 && s.type == injectStockType($event) )[0] ), ( PurchaseModel.Details[index].unit = $event.unit )"
                      />
                    </VCol>

                    <VCol
                      cols="12"
                      md="3"
                      sm="4"
                    >
                      <VSelect
                        v-model="PurchaseModel.Details[index].stock"
                        type="number"
                        item-title="name"
                        item-value="id"
                        :readonly="item.is_update"
                        return-object=""
                        :items="Stocks"
                        label="ګدام انتخاب"
                      />
                    </VCol>

                    <VCol
                      cols="12"
                      md="2"
                      sm="4"
                    >
                      <VTextField
                        v-model="PurchaseModel.Details[index].quantity"
                        type="number"
                        step="0.001"
                        label="تعداد"
                        :readonly="PurchaseModel.is_holded"
                      >
                        <template #details>
                          <VMenu
                            v-model="PurchaseModel.Details[index].UnitMenu"
                            :close-on-content-click="false"
                            location="middle"
                          >
                            <template #activator="{ props }">
                              <VBtn
                                color="dark"
                                class="mr-10 secondary"
                                height="20px"
                                style="font-size: 12px;"
                                :disabled="PurchaseModel.is_holded"
                                v-bind="props"
                              >
                                {{ PurchaseModel.Details[index].unit?.name }}
                              </VBtn>
                            </template>

                            <VCard min-width="300">
                              <VCardText class="pa-md">
                                <VSelect 
                                  v-model="PurchaseModel.Details[index].unit"
                                  label="واحد"
                                  :items="Units?.filter(u => (u.id == PurchaseModel.Details[index].item?.unit_id) || (PurchaseModel.Details[index].item?.units.some(e => e.unit_id == u.id)) )"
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

                    <VCol
                      cols="12"
                      md="2"
                      sm="4"
                    >
                      <VTextField 
                        v-model="PurchaseModel.Details[index].price"
                        label="قیمت"
                        type="number"
                        step="0.01"
                        :readonly="PurchaseModel.is_holded"
                      >
                        <template #details>
                          <div style="direction: rtl !important;">
                            <div>مصارف : <code class="text-md">{{ PurchaseModel.expense_amount / PurchaseModel.Details.length }}</code></div>
                            <div v-if=" item.item && item?.item?.unit_id != item?.unit.id">
                              {{ item?.item?.unit?.name }} : <code class="text-md">
                                {{ (item.quantity / item?.item?.units[item.item.units.findIndex(u => u.unit_id == item?.unit?.id)]?.quantity) * item?.item?.units[item?.item?.units?.findIndex(u => u.unit_id == item?.unit?.id)]?.equivalent }}
                              </code>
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
                        readonly
                        :model-value="PurchaseModel.Details[index].price * PurchaseModel.Details[index].quantity"
                        label="جمله مبلغ"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      md="12"
                    >
                      <VTextField
                        v-model="PurchaseModel.Details[index].remarks"
                        rows="2"
                        density="compact"
                        label="تفصیل"
                      />
                    </VCol>
                  </VRow>
                </div>

                <!-- 👉 Item Actions -->
                <div class="d-flex flex-column justify-space-between border-s pa-1">
                  <IconBtn
                    :disabled="index == 0 || item.is_update"
                    @click="PurchaseModel.Details.splice(index,1)"
                  >
                    <VIcon
                      size="20"
                      icon="tabler-x"
                    />
                  </IconBtn>
                </div>
              </VCard>
            </div>

            <VRow>
              <VCol cols="2">
                <div class="mt-4 ma-sm-4">
                  <VBtn
                    :disabled="PurchaseModel.is_holded"
                    @click="AddItemToPurchaseFn"
                  >
                    جنس اضافه
                  </VBtn>
                </div>
              </VCol>
              <VCol cols="2">
                <div class="mt-4 ma-sm-4">
                  <VMenu
                    v-model="CommissionerMenu"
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
                          v-model="PurchaseModel.CommissionerPartition.commissioner"
                          :items="Commissioner"
                          item-title="name"
                          item-value="id"
                          label="کمیشنکار انتخاب"
                        />
                        <VTextField
                          v-model="PurchaseModel.CommissionerPartition.amount"
                          label="مبلغ"
                          class="mt-5"
                          type="number"
                        />
                        <VRadioGroup
                          v-model="PurchaseModel.CommissionerPartition.is_on_quantity"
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
              </VCol>
            </VRow>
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
          v-model="PurchaseModel.balance"
          label="خریدار بیلانس"
          readonly=""
        />
        <VTextField
          label="جمله مبلغ"
          class="mt-3"
          :model-value="PurchaseModel.Details.reduce((p,c)=> p + (c.quantity * c.price) ,0)"
          :hint="wordifyfa(PurchaseModel.Details.reduce((p,c)=> p + (c.quantity * c.price) ,0))"
          persistent-hint
          readonly=""
        />
        <VTextField
          v-model="PurchaseModel.expense_amount"
          label="مصارف مبلغ"
          class="mt-3"
          :hint="wordifyfa(PurchaseModel.expense_amount)"
          persistent-hint
        />
        <VTextarea
          v-model="PurchaseModel.remarks"
          label="تفصیل"
          class="mt-3"
        />
     

        <VCard class="mb-8 mt-5">
          <VCardText>
            <!-- 👉 Send Invoice -->
            <VBtn
              block
              prepend-icon="tabler-send"
              class="mb-2"
              :loading="PurchaseModel.StoreLoading"
              @click="CreatePurchaseFn"
            >
              ثبت
            </VBtn>
            <VBtn
              block
              prepend-icon="tabler-database"
              class="mb-2"
              color="detault"
              :loading="PurchaseModel.StoreLoading"
              :disabled="PurchaseModel.is_update || PurchaseModel.is_holded"
              @click="HoldPurchaseFn"
            >
              هولډ کول
            </VBtn>

           
            <VCheckbox
              v-model="PurchaseModel.is_added_to_stock"
              label="پر ګدام اضافه کول"
            />
            

            <!-- 👉 Preview -->
            <VBtn
              block
              color="default"
              variant="tonal"
              class="mb-2"
              @click="PrintBillFn"
            >
              چاپ
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>
    </VRow> 

    <VDialog
      v-model="isDialogVisible"
      max-width="800"
      max-height="600"
      height="600"
      persistent=""
    >
      <!-- Dialog Activator -->
      <!--
        <template #activator="{ props }">
        <VBtn v-bind="props">
        نوی جنس
        <VIcon icon="tabler-circle-plus" />
        </VBtn>
        </template> 
      -->

      <!-- Dialog close btn -->
      <DialogCloseBtn @click="(isDialogVisible = !isDialogVisible) , ( PurchaseModel.ClearForm() )" />

      <!-- Dialog Content -->
      <VCard
        title="خریداري اضافه اجراأت"
        height="100%"
      >
        <VCardText>
          <VRow>
            <VCol
              cols="6"
              style="height: 500px"
            />

            <VCol>
              <hr style=" width: 2px;height: 100%;">
            </VCol>
            <VCol cols="5">
              <VForm @submit.prevent="OnDirectPaymentFn">
                <h3>    نقد رسید </h3>

                <VSelect
                  v-model="DirectPaymentModel.till"
                  :error="DirectPaymentModel.Validation.till"
                  class="mt-4"
                  label="دخل انتخاب"
                  :items="Tills"
                  item-value="id"
                  item-title="name"
                  return-object
                />
                <VTextField
                  v-model="DirectPaymentModel.amount"
                  :error="DirectPaymentModel.Validation.amount"
                  label="رسید مبلغ"
                  class="mt-4"
                  type="number"
                  step
                />
                <VTextField
                  v-model="DirectPaymentModel.total_amount"
                  :error="DirectPaymentModel.Validation.total_amount"
                  label="جمله مبلغ"
                  class="mt-4"
                  readonly
                />
                <VTextField
                  label="باقي مبلغ"
                  class="mt-4"
                  readonly
                  :model-value="DirectPaymentModel.total_amount - DirectPaymentModel.amount"
                />
                <VTextarea
                  v-model="DirectPaymentModel.remarks"
                  label="تفصیل"
                  class="mt-4"
                />
                <VBtn
                  class="mt-6"
                  type="submit"
                  :loading="DirectPaymentModel.loading"
                >
                  ثبت
                </VBtn>
              </VForm>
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
import { wordifyfa } from '@/plugins/wordifyfa'


const Suppliers = ref(undefined)
const Currencies = ref(undefined)
const Items = ref(undefined)
const Stocks = ref(undefined)
const Units = ref(undefined)
const Purchases = ref([])
const CommissionerMenu = ref(false)
const Commissioner = ref(undefined)
const isDialogVisible = ref(false)
const Tills = ref([])
const HoldPurchases = ref([])


const PurchaseModel = reactive({
  supplier: null,
  currency: null,
  bill_no: null,
  date: new Date().toISOString().split('T')[0],
  remarks: null,
  total_amount: null,
  expense_amount: 0,
  balance: null,
  StoreLoading: false,
  is_update: false,
  is_added_to_stock: false,
  is_holded: false,
  purchase_id: null,
  Details: [
    {
      item: null,
      stock: null,
      quantity: null,
      price: null,
      total_amount: null,
      remarks: null,
    },
  ],
  ClearForm: function()
  {
    this.supplier = null
    this.currency = null
    this.bill_no = null
    this.date = new Date().toISOString().split('T')[0]
    this.remarks = null
    this.expense_amount = 0
    this.is_update = false
    this.purchase_id = null
    this.total_amount = null
    this.is_holded = false
    this.balance = null
    this.is_added_to_stock = false
    this.StoreLoading = false
    this.Details = [
      {
        item: null,
        stock: null,
        quantity: null,
        price: null,
        total_amount: null,
        remarks: null,
      },
    ]
  },
  Validation: {
    supplier: false,
    currency: false,
    bill_no: false,
  },
  CommissionerPartition: {
    commissioner: null,
    amount: null,
    is_on_quantity: 'true',
  },
})

const DirectPaymentModel = reactive({
  till: null,
  amount: null,
  total_amount: null,
  purchase_id: null,
  loading: false,
  Validation: {
    till: false,
    purchase_id: false,
    amount: false,
    total_amount: false,
  },
})

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
  code: null,
  item: null,
  StoreLoading: false,
  PurchaseMenu: false,
  HoldPurchaseMenu: false,
  bill_no: null,
})

onBeforeMount(async () => {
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
  if(!Currencies.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_currencies_as_items',
      })))
    }`)
      .then(Response=>{
        Currencies.value = Response.data.data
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
  if(!Commissioner.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Commissioner',
      }))
    }`)
      .then(Response=>{
        Commissioner.value = Response.data.data
      })
  }

  if(!Tills.value.length)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'FinancialReports',
        _method_name: 'get_till_resource',
      }))
    }`)
      .then(Response=>{
        Tills.value = Response.data.data.filter(t => t.status == 1)
      })
  }
})

const AddItemToPurchaseFn = () => {
  PurchaseModel.Details.push({
    item: null,
    stock: null,
    quantity: null,
    price: null,
    total_amount: null,
    remarks: null,
  })
}

const CreatePurchaseFn = () => {
  if(!PurchaseModel.supplier){ PurchaseModel.Validation.supplier = true } else{ PurchaseModel.Validation.supplier = false }
  if(!PurchaseModel.currency){ PurchaseModel.Validation.currency = true } else{ PurchaseModel.Validation.currency = false }
  if(!PurchaseModel.bill_no){ PurchaseModel.Validation.bill_no = true } else{ PurchaseModel.Validation.bill_no = false }
  if(PurchaseModel.Details.some(i => (i.quantity == 0 || i.quantity == null) || i.item == null || i.stock == null))
  {
    ReportModels.ErrorMsg = 'خریداري قلمونو کي مشکل دی'
    ReportModels.ShowErrorMsg = true
    
    return false
  }
  if(!PurchaseModel.Validation.supplier&&!PurchaseModel.Validation.currency&&!PurchaseModel.Validation.bill_no)
  {
    const Config = {
      _class: 'StockActions',
      _method_name: `${PurchaseModel.is_update?'update':( PurchaseModel.is_holded ? 'un_hold' : 'store_new' )}_purchase`,
      
    }

    if(!PurchaseModel.is_update && !PurchaseModel.is_holded) Config._validation_class= 'CreatePurchaseRequest', 

    PurchaseModel.StoreLoading = true
    PurchaseModel.total_amount = PurchaseModel.Details.reduce((p, c)=> p + (c.quantity * c.price), 0)
    axiosIns.post('/general/actions', Object.assign({}, Config, PurchaseModel))
      .then(res=>{
        
        PurchaseModel.StoreLoading = false
        ReportModels.ShowSuccessMsg = true

        isDialogVisible.value = true
        DirectPaymentModel.amount = 0
        DirectPaymentModel.total_amount = PurchaseModel.total_amount
        DirectPaymentModel.purchase_id = res.data

        PrintBillFn()

      })
      .catch(Error=>{
        ReportModels.ShowErrorMsg = true
        ReportModels.ErrorMsg = Error.response.data.message
        PurchaseModel.StoreLoading = false
      })
  }
}

const HoldPurchaseFn = () => {
  if(!PurchaseModel.supplier){ PurchaseModel.Validation.supplier = true } else{ PurchaseModel.Validation.supplier = false }
  if(!PurchaseModel.currency){ PurchaseModel.Validation.currency = true } else{ PurchaseModel.Validation.currency = false }
  if(!PurchaseModel.bill_no){ PurchaseModel.Validation.bill_no = true } else{ PurchaseModel.Validation.bill_no = false }
  if(PurchaseModel.Details.some(i => (i.quantity == 0 || i.quantity == null) || i.item == null || i.stock == null))
  {
    ReportModels.ErrorMsg = 'خریداري قلمونو کي مشکل دی'
    ReportModels.ShowErrorMsg = true
    
    return false
  }
  if(!PurchaseModel.Validation.supplier&&!PurchaseModel.Validation.currency&&!PurchaseModel.Validation.bill_no)
  {
    const Config = {
      _class: 'StockActions',
      _method_name: `hold_purchase`,
      _validation_class: 'CreatePurchaseRequest',
    }

    PurchaseModel.StoreLoading = true
    PurchaseModel.total_amount = PurchaseModel.Details.reduce((p, c)=> p + (c.quantity * c.price), 0)
    axiosIns.post('/general/actions', Object.assign({}, Config, PurchaseModel))
      .then(res=>{
        
        PurchaseModel.StoreLoading = false
        ReportModels.ShowSuccessMsg = true

        PurchaseModel.ClearForm()
      })
      .catch(Error=>{
        ReportModels.ShowErrorMsg = true
        ReportModels.ErrorMsg = Error.response.data.message
        PurchaseModel.StoreLoading = false
      })
  }
}

const SearchBillFn = () => {
  ReportModels.StoreLoading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'search_purchase_by_bill',
      bill_no: ReportModels.bill_no,
    })))
  }`)
    .then(Response=>{
      ReportModels.StoreLoading = false
      Purchases.value = Response.data.data
    })
}

const SearchHoldFn = () => {
  ReportModels.StoreLoading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'search_hold_purchase_by_bill',
      bill_no: ReportModels.bill_no,
    })))
  }`)
    .then(Response=>{
      ReportModels.StoreLoading = false
      HoldPurchases.value = Response.data.data
    })
}

const SetPurchase  = (purchase, index, status) => {
  PurchaseModel.supplier = Suppliers.value.filter( s => s.id == purchase.supplier_id )[0]
  PurchaseModel.currency = purchase.currency_id
  PurchaseModel.balance =  PurchaseModel.supplier.balancies.filter(b => b.currency_id == PurchaseModel.currency )[0]?.balance
  PurchaseModel.bill_no = purchase.bill_no
  PurchaseModel.remarks = purchase.remarks
  PurchaseModel['is_'+ status]= true
  PurchaseModel.purchase_id = purchase.id
  PurchaseModel.Details = purchase.details.map(item => item = {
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

const injectStockType = item => {
  if(item.is_raw) return 'raw-item'
  else if(item.is_packaging) return 'packaging-item'
  else if(item.is_product) return 'product-item'
  else if(item.is_semi_raw) return 'semi-raw-item'
}

const OnDirectPaymentFn = () => {
  if(!DirectPaymentModel.amount) { DirectPaymentModel.Validation.amount = true } else { DirectPaymentModel.Validation.amount = false }
  if(!DirectPaymentModel.till) { DirectPaymentModel.Validation.till = true } else { DirectPaymentModel.Validation.till = false }
  if(!DirectPaymentModel.Validation.amount && !DirectPaymentModel.Validation.till)
  {
    DirectPaymentModel.loading = true
    axiosIns.post('/general/actions', {
      _class: 'FianancialActions',
      _validation_class: 'CreateJournalEntryRequest',
      _method_name: "create_journal_entry",
      credit_type: {
        value: "Suppliers",
        key: 'supplier',
      },
      debit_type: {
        value: 'Tills',
        key: 'till',
      },
      exchange_type: 1,
      credit_currency: {
        currency_id: PurchaseModel.currency,
      },
      debit_currency: {
        currency_id: PurchaseModel.currency,
      },
      credit_account: {
        id: PurchaseModel.supplier.id,
        name: PurchaseModel.supplier.name,
      },
      debit_account: {
        id: DirectPaymentModel.till.id,
        name: DirectPaymentModel.till.name,
      },
      amount: +DirectPaymentModel.amount,
      exchange_rate: 1,
      exchanged_amount: +DirectPaymentModel.amount,
      bill_no: DirectPaymentModel.purchase_id,
      remarks: DirectPaymentModel.remarks,
      date: PurchaseModel.date,
    })
      .then(Response=>{
        ReportModels.ShowSuccessMsg = true

        DirectPaymentModel.amount = 0
        DirectPaymentModel.total_amount = 0
        DirectPaymentModel.till = null
        DirectPaymentModel.remarks = null

      })
      .catch(Error=>{
        ReportModels.ShowErrorMsg = true
        ReportModels.ErrorMsg = Error.response.data.message
      })
      .finally(()=> DirectPaymentModel.loading = false)
  }
}

const PrintBillFn = () => {
  const details = PurchaseModel.Details
  const symbol = Currencies.value.filter(c => c.id == PurchaseModel.currency)[0].symbol
  const supplier = PurchaseModel.supplier
  const bill_no = PurchaseModel.bill_no
  const remarks = PurchaseModel.remarks
  const date = new Date(PurchaseModel.date).toLocaleDateString()

  print('/print/purchase_bill_format/'+PurchaseModel.bill_no, {
    Body: function()
    {
      let rows = ''
     
      details.forEach((item, index)=>{
        let _unit  = ''
        if(item.item.unit_id != item.unit.id)
        {
          let unit = item.item.units[item.item.units.findIndex(u => u.unit_id == item.unit.id)]
        
          _unit=   ' ( '+ (item.quantity / unit.quantity) * unit.equivalent + ' '+ item.item.unit.name + ') '
        }
        rows+='<tr>'
        rows+=`<td class='nazanin-bold'> ${ item.item.name } </td>`
        rows+=`<td class='nazanin-bold'> ${ item.remarks  || '' } </td>`
        rows+=`<td class='nazanin-bold'> ${ item.quantity } ${item.unit.name} ${_unit}</td>`
        rows+=`<td> ${ item.price } ${ symbol }</td>`
        rows+=`<td> ${ Number(item.price * item.quantity).toFixed(2) } ${ symbol } </td>`
        rows+='</tr>'
      })
            
      return rows
    },
    total_amount: Number(PurchaseModel.total_amount).toFixed(2)+' '+symbol,
    supplier: supplier.sname,
    phone: supplier.phone,
    bill_no: bill_no,
    date: date,
    remarks: remarks,
  })

}
</script>

<style lang="sass">
.ps-font
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
