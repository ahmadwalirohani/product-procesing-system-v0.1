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
      په عملیه کي مشکل سته
    </VSnackbar>
    <VCard>
      <VCardTitle class="pa-md">
        نوی شخص 
      </VCardTitle>
      <VCardText>
        <VRow class="pa-3">
          <VCol cols="6">
            <VForm
              ref="refForm"
              v-model="isFormValid"
              @submit.prevent="onSubmitFn"
            >
              <VRow>
                <VCol cols="6">
                  <VTextField
                    v-model="AccountForm.name"
                    label="نوم / تخلص"
                    :rules="[requiredValidator]"
                    variant="filled"
                  />
                </VCol>
                <VCol cols="6">
                  <VTextField
                    v-model="AccountForm.code"
                    :rules="[requiredValidator]"
                    label="کود"
                    variant="filled"
                  />
                </VCol>
                <VCol cols="6">
                  <VTextField
                    v-model="AccountForm.job"
                    label="وظیفه"
                    variant="filled"
                  />
                </VCol>
                <VCol cols="6">
                  <VTextField
                    v-model="AccountForm.phone"
                    label="مبایل شمیره"
                    variant="filled"
                  />
                </VCol>
                <VCol cols="6">
                  <VTextField
                    v-model="AccountForm.address"
                    label="ادرس"
                    :rules="[requiredValidator]"
                    variant="filled"
                  />
                </VCol>
                <VCol cols="6">
                  <VTextField
                    v-model="AccountForm.email"
                    label="ایمیل"
                    variant="filled"
                  />
                </VCol>
                <VCol cols="6">
                  <VSelect
                    v-model="AccountForm.type"
                    label="شخص ډول"
                    item-title="label"
                    :rules="[requiredValidator]"
                    item-value="value"
                    :items="[
                      {
                        label: 'خریدار',
                        value: 'Supplier'
                      },
                      {
                        label: 'مشتري',
                        value: 'Customer'
                      },
                      {
                        label: 'کمیشنکار',
                        value: 'Commissioner'
                      },
                      {
                        label: 'کارمند',
                        value: 'Employee'
                      }
                      ,
                      {
                        label: 'شریک',
                        value: 'ShareHolder'
                      }
                    ]"
                  />
                </VCol>
                <VCol cols="6">
                  <VFileInput
                    v-model="AccountForm.image"
                    accept="image/*"
                    label="عکس اپلود"
                    @update:model-value="PreviewUploadedFn"
                  />
                </VCol>
                <VCol cols="6">
                  <VBtn
                    block
                    type="submit"
                    :loading="AccountForm.StoreLoading"
                  >
                    ثبت
                  </VBtn>
                </VCol>
                <VCol cols="3">
                  <VBtn color="secondary">
                    <VIcon icon="tabler-refresh" />
                  </VBtn>
                </VCol>
                <VCol cols="2">
                  <VMenu
                    v-model="ReportModels.SearchMenu"
                    :close-on-content-click="false"
                    location="middle"
                  >
                    <template #activator="{ props }">
                      <VBtn
                        color="secondary"
                        v-bind="props"
                        block
                      >
                        <VIcon icon="tabler-search" />
                      </VBtn>
                    </template>

                    <VCard
                      min-width="300"
                      min-height="500"
                    >
                      <VCardText>
                        <VTextField
                          v-model="ReportModels.query"
                          label="پر نوم،  کود  پلټنه"
                        >
                          <template #append>
                            <VBtn
                              :loading="ReportModels.StoreLoading"
                              @click="SearchAccountFn"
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
                            v-for="(account,index) in Accounts"
                            :key="index"
                            :value="index"
                            ripple="wave"
                            @click="(
                              AccountForm.name = account.name,
                              AccountForm.email = account.email,
                              AccountForm.phone = account.phone,
                              AccountForm.address = account.address,
                              AccountForm.code = account.code,
                              AccountForm.job = account.job,
                              AccountForm.upload_img = account.image || '/user-avatar.png',
                              AccountForm.type = account.type,
                              AccountForm.id = account.id,
                              AccountForm.is_update = true
                            )"
                          >
                            <VListItemTitle> #{{ account.name }} &nbsp;&nbsp;&nbsp; #{{ account.code }}  {{ account.type }}  </VListItemTitle>
                          </VListItem>
                        </VList>
                      </VCardText>
                    </VCard>
                  </VMenu>
                </VCol>
              </VRow>
            </VForm>
          </VCol>
          <VCol cols="2">
            <VRow>
              <VCol
                cols="12"
                style="height: 230px;"
              >
                <Img
                  :src="AccountForm.upload_img"
                  style="width: 100%; height: 100%; border: 2px dashed grey;"
                />
              </VCol>
            </VRow>
          </VCol>
          <VCol cols="4">
            <VTable>
              <thead>
                <tr>
                  <th>اسعار</th>
                  <th>مبلغ</th>
                </tr>
              </thead>
              <tbody>
                <template
                  v-for="(currency,index) in AccountForm.Balancies"
                  :key="index"
                >
                  <tr v-if="currency.status">
                    <td>
                      {{ currency.name }}
                    </td>
                    <td>
                      <VTextField
                        v-model="AccountForm.Balancies[index].amount"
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
    </VCard>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import axiosIns from '@/plugins/axios'
import { onBeforeMount, reactive, ref } from 'vue'

const Currencies = ref(undefined)
const refForm = ref()
const isFormValid = ref(false)
const Accounts = ref([])

const ReportModels = reactive({
  ShowSuccessMsg: false,
  ShowErrorMsg: false,
  SearchMenu: false,
  query: null,
  StoreLoading: false,
})

const AccountForm = reactive({
  name: null,
  phone: null,
  email: null,
  address: null,
  type: null,
  image: null,
  upload_img: '/user-avatar.png',
  job: null,
  code: null,
  StoreLoading: false,
  is_update: false,
  id: null,
  Balancies: [],
  ClearForm: function()
  {
    this.name = null
    this.phone = null
    this.email = null
    this.address = null
    this.type = null
    this.image = null
    this.upload_img = '/user-avatar.png'
    this.job = null
    this.code = null
    this.StoreLoading = false
    this.is_update = false
    this.id = null
    this.Balancies.forEach(b => b.amount  = 0)
  },
})

const PreviewUploadedFn = v =>{
  if (v.length) {
    let reader = new FileReader()
    reader.onload = function () {
      AccountForm.upload_img = event.target.result
    }
    reader.readAsDataURL(v[0])
  }
}

const onSubmitFn = () => {
  refForm?.value.validate().then(({ valid })=>{
    if(valid)
    {
      AccountForm.StoreLoading = true

      const Config = {
        _class: 'AccountsActions',
        _method_name: 'create_new_account',
        _validation_class: 'CreateAccountRequest',
      }

      axiosIns.postForm('/general/actions', Object.assign({}, Config, AccountForm))
        .then(Response=>{
          AccountForm.StoreLoading = false
          ReportModels.ShowSuccessMsg = true
          AccountForm.ClearForm()
        })
        .catch(Error=>{
          AccountForm.StoreLoading = false
          ReportModels.ShowErrorMsg = true
        })
    }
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
          AccountForm.Balancies[index] = {
            amount: 0,
            name: currency.name,
            id: currency.id,
            status: currency.status,
          }
        })
      })
  }
})

const SearchAccountFn = () => {
  ReportModels.StoreLoading = true
  axiosIns.get(`/general/resources/${
    btoa(encodeURIComponent(JSON.stringify({
      _class: 'AccountsReports',
      _method_name: 'search_hr_account',
      filter: ReportModels.query,
    })))
  }`)
    .then(res=>{
      Accounts.value = res.data.data
      ReportModels.StoreLoading = false
    })
}
</script>
