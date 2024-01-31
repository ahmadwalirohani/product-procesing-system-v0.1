<template>
  <div>
    <VCard class="pa-5">
      <VSnackbar
        v-model="BankFormModel.ShowSuccessMsg"
        :timeout="2000"
        location="top"
        color="success"
      >
        عملیه په بریا سره اجرا سول
      </VSnackbar>
      <VSnackbar
        v-model="BankFormModel.ShowErrorMsg"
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
                نوی بانک
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </template>

            <!-- Dialog close btn -->
            <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

            <!-- Dialog Content -->
            <VCard title="نوي بانک زیاتول">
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
                      md="4"
                    >
                      <AppTextField
                        v-model="BankFormModel.name"
                        label="نوم"
                        class="ps-font"
                        :rules="[requiredValidator]"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppTextField
                        v-model="BankFormModel.owner_name"
                        label="مسؤل نوم"
                        :rules="[requiredValidator]"
                        class="ps-font"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <AppTextField
                        v-model="BankFormModel.phone"
                        class="ps-font"
                        label="مبایل نمبر"

                        persistent-hint
                      />
                    </VCol>
                  
                    <VCol cols="6">
                      <AppTextField
                        v-model="BankFormModel.email"
                        class="ps-font"
                        label="ایمیل"
                        persistent-hint
                      />
                    </VCol>
                    <VCol cols="6">
                      <AppTextField
                        v-model="BankFormModel.address"
                        class="ps-font"
                        label="ادرس"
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
                            v-for="(currency,index) in BankFormModel.Balancies"
                            :key="index"
                          >
                            <tr v-if="currency.status">
                              <td>
                                {{ currency.name }}
                              </td>
                              <td>
                                <VTextField
                                  v-model="BankFormModel.Balancies[index].amount"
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
                    v-if="BankFormModel.is_update"
                    type="submit"
                    color="secondary"
                    :loading="BankFormModel.StoreLoading"
                  >
                    تغیر
                  </VBtn>
                  <VBtn
                    v-else
                    type="submit"
                    :loading="BankFormModel.StoreLoading"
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
        :items="BankRows"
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
                بیلانسونه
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
const BankRows = ref(undefined)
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

const BankFormModel = reactive({
  name: null,
  owner_name: null,
  phone: null,
  email: null,
  address: null,
  StoreLoading: false,
  is_update: false,
  Balancies: [],
  id: null,
  ShowSuccessMsg: false,
  ShowErrorMsg: false,
  ClearForm: function(){
    this.name = null
    this.owner_name = null
    this.phone = null
    this.email = null
    this.address = null
    this.StoreLoading = false
    this.is_update = false
    this.id = null
  },
})

const UpdateItemFn = row => {
  BankFormModel.name = row.name
  BankFormModel.owner_name = row.owner_name
  BankFormModel.phone = row.phone
  BankFormModel.email = row.email
  BankFormModel.address = row.address
  BankFormModel.is_update = true
  BankFormModel.id = row.id
  isDialogVisible.value = true
}

const ActivateModelFn = row => {
  axiosIns.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'Bank',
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
    key: 'owner_name',
    sortable: true,
    title: 'مسؤل نوم',
  },
  {
    align: 'start',
    key: 'phone',
    sortable: true,
    title: 'مبایل شمیره',
  },
  {
    align: 'start',
    key: 'email',
    sortable: true,
    title: 'ایمیل',
  },
  {
    align: 'start',
    key: 'address',
    sortable: true,
    title: 'ادرس',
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
      BankFormModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'FianancialActions',
        _method_name: 'store_bank',
        _validation_class: 'CreateBankRequest',
      }, BankFormModel))
        .then(Response=>{
          BankFormModel.StoreLoading = false
          BankFormModel.ShowSuccessMsg = true
          isDialogVisible.value = false
          BankFormModel.ClearForm()
          BankRows.value = Response.data.data
        })
        .catch(Error=>{
          BankFormModel.StoreLoading = false
          BankFormModel.ShowErrorMsg = true
        })
    }
  })
}

onBeforeMount(async () => {
  if(!BankRows.value)
  {
    FetchData()
  }
})
function FetchData()
{
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'FinancialReports',
      _method_name: 'get_bank_resource',
    }))
  }`)
    .then(res=>{
      BankRows.value = res.data.data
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
          BankFormModel.Balancies[index] = {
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
