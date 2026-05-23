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
    <VRow>
      <VCol
        cols="3"
        md="3"
      >
        <VCard height="70vh">
          <VCardTitle>
            اجناسو تولید
          </VCardTitle>
          <VCardText>
            <VRow class="ma-5">
              <VCol cols="12">
                <VForm
                  ref="refForm"
                  v-model="isFormValid"
                  @submit.prevent="onSubmit"
                >
                  <VRow>
                    <VCol cols="12">
                      <VAutocomplete
                        v-model="ProcessingModel.item"
                        clearable
                        variant="filled"
                        label="جنس انتخاب"
                        return-object=""
                        :items="Items?.filter(i => !i.is_raw && !i.is_semi_raw && !i.is_packaging)"
                        item-title="name"
                        :rules="[requiredValidator]"
                        item-value="id"
                        @update:model-value="OnItemSelectFn"
                      />
                    </VCol>
                    
                    
                    <VCol cols="12">
                      <VTextField
                        v-model="ProcessingModel.product_quantity"
                        variant="filled"
                        type="number"
                        :rules="[requiredValidator]"
                        label="تولید تعداد"
                        @update:model-value="CalcPePrice($event)"
                      />
                    </VCol>
                  
                    <VCol cols="12">
                      <VSelect
                        v-model="ProcessingModel.pick_stock"
                        variant="filled"
                        :items="Stocks?.filter(s => s.type == 'processed-item')"
                        item-title="name"
                        :rules="[requiredValidator]"
                        return-object
                        item-value="id"
                        label="تولید اجناسو ګدام انتخاب"
                      />
                    </VCol>
                    
                    <VCol cols="12">
                      <AppTextField
                        v-model="ProcessingModel.pe_price"
                        label="تمام نرخ"
                        type="number"
                        :prefix="Currencies?.filter(c => c.is_default )[0]?.label"
                        class="ps-font"
                      />
                    </VCol>
                    <VCol cols="12">
                      <AppTextField
                        v-model="ProcessingModel.batch_no"
                        label="Batch No"        
                        prefix="#"
                        class="ps-font"
                      />
                    </VCol>
               
                    <VCol cols="6">
                      <VBtn
                        block
                        type="submit"
                        :loading="ProcessingModel.StoreLoading"
                      >
                        ثبت
                      </VBtn>
                    </VCol>
                    <VCol cols="2">
                      <VBtn color="secondary">
                        <VIcon
                          icon="tabler-refresh"
                          @click="ProcessingModel.ClearForm()"
                        />
                      </VBtn>
                    </VCol>
                  </VRow>
                </VForm>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="5">
        <VCard height="70vh">
          <VCardTitle>
            <div style="display: flex; justify-content: space-between;">
              <div>د تولید ترکیبات</div>
              <div>
                <VMenu
                  v-model="ReportModels.IngedientMenu"
                  :close-on-content-click="false"
                  location="middle"
                >
                  <template #activator="{ props }">
                    <VBtn
                      color="dark"
                      v-bind="props"
                    >
                      <VIcon icon="tabler-circle-plus" />
                    </VBtn>
                  </template>
                  <VCard width="300">
                    <VCardTitle>د خام جنس اضافه کول</VCardTitle>
                    <VCardText>
                      <VRow>
                        <VCol cols="12">
                          <VAutocomplete
                            v-model="IngredientModel.item"
                            :items="Items?.filter(i => i.is_packaging == 1 || i.is_semi_raw == 1 || i.is_product)"
                            item-value="id"
                            item-title="name"
                            return-object=""
                            label="جنس انتخاب"
                          />
                        </VCol>
                        <VCol cols="12">
                          <VAutocomplete
                            v-model="IngredientModel.unit"
                            :items="Units?.filter(u => (u.id == IngredientModel.item?.unit_id) || (IngredientModel.item?.units.some(e => e.unit_id == u.id)) )"
                            item-value="id"
                            item-title="name"
                            return-object
                            label="جنس واحد"
                          />
                        </VCol>
                        <VCol cols="12">
                          <VTextField
                            v-model="IngredientModel.quantity"
                            label="تعداد / مقدار"
                            type="number"
                            step="0.0l"
                          />
                        </VCol>
                        <VCol>
                          <VBtn
                            :disabled="!IngredientModel.item || !IngredientModel.unit || !IngredientModel.quantity"
                            @click="AddItemToIngredientsFn"
                          >
                            اضافه
                          </VBtn>
                        </VCol>
                      </VRow>
                    </VCardText>
                  </VCard>
                </VMenu>
              </div>
            </div>
          </VCardTitle>
          <VCardText>
            <VTable
              height="60vh"
              fixed-header=""
            >
              <thead>
                <tr>
                  <th>#</th>
                  <th>جنس</th>
                  <th>مقدار</th>
                  <th>نرخ</th>
                  <th>*</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(item,index) in ItemIngredients"
                  :key="index"
                >
                  <td>{{ index+1 }}</td>
                  <td>{{ item.item.name }}</td>
                  <td @click="item.Qmenu = true">
                    <VMenu
                      v-model="item.Qmenu"
                      :close-on-content-click="false"
                      location-strategy="connected"
                      location="middle"
                    />
                    <VTextField
                      v-if="item.Qmenu"
                      v-model="item.quantity"
                      type="number"
                      step="0.0l"
                      autofocus
                    />
                    <code v-if="!item.Qmenu">{{ item.quantity }}</code> <span v-if="!item.Qmenu">{{ item.unit.name }}</span>
                  </td>
                  <td @click="item.menu = true">
                    <VMenu
                      v-model="item.menu"
                      :close-on-content-click="false"
                      location-strategy="connected"
                      location="middle"
                    />
                    <VTextField
                      v-if="item.menu"
                      v-model="item.price"
                      type="number"
                      step="0.0l"
                      autofocus
                    />
                    <code v-if="!item.menu">{{ item.price }} </code><span v-if="!item.menu">  {{ Currencies?.filter(c => c.is_default )[0]?.symbol }}</span>
                  </td>
                  <td>
                    <div style="display: flex;">
                      <IconBtn @click="ItemIngredients.splice(index,1)">
                        <VIcon icon="tabler-trash" />
                      </IconBtn>
                      <VCheckbox
                        v-model="item.is_on_p_d"
                        title="Is quantity should be deducted on per producted item"
                      />
                    </div>
                  </td>
                </tr>
              </tbody>
            </VTable>
            <b>جمله: <code> {{ ItemIngredients?.reduce((p,c) => p + (c.is_on_p_d ? +(c.price * c.quantity) :Number( c.price)),0).toFixed(2) }} </code> {{ Currencies?.filter(c => c.is_default )[0]?.symbol }}</b>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="4">
        <VCard height="70vh">
          <VCardTitle>
            <div style="display: flex; justify-content: space-between;">
              <div>د تولید مصارفات</div>
              <div>
                <VMenu
                  v-model="ReportModels.ExpenseMenu"
                  :close-on-content-click="false"
                  location="middle"
                >
                  <template #activator="{ props }">
                    <VBtn
                      color="dark"
                      v-bind="props"
                    >
                      <VIcon icon="tabler-circle-plus" />
                    </VBtn>
                  </template>
                  <VCard width="300">
                    <VCardTitle>د مصرف اضافه کول</VCardTitle>
                    <VCardText>
                      <VRow>
                        <VCol cols="12">
                          <VAutocomplete
                            v-model="ExpenseModel.expense"
                            label="مصرف کود"
                            :items="Expenses"
                            item-value="id"
                            item-title="name"
                            return-object
                          />
                        </VCol>
                        <VCol cols="12">
                          <VSelect
                            v-model="ExpenseModel.currency"
                            :items="Currencies"
                            item-value="value"
                            item-title="label"
                            return-object=""
                            label="اسعار"
                          />
                        </VCol>
                        <VCol cols="12">
                          <VTextField
                            v-model="ExpenseModel.amount"
                            type="number"
                            :prefix="ExpenseModel.currency?.symbol"
                            label="مبلغ"
                          />
                        </VCol>
                        <VCol cols="12">
                          <VBtn
                            :disabled="!ExpenseModel.expense || !ExpenseModel.currency || !ExpenseModel.amount"
                            @click="AddExpenseFn"
                          >
                            اضافه
                          </VBtn>
                        </VCol>
                      </VRow>
                    </VCardText>
                  </VCard>
                </VMenu>
              </div>
            </div>
          </VCardTitle>
          <VCardText>
            <VTable
              height="60vh"
              fixed-header=""
            >
              <thead>
                <tr>
                  <th>#</th>
                  <th>مصرف</th>
                  <th>مبلغ</th>
                  <th>*</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(item,index) in ItemExpenses"
                  :key="index"
                >
                  <td>{{ index+1 }}</td>
                  <td>{{ item.expense.name }}</td>
                  <td><code>{{ item.amount }}</code>  {{ item.currency.symbol }}</td>
                  <td>
                    <IconBtn @click="ItemExpenses.splice(index,1)">
                      <VIcon icon="tabler-trash" />
                    </IconBtn>
                  </td>
                </tr>
              </tbody>
            </VTable>
            <b>جمله: <code> {{ ItemExpenses?.reduce((p,c) => p + Number(exchange_currency(c.currency_id,c.amount)),0).toFixed(2) }} </code>  {{ Currencies?.filter(c => c.is_default )[0]?.symbol }}</b>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import axiosIns from '@/plugins/axios'

const Stocks = ref(undefined)
const ItemIngredients = ref([])
const Items = ref(undefined)
const ItemExpenses = ref([])
const isFormValid = ref(false)
const refForm = ref()
const Currencies = ref(undefined)
const Units = ref(undefined)
const Expenses = ref(undefined)

const ReportModels = reactive({
  ErrorMsg: '',
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  IngedientMenu: false,
})

const ExpenseModel = reactive({
  expense: null,
  currency: null,
  amount: null,
  index: null,
  ClearModel: function(){
    this.amount = null
    this.currency = null
    this.expense = null
  },
})

const IngredientModel = reactive({
  item: null,
  id: null,
  unit: null,
  quantity: null,
  index: null,
  ClearModel: function()
  {
    this.item = null,
    this.unit = null,
    this.quantity = null
  },
})

const ProcessingModel = reactive({
  item: null,
  profit: 0,
  pick_stock: null,
  product_quantity: null,
  pe_price: null,
  batch_no: null,
  StoreLoading: false,
  ClearForm: function()
  {   
    this.item = null
    this.profit = 0
    this.product_quantity = null
    this.pe_price = null
    this.StoreLoading = false
    ItemIngredients.value = []
    this.batch_no = null
    ItemExpenses.value = []
  },
})

const onSubmit = () => {
  refForm?.value.validate().then(({ valid }) =>{
    if(valid)
    {
      const Config = {
        _class: 'StockActions',
        _method_name: 'create_new_item_lot',
        _validation_class: 'CreateLotRequest',
        expenses: ItemExpenses.value,
        ingredients: ItemIngredients.value,
        total_expense: ItemExpenses.value?.reduce((p, c) => p + Number(exchange_currency(c.currency_id, c.amount)), 0),
        total_package_cost: ItemIngredients.value?.reduce((p, c) => p +  (c.is_on_p_d ? +(c.price * c.quantity) :Number( c.price)), 0), 
      }

      ProcessingModel.StoreLoading = true

      //ProcessingModel.pe_price = Config.total_expense + Config.total_package_cost //(((ItemIngredients.value?.reduce((p, c) => p + (Number(c.item.inventory.filter(s => s.stock_id == ProcessingModel[( c.is_semi_raw ? 'is_semi_raw' : 'is_packaging' )+'_stock'] )[0]?.price).toFixed(3) * c.quantity), 0) || 0) + (ItemExpenses.value?.reduce((p, c) => p + exchange_currency(c.currency_id, c.amount), 0) || 0)) / ProcessingModel.product_quantity).toFixed(2)
      axiosIns.post('/general/actions', Object.assign({}, Config, ProcessingModel))
        .then(res=>{
          ProcessingModel.StoreLoading = false
          ReportModels.ShowSuccessMsg = true
          ProcessingModel.ClearForm()
        })
        .catch(error=>{
          ProcessingModel.StoreLoading = false
          ReportModels.ErrorMsg = error?.response?.data?.message
          ReportModels.ShowErrorMsg = true
        })
    }
  })
}

const OnItemSelectFn = item => 
{
  ItemIngredients.value = [ ...item.ingredients]

  ItemIngredients.value.forEach(function(item, index){
    item.menu = false
    item.is_on_p_d =  true
    item.Qmenu = false
    item.price =  Number(item.item.inventory.filter(s => s.stock_id == ProcessingModel[( item.is_semi_raw ? 'is_semi_raw' : 'is_packaging' )+'_stock'] )[0]?.price).toFixed(2)
  })

  ItemExpenses.value = [ ...item.expenses]
  CalcPePrice(+ProcessingModel.product_quantity)
}

const AddExpenseFn = () => {
  ItemExpenses.value.push({
    id: null,
    expense: ExpenseModel.expense,
    currency: ExpenseModel.currency,
    amount: ExpenseModel.amount,
    currency_id: ExpenseModel.currency.currency_id,
  })

  ExpenseModel.ClearModel()
  CalcPePrice(+ProcessingModel.product_quantity)
}

const AddItemToIngredientsFn = () => {
  ItemIngredients.value.push({
    item: IngredientModel.item,
    type: IngredientModel.item.is_semi_raw? 'semi-raw' : 'packaging',
    unit: IngredientModel.unit,
    is_on_p_d: true,
    Qmenu: false,
    quantity: IngredientModel.quantity,
    menu: false,
    price: Number(IngredientModel.item.inventory.filter(s => s.stock_id == ProcessingModel[( IngredientModel.item.is_semi_raw ? 'is_semi_raw' : 'is_packaging' )+'_stock'] )[0]?.price).toFixed(2),
  })


  
  IngredientModel.ClearModel()
  CalcPePrice(+ProcessingModel.product_quantity)
}

const CalcPePrice = product_quantity => {
  
  ProcessingModel.pe_price = Number(ItemIngredients.value?.reduce((p, c) => p +   (c.is_on_p_d ? +(c.price * c.quantity) :Number( c.price)), 0)) * product_quantity


  ProcessingModel.pe_price += Number(ItemExpenses.value?.reduce((p, c) => p + Number(exchange_currency(c.currency_id, c.amount)), 0)) * product_quantity

  ProcessingModel.pe_price = Number( (+ProcessingModel.pe_price) /  product_quantity).toFixed(2)


  //  (ItemExpenses.value?.reduce((p, c) => p + (exchange_currency(c, c.amount), 0) || 0)))).toFixed(2)

}

onBeforeMount(() => {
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
        ProcessingModel.is_packaging_stock = Response.data.data.filter( s => s.is_default == 1 && s.type == 'packaging-item')[0]?.id
        ProcessingModel.is_semi_raw_stock = Response.data.data.filter( s => s.is_default == 1 && s.type == 'semi-raw-item')[0]?.id
        ProcessingModel.pick_stock = Response.data.data.filter( s => s.is_default == 1  && s.type == 'processed-item')[0]
      })
  }
  if(!Items.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_items_as_items',
        is_raw: false,
      })))
    }`)
      .then(Response=>{
        Items.value = Response.data.data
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
  if(!Expenses.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_expense_codes_as_items',
      }))
    }`)
      .then(Response=>{
        Expenses.value = Response.data.data
      })
  }
})

function exchange_currency(currency, amount)
{
  let exchanged = amount
  const default_currency = Currencies.value?.filter(c => c.is_default)[0]
  if(currency == default_currency.currency_id)
  {
    
    return exchanged
  }
  Currencies.value?.forEach(c=>{
    if(currency == c.currency_id)
    {
      
      exchanged = (((c.amount / c.rate) / (1 / 1)) * Number(amount)).toFixed(2)
    }
  })

  return +exchanged
}
</script>

<style lang="sass">
.v-table__wrapper table
  overflow-x: auto
  white-space: nowrap
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
