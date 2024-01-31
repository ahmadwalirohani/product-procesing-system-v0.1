<template>
  <div>
    <VCard class="pa-5">
      <VSnackbar
        v-model="TillFormModel.ShowSuccessMsg"
        :timeout="2000"
        location="top"
        color="success"
      >
        عملیه په بریا سره اجرا سول
      </VSnackbar>
      <VSnackbar
        v-model="TillFormModel.ShowErrorMsg"
        :timeout="2000"
        location="top"
        color="primary"
      >
        په عملیه کي مشکل سته
      </VSnackbar>
      <VCardTitle>
        <div class="demo-space-x">
          <VDialog
            v-model="isDialogVisible"
            max-width="600"
          >
            <!-- Dialog Activator -->
            <template #activator="{ props }">
              <VBtn v-bind="props">
                نوی دخل / تجري 
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </template>

            <!-- Dialog close btn -->
            <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

            <!-- Dialog Content -->
            <VCard title="نوي دخل / تجري  زیاتول">
              <VForm
                ref="refForm"
                v-model="isFormValid"
                @submit.prevent="onSubmit"
              >
                <VCardText>
                  <VRow>
                    <VCol
                      cols="12"
                      sm="6"
                      md="12"
                    >
                      <AppTextField
                        v-model="TillFormModel.name"
                        label="نوم"
                        class="ps-font"
                        :rules="[requiredValidator]"
                      />
                    </VCol>
                    
                    <VCol cols="12">
                      <AppTextField
                        v-model="TillFormModel.type"
                        class="ps-font"
                        label="ډول"
                        :rules="[requiredValidator]"

                        persistent-hint
                      />
                    </VCol>
                    <VCol cols="12">
                      <VTable>
                        <thead>
                          <tr>
                            <th>اسعار</th>
                            <th>مبلغ</th>
                          </tr>
                        </thead>
                        <tbody>
                          <template
                            v-for="(currency,index) in TillFormModel.Balancies"
                            :key="index"
                          >
                            <tr v-if="currency.status">
                              <td>
                                {{ currency.name }}
                              </td>
                              <td>
                                <VTextField
                                  v-model="TillFormModel.Balancies[index].amount"
                                  label="زوړ بیلانس"
                                />
                              </td>
                            </tr>
                          </template>
                        </tbody>
                      </VTable>
                    </VCol>
                  </VRow>
                </VCardText>

                <VCardText class="d-flex justify-end flex-wrap gap-3">
                  <VBtn
                    variant="tonal"
                    color="secondary"
                    @click="isDialogVisible = false"
                  >
                    بندول
                  </VBtn>
                  <VBtn
                    v-if="TillFormModel.is_update"
                    type="submit"
                    color="secondary"
                    :loading="TillFormModel.StoreLoading"
                  >
                    تغیر
                  </VBtn>
                  <VBtn
                    v-else
                    type="submit"
                    :loading="TillFormModel.StoreLoading"
                  >
                    ثبت
                  </VBtn>
                </VCardText>
              </VForm>
            </VCard>
          </VDialog>
          
          <VTextField
            v-model="ReportModel.filter"
            append-icon="mdi-magnify"
            label="Search"
            single-line
            hide-details
          />
        </div>
      </VCardTitle>
      <VDataTable
        :headers="headers"
        :items="TillRows"
        :search="ReportModel.filter"
        height="500"
        fixed-header
        fixed-footer
      >
        <!-- Status  -->
        <template #item.status="{ item }">
          <VChip
            :color="resolveUserStatusVariant(item.raw.status).color"
            size="small"
            label
            class="text-capitalize"
          >
            {{ resolveUserStatusVariant(item.raw.status).value }}
          </VChip>
        </template> 

        <!-- Actions  -->
        <template #item.actions="{ item }">
          <IconBtn
            v-show="false"
            @click="deleteDialog = true, UserForm.id = item.raw.id"
          >
            <VIcon icon="tabler-trash" />
          </IconBtn>
          <IconBtn>
            <VIcon
              icon="tabler-edit"
              @click="UpdateItemFn(item.raw)"
            />
          </IconBtn>
          <IconBtn @click="ActivateModelFn(item.raw)">
            <VIcon :icon="resolveUserStatusVariant(item.raw.status).icon" />
          </IconBtn>
          <VMenu
            v-model="item.raw.menu"
            :close-on-content-click="false"
            location="end"
          >
            <template #activator="{ props }">
              <VBtn
                color="indigo"
                v-bind="props"
              >
                موجودي
              </VBtn>
            </template>

            <VCard min-width="300">
              <VTable>
                <thead>
                  <tr>
                    <th class="text-center">
                      اسعار
                    </th>
                    <th class="text-center">
                      بیلانس
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(balance,index) in item.raw.balancies"
                    :key="index"
                  >
                    <td>{{ balance.currency.name }}</td>
                    <td>{{ Number(balance.balance).toFixed(2) }} {{ balance.currency.symbol }}</td>
                  </tr>
                </tbody>
              </VTable>
            </VCard>
          </VMenu>
        </template>
      </VDataTable>
    </VCard>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import axiosIns from '@/plugins/axios'
import { onBeforeMount, reactive, ref } from 'vue'
import { VDataTable } from 'vuetify/labs/VDataTable'

const isDialogVisible = ref(false)
const refForm = ref()
const TillRows = ref(undefined)
const isFormValid = ref(false)
const Currencies = ref(undefined)

const resolveUserStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const ReportModel = reactive({
  filter: '',
})

const TillFormModel = reactive({
  name: null,
  type: null,
  StoreLoading: false,
  is_update: false,
  Balancies: [],
  id: null,
  ShowSuccessMsg: false,
  ShowErrorMsg: false,
  ClearForm: function(){
    this.name = null
    this.type = null
    this.StoreLoading = false
    this.is_update = false
    this.id = null
  },
})

const UpdateItemFn = row => {
  TillFormModel.name = row.name
  TillFormModel.type = row.type
  TillFormModel.is_update = true
  TillFormModel.id = row.id
  isDialogVisible.value = true
}

const ActivateModelFn = row => {
  axiosIns.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'Till',
    status: row.status,
  }))}`)
    .then(res=>{
      FetchData()
    })
}

const headers = ref([
  {
    align: 'start',
    key: 'id',
    sortable: true,
    title: 'ID',
  },
  {
    align: 'start',
    key: 'name',
    sortable: true,
    title: 'نوم',
  },
  {
    align: 'start',
    key: 'type',
    sortable: true,
    title: 'ډول',
  },
  {
    align: 'start',
    key: 'status',
    sortable: true,
    title: 'حالت',
  },
  {
    key: 'actions',
    title: 'عملیي',
  },
])

const onSubmit = () =>{
  refForm.value?.validate().then(({ valid })=>{
    if(valid)
    {
      TillFormModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'FianancialActions',
        _method_name: 'store_till',
        _validation_class: 'CreateTillRequest',
      }, TillFormModel))
        .then(Response=>{
          TillFormModel.StoreLoading = false
          TillFormModel.ShowSuccessMsg = true
          isDialogVisible.value = false
          TillFormModel.ClearForm()
          TillRows.value = Response.data.data
        })
        .catch(Error=>{
          TillFormModel.StoreLoading = false
          TillFormModel.ShowErrorMsg = true
        })
    }
  })
}

onBeforeMount(async () => {
  if(!TillRows.value)
  {
    FetchData()
  }
})
function FetchData()
{
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'FinancialReports',
      _method_name: 'get_till_resource',
    }))
  }`)
    .then(res=>{
      TillRows.value = res.data.data
    })
}

onBeforeMount(async() => {
  if(!Currencies.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_currencies_as_options',
      }))
    }`)
      .then(res=>{
        res.data.data.forEach((currency, index)=>{
          TillFormModel.Balancies[index] = {
            amount: 0,
            name: currency.name,
            id: currency.id,
            status: currency.status,
          }
        })
      })
  }
})
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
