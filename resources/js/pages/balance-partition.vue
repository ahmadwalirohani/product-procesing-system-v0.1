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
      <VCol cols="5">
        <VCard>
          <VCardText>
            <VAutocomplete
              v-model="ReportModels.container"
              :items="Containers"
              item-title="package.code"
              item-value="package.id"
              label="کانټینر انتخاب"
              @update:model-value="GetContainerLotsFn"
            />

            <VDivider class="mt-5" />
            <VRow>
              <VCol cols="6">
                <VAutocomplete
                  v-model="ReportModels.share_holder"
                  label="شریک انتخاب"
                  class="mt-5"
                  :items="ShareHolders"
                  item-title="sname"
                  return-object=""
                  :error="ReportModels.Validation.share_holder"
                  item-value="id"
                />
              </VCol>
              <VCol cols="4">
                <VTextField
                  v-model="ReportModels.percent"
                  type="number"
                  prefix="%"
                  max="100"
                  :error="ReportModels.Validation.percent"
                  label="فیصدي ونډه"
                  class="mt-5"
                />
              </VCol>
              <VCol cols="2">
                <VBtn
                  :disabled="!ReportModels.container||!ReportModels.percent || ReportModels.percent >100 || !ReportModels.share_holder"
                  class="mt-5"
                  :loading="ReportModels.Storeloading"
                  @click="AddShareHolderPartionFn"
                >
                  <VIcon icon="tabler-circle-plus" />
                </VBtn>
              </VCol>
            </VRow>
            <VTable
              class="mt-4"
              height="33vh"
              fixed-header
            >
              <thead>
                <tr>
                  <th>No.</th>
                  <th>شریک</th>
                  <th>فیصدي</th>
                  <th>مبلغ</th>
                  <th>له ګټه څخه</th>
                  <th>تاریخ</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(s,i) in SHPartitions"
                  :key="i"
                >
                  <td>{{ i+1 }}</td>
                  <td>{{ s.share_holder.sname }}</td>
                  <td>{{ s.percent }}%</td>
                  <td>{{ s.amount }} {{ ContainerLots?.currency?.symbol }}</td>
                  <td>{{ s.base_amount }} {{ ContainerLots?.currency?.symbol }}</td>
                  <td>{{ new Date(s.created_at).toDateString() }}</td>
                </tr>
              </tbody>
            </VTable>
            <VDivider class="mt-5 mb-5" />
            <VTable height="100">
              <tr>
                <th>جمله ویش</th>
                <td class="text-lg">
                  <code>  {{ Number(SHPartitions.reduce((p,c)=> p + (c.amount) ,0) ).toFixed(2) }} {{ ContainerLots?.currency?.symbol }}  </code>
                </td>
              </tr>
              <tr>
                <th>صافي مبلغ</th>
                <td class="text-lg">
                  <code> {{ Number( ContainerLots?.profit_amount - SHPartitions.reduce((p,c)=> p + (c.amount) ,0)).toFixed(2) }} {{ ContainerLots?.currency?.symbol }} </code>
                </td>
              </tr>
            </VTable>
          </VCardText>
        </VCard>
      </VCol>
      <VCol cols="7">
        <VCard>
          <VCardText>
            <VTable
              fixed-footer
              fixed-header
              hover
              height="40vh"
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
                  <th>خرڅ سوي</th>
                  <th>پاته</th>
                  <th>ګټه</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(lot,index) in ContainerLots?.details"
                  :key="index"
                >
                  <td>{{ index+1 }}</td>
                  <td>{{ lot.lot.lot_name }}</td>
                  <td>{{ lot.lot.lot_code }}</td>
                  <td>{{ lot.lot.item.name }}</td>
                  <td>{{ lot.quantity }}</td>
                  <td>{{ lot.lot.pick.capacity }} کیلو</td>
                  <td>{{ lot.price }} {{ ContainerLots?.currency?.symbol }}</td>
                  <td>{{ lot.sold_quantity }} پیک</td>
                  <td>{{ lot.quantity - lot.sold_quantity }} پیک</td>
                  <td>{{ lot.profit }} {{ ContainerLots?.currency?.symbol }}</td>
                </tr>
              </tbody>
            </VTable>
            <VTable
              class="mt-4"
              height="200"
            >
              <tr>
                <th>کانټینر تمام شد</th>
                <td><code class="text-lg">{{ Number(ContainerLots?.container_final).toFixed(2) }} {{ ContainerLots?.currency?.symbol }}</code></td>
              </tr>
              <tr>
                <th> جمله فروش </th>
                <td><code class="text-lg">{{ Number(ContainerLots?.sold_amount).toFixed(2) }} {{ ContainerLots?.currency?.symbol }}</code></td>
              </tr>
              <tr>
                <th>کانټینر باقي</th>
                <td><code class="text-lg">{{ Number((ContainerLots?.container_final - ContainerLots?.sold_amount)>0?ContainerLots?.container_final - ContainerLots?.sold_amount:0).toFixed(2) }} {{ ContainerLots?.currency?.symbol }}</code></td>
              </tr>
              <tr>
                <th>جمله ګټه</th>
                <td><code class="text-lg">{{ Number(ContainerLots?.profit_amount).toFixed(2) }} {{ ContainerLots?.currency?.symbol }}</code></td>
              </tr>
            </VTable>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<script setup>
import axiosIns from '@/plugins/axios'
import { onBeforeMount, reactive, ref } from 'vue'

const Containers = ref(undefined)
const ContainerLots = ref(undefined)
const ShareHolders = ref(undefined)
const SHPartitions = ref([])

const ReportModels = reactive({
  ShowErrorMsg: false,
  ShowSuccessMsg: false,
  ErrorMsg: '',
  container: null,
  share_holder: null,
  percent: null,
  Storeloading: false,
  Validation: {
    share_holder: false,
    percent: false,
  },
  ClearForm: function()
  {
    this.percent = null
    this.share_holder = null
  },
})

const GetContainerLotsFn = p => {
  ContainerLots.value = Containers.value[Containers.value.findIndex(c => c.package_id == p)].package
  SHPartitions.value = ContainerLots.value.partitions
}

const AddShareHolderPartionFn = () => {
  if(!ReportModels.share_holder){ ReportModels.Validation.share_holder = true } else{ ReportModels.Validation.share_holder = false }
  if(!ReportModels.percent || ReportModels.percent > 100){ ReportModels.Validation.percent = true } else{ ReportModels.Validation.percent = false }
  if(!ReportModels.Validation.percent&&!ReportModels.Validation.share_holder)
  {
    ReportModels.Storeloading = true 
    axiosIns.post('/general/actions', Object.assign({}, {
      _class: 'StockActions',
      _method_name: 'create_container_balance_partition',
    }, {
      share_holder: ReportModels.share_holder.id,
      percent: ReportModels.percent,
      amount: (Number(ContainerLots.value.profit_amount - (SHPartitions.value.reduce((p, c) => p + ( c.share_holder.id == ReportModels.share_holder.id ? c.base_amount : 0 ), 0))) / 100) * Number(ReportModels.percent),
      base_amount: ContainerLots.value.profit_amount - (SHPartitions.value.reduce((p, c) => p + ( c.share_holder.id == ReportModels.share_holder.id ? c.base_amount : 0 ), 0)),
      package_id: ContainerLots.value.id,
    }))
      .then(res=>{
        SHPartitions.value = res.data
        ReportModels.ClearForm()
        ReportModels.Storeloading = false
        ReportModels.ShowSuccessMsg = true
      })
      .catch(Error=>{
        ReportModels.Storeloading = false
        ReportModels.ErrorMsg = Error.response.data.message
        ReportModels.ShowErrorMsg = true
      })
  }
}

onBeforeMount(async () =>{
  if(!ShareHolders.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'AccountsReports',
        _method_name: 'get_account_as_items',
        _account: 'ShareHolder',
      }))
    }`)
      .then(Response=>{
        ShareHolders.value = Response.data.data
      })
  }
  if(!Containers.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_container_lots_for_sale',
        is_partition: true,
      }))
    }`)
      .then(Response=>{
        Containers.value = Response.data.data
      })
  }
})
</script>

<style lang="sass">
.v-table__wrapper table
  overflow-x: auto
  white-space: nowrap
</style>
