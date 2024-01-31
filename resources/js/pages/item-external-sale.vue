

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
            class="ma-sm-4"
            style="inline-size: 15.5rem;"
          >
            <h2 class="text-base text-h3 ps-font font-weight-medium mb-6">
              خارجي فروش
            </h2>
          </div>
          <VRow>
            <VCol cols="4">
              <VAutocomplete 
                v-model="SaleModel.consignee"
                placeholder="پارټي / کانسایني"
                return-object
                class="mb-6"
                filled
                :items="Consignees"
                item-title="name"
                item-value="id"
                density="compact"
                variant="filled"
                :error="SaleModel.Validation.consignee"
                @update:model-value="SaleModel.balance = $event.balancies.filter(b => b.currency_id == SaleModel.currency?.currency_id )[0]?.balance"
              />
            </VCol>
            <VCol cols="3">
              <VSelect
                v-model="SaleModel.currency"
                label="اسعار"
                :items="Currencies"
                item-title="label"
                item-value="value"
                variant="filled"
                :error="SaleModel.Validation.currency"
                return-object=""
                @update:model-value="SaleModel.balance = Consignees.filter(s => s.id == SaleModel.consignee?.id)[0]?.balancies.filter(b => b.currency_id == $event.currency_id)[0]?.balance "
              />
            </VCol>
            <VCol cols="2">
              <VTextField
                v-model="SaleModel.bill_no"
                type="number"
                label="بیل نمبر"
                variant="filled"
                :error="SaleModel.Validation.bill_no"
              />
            </VCol>
            <VCol cols="3">
              <VTextField
                v-model="SaleModel.date"
                type="date"
                label="تاریخ"
                variant="filled"
                :error="SaleModel.Validation.date"
              />
            </VCol>
          </VRow>
        </VCardText>

        <VDivider />

        <VRow class="mt-2">
          <VCol cols="4">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="ReportModels.search"
                  class="mr-5"
                  label="لاټ سرچ کول"
                />
              </VCol>
              <VCol cols="12">
                <VList
                  lines="two"
                  border
                  height="45vh"
                  class="mr-5 mb-5"
                  select-strategy="classic"
                >
                  <template
                    v-for="(container, index) of AvailiableLots?.filter( p => p.package.code.toString().toLowerCase().indexOf(ReportModels.search.toLowerCase()) > -1 || (p.package.details.some( l => l.lot.lot_code.toLowerCase().indexOf(ReportModels.search.toLowerCase()) > -1 )) )"
                    :key="index"
                  >
                    <VListGroup
                      :title="container.package.code"
                      :value="index"
                    >
                      <template #activator="{ props }">
                        <VListItem
                          v-bind="props"
                          :title="container.package.code"
                        />
                      </template>
                      <VListItem
                        v-for="(lot,i) in container.package.details"
                        :key="i"
                      >
                        <VListItemTitle>
                          {{ lot.lot.lot_name }}  
                          <VChip color="secondary">
                            {{ lot.lot.lot_code }}
                          </VChip>

                          <VChip
                            color="success"
                            class="mr-2"
                          >
                            +{{ lot.sold_quantity }}
                          </VChip>
                          <VChip
                            color="primary"
                            class="mr-2"
                          >
                            {{ lot.quantity - lot.sold_quantity }}
                          </VChip>
                        </VListItemTitle>
                        <VListItemSubtitle class="mt-1">
                          <span class="text-md"> جمله پیک:{{ Number(lot.quantity) }} </span>  |
                          <span class="text-md">  في پیک کیلو :{{ Number(lot.lot.pick.capacity) }} </span>  |
                          <span class="text-md">  في کیلو تمام:{{ Number(lot.price / lot.lot.pick.capacity).toFixed(2) +' '+container.package.currency.symbol }} </span>
                        </VListItemSubtitle>
                        <template #append="">
                          <VListItemAction start>
                            <VCheckbox
                              v-model="lot.is_active"
                              @update:model-value="ToggleItemToSaleFn($event,container,lot)"
                            />
                          </VListItemAction>
                        </template>
                      </VListItem>
                    </VListGroup>
                    <VDivider v-if="index !== AvailiableLots.length - 1" />
                  </template>
                </VList>
              </VCol>
            </VRow>
          </VCol>
          <VCol cols="8">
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
                        تعداد پیک
                      </span>
                    </VCol>

                    <VCol
                      cols="12"
                      md="3"
                    >
                      <span class="text-base">
                        قیمت
                      </span>
                    </VCol>
                    <VCol
                      cols="12"
                      md="3"
                    >
                      <span class="text-base">
                        جمله
                      </span>
                    </VCol>
                  </VRow>
                </div>

                <VCard
                  v-for="(item,i) in SaleModel.Lots"
                  :key="i"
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
                        {{ item.item.name }}   --    {{ item.lot_name }}
                      </VCol>

                  

                      <VCol
                        cols="12"
                        md="3"
                        sm="4"
                      >
                        <VTextField
                          v-model="item.quantity"
                          type="number"
                          label="تعداد"
                          @update:model-value="item.profit = Number(CalcProfitAmount(item.currency_id,$event,item.price,item.final_price).profit).toFixed(2)"
                        />
                      </VCol>

                      <VCol
                        cols="12"
                        md="3"
                        sm="4"
                      >
                        <VTextField
                          v-model="item.price"
                          label="قیمت"
                          type="number"
                          step="0.001"
                          persistent-hint
                          :hint="'ګټه : ' + Number(item.profit).toFixed(2) +SaleModel.currency?.symbol"
                          @update:model-value="item.profit = Number(CalcProfitAmount(item.currency_id,item.quantity,$event,item.final_price).profit).toFixed(2) "
                        />
                      </VCol>
                      <VCol
                        cols="12"
                        md="3"
                      >
                        <VTextField
                          rows="2"
                          readonly=""
                          :model-value="(item.price * item.quantity).toFixed(2)"
                          persistent-hint
                          :hint="'جمله ګټه : ' + Number(item.profit * item.quantity).toFixed(2) +SaleModel.currency?.symbol"
                          label="جمله مبلغ"
                        />
                      </VCol>
                    </VRow>
                  </div>
                </VCard>
              </div>
            </VCardText>
          </VCol>
        </VRow>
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
        label="پارتي بیلانس"
        readonly=""
      />
      <VTextField
        :model-value="Number(SaleModel.Lots.reduce((p,c)=> p + (c.price * c.quantity) ,0)).toFixed(2)"
        label="جمله مبلغ"
        class="mt-3"
        readonly=""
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
import { onBeforeMount, reactive, ref } from 'vue'

const selected = ref([])
const Consignees = ref(undefined)
const Currencies = ref(undefined)
const AvailiableLots = ref(undefined)

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
  search: '',
})

const SaleModel = reactive({
  bill_no: null,
  consignee: null,
  currency: null,
  date: new Date().toISOString().split('T')[0],
  Lots: [],
  StoreLoading: false,
  total_amount: null,
  balance: null,
  remarks: null,
  ClearForm: function(){
    this.bill_no = (JSON.parse(localStorage.getItem('_SYSTEM_INFOS'))).sale_no
    this.consignee = null
    this.currency = null
    this.date = new Date().toISOString().split('T')[0]
    this.Lots = []
    this.StoreLoading = false
    this.total_amount = null
    this.balance = null
    this.remarks = null
  },
  Validation: {
    bill_no: false,
    consignee: false,
    currency: false,
    date: false,
  },
})


const ToggleItemToSaleFn = (val, container, lot) => {
  if(SaleModel.currency&&val)
  {
    SaleModel.Lots.push({
      quantity: null,
      price: Number(CalcProfitAmount(container.package.currency.id, 0, 0, lot.price).exchanged).toFixed(2),
      lot_name: lot.lot.lot_name,
      item: lot.lot.item,
      id: lot.id,
      final_price: lot.price,
      item_id: lot.lot.item.id,
      package_id: container.package.id,
      lot_id: lot.lot.id,
      profit: 0,
      currency_id: container.package.currency.id,
      currency: Currencies.value.filter( c => c.currency_id == container.package.currency.id),
    })
  }
  else{
    SaleModel.Lots.splice(SaleModel.Lots.findIndex(l => l.id == lot.id), 1)
  }
}

const CalcProfitAmount = (currency_id, quantity, n_price, f_price) => {
  const defaultCurrency = Currencies.value.filter(c => c.currency_id == SaleModel.currency.currency_id)[0]
  let profit = 0
  let _  = 0

  Currencies.value.forEach(currency =>{
    if(currency.currency_id == currency_id)
    {
      _ = ( ( defaultCurrency.amount /  defaultCurrency.rate ) / (currency.amount / currency.rate) ) * Number(f_price)
      
      return profit = Number(n_price) - _
    }
  })

  return {
    profit: (profit),
    exchanged: _,
  }
}

const onSubmit = () => {
  if(!SaleModel.consignee) { SaleModel.Validation.consignee = true } else { SaleModel.Validation.consignee =  false }
  if(!SaleModel.bill_no) { SaleModel.Validation.bill_no = true } else { SaleModel.Validation.bill_no =  false }
  if(!SaleModel.currency) { SaleModel.Validation.currency = true } else { SaleModel.Validation.currency =  false }
  if(!SaleModel.date) { SaleModel.Validation.date = true } else { SaleModel.Validation.date =  false }
  const isItemsValid = SaleModel.Lots.some( l => (!l.quantity||!l.price))
  if(SaleModel.Lots.length && !isItemsValid && !SaleModel.Validation.date && !SaleModel.Validation.consignee && !SaleModel.Validation.bill_no && !SaleModel.Validation.currency)
  {
    SaleModel.StoreLoading = true
    SaleModel.total_amount = Number(SaleModel.Lots.reduce((p, c)=> p + (c.price * c.quantity), 0)).toFixed(2)
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'store_new_external_sale',
    }, SaleModel))
      .then(res=>{
        SaleModel.StoreLoading = false
        ReportModels.ShowSuccessMsg= true
        SaleModel.ClearForm()
        AvailiableLots.value = res.data[0]
        localStorage.setItem('_SYSTEM_INFOS', JSON.stringify(res.data[1]))
      })
      .catch(error=>{
        SaleModel.StoreLoading = false
        ReportModels.ErrorMsg = error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}

onBeforeMount(async() => {
  SaleModel.bill_no =  (JSON.parse(localStorage.getItem('_SYSTEM_INFOS'))).sale_no
  if(!Consignees.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'Consignee',
      }))
    }`)
      .then(Response=>{
        Consignees.value = Response.data.data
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
  if(!AvailiableLots.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_container_lots_for_sale',
      }))
    }`)
      .then(Response=>{
        AvailiableLots.value = Response.data.data
      })
  }
}) 
</script>

<style lang="sass">
.ps-font
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
