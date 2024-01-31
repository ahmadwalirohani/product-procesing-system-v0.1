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
      :timeout="5000"
      location="top"
      color="primary"
    >
      {{ ReportModels.ErrorMsg }}
    </VSnackbar>
    <VCard>
      <VCardTitle>
        اجناسو فکیجینګ
      </VCardTitle>
      <VCardText>
        <VRow class="mt-4">
          <VCol cols="5">
            <VRow>
              <VCol cols="6">
                <VTextField
                  v-model="AmountModel.code"
                  label="کانټینر کوډ"
                  variant="filled"
                />
              </VCol>
              <VCol cols="6">
                <VTextField
                  v-model="AmountModel.date"
                  label="تاریخ"

                  variant="filled"
                  type="date"
                />
              </VCol>
              <VCol cols="12">
                <VDivider />
              </VCol>
              <VCol cols="12">
                <VTextField label="لاټ سرچ کول" />
              </VCol>
              <VCol cols="12">
                <VList
                  lines="two"
                  border
                  height="45vh"
                >
                  <template
                    v-for="(container, index) of AvailiableLots"
                    :key="index"
                  >
                    <VListGroup
                      :title="container.code"
                      :value="index"
                    >
                      <template #activator="{ props }">
                        <VListItem
                          v-bind="props"
                          :title="container.code"
                        >
                          <template #append>
                            <VBtn
                              color="secondary"
                              @click="AddGroupLotToPackageFn(container)"
                            >
                              <VIcon icon="tabler-playlist-add" />
                            </VBtn>
                          </template>
                        </VListItem>
                      </template>
                      <VListItem
                        v-for="(lot,i) in container.lots"
                        :key="i"
                      >
                        <VListItemTitle>
                          {{ lot.lot_name }}  
                          <VChip color="secondary">
                            {{ lot.lot_code }}
                          </VChip>
                        </VListItemTitle>
                        <VListItemSubtitle class="mt-1">
                          <span class="text-md"> جمله پیک:{{ Number(lot.stock_quantity) }} </span>  |
                          <span class="text-md">  في پیک کیلو :{{ Number(lot.pick.capacity) }} </span>  |
                          <span class="text-md">  في کیلو تمام:{{ Number(lot.price / lot.pick.capacity).toFixed(2) +' '+lot.currency.symbol }} </span>
                        </VListItemSubtitle>
                        <template #append>
                          <VTextField
                            v-model="lot.package_quantity"
                            label="تعداد"
                            class="ml-5"
                            style="width: 90px;"
                          />
                          <VSpacer />
                          <VBtn
                            size="small"
                            :disabled="lot.quantity == 0"
                            @click="AddLotToPackageFn(lot)"
                          >
                            اضافه
                          </VBtn>
                        </template>
                      </VListItem>
                    </VListGroup>
                    <VDivider v-if="index !== AvailiableLots.length - 1" />
                  </template>
                </VList>
              </VCol>
            </VRow>
          </VCol>
          <VCol cols="7">
            <VRow>
              <VCol cols="12">
                <VTable
                  density="compact"
                  fixed-footer
                  fixed-header
                  hover
                  height="30vh"
                >
                  <thead>
                    <tr>
                      <th>No.</th>
                      <th>لاټ نوم</th>
                      <th>لاټ کوډ</th>
                      <th>جنس نوم</th>
                      <th>کارټن تعداد</th>
                      <th>في کارټن وزن</th>
                      <th>في کیلو تمام</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(row,i) in PackageLots"
                      :key="i"
                    >
                      <td>
                        {{ i+1 }}
                        <IconBtn @click="DeleteFromPackageFn(row)">
                          <VIcon
                            size="small"
                            icon="tabler-trash"
                          />
                        </IconBtn>
                      </td>
                      <td> {{ row.lot_name }} </td>
                      <td> {{ row.lot_code }} </td>
                      <td> {{ row.item_name }} </td>
                      <td> {{ row.quantity }} </td>
                      <td> {{ row.pe_pick_quantity }} کیلو </td>
                      <td> {{ Number(row.price / row.pe_pick_quantity ).toFixed(2) }} {{ row.currency.symbol }} </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCol>
              <VCol cols="12">
                <VDivider />
              </VCol>
              <VCol cols="12">
                <VTable density="compact">
                  <thead>
                    <tr>
                      <th>No.</th>
                      <th>مصرف کوډ</th>
                      <th>مبلغ</th>
                      <th>#</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(expense,index) in Expenses"
                      :key="index"
                    >
                      <td>{{ index +1 }}</td>
                      <td>{{ expense.expense.name }}</td>
                      <td>{{ expense.amount }} {{ expense.currency.symbol }}</td>
                      <td>
                        <IconBtn @click="DeleteExpenseFn(expense,index)">
                          <VIcon icon="tabler-trash" />
                        </IconBtn>
                      </td>
                    </tr>
                  </tbody>
                  <tfoot>
                    <tr>
                      <td style="width: 30px;">
                        <VBtn
                          icon="tabler-circle-plus"
                          density="comfortable"
                          @click="AddExpenseFn"
                        />
                      </td>
                      <td>
                        <VAutocomplete
                          v-model="ExpenseModel.expense"
                          class="mt-3"
                          label="مصرف کود انتخاب"
                          variant="filled"
                          :items="ExpenseCodes"
                          item-title="name"
                          item-value="id"
                          :error="ExpenseModel.Validation.expense"
                          return-object=""
                        />
                      </td>
                      <td>
                        <VSelect
                          v-model="ExpenseModel.currency"
                          class="mt-3"
                          label=" اسعار انتخاب"
                          variant="filled"
                          :items="Currencies"
                          item-title="label"
                          item-value="value"
                          return-object=""
                          :error="ExpenseModel.Validation.currency"
                        />
                      </td>
                      <td>
                        <VTextField
                          v-model="ExpenseModel.amount"
                          class="mt-3"
                          label="مبلغ"
                          type="number"
                          variant="filled"
                          :error="ExpenseModel.Validation.amount"
                        />
                      </td>
                    </tr>
                  </tfoot>
                </VTable>
              </VCol>
              <VCol cols="3">
                <VAutocomplete
                  v-model="AmountModel.currency"
                  :items="Currencies"
                  item-title="label"
                  item-value="value"
                  return-object=""
                  label="تمام شد اسعار"
                  @update:model-value="CalcAmounts"
                />
                <VTextarea
                  v-model="AmountModel.remarks"
                  label="تفصیل"
                  class="mt-5"
                />
                <VBtn
                  class="mt-3"
                  block=""
                  :loading="AmountModel.StoreLoading"
                  :disabled="(!AmountModel.code || !AmountModel.date)"
                  @click="onSubmit"
                >
                  ثبت
                </VBtn>
                <VBtn
                  class="mt-3"
                  block=""
                  color="secondary"
                >
                  چاپ
                  <VIcon icon="tabler-printer" />
                </VBtn>
              </VCol>
              <VCol cols="4">
                <li class="mt-4">
                  <span class="text-bold"><b>جمله مصارف :</b></span> <span>{{ Number(AmountModel.total_expenses).toFixed(2) }}</span>
                </li>
                <li class="mt-4">
                  <span class="text-bold"><b> کارټن شمیر :</b></span> <span>{{ Number(AmountModel.total_pick).toFixed(2) }}</span>
                </li>
                <li class="mt-4">
                  <span class="text-bold"><b>جمله  کیلو :</b></span> <span>{{ Number(AmountModel.total_quantity).toFixed(2) }}</span>
                </li>
                <li class="mt-4">
                  <span class="text-bold"><b>  في کیلو تمام شد  :</b></span> <span>{{ Number(AmountModel.pe_kelo_final).toFixed(2) }}</span>
                </li>
                <li class="mt-4">
                  <span class="text-bold"><b>  کانټینر تمام شد :</b></span> <span>{{ Number(AmountModel.container_final).toFixed(2) }}</span>
                </li>
              </VCol>
              <!--
                <VCol cols="5">
                <li class="mt-4">
                <span class="text-bold"><b>جمله خریداري  :</b></span> <span>2000</span>
                </li>
                <li class="mt-4">
                <span class="text-bold"><b>جمله مصارف :</b></span> <span>2000</span>
                </li>
                <li class="mt-4">
                <span class="text-bold"><b> کارټن شمیر :</b></span> <span>2000</span>
                </li>
                <li class="mt-4">
                <span class="text-bold"><b>جمله  کیلو :</b></span> <span>2000</span>
                </li>
                <li class="mt-4">
                <span class="text-bold"><b> تمام شد مبلغ :</b></span> <span>2000</span>
                </li>
                </VCol> 
              -->
            </VRow>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { reactive, ref } from 'vue'

const AvailiableLots = ref([])
const PackageLots = ref([])
const ExpenseCodes = ref(undefined)
const Currencies = ref(undefined)
const Expenses = ref([])

const ExpenseModel = reactive({
  expense: null,
  currency: null,
  amount: null,
  ClearForm: function(){
    this.expense = null
    this.currency =null
    this.amount = null
  },
  Validation: {
    expense: false,
    currency: false,
    amount: false,
  },
})

const AmountModel = reactive({
  total_expenses: null,
  total_pick: null,
  total_quantity: null,
  pe_kelo_final: null,
  container_final: null,
  currency: null,
  remarks: null,
  code: null,
  date: new Date().toISOString().split('T')[0],
  StoreLoading: false,
  ClearForm: function(){
    this.total_expenses = null
    this.total_pick = null
    this.total_quantity = null
    this.pe_kelo_final = null
    this.container_final = null
    this.currency = null
    this.remarks = null
    this.date = new Date().toISOString().split('T')[0]
    this.code = null
    this.StoreLoading = false
    Expenses.value = []
    PackageLots.value = []    
  },
})

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
})

const AddLotToPackageFn = lot => {
  if(!+lot.quantity || +lot.quantity < +lot.package_quantity)
  {
    ReportModels.ErrorMsg = 'داخل سوي دتعداد باید د جوړ سویو لاټو شمیر سره مساوي یا کم وي'
    ReportModels.ShowErrorMsg = true
    
    return false
  }
  lot.quantity -= +lot.package_quantity
  let is_exist = PackageLots.value.some(l => l.id == lot.id)
  if(is_exist)
  {
    let exist_lot = PackageLots.value.findIndex(l => l.id == lot.id)
    PackageLots.value[exist_lot] = {
      id: lot.id,
      lot_name: lot.lot_name,
      container_id: lot.purchase_container_id,
      lot_code: lot.lot_code,
      item_name: lot.item.name,
      quantity: Number(PackageLots.value[exist_lot].quantity) + Number(lot.package_quantity),
      pe_pick_quantity: lot.pick.capacity,
      price: lot.price,
      currency: lot.currency,
    }
    
    return  false
  }
  PackageLots.value.push({
    id: lot.id,
    lot_name: lot.lot_name,
    lot_code: lot.lot_code,
    item_name: lot.item.name,
    quantity: lot.package_quantity,
    pe_pick_quantity: lot.pick.capacity,
    price: lot.price,
    currency: lot.currency,
    container_id: lot.purchase_container_id,
  })
}

const AddGroupLotToPackageFn = container => {
  container.lots.forEach(lot => {
    let is_exist = PackageLots.value.some(l => l.id == lot.id)
    if(is_exist)
    {
      let exist_lot = PackageLots.value.findIndex(l => l.id == lot.id)
      PackageLots.value[exist_lot] = {
        id: lot.id,
        lot_name: lot.lot_name,
        lot_code: lot.lot_code,
        item_name: lot.item.name,
        quantity: Number(PackageLots.value[exist_lot].quantity) + Number(lot.quantity),
        pe_pick_quantity: lot.pick.capacity,
        price: lot.price,
        currency: lot.currency,
        container_id: lot.purchase_container_id,
      }
    
      return  false
    }
    PackageLots.value.push({
      id: lot.id,
      lot_name: lot.lot_name,
      lot_code: lot.lot_code,
      item_name: lot.item.name,
      container_id: lot.purchase_container_id,
      quantity: lot.quantity,
      pe_pick_quantity: lot.pick.capacity,
      price: lot.price,
      currency: lot.currency,
    })
    lot.quantity -= (+lot.quantity)
  })
}

const DeleteFromPackageFn  = lot => {
  let cIndex = AvailiableLots.value.findIndex( c => c.id == lot.container_id )
  let LotIndex = AvailiableLots.value[cIndex].lots.findIndex( l => l.id == lot.id )
  AvailiableLots.value[cIndex].lots[LotIndex].quantity = AvailiableLots.value[cIndex].lots[LotIndex].stock_quantity
  PackageLots.value.splice(LotIndex, 1)
}

const AddExpenseFn = () => {
  if(!ExpenseModel.expense){ ExpenseModel.Validation.expense = true  }else{ ExpenseModel.Validation.expense = false }
  if(!ExpenseModel.currency){ ExpenseModel.Validation.currency = true  }else{ ExpenseModel.Validation.currency = false }
  if(!ExpenseModel.amount){ ExpenseModel.Validation.amount = true  }else{ ExpenseModel.Validation.amount = false }
  if(!ExpenseModel.Validation.expense&&!ExpenseModel.Validation.currency&&!ExpenseModel.Validation.amount)
  {
    Expenses.value.push({
      expense: ExpenseModel.expense,
      currency: ExpenseModel.currency,
      amount: ExpenseModel.amount,
    })
    ExpenseModel.ClearForm()
    CalcAmounts(AmountModel.currency)
  }
}

const DeleteExpenseFn = (expense, index) => {
  Expenses.value.splice(index, 1)
  CalcAmounts(AmountModel.currency)
}

const CalcAmounts  = mcurrency => {
  
  const defaultCurrency = mcurrency

  AmountModel.container_final = 0
  AmountModel.total_pick = PackageLots.value.reduce((p, c) => p + Number(c.quantity), 0)
  AmountModel.total_quantity = PackageLots.value.reduce((p, c) => p + (Number(c.pe_pick_quantity) * Number(c.quantity)), 0)

  Expenses.value.forEach((expense, index)=>{
    Currencies.value.forEach(currency=>{
      if(expense.currency.currency_id == currency.currency_id)
      {
        let _  = ( ( defaultCurrency.amount /  defaultCurrency.rate ) / (currency.amount / currency.rate) ) * (expense.amount)
        AmountModel.total_expenses = _
      }
    })
  })
  PackageLots.value.forEach((lot, index)=>{
    Currencies.value.forEach(currency=>{
      if(lot.currency.id == currency.currency_id)
      {
        let _  = ( ( defaultCurrency.amount /  defaultCurrency.rate ) / (currency.amount / currency.rate) ) * (lot.price)
        AmountModel.container_final += (_ * Number(lot.quantity))
      }
    })
  })

  AmountModel.container_final += AmountModel.total_expenses
  AmountModel.pe_kelo_final = (Number(AmountModel.container_final) / Number(AmountModel.total_quantity)).toFixed(2)
}

const onSubmit = () => {
  AmountModel.StoreLoading = true
  axiosIns.post('/general/actions', Object.assign({}, {
    _class: 'StockActions',
    _method_name: 'store_new_package',
    lots: PackageLots.value,
    expenses: Expenses.value,
  },
  AmountModel,

  ))
    .then(res=>{
      AmountModel.StoreLoading = false
      AmountModel.ClearForm()
      ReportModels.ShowSuccessMsg = true
    })
    .catch(error=>{
      AmountModel.StoreLoading = false
      ReportModels.ShowErrorMsg = true
      ReportModels.ErrorMsg = error.response.data.message
    })
}

onBeforeMount(async () => {
  if(!AvailiableLots.value.length)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_availiable_lots',
      }))
    }`)
      .then(Response=>{
        AvailiableLots.value = Response.data.data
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
})
</script>
