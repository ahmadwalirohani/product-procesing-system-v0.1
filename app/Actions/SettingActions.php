<?php
namespace App\Actions;

use App\Events\OnUserAction;
use App\Http\Requests\CreateCurrencyRequest;
use App\Http\Requests\CreateEICodeRequest;
use App\Http\Requests\CreateUserRequest;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\ExpenseIncomeCode;
use App\Models\SystemInfo;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingActions
{
    public static function store_user(CreateUserRequest $request)
    {

        $user = $request->is_update == 'true' ? User::find($request->id) : new User();
        $imageNameToStore = '';
        if ($request->hasFile('image')) {
            $extension = $request->file('image')[0]->getClientOriginalExtension();
            $imageName = 'image' . time() . '.' . $extension;
            $imageNameToStore = '/storage/images/' . $imageName;
            $request->file("image")[0]->move("storage/images", $imageName);
            $user->image = $imageNameToStore;
        }
        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = bcrypt($request->password);
        $user->role = $request->role;
        if (false)
            $user->privileges = '[
            {
                "title": "عمومي صفحه",
                "to": {
                    "name": "index"
                },
                "icon": {
                    "icon": "tabler-smart-home"
                },
                "disable": false
            },
            {
                "disable": false,
                "title": "ګدام داري",
                "icon": {
                    "icon": "tabler-smart-home"
                },
                "children": [
                    {
                        "title": "اجناس",
                        "to": "all-items",
                        "icon": {
                            "icon": "tabler-chart-pie-2"
                        },
                        "disable": false
                    },
                    {
                        "title": "ګدامونه",
                        "to": "all-stocks",
                        "icon": {
                            "icon": "tabler-atom-2"
                        },
                        "disable": false
                    },
                    {
                        "title": "ضایعات",
                        "to": "item-wastages",
                        "icon": {
                            "icon": "tabler-3d-cube-sphere"
                        },
                        "disable": false
                    },
                    {
                        "title": "داخلي فروش",
                        "to": "item-internal-sale",
                        "icon": {
                            "icon": "tabler-3d-cube-sphere"
                        },
                        "disable": false
                    }
                ]
            },
            {
                "disable": false,
                "title": "جنس پروسس",
                "icon": {
                    "icon": "tabler-smart-home"
                },
                "children": [
                    {
                        "title": "خریداري",
                        "to": "item-purchase",
                        "disable": false,
                        "icon": {
                            "icon": "tabler-chart-pie-2"
                        }
                    },
                    {
                        "title": "ویش/ بسته بندي",
                        "disable": false,
                        "to": "item-process",
                        "icon": {
                            "icon": "tabler-atom-2"
                        }
                    },
                    {
                        "title": "خریداري تمام شد",
                        "to": "purchase-finalization",
                        "disable": false,
                        "icon": {
                            "icon": "tabler-chart-pie-2"
                        }
                    },
                    {
                        "title": "اجناس پکیجینګ",
                        "to": "item-packaging",
                        "disable": false,
                        "icon": {
                            "icon": "tabler-3d-cube-sphere"
                        }
                    },
                    {
                        "title": "اجناس صادرول",
                        "to": "item-shipping",
                        "disable": false,
                        "icon": {
                            "icon": "tabler-3d-cube-sphere"
                        }
                    },
                    {
                        "title": "اجناس خارجي فروش",
                        "to": "item-external-sale",
                        "disable": false,
                        "icon": {
                            "icon": "tabler-3d-cube-sphere"
                        }
                    }
                ]
            },
            {
                "title": "اشخاص",
                "disable": false,
                "icon": {
                    "icon": "tabler-users-group"
                },
                "children": [
                    {
                        "title": "نوی شخص",
                        "to": "accounts-addition",
                        "icon": {
                            "icon": "tabler-user-plus"
                        },
                        "disable": false
                    },
                    {
                        "title": "اشخاصو لیست",
                        "to": "accounts-list",
                        "icon": {
                            "icon": "tabler-users-group"
                        },
                        "disable": false
                    },
                    {
                        "title": "اشخاصو کهاته",
                        "icon": {
                            "icon": "tabler-user-search"
                        },
                        "disable": false,
                        "children": [
                            {
                                "title": "مشتري کهاته",
                                "icon": {
                                    "icon": "tabler-user"
                                },
                                "disable": false,
                                "to": "customer-ledger"
                            },
                            {
                                "title": "خریدار کهاته",
                                "icon": {
                                    "icon": "tabler-user"
                                },
                                "disable": false,
                                "to": "supplier-ledger"
                            },
                            {
                                "title": "کمیشنکار کهاته",
                                "icon": {
                                    "icon": "tabler-user"
                                },
                                "disable": false,
                                "to": "commissioner-ledger"
                            },
                            {
                                "title": "شریک کهاته",
                                "icon": {
                                    "icon": "tabler-user"
                                },
                                "disable": false,
                                "to": "share-holder-ledger"
                            },
                            {
                                "title": "پارټي / کونسایني کهاته",
                                "icon": {
                                    "icon": "tabler-user"
                                },
                                "disable": false,
                                "to": "consignee-ledger"
                            },
                            {
                                "title": "کارمند کهاته",
                                "icon": {
                                    "icon": "tabler-user"
                                },
                                "to": "employee-ledger",
                                "disable": false
                            }
                        ]
                    }
                ]
            },
            {
                "title": "مالي چاري",
                "icon": {
                    "icon": "tabler-users-group"
                },
                "disable": false,
                "children": [
                    {
                        "title": "بانک / صرافي",
                        "to": "bank-list",
                        "icon": {
                            "icon": "tabler-user-plus"
                        },
                        "disable": false
                    },
                    {
                        "title": "دخل / تجري",
                        "to": "till-list",
                        "icon": {
                            "icon": "tabler-users-group"
                        },
                        "disable": false
                    },
                    {
                        "title": "روزنامچه رسول",
                        "to": "journal-entry",
                        "icon": {
                            "icon": "tabler-user-search"
                        },
                        "disable": false
                    }
                ]
            },
            {
                "title": "راپورونه",
                "icon": {
                    "icon": "tabler-report-search"
                },
                "disable": false,
                "children": [
                    {
                        "title": "د حسابونو ویش ",
                        "to": "balance-partition",
                        "disable": false
                    },
                    {
                        "title": "دخل /  صرافي کهاته",
                        "to": "till-ledger",
                        "disable": false
                    },
                    {
                        "title": "د خریداري راپور",
                        "to": "purchase-report",
                        "disable": false
                    },
                    {
                        "title": "داخلي فروش راپور",
                        "to": "internal-sale-report",
                        "disable": false
                    },
                    {
                        "title": "خارجي فروش راپور",
                        "to": "external-sale-report",
                        "disable": false
                    },
                    {
                        "title": "پورونه",
                        "to": "loan-report",
                        "disable": false
                    },
                    {
                        "title": "عوایدو او مصارفو راپور",
                        "to": "expense-income-report",
                        "disable": false
                    },
                    {
                        "title": "کانتینر تفصیلي راپور",
                        "to": "container-report",
                        "disable": false
                    }
                ]
            },
            {
                "title": "تنظیمات",
                "icon": {
                    "icon": "tabler-settings-filled"
                },
                "to": {
                    "name": "settings"
                },
                "disable": false
            }
        ]';
        $user->save();
        OnUserAction::dispatch(
            auth()->id(),
            'USER-CREATED-' . ($request->is_update ? 'UPDATED' : 'CREATED'),
            $request->email
        );
        return 'success';
    }

    public static function store_user_privileges(Request $request)
    {
        $user = User::find($request->user_id);
        $user->privileges = $request->privileges;
        $user->routes = $request->routes;
        $user->save();

        return 'success';
    }

    public static function delete_user(Request $request)
    {
        OnUserAction::dispatch(
            auth()->id(),
            'USER-DELETED',
            (User::find($request->id))->email
        );
        User::destroy($request->id);
        return response()->json('success', 200);
    }

    public static function store_currency(CreateCurrencyRequest $createCurrencyRequest)
    {
        $currency = new Currency();
        $currency->name = $createCurrencyRequest->name;
        $currency->symbol = $createCurrencyRequest->symbol;
        $currency->created_user_id = auth()->id();
        $currency->save();
        OnUserAction::dispatch(
            auth()->id(),
            'CURRENCY-CREATED',
            $createCurrencyRequest->name
        );
        return response()->json('success', 200);
    }

    public static function set_default_currency(Request $request)
    {
        $request->validate([
            'id' => 'required|numeric|gt:0'
        ]);

        DB::update('UPDATE currencies SET is_default = 0 WHERE is_default = 1 ');
        $currency = Currency::find($request->id);
        $currency->is_default = 1;
        $currency->save();
        OnUserAction::dispatch(
            auth()->id(),
            'CURRENCY-SETED-TO-DEFAULT',
            $currency->name
        );
        return response()->json('succes', 200);
    }

    public static function update_system_info(Request $request)
    {

        $system = SystemInfo::find(1);

        if ($request->hasFile('logo')) {
            $filenameWithExt = $request->file('logo')->getClientOriginalName();
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension = $request->file('logo')->getClientOriginalExtension();
            $logoName = 'logo' . time() . '.' . $extension;
            $logoNameToStore = '/storage/logos/' . $logoName;
            $request->file("logo")->move("storage/logos", $logoName);
            $system->company_logo = $logoNameToStore;
        }
        $system->company_name = $request->name;
        $system->company_phone = $request->phone;
        $system->company_email = $request->email;
        $system->company_address = $request->address;
        $system->payment_no = $request->payment_no;
        $system->sale_no = $request->sale_no;
        $system->purchase_no = $request->purchase_no;
        $system->save();
        OnUserAction::dispatch(
            auth()->id(),
            'SYSTEM-INFO-UPDATED',
            ''
        );
        return response()->json('success', 200);

    }

    public static function store_currency_exchange_rates(Request $request)
    {
        $currencies = Currency::all();
        $count = 0;
        foreach ($currencies as $currency) {
            $excur = new ExchangeRate();
            $excur->default_currency_id = Currency::where('is_default', 1)->first()->id;
            if ($currency->id != Currency::where('is_default', 1)->first()->id) {
                $excur->amount = floatval($request->amounts[$count]);
                $excur->rate = floatval($request->rates[$count]);
            } else {
                $excur->amount = 1;
                $excur->rate = 1;
            }
            $excur->currency_id = $currency->id;
            $excur->created_user_id = auth()->user()->id;
            $excur->save();
            ++$count;
        }
        OnUserAction::dispatch(
            auth()->id(),
            'CURRENCY-EXCHANGE-RATE-UPDATED',
            ''
        );
        return response()->json('success', 200);
    }

    public static function store_ex_in_code(CreateEICodeRequest $createEICodeRequest)
    {
        $code = $createEICodeRequest->is_update ? ExpenseIncomeCode::find($createEICodeRequest->id) : new ExpenseIncomeCode();
        $code->name = $createEICodeRequest->name;
        $code->code = $createEICodeRequest->code;
        $code->type = $createEICodeRequest->type;
        $code->created_user_id = auth()->user()->id;
        $code->save();
        OnUserAction::dispatch(
            auth()->id(),
            $createEICodeRequest->type . '-CODE-' . ($createEICodeRequest->is_update ? 'UPDATED' : 'CREATED'),
            $createEICodeRequest->name
        );
        return response()->json('success', 200);
    }

    public static function store_unit(Request $request)
    {
        $code = $request->is_update ? Unit::find($request->id) : new Unit();
        $code->name = $request->name;
        $code->code = $request->code;
        $code->save();

        return response()->json('success', 200);
    }
}
