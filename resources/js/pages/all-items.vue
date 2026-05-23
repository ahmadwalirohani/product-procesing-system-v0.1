<template>
  <div>
    <VCard class="pa-5">
      <VSnackbar
        v-model="ItemFormModel.ShowSuccessMsg"
        :timeout="2000"
        location="top"
        color="success"
      >
        عملیه په بریا سره اجرا سول
      </VSnackbar>
      <VSnackbar
        v-model="ItemFormModel.ShowErrorMsg"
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
                نوی جنس
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </template>

            <!-- Dialog close btn -->
            <DialogCloseBtn @click="isDialogVisible = !isDialogVisible" />

            <!-- Dialog Content -->
            <VCard title="نوي جنس زیاتول">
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
                      md="6"
                    >
                      <AppTextField
                        v-model="ItemFormModel.name"
                        label="نوم"
                        class="ps-font"
                        :rules="[requiredValidator]"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="6"
                    >
                      <VAutocomplete
                        v-model="ItemFormModel.type"
                        class="ps-font mt-6"
                        label="ډول"
                        :items="ItemCategories?.filter(c => c.status)"
                        item-value="id"
                        item-title="name"
                        :rules="[requiredValidator]"

                        persistent-hint
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="6"
                    >
                      <VTextField
                        v-model="ItemFormModel.code"
                        label="کو‌ډ"
                        :rules="[requiredValidator]"
                        class="ps-font"
                      />
                    </VCol>
                   
                  
                    <VCol cols="6">
                      <VAutocomplete
                        v-model="ItemFormModel.unit"
                        :rules="[requiredValidator]"
                        :items="Units"
                        item-value="id"
                        item-title="name"
                        label="واحد"
                      />
                    </VCol>
                    
                    <VCol
                      cols="12"
                      sm="4"
                      md="4"
                    >
                      <AppTextField
                        v-model="ItemFormModel.quantity"
                        label="زړه موجودي"
                        class="ps-font"
                        type="number"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="3"
                      md="3"
                    >
                      <AppTextField
                        v-model="ItemFormModel.price"
                        label="اوسط نرخ"
                        class="ps-font"
                        type="number"
                      />
                    </VCol>
                    <VCol cols="5">
                      <AppSelect
                        v-model="ItemFormModel.stock"
                        :rules="[requiredValidator]"
                        :items="Stocks"
                        item-value="id"
                        item-title="name"
                        label="ګدام"
                      />
                    </VCol>
                    <VCol cols="4">
                      <VCheckbox
                        v-model="ItemFormModel.is_on_batch_no"
                        class="mt-5"
                        label="آیا Batch No لري"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="6"
                    >
                      <AppTextField
                        v-model="ItemFormModel.batch_no"
                        label="‌Batch No"
                        class="ps-font"
                        type="number"
                      />
                    </VCol>
                    <VCol cols="12">
                      <VRadioGroup
                        v-model="ItemFormModel.category"
                        
                        class="mt-6"
                      >
                        <VRadio
                          label="خام جنس"
                          value="raw"
                        />
                        <VRadio
                          label="نیمه خام جنس"
                          value="semi_raw"
                        />
                        <VRadio
                          label="فکیجینګ جنس"
                          value="packaging"
                        />
                        <VRadio
                          label="تولیدي جنس"
                          value="product"
                        />
                      </VRadioGroup>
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
                    v-if="ItemFormModel.is_update"
                    type="submit"
                    color="secondary"
                    :loading="ItemFormModel.StoreLoading"
                  >
                    تغیر
                  </VBtn>
                  <VBtn
                    v-else
                    type="submit"
                    :loading="ItemFormModel.StoreLoading"
                  >
                    ثبت
                  </VBtn>
                </VCardText>
              </VForm>
            </VCard>
          </VDialog>
          <VDialog
            v-model="isCategoryDialogVisible"
            max-width="600"
            max-height="500"
            height="500"
          >
            <!-- Dialog Activator -->
            <template #activator="{ props }">
              <VBtn v-bind="props">
                نوی   جنس ډول  
                <VIcon icon="tabler-circle-plus" />
              </VBtn>
            </template>

            <!-- Dialog close btn -->
            <DialogCloseBtn @click="isCategoryDialogVisible = !isCategoryDialogVisible" />

            <!-- Dialog Content -->
            <VCard
              title="نوي  جنس  ډول زیاتول"
              height="500"
            >
              <VForm
                ref="refForm"
                v-model="isFormValid"
                @submit.prevent="onCategorySubmit"
              >
                <VCardText>
                  <VRow>
                    <VCol
                      cols="12"
                      sm="6"
                      md="8"
                    >
                      <AppTextField
                        v-model="ReportModel.name"
                        label="نوم"
                        class="ps-font"
                        :rules="[requiredValidator]"
                      />
                    </VCol>
                    <VCol
                      cols="12"
                      sm="6"
                      md="4"
                      class="mt-6"
                    >
                      <VBtn
                        v-if="ReportModel.is_update"
                        type="submit"
                        style="width: 100%;"
                        color="
                        secondary"
                        :loading="ReportModel.StoreLoading"
                      >
                        تغیر
                      </VBtn>
                      <VBtn
                        v-else
                        style="width: 100%;"
                        type="submit"
                        :loading="ReportModel.StoreLoading"
                      >
                        ثبت
                      </VBtn>
                    </VCol>
                    <VCol cols="12">
                      <VTable
                        height="300"
                        fixed-header
                      >
                        <thead>
                          <tr>
                            <th>No.</th>
                            <th>نوم</th>
                            <th>حالت</th>
                            <th>#</th>
                          </tr>
                        </thead>
                        <tbody>
                          <tr
                            v-for="(category,index) in ItemCategories"
                            :key="index"
                          >
                            <td>{{ index+1 }}</td>
                            <td>{{ category.name }}</td>
                            <td>
                              <VChip
                                :color="resolveUserStatusVariant(category.status).color"
                                size="small"
                                label
                                class="text-capitalize"
                              >
                                {{ resolveUserStatusVariant(category.status).value }}
                              </VChip>
                            </td>
                            <td>
                              <IconBtn @click="ActivateModelFn(category,'ItemCategory')">
                                <VIcon :icon="resolveUserStatusVariant(category.status).icon" />
                              </IconBtn>
                            </td>
                          </tr>
                        </tbody>
                      </VTable>
                    </VCol>
                  </VRow>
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

          <VBtnToggle
            v-model="ItemTypeToggle"
            divided
            color="primary"
            variant="outlined"
          >
            <VBtn>خام اجناس </VBtn>
            <VBtn>نیمه خام اجناس </VBtn>
            <VBtn>فکیجینګ اجناس </VBtn>
            <VBtn>تولیدي اجناس </VBtn>
          </VBtnToggle>
        </div>
      </VCardTitle>
      <VDataTable
        :headers="headers"
        :items="ItemRows.filter(item => ItemTypeToggle != undefined? item[ItemTypes[ItemTypeToggle]] == 1 : false)"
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

        <!-- Status  -->
        <template #item.category="{ item }">
          {{ item.raw.category.name }}
        </template> 
        <template #item.unit="{ item }">
          {{ item.raw.unit.name }}
        </template> 

        <!-- Actions  -->
        <template #item.actions="{ item }">
          <VBadge
            v-if="item.raw.is_on_batch_no"
            icon="tabler-check"
            class="ml-10"
            title="Item is based on Batch No"
          />
          <IconBtn
            v-show="false"
            @click="deleteDialog = true, UserForm.id = item.raw.id"
          >
            <VIcon icon="tabler-trash" />
          </IconBtn>
          <IconBtn title="Item Edition">
            <VIcon
              icon="tabler-edit"
              @click="UpdateItemFn(item.raw)"
            />
          </IconBtn>
          <IconBtn
            title="Item Enable and Disable for future Use"
            @click="ActivateModelFn(item.raw,'Item')"
          >
            <VIcon :icon="resolveUserStatusVariant(item.raw.status).icon" />
          </IconBtn>
          <IconBtn
            title="Item Appropriate Units "
            @click="
              (ItemUnitModel.item = item.raw),
              (isUnitDialogVisible = true),
              (ItemUnits = item.raw.units)"
          >
            <VIcon icon="tabler-recycle" />
          </IconBtn>
          <IconBtn
            v-if="item.raw.is_product"
            title="Item Production Ingredients"
            @click="(isFormolaDialogVisible = true), (ItemIngredientModel.product_id = item.raw.id), (ItemIngredients = item.raw.ingredients)"
          >
            <VIcon icon="tabler-clipboard-list" />
          </IconBtn>
          <IconBtn
            v-if="item.raw.is_product"
            title="Item Fixed Cost Expenses"
            @click="(isExpenseDialogVisible = true, ItemExpenseModel.product_id = item.raw.id, ItemExpenses = item.raw.expenses)"
          >
            <VIcon icon="tabler-list-numbers" />
          </IconBtn>
        </template>
      </VDataTable>
    </VCard>
    <VDialog
      v-model="isUnitDialogVisible"
      max-width="700"
      max-height="500"
      height="500"
    >
      <!-- Dialog Activator -->
            

      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isUnitDialogVisible = !isUnitDialogVisible" />

      <!-- Dialog Content -->
      <VCard
        title="د جنس واحدات"
        height="500"
      >
        <VForm
          ref="refForm"
          v-model="isFormValid"
          @submit.prevent="onItemUnitSubmit"
        >
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <AppSelect
                  v-model="ItemUnitModel.unit"
                  label="واحد"
                  :items="Units?.filter(u => u.id != ItemUnitModel.item?.unit_id)"
                  class="ps-font"
                  item-value="id"
                  return-object
                  item-title="name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <AppTextField
                  v-model="ItemUnitModel.quantity"
                  label="تعداد / مقدار"
                  class="ps-font"
                  type="number"
                  :prefix="ItemUnitModel.unit?.name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <AppTextField
                  v-model="ItemUnitModel.equivalent"
                  label="معادل په"
                  type="number"
                  class="ps-font"
                  :prefix="ItemUnitModel.item?.unit.name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="1"
                class="mt-6"
              >
                <VBtn
                  v-if="ItemUnitModel.is_update"
                  type="submit"
                  style="width: 100%;"
                  color="
                        secondary"
                  :loading="ItemUnitModel.StoreLoading"
                >
                  تغیر
                </VBtn>
                <VBtn
                  v-else
                  style="width: 100%;"
                  type="submit"
                  :loading="ItemUnitModel.StoreLoading"
                >
                  ثبت
                </VBtn>
              </VCol>
              <VCol cols="12">
                <VTable
                  height="300"
                  fixed-header
                >
                  <thead>
                    <tr>
                      <th>No.</th>
                      <th>واحد</th>
                      <th>تعداد / مقدار</th>
                      <th>معادل په</th>
                      <th>حالت</th>
                      <th>#</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(unit,index) in ItemUnits"
                      :key="index"
                    >
                      <td>{{ index+1 }}</td>
                      <td>{{ unit.unit.name }}</td>
                      <td>{{ unit.quantity }} {{ unit.unit.code }}</td>
                      <td>{{ unit.equivalent }} {{ ItemUnitModel.item.unit.code }}</td>
                      <td>
                        <VChip
                          :color="resolveUserStatusVariant(unit.status).color"
                          size="small"
                          label
                          class="text-capitalize"
                        >
                          {{ resolveUserStatusVariant(unit.status).value }}
                        </VChip>
                      </td>
                      <td>
                        <IconBtn @click="ActivateModelFn(unit,'ItemUnitMeasurement')">
                          <VIcon :icon="resolveUserStatusVariant(unit.status).icon" />
                        </IconBtn>
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCol>
            </VRow>
          </VCardText>
        </VForm>
      </VCard>
    </VDialog>
    <VDialog
      v-model="isFormolaDialogVisible"
      max-width="700"
      max-height="500"
      height="500"
    >
      <!-- Dialog Activator -->
            

      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isFormolaDialogVisible = !isFormolaDialogVisible" />

      <!-- Dialog Content -->
      <VCard
        title="د تولیدي جنس ترکیبات"
        height="500"
      >
        <VForm
          ref="refForm"
          v-model="isFormValid"
          @submit.prevent="onItemFormolaSubmit"
        >
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <AppSelect
                  v-model="ItemIngredientModel.item"
                  label="جنس"
                  :items="ItemRows?.filter(i => i.is_packaging)"
                  class="ps-font"
                  item-value="id"
                  return-object
                  item-title="name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <AppSelect
                  v-model="ItemIngredientModel.unit"
                  label="واحد"
                  :items="Units?.filter(u => (u.id == ItemIngredientModel.item?.unit_id) || (ItemIngredientModel.item?.units.some(e => e.unit_id == u.id)) )"
                  class="ps-font"
                  :disabled="!ItemIngredientModel.item"
                  item-value="id"
                  return-object
                  item-title="name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="6"
              >
                <AppTextField
                  v-model="ItemIngredientModel.quantity"
                  label="تعداد / مقدار"
                  class="ps-font"
                  type="number"
                  :prefix="ItemIngredientModel.unit?.name"
                  :rules="[requiredValidator]"
                />
              </VCol>
            
              <VCol
                cols="12"
                sm="6"
                md="1"
                class="mt-6"
              >
                <VBtn
                  v-if="ItemIngredientModel.is_update"
                  type="submit"
                  style="width: 100%;"
                  color="
                        secondary"
                  :loading="ItemIngredientModel.StoreLoading"
                >
                  تغیر
                </VBtn>
                <VBtn
                  v-else
                  style="width: 100%;"
                  type="submit"
                  :loading="ItemIngredientModel.StoreLoading"
                >
                  ثبت
                </VBtn>
              </VCol>
              <VCol cols="12">
                <VTable
                  height="300"
                  fixed-header
                >
                  <thead>
                    <tr>
                      <th>No.</th>
                      <th>جنس</th>
                      <th>تعداد / مقدار</th>
                      <th>حالت</th>
                      <th>#</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(item,index) in ItemIngredients"
                      :key="index"
                    >
                      <td>{{ index+1 }}</td>
                      <td>{{ item.item.name }}</td>
                      <td>{{ item.quantity }} {{ item.unit.code }}</td>
                      <td>
                        <VChip
                          :color="resolveUserStatusVariant(item.status).color"
                          size="small"
                          label
                          class="text-capitalize"
                        >
                          {{ resolveUserStatusVariant(item.status).value }}
                        </VChip>
                      </td>
                      <td>
                        <IconBtn @click="ActivateModelFn(item,'ItemIngredient')">
                          <VIcon :icon="resolveUserStatusVariant(item.status).icon" />
                        </IconBtn>
                        <IconBtn
                          @click="(
                            ItemIngredientModel.id = item.id,
                            ItemIngredientModel.item = ItemRows?.filter(i => i.id = item.item_id)[0],
                            ItemIngredientModel.unit = Units?.filter(u => u.id == item.unit_id)[0],
                            ItemIngredientModel.quantity = item.quantity,
                            ItemIngredientModel.is_update = true
                          )"
                        >
                          <VIcon icon="tabler-edit" />
                        </IconBtn>
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCol>
            </VRow>
          </VCardText>
        </VForm>
      </VCard>
    </VDialog>
    <VDialog
      v-model="isExpenseDialogVisible"
      max-width="700"
      max-height="500"
      height="500"
    >
      <!-- Dialog Activator -->
            

      <!-- Dialog close btn -->
      <DialogCloseBtn @click="isExpenseDialogVisible = !isExpenseDialogVisible" />

      <!-- Dialog Content -->
      <VCard
        title="د تولیدي جنس مصارفات"
        height="500"
      >
        <VForm
          ref="refForm"
          v-model="isFormValid"
          @submit.prevent="onItemExpenseSubmit"
        >
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <AppSelect
                  v-model="ItemExpenseModel.expense"
                  label="مصرف کود"
                  :items="Expenses"
                  class="ps-font"
                  item-value="id"
                  return-object
                  item-title="name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <AppSelect
                  v-model="ItemExpenseModel.currency"
                  label="اسعار"
                  :items="Currencies"
                  class="ps-font"
                  item-value="id"
                  return-object
                  item-title="name"
                  :rules="[requiredValidator]"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <AppTextField
                  v-model="ItemExpenseModel.amount"
                  label="مبلغ"
                  class="ps-font"
                  type="number"
                  :prefix="ItemExpenseModel.currency?.symbol"
                  :rules="[requiredValidator]"
                />
              </VCol>
            
              <VCol
                cols="12"
                sm="6"
                md="1"
                class="mt-6"
              >
                <VBtn
                  v-if="ItemExpenseModel.is_update"
                  type="submit"
                  style="width: 100%;"
                  color="
                        secondary"
                  :loading="ItemExpenseModel.StoreLoading"
                >
                  تغیر
                </VBtn>
                <VBtn
                  v-else
                  style="width: 100%;"
                  type="submit"
                  :loading="ItemExpenseModel.StoreLoading"
                >
                  ثبت
                </VBtn>
              </VCol>
              <VCol cols="12">
                <VTable
                  height="300"
                  fixed-header
                >
                  <thead>
                    <tr>
                      <th>No.</th>
                      <th>مصرف</th>
                      <th>مبلغ</th>
                      <th>حالت</th>
                      <th>#</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr
                      v-for="(expense,index) in ItemExpenses"
                      :key="index"
                    >
                      <td>{{ index+1 }}</td>
                      <td>{{ expense.expense.name }}</td>
                      <td>{{ expense.amount }} {{ expense.currency.symbol }}</td>
                      <td>
                        <VChip
                          :color="resolveUserStatusVariant(expense.status).color"
                          size="small"
                          label
                          class="text-capitalize"
                        >
                          {{ resolveUserStatusVariant(expense.status).value }}
                        </VChip>
                      </td>
                      <td>
                        <IconBtn @click="ActivateModelFn(expense,'ItemExpense')">
                          <VIcon :icon="resolveUserStatusVariant(expense.status).icon" />
                        </IconBtn>
                        <IconBtn
                          @click="(
                            ItemExpenseModel.id = expense.id,
                            ItemExpenseModel.expense = Expenses?.filter(i => i.id = expense.expense_id)[0],
                            ItemExpenseModel.currency = Currencies?.filter(u => u.id == expense.currency_id)[0],
                            ItemExpenseModel.amount = expense.amount,
                            ItemExpenseModel.is_update = true
                          )"
                        >
                          <VIcon icon="tabler-edit" />
                        </IconBtn>
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </VCol>
            </VRow>
          </VCardText>
        </VForm>
      </VCard>
    </VDialog>
  </div>
</template>

<script setup>
import { requiredValidator } from '@/@core/utils/validators'
import axiosIns from '@/plugins/axios'
import { VDataTable } from 'vuetify/labs/VDataTable'

const isDialogVisible = ref(false)
const refForm = ref()
const ItemRows = ref([])
const ItemCategories = ref(undefined)
const isFormValid = ref(false)
const isCategoryDialogVisible = ref(false)
const isUnitDialogVisible = ref(false)
const ItemUnits = ref([])
const ItemIngredients = ref([])
const ItemExpenses = ref([])
const Units = ref(undefined)
const Expenses = ref(undefined)
const Currencies = ref(undefined)
const isFormolaDialogVisible = ref(false)
const isExpenseDialogVisible = ref(false)
const ItemTypeToggle = ref(0)
const Stocks = ref([])

const ItemTypes = ['is_raw', 'is_semi_raw', 'is_packaging', 'is_product']


const resolveUserStatusVariant = stat => {
  if (stat === 1)
    return { value: 'فعاله', color: 'success', icon: 'tabler-eye-off' }

  return { value: 'غیري فعاله', color: 'danger', icon: 'tabler-eye' }
}

const ReportModel = reactive({
  filter: '',
  name: null,
  StoreLoading: false,
  is_update: false,
  id: null,
})

const ItemUnitModel = reactive({
  item: null,
  unit: null,
  quantity: null,
  equivalent: null,
  StoreLoading: false,
  ClearModel: function(){
    this.equivalent = null
    this.quantity = null
    this.unit = null
  },
})

const ItemIngredientModel = reactive({
  item: null,
  id: null,
  product_id: null,
  unit: null,
  quantity: null,
  is_update: false,
  StoreLoading: false,
  ClearModel: function(){
    this.item = null
    this.quantity = null
    this.unit = null
    this.id = null
    this.is_update = false
  },
})

const ItemExpenseModel = reactive({
  expense: null,
  id: null,
  product_id: null,
  currency: null,
  amount: null,
  is_update: false,
  StoreLoading: false,
  ClearModel: function(){
    this.expense = null
    this.amount = null
    this.currency = null
    this.id = null
    this.is_update = false
  },
})

const ItemFormModel = reactive({
  name: null,
  type: null,
  code: null,
  quantity: null,
  price: null,
  category: 'raw-item',
  unit: null,
  StoreLoading: false,
  is_update: false,
  id: null,
  stock: null,
  is_on_batch_no: false,
  batch_no: null,
  ShowSuccessMsg: false,
  ShowErrorMsg: false,
  ClearForm: function(){
    this.name = null
    this.type = null
    this.code = null
    this.stock = null
    this.category = 'raw-item'
    this.unit = null
    this.batch_no = null
    this.StoreLoading = false
    this.is_update = false
    this.id = null
    this.quantity = null
    this.price = null
    this.is_on_batch_no = false
  },
})

const UpdateItemFn = row => {
  ItemFormModel.name = row.name
  ItemFormModel.code = row.code
  ItemFormModel.type = row.category.id
  ItemFormModel.unit = row.unit
  if(row.is_raw) ItemFormModel.category = 'raw'
  else if(row.is_product) ItemFormModel.category = 'product'
  else if(row.is_packaging) ItemFormModel.category = 'packaging'
  else if(row.is_semi_raw) ItemFormModel.category  = 'semi_raw'
  
  ItemFormModel.is_update = true
  ItemFormModel.is_on_batch_no = row.is_on_batch_no
  ItemFormModel.id = row.id
  isDialogVisible.value = true
}

const ActivateModelFn = (row, model) => {
  axiosIns.get(`/resource_activission/${btoa(JSON.stringify({
    id: row.id,
    model: model,
    status: row.status,
  }))}`)
    .then(res=>{
      FetchItemCategories()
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
    key: 'category',
    sortable: true,
    title: 'ډول',
  },
  {
    align: 'start',
    key: 'unit',
    sortable: true,
    title: 'واحد',
  },
  {
    align: 'start',
    key: 'code',
    sortable: true,
    title: 'کوډ',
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
      ItemFormModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'store_item',
        _validation_class: 'CreateItemRequest',
      }, ItemFormModel))
        .then(Response=>{
          ItemFormModel.StoreLoading = false
          ItemFormModel.ShowSuccessMsg = true
          isDialogVisible.value = false
          ItemFormModel.ClearForm()
          ItemRows.value = Response.data.data
        })
        .catch(Error=>{
          ItemFormModel.StoreLoading = false
          ItemFormModel.ShowErrorMsg = true
        })
    }
  })
}

const onItemUnitSubmit = () => {
  refForm.value?.validate().then(({ valid })=>{
    if(valid)
    {
      ItemUnitModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'store_item_units',
      }, ItemUnitModel, 
      {
        unit: ItemUnitModel.unit.id,
      },
      ))
        .then(Response=>{
          ItemUnitModel.StoreLoading = false
          ItemFormModel.ShowSuccessMsg = true
          isCategoryDialogVisible.value = false
          ItemUnits.value = Response.data.filter(unit => unit.item_id == ItemUnitModel.item.id)
          FetchData()
          ItemUnitModel.ClearModel()
        })
        .catch(Error=>{
          ItemUnitModel.StoreLoading = false
          ItemFormModel.ShowErrorMsg = true
        })
    }
  })
}

const onItemFormolaSubmit = () => {
  refForm.value?.validate().then(({ valid })=>{
    if(valid)
    {
      ItemIngredientModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'store_item_pruduction_formola',
      }, ItemIngredientModel, 
      {
        item: ItemIngredientModel.item.id,
      },
      ))
        .then(Response=>{
          ItemIngredientModel.StoreLoading = false
          ItemFormModel.ShowSuccessMsg = true
          isCategoryDialogVisible.value = false
          ItemIngredients.value = Response.data.filter(item => item.product_id == ItemIngredientModel.product_id)
          FetchData()
          ItemIngredientModel.ClearModel()
        })
        .catch(Error=>{
          ItemIngredientModel.StoreLoading = false
          ItemFormModel.ShowErrorMsg = true
        })
    }
  })
}

const onCategorySubmit = () => {
  refForm.value?.validate().then(({ valid })=>{
    if(valid)
    {
      ReportModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'store_item_category',
        id: ReportModel.id,
        name: ReportModel.name,
        is_update: ReportModel.is_update,
      }, 
      ))
        .then(Response=>{
          ReportModel.StoreLoading = false
          ItemFormModel.ShowSuccessMsg = true
          isCategoryDialogVisible.value = false
          ItemCategories.value = Response.data.data
        })
        .catch(Error=>{
          ReportModel.StoreLoading = false
          ItemFormModel.ShowErrorMsg = true
        })
    }
  })
}

const onItemExpenseSubmit = () => {
  refForm.value?.validate().then(({ valid })=>{
    if(valid)
    {
      ItemExpenseModel.StoreLoading = true
      axiosIns.post('/general/actions', Object.assign({}, {
        _class: 'StockActions',
        _method_name: 'store_item_pruduction_expense',
      }, ItemExpenseModel,
      ))
        .then(Response=>{
          ItemExpenseModel.StoreLoading = false
          ItemFormModel.ShowSuccessMsg = true
          isCategoryDialogVisible.value = false
          ItemExpenses.value = Response.data.filter(item => item.product_id == ItemExpenseModel.product_id)
          FetchData()
          ItemExpenseModel.ClearModel()
        })
        .catch(Error=>{
          ItemExpenseModel.StoreLoading = false
          ItemFormModel.ShowErrorMsg = true
        })
    }
  })
}

onBeforeMount(async () => {
  if(!ItemRows.value.length)
  {
    FetchData()
  }
  if(!ItemCategories.value) FetchItemCategories()
  if(!Units.value){
    axiosIns.get(`/general/resources/${
      btoa(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_unit_resource',
      }))
    }`)
      .then(res=>{
        Units.value = res.data.data.filter(unit =>  unit.status == 1)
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

  if(!Currencies.value)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'SettingReport',
        _method_name: 'get_currencies_as_items',
      })))
    }`)
      .then(Response=>{
        Currencies.value = Response.data.data
      })
  }
  if(!Stocks.value.length)
  {
    axiosIns.get(`/general/resources/${
      btoa(encodeURIComponent(JSON.stringify({
        _class: 'StockReports',
        _method_name: 'get_stocks_as_items',
      })))
    }`)
      .then(Response=>{
        Stocks.value = Response.data.data
      })
  }
})
function FetchData()
{
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_item_resource',
    }))
  }`)
    .then(res=>{
      ItemRows.value = res.data.data
    })
}
function FetchItemCategories()
{
  axiosIns.get(`/general/resources/${
    btoa(JSON.stringify({
      _class: 'StockReports',
      _method_name: 'get_item_category_resource',
    }))
  }`)
    .then(res=>{
      ItemCategories.value = res.data.data
    })
}
</script>

<style lang="sass">
.v-label
 font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji" !important
</style>
