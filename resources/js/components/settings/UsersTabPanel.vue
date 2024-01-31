<template>
  <div>
    <VCol cols="12">
      <VCard>
        <VCardText class="d-flex flex-wrap py-4 gap-4">
          <!--
            <div class="me-3 d-flex gap-3">
            <AppSelect
            :model-value="options.itemsPerPage"
            :items="[
            { value: 10, title: '10' },
            { value: 25, title: '25' },
            { value: 50, title: '50' },
            { value: 100, title: '100' },
            { value: -1, title: 'All' },
            ]"
            style="width: 6.25rem;"
            @update:model-value="options.itemsPerPage = parseInt($event, 10)"
            />
            </div> 
          -->
          <VSpacer />

          <div class="app-user-search-filter d-flex align-center flex-wrap gap-4">
            <!-- 👉 Search  -->
            <!--
              <div style="inline-size: 10rem;">
              <AppTextField
              v-model="searchQuery"
              placeholder="Search"
              density="compact"
              />
              </div> 
            -->

            <!-- 👉 Export button -->
            <!--
              <VBtn
              variant="tonal"
              color="secondary"
              prepend-icon="tabler-screen-share"
              >
              Export
              </VBtn> 
            -->

            <!-- 👉 Add user button -->
            <VBtn
              prepend-icon="tabler-plus"
              @click="isDialogVisible = true"
            >
              نوی یوزر
            </VBtn>
          </div>
        </VCardText>

        <VDivider />

        <!-- SECTION datatable -->
        <VDataTableServer
          v-model:items-per-page="options.itemsPerPage"
          v-model:page="options.page"
          :items="users"
          :items-length="totalRows"
          :headers="headers"
          class="text-no-wrap"
          height="500"
          fixed-header=""
          :search="searchQuery"
          @update:options="options = $event"
        >
          <!-- Status -->
          <template #item.image="{item}">
            <VImg
              :src="item.raw.image"
              width="50"
            />
          </template>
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
          

          <!-- Actions -->
          <template #item.actions="{ item }">
            <IconBtn @click="deleteDialog = true, UserForm.id = item.raw.id">
              <VIcon icon="tabler-trash" />
            </IconBtn>
            <IconBtn>
              <VIcon
                icon="tabler-edit"
                @click="UpdateUserFn(item.raw)"
              />
            </IconBtn>
            <IconBtn @click="ActivateModelFn(item.raw)">
              <VIcon :icon="resolveUserStatusVariant(item.raw.status).icon" />
            </IconBtn>
            
            <IconBtn
              v-if="false"
              @click="SetPrivilegsFn(item.raw)"
            >
              <VIcon icon="tabler-check" />
            </IconBtn>
          </template>

          <!-- pagination -->
          <template #bottom>
            <VDivider />
            <div class="d-flex align-center justify-sm-space-between justify-center flex-wrap gap-3 pa-5 pt-3">
              <p class="text-sm text-disabled mb-0">
                {{ paginationMeta(options, totalRows) }}
              </p>

              <VPagination
                v-model="options.page"
                :length="Math.ceil(totalRows / options.itemsPerPage)"
                :total-visible="$vuetify.display.xs ? 1 : Math.ceil(totalRows / options.itemsPerPage)"
                @update:model-value="OnPaginateFn"
              >
                <template #prev="slotProps">
                  <VBtn
                    variant="tonal"
                    color="default"
                    v-bind="slotProps"
                    :icon="false"
                  >
                    شاته
                  </VBtn>
                </template>

                <template #next="slotProps">
                  <VBtn
                    variant="tonal"
                    color="default"
                    v-bind="slotProps"
                    :icon="false"
                  >
                    مخته
                  </VBtn>
                </template>
              </VPagination>
            </div>
          </template>
        </VDataTableServer>
        <!-- SECTION -->
      </VCard>

      <!-- 👉 Add New User -->
      <VDialog
        v-model="isDialogVisible"
        max-width="600"
      >
        <!-- Dialog close btn -->
        <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

        <!-- Dialog Content -->
        <VCard title="نوي یوزر زیاتول">
          <VForm
            ref="refForm"
            v-model="isFormValid"
            @submit.prevent="addNewUser"
          >
            <VCardText>
              <VAlert
                v-show="errorShow"
                color="danger"
              >
                د ډیټا په داخلولو کي مشکل سته
              </VAlert>
            </VCardText>
            <VCardText>
              <VRow>
                <VCol
                  cols="12"
                  sm="6"
                  md="12"
                >
                  <AppTextField
                    v-model="UserForm.name"
                    label="نوم"
                    :rules="[ requiredValidator ]"
                    class="ps-font"
                  />
                </VCol>
                <VCol
                  cols="12"
                  sm="6"
                  md="12"
                >
                  <AppTextField
                    v-model="UserForm.email"
                    label="ایمیل"
                    :rules="[emailValidator,requiredValidator]"
                    type="email"
                    class="ps-font"
                  />
                </VCol>
                <VCol
                  cols="12"
                  sm="6"
                  md="12"
                >
                  <AppTextField
                    v-model="UserForm.password"
                    label="پاسورډ"
                    type="password"
                    :rules="[requiredValidator]"
                    class="ps-font"
                  />
                </VCol>
                <VCol
                  cols="12"
                  sm="6"
                  md="12"
                >
                  <AppSelect
                    v-model="UserForm.role"
                    label="ډول"
                    class="ps-font"
                    item-value="value"
                    item-title="label"
                    :rules="[requiredValidator]"
                    :items="[{ label: 'اډمین' , value: 'admin' },{ label: 'منشي' , value: 'accountant'}]"
                  />
                </VCol>
                <VCol
                  cols="12"
                  sm="6"
                  md="12"
                >
                  <VFileInput
                    v-model="UserForm.image"
                    label="عکس"
                    prepend-icon="tabler-camera"
                  />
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
                v-if="UserForm.is_update"
                type="submit"
                color="success"
                :loading="UserForm.StoreLoading"
              >
                تغیر
              </VBtn>
              <VBtn
                v-if="!UserForm.is_update"
                type="submit"
                :loading="UserForm.StoreLoading"
              >
                ثبت
              </VBtn>
            </VCardText>
          </VForm>
        </VCard>
      </VDialog>
    </VCol>
    <!-- 👉 Delete Dialog  -->
    <VDialog
      v-model="deleteDialog"
      max-width="500px"
    >
      <VCard>
        <VCardTitle class="pa-10">
          ایا تاسي مطمین یاست
        </VCardTitle>

        <VCardActions>
          <VSpacer />

          <VBtn
            color="error"
            variant="outlined"
            @click="deleteDialog = false"
          >
            Cancel
          </VBtn>

          <VBtn
            color="success"
            variant="elevated"
            @click="deleteDataFn(UserForm.id)"
          >
            OK
          </VBtn>

          <VSpacer />
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog
      v-model="isPrivilegesVisible"
      max-width="600"
    >
      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isPrivilegesVisible = !isPrivilegesVisible" />

      <!-- Dialog Content -->
      <VCard title="یوزر صلاحیتونه">
        <VCardText>
          <VRow>
            <template
              v-for="(mainRoute,index) in Privileges"
              :key="index"
            >
              <VCol cols="4">
                <VCheckbox
                  v-model="mainRoute.disable"
                  :label="mainRoute.title"
                />
              </VCol>
            </template>
          </VRow>
        </VCardText>

        <VCardText class="d-flex justify-end flex-wrap gap-3">
          <VBtn
            variant="tonal"

            color="secondary"
            @click="isPrivilegesVisible = false"
          >
            بندول
          </VBtn>

          <VBtn
            type="submit"
            :loading="UserForm.StoreLoading"
            @click="StorePrivilegesFn"
          >
            ثبت
          </VBtn>
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import { paginationMeta } from '@/@fake-db/utils'
import axiosIns, { default as axios } from '@axios'
import { reactive } from 'vue'
import { VDataTableServer } from 'vuetify/labs/VDataTable'

const searchQuery = ref('')
const isFormValid  = ref(false)
const totalPage = ref(1)
const totalRows = ref(0)
const deleteDialog =  ref(false)
const users = ref([])
const refForm = ref()
const errorShow = ref(false)
const isDialogVisible = ref(false)
const isPrivilegesVisible = ref(false)
let PageLink = []

const options = ref({
  page: 1,
  itemsPerPage: 50,
  sortBy: [],
  groupBy: [],
  search: undefined,
  user_id: null,
})

const Privileges = ref([
  {
    title: 'عمومي صفحه',
    to: { name: 'index' },
    icon: { icon: 'tabler-smart-home' },
    disable: false,
  },
  {
    disable: false,
    title: 'ګدام داري',
    icon: { icon: 'tabler-smart-home' },
    children: [
      {
        title: 'اجناس',
        to: 'all-items',
        icon: { icon: 'tabler-chart-pie-2' },
        disable: false,
      },
      {
        title: 'ګدامونه',
        to: 'all-stocks',
        icon: { icon: 'tabler-atom-2' },
        disable: false,

      },
      {
        title: 'ضایعات',
        to: 'item-wastages',
        icon: { icon: 'tabler-3d-cube-sphere' },
        disable: false,

      },
      {
        title: 'داخلي فروش',
        to: 'item-internal-sale',
        icon: { icon: 'tabler-3d-cube-sphere' },
        disable: false,

      },
    ],
  },
  {
    disable: false,
    title: 'جنس پروسس',
    icon: { icon: 'tabler-smart-home' },
    children: [
      {
        title: 'خریداري',
        to: 'item-purchase',
        disable: false,
        icon: { icon: 'tabler-chart-pie-2' },
      },
      {
        title: 'ویش/ بسته بندي',
        disable: false,
        to: 'item-process',
        icon: { icon: 'tabler-atom-2' },
      },
      {
        title: 'خریداري تمام شد',
        to: 'purchase-finalization',
        disable: false,
        icon: { icon: 'tabler-chart-pie-2' },
      },
      {
        title: 'اجناس پکیجینګ',
        to: 'item-packaging',
        disable: false,
        icon: { icon: 'tabler-3d-cube-sphere' },
      },
      {
        title: 'اجناس صادرول',
        to: 'item-shipping',
        disable: false,
        icon: { icon: 'tabler-3d-cube-sphere' },
      },
      {
        title: 'اجناس خارجي فروش',
        to: 'item-external-sale',
        disable: false,
        icon: { icon: 'tabler-3d-cube-sphere' },
      },
    ],
  },
  {
    title: 'اشخاص',
    disable: false,
    icon: { icon: 'tabler-users-group' },
    children: [
      {
        title: 'نوی شخص',
        to: 'accounts-addition',
        icon: { icon: 'tabler-user-plus' },
        disable: false,
      },
      {
        title: 'اشخاصو لیست',
        to: 'accounts-list',
        icon: { icon: 'tabler-users-group' },
        disable: false,
      },
      {
        title: 'اشخاصو کهاته',
        icon: { icon: 'tabler-user-search' },
        disable: false,
        children: [
          {
            title: 'مشتري کهاته',
            icon: { icon: 'tabler-user' },
            disable: false,
            to: 'customer-ledger',
          },
          {
            title: 'خریدار کهاته',
            icon: { icon: 'tabler-user' },
            disable: false,
            to: 'supplier-ledger',
          },
          {
            title: 'کمیشنکار کهاته',
            icon: { icon: 'tabler-user' },
            disable: false,
            to: 'commissioner-ledger',
          },
          {
            title: 'شریک کهاته',
            icon: { icon: 'tabler-user' },
            disable: false,
            to: 'share-holder-ledger',
          },
          {
            title: 'پارټي / کونسایني کهاته',
            icon: { icon: 'tabler-user' },
            disable: false,
            to: 'consignee-ledger',
          },
          {
            title: 'کارمند کهاته',
            icon: { icon: 'tabler-user' },
            to: 'employee-ledger',
            disable: false,
          },
        ],
      },
    ],
  },
  {
    title: 'مالي چاري',
    icon: { icon: 'tabler-users-group' },
    disable: false,
    children: [
      {
        title: 'بانک / صرافي',
        to: 'bank-list',
        icon: { icon: 'tabler-user-plus' },
        disable: false,
      },
      {
        title: 'دخل / تجري',
        to: 'till-list',
        icon: { icon: 'tabler-users-group' },
        disable: false,
      },
      {
        title: 'روزنامچه رسول',
        to: 'journal-entry',
        icon: { icon: 'tabler-user-search' },
        disable: false,
      },
    ],
  },
  {
    title: 'راپورونه',
    icon: { icon: 'tabler-report-search' },
    disable: false,
    children: [
      {
        title: 'د حسابونو ویش ',
        to: 'balance-partition',
        disable: false,
      },
      {
        title: 'دخل /  صرافي کهاته',
        to: 'till-ledger',
        disable: false,
      },
      {
        title: 'د خریداري راپور',
        to: 'purchase-report',
        disable: false,
      },
      {
        title: 'داخلي فروش راپور',
        to: 'internal-sale-report',
        disable: false,
      },
      {
        title: 'خارجي فروش راپور',
        to: 'external-sale-report',
        disable: false,
      },
      {
        title: 'پورونه',
        to: 'loan-report',
        disable: false,
      },
      {
        title: 'عوایدو او مصارفو راپور',
        to: 'expense-income-report',
        disable: false,
      },
      {
        title: 'کانتینر تفصیلي راپور',
        to: 'container-report',
        disable: false,
      },
    ],
  },
  {
    title: 'تنظیمات',
    icon: { icon: 'tabler-settings-filled' },
    to: { name: 'settings' },
    disable: false,
  },
],
)

const UserForm = reactive({
  name: null,
  email: null,
  password: null,
  role: 'admin',
  StoreLoading: false,
  id: null,
  is_update: false,
  image: null,
  ClearForm: function(){
    this.name = null
    this.image = null
    this.email = null
    this.password = null
    this.role = 'admin'
    this.StoreLoading = false
    this.id = null
    this.is_update = false
  },
})

// Headers
const headers = [
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: '',
    key: 'image',
  },
  {
    title: 'نوم',
    key: 'name',
  },
  {
    title: 'ایمیل',
    key: 'email',
  },
  {
    title: 'ډول',
    key: 'role',
  },
  {
    title: 'حالت',
    key: 'status',
  },
  {
    title: 'Actions',
    key: 'actions',
    sortable: false,
  },
]

// 👉 Fetching users
const fetchModelData = route => {
  
  axios.get(route)
    .then(response =>{
      users.value = response.data.data
      totalPage.value = Math.ceil(response.data.total / response.data.per_page)
      totalRows.value = response.data.total
      options.value.page = response.data.current_page
      PageLink = response.data.links
    })
}

watchEffect(fetchModelData(`/general/resources/${
  btoa(encodeURIComponent(JSON.stringify({
    query_search: searchQuery.value,
    options: options.value,
    _class: 'SettingReport',
    _method_name: 'get_user_resource',
  })))
}`))

const resolveUserStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const addNewUser = () => {
  refForm.value?.validate().then(({ valid }) => {
    if (valid) {
      UserForm.StoreLoading = true
      
      axios.postForm('/general/actions', Object.assign({}, {
        _class: 'SettingActions',
        _method_name: 'store_user',
        _validation_class: 'CreateUserRequest',
      }, UserForm))
        .then(response=>{
          errorShow.value = false
          isDialogVisible.value = false
          UserForm.StoreLoading= false

          UserForm.ClearForm()
          fetchModelData(
            PageLink[options.value.page].url,
          )
        })

        .catch(error=>{
          errorShow.value = true
          UserForm.StoreLoading = false
        })

    }
  })
 
}


const deleteDataFn = id => {
  // refetch User
  axios.post('/general/actions', Object.assign({}, {
    _class: 'SettingActions',
    _method_name: 'delete_user',
    id: id,
  }))
    .then(res=>{
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
}

const OnPaginateFn = val =>{
  fetchModelData(PageLink[val].url)
}

const ActivateModelFn = row => {
  axios.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: 'User',
    status: row.status,
  }))}`)
    .then(res=>{
      deleteDialog.value = false
      fetchModelData(
        PageLink[options.value.page].url,
      )
    })
    .catch(error=>{
      
    })
}

const UpdateUserFn = row =>{
  UserForm.is_update = true
  UserForm.id = row.id
  UserForm.name = row.name
  UserForm.email = row.email
  UserForm.role = row.role
  isDialogVisible.value = true
}

const StorePrivilegesFn = ()=>{

  let privileges = []
  let Routes = []
  Privileges.value.forEach(i=>{
    let d  = i
    d.disable = d.disable?false: true
    privileges[privileges.length] = d
    if(!i.disable)
    {
      if(Object.hasOwnProperty.call(i, 'children'))
      {
        i.children.forEach(i1=>{
          if(Object.hasOwnProperty.call(i1, 'children'))
          {
            i1.children.forEach(i2=>{
              Routes[Routes.length] = i2.to
            })
          }
          else{
            Routes[Routes.length] = i1.to
          }
        })
      }
      else{
        Routes[Routes.length] = i.to?.name
      }
    }
  })
  
  UserForm.StoreLoading = true

  axiosIns.post('/general/actions', Object.assign({}, {
    _class: 'SettingActions',
    _method_name: 'store_user_privileges',
    user_id: options.value.user_id,
    privileges: privileges,
    routes: Routes,
  }))
    .then(res=>{
      fetchModelData(
        PageLink[options.value.page].url,
      )
      UserForm.ClearForm()
      isPrivilegesVisible.value = false
    })
}

const SetPrivilegsFn = row => {
  JSON.parse(row.privileges).forEach((i, e)=>{
    let d  = i
    d.disable = i.disable?false: true
    Privileges.value[e] = d
  })
  isPrivilegesVisible.value = true
  options.value.user_id = row.id
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
