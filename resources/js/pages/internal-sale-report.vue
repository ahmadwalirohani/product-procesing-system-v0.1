<template>
  <div>
    <VCard>
      <VCardText>
        <VRow>
          <VCol cols="3">
            <VAutocomplete
              v-model="ReportModels.customer"
              variant="filled"
              label="مشتري"
              :items="Customer"
              item-title="name"
              item-value="id"
              clearable=""
              return-object=""
            />
          </VCol>
          <!--
            <VCol cols="2">
            <VAutocomplete
            v-model="ReportModels.item"
            variant="filled"
            label="جنس"
            :items="Items"
            clearable=""
            item-value="id"
            item-title="name"
            return-object=""
            />
            </VCol> 
          -->
          <VCol cols="2">
            <VAutocomplete
              v-model="ReportModels.currency"
              variant="filled"
              label="اسعار"
              :items="Currencies"
              clearable=""
              item-title="name"
              item-value="id"
              return-object=""
            />
          </VCol>
          <VCol cols="1">
            <VTextField
              v-model="ReportModels.bill_no"
              variant="filled"
              label="بیل نمبر"
              clearable=""
            />
          </VCol>
          <VCol cols="2">
            <VTextField
              v-model="ReportModels.start_date"
              variant="filled"
              type="date"
              label="شروع نیټه"
            />
          </VCol>
          <VCol cols="2">
            <VTextField
              v-model="ReportModels.end_date"
              variant="filled"
              label="ختم نیټه"
              type="date"
            />
          </VCol>
          <VCol>
            <VBtn
              :loading="ReportModels.Loading"
              @click="(ReportModels.is_filter = true), LoadData()"
            >
              <VIcon icon="tabler-search" />
            </VBtn>
          </VCol>
          <VCol>
            <VMenu
              v-model="ReportModels.VisitorMenu"
              :close-on-content-click="false"
              location="top"
            >
              <template #activator="{ props }">
                <VBtn
                  color="dark"
                  v-bind="props"
                >
                  کمیشنکار 
                </VBtn>
              </template>

              <VCard min-width="300">
                <VCardTitle />
                <VCardText class="mt-5">
                  <VAutocomplete
                    v-model="ReportModels.commissioner"
                    :items="Visitors"
                    item-title="name"
                    item-value="id"
                    label="کمیشنکار انتخاب"
                  />
                </VCardText>
              </VCard>
            </VMenu>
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
      </VCardText>
      <VDivider />
      <VCardText>
        <VTable
          height="65vh"
          fixed-header
        >
          <thead>
            <tr>
              <th>#</th>
              <th>No.</th>
              <th>مشتري</th>
              <th>بیل نمبر</th>
              <th>تاریخ</th>
              <th>جمله مبلغ</th>
              <th>جمله تخفیف</th>
              <th>جمله ګټه</th>
              <th>تفصیل</th>
            </tr>
          </thead>
          <tbody>
            <template
              v-for="(sale, index) in ReportData"
              :key="index"
            >
              <tr>
                <td>
                  <IconBtn @click="sale.is_expand = !sale.is_expand">
                    <VIcon
                      :icon="
                        sale.is_expand
                          ? 'tabler-circle-minus'
                          : 'tabler-circle-plus'
                      "
                    />
                  </IconBtn>
                  <IconBtn
                    title="Print Sale Bill"
                    @click="PrintSaleBillFn(sale)"
                  >
                    <VIcon icon="tabler-printer" />
                  </IconBtn>
                  <IconBtn
                    title="Print Gate  Pass"
                    @click="PrintGatepassFn(sale)"
                  >
                    <VIcon icon="tabler-printer" />
                  </IconBtn>
                </td>
                <td>{{ index + 1 }}</td>
                <td>{{ sale.customer.name }} {{ sale.customer.code }}</td>
                <td>
                  <VChip>{{ sale.bill_no }}</VChip>
                </td>
                <td>{{ new Date(sale.created_at).toDateString() }}</td>
                <td>
                  <code>{{ sale.total_amount }} {{ sale.currency.symbol }}</code>
                </td>
                <td>
                  <code>{{ sale.discount_amount }} {{ sale.currency.symbol }}</code>
                </td>
                <td>
                  <code>{{
                          sale.details.reduce((p, c) => p + c.profit, 0).toFixed(2)
                        }}
                    {{ sale.currency.symbol }}</code>
                </td>
                <td>
                  <VChip v-if="typeof sale.commissioner == 'object'">
                    {{ sale.commissioner?.name }}
                  </VChip>
                  {{ sale.remarks }}
                </td>
              </tr>
              <tr
                v-show="sale.is_expand"
                style="background-color: rgb(255 196 118 / 29%) !important"
              >
                <th>No.</th>
                <th>جنس</th>
                <th>تعداد / وزن</th>
                <th>قیمت</th>
                <th>جمله</th>
                <th>تخفیف</th>
                <th colspan="3">
                  تفصیل
                </th>
              </tr>
              <template
                v-for="(item, i) in sale.details"
                :key="i"
              >
                <tr
                  v-show="sale.is_expand"
                  v-if="sale.id == item.sale_id"
                  style="background-color: rgb(255 146 0 / 7%) !important"
                >
                  <td>{{ i + 1 }}</td>
                  <td>
                    {{ item.item.name }} &nbsp;&nbsp;&nbsp; <VChip v-if="item.batch_no">
                      {{ item.batch_no }}-#
                    </VChip>
                  </td>
                  <td>{{ item.quantity }} {{ item.unit.name }}</td>
                  <td>
                    <code>{{ Number(item.price).toFixed(2) }}
                      {{ sale.currency.symbol }}</code>
                  </td>
                  <td>
                    <code>{{ Number(item.price * item.quantity).toFixed(2) }}
                      {{ sale.currency.symbol }}</code>
                  </td>
                  <td>
                    <code>{{ Number(item.discount).toFixed(2) }}
                      {{ sale.currency.symbol }}</code>
                  </td>
                  <td colspan="3">
                    {{ item.remarks }}
                  </td>
                </tr>
              </template>
            </template>
          </tbody>
        </VTable>

        <div>
          <span>جمله مبلغ :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce((p, c) => p + c.total_amount, 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله تخفیف :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce((p, c) => p + c.discount_amount, 0)
              ).toFixed(2)
            }}</code>
          <br>
          <span>جمله ګټه :-</span>
          <code>
            {{
              Number(
                ReportData?.reduce(
                  (p, c) => p + c.details.reduce((p1, c1) => p1 + c1.profit, 0),
                  0
                )
              ).toFixed(2)
            }}</code>
          <br>
        </div>
      </VCardText>
    </VCard>
  </div>
</template>

<script setup>
import axiosIns from "@/plugins/axios"
import print from '@/plugins/print'


const ReportModels = reactive({
  customer: null,
  start_date: new Date().toISOString().split("T")[0],
  end_date: new Date().toISOString().split("T")[0],
  bill_no: null,
  item: null,
  currency: null,
  is_filter: false,
  Loading: false,
  commissioner: null,
  VisitorMenu: false,
})

const Visitors = ref([])

const ReportData = ref(undefined)
const Customer = ref(undefined)
const Items = ref(undefined)
const Currencies = ref(undefined)

onBeforeMount(async () => {
  if (!ReportData.value) {
    LoadData()
  }

  if (!Customer.value) {
    axiosIns
      .get(
        `/general/resources/${btoa(
          JSON.stringify({
            _class: "AccountsReports",
            _method_name: "get_account_as_items",
            _account: "Customer",
          }),
        )}`,
      )
      .then(Response => {
        Customer.value = Response.data.data
      })
  }
  if (!Currencies.value) {
    axiosIns
      .get(
        `/general/resources/${btoa(
          encodeURIComponent(
            JSON.stringify({
              _class: "SettingReport",
              _method_name: "get_currencies_as_items",
            }),
          ),
        )}`,
      )
      .then(Response => {
        Currencies.value = Response.data.data
      })
  }
  if (!Items.value) {
    axiosIns
      .get(
        `/general/resources/${btoa(
          encodeURIComponent(
            JSON.stringify({
              _class: "StockReports",
              _method_name: "get_items_as_items",
            }),
          ),
        )}`,
      )
      .then(Response => {
        Items.value = Response.data.data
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
function LoadData() {
  ReportModels.Loading = true
  axiosIns
    .get(
      `/general/resources/${btoa(
        encodeURIComponent(
          JSON.stringify(
            Object.assign(
              {},
              {
                _class: "StockReports",
                _method_name: "get_sale_report",
              },
              ReportModels,
            ),
          ),
        ),
      )}`,
    )
    .then(Response => {
      ReportData.value = Response.data.data
      ReportModels.Loading = false
    })
    .catch(Error => {
      ReportModels.Loading = false
    })
}

const PrintSaleBillFn = sale => {
  print('/print/invoice_printout', {
    name: sale.customer.name,
    phone: sale.customer.phone ?? '',
    code: sale.customer.code,
    bill_no: sale.bill_no,
    date: new Date(sale.created_at).toDateString(),
    total_amount: sale.details.reduce( (p, c) => p + (c.price * c.quantity ), 0) + ' '+ sale.currency.symbol,
    discount_amount: sale.discount_amount + ' '+ sale.currency.symbol,
    net_amount: (sale.details.reduce( (p, c) => p + (c.price * c.quantity ), 0) -  sale.discount_amount) + ' '+ sale.currency.symbol,
    data: function()
    {
      let _Rows = ''
      sale.details.forEach(function(item, index){
        _Rows += `<tr>`
        _Rows += `<td> ${ index+1 } </td>`
        _Rows += `<td> ${ item.item.name } </td>`
        _Rows += `<td> ${ item.price } ${ sale.currency.symbol }</td>`
        _Rows += `<td> ${ item.quantity } ${ item.unit.name } </td>`
        _Rows += `<td> ${ item.price * item.quantity } ${ sale.currency.symbol }</td>`
        _Rows += `</tr>`
      })
            
      return _Rows
    },
  })
}

const PrintGatepassFn = sale => {
  print('/print/gate_pass_printout', {
    items: function(){
      let itemRows = ''
      sale.details.forEach(item=>{
        itemRows += `<li> <span> ${ item.item.name } |</span>&nbsp;&nbsp;<span><code>${ item.quantity }</code> ${ item.unit.name }</span> </li>`
      })
            
      return itemRows
    },
    customer: sale.customer.name,
    branch: sale.remarks,
    title: 'فروش اجناس',
    branch_title: 'تفصیل:',

  })
}
</script>

<style lang="sass" scoped>
.code
  color: #313131
</style>
