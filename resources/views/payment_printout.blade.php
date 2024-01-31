<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Slip</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f4f4f4;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }

            .payment-slip {
                box-shadow: none;
                border: none;
                margin: 0;
                width: 210mm;  /* A5 width */
                overflow: hidden;
            }
        }
        .payment-slip {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin: 20px auto;
        }

        .header, .footer {
            background-color: #333;
            color: #fff;
            padding: 10px;
            text-align: center;
            border-radius: 5px;
        }

        .content {
            padding: 20px;
            
        }

        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .label {
            font-weight: bold;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 20px;
        }

        .header-logo {
            width: 80px;
            height: auto;
        }

        .company-info {
            flex-grow: 2;
            text-align: left;
            padding-left: 20px;
        }

        @font-face{
	font-family: "bahij-nazanin-Regular";
	src: url("/bahij-fonts/Bahij Nazanin-Regular.ttf");
}
@font-face{
	font-family: "bahij-nazanin-Bold";
	src: url("/bahij-fonts/Bahij Nazanin-Bold.ttf");
}
@font-face{
	font-family: "bahij-nazanin-Titr";
	src: url("/bahij-fonts/bahij-titr.ttf");
}
@font-face {
	font-family: "Bahij Yakout-Regular";
	src : url("/bahij-fonts/Bahij Yakout-Bold.ttf");
}
@font-face {
	font-family: "sans";
	src : url("/bahij-fonts/Bahij TheSansArabic-Bold.ttf");
}
.nazanin-regular{
	font-family: "bahij-nazanin-Regular" !important;
}
.nazanin-bold{
	font-family: "bahij-nazanin-Bold" !important;
}
    </style>
</head>
<body>
    <div class="payment-slip">
        <div class="header nazanin-bold">
            <img src="{{ $system_info->company_logo }}" alt="Company Logo" class="header-logo">
            <div class="company-info">
                <strong>{{ $system_info->company_name }}</strong><br>
                {{ $system_info->company_address }}<br>
                Phone: {{ $system_info->company_phone }}<br>
                Email: {{ $system_info->company_email }}
            </div>
            <br>  <h3> <strong>پیسو رسید</strong></h3>
        
           
        </div>

        <div class="content" dir="rtl">
            <div class="row nazanin-bold">
                <span class="label"> مسلسل نمبر:</span>
                <span id=""><strong style="color: red;text-decoration: underline"> {{ $system_info->payment_no }} </strong></span>
            </div>
            <div class="row nazanin-bold">
                <span class="label">خریدار نوم:</span>
                <span id="payer_name">سلام جان</span>
            </div>
            <div class="row nazanin-bold">
                <span class="label">مبلغ:</span>
                <span id="amount">$500.00</span>
            </div>
            <div class="row nazanin-bold">
                <span class="label">مبلغ په حروفو:</span>
                <span id="words_of_number">$500.00</span>
            </div>
            <div class="row nazanin-bold">
                <span class="label">تاریخ:</span>
                <span id="date">2023-09-23</span>
            </div>
            <div class="row nazanin-bold">
                <span class="label">توضیحات:</span>
                <span id="remarks"> سشی شسی شسی </span>
            </div>
            <div class="row nazanin-bold">
                <span class="label">صرافي :</span>
                <span id="bank_name">حاجي داد محمد</span>
            </div>
        </div>

        <div class="footer nazanin-bold">
            ...
        </div>
    </div>
</body>
</html>
