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
    <VCard title="د خریداري تمام شد">
      <VCardText>
        <VRow>
          <VCol cols="5">
            <VRow>
              <VCol cols="8">
                <VAutocomplete
                  v-model="PropsModel.code"
                  label="مجموعي خریداري انتخاب"
                  loading="true"
                  :items="Codes?.filter( c => (ReportModels.is_report ? c.status == 0 : c.status == 1))"
                  item-title="code"
                  item-value="id"
                  @update:model-value="GetCodesPurchasesFn"
                >
                  <template #loader>
                    <VProgressLinear
                      :active="isLoading"
                      :model-value="progress"
                      color="primary"
                      absolute
                      height="7"
                      indeterminate
                    />
                  </template>
                  <template #details>
                    <VCheckbox
                      v-model="ReportModels.is_report"
                      label="مخکني کودونه"
                    />
                    <VMenu
                      v-model="PurchaseToContainer"
                      :close-on-content-click="false"
                      location="bottom"
                    >
                      <template #activator="{ props }">
                        <VBtn
                          color="dark"
                          class="mr-10"
                          v-bind="props"
                        >
                          <VIcon icon="tabler-circle-plus" />
                        </VBtn>
                      </template>

                      <VCard min-width="300">
                        <VCardTitle>
                          نوي مجموعي کود 
                        </VCardTitle>
                        <VCardText class="mt-5">
                          <VSelect 
                            v-model="ReportModels.item"
                            item-title="name"
                            item-value="id"
                            return-object=""
                            :items="Items.filter(i => i.is_raw)"
                            label="جنس انتخاب"
                            class="mb-3"
                            @update:model-value="ReportModels.code = '(  )_'+new Date().getFullYear()+'_' + 'اوله درجه _'+ $event.name"
                          />
                          <VTextField
                            v-model="ReportModels.code"
                            label="کود"
                            class="mb-3"
                          />
                        </VCardText>
                        <VCardActions>
                          <VSpacer />
                          <VBtn
                            variant="text"
                            @click="menu = false"
                          >
                            لغوه
                          </VBtn>
                          <VBtn
                            color="primary"
                            variant="text"
                            :loading="ReportModels.StoreLoading"
                            @click="CreateNewPurchaseCode"
                          >
                            ثبت
                          </VBtn>
                        </VCardActions>
                      </VCard>
                    </VMenu>
                  </template>
                  <template #prepend />
                </VAutocomplete>
              </VCol>
              <VCol cols="4">
                <VSelect
                  v-model="PropsModel.currency"
                  :items="Currencies"
                  item-title="label"
                  return-object=""
                  item-value="value"
                  label="تمام شد اسعار"
                  @update:model-value="CalcAmountsOnCurrencyFn($event,PropsModel.Amounts.bad_amount,PropsModel.Amounts.bad_quantity,PropsModel.Amounts.missing_quantity,PropsModel.Amounts.extra_quantity,PropsModel.Amounts.extra_amount)"
                />
              </VCol>
              <VCol
                cols="12"
                style="padding: 0px !important"
              >
                <VDivider />
              </VCol>
              <VCol cols="4">
                <VAutocomplete
                  v-model="PropsModel.ExpenseModel.expense"
                  :items="ExpenseCodes"
                  item-title="name"
                  return-object=""
                  item-value="id"
                  label="مصرف کود"
                  :error="PropsModel.ExpenseModel.Validation.expense"
                />
              </VCol>
              <VCol cols="4">
                <VSelect
                  v-model="PropsModel.ExpenseModel.currency"
                  :items="Currencies"
                  item-title="label"
                  :error="PropsModel.ExpenseModel.Validation.currency"
                  return-object=""
                  item-value="value"
                  label="اسعار"
                />
              </VCol>
              <VCol cols="3">
                <VTextField
                  v-model="PropsModel.ExpenseModel.amount"
                  type="number"
                  :error="PropsModel.ExpenseModel.Validation.amount"
                  label="مبلغ"
                />
              </VCol>
              <VCol cols="1">
                <VBtn
                  style="min-width: 0 !important;"
                  :disabled="ReportModels.is_report"
                  :loading="ReportModels.StoreLoading"
                  @click="AddExpenseToFn"
                >
                  <VIcon icon="tabler-circle-plus" />
                </VBtn>
              </VCol>
              <VCol cols="12">
                <VTable
                  fixed-header
                  density
                  height="150px"
                >
                  <thead>
                    <tr>
                      <th>No.</th>
                      <th>مصرف کود</th>
                      <th>مبلغ</th>
                      <th>#</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(expense,index) in PropsModel.Expenses"
                      :key="index"
                    >
                      <td>{{ index+1 }}</td>
                      <td>{{ expense.expense.name }}</td>
                      <td>{{ expense.amount }} {{ expense.currency.symbol }}</td>
                      <td>
                        <IconBtn
                          :loading="expense.loading"
                          :disabled="ReportModels.is_report"
                          @click="DeleteExpenseOfContainerFn(expense,index)"
                        >
                          <VIcon
                            icon="tabler-trash"
                            size="small"
                          />
                        </IconBtn>
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCol>
              <VCol cols="12">
                <VDivider />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.missing_quantity"
                  step="0.02"
                  type="number"
                  label="کمبود اندازه"
                  prefix="من"
                  @update:model-value="CalcAmountsOnCurrencyFn(PropsModel.currency,PropsModel.Amounts.bad_amount,PropsModel.Amounts.bad_quantity,$event,PropsModel.Amounts.extra_quantity,PropsModel.Amounts.extra_amount)"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.missing_amount"
                  step="0.02"
                  type="number"
                  readonly
                  :prefix="PropsModel.currency?.symbol"
                  label="کمبود مبلغ"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.bad_quantity"
                  step="0.02"
                  type="number"
                  label="توران اندازه"
                  prefix="من"
                  @update:model-value="CalcAmountsOnCurrencyFn(PropsModel.currency,PropsModel.Amounts.bad_amount,$event,PropsModel.Amounts.missing_quantity,PropsModel.Amounts.extra_quantity,PropsModel.Amounts.extra_amount)"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.bad_amount"
                  step="0.02"
                  type="number"
                  :prefix="PropsModel.currency?.symbol"
                  label="توران مبلغ"
                  @update:model-value="CalcAmountsOnCurrencyFn(PropsModel.currency,$event,PropsModel.Amounts.bad_quantity,PropsModel.Amounts.missing_quantity,PropsModel.Amounts.extra_quantity,PropsModel.Amounts.extra_amount)"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.extra_quantity"
                  step="0.02"
                  type="number"
                  label="اضافه منونه"
                  prefix="من"
                  @update:model-value="CalcAmountsOnCurrencyFn(PropsModel.currency,PropsModel.Amounts.bad_amount,PropsModel.Amounts.bad_quantity,PropsModel.Amounts.missing_quantity,$event,PropsModel.Amounts.extra_amount)"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.extra_amount"
                  step="0.02"
                  type="number"
                  :prefix="PropsModel.currency?.symbol"
                  label="اضافه مبلغ"
                  @update:model-value="CalcAmountsOnCurrencyFn(PropsModel.currency,PropsModel.Amounts.bad_amount,PropsModel.Amounts.bad_quantity,PropsModel.Amounts.missing_quantity,PropsModel.Amounts.extra_quantity,$event)"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.total_purchase"
                  step="0.02"
                  type="number"
                  readonly
                  title=" د خرید سوي اجناسو جمله مبلغ"
                  :prefix="PropsModel.currency?.symbol"
                  label="جمله خریداري"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.purchase_quantity"
                  step="0.02"
                  readonly
                  type="number"
                  title="د خرید سوي اجناسو جمله تعداد / وزن په من "
                  prefix="من"
                  label="جمله خریداري من"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.total_amount"
                  step="0.02"
                  type="number"
                  title=""
                  label="جمله صافي مبلغ"
                  :prefix="PropsModel.currency?.symbol"
                  readonly
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.total_quantity"
                  step="0.02"
                  type="number"
                  label="جمله صافي من"
                  prefix="من"
                  readonly
                />
              </VCol> 
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.pe_quantity_amount"
                  step="0.02"
                  type="number"
                  label="في من"
                  readonly
                  :prefix="PropsModel.currency?.symbol"
                />
              </VCol> 
              
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.total_expense"
                  step="0.02"
                  readonly
                  type="number"
                  :prefix="PropsModel.currency?.symbol"
                  label="جمله مصارف"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.expense_pe_kelo"
                  step="0.02"
                  type="number"
                  readonly
                  :prefix="PropsModel.currency?.symbol"
                  label="مصرف في کیلو"
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.total_kelo"
                  step="0.02"
                  type="number"
                  label="جمله کیلو"
                  prefix="کیلو"
                  readonly
                />
              </VCol>
              <VCol cols="4">
                <AppTextField
                  v-model="PropsModel.Amounts.pe_kelo"
                  step="0.02"
                  type="number"
                  :prefix="PropsModel.currency?.symbol"
                  label="في کیلو"
                  readonly
                />
              </VCol>
              <VCol cols="6">
                <VTextarea
                  v-model="PropsModel.remarks"
                  label="توضیحات"
                />
              </VCol>
              <VCol cols="3">
                <VBtn
                  block
                  :loading="PropsModel.StoreLoading"
                  :disabled="(!PropsModel.currency && !PropsModel.code && ReportModels.is_report == true ? true : false)"
                  @click="onSubmit"
                >
                  ثبت
                </VBtn>
              </VCol>
              <VCol cols="3">
                <VBtn
                  color="secondary"
                  block
                >
                  <VIcon icon="tabler-refresh" />
                </VBtn>
              </VCol>
            </VRow>
          </VCol>
          <VCol cols="7">
            <VExpansionPanels multiple>
              <VExpansionPanel>
                <VExpansionPanelTitle>
                  <VRow>
                    <VCol cols="6">
                      خریداریاني
                    </VCol>
                    <VCol cols="6">
                      <VMenu
                        v-model="PurchasesMenue"
                        :close-on-content-click="false"
                        location="medium"
                      >
                        <template #activator="{ props }">
                          <VBtn
                            color="dark"
                            class="mr-10"
                            v-bind="props"
                          >
                            خریداري انتخاب
                          </VBtn>
                        </template>

                        <VCard min-width="500">
                          <VCardTitle>
                            <VRow>
                              <VCol><div> ټول خریداري</div></VCol>
                              <VCol>
                                <div>
                                  <VBtn
                                    :disabled="!PropsModel.code"
                                    :loading="ReportModels.StoreLoading"
                                    @click="AddPurchaseToContainerFn"
                                  >
                                    انتخاب سوي خریداریاني اضافه کول
                                  </VBtn>
                                </div>
                              </VCol>
                            </VRow>
                          </VCardTitle>
                          <VCardText class="mt-5">
                            <VTable
                              height="400"
                              fixed-header
                            >
                              <thead>
                                <tr>
                                  <th>#</th>
                                  <th>No.</th>
                                  <th>تاریخ</th>
                                  <th>خریدار</th>
                                  <th>بیل نمبر</th>
                                  <th>جمله مبلغ</th>
                                </tr>
                              </thead>
                              <tbody>
                                <template
                                  v-for="(purchase,index) in PendingPurchases"
                                  :key="index"
                                >
                                  <tr>
                                    <td>
                                      <IconBtn @click="purchase.expanded = !purchase.expanded">
                                        <VIcon :icon="purchase.expanded?'tabler-circle-minus':'tabler-circle-plus'" />
                                      </IconBtn>
                                    </td>
                                   
                                    <td>
                                      {{ index+1 }} 
                                    </td>
                                    <td>{{ new Date(purchase.created_at).toLocaleString() }}</td>
                                    <td>{{ purchase.supplier.name }}</td>
                                    <td>{{ purchase.bill_no }}</td>
                                    <td><code> {{ Number(purchase.total_amount).toFixed(2) }}  {{ purchase.currency.symbol }}</code></td>
                                  </tr>

                                  <tr
                                    v-show="purchase.expanded"
                                    style="background-color: rgb(255 196 118 / 29%) !important;"
                                  >
                                    <th>#</th>
                                    <th>No.</th>
                                    <th>جنس</th>
                                    <th>تعداد / وزن</th>
                                    <th>قیمت</th>
                                    <th>جمله</th>
                                  </tr>
                                  <template
                                    v-for="(item,i) in purchase.details"
                                    :key="i"
                                  >
                                    <tr
                                      v-show="purchase.expanded "
                                      v-if="purchase.id == item.purchase_id"
                                      style="background-color: rgb(255 146 0 / 7%) !important;"
                                    >
                                      <td
                                        style="
                                        display: flex;
                                        align-items: center;      "
                                      >
                                        <VCheckbox v-model="item.selected" />
                                        <AppTextField
                                          v-model="item.proces_quantity"
                                          style="width:100px"
                                          type="number"
                                          placeholder="تعداد"
                                        />
                                      </td>
                                     
                                      <td>{{ i+1 }}  </td>
                                      <td>{{ item.item.name }}</td>
                                      <td> <span title="پروسس سوي وزنونه">({{ item.processed_quantity + (Number(item.proces_quantity)||0) }})</span> {{ item.quantity }} {{ item.item.unit }}</td>
                                      <td><code>{{ Number(item.price).toFixed(2) }} {{ purchase.currency.symbol }}</code></td>
                                      <td><code>{{ Number(item.price * item.quantity ).toFixed(2) }} {{ purchase.currency.symbol }}</code></td>
                                    </tr>
                                  </template>
                                </template>
                              </tbody>
                            </VTable>
                          </VCardText>
                          <VCardActions />
                        </VCard>
                      </VMenu>
                    </VCol>
                  </VRow>
                </VExpansionPanelTitle>
                <VExpansionPanelText>
                  <VTable
                    fixed-header
                    height="350"
                    fixed-footer=""
                  >
                    <thead>
                      <tr>
                        <th>ID</th>
                        <th>خریدار</th>
                        <th>بیل نمبر</th>
                        <th>تاریخ</th>
                        <th>جنس</th>
                        <th>تعداد / وزن</th>
                        <th>قیمت</th>
                        <th>جمله مبلغ</th>
                      </tr>
                    </thead>
                    <tbody>
                      <template
                        v-for="(purchase,index) in Purchases"
                        :key="index"
                      >
                        <tr>
                          <td> 
                            {{ purchase.id }}
                          </td>
                          <td>  {{ purchase.supplier }} </td>
                          <td>  {{ purchase.bill_no }} </td>
                          <td>  {{ new Date(purchase.created_at).toLocaleDateString('en-ZA') }} </td>
                          <td>  {{ purchase.item }} </td>
                          <td>  {{ purchase.quantity }} {{ purchase.unit }} </td>
                          <td>  {{ purchase.price }} {{ purchase.symbol }} </td>
                          <td>  {{ Number(purchase.total_amount).toFixed(2) }} {{ purchase.symbol }} </td>
                        </tr>
                      </template>
                    </tbody>
                  </VTable>
                </VExpansionPanelText>
              </VExpansionPanel>
              <VExpansionPanel>
                <VExpansionPanelTitle> 
                  <VRow>
                    <VCol cols="6">
                      فروسس سوي لاټونه
                    </VCol>
                    <VCol cols="6">
                      <VMenu
                        v-model="LotsMenue"
                        :close-on-content-click="false"
                        location="medium"
                      >
                        <template #activator="{ props }">
                          <VBtn
                            color="dark"
                            class="mr-10"
                            v-bind="props"
                          >
                            لاټونو انتخاب
                          </VBtn>
                        </template>

                        <VCard min-width="500">
                          <VCardTitle>
                            <VRow>
                              <VCol><div> ټول پروسس لاټونه</div></VCol>
                              <VCol>
                                <div>
                                  <VBtn
                                    :disabled="!PropsModel.code"
                                    :loading="ReportModels.StoreLoading"
                                    @click="AddLotsToContainerFn"
                                  >
                                    انتخاب سوي لاټونه اضافه کول
                                  </VBtn>
                                </div>
                              </VCol>
                            </VRow>
                          </VCardTitle>
                          <VCardText class="mt-5">
                            <VTable
                              height="400"
                              fixed-header
                            >
                              <thead>
                                <tr>
                                  <th>#</th>
                                  <th>No.</th>
                                  <th>تاریخ</th>
                                  <th>جنس</th>
                                  <th>پیک</th>
                                  <th>في پیک</th>
                                  <th>لاټ نوم</th>
                                  <th>لاټ کود</th>
                                  <th>جمله پیک</th>
                                </tr>
                              </thead>
                              <tbody>
                                <template
                                  v-for="(lot,index) in PendingLots"
                                  :key="index"
                                >
                                  <tr :style="lot.selected?{backgroundColor:'#ffa60040'}:{}">
                                    <td>
                                      <VCheckbox v-model="lot.selected" />
                                    </td>
                                    <td>
                                      {{ index+1 }} 
                                    </td>
                                    <td>{{ new Date(lot.created_at).toLocaleString() }}</td>
                                    <td>{{ lot.item.name }}</td>
                                    <td>{{ lot.pick.label }}</td>
                                    <td>{{ lot.pick.capacity }}</td>
                                    <td>{{ lot.lot_name }}</td>
                                    <td>{{ lot.lot_code }}</td>
                                    <td>{{ lot.quantity }}</td>
                                  </tr>
                                </template>
                              </tbody>
                            </VTable>
                          </VCardText>
                          <VCardActions />
                        </VCard>
                      </VMenu>
                    </VCol>
                  </VRow>
                </VExpansionPanelTitle>
                <VExpansionPanelText>
                  <VTable
                    fixed-header
                    height="350"
                    fixed-footer=""
                  >
                    <thead>
                      <tr>
                        <th>ID</th>
                        <th>پیک ډول</th>
                        <th>جنس نوم</th>
                        <th>پیک تعداد</th>
                        <th>في پیک کیلو</th>
                        <th>لاټ نوم</th>
                        <th>لاټ کوډ</th>
                        <th>في کیلو نرخ</th>
                      </tr>
                    </thead>
                    <tbody>
                      <template
                        v-for="(lot,index) in Lots"
                        :key="index"
                      >
                        <tr>
                          <td>{{ lot.id }}</td>
                          <td>{{ lot.pick.label }}</td>
                          <td>{{ lot.item.name }}</td>
                          <td>{{ lot.quantity }}</td>
                          <td>{{ lot.pick.capacity }}</td>
                          <td>{{ lot.lot_name }}</td>
                          <td>{{ lot.lot_code }}</td>
                          <td>{{ lot.price }}</td>
                        </tr>
                      </template>
                    </tbody>
                  </VTable>
                </VExpansionPanelText>
              </VExpansionPanel>
            </VExpansionPanels>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { computed, onBeforeMount, onMounted, reactive, ref } from 'vue'

const PropsModel = reactive({
  code: null,
  TotalAmount: 0,
  currency: null,
  TotalQuantity: 0,
  Expenses: [],
  StoreLoading: false,
  remarks: null,
  Amounts: {
    missing_quantity: null,
    bad_quantity: null,
    missing_amount: null,
    bad_amount: null,
    extra_amount: null,
    extra_quantity: null,
    total_purchase: null,
    purchase_quantity: null,
    total_quantity: null,
    pe_quantity_amount: null,
    total_kelo: null,
    pe_kelo: null,
    total_expense: 0,
    expense_pe_kelo: 0,
    total_amount: null,
  },
  ExpenseModel: {
    expense: null,
    currency: null,
    amount: null,
    ClearForm: function(){
      this.amount = null
      this.currency = null
      this.expense = null
    },
    Validation: {
      expense: false,
      amount: false,
      currency: false,
    },
  },
})

const Codes = ref(undefined)
const value = ref('')
const Currencies = ref(undefined)
const Purchases = ref(undefined)
const PendingPurchases = ref(undefined)
const PendingLots = ref(undefined)
const ExpenseCodes = ref(undefined)
const isLoading = ref(false)
const Items = ref(undefined)
const Lots = ref([])
const PurchaseToContainer = ref(false)
const LotsMenue = ref(false)
const PurchasesMenue = ref(false)

const ReportModels = reactive({
  ErrorMsg: '',
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  is_report: false,
  StoreLoading: false,
  code: null,
  item: null,
})

const progress = computed(() => {
  return Math.min(100, value.value.length * 10)
})

const onSubmit = () => {
  if(!ReportModels.is_report)
  {
    PropsModel.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'dispose_purchase_container',
    },
    PropsModel,
    ))
      .then(res=>{
        ReportModels.ShowSuccessMsg = true
        PropsModel.StoreLoading = false
        PropsModel.Amounts.missing_quantity = null 
        PropsModel.Amounts.bad_quantity = null 
        PropsModel.Amounts.missing_amount = null 
        PropsModel.Amounts.bad_amount = null 
        PropsModel.Amounts.extra_amount = null 
        PropsModel.Amounts.extra_quantity = null 
        PropsModel.Amounts.total_purchase = null 
        PropsModel.Amounts.purchase_quantity = null 
        PropsModel.Amounts.total_quantity = null 
        PropsModel.Amounts.pe_quantity_amount = null 
        PropsModel.Amounts.total_kelo = null 
        PropsModel.Amounts.pe_kelo = null 
        PropsModel.Amounts.total_expense = 0 
        PropsModel.Amounts.expense_pe_kelo = 0 
        PropsModel.Amounts.total_amount = null 
        PropsModel.code = null
        PropsModel.TotalAmount = 0
        PropsModel.currency = null
        PropsModel.TotalQuantity = 0
        PropsModel.Expenses = []
        Purchases.value =  []
        Lots.value = []
        PropsModel.StoreLoading = false
        PropsModel.remarks = null
      })
      .catch(error=>{
        PropsModel.StoreLoading = false
        ReportModels.ErrorMsg = error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}

const GetCodesPurchasesFn = val => {
  isLoading.value = true
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_purchases_of_code',
      code: val,
    }))
  }`)
    .then(Response=>{
      Purchases.value = Response.data.data[0]
      Lots.value = Response.data.data[1]
      PropsModel.Expenses = [ ...Response.data.data[2]]
      isLoading.value = false
      if(ReportModels.is_report)
      {
        const code = Codes.value.filter(c => c.id == val)[0]
        const Amounts = JSON.parse(code.details)

        PropsModel.Amounts.missing_quantity = Amounts.missing_quantity || 0
        PropsModel.Amounts.bad_quantity = Amounts.bad_quantity || 0
        PropsModel.Amounts.missing_amount = Amounts.missing_amount || 0
        PropsModel.Amounts.bad_amount = Amounts.bad_amount || 0
        PropsModel.Amounts.extra_amount = Amounts.extra_amount || 0
        PropsModel.Amounts.extra_quantity = Amounts.extra_quantity || 0
        PropsModel.Amounts.total_purchase = Amounts.total_purchase || 0
        PropsModel.Amounts.purchase_quantity = Amounts.purchase_quantity || 0
        PropsModel.Amounts.total_quantity = Amounts.total_quantity || 0
        PropsModel.Amounts.pe_quantity_amount = Amounts.pe_quantity_amount || 0
        PropsModel.Amounts.total_kelo = Amounts.total_kelo || 0
        PropsModel.Amounts.pe_kelo = Amounts.pe_kelo || 0
        PropsModel.Amounts.total_expense = Amounts.total_expense || 0
        PropsModel.Amounts.expense_pe_kelo = Amounts.expense_pe_kelo || 0
        PropsModel.Amounts.total_amount = Amounts.total_amount || 0
        PropsModel.remarks = code.remarks
      }
      else{
        PropsModel.Amounts.missing_quantity  = null
        PropsModel.Amounts.bad_quantity  = null
        PropsModel.Amounts.missing_amount  = null
        PropsModel.Amounts.bad_amount  = null
        PropsModel.Amounts.extra_amount  = null
        PropsModel.Amounts.extra_quantity  = null
        PropsModel.Amounts.total_purchase  = null
        PropsModel.Amounts.purchase_quantity  = null
        PropsModel.Amounts.total_quantity  = null
        PropsModel.Amounts.pe_quantity_amount  = null
        PropsModel.Amounts.total_kelo  = null
        PropsModel.Amounts.pe_kelo  = null
        PropsModel.Amounts.total_expense  = 0
        PropsModel.Amounts.expense_pe_kelo  = 0
        PropsModel.Amounts.total_amount  = null
        PropsModel.remarks = null

        PropsModel.Amounts.total_quantity = Purchases.value.reduce((p, c) => p + Number(c.quantity), 0)
        PropsModel.Amounts.purchase_quantity = Purchases.value.reduce((p, c) => p + Number(c.quantity), 0)
        PropsModel.Amounts.total_kelo = Lots.value.reduce((p, c) => p + Number( Number(c.pick.capacity) * Number(c.quantity) ), 0)

        const q = (+Number(PropsModel.Amounts.total_quantity -  (PropsModel.Amounts.total_kelo / 4.4) ).toFixed(2))

        if(q < 0)
        {
          PropsModel.Amounts.extra_quantity = Math.abs(q)
          PropsModel.Amounts.total_quantity  = (PropsModel.Amounts.total_quantity -  PropsModel.Amounts.extra_quantity).toFixed(2)
        }
        else{
          PropsModel.Amounts.missing_quantity = q
          PropsModel.Amounts.total_quantity =( PropsModel.Amounts.total_quantity - PropsModel.Amounts.missing_quantity ).toFixed(2)
        }
      }
    })
}

const AddExpenseToFn = () => {
  if (!PropsModel.ExpenseModel.expense) { PropsModel.ExpenseModel.Validation.expense = true } else { PropsModel.ExpenseModel.Validation.expense = false }
  if (!PropsModel.ExpenseModel.currency) { PropsModel.ExpenseModel.Validation.currency = true } else { PropsModel.ExpenseModel.Validation.currency = false }
  if (!PropsModel.ExpenseModel.amount) { PropsModel.ExpenseModel.Validation.amount = true } else { PropsModel.ExpenseModel.Validation.amount = false }
  if(!PropsModel.ExpenseModel.Validation.amount&&!PropsModel.ExpenseModel.Validation.expense&&!PropsModel.ExpenseModel.Validation.currency)
  {
    
    ReportModels.StoreLoading = true
    axiosIns.post('general/actions', Object.assign({
      _class: 'StockActions',
      _method_name: 'add_expense_to_container',
      currency: PropsModel.ExpenseModel.currency.value,
      expense: PropsModel.ExpenseModel.expense.id,
      amount: PropsModel.ExpenseModel.amount,
      container_id: PropsModel.code,
    }))
      .then(res=>{
        ReportModels.ShowSuccessMsg = true
        ReportModels.StoreLoading = false
        PropsModel.Expenses.push({
          currency: PropsModel.ExpenseModel.currency,
          expense: PropsModel.ExpenseModel.expense,
          amount: PropsModel.ExpenseModel.amount,
        })
        CalcExpenseFn()
        PropsModel.ExpenseModel.ClearForm()
        
      })
      .catch(Error=>{
        ReportModels.ErrorMsg = Error.response.data.message
        ReportModels.ShowErrorMsg = true
        ReportModels.StoreLoading = false
      })
  }
}

const CalcAmountsOnCurrencyFn = (currency, bad_amount, bad_quantity, missing_quantity, extra_quantity, extra_amount) => {
  const defaultCurrency = currency

  PropsModel.Amounts.total_purchase = 0
  PropsModel.Amounts.total_amount = 0
  Purchases.value.forEach((purchase, index)=>{
    Currencies.value.forEach(currency=>{
      if(purchase.currency_id == currency.currency_id)
      {
        let _  = ( ( defaultCurrency.amount /  defaultCurrency.rate ) / (currency.amount / currency.rate) ) * (purchase.total_amount)
        PropsModel.Amounts.total_purchase = (_ + Number(PropsModel.Amounts.total_purchase)).toFixed(2)
        PropsModel.Amounts.total_amount = ( _  + Number(PropsModel.Amounts.total_amount) ).toFixed(2)
        PropsModel.Amounts.missing_amount = ((PropsModel.Amounts.total_purchase / PropsModel.Amounts.purchase_quantity) * missing_quantity).toFixed(2)
        PropsModel.Amounts.total_quantity = (((Number(PropsModel.Amounts.purchase_quantity) - Number(missing_quantity) )- Number(bad_quantity))  + Number(extra_quantity)).toFixed(2)
        PropsModel.Amounts.total_amount = ( Number(PropsModel.Amounts.total_purchase) + Number(PropsModel.Amounts.missing_amount) +  Number(bad_amount) +  Number(extra_amount)).toFixed(2)
        PropsModel.Amounts.pe_quantity_amount = (PropsModel.Amounts.total_amount / PropsModel.Amounts.total_quantity ).toFixed(2)
      }
    })
  })
  CalcExpenseFn()
  CalcFinalizedAmount()
}

const CalcExpenseFn = () => {
  const defaultCurrency = PropsModel.currency

  PropsModel.Amounts.total_expense = 0
  PropsModel.Expenses.forEach(expense=>{
    Currencies.value.forEach(currency=>{
      if(expense.currency.currency_id == currency.currency_id)
      {
        let _  = ( ( defaultCurrency.amount /  defaultCurrency.rate ) / (currency.amount / currency.rate) ) * expense.amount
        PropsModel.Amounts.total_expense = ( _ + Number(PropsModel.Amounts.total_expense) ).toFixed(2)
        PropsModel.Amounts.expense_pe_kelo = (Number(PropsModel.Amounts.total_expense) / PropsModel.Amounts.total_kelo).toFixed(2)
      }
    })
  })
  CalcFinalizedAmount()
}

const CalcFinalizedAmount = () => {
  PropsModel.Amounts.pe_kelo = ((Number(PropsModel.Amounts.expense_pe_kelo) + Number(PropsModel.Amounts.pe_quantity_amount) / 4.4)).toFixed(2)
}

onBeforeMount(async () => {
  if(!Codes.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_pending_purchases_codes',
      }))
    }`)
      .then(Response=>{
        Codes.value = Response.data.data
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
        Items.value = Response.data.data
      })
  }
 
  
  if(!PendingPurchases.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_pending_purchases',
      })))
    }`)
      .then(Response=>{
        PendingPurchases.value = Response.data.data
      })
  }
  if(!PendingLots.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_pending_lots',
      })))
    }`)
      .then(Response=>{
        PendingLots.value = Response.data.data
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
})
onMounted(async() => {
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'SettingReport',
      _method_name: 'get_currency_rates',
    }))
  }`)
    .then(res=>{
      Currencies.value = res.data.filter(c => c.status == 1)
    })
})

const CreateNewPurchaseCode = () => {
  if(ReportModels.code&&ReportModels.item)
  {
    ReportModels.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'create_new_purchase_container',
      code: ReportModels.code,
      item: ReportModels.item,
    }))
      .then(res=>{
        ReportModels.ShowSuccessMsg = true
        ReportModels.StoreLoading = false
        ReportModels.code = null
        ReportModels.item = null
        Codes.value = res.data.data
      })
      .catch(Error=>{
        ReportModels.ShowErrorMsg = true
        ReportModels.ErrorMsg = Error.response.data.message
        ReportModels.StoreLoading = false
      })
  }
}

const AddPurchaseToContainerFn = () => {
  if(PropsModel.code){
    let SelectedPurchaseItems = []

    PendingPurchases.value.forEach((purchase, index)=>{
      
      purchase.details.forEach((item, iindex)=>{
        if(item.selected)
        {
          SelectedPurchaseItems[SelectedPurchaseItems.length] = {
            purchase_id: purchase.id,
          }
          SelectedPurchaseItems[SelectedPurchaseItems.length-1].item_id = item.item_id
          SelectedPurchaseItems[SelectedPurchaseItems.length-1].id = item.id
          SelectedPurchaseItems[SelectedPurchaseItems.length-1].quantity = item.proces_quantity
          SelectedPurchaseItems[SelectedPurchaseItems.length-1].price = item.price
          SelectedPurchaseItems[SelectedPurchaseItems.length-1].currency_id = purchase.currency_id
        }
      })
    })
    ReportModels.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({
      _class: 'StockActions',
      _method_name: 'add_purchase_to_container',
      container_id: PropsModel.code,
      items: SelectedPurchaseItems,
    }))
      .then(Response=>{
        
        if(true)
        {
          axiosIns.get(`/general/resources/${
            btoa(encodeURIComponent(JSON.stringify({
              _class: 'StockReports',
              _method_name: 'get_pending_purchases',
            })))
          }`)
            .then(Response=>{
              ReportModels.StoreLoading = false
              ReportModels.ShowSuccessMsg = true
              PendingPurchases.value = Response.data.data
            })
        }
        Purchases.value = Response.data
      })
      .catch(Error=>{
        ReportModels.ErrorMsg = Error.response.data.message
        ReportModels.ShowErrorMsg = true
        ReportModels.StoreLoading = false
      })
  }
}

const AddLotsToContainerFn = ( ) => {
  if(PropsModel.code){
    ReportModels.StoreLoading = true
    axiosIns.post('/general/actions', Object.assign({
      _class: 'StockActions',
      _method_name: 'add_lots_to_container',
      lots: PendingLots.value?.filter(lot => lot.selected),
      container_id: PropsModel.code,
    }))
      .then(Response=>{
        ReportModels.ShowSuccessMsg = true
        ReportModels.StoreLoading = false
        PendingLots.value = PendingLots.value?.filter(lot => !lot.selected)
        Lots.value = Response.data.data
      })
      .catch(Error=>{
        ReportModels.ErrorMsg = Error.response.data.messsage
        ReportModels.ShowErrorMsg = true
        ReportModels.StoreLoading = false
      })
  }
}

const DeleteExpenseOfContainerFn = (expense, index) => {
  expense.loading = true
  axiosIns.post('/general/actions', Object.assign({
    _class: 'StockActions',
    _method_name: 'remove_expense_of_container',
    expense: expense.id,
  }))
    .then(res=>{
      ReportModels.ShowSuccessMsg = true
      expense.loading = false
      PropsModel.Expenses.splice(index, 1)
      
    })
    .catch(Error=>{
      ReportModels.ErrorMsg = Error.response.data.message
      ReportModels.ShowErrorMsg = true
      expense.loading = false
    })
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
