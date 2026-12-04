
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>TECHSHOP - Secure Verification</title>

    <style>
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            background-color: #eef2f8;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-text-size-adjust: 100%;
        }

        table {
            border-spacing: 0;
            border-collapse: collapse;
        }

        img {
            border: 0;
            outline: none;
            text-decoration: none;
        }

        @media only screen and (max-width: 600px) {
            .email-wrapper {
                width: 100% !important;
            }

            .email-card {
                border-radius: 0 !important;
            }

            .email-content {
                padding: 28px 21px !important;
            }

            .hero-title {
                font-size: 27px !important;
            }

            .otp-code {
                font-size: 34px !important;
                letter-spacing: 8px !important;
            }

            .header-inner {
                padding: 24px 21px !important;
            }
        }
    </style>
</head>

<body style="margin:0;padding:0;background-color:#eef2f8;">

    <!-- PREHEADER: nội dung xem trước trong hộp thư Gmail -->
    <div style="
        display:none;
        font-size:1px;
        color:#eef2f8;
        line-height:1px;
        max-height:0;
        max-width:0;
        opacity:0;
        overflow:hidden;
    ">
        {{ $purpose === 'register'
            ? 'Chào mừng bạn đến với TECHSHOP. Đây là mã xác minh tài khoản của bạn.'
            : 'TECHSHOP nhận được yêu cầu đặt lại mật khẩu. Đây là mã xác nhận của bạn.'
        }}
    </div>

    <table role="presentation" width="100%" cellpadding="0"
        cellspacing="0" border="0"
        style="background-color:#eef2f8;">

        <tr>
            <td align="center" style="padding:35px 12px;">

                <table role="presentation"
                    class="email-wrapper email-card"
                    width="560"
                    cellpadding="0"
                    cellspacing="0"
                    border="0"
                    style="
                        width:100%;
                        max-width:560px;
                        background-color:#ffffff;
                        border-radius:20px;
                        overflow:hidden;
                        box-shadow:0 12px 40px rgba(24,43,77,0.09);
                    ">

                    <!-- ============================= -->
                    <!-- HEADER -->
                    <!-- ============================= -->

                    <tr>
                        <td class="header-inner"
                            style="
                                padding:30px 34px 25px;
                                background-color:#101b35;
                                background-image:linear-gradient(
                                    135deg,
                                    #101b35 0%,
                                    #172c53 65%,
                                    #173c78 100%
                                );
                            ">

                            <table role="presentation" width="100%">
                                <tr>
                                    <td align="left" valign="middle">

                                        <table role="presentation">
                                            <tr>
                                                <td valign="middle"
                                                    style="
                                                        width:40px;
                                                        height:40px;
                                                        background-color:#3478f6;
                                                        border-radius:10px;
                                                        text-align:center;
                                                        vertical-align:middle;
                                                    ">
                                                    <span style="
                                                        color:#ffffff;
                                                        font-size:20px;
                                                        font-weight:bold;
                                                        line-height:40px;
                                                    ">
                                                        T
                                                    </span>
                                                </td>

                                                <td style="padding-left:11px;">
                                                    <div style="
                                                        color:#ffffff;
                                                        font-size:21px;
                                                        font-weight:900;
                                                        letter-spacing:1.5px;
                                                    ">
                                                        TECHSHOP
                                                    </div>

                                                    <div style="
                                                        margin-top:4px;
                                                        color:#99b5e4;
                                                        font-size:8px;
                                                        font-weight:bold;
                                                        letter-spacing:2px;
                                                    ">
                                                        TECHNOLOGY & TRUST
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>

                                    </td>

                                    <td align="right" valign="middle">
                                        <span style="
                                            display:inline-block;
                                            padding:7px 10px;
                                            border:1px solid #36547e;
                                            border-radius:20px;
                                            color:#a9c5f5;
                                            font-size:9px;
                                            font-weight:bold;
                                            letter-spacing:1px;
                                        ">
                                            SECURE MAIL
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <div style="height:33px;"></div>

                            <div style="
                                color:#93b5f5;
                                font-size:9px;
                                font-weight:bold;
                                letter-spacing:2px;
                            ">
                                YOUR TECH JOURNEY STARTS HERE
                            </div>

                            <h1 class="hero-title"
                                style="
                                    margin:12px 0 10px;
                                    color:#ffffff;
                                    font-size:31px;
                                    line-height:1.25;
                                    font-weight:900;
                                    letter-spacing:-0.7px;
                                ">
                                {{ $purpose === 'register'
                                    ? 'Chào mừng bạn đến với TECHSHOP!'
                                    : 'Bảo vệ tài khoản TECHSHOP của bạn.'
                                }}
                            </h1>

                            <p style="
                                margin:0;
                                color:#c2d0e7;
                                font-size:12px;
                                line-height:1.8;
                            ">
                                {{ $purpose === 'register'
                                    ? 'Một bước nhỏ để bắt đầu trải nghiệm mua sắm công nghệ tuyệt vời.'
                                    : 'Chúng tôi đã nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.'
                                }}
                            </p>

                            <div style="height:25px;"></div>

                            <table role="presentation">
                                <tr>
                                    <td style="
                                        width:42px;
                                        height:3px;
                                        background-color:#4e8cff;
                                        border-radius:5px;
                                    "></td>
                                    <td style="width:6px;"></td>
                                    <td style="
                                        width:18px;
                                        height:3px;
                                        background-color:#4e8cff;
                                        border-radius:5px;
                                    "></td>
                                    <td style="width:6px;"></td>
                                    <td style="
                                        width:8px;
                                        height:3px;
                                        background-color:#4e8cff;
                                        border-radius:5px;
                                    "></td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- ============================= -->
                    <!-- EMAIL CONTENT -->
                    <!-- ============================= -->

                    <tr>
                        <td class="email-content"
                            style="padding:35px 34px 30px;">

                            <div style="
                                color:#4779dc;
                                font-size:9px;
                                font-weight:bold;
                                letter-spacing:1.7px;
                            ">
                                {{ $purpose === 'register'
                                    ? 'EMAIL VERIFICATION'
                                    : 'PASSWORD RECOVERY'
                                }}
                            </div>

                            <h2 style="
                                margin:13px 0 10px;
                                color:#182944;
                                font-size:20px;
                                font-weight:900;
                                letter-spacing:-0.4px;
                            ">
                                Xin chào bạn!
                            </h2>

                            <p style="
                                margin:0 0 23px;
                                color:#66758d;
                                font-size:13px;
                                line-height:1.9;
                            ">
                                {{ $purpose === 'register'
                                    ? 'Cảm ơn bạn đã quan tâm và đăng ký tài khoản tại TECHSHOP. Vui lòng xác minh địa chỉ email để hoàn tất quá trình đăng ký.'
                                    : 'Bạn vừa yêu cầu đặt lại mật khẩu tài khoản TECHSHOP. Hãy nhập mã xác nhận dưới đây để tiếp tục.'
                                }}
                            </p>

                            <!-- OTP CARD -->

                            <table role="presentation"
                                width="100%"
                                cellpadding="0"
                                cellspacing="0"
                                border="0"
                                style="
                                    border:1px solid #dce7ff;
                                    border-radius:15px;
                                    background-color:#f3f7ff;
                                ">

                                <tr>
                                    <td align="center"
                                        style="padding:25px 15px 23px;">

                                        <div style="
                                            color:#59729d;
                                            font-size:9px;
                                            font-weight:bold;
                                            letter-spacing:2px;
                                        ">
                                            YOUR VERIFICATION CODE
                                        </div>

                                        <div class="otp-code"
                                            style="
                                                margin:17px 0;
                                                color:#2458cf;
                                                font-size:39px;
                                                font-weight:900;
                                                letter-spacing:11px;
                                                line-height:1.3;
                                                font-family:Arial,Helvetica,sans-serif;
                                            ">
                                            {{ $otp }}
                                        </div>

                                        <table role="presentation">
                                            <tr>
                                                <td align="center"
                                                    style="
                                                        padding:7px 13px;
                                                        border-radius:20px;
                                                        background-color:#e3edff;
                                                        color:#315fc5;
                                                        font-size:10px;
                                                        font-weight:bold;
                                                    ">
                                                    <span style="color:#315fc5;">
                                                        ●
                                                    </span>
                                                    &nbsp; Có hiệu lực trong
                                                    {{ $minutes }} phút
                                                </td>
                                            </tr>
                                        </table>

                                    </td>
                                </tr>
                            </table>

                            <!-- SECURITY NOTE -->

                            <table role="presentation"
                                width="100%"
                                cellpadding="0"
                                cellspacing="0"
                                border="0"
                                style="margin-top:23px;">

                                <tr>
                                    <td width="34" valign="top">
                                        <div style="
                                            width:27px;
                                            height:27px;
                                            line-height:27px;
                                            border-radius:9px;
                                            text-align:center;
                                            background-color:#e9f8f0;
                                            color:#14865c;
                                            font-size:14px;
                                            font-weight:bold;
                                        ">
                                            ✓
                                        </div>
                                    </td>

                                    <td valign="top">
                                        <div style="
                                            color:#34465f;
                                            font-size:11px;
                                            font-weight:bold;
                                            margin-bottom:5px;
                                        ">
                                            Thông tin bảo mật
                                        </div>

                                        <div style="
                                            color:#8491a5;
                                            font-size:10px;
                                            line-height:1.8;
                                        ">
                                            Không chia sẻ mã xác nhận này với bất kỳ ai.
                                            Nhân viên TECHSHOP không bao giờ yêu cầu bạn cung cấp OTP.
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <div style="
                                height:1px;
                                margin:25px 0;
                                background-color:#e9eef5;
                            "></div>

                            <p style="
                                margin:0;
                                color:#8491a5;
                                font-size:10px;
                                line-height:1.8;
                            ">
                                Nếu bạn không thực hiện yêu cầu này,
                                vui lòng bỏ qua email.
                                Tài khoản của bạn sẽ không bị thay đổi
                                chỉ vì email này được gửi đến.
                            </p>

                        </td>
                    </tr>

                    <!-- ============================= -->
                    <!-- FOOTER -->
                    <!-- ============================= -->

                    <tr>
                        <td align="center"
                            style="
                                padding:25px 20px;
                                background-color:#f7f9fd;
                                border-top:1px solid #e9eef5;
                            ">

                            <div style="
                                color:#233c66;
                                font-size:15px;
                                font-weight:900;
                                letter-spacing:1.5px;
                            ">
                                TECHSHOP
                            </div>

                            <p style="
                                margin:9px 0 13px;
                                color:#94a1b4;
                                font-size:9px;
                                line-height:1.7;
                                letter-spacing:.5px;
                            ">
                                YOUR TRUSTED TECHNOLOGY PARTNER
                            </p>

                            <div style="
                                width:35px;
                                height:2px;
                                margin:0 auto 13px;
                                background-color:#4c83ed;
                            "></div>

                            <p style="
                                margin:0;
                                color:#9aa5b6;
                                font-size:9px;
                                line-height:1.7;
                            ">
                                Đây là email tự động từ hệ thống TECHSHOP.<br>
                                Vui lòng không trả lời email này.
                            </p>

                            <p style="
                                margin:13px 0 0;
                                color:#adb7c5;
                                font-size:9px;
                            ">
                                © {{ date('Y') }} TECHSHOP. All rights reserved.
                            </p>

                        </td>
                    </tr>

                </table>

                <p style="
                    margin:18px 0 0;
                    color:#a0aabc;
                    font-size:9px;
                    line-height:1.6;
                    text-align:center;
                ">
                    TECHSHOP · SECURE ACCOUNT COMMUNICATION
                </p>

            </td>
        </tr>
    </table>

</body>
</html>
