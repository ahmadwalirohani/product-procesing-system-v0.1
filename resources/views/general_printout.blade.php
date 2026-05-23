<!DOCTYPE html>
<html lang="en" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balance Sheet</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@300;400&display=swap');

        body {

            font-family: 'Calibri', sans-serif;
            margin: 0;
            box-sizing: border-box;
            /* background: linear-gradient(120deg, #12c2e9, #c471ed, #f64f59); */
            color: black;
        }

        header,
        footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1em;
        }

        section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1em;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
        }

        table,
        th,
        td {
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        th,
        td {
            padding-top: 5px;
            padding-bottom: 5px;
            padding-right: 3px;
            text-align: right;
        }

        tr td {
            font-family: 'Calibri', sans-serif !important;
            border-bottom: 1px solid #333;
        }

        .totals {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        img.logo {
            height: 50px;
        }

        header,
        footer {
            padding: 1em;
            border-radius: 5px;
        }

        th {
            background: rgba(0, 0, 0, 0.3);
        }

        h2 {
            width: 100%;
            text-align: right;
            border-bottom: 2px solid rgba(255, 255, 255, 0.3);
            margin-bottom: 0.5em;
            padding-bottom: 0.3em;
        }

        .nazanin-bold {
            font-family: 'Calibri', sans-serif;
            font-weight: bolder;
        }

        .nazanin-regular {
            font-family: 'Calibri', sans-serif;
            font-weight: normal;
        }
    </style>
</head>

<body>
    <header>
        <div id="info">

            <li>
                <strong class="nazanin-bold">شروع تاریخ</strong> :- &nbsp;&nbsp;&nbsp;
                <span id="start_date">{{ now() }}</span>
            </li>
            <li>
                <strong class="nazanin-bold">ختم تاریخ</strong> :- &nbsp;&nbsp;&nbsp;
                <span id="end_date">{{ now() }}</span>
            </li>
            <li>
                <strong class="nazanin-bold">چاپ تاریخ</strong> :- &nbsp;&nbsp;&nbsp;
                <span>{{ now() }}</span>
            </li>
            {{-- <li>
                <strong class="nazanin-bold">چاپ کوونکي</strong> :- &nbsp;&nbsp;&nbsp;
                <span id="created_by">{{ Auth::user()->name }}</span>
            </li> --}}
        </div>
        <div>
            <h2 id="title" class="title nazanin-bold">بیلانس شیټ</h2>
        </div>
        <img src="{{ asset($system_info->company_logo) }}" style="width: 100px;height: 100px" alt="Logo"
            class="logo">
    </header>
    <section id="section2">
        <table class="products" style="margin-right: 5px">
            <thead>
                <tr>
                    <th colspan="5" style="text-align: center" class="nazanin-bold">مصارفات</th>
                </tr>
                <tr>
                    <th>#</th>
                    <th>ډول</th>
                    <th>جمله مبلغ</th>
                    <th>جمله واپسي</th>
                    <th>جمله مصارف</th>
                </tr>
            </thead>
            <tbody id="ExpenseBody">
                <tr>
                    <td>30.00$</td>
                    <td>5</td>
                    <td>منتج 3</td>
                </tr>
            </tbody>
            <tfoot id="ExpenseFooter">

            </tfoot>
        </table>


        <table class="products" style="margin-right: 5px">
            <thead>
                <tr>
                    <th colspan="7" style="text-align: center" class="nazanin-bold">عایدات</th>
                </tr>
                <tr>
                    <th>#</th>
                    <th>ډول</th>
                    <th>جمله مبلغ</th>
                    <th>جمله واپسي</th>
                    <th>جمله تخفیف</th>
                    <th>جمله ګټه</th>
                    <th>جمله مصارف</th>
                </tr>
            </thead>
            <tbody id="IncomeBody">
                <tr>
                    <td>30.00$</td>
                    <td>5</td>
                    <td>منتج 3</td>
                    <td>003</td>
                </tr>
                <tr>
                    <td>45.00$</td>
                    <td>3</td>
                    <td>منتج 4</td>
                    <td>004</td>
                </tr>
            </tbody>
            <tfoot id="IncomeFooter">
                <tr>
                    <th colspan="2" class="nazanin-bold">جمله پیکونه</th>
                    <td id="total_picks">123</td>
                </tr>
                <tr>
                    <th colspan="2" class="nazanin-bold">جمله کیلو</th>
                    <td id="total_kelo">21313.13 KG</td>
                </tr>
            </tfoot>
        </table>


    </section>

    <div style="display: flex">
        <section id="section3" style="width: 30% !important">
            <table>
                <thead>
                    <tr>
                        <th colspan="3" style="text-align: center">پورونه</th>
                    </tr>
                    <tr>
                        <th>ډول</th>
                        <th>پر نورو</th>
                        <th>پر موږ</th>
                    </tr>
                </thead>
                <tbody id="LoansBody"></tbody>
            </table>
        </section>
        <section id="section1" style="width: 68% !important">
            <table class="purchases">
                <thead id="header">
                    <tr>
                        <th colspan="8" style="text-align: center" class="nazanin-bold">دخل نغدي موجودي</th>
                    </tr>
                    {{-- <tr id="CashHeader">
                        <th class="nazanin-bold">#</th>
                        <th class="nazanin-bold">خریدار</th>
                        <th class="nazanin-bold">بیل نمبر</th>
                        <th class="nazanin-bold">تاریخ</th>
                        <th class="nazanin-bold">جنس</th>
                        <th class="nazanin-bold">مقدار</th>
                        <th class="nazanin-bold">قیمت</th>
                        <th class="nazanin-bold">جمله</th>
                    </tr> --}}
                </thead>
                <tbody id="CashBody">
                    <tr>
                        <td>50.00$</td>
                        <td>2</td>
                        <td>منتج 1</td>
                        <td>001</td>
                        <td>001</td>
                        <td>001</td>
                        <td>001</td>
                        <td>001</td>
                    </tr>
                    <tr>
                        <td>50.00$</td>
                        <td>2</td>
                        <td>منتج 1</td>
                        <td>001</td>
                        <td>001</td>
                        <td>001</td>
                        <td>001</td>
                        <td>001</td>
                    </tr>
                </tbody>

            </table>


        </section>
    </div>

</body>

</html>
